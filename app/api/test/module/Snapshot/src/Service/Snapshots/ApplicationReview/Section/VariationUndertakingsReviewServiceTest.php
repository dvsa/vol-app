<?php

declare(strict_types=1);

/**
 * Variation Undertakings Review Service Test
 *
 * @author Rob Caiger <rob@clocal.co.uk>
 */

namespace Dvsa\OlcsTest\Snapshot\Service\Snapshots\ApplicationReview\Section;

use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Dvsa\Olcs\Snapshot\Service\Snapshots\ApplicationReview\Section\AbstractReviewServiceServices;
use Dvsa\Olcs\Snapshot\Service\Snapshots\ApplicationReview\Section\VariationUndertakingsReviewService;
use Dvsa\Olcs\Api\Entity\Licence\Licence;
use Dvsa\Olcs\Api\Entity\Organisation\Organisation;
use Dvsa\Olcs\Api\Entity\System\RefData;
use Laminas\I18n\Translator\TranslatorInterface;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Variation Undertakings Review Service Test
 *
 * @author Rob Caiger <rob@clocal.co.uk>
 */
final class VariationUndertakingsReviewServiceTest extends MockeryTestCase
{
    private const string SIGNATURE_GB = '[sign: [undertakings_directors_signature] [markup-application_undertakings_signature_address_gb]]';
    private const string SIGNATURE_NI = '[sign: [undertakings_directors_signature] [markup-application_undertakings_signature_address_ni]]';

    protected $sut;

    #[\Override]
    public function setUp(): void
    {
        $translator = m::mock(TranslatorInterface::class);
        $translator->shouldReceive('translate')
            ->with('markup-application_undertakings_signature')
            ->andReturn('[sign: %s %s]');
        $translator->shouldReceive('translate')->andReturnUsing(static fn(string $key): string => '[' . $key . ']');

        $abstractReviewServiceServices = m::mock(AbstractReviewServiceServices::class);
        $abstractReviewServiceServices->shouldReceive('getTranslator')
            ->withNoArgs()
            ->andReturn($translator);

        $this->sut = new VariationUndertakingsReviewService($abstractReviewServiceServices);
    }

    #[DataProvider('providerDeclarations')]
    public function testCaseworkersGetTheOperatorsDeclarationWithTheStatementAndSignatureBox(
        array $data,
        string $key,
        string $declare,
        bool $signedAfter,
    ): void {
        $signed = '[markup-application_undertakings_' . $declare . ']'
            . ($data['niFlag'] === 'Y' ? self::SIGNATURE_NI : self::SIGNATURE_GB);

        self::assertSame(
            ['markup' => '[' . $key . ']'],
            $this->sut->getConfigFromData($data + ['isInternal' => false])
        );
        self::assertSame(
            ['markup' => $signedAfter ? '[' . $key . ']' . $signed : $signed . '[' . $key . ']'],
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
            'psv, restricted' => [false, $restricted, $restricted, $psv, 'N', 'psv-restricted', 'PSV430-declare', false],
            'psv, standard' => [false, $national, $national, $psv, 'N', 'psv-standard', 'PSV430-declare', false],
            'psv, restricted to standard' => [false, $restricted, $national, $psv, 'N', 'psv-standard', 'PSV430-declare', false],
            'goods, restricted' => [true, $restricted, $restricted, $hgv, 'N', 'goods-gb-restricted', 'GV81-declare', false],
            'goods, standard national' => [true, $national, $national, $hgv, 'N', 'goods-gb-standard', 'GV81-declare', false],
            'goods, standard international, mixed' => [true, $national, $international, $mixed, 'N', 'goods-gb-standard', 'GV81-declare', false],
            'goods, standard international, lgv' => [true, $international, $international, $lgv, 'N', 'goods-gb-lgv', 'GV81-declare', false],
            'goods, restricted to standard' => [true, $restricted, $national, $hgv, 'N', 'goods-gb-upgrade', 'GV80A-declare', true],
            'goods, restricted to lgv' => [true, $restricted, $international, $lgv, 'N', 'goods-gb-upgrade', 'GV80A-declare', true],
            'goods, restricted, ni' => [true, $restricted, $restricted, $hgv, 'Y', 'goods-ni-restricted', 'GV81-NI-declare', false],
            'goods, standard national, ni' => [true, $national, $national, $hgv, 'Y', 'goods-ni-standard', 'GV81-NI-declare', false],
            'goods, standard international, lgv, ni' => [true, $international, $international, $lgv, 'Y', 'goods-ni-lgv', 'GV81-NI-declare', false],
            'goods, restricted to standard, ni' => [true, $restricted, $international, $mixed, 'Y', 'goods-ni-upgrade', 'GV80A-NI-declare', true],
        ];

        foreach ($cases as $name => [$isGoods, $current, $applied, $vehicleType, $niFlag, $variant, $declare, $signedAfter]) {
            yield $name => [
                [
                    'isGoods' => $isGoods,
                    'licenceType' => ['id' => $applied],
                    'vehicleType' => ['id' => $vehicleType],
                    'niFlag' => $niFlag,
                    'licence' => [
                        'licenceType' => ['id' => $current],
                        'organisation' => ['type' => ['id' => Organisation::ORG_TYPE_REGISTERED_COMPANY]],
                    ],
                ],
                'markup-variation-declaration-' . $variant,
                $declare,
                $signedAfter,
            ];
        }
    }
}
