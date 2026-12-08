<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Service;

use Dvsa\Olcs\Api\Domain\Repository\IrhpApplication as IrhpApplicationRepo;
use Dvsa\Olcs\Api\Entity\Application\Application as ApplicationEntity;
use Dvsa\Olcs\Api\Entity\Fee\Fee as FeeEntity;
use Dvsa\Olcs\Api\Entity\Licence\Licence as LicenceEntity;
use Dvsa\Olcs\Api\Entity\Permits\IrhpApplication as IrhpApplicationEntity;
use Dvsa\Olcs\Api\Entity\System\RefData;
use Dvsa\Olcs\Api\Entity\TrafficArea\TrafficArea as TrafficAreaEntity;
use Dvsa\Olcs\Api\Service\FeesHelperService;
use Psr\Container\ContainerInterface;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Dvsa\Olcs\Api\Domain\Repository\ReadonlyRepositoryInterface;
use Dvsa\Olcs\Api\Entity\Bus\BusReg;
use Dvsa\Olcs\Api\Entity\Irfo\IrfoGvPermit;
use Dvsa\Olcs\Api\Entity\Irfo\IrfoPsvAuth;

#[\PHPUnit\Framework\Attributes\CoversClass(\Dvsa\Olcs\Api\Service\FeesHelperService::class)]
final class FeesHelperServiceTest extends MockeryTestCase
{
    /**
     * @var \Mockery\MockInterface (Dvsa\Olcs\Api\Domain\Repository\Application)
     */
    protected $applicationRepo;

    /**
     * @var \Mockery\MockInterface|IrhpApplicationRepo
     */
    protected $irhpApplicationRepo;

    /**
     * @var FeesHelperService
     */
    protected $sut;

    public function setUp(): void
    {
        // Mock the repos
        $this->applicationRepo = m::mock(ReadonlyRepositoryInterface::class);
        $this->irhpApplicationRepo = m::mock(IrhpApplicationRepo::class);
        $feeRepo = m::mock();
        $feeTypeRepo = m::mock();

        // Create service with mocked dependencies
        $this->sut = $this->createService(
            $this->applicationRepo,
            $this->irhpApplicationRepo,
            $feeRepo,
            $feeTypeRepo
        );

        parent::setUp();
    }

    private function createService(mixed $applicationRepo, mixed $irhpApplicationRepo, mixed $feeRepo, mixed $feeTypeRepo): mixed
    {
        $mockRepoManager = m::mock();

        $sm = m::mock(ContainerInterface::class);
        $sm
            ->expects('get')
            ->with('RepositoryServiceManager')
            ->andReturn($mockRepoManager);

        $mockRepoManager
            ->shouldReceive('get')
            ->with('Application')
            ->once()
            ->andReturn($applicationRepo)
            ->shouldReceive('get')
            ->with('IrhpApplication')
            ->once()
            ->andReturn($irhpApplicationRepo)
            ->shouldReceive('get')
            ->with('Fee')
            ->once()
            ->andReturn($feeRepo)
            ->shouldReceive('get')
            ->with('FeeType')
            ->once()
            ->andReturn($feeTypeRepo);

        $sut = new FeesHelperService();
        return $sut->__invoke($sm, FeesHelperService::class);
    }

    public function testGetOutstandingFeesForApplication(): void
    {
        $applicationId = 69;
        $licenceId = 7;
        $trafficAreaId = TrafficAreaEntity::NORTH_EASTERN_TRAFFIC_AREA_CODE;

        $applicationFee = self::getStubFee(99, 99.99);
        $interimFee = self::getStubFee(101, 99.99);
        $fees = [$applicationFee, $interimFee];

        // mocks
        $goodsOrPsv = $this->refData(LicenceEntity::LICENCE_CATEGORY_GOODS_VEHICLE);
        $licenceType = $this->refData(LicenceEntity::LICENCE_TYPE_STANDARD_NATIONAL);
        $application = m::mock(ApplicationEntity::class)
            ->makePartial()
            ->setId($applicationId)
            ->setGoodsOrPsv($goodsOrPsv)
            ->setLicenceType($licenceType);
        $trafficArea = m::mock(TrafficAreaEntity::class)
            ->makePartial()
            ->setId($trafficAreaId);
        $licence = m::mock(LicenceEntity::class)
            ->makePartial()
            ->setId($licenceId)
            ->setTrafficArea($trafficArea);
        $application->setLicence($licence);

        // expectations
        $this->applicationRepo
            ->shouldReceive('fetchById')
            ->once()
            ->with($applicationId)
            ->andReturn($application);

        $application
            ->shouldReceive('getLatestOutstandingApplicationFee')->withNoArgs()
            ->once()
            ->andReturn($applicationFee);

        $application
            ->shouldReceive('getLatestOutstandingInterimFee')->withNoArgs()
            ->once()
            ->andReturn($interimFee);

        $result = $this->sut->getOutstandingFeesForApplication($applicationId);

        $this->assertSame($fees, $result);
    }

