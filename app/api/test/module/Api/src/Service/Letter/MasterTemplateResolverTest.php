<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Service\Letter;

use Dvsa\Olcs\Api\Domain\Repository\MasterTemplate as MasterTemplateRepo;
use Dvsa\Olcs\Api\Entity\Letter\LetterInstance;
use Dvsa\Olcs\Api\Entity\Letter\LetterType;
use Dvsa\Olcs\Api\Entity\Letter\MasterTemplate;
use Dvsa\Olcs\Api\Entity\Licence\Licence;
use Dvsa\Olcs\Api\Service\Letter\MasterTemplateResolver;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;

/**
 * VOL-7305: MasterTemplateResolver picks the right MasterTemplate row for the
 * letter's region (isNi), falling back to the LetterType's base template if no
 * matching sibling exists.
 */
#[\PHPUnit\Framework\Attributes\CoversClass(MasterTemplateResolver::class)]
final class MasterTemplateResolverTest extends MockeryTestCase
{
    private m\MockInterface|MasterTemplateRepo $mockRepo;
    private MasterTemplateResolver $sut;

    #[\Override]
    protected function setUp(): void
    {
        $this->mockRepo = m::mock(MasterTemplateRepo::class);
        $this->sut = new MasterTemplateResolver($this->mockRepo);
    }

    public function testReturnsNullWhenNoTemplateAndNoDefaultExists(): void
    {
        $letterType = m::mock(LetterType::class);
        $letterType->expects('getMasterTemplate')->withNoArgs()->andReturn(null);

        $this->mockRepo->shouldReceive('fetchDefault')->withNoArgs()->once()->andReturn(null);

        $letter = $this->makeLetter($letterType, isNi: false);

        $this->assertNotInstanceOf(\Dvsa\Olcs\Api\Entity\Letter\MasterTemplate::class, $this->sut->resolve($letter));
    }

    public function testFallsBackToDefaultTemplateWhenLetterTypeHasNone(): void
    {
        // Parity with pre-VOL-7305 behaviour: letter types without a linked master
        // template must still render with the default chrome, not bare.
        $default = $this->makeMasterTemplate('Default Letter Template', MasterTemplate::LOCALE_EN_GB);

        $letterType = m::mock(LetterType::class);
        $letterType->expects('getMasterTemplate')->withNoArgs()->andReturn(null);

        $this->mockRepo->shouldReceive('fetchDefault')->withNoArgs()->once()->andReturn($default);
        $this->mockRepo->shouldNotReceive('findByNameAndLocale');

        $letter = $this->makeLetter($letterType, isNi: false);

        $this->assertSame($default, $this->sut->resolve($letter));
    }

    public function testFallbackDefaultStillPivotsToNiSibling(): void
    {
        $default = $this->makeMasterTemplate('Default Letter Template', MasterTemplate::LOCALE_EN_GB);
        $niSibling = $this->makeMasterTemplate('Default Letter Template', MasterTemplate::LOCALE_EN_NI);

        $letterType = m::mock(LetterType::class);
        $letterType->expects('getMasterTemplate')->withNoArgs()->andReturn(null);

        $this->mockRepo->shouldReceive('fetchDefault')->withNoArgs()->once()->andReturn($default);
        $this->mockRepo->shouldReceive('findByNameAndLocale')
            ->with('Default Letter Template', MasterTemplate::LOCALE_EN_NI)
            ->once()
            ->andReturn($niSibling);

        $letter = $this->makeLetter($letterType, isNi: true);

        $this->assertSame($niSibling, $this->sut->resolve($letter));
    }

    public function testReturnsLetterTypeBaseWhenItAlreadyMatchesPreferredLocaleGb(): void
    {
        $base = $this->makeMasterTemplate('OTC Letter Chrome', MasterTemplate::LOCALE_EN_GB);
        $letterType = $this->makeLetterType($base);
        $letter = $this->makeLetter($letterType, isNi: false);

        // Already matches en_GB — no repo lookup needed
        $this->mockRepo->shouldNotReceive('findByNameAndLocale');

        $this->assertSame($base, $this->sut->resolve($letter));
    }

    public function testPivotsToNiSiblingWhenLicenceIsNi(): void
    {
        $base = $this->makeMasterTemplate('OTC Letter Chrome', MasterTemplate::LOCALE_EN_GB);
        $niSibling = $this->makeMasterTemplate('OTC Letter Chrome', MasterTemplate::LOCALE_EN_NI);

        $letterType = $this->makeLetterType($base);
        $letter = $this->makeLetter($letterType, isNi: true);

        $this->mockRepo->shouldReceive('findByNameAndLocale')
            ->with('OTC Letter Chrome', MasterTemplate::LOCALE_EN_NI)
            ->once()
            ->andReturn($niSibling);

        $this->assertSame($niSibling, $this->sut->resolve($letter));
    }

