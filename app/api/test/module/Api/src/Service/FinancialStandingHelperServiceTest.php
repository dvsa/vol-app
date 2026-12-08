<?php

declare(strict_types=1);

/**
 * Financial Standing Helper Service Test
 *
 * @author Dan Eggleston <dan@stolenegg.com>
 */

namespace Dvsa\OlcsTest\Api\Service;

use Dvsa\Olcs\Api\Entity;
use Dvsa\Olcs\Api\Entity\Application\Application;
use Dvsa\Olcs\Api\Entity\Licence\Licence;
use Dvsa\Olcs\Api\Entity\Organisation\Organisation;
use Dvsa\Olcs\Api\Entity\System\FinancialStandingRate;
use Dvsa\Olcs\Api\Entity\System\RefData;
use Dvsa\Olcs\Api\Service\FinancialStandingHelperService;
use Psr\Container\ContainerInterface;
use Laminas\ServiceManager\ServiceLocatorInterface;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;

/**
 * Financial Standing Helper Service Test
 *
 * @author Dan Eggleston <dan@stolenegg.com>
 */
final class FinancialStandingHelperServiceTest extends MockeryTestCase
{
    /**
     * @var FinancialStandingHelperService
     */
    private $sut;

    private array $repoMap = [];

    public function setUp(): void
    {
        $this->repoMap['FinancialStandingRate'] = m::mock(\Dvsa\Olcs\Api\Domain\Repository\FinancialStandingRate::class);
        $this->repoMap['Organisation'] = m::mock(\Dvsa\Olcs\Api\Domain\Repository\Organisation::class);
        $this->repoMap['Application'] = m::mock(\Dvsa\Olcs\Api\Domain\Repository\Application::class);

        $this->repoMap['FinancialStandingRate']
            ->shouldReceive('fetchRatesInEffect')
            ->andReturnUsing($this->getStubRates(...));

        // Create service with mocked dependencies
        $this->sut = $this->createService();

        parent::setUp();
    }

    private function createService(): mixed
    {
        $mockRepoServiceManager = m::mock()
            ->shouldReceive('get')->with('FinancialStandingRate')->once()
                ->andReturn($this->repoMap['FinancialStandingRate'])
            ->shouldReceive('get')->with('Organisation')->once()->andReturn($this->repoMap['Organisation'])
            ->shouldReceive('get')->with('Application')->once()->andReturn($this->repoMap['Application'])
            ->getMock();

        $sm = m::mock(ContainerInterface::class)
            ->shouldReceive('get')
            ->with('RepositoryServiceManager')->times(3)
            ->andReturn($mockRepoServiceManager)
            ->getMock();

        $sut = new FinancialStandingHelperService();
        return $sut->__invoke($sm, FinancialStandingHelperService::class);
    }

