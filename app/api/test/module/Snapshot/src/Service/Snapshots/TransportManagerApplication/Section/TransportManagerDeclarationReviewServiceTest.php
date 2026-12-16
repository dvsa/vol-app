<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Snapshot\Service\Snapshots\TransportManagerApplication\Section;

use Dvsa\Olcs\Api\Entity\Application\Application;
use Dvsa\Olcs\Api\Entity\Licence\Licence;
use Dvsa\Olcs\Api\Entity\System\RefData;
use Dvsa\Olcs\Api\Entity\Tm\TransportManagerApplication;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Dvsa\Olcs\Snapshot\Service\Snapshots\TransportManagerApplication\Section\AbstractReviewServiceServices;
use Dvsa\Olcs\Snapshot\Service\Snapshots\TransportManagerApplication\Section\TransportManagerDeclarationReviewService;
use Laminas\I18n\Translator\TranslatorInterface;

/**
 * TransportManagerDeclarationReviewServiceTest
 *
 * @author Mat Evans <mat.evans@valtech.co.uk>
 */
final class TransportManagerDeclarationReviewServiceTest extends MockeryTestCase
{
    protected $sut;

    /** @var TranslatorInterface */
    protected $mockTranslator;

    #[\Override]
    public function setUp(): void
    {
        $this->mockTranslator = m::mock(TranslatorInterface::class);

        $abstractReviewServiceServices = m::mock(AbstractReviewServiceServices::class);
        $abstractReviewServiceServices->shouldReceive('getTranslator')
            ->withNoArgs()
            ->andReturn($this->mockTranslator);

        $this->sut = new TransportManagerDeclarationReviewService($abstractReviewServiceServices);
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpNi')]
    public function testNiUsesThePartialForTheTypeWithItsClauses(
        bool $isTypeInternal,
        string $goodsOrPsvId,
        string $expectedMarkupTranslationKey
    ): void {
        $this->mockTranslator->shouldReceive('translate')
            ->with('tma-declaration.residency-clause.' . $goodsOrPsvId)
            ->andReturn('residency');
        $this->mockTranslator->shouldReceive('translate')
            ->with('tma-declaration.role-clause.' . $goodsOrPsvId)
            ->andReturn('role');
        $this->mockTranslator->shouldReceive('translate')
            ->with($expectedMarkupTranslationKey)
            ->andReturn('translated and replaced [%s] [%s]');

        $this->assertEquals(
            ['markup' => 'translated and replaced [residency] [role]'],
            $this->sut->getConfig($this->tma($isTypeInternal, 'Y', $goodsOrPsvId))
        );
    }

    public static function dpNi(): \Iterator
    {
        yield 'internal goods' => [true, Licence::LICENCE_CATEGORY_GOODS_VEHICLE, 'markup-tma-declaration-internal-ni'];
        yield 'external goods' => [false, Licence::LICENCE_CATEGORY_GOODS_VEHICLE, 'markup-tma-declaration-external-ni'];
        yield 'internal psv' => [true, Licence::LICENCE_CATEGORY_PSV, 'markup-tma-declaration-internal-ni'];
        yield 'external psv' => [false, Licence::LICENCE_CATEGORY_PSV, 'markup-tma-declaration-external-ni'];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpGb')]
    public function testGbUsesTheLongTextRecordAsItIs(bool $isTypeInternal, string $goodsOrPsvId): void
    {
        $this->mockTranslator->shouldReceive('translate')
            ->once()
            ->with('markup-tma-tm_declaration')
            ->andReturn('<p class="govuk-body">Keep records for 100% of journeys</p>');

        $this->assertEquals(
            ['markup' => '<p class="govuk-body">Keep records for 100% of journeys</p>'],
            $this->sut->getConfig($this->tma($isTypeInternal, 'N', $goodsOrPsvId))
        );
    }

    public static function dpGb(): \Iterator
    {
        yield 'internal goods' => [true, Licence::LICENCE_CATEGORY_GOODS_VEHICLE];
        yield 'external goods' => [false, Licence::LICENCE_CATEGORY_GOODS_VEHICLE];
        yield 'internal psv' => [true, Licence::LICENCE_CATEGORY_PSV];
        yield 'external psv' => [false, Licence::LICENCE_CATEGORY_PSV];
    }

    private function tma(bool $isTypeInternal, string $niFlag, string $goodsOrPsvId): TransportManagerApplication
    {
        $application = m::mock(Application::class);
        $application->shouldReceive('getNiFlag')->withNoArgs()->andReturn($niFlag);
        $goodsOrPsv = m::mock(RefData::class);
        $goodsOrPsv->shouldReceive('getId')->withNoArgs()->andReturn($goodsOrPsvId);
        $application->shouldReceive('getGoodsOrPsv')->withNoArgs()->andReturn($goodsOrPsv);

        $tma = m::mock(TransportManagerApplication::class);
        $tma->shouldReceive('getApplication')->withNoArgs()->andReturn($application);
        $tma->shouldReceive('isTypeInternal')->withNoArgs()->andReturn($isTypeInternal);

        return $tma;
    }
}
