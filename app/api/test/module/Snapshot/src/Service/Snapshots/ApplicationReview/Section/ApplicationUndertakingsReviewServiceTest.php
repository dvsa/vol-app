<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Snapshot\Service\Snapshots\ApplicationReview\Section;

use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Dvsa\Olcs\Snapshot\Service\Snapshots\ApplicationReview\Section\AbstractReviewServiceServices;
use Dvsa\Olcs\Snapshot\Service\Snapshots\ApplicationReview\Section\ApplicationUndertakingsReviewService;
use Dvsa\Olcs\Api\Entity\Licence\Licence;
use Dvsa\Olcs\Api\Entity\System\RefData;
use Laminas\I18n\Translator\TranslatorInterface;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Application Undertakings Review Service Test
 *
 * @author Rob Caiger <rob@clocal.co.uk>
 */
final class ApplicationUndertakingsReviewServiceTest extends MockeryTestCase
{
    private const string DECLARE_GB = '[markup-application_undertakings_GV79-declare]';
    private const string DECLARE_NI = '[markup-application_undertakings_GV79-NI-declare]';
    private const string DECLARE_PSV = '[markup-application_undertakings_PSV421-declare]';

    /** @var ApplicationUndertakingsReviewService */
    protected $sut;

    #[\Override]
    public function setUp(): void
    {
        $translator = m::mock(TranslatorInterface::class);
        $translator->shouldReceive('translate')->andReturnUsing(static fn(string $key): string => '[' . $key . ']');

        $abstractReviewServiceServices = m::mock(AbstractReviewServiceServices::class);
        $abstractReviewServiceServices->shouldReceive('getTranslator')
            ->withNoArgs()
            ->andReturn($translator);

        $this->sut = new ApplicationUndertakingsReviewService($abstractReviewServiceServices);
    }

    #[DataProvider('providerDeclarations')]
    public function testCaseworkersGetTheOperatorsDeclarationFollowedByTheStatementToSign(
        array $data,
        string $key,
        string $declare,
    ): void {
        self::assertSame(
            ['markup' => '[' . $key . ']'],
            $this->sut->getConfigFromData($data + ['isInternal' => false])
        );
        self::assertSame(
            ['markup' => '[' . $key . ']' . $declare],
            $this->sut->getConfigFromData($data + ['isInternal' => true])
        );
    }

    public static function providerDeclarations(): \Iterator
    {
        $psv = RefData::APP_VEHICLE_TYPE_PSV;
        $hgv = RefData::APP_VEHICLE_TYPE_HGV;
        $mixed = RefData::APP_VEHICLE_TYPE_MIXED;
        $lgv = RefData::APP_VEHICLE_TYPE_LGV;
        $restricted = Licence::LICENCE_TYPE_RESTRICTED;
        $national = Licence::LICENCE_TYPE_STANDARD_NATIONAL;
        $international = Licence::LICENCE_TYPE_STANDARD_INTERNATIONAL;

        $cases = [
            'psv, special restricted' => [false, Licence::LICENCE_TYPE_SPECIAL_RESTRICTED, $psv, 'N', 'psv-special-restricted', ''],
            'psv, restricted' => [false, $restricted, $psv, 'N', 'psv-restricted', self::DECLARE_PSV],
            'psv, standard national' => [false, $national, $psv, 'N', 'psv-standard', self::DECLARE_PSV],
            'psv, standard international' => [false, $international, $psv, 'N', 'psv-standard', self::DECLARE_PSV],
            'goods, restricted, hgv' => [true, $restricted, $hgv, 'N', 'goods-gb-restricted', self::DECLARE_GB],
            'goods, standard national, hgv' => [true, $national, $hgv, 'N', 'goods-gb', self::DECLARE_GB],
            'goods, standard international, mixed' => [true, $international, $mixed, 'N', 'goods-gb-standard-international', self::DECLARE_GB],
            'goods, standard international, lgv' => [true, $international, $lgv, 'N', 'goods-gb-lgv', self::DECLARE_GB],
            'goods, restricted, hgv, ni' => [true, $restricted, $hgv, 'Y', 'goods-ni-restricted', self::DECLARE_NI],
            'goods, standard national, hgv, ni' => [true, $national, $hgv, 'Y', 'goods-ni-standard', self::DECLARE_NI],
            'goods, standard international, mixed, ni' => [true, $international, $mixed, 'Y', 'goods-ni-standard', self::DECLARE_NI],
            'goods, standard international, lgv, ni' => [true, $international, $lgv, 'Y', 'goods-ni-lgv', self::DECLARE_NI],
        ];

        foreach ($cases as $name => [$isGoods, $licenceType, $vehicleType, $niFlag, $variant, $declare]) {
            yield $name => [
                [
                    'isGoods' => $isGoods,
                    'licenceType' => ['id' => $licenceType],
                    'vehicleType' => ['id' => $vehicleType],
                    'niFlag' => $niFlag,
                ],
                'markup-application-declaration-' . $variant,
                $declare,
            ];
        }
    }
}