    public function testGetOutstandingFeesForIrhpApplication(): void
    {
        $irhpApplicationId = 2;

        $irhpApplicationFee = self::getStubFee(99, 99.99);
        $fees = [$irhpApplicationFee];

        $irhpApplication = m::mock(IrhpApplicationEntity::class);

        // expectations
        $this->irhpApplicationRepo
            ->shouldReceive('fetchById')
            ->once()
            ->with($irhpApplicationId)
            ->andReturn($irhpApplication);

        $irhpApplication
            ->shouldReceive('getOutstandingFees')
            ->once()
            ->withNoArgs()
            ->andReturn($fees);

        $result = $this->sut->getOutstandingFeesForIrhpApplication($irhpApplicationId);

        $this->assertSame($fees, $result);
    }

    public function testGetOutstandingFeesForBrandNewApplication(): void
    {
        $applicationId = 69;
        $licenceId = 7;

        // mocks
        $application = m::mock(ApplicationEntity::class)
            ->makePartial()
            ->setId($applicationId)
            ->setGoodsOrPsv(null)
            ->setLicenceType(null);
        $licence = m::mock(LicenceEntity::class)
            ->makePartial()
            ->setId($licenceId);
        $application->setLicence($licence);

        // expectations
        $this->applicationRepo
            ->shouldReceive('fetchById')
            ->once()
            ->with($applicationId)
            ->andReturn($application);

        $application
            ->shouldReceive('getLatestOutstandingApplicationFee')->withNoArgs()
            ->once()
            ->andReturn(null);

        $application
            ->shouldReceive('getLatestOutstandingInterimFee')
            ->never(); // only called for Goods

        $result = $this->sut->getOutstandingFeesForApplication($applicationId);

        $this->assertSame([], $result);
    }

