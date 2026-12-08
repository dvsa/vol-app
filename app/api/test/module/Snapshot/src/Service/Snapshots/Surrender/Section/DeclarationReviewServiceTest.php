<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Snapshot\Service\Snapshots\Surrender\Section;

use Dvsa\Olcs\Api\Entity\Surrender;
use Dvsa\Olcs\Snapshot\Service\Snapshots\Surrender\Section\AbstractReviewServiceServices;
use Dvsa\Olcs\Snapshot\Service\Snapshots\Surrender\Section\DeclarationReviewService;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Mockery as m;
use Laminas\I18n\Translator\TranslatorInterface;
use Dvsa\Olcs\Api\Entity\Licence\Licence;

final class DeclarationReviewServiceTest extends MockeryTestCase
{
    use \Dvsa\Olcs\Snapshot\Service\Snapshots\FormatReviewDataTrait;

    /** @var DeclarationReviewService */
    protected $sut;

    /** @var TranslatorInterface */
    protected $mockTranslator;

    #[\Override]
    public function setUp(): void
    {
        $this->mockTranslator = m::mock(TranslatorInterface::class);

        $abstractReviewServiceServices = m::mock(AbstractReviewServiceServices::class);
        $abstractReviewServiceServices->expects('getTranslator')
            ->withNoArgs()
            ->andReturn($this->mockTranslator);

        $this->sut = new DeclarationReviewService($abstractReviewServiceServices);
    }

    public function testGetConfigFromData(): void
    {
        $mockEntity = m::mock(Surrender::class);

        $licence = m::mock(Licence::class);
        $mockEntity->expects('getLicence')->withNoArgs()->andReturn($licence);
        $licence->shouldReceive('getLicNo')->withNoArgs()->andReturn(7)->once();

        $this->mockTranslator->expects('translate')->with('markup-licence-surrender-declaration')
            ->andReturnUsing(
                fn($expected) => $expected . '-translated'
            );

        $expected = ['markup' => 'markup-licence-surrender-declaration-translated'];

        $this->assertSame($expected, $this->sut->getConfigFromData($mockEntity));
    }
}
