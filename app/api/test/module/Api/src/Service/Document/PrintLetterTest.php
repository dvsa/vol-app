<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Service\Document;

use Dvsa\Olcs\Api\Domain\Repository;
use Dvsa\Olcs\Api\Entity;
use Dvsa\Olcs\Api\Service\Document\PrintLetter;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Psr\Container\ContainerInterface;
use Dvsa\Olcs\Api\Entity\Doc\Document;
use Dvsa\Olcs\Api\Entity\Licence\Licence;
use Dvsa\Olcs\Api\Entity\Organisation\Organisation;
use Dvsa\Olcs\Api\Domain\RepositoryServiceManager;

#[\PHPUnit\Framework\Attributes\CoversClass(\Dvsa\Olcs\Api\Service\Document\PrintLetter::class)]
final class PrintLetterTest extends MockeryTestCase
{
    public const int TEMPLATE_ID = 7777;

    private PrintLetter $sut;
    private Document&m\MockInterface $mockDocE;
    private Licence&m\MockInterface $mockLicE;
    private Organisation&m\MockInterface $mockOrgE;
    private ContainerInterface&m\MockInterface $mockSm;
    private RepositoryServiceManager&m\MockInterface $mockRepoSm;

    #[\Override]
    public function setUp(): void
    {
        $this->sut = new PrintLetter();

        $this->mockOrgE = m::mock(Entity\Organisation\Organisation::class);

        $this->mockLicE = m::mock(Entity\Licence\Licence::class);
        $this->mockLicE->shouldReceive('getOrganisation')->withNoArgs()->andReturn($this->mockOrgE);

        $this->mockDocE = m::mock(Entity\Doc\Document::class);
        $this->mockDocE->shouldReceive('getRelatedLicence')->withNoArgs()->andReturn($this->mockLicE);

        $this->mockRepoSm = m::mock(\Dvsa\Olcs\Api\Domain\RepositoryServiceManager::class);

        $this->mockSm = m::mock(ContainerInterface::class);
        $this->mockSm->shouldReceive('get')->with('RepositoryServiceManager')->andReturn($this->mockRepoSm);
    }

    public function testCanEmailFalseNoLicence(): void
    {
        /** @var m\MockInterface | Entity\Doc\Document $mockDocE */
        $mockDocE = m::mock(Entity\Doc\Document::class);
        $mockDocE->shouldReceive('getRelatedLicence')->withNoArgs()->once()->andReturn(null);

        $this->assertFalse($this->sut->canEmail($mockDocE));
    }

    public function testCanEmailFalseNotAllowEmail(): void
    {
        $this->mockOrgE->shouldReceive('getAllowEmail')->withNoArgs()->once()->andReturn(false);

        $this->assertFalse($this->sut->canEmail($this->mockDocE));
    }

    public function testCanEmailFalseHasntEmails(): void
    {
        $this->mockOrgE
            ->shouldReceive('getAllowEmail')->withNoArgs()->once()->andReturn(true)
            ->shouldReceive('hasAdminEmailAddresses')->withNoArgs()->once()->andReturn(false);

        $this->assertFalse($this->sut->canEmail($this->mockDocE));
    }

    public function testCanEmailFalseMetadataInvalid(): void
    {
        $this->mockOrgE
            ->shouldReceive('getAllowEmail')->withNoArgs()->once()->andReturn(true)
            ->shouldReceive('hasAdminEmailAddresses')->withNoArgs()->once()->andReturn(true);

        $this->mockDocE->shouldReceive('getMetadata')->withNoArgs()->once()->andReturn('{}');

        $this->assertFalse($this->sut->canEmail($this->mockDocE));
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpTestCanEmailTrue')]
    public function testCanEmailTrue(mixed $emailPref, mixed $forceEmailCorrespondence): void
    {
        // If Org has email correspondence allowed, or
        $this->mockOrgE
            ->shouldReceive('getAllowEmail')->withNoArgs()->once()->andReturn($emailPref)
            ->shouldReceive('hasAdminEmailAddresses')->withNoArgs()->once()->andReturn(true);

        $this->mockDocE
            ->expects('getMetadata')->withNoArgs()
            ->andReturn('{"details": {"documentTemplate" : ' . self::TEMPLATE_ID . '}}');

        $mockDocTemplateE = m::mock(Entity\Doc\DocTemplate::class);
        $mockDocTemplateE->expects('getSuppressFromOp')->withNoArgs()->andReturn(false);

        $mockDocTemplateRepo = m::mock(Repository\DocTemplate::class);
        $mockDocTemplateRepo
            ->expects('fetchById')
            ->with(self::TEMPLATE_ID)
            ->andReturn($mockDocTemplateE);

        $this->mockRepoSm->expects('get')->with('DocTemplate')->andReturn($mockDocTemplateRepo);

        $this->sut->__invoke($this->mockSm, PrintLetter::class);

        $this->assertTrue($this->sut->canEmail($this->mockDocE, $forceEmailCorrespondence));
    }

    public static function dpTestCanEmailTrue(): \Iterator
    {
        yield 'email correspondence preference true, force false' => [true, false];
        yield 'email correspondence preference false, force true' => [false, true];
    }

    public function testCanPrintTrue(): void
    {
        $this->mockLicE->shouldReceive('getTranslateToWelsh')->withNoArgs()->once()->andReturn(false);

        $this->assertTrue($this->sut->canPrint($this->mockDocE));
    }
}