    /**
     * @param array $auths
     * @param int $expected
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('financeCalculationProvider')]
    public function testGetFinanceCalculation(mixed $auths, mixed $expected): void
    {
        $this->assertEquals($expected, $this->sut->getFinanceCalculation($auths));
    }

    public static function financeCalculationProvider(): \Iterator
    {
        // For an operator:
        //  * with a goods standard international application with 3 vehicles,
        //    the finance is £7000 + (2 x £3900) = £14,800
        //  * plus a goods restricted licence with 3 vehicles, the finance is (3 x £1700) = £5,100
        //  * plus a psv restricted licence with 1 vehicle, the finance is £2,700
        //  * plus another goods app with 2 vehicles (2 x 3900) = £7,800
        //  * The total required finance is £14,800 + £5,100 + £2,700 + £7,800 = £30,400
        yield 'list contains entry that is psv, either si or sn, and vehicle authorisation > 0' => [
            'auths' => [
                0 => [
                  'category' => Licence::LICENCE_CATEGORY_GOODS_VEHICLE,
                  'type' => Licence::LICENCE_TYPE_STANDARD_INTERNATIONAL,
                  'count' => 3,
                  'hgvCount' => 3,
                  'lgvCount' => 0,
                ],
                1 => [
                  'category' => Licence::LICENCE_CATEGORY_GOODS_VEHICLE,
                  'type' => Licence::LICENCE_TYPE_RESTRICTED,
                  'count' => 3,
                  'hgvCount' => 3,
                  'lgvCount' => 0,
                ],
                2 => [
                  'category' => Licence::LICENCE_CATEGORY_PSV,
                  'type' => Licence::LICENCE_TYPE_RESTRICTED,
                  'count' => 1,
                  'hgvCount' => 1,
                  'lgvCount' => 0,
                ],
                3 => [
                  'category' => Licence::LICENCE_CATEGORY_GOODS_VEHICLE,
                  'type' => Licence::LICENCE_TYPE_STANDARD_NATIONAL,
                  'count' => 2,
                  'hgvCount' => 2,
                  'lgvCount' => 0,
                ],
            ],
            'expected' => 30400,
        ];
        yield 'list contains entry that is goods, either si or sn, and vehicle/hgv authorisation > 0' => [
            'auths' => [
                0 => [
                  'category' => Licence::LICENCE_CATEGORY_GOODS_VEHICLE,
                  'type' => Licence::LICENCE_TYPE_STANDARD_INTERNATIONAL,
                  'count' => 5,
                  'hgvCount' => 2,
                  'lgvCount' => 3,
                ],
                1 => [
                  'category' => Licence::LICENCE_CATEGORY_GOODS_VEHICLE,
                  'type' => Licence::LICENCE_TYPE_RESTRICTED,
                  'count' => 3,
                  'hgvCount' => 3,
                  'lgvCount' => 0,
                ],
                2 => [
                  'category' => Licence::LICENCE_CATEGORY_GOODS_VEHICLE,
                  'type' => Licence::LICENCE_TYPE_STANDARD_NATIONAL,
                  'count' => 4,
                  'hgvCount' => 4,
                  'lgvCount' => 0,
                ],
            ],
            'expected' => 34000,
        ];
        yield 'list contains entry that is restricted and lgv authorisation > 0' => [
            'auths' => [
                0 => [
                  'category' => Licence::LICENCE_CATEGORY_GOODS_VEHICLE,
                  'type' => Licence::LICENCE_TYPE_RESTRICTED,
                  'count' => 2,
                  'hgvCount' => 2,
                  'lgvCount' => 0,
                ],
                1 => [
                  'category' => Licence::LICENCE_CATEGORY_PSV,
                  'type' => Licence::LICENCE_TYPE_RESTRICTED,
                  'count' => 3,
                  'hgvCount' => 3,
                  'lgvCount' => 0,
                ],
                2 => [
                  'category' => Licence::LICENCE_CATEGORY_GOODS_VEHICLE,
                  'type' => Licence::LICENCE_TYPE_STANDARD_INTERNATIONAL,
                  'count' => 2,
                  'hgvCount' => 0,
                  'lgvCount' => 2,
                ],
            ],
            'expected' => 14500,
        ];
        yield 'list contains entry that is goods, si, and lgv authorisation > 0' => [
            'auths' => [
                0 => [
                  'category' => Licence::LICENCE_CATEGORY_GOODS_VEHICLE,
                  'type' => Licence::LICENCE_TYPE_STANDARD_INTERNATIONAL,
                  'count' => 2,
                  'hgvCount' => 0,
                  'lgvCount' => 2,
                ],
                1 => [
                  'category' => Licence::LICENCE_CATEGORY_GOODS_VEHICLE,
                  'type' => Licence::LICENCE_TYPE_STANDARD_INTERNATIONAL,
                  'count' => 5,
                  'hgvCount' => 0,
                  'lgvCount' => 5,
                ],
            ],
            'expected' => 6400,
        ];
        yield 'list contains goods/sn and goods/restricted (bugfix)' => [
            'auths' => [
                0 => [
                  'category' => Licence::LICENCE_CATEGORY_GOODS_VEHICLE,
                  'type' => Licence::LICENCE_TYPE_STANDARD_NATIONAL,
                  'count' => 14,
                  'hgvCount' => 14,
                  'lgvCount' => 0,
                ],
                1 => [
                  'category' => Licence::LICENCE_CATEGORY_GOODS_VEHICLE,
                  'type' => Licence::LICENCE_TYPE_RESTRICTED,
                  'count' => 12,
                  'hgvCount' => 12,
                  'lgvCount' => 0,
                ],
            ],
            'expected' => 78100,
        ];
        yield 'no auths' => [
            'auths' => [],
            'expected' => 0,
        ];
    }

    public function testGetRatesForView(): void
    {
        $expected = [
            'restrictedHeavyGoodsFirst' => 3100.0,
            'restrictedHeavyGoodsAdditional' => 1700.0,
            'restrictedPassengerServiceFirst' => 4100.0,
            'restrictedPassengerServiceAdditional' => 2700.0,
            'standardNationalHeavyGoodsFirst' => 7000.0,
            'standardNationalHeavyGoodsAdditional' => 3900.0,
            'standardNationalPassengerServiceFirst' => 8000.0,
            'standardNationalPassengerServiceAdditional' => 4900.0,
            'standardInternationalHeavyGoodsFirst' => 7000.0,
            'standardInternationalHeavyGoodsAdditional' => 3900.0,
            'standardInternationalLightGoodsFirst' => 1600.0,
            'standardInternationalLightGoodsAdditional' => 800.0,
            'standardInternationalPassengerServiceFirst' => 8000.0,
            'standardInternationalPassengerServiceAdditional' => 4900.0,
        ];

        $this->assertSame(
            $expected,
            $this->sut->getRatesForView()
        );
    }

    public function testGetAdditionalVehicleRateNull(): void
    {
        $mockRatesRepo = m::mock();

        $this->assertNull(
            $this->createService()->getAdditionalVehicleRate(null, null, null)
        );
    }

    public function testGetFirstVehicleRateNull(): void
    {
        $mockRatesRepo = m::mock();

        $this->assertNull(
            $this->createService()->getFirstVehicleRate(null, null, null)
        );
    }

    public function getStubRates(): array
    {
        return [
            $this->getStubRate(
                7000,
                3900,
                Licence::LICENCE_CATEGORY_GOODS_VEHICLE,
                Licence::LICENCE_TYPE_STANDARD_NATIONAL,
                FinancialStandingRate::VEHICLE_TYPE_NOT_APPLICABLE
            ),
            $this->getStubRate(
                7000,
                3900,
                Licence::LICENCE_CATEGORY_GOODS_VEHICLE,
                Licence::LICENCE_TYPE_STANDARD_INTERNATIONAL,
                FinancialStandingRate::VEHICLE_TYPE_HGV
            ),
            $this->getStubRate(
                1600,
                800,
                Licence::LICENCE_CATEGORY_GOODS_VEHICLE,
                Licence::LICENCE_TYPE_STANDARD_INTERNATIONAL,
                FinancialStandingRate::VEHICLE_TYPE_LGV
            ),
            $this->getStubRate(
                3100,
                1700,
                Licence::LICENCE_CATEGORY_GOODS_VEHICLE,
                Licence::LICENCE_TYPE_RESTRICTED,
                FinancialStandingRate::VEHICLE_TYPE_NOT_APPLICABLE
            ),
            $this->getStubRate(
                8000,
                4900,
                Licence::LICENCE_CATEGORY_PSV,
                Licence::LICENCE_TYPE_STANDARD_NATIONAL,
                FinancialStandingRate::VEHICLE_TYPE_NOT_APPLICABLE
            ),
            $this->getStubRate(
                8000,
                4900,
                Licence::LICENCE_CATEGORY_PSV,
                Licence::LICENCE_TYPE_STANDARD_INTERNATIONAL,
                FinancialStandingRate::VEHICLE_TYPE_NOT_APPLICABLE
            ),
            $this->getStubRate(
                4100,
                2700,
                Licence::LICENCE_CATEGORY_PSV,
                Licence::LICENCE_TYPE_RESTRICTED,
                FinancialStandingRate::VEHICLE_TYPE_NOT_APPLICABLE
            ),
        ];
    }

    private function getStubRate(mixed $firstVehicleRate, mixed $additionalVehicleRate, mixed $goodsOrPsv, mixed $licenceType, mixed $vehicleType): mixed
    {
        $rate = new FinancialStandingRate();
        $goodsOrPsvChild = new RefData();
        $goodsOrPsvChild->setId($goodsOrPsv);
        $licenceTypeChild = new RefData();
        $licenceTypeChild->setId($licenceType);
        $vehicleTypeChild = new RefData();
        $vehicleTypeChild->setId($vehicleType);

        $rate
            ->setFirstVehicleRate($firstVehicleRate)
            ->setAdditionalVehicleRate($additionalVehicleRate)
            ->setGoodsOrPsv($goodsOrPsvChild)
            ->setLicenceType($licenceTypeChild)
            ->setVehicleType($vehicleTypeChild);

        return $rate;
    }

    public function testGetFinanceCalculationForOrganisation(): void
    {
        $organisationId = 69;

        $application1 = m::mock(Entity\Application\Application::class)->makePartial()->setId(1);
        $goodsOrPsv = m::mock(RefData::class);
        $application1->expects('getGoodsOrPsv')->withNoArgs()->andReturn($goodsOrPsv);
        $goodsOrPsv->expects('getId')->withNoArgs()->andReturn(Licence::LICENCE_CATEGORY_GOODS_VEHICLE);
        $licenceType = m::mock(RefData::class);
        $application1->expects('getLicenceType')->withNoArgs()->andReturn($licenceType);
        $licenceType->expects('getId')->withNoArgs()->andReturn(Licence::LICENCE_TYPE_STANDARD_NATIONAL);
        $application1->expects('getTotAuthVehicles')->withNoArgs()->andReturn(4);
        $application1->expects('getTotAuthHgvVehiclesZeroCoalesced')->withNoArgs()->andReturn(4);
        $application1->expects('getTotAuthLgvVehiclesZeroCoalesced')->withNoArgs()->andReturn(0);

        $application2 = m::mock(Entity\Application\Application::class)->makePartial()->setId(2);
        $goodsOrPsvMock = m::mock(RefData::class);
        $application2->expects('getGoodsOrPsv')->withNoArgs()->andReturn($goodsOrPsvMock);
        $goodsOrPsvMock->expects('getId')->withNoArgs()->andReturn(Licence::LICENCE_CATEGORY_GOODS_VEHICLE);
        $licenceTypeMock = m::mock(RefData::class);
        $application2->expects('getLicenceType')->withNoArgs()->andReturn($licenceTypeMock);
        $licenceTypeMock->expects('getId')->withNoArgs()->andReturn(Licence::LICENCE_TYPE_STANDARD_INTERNATIONAL);
        $application2->expects('getTotAuthVehicles')->withNoArgs()->andReturn(5);
        $application2->expects('getTotAuthHgvVehiclesZeroCoalesced')->withNoArgs()->andReturn(5);
        $application2->expects('getTotAuthLgvVehiclesZeroCoalesced')->withNoArgs()->andReturn(0);

        $application3 = m::mock(Entity\Application\Application::class)->makePartial()->setId(2)->setIsVariation(true);

        $licence1 = m::mock(Entity\Licence\Licence::class)->makePartial()->setId(1);
        $goodsOrPsvMock2 = m::mock(RefData::class);
        $licence1->expects('getGoodsOrPsv')->withNoArgs()->andReturn($goodsOrPsvMock2);
        $goodsOrPsvMock2->expects('getId')->withNoArgs()->andReturn(Licence::LICENCE_CATEGORY_PSV);
        $licenceTypeMock2 = m::mock(RefData::class);
        $licence1->expects('getLicenceType')->withNoArgs()->andReturn($licenceTypeMock2);
        $licenceTypeMock2->expects('getId')->withNoArgs()->andReturn(Licence::LICENCE_TYPE_STANDARD_NATIONAL);
        $licence1->expects('getTotAuthVehicles')->withNoArgs()->andReturn(6);
        $licence1->expects('getTotAuthHgvVehiclesZeroCoalesced')->withNoArgs()->andReturn(6);
        $licence1->expects('getTotAuthLgvVehiclesZeroCoalesced')->withNoArgs()->andReturn(0);

        $licence2 = m::mock(Entity\Licence\Licence::class)->makePartial()->setId(2);
        $goodsOrPsvMock3 = m::mock(RefData::class);
        $licence2->expects('getGoodsOrPsv')->withNoArgs()->andReturn($goodsOrPsvMock3);
        $goodsOrPsvMock3->expects('getId')->withNoArgs()->andReturn(Licence::LICENCE_CATEGORY_PSV);
        $licenceTypeMock3 = m::mock(RefData::class);
        $licence2->expects('getLicenceType')->withNoArgs()->andReturn($licenceTypeMock3);
        $licenceTypeMock3->expects('getId')->withNoArgs()->andReturn(Licence::LICENCE_TYPE_RESTRICTED);
        $licence2->expects('getTotAuthVehicles')->withNoArgs()->andReturn(7);
        $licence2->expects('getTotAuthHgvVehiclesZeroCoalesced')->withNoArgs()->andReturn(7);
        $licence2->expects('getTotAuthLgvVehiclesZeroCoalesced')->withNoArgs()->andReturn(0);

        $this->repoMap['Application']
            ->expects('fetchActiveForOrganisation')
            ->with(69)
            ->andReturn([$application1, $application2, $application3]);

        $organisation = m::mock(Entity\Organisation\Organisation::class)->makePartial()->setId($organisationId);
        $organisation->shouldReceive('getActiveLicences')->with()->once()->andReturn([$licence1, $licence2]);
        $this->repoMap['Organisation']
            ->shouldReceive('fetchById')->with($organisationId)->once()->andReturn($organisation);

        $this->assertEquals(86500, $this->sut->getFinanceCalculationForOrganisation($organisationId));
    }

    public function testGetRequiredFinanceWhenApplicationIncluded(): void
    {
        $applicationType = Licence::LICENCE_TYPE_RESTRICTED;
        $applicationTotAuthVehicles = 9;
        $applicationTotAuthHgvVehicles = 9;
        $applicationTotAuthLgvVehicles = 0;
        $applicationCategory = Licence::LICENCE_CATEGORY_GOODS_VEHICLE;

        $licence1Type = Licence::LICENCE_TYPE_STANDARD_NATIONAL;
        $licence1TotAuthVehicles = 6;
        $licence1TotAuthHgvVehicles = 6;
        $licence1TotAuthLgvVehicles = 0;
        $licence1Category = Licence::LICENCE_CATEGORY_GOODS_VEHICLE;

        $licence2Type = Licence::LICENCE_TYPE_RESTRICTED;
        $licence2TotAuthVehicles = 5;
        $licence2TotAuthHgvVehicles = 5;
        $licence2TotAuthLgvVehicles = 0;
        $licence2Category = Licence::LICENCE_CATEGORY_PSV;

        $otherNewApplication1Type = Licence::LICENCE_TYPE_STANDARD_INTERNATIONAL;
        $otherNewApplication1TotAuthVehicles = 10;
        $otherNewApplication1TotAuthHgvVehicles = 7;
        $otherNewApplication1TotAuthLgvVehicles = 3;
        $otherNewApplication1Category = Licence::LICENCE_CATEGORY_GOODS_VEHICLE;

        $otherNewApplication2Type = Licence::LICENCE_TYPE_STANDARD_NATIONAL;
        $otherNewApplication2TotAuthVehicles = 2;
        $otherNewApplication2TotAuthHgvVehicles = 2;
        $otherNewApplication2TotAuthLgvVehicles = 0;
        $otherNewApplication2Category = Licence::LICENCE_CATEGORY_PSV;

        $financeCalculation = 50150;

        $licence1 = $this->createMockApplicationOrLicence(
            Licence::class,
            $licence1Type,
            $licence1TotAuthVehicles,
            $licence1TotAuthHgvVehicles,
            $licence1TotAuthLgvVehicles,
            $licence1Category
        );

        $licence2 = $this->createMockApplicationOrLicence(
            Licence::class,
            $licence2Type,
            $licence2TotAuthVehicles,
            $licence2TotAuthHgvVehicles,
            $licence2TotAuthLgvVehicles,
            $licence2Category
        );

        $otherActiveLicencesForOrganisation = [$licence1, $licence2];

        $application = $this->createMockApplicationOrLicence(
            Application::class,
            $applicationType,
            $applicationTotAuthVehicles,
            $applicationTotAuthHgvVehicles,
            $applicationTotAuthLgvVehicles,
            $applicationCategory
        );

        $application->expects('getOtherActiveLicencesForOrganisation')
            ->withNoArgs()
            ->andReturn($otherActiveLicencesForOrganisation);

        $otherNewApplication1 = $this->createMockApplicationOrLicence(
            Application::class,
            $otherNewApplication1Type,
            $otherNewApplication1TotAuthVehicles,
            $otherNewApplication1TotAuthHgvVehicles,
            $otherNewApplication1TotAuthLgvVehicles,
            $otherNewApplication1Category
        );

        $otherNewApplication2 = $this->createMockApplicationOrLicence(
            Application::class,
            $otherNewApplication2Type,
            $otherNewApplication2TotAuthVehicles,
            $otherNewApplication2TotAuthHgvVehicles,
            $otherNewApplication2TotAuthLgvVehicles,
            $otherNewApplication2Category
        );

        $otherNewApplications = [$otherNewApplication1, $otherNewApplication2];
        $expectedAuths = [
            [
                'type' => $applicationType,
                'count' => $applicationTotAuthVehicles,
                'hgvCount' => $applicationTotAuthHgvVehicles,
                'lgvCount' => $applicationTotAuthLgvVehicles,
                'category' => $applicationCategory,
            ],
            [
                'type' => $licence1Type,
                'count' => $licence1TotAuthVehicles,
                'hgvCount' => $licence1TotAuthHgvVehicles,
                'lgvCount' => $licence1TotAuthLgvVehicles,
                'category' => $licence1Category,
            ],
            [
                'type' => $licence2Type,
                'count' => $licence2TotAuthVehicles,
                'hgvCount' => $licence2TotAuthHgvVehicles,
                'lgvCount' => $licence2TotAuthLgvVehicles,
                'category' => $licence2Category,
            ],
            [
                'type' => $otherNewApplication1Type,
                'count' => $otherNewApplication1TotAuthVehicles,
                'hgvCount' => $otherNewApplication1TotAuthHgvVehicles,
                'lgvCount' => $otherNewApplication1TotAuthLgvVehicles,
                'category' => $otherNewApplication1Category,
            ],
            [
                'type' => $otherNewApplication2Type,
                'count' => $otherNewApplication2TotAuthVehicles,
                'hgvCount' => $otherNewApplication2TotAuthHgvVehicles,
                'lgvCount' => $otherNewApplication2TotAuthLgvVehicles,
                'category' => $otherNewApplication2Category,
            ],
        ];

        $financialStandingHelperService = m::mock(FinancialStandingHelperService::class)->makePartial();
        $financialStandingHelperService->expects('getOtherNewApplications')
            ->with($application)
            ->andReturn($otherNewApplications);
        $financialStandingHelperService->expects('getFinanceCalculation')
            ->with($expectedAuths)
            ->andReturn($financeCalculation);

        $this->assertSame(
            $financeCalculation,
            $financialStandingHelperService->getRequiredFinance($application)
        );
    }

    public function testGetRequiredFinancewhenApplicationNotIncluded(): void
    {
        $licence1Type = Licence::LICENCE_TYPE_STANDARD_NATIONAL;
        $licence1TotAuthVehicles = 6;
        $licence1TotAuthHgvVehicles = 6;
        $licence1TotAuthLgvVehicles = 0;
        $licence1Category = Licence::LICENCE_CATEGORY_GOODS_VEHICLE;

        $licence2Type = Licence::LICENCE_TYPE_RESTRICTED;
        $licence2TotAuthVehicles = 5;
        $licence2TotAuthHgvVehicles = 5;
        $licence2TotAuthLgvVehicles = 0;
        $licence2Category = Licence::LICENCE_CATEGORY_PSV;

        $otherNewApplication1Type = Licence::LICENCE_TYPE_STANDARD_INTERNATIONAL;
        $otherNewApplication1TotAuthVehicles = 10;
        $otherNewApplication1TotAuthHgvVehicles = 7;
        $otherNewApplication1TotAuthLgvVehicles = 3;
        $otherNewApplication1Category = Licence::LICENCE_CATEGORY_GOODS_VEHICLE;

        $otherNewApplication2Type = Licence::LICENCE_TYPE_STANDARD_NATIONAL;
        $otherNewApplication2TotAuthVehicles = 2;
        $otherNewApplication2TotAuthHgvVehicles = 2;
        $otherNewApplication2TotAuthLgvVehicles = 0;
        $otherNewApplication2Category = Licence::LICENCE_CATEGORY_PSV;

        $financeCalculation = 50150;

        $licence1 = $this->createMockApplicationOrLicence(
            Licence::class,
            $licence1Type,
            $licence1TotAuthVehicles,
            $licence1TotAuthHgvVehicles,
            $licence1TotAuthLgvVehicles,
            $licence1Category
        );

        $licence2 = $this->createMockApplicationOrLicence(
            Licence::class,
            $licence2Type,
            $licence2TotAuthVehicles,
            $licence2TotAuthHgvVehicles,
            $licence2TotAuthLgvVehicles,
            $licence2Category
        );

        $activeLicencesForOrganisation = [$licence1, $licence2];

        $application = $this->createMockApplicationOrLicence(
            Application::class,
            Licence::LICENCE_TYPE_RESTRICTED,
            9,
            9,
            0,
            Licence::LICENCE_CATEGORY_GOODS_VEHICLE
        );

        $application->expects('getActiveLicencesForOrganisation')
            ->withNoArgs()
            ->andReturn($activeLicencesForOrganisation);

        $otherNewApplication1 = $this->createMockApplicationOrLicence(
            Application::class,
            $otherNewApplication1Type,
            $otherNewApplication1TotAuthVehicles,
            $otherNewApplication1TotAuthHgvVehicles,
            $otherNewApplication1TotAuthLgvVehicles,
            $otherNewApplication1Category
        );

        $otherNewApplication2 = $this->createMockApplicationOrLicence(
            Application::class,
            $otherNewApplication2Type,
            $otherNewApplication2TotAuthVehicles,
            $otherNewApplication2TotAuthHgvVehicles,
            $otherNewApplication2TotAuthLgvVehicles,
            $otherNewApplication2Category
        );

        $otherNewApplications = [$otherNewApplication1, $otherNewApplication2];
        $expectedAuths = [
            [
                'type' => $licence1Type,
                'count' => $licence1TotAuthVehicles,
                'hgvCount' => $licence1TotAuthHgvVehicles,
                'lgvCount' => $licence1TotAuthLgvVehicles,
                'category' => $licence1Category,
            ],
            [
                'type' => $licence2Type,
                'count' => $licence2TotAuthVehicles,
                'hgvCount' => $licence2TotAuthHgvVehicles,
                'lgvCount' => $licence2TotAuthLgvVehicles,
                'category' => $licence2Category,
            ],
            [
                'type' => $otherNewApplication1Type,
                'count' => $otherNewApplication1TotAuthVehicles,
                'hgvCount' => $otherNewApplication1TotAuthHgvVehicles,
                'lgvCount' => $otherNewApplication1TotAuthLgvVehicles,
                'category' => $otherNewApplication1Category,
            ],
            [
                'type' => $otherNewApplication2Type,
                'count' => $otherNewApplication2TotAuthVehicles,
                'hgvCount' => $otherNewApplication2TotAuthHgvVehicles,
                'lgvCount' => $otherNewApplication2TotAuthLgvVehicles,
                'category' => $otherNewApplication2Category,
            ],
        ];

        $financialStandingHelperService = m::mock(FinancialStandingHelperService::class)->makePartial();
        $financialStandingHelperService->expects('getOtherNewApplications')
            ->with($application)
            ->andReturn($otherNewApplications);
        $financialStandingHelperService->expects('getFinanceCalculation')
            ->with($expectedAuths)
            ->andReturn($financeCalculation);

        $this->assertSame(
            $financeCalculation,
            $financialStandingHelperService->getRequiredFinance($application, false)
        );
    }

    private function createMockApplicationOrLicence(mixed $class, mixed $type, mixed $totAuthVehicles, mixed $totAuthHgvVehicles, mixed $totAuthLgvVehicles, mixed $category): mixed
    {
        $licence = m::mock($class)->makePartial();
        $licenceTypeMock4 = m::mock(RefData::class);
        $licence->shouldReceive('getLicenceType')->withNoArgs()->andReturn($licenceTypeMock4);
        $licenceTypeMock4->shouldReceive('getId')
            ->withNoArgs()
            ->andReturn($type);
        $licence->shouldReceive('getTotAuthVehicles')
            ->withNoArgs()
            ->andReturn($totAuthVehicles);
        $licence->shouldReceive('getTotAuthHgvVehiclesZeroCoalesced')
            ->withNoArgs()
            ->andReturn($totAuthHgvVehicles);
        $licence->shouldReceive('getTotAuthLgvVehiclesZeroCoalesced')
            ->withNoArgs()
            ->andReturn($totAuthLgvVehicles);
        $goodsOrPsvMock4 = m::mock(RefData::class);
        $licence->shouldReceive('getGoodsOrPsv')->withNoArgs()->andReturn($goodsOrPsvMock4);
        $goodsOrPsvMock4->shouldReceive('getId')
            ->withNoArgs()
            ->andReturn($category);

        return $licence;
    }

    public function testGetOtherNewApplications(): void
    {
        $organisationId = 53;
        $applicationId = 42;

        $organisation = m::mock(Organisation::class);
        $organisation->expects('getId')
            ->withNoArgs()
            ->andReturn($organisationId);

        $application = m::mock(Application::class);
        $application->shouldReceive('getId')
            ->withNoArgs()->times(3)
            ->andReturn($applicationId);
        $licence = m::mock(Licence::class);
        $application->expects('getLicence')->withNoArgs()->andReturn($licence);
        $licence->expects('getOrganisation')
            ->withNoArgs()
            ->andReturn($organisation);

        $activeApplication1 = m::mock(Application::class);
        $activeApplication1->expects('getId')
            ->withNoArgs()
            ->andReturn(50);
        $activeApplication1->expects('isVariation')
            ->withNoArgs()
            ->andReturnFalse();

        $activeApplication2 = m::mock(Application::class);
        $activeApplication2->expects('isVariation')
            ->withNoArgs()
            ->andReturnTrue();

        $activeApplication3 = m::mock(Application::class);
        $activeApplication3->expects('getId')
            ->withNoArgs()
            ->andReturn($applicationId);
        $activeApplication3->expects('isVariation')
            ->withNoArgs()
            ->andReturnFalse();

        $activeApplication4 = m::mock(Application::class);
        $activeApplication4->expects('getId')
            ->withNoArgs()
            ->andReturn(60);
        $activeApplication4->expects('isVariation')
            ->withNoArgs()
            ->andReturnFalse();

        $activeApplications = [$activeApplication1, $activeApplication2, $activeApplication3, $activeApplication4];

        $this->repoMap['Application']->expects('fetchActiveForOrganisation')
            ->with($organisationId)
            ->andReturn($activeApplications);

        $otherNewApplications = $this->sut->getOtherNewApplications($application);
        $this->assertCount(2, $otherNewApplications);
        $this->assertContains($activeApplication1, $otherNewApplications);
        $this->assertContains($activeApplication4, $otherNewApplications);
    }
}
