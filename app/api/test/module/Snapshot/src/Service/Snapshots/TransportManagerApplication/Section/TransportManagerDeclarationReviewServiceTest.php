<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Snapshot\Service\Snapshots\TransportManagerApplication\Section;

use Dvsa\Olcs\Api\Entity\Application\Application;
use Dvsa\Olcs\Api\Entity\Licence\Licence;
use Dvsa\Olcs\Api\Entity\Tm\TransportManagerApplication;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Dvsa\Olcs\Snapshot\Service\Snapshots\TransportManagerApplication\Section\AbstractReviewServiceServices;
use Dvsa\Olcs\Snapshot\Service\Snapshots\TransportManagerApplication\Section\TransportManagerDeclarationReviewService;
use Laminas\I18n\Translator\TranslatorInterface;
use Dvsa\Olcs\Api\Entity\System\RefData;

/**
 * TransportManagerDeclarationReviewServiceTest
 *
 * @author Mat Evans <mat.evans@valtech.co.uk>
 */
final class TransportManagerDeclarationReviewServiceTest extends MockeryTestCase
{
    private TransportManagerDeclarationReviewService $sut;

    private TranslatorInterface&m\MockInterface $mockTranslator;

    #[\Override]
    public function setUp(): void
    {
        $this->mockTranslator = m::mock(TranslatorInterface::class);

        $abstractReviewServiceServices = m::mock(AbstractReviewServiceServices::class);
        $abstractReviewServiceServices->expects('getTranslator')
            ->withNoArgs()
            ->andReturn($this->mockTranslator);

        $this->sut = new TransportManagerDeclarationReviewService($abstractReviewServiceServices);
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('provider')]
    public function testGetConfig(
        mixed $isTypeInternal,
        mixed $niFlag,
        mixed $goodsOrPsvId,
        mixed $expectedMarkupTranslationKey,
        mixed $expectedResidencyClauseKey,
        mixed $expectedRoleClauseKey
    ): void {
        $translatedResidencyClauseKey = 'translated residency clause key';
        $translatedRoleClauseKey = 'translated role clause key';

        $this->mockTranslator->expects('translate')
            ->with($expectedResidencyClauseKey)
            ->andReturn($translatedResidencyClauseKey);
        $this->mockTranslator->expects('translate')
            ->with($expectedRoleClauseKey)
            ->andReturn($translatedRoleClauseKey);
        $this->mockTranslator->expects('translate')
            ->with($expectedMarkupTranslationKey)
            ->andReturn('translated and replaced [%s] [%s]');

        $application = m::mock(Application::class);
        $application->expects('getNiFlag')
            ->withNoArgs()
            ->andReturn($niFlag);
        $goodsOrPsv = m::mock(RefData::class);
        $application->expects('getGoodsOrPsv')->withNoArgs()->andReturn($goodsOrPsv);
        $goodsOrPsv->expects('getId')
            ->withNoArgs()
            ->andReturn($goodsOrPsvId);

        $tma = m::mock(TransportManagerApplication::class);
        $tma->expects('getApplication')
            ->withNoArgs()
            ->andReturn($application);
        $tma->expects('isTypeInternal')
            ->withNoArgs()
            ->andReturn($isTypeInternal);

        $expectedMarkup = 'translated and replaced [translated residency clause key] [translated role clause key]';

        $this->assertSame(['markup' => $expectedMarkup], $this->sut->getConfig($tma));
    }

    public static function provider(): \Iterator
    {
        yield [
            true,
            'Y',
            Licence::LICENCE_CATEGORY_GOODS_VEHICLE,
            'markup-tma-declaration-internal-ni',
            'tma-declaration.residency-clause.lcat_gv',
            'tma-declaration.role-clause.lcat_gv'
        ];
        yield [
            true,
            'N',
            Licence::LICENCE_CATEGORY_GOODS_VEHICLE,
            'markup-tma-declaration-internal-gb',
            'tma-declaration.residency-clause.lcat_gv',
            'tma-declaration.role-clause.lcat_gv'
        ];
        yield [
            false,
            'Y',
            Licence::LICENCE_CATEGORY_GOODS_VEHICLE,
            'markup-tma-declaration-external-ni',
            'tma-declaration.residency-clause.lcat_gv',
            'tma-declaration.role-clause.lcat_gv'
        ];
        yield [
            false,
            'N',
            Licence::LICENCE_CATEGORY_GOODS_VEHICLE,
            'markup-tma-declaration-external-gb',
            'tma-declaration.residency-clause.lcat_gv',
            'tma-declaration.role-clause.lcat_gv'
        ];
        yield [
            true,
            'Y',
            Licence::LICENCE_CATEGORY_PSV,
            'markup-tma-declaration-internal-ni',
            'tma-declaration.residency-clause.lcat_psv',
            'tma-declaration.role-clause.lcat_psv'
        ];
        yield [
            true,
            'N',
            Licence::LICENCE_CATEGORY_PSV,
            'markup-tma-declaration-internal-gb',
            'tma-declaration.residency-clause.lcat_psv',
            'tma-declaration.role-clause.lcat_psv'
        ];
        yield [
            false,
            'Y',
            Licence::LICENCE_CATEGORY_PSV,
            'markup-tma-declaration-external-ni',
            'tma-declaration.residency-clause.lcat_psv',
            'tma-declaration.role-clause.lcat_psv'
        ];
        yield [
            false,
            'N',
            Licence::LICENCE_CATEGORY_PSV,
            'markup-tma-declaration-external-gb',
            'tma-declaration.residency-clause.lcat_psv',
            'tma-declaration.role-clause.lcat_psv'
        ];
    }
}