    public function testFallsBackToLetterTypeBaseWhenNoSiblingMatches(): void
    {
        $base = $this->makeMasterTemplate('OTC Letter Chrome', MasterTemplate::LOCALE_EN_GB);
        $letterType = $this->makeLetterType($base);

        // NI letter, but no en_NI sibling exists — should fall back to the base
        $letter = $this->makeLetter($letterType, isNi: true);

        $this->mockRepo->shouldReceive('findByNameAndLocale')
            ->with('OTC Letter Chrome', MasterTemplate::LOCALE_EN_NI)
            ->once()
            ->andReturn(null);

        $this->assertSame($base, $this->sut->resolve($letter));
    }

    public function testTreatsMissingLicenceAsGb(): void
    {
        $base = $this->makeMasterTemplate('OTC Letter Chrome', MasterTemplate::LOCALE_EN_GB);
        $letterType = $this->makeLetterType($base);

        // No licence at all — defaults to GB (isNi false)
        $letter = m::mock(LetterInstance::class);
        $letter->expects('getLetterType')->withNoArgs()->andReturn($letterType);
        $letter->expects('getLicence')->withNoArgs()->andReturn(null);

        $this->mockRepo->shouldNotReceive('findByNameAndLocale');

        $this->assertSame($base, $this->sut->resolve($letter));
    }

    // ----- helpers -----

    public function testNiOverridePivotsToNiSiblingDespiteGbLicence(): void
    {
        // The builder preview lets Region be overridden without an NI licence in hand.
        // Wording already followed the override; the chrome must too, or an NI preview
        // renders under a GB letterhead.
        $base = $this->makeMasterTemplate('OTC Letter Chrome', MasterTemplate::LOCALE_EN_GB);
        $niSibling = $this->makeMasterTemplate('OTC Letter Chrome', MasterTemplate::LOCALE_EN_NI);

        $letterType = $this->makeLetterType($base);
        $letter = $this->makeLetter($letterType, isNi: false);

        $this->mockRepo->shouldReceive('findByNameAndLocale')
            ->with('OTC Letter Chrome', MasterTemplate::LOCALE_EN_NI)
            ->once()
            ->andReturn($niSibling);

        $this->assertSame($niSibling, $this->sut->resolve($letter, isNiOverride: true));
    }

    public function testGbOverrideBeatsAnNiLicence(): void
    {
        $base = $this->makeMasterTemplate('OTC Letter Chrome', MasterTemplate::LOCALE_EN_GB);
        $letterType = $this->makeLetterType($base);
        $letter = $this->makeLetter($letterType, isNi: true);

        // Overridden back to GB: the base already matches, so no sibling lookup happens
        $this->mockRepo->shouldNotReceive('findByNameAndLocale');

        $this->assertSame($base, $this->sut->resolve($letter, isNiOverride: false));
    }

    public function testNullOverrideDefersToTheLicence(): void
    {
        $base = $this->makeMasterTemplate('OTC Letter Chrome', MasterTemplate::LOCALE_EN_GB);
        $niSibling = $this->makeMasterTemplate('OTC Letter Chrome', MasterTemplate::LOCALE_EN_NI);

        $letterType = $this->makeLetterType($base);
        $letter = $this->makeLetter($letterType, isNi: true);

        $this->mockRepo->shouldReceive('findByNameAndLocale')
            ->with('OTC Letter Chrome', MasterTemplate::LOCALE_EN_NI)
            ->once()
            ->andReturn($niSibling);

        $this->assertSame($niSibling, $this->sut->resolve($letter, isNiOverride: null));
    }

    private function makeMasterTemplate(string $name, string $locale): MasterTemplate
    {
        $mt = new MasterTemplate();
        $mt->setName($name);
        $mt->setLocale($locale);
        return $mt;
    }

    private function makeLetterType(?MasterTemplate $base): m\MockInterface
    {
        $letterType = m::mock(LetterType::class);
        $letterType->expects('getMasterTemplate')->withNoArgs()->andReturn($base);
        return $letterType;
    }

    private function makeLetter(m\MockInterface $letterType, bool $isNi): m\MockInterface
    {
        $licence = m::mock(Licence::class);
        $licence->shouldReceive('isNi')->withNoArgs()->andReturn($isNi);

        $letter = m::mock(LetterInstance::class);
        $letter->expects('getLetterType')->withNoArgs()->andReturn($letterType);
        $letter->shouldReceive('getLicence')->withNoArgs()->andReturn($licence);
        return $letter;
    }
}