    /**
     * @param string $amount
     * @param array $fees array of FeeEntity
     * @param array $expected allocated amounts e.g. ['97' => '12.45', '98' => '0.05']
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('dpTestAllocatePayments')]
    public function testAllocatePayments(mixed $amount, array $feeSpecs, mixed $expected): void
    {
        $fees = array_map(static fn (array $spec) => self::getStubFee(...$spec), $feeSpecs);

        $this->assertSame($expected, $this->sut->allocatePayments($amount, $fees));
    }

    public static function dpTestAllocatePayments(): \Iterator
    {
        yield [
            '0.00',
            [
                ['10', '99.99'],
                ['11', '100.01', '2013-12-11', true],
            ],
            []
        ];
        yield [
            '200.00',
            [
                ['10', '99.99'],
                ['11', '100.01'],
            ],
            [
                '10' => '99.99',
                '11' => '100.01',
            ]
        ];
        yield [
            '200.00',
            [
                ['10', '99.99', '2015-09-04'],
                ['11', '50.01', '2015-09-02'],
                ['12', '100.00', '2015-09-02'],
                ['13', '100.00', '2015-09-05'],
            ],
            [
                '11' => '50.01',
                '12' => '100.00',
                '10' => '49.99',
            ]
        ];
        yield [
            '200.00',
            [
                // check tie-break on same invoicedDate
                ['1', '100.00', '2015-09-03'],
                ['2', '100.00', '2015-09-02'],
                ['3', '100.00', '2015-09-02'],
                ['4', '100.00', '2015-09-02'],
            ],
            [
                '2' => '100.00',
                '3' => '100.00',
            ]
        ];
    }

    public function testGetMinPaymentForFees(): void
    {
        $fees = [
            self::getStubFee('1', '5.00', '2015-09-03'),
            self::getStubFee('2', '10.00', '2015-09-01'),
            self::getStubFee('3', '15.00', '2015-09-02'),
        ];

        // minimum is total of fee2 + fee3 then 0.01 allocated to fee1
        $this->assertSame('25.01', $this->sut->getMinPaymentForFees($fees));
    }

    public function testGetTotalOutstanding(): void
    {
         $fees = [
            self::getStubFee('1', '99.99'),
            self::getStubFee('1', '99.99'),
         ];

         $this->assertSame('199.98', $this->sut->getTotalOutstanding($fees));
    }

    /**
     * @param string $amount
     * @param array $fees array of FeeEntity
     * @param string $expected formatted amount
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('overpaymentProvider')]
    public function testGetOverpaymentAmount(mixed $amount, array $feeSpecs, mixed $expected): void
    {
        $fees = array_map(static fn (array $spec) => self::getStubFee(...$spec), $feeSpecs);

        $this->assertSame($expected, $this->sut->getOverpaymentAmount($amount, $fees));
    }

    public static function overpaymentProvider(): \Iterator
    {
        yield 'no fees' => [
            '0.00',
            [],
            '0.00',
        ];
        yield 'underpayment' => [
            '0.00',
            [
                ['10', '99.99'],
                ['11', '100.01'],
            ],
            '-200.00',
        ];
        yield 'overpayment' => [
            '250',
            [
                ['10', '99.99'],
                ['11', '100.01'],
            ],
            '50.00',
        ];
    }

    public function testGetIdsFromFee(): void
    {
        $application  = m::mock(ApplicationEntity::class)->expects('getId')->withNoArgs()->andReturn(2)->getMock();
        $licence      = m::mock(LicenceEntity::class)->expects('getId')->withNoArgs()->andReturn(3)->getMock();
        $busReg       = m::mock(BusReg::class)->expects('getId')->withNoArgs()->andReturn(4)->getMock();
        $irfoGvPermit = m::mock(IrfoGvPermit::class)->expects('getId')->withNoArgs()->andReturn(5)->getMock();
        $irfoPsvAuth  = m::mock(IrfoPsvAuth::class)->expects('getId')->withNoArgs()->andReturn(6)->getMock();

        $fee = m::mock(FeeEntity::class)
            ->shouldReceive('getApplication')->withNoArgs()->twice()
            ->andReturn($application)
            ->shouldReceive('getLicence')->withNoArgs()->twice()
            ->andReturn($licence)
            ->shouldReceive('getBusReg')->withNoArgs()->twice()
            ->andReturn($busReg)
            ->shouldReceive('getIrfoGvPermit')->withNoArgs()->twice()
            ->andReturn($irfoGvPermit)
            ->shouldReceive('getIrfoPsvAuth')->withNoArgs()->twice()
            ->andReturn($irfoPsvAuth)
            ->getMock();

        $this->assertEquals(
            [
                'application' => 2,
                'licence' => 3,
                'busReg' => 4,
                'irfoGvPermit' => 5,
                'irfoPsvAuth' => 6,
            ],
            $this->sut->getIdsFromFee($fee)
        );
    }

    public function testGetTotalOutstandingFeeAmountForApplication(): void
    {
        $sut = m::mock(FeesHelperService::class)->makePartial();

        $mockFee1 = m::mock(FeeEntity::class)
            ->shouldReceive('getOutstandingAmount')->withNoArgs()
            ->andReturn(123.00)
            ->once()
            ->getMock();

        $mockFee2 = m::mock(FeeEntity::class)
            ->shouldReceive('getOutstandingAmount')->withNoArgs()
            ->andReturn(0.45)
            ->once()
            ->getMock();

        $sut->shouldReceive('getOutstandingFeesForApplication')
            ->with(1)
            ->andReturn([$mockFee1, $mockFee2])
            ->once()
            ->getMock();

        $this->assertEqualsWithDelta(123.45, $sut->getTotalOutstandingFeeAmountForApplication(1), PHP_FLOAT_EPSILON);
    }

    /**
     * Helper function to generate a stub fee entity
     *
     * @param int $id
     * @param string $amount
     * @return FeeEntity
     */
    private static function getStubFee(mixed $id, mixed $amount, string $invoicedDate = '2015-09-10', bool $isCancelled = false): mixed
    {
        $fee = m::mock(FeeEntity::class)->makePartial()
            ->setId($id)
            ->setGrossAmount($amount);
        $fee
            ->shouldReceive('getOutstandingAmount')->withNoArgs()
            ->andReturn($amount)
            ->shouldReceive('getInvoicedDateTime')->withNoArgs()
            ->andReturn(new \DateTime($invoicedDate))
            ->shouldReceive('isCancelled')->withNoArgs()
            ->andReturn($isCancelled);

        return $fee;
    }

    private function refData(mixed $id): m\MockInterface
    {
        return m::mock(RefData::class)
            ->makePartial()
            ->setId($id);
    }
}
