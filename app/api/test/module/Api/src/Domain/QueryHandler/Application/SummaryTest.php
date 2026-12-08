<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Domain\QueryHandler\Application;

use Doctrine\Common\Collections\ArrayCollection;
use Dvsa\Olcs\Api\Domain\QueryHandler\Application\Summary;
use Dvsa\Olcs\Api\Domain\Repository;
use Dvsa\Olcs\Api\Entity;
use Dvsa\Olcs\Transfer\Query\Application\Summary as Qry;
use Dvsa\OlcsTest\Api\Domain\QueryHandler\QueryHandlerTestCase;
use Mockery as m;
use Dvsa\Olcs\Api\Entity\System\RefData;
use Dvsa\Olcs\Api\Entity\Fee\Fee;

#[\PHPUnit\Framework\Attributes\CoversClass(\Dvsa\Olcs\Api\Domain\QueryHandler\Application\Summary::class)]
final class SummaryTest extends QueryHandlerTestCase
{
    public $mockCaseRepo;
    /** @var  Summary */
    protected $sut;

    /** @var m\MockInterface */
    private $mockAppRepo;
    /** @var m\MockInterface */
    private $mockFeeRepo;

    public function setUp(): void
    {
        $this->sut = new Summary();
        $this->mockRepo('Application', Repository\Application::class);
        $this->mockRepo('Fee', Repository\Fee::class);
        $this->mockRepo('Cases', Repository\Cases::class);

        parent::setUp();

        $this->mockFeeRepo = $this->repoMap['Fee'];
        $this->mockAppRepo = $this->repoMap['Application'];
        $this->mockCaseRepo = $this->repoMap['Cases'];
    }

    public function testHandleQuery(): void
    {
        $query = Qry::create(['id' => 111]);

        $mockRefData = m::mock(Entity\System\RefData::class);
        $mockRefData->expects('getId')->withNoArgs()->andReturn('apsts_consideration');
        /** @var Entity\Application\Application|m\MockInterface $mockApplication */
        $mockApplication = m::mock(Entity\Application\Application::class)->makePartial();
        $mockApplication->expects('serialize')->andReturn(['foo' => 'bar']);
        $mockApplication->expects('canAddOperatingCentresEvidence')->withNoArgs()->andReturn(true);
        $mockApplication->expects('canAddFinancialEvidence')->withNoArgs()->andReturn(true);
        $mockApplication->expects('getStatus')->withNoArgs()->andReturn($mockRefData);

        $tm1 = m::mock(Entity\Tm\TransportManagerApplication::class)->makePartial();
        $tm1->setTmApplicationStatus(
            new Entity\System\RefData(Entity\Tm\TransportManagerApplication::STATUS_AWAITING_SIGNATURE)
        );
        $tm1->setAction('A');

        $tms = new ArrayCollection();
        $tms->add($tm1);

        $mockApplication->setId(111);
        $mockApplication->setWasAutoGranted(false);
        $mockApplication->setIsVariation(0);
        $mockApplication->setAuthSignature(0);
        $licenceType = m::mock(RefData::class);
        $mockApplication->shouldReceive('getLicenceType')->withNoArgs()->twice()->andReturn($licenceType);
        $licenceType->shouldReceive('getId')->withNoArgs()->twice()
            ->andReturn(Entity\Licence\Licence::LICENCE_TYPE_STANDARD_NATIONAL);
        $mockApplication->expects('getTransportManagers')->withNoArgs()->andReturn($tms);
        $mockApplication->setDocuments(new ArrayCollection());
        $mockApplication->expects('getLatestOutstandingApplicationFee')->withNoArgs()->andReturn(new \stdClass());

        $this->mockAppRepo->shouldReceive('fetchUsingId')
            ->once()
            ->with($query)
            ->andReturn($mockApplication);
        $refdataReference = m::mock(RefData::class);
        $this->mockAppRepo->expects('getRefdataReference')->with('apsts_consideration')->andReturn($refdataReference);
        $refdataReference->shouldReceive('getId')->withNoArgs()
            ->once()
            ->andReturn('apsts_consideration');

        $mockFee = m::mock(Fee::class)->shouldReceive('getLatestPaymentRef')->withNoArgs()->andReturn('ref')->once()->getMock();
        $this->mockFeeRepo->shouldReceive('fetchLatestPaidFeeByApplicationId')->with(111)->andReturn($mockFee)->once();
        $this->mockCaseRepo->expects('fetchOpenCasesForApplication')->with(111)->andReturn([]);

        $result = $this->sut->handleQuery($query);

        $this->assertEquals(
            [
                'foo' => 'bar',
                'actions' => [
                    'PRINT_SIGN_RETURN' => 'PRINT_SIGN_RETURN',
                    'SUPPLY_SUPPORTING_EVIDENCE' => [
                        'MISSING_EVIDENCE_OC',
                        'markup-financial-standing-proof'
                    ],
                    'APPROVE_TM' => 'APPROVE_TM'
                ],
                'reference' => 'ref',
                'outstandingFee' => true,
                'canWithdraw' => true,
                'wasAutoGranted' => false,
                'autoGrantChanges' => []
            ],
            $result->serialize()
        );
    }

    public function testHandleQueryDigitallySigned(): void
    {
        $query = Qry::create(['id' => 111]);

        /** @var Entity\Application\Application|m\MockInterface $mockApplication */
        $mockApplication = m::mock(Entity\Application\Application::class)->makePartial();
        $mockApplication->expects('isDigitallySigned')->withNoArgs()->andReturn(true);
        $mockApplication->expects('serialize')->andReturn(['foo' => 'bar']);
        $mockApplication->expects('canAddOperatingCentresEvidence')->withNoArgs()->andReturn(true);
        $mockApplication->expects('canAddFinancialEvidence')->withNoArgs()->andReturn(true);

        $mockRefData = m::mock(Entity\System\RefData::class);
        $mockRefData->expects('getId')->withNoArgs()->andReturn('apsts_consideration');

        $mockApplication->expects('getStatus')->withNoArgs()->andReturn(
            $mockRefData
        );

        $tm1 = m::mock(Entity\Tm\TransportManagerApplication::class)->makePartial();
        $tm1->setTmApplicationStatus(
            new Entity\System\RefData(Entity\Tm\TransportManagerApplication::STATUS_AWAITING_SIGNATURE)
        );
        $tm1->setAction('A');

        $tms = new ArrayCollection();
        $tms->add($tm1);

        $mockApplication->setId(111);
        $mockApplication->setIsVariation(0);
        $mockApplication->setWasAutoGranted(false);
        $mockApplication->setAuthSignature(0);
        $licenceType = m::mock(RefData::class);
        $mockApplication->shouldReceive('getLicenceType')->withNoArgs()->twice()->andReturn($licenceType);
        $licenceType->shouldReceive('getId')->withNoArgs()->twice()
            ->andReturn(Entity\Licence\Licence::LICENCE_TYPE_STANDARD_NATIONAL);
        $mockApplication->expects('getTransportManagers')->withNoArgs()->andReturn($tms);
        $mockApplication->setDocuments(new ArrayCollection());
        $mockApplication->expects('getLatestOutstandingApplicationFee')->withNoArgs()->andReturn(new \stdClass());

        $this->mockAppRepo->shouldReceive('fetchUsingId')
            ->once()
            ->with($query)
            ->andReturn($mockApplication);

        $refdataReference = m::mock(RefData::class);
        $this->mockAppRepo->expects('getRefdataReference')->with('apsts_consideration')->andReturn($refdataReference);
        $refdataReference->shouldReceive('getId')->withNoArgs()
            ->once()
            ->andReturn('apsts_consideration');
        $mockFee = m::mock(Fee::class)->shouldReceive('getLatestPaymentRef')->withNoArgs()->andReturn('ref')->once()->getMock();
        $this->mockFeeRepo->shouldReceive('fetchLatestPaidFeeByApplicationId')->with(111)->andReturn($mockFee)->once();
        $this->mockCaseRepo->expects('fetchOpenCasesForApplication')->with(111)->andReturn([]);

        $result = $this->sut->handleQuery($query);

        $this->assertEquals(
            [
                'foo' => 'bar',
                'actions' => [
                    'SUPPLY_SUPPORTING_EVIDENCE' => [
                        'MISSING_EVIDENCE_OC',
                        'markup-financial-standing-proof'
                    ],
                    'APPROVE_TM' => 'APPROVE_TM'
                ],
                'reference' => 'ref',
                'outstandingFee' => true,
                'canWithdraw' => true,
                'wasAutoGranted' => false,
                'autoGrantChanges' => []
            ],
            $result->serialize()
        );
    }

    public function testHandleQueryWithDocs(): void
    {
        $query = Qry::create(['id' => 111]);

        $mockRefData = m::mock(Entity\System\RefData::class);
        $mockRefData->expects('getId')->withNoArgs()->andReturn('apsts_consideration');

        /** @var Entity\Application\Application|m\MockInterface $mockApplication */
        $mockApplication = m::mock(Entity\Application\Application::class)->makePartial();
        $mockApplication->expects('serialize')->andReturn(['foo' => 'bar']);
        $mockApplication->expects('canAddOperatingCentresEvidence')->withNoArgs()->andReturn(true);
        $mockApplication->expects('canAddFinancialEvidence')->withNoArgs()->andReturn(false);

        $mockApplication->expects('getStatus')->withNoArgs()->andReturn(
            $mockRefData
        );

        $tm1 = m::mock(Entity\Tm\TransportManagerApplication::class)->makePartial();
        $tm1->setTmApplicationStatus(
            new Entity\System\RefData(Entity\Tm\TransportManagerApplication::STATUS_AWAITING_SIGNATURE)
        );
        $tm1->setAction('A');

        $tms = new ArrayCollection();
        $tms->add($tm1);

        $mockApplication->setId(111);
        $mockApplication->setIsVariation(0);
        $mockApplication->setWasAutoGranted(false);
        $mockApplication->setAuthSignature(0);
        $licenceType = m::mock(RefData::class);
        $mockApplication->shouldReceive('getLicenceType')->withNoArgs()->twice()->andReturn($licenceType);
        $licenceType->shouldReceive('getId')->withNoArgs()->twice()
            ->andReturn(Entity\Licence\Licence::LICENCE_TYPE_STANDARD_NATIONAL);
        $mockApplication->expects('getTransportManagers')->withNoArgs()->andReturn($tms);
        $mockApplication->expects('getLatestOutstandingApplicationFee')->withNoArgs()->andReturn(null);

        $docs = new ArrayCollection();
        $docs->add(m::mock());

        $this->mockAppRepo->shouldReceive('fetchUsingId')
            ->once()
            ->with($query)
            ->andReturn($mockApplication);
        $refdataReference = m::mock(RefData::class);
        $this->mockAppRepo->expects('getRefdataReference')->with('apsts_consideration')->andReturn($refdataReference);
        $refdataReference->shouldReceive('getId')->withNoArgs()
            ->once()
            ->andReturn('apsts_consideration');
        $this->mockFeeRepo->shouldReceive('fetchLatestPaidFeeByApplicationId')->with(111)->andReturn([])->once();
        $this->mockCaseRepo->expects('fetchOpenCasesForApplication')->with(111)->andReturn([]);

        $result = $this->sut->handleQuery($query);

        $this->assertEquals(
            [
                'foo' => 'bar',
                'actions' => [
                    'PRINT_SIGN_RETURN' => 'PRINT_SIGN_RETURN',
                    'SUPPLY_SUPPORTING_EVIDENCE' => [
                        'MISSING_EVIDENCE_OC'
                    ],
                    'APPROVE_TM' => 'APPROVE_TM'
                ],
                'reference' => '',
                'outstandingFee' => false,
                'canWithdraw' => true,
                'wasAutoGranted' => false,
                'autoGrantChanges' => []
            ],
            $result->serialize()
        );
    }

    public function testHandleQueryWithPsv(): void
    {
        $query = Qry::create(['id' => 111]);

        $mockRefData = m::mock(Entity\System\RefData::class);
        $mockRefData->expects('getId')->withNoArgs()->andReturn('apsts_consideration');

        /** @var Entity\Application\Application|m\MockInterface $mockApplication */
        $mockApplication = m::mock(Entity\Application\Application::class)->makePartial();
        $mockApplication->expects('serialize')->andReturn(['foo' => 'bar']);
        $mockApplication->shouldReceive('isPsv')->withNoArgs()->twice()->andReturn(true);
        $mockApplication->expects('canAddOperatingCentresEvidence')->withNoArgs()->andReturn(false);
        $mockApplication->expects('canAddFinancialEvidence')->withNoArgs()->andReturn(false);

        $mockApplication->expects('getStatus')->withNoArgs()->andReturn(
            $mockRefData
        );

        $tm1 = m::mock(Entity\Tm\TransportManagerApplication::class)->makePartial();
        $tm1->setTmApplicationStatus(
            new Entity\System\RefData(Entity\Tm\TransportManagerApplication::STATUS_AWAITING_SIGNATURE)
        );
        $tm1->setAction('A');

        $tms = new ArrayCollection();
        $tms->add($tm1);

        $mockApplication->setId(111);
        $mockApplication->setWasAutoGranted(false);
        $mockApplication->setIsVariation(0);
        $mockApplication->setAuthSignature(0);
        $licenceType = m::mock(RefData::class);
        $mockApplication->shouldReceive('getLicenceType')->withNoArgs()->times(6)->andReturn($licenceType);
        $licenceType->shouldReceive('getId')->withNoArgs()->times(4)
            ->andReturn(Entity\Licence\Licence::LICENCE_TYPE_STANDARD_NATIONAL);
        $mockApplication->expects('getTransportManagers')->withNoArgs()->andReturn($tms);
        $mockApplication->expects('getLatestOutstandingApplicationFee')->withNoArgs()->andReturn(null);

        $this->mockAppRepo->shouldReceive('fetchUsingId')
            ->once()
            ->with($query)
            ->andReturn($mockApplication);
        $refdataReference = m::mock(RefData::class);
        $this->mockAppRepo->expects('getRefdataReference')->with('apsts_consideration')->andReturn($refdataReference);
        $refdataReference->shouldReceive('getId')->withNoArgs()
            ->once()
            ->andReturn('apsts_consideration');

        $this->mockFeeRepo->shouldReceive('fetchLatestPaidFeeByApplicationId')->with(111)->andReturn([])->once();
        $this->mockCaseRepo->expects('fetchOpenCasesForApplication')->with(111)->andReturn([]);

        $result = $this->sut->handleQuery($query);

        $this->assertEquals(
            [
                'foo' => 'bar',
                'actions' => [
                    'PRINT_SIGN_RETURN' => 'PRINT_SIGN_RETURN',
                    'APPROVE_TM' => 'APPROVE_TM'
                ],
                'reference' => '',
                'outstandingFee' => false,
                'canWithdraw' => true,
                'wasAutoGranted' => false,
                'autoGrantChanges' => []
            ],
            $result->serialize()
        );
    }

    public function testHandleQueryWithDocs2(): void
    {
        $query = Qry::create(['id' => 111]);

        $mockRefData = m::mock(Entity\System\RefData::class);
        $mockRefData->expects('getId')->withNoArgs()->andReturn('apsts_consideration');

        /** @var Entity\Application\Application|m\MockInterface $mockApplication */
        $mockApplication = m::mock(Entity\Application\Application::class)->makePartial();
        $mockApplication->expects('serialize')->andReturn(['foo' => 'bar']);
        $mockApplication->expects('canAddOperatingCentresEvidence')->withNoArgs()->andReturn(true);
        $mockApplication->expects('canAddFinancialEvidence')->withNoArgs()->andReturn(false);

        $mockApplication->expects('getStatus')->withNoArgs()->andReturn(
            $mockRefData
        );

        $tm1 = m::mock(Entity\Tm\TransportManagerApplication::class)->makePartial();
        $tm1->setTmApplicationStatus(
            new Entity\System\RefData(Entity\Tm\TransportManagerApplication::STATUS_AWAITING_SIGNATURE)
        );
        $tm1->setAction('A');

        $tms = new ArrayCollection();
        $tms->add($tm1);

        $mockApplication->setId(111);
        $mockApplication->setIsVariation(0);
        $mockApplication->setWasAutoGranted(false);
        $mockApplication->setAuthSignature(0);
        $licenceType = m::mock(RefData::class);
        $mockApplication->shouldReceive('getLicenceType')->withNoArgs()->twice()->andReturn($licenceType);
        $licenceType->shouldReceive('getId')->withNoArgs()->twice()
            ->andReturn(Entity\Licence\Licence::LICENCE_TYPE_STANDARD_NATIONAL);
        $mockApplication->expects('getTransportManagers')->withNoArgs()->andReturn($tms);
        $mockApplication->expects('getLatestOutstandingApplicationFee')->withNoArgs()->andReturn(null);

        $this->mockAppRepo->shouldReceive('fetchUsingId')
            ->once()
            ->with($query)
            ->andReturn($mockApplication);
        $refdataReference = m::mock(RefData::class);
        $this->mockAppRepo->expects('getRefdataReference')->with('apsts_consideration')->andReturn($refdataReference);
        $refdataReference->shouldReceive('getId')->withNoArgs()
            ->once()
            ->andReturn('apsts_consideration');

        $mockFee = m::mock(Fee::class)->shouldReceive('getLatestPaymentRef')->withNoArgs()->andReturn('ref')->once()->getMock();
        $this->mockFeeRepo->shouldReceive('fetchLatestPaidFeeByApplicationId')->with(111)->andReturn($mockFee)->once();
        $this->mockCaseRepo->expects('fetchOpenCasesForApplication')->with(111)->andReturn([]);

        $result = $this->sut->handleQuery($query);

        $this->assertEquals(
            [
                'foo' => 'bar',
                'actions' => [
                    'PRINT_SIGN_RETURN' => 'PRINT_SIGN_RETURN',
                    'SUPPLY_SUPPORTING_EVIDENCE' => [
                        'MISSING_EVIDENCE_OC'
                    ],
                    'APPROVE_TM' => 'APPROVE_TM'
                ],
                'reference' => 'ref',
                'outstandingFee' => false,
                'canWithdraw' => true,
                'wasAutoGranted' => false,
                'autoGrantChanges' => []
            ],
            $result->serialize()
        );
    }

    public function testHandleQueryNoNeedToSign(): void
    {
        $query = Qry::create(['id' => 111]);

        $mockRefData = m::mock(Entity\System\RefData::class);
        $mockRefData->expects('getId')->withNoArgs()->andReturn('apsts_consideration');

        /** @var Entity\Application\Application|m\MockInterface $mockApplication */
        $mockApplication = m::mock(Entity\Application\Application::class)->makePartial();
        $mockApplication->expects('serialize')->andReturn(['foo' => 'bar']);
        $mockApplication->expects('canAddOperatingCentresEvidence')->withNoArgs()->andReturn(true);
        $mockApplication->expects('canAddFinancialEvidence')->withNoArgs()->andReturn(true);

        $mockApplication->expects('getStatus')->withNoArgs()->andReturn(
            $mockRefData
        );

        $tm1 = m::mock(Entity\Tm\TransportManagerApplication::class)->makePartial();
        $tm1->setTmApplicationStatus(
            new Entity\System\RefData(Entity\Tm\TransportManagerApplication::STATUS_AWAITING_SIGNATURE)
        );
        $tm1->setAction('A');

        $tms = new ArrayCollection();
        $tms->add($tm1);

        $mockApplication->setId(111);
        $mockApplication->setWasAutoGranted(false);
        $mockApplication->setIsVariation(0);
        $mockApplication->setAuthSignature(1);
        $mockApplication->expects('getTransportManagers')->withNoArgs()->andReturn($tms);
        $licenceType = m::mock(RefData::class);
        $mockApplication->shouldReceive('getLicenceType')->withNoArgs()->twice()->andReturn($licenceType);
        $licenceType->shouldReceive('getId')->withNoArgs()->twice()
            ->andReturn(Entity\Licence\Licence::LICENCE_TYPE_STANDARD_NATIONAL);
        $mockApplication->setDocuments(new ArrayCollection());
        $mockApplication->expects('getLatestOutstandingApplicationFee')->withNoArgs()->andReturn(null);

        $this->mockAppRepo->shouldReceive('fetchUsingId')
            ->once()
            ->with($query)
            ->andReturn($mockApplication);
        $refdataReference = m::mock(RefData::class);
        $this->mockAppRepo->expects('getRefdataReference')->with('apsts_consideration')->andReturn($refdataReference);
        $refdataReference->shouldReceive('getId')->withNoArgs()
            ->once()
            ->andReturn('apsts_consideration');

        $mockFee = m::mock(Fee::class)->shouldReceive('getLatestPaymentRef')->withNoArgs()->andReturn('ref')->once()->getMock();
        $this->mockFeeRepo->shouldReceive('fetchLatestPaidFeeByApplicationId')->with(111)->andReturn($mockFee)->once();
        $this->mockCaseRepo->expects('fetchOpenCasesForApplication')->with(111)->andReturn([]);

        $result = $this->sut->handleQuery($query);

        $this->assertEquals(
            [
                'foo' => 'bar',
                'actions' => [
                    'SUPPLY_SUPPORTING_EVIDENCE' => [
                        'MISSING_EVIDENCE_OC',
                        'markup-financial-standing-proof'
                    ],
                    'APPROVE_TM' => 'APPROVE_TM'
                ],
                'reference' => 'ref',
                'outstandingFee' => false,
                'canWithdraw' => true,
                'wasAutoGranted' => false,
                'autoGrantChanges' => []
            ],
            $result->serialize()
        );
    }

    public function testHandleQueryVariation(): void
    {
        $query = Qry::create(['id' => 111]);

        $mockRefData = m::mock(Entity\System\RefData::class);
        $mockRefData->expects('getId')->withNoArgs()->andReturn('apsts_valid');

        /** @var Entity\Application\Application|m\MockInterface $mockApplication */
        $mockApplication = m::mock(Entity\Application\Application::class)->makePartial();
        $mockApplication->expects('serialize')->andReturn(['foo' => 'bar']);
        $mockApplication->expects('canAddOperatingCentresEvidence')->withNoArgs()->andReturn(true);
        $mockApplication->expects('canAddFinancialEvidence')->withNoArgs()->andReturn(true);

        $mockApplication->expects('getStatus')->withNoArgs()->andReturn(
            $mockRefData
        );

        $tm1 = m::mock(Entity\Tm\TransportManagerApplication::class)->makePartial();
        $tm1->setTmApplicationStatus(
            new Entity\System\RefData(Entity\Tm\TransportManagerApplication::STATUS_AWAITING_SIGNATURE)
        );
        $tm1->setAction('A');

        $tms = new ArrayCollection();
        $tms->add($tm1);

        $mockApplication->setId(111);
        $mockApplication->setWasAutoGranted(false);
        $mockApplication->setIsVariation(1);
        $mockApplication->setAuthSignature(1);
        $licenceType = m::mock(RefData::class);
        $mockApplication->shouldReceive('getLicenceType')->withNoArgs()->twice()->andReturn($licenceType);
        $licenceType->shouldReceive('getId')->withNoArgs()->twice()
            ->andReturn(Entity\Licence\Licence::LICENCE_TYPE_STANDARD_NATIONAL);
        $mockApplication->expects('getTransportManagers')->withNoArgs()->andReturn($tms);
        $mockApplication->setDocuments(new ArrayCollection());
        $mockApplication->expects('getLatestOutstandingApplicationFee')->withNoArgs()->andReturn(null);

        $this->mockAppRepo->shouldReceive('fetchUsingId')
            ->once()
            ->with($query)
            ->andReturn($mockApplication);

        $refdataReference = m::mock(RefData::class);
        $this->mockAppRepo->expects('getRefdataReference')->with('apsts_consideration')->andReturn($refdataReference);
        $refdataReference->shouldReceive('getId')->withNoArgs()
            ->once()
            ->andReturn('apsts_consideration');
        $mockFee = m::mock(Fee::class)->shouldReceive('getLatestPaymentRef')->withNoArgs()->andReturn('ref')->once()->getMock();
        $this->mockFeeRepo->shouldReceive('fetchLatestPaidFeeByApplicationId')->with(111)->andReturn($mockFee)->once();
        $this->mockCaseRepo->expects('fetchOpenCasesForApplication')->with(111)->andReturn([]);

        $result = $this->sut->handleQuery($query);

        $this->assertEquals(
            [
                'foo' => 'bar',
                'actions' => [
                    'SUPPLY_SUPPORTING_EVIDENCE' => [
                        'MISSING_EVIDENCE_OC',
                        'markup-financial-standing-proof'
                    ],
                    'APPROVE_TM' => 'APPROVE_TM'
                ],
                'reference' => 'ref',
                'outstandingFee' => false,
                'canWithdraw' => false,
                'wasAutoGranted' => false,
                'autoGrantChanges' => []
            ],
            $result->serialize()
        );
    }

    public function testHandleQueryVariationBundleKeepsAddedAndUpdatedTransportManagersWhenTheTransportManagerListIsLoaded(): void
    {
        $query = Qry::create(['id' => 111]);

        $mockRefData = m::mock(Entity\System\RefData::class);
        $mockRefData->expects('getId')->withNoArgs()->andReturn('apsts_valid');

        $added = $this->transportManagerApplication('A');
        $updated = $this->transportManagerApplication('U');
        $deleted = $this->transportManagerApplication('D');

        $kept = null;

        /** @var Entity\Application\Application|m\MockInterface $mockApplication */
        $mockApplication = m::mock(Entity\Application\Application::class)->makePartial();
        $mockApplication->shouldReceive('serialize')
            ->once()
            ->andReturnUsing(
                function (array $bundle) use ($added, $updated, $deleted, &$kept) {
                    $kept = (new ArrayCollection([$deleted, $added, $updated]))
                        ->matching($bundle['transportManagers']['criteria'])
                        ->getValues();

                    return ['foo' => 'bar'];
                }
            );
        $mockApplication->expects('canAddOperatingCentresEvidence')->withNoArgs()->andReturn(false);
        $mockApplication->expects('canAddFinancialEvidence')->withNoArgs()->andReturn(false);
        $mockApplication->expects('getStatus')->withNoArgs()->andReturn($mockRefData);
        $mockApplication->setId(111);
        $mockApplication->setWasAutoGranted(false);
        $mockApplication->setIsVariation(1);
        $mockApplication->setAuthSignature(1);
        $licenceType = m::mock(RefData::class);
        $mockApplication->shouldReceive('getLicenceType')->withNoArgs()->twice()->andReturn($licenceType);
        $licenceType->shouldReceive('getId')->withNoArgs()->twice()
            ->andReturn(Entity\Licence\Licence::LICENCE_TYPE_STANDARD_NATIONAL);
        $mockApplication->expects('getTransportManagers')->withNoArgs()->andReturn(new ArrayCollection([$added]));
        $mockApplication->setDocuments(new ArrayCollection());
        $mockApplication->expects('getLatestOutstandingApplicationFee')->withNoArgs()->andReturn(null);

        $this->mockAppRepo->shouldReceive('fetchUsingId')
            ->once()
            ->with($query)
            ->andReturn($mockApplication);
        $refdataReference = m::mock(RefData::class);
        $this->mockAppRepo->expects('getRefdataReference')->with('apsts_consideration')->andReturn($refdataReference);
        $refdataReference->expects('getId')->withNoArgs()->andReturn('apsts_consideration');
        $this->mockFeeRepo->expects('fetchLatestPaidFeeByApplicationId')->with(111)->andReturn(null);
        $this->mockCaseRepo->expects('fetchOpenCasesForApplication')->with(111)->andReturn([]);

        $result = $this->sut->handleQuery($query)->serialize();

        $this->assertSame('APPROVE_TM', $result['actions']['APPROVE_TM']);
        $this->assertSame([$added, $updated], $kept);
    }

    private function transportManagerApplication(string $action): m\MockInterface
    {
        $tm = m::mock(Entity\Tm\TransportManagerApplication::class)->makePartial();
        $tm->setTmApplicationStatus(
            new Entity\System\RefData(Entity\Tm\TransportManagerApplication::STATUS_AWAITING_SIGNATURE)
        );
        $tm->setAction($action);

        return $tm;
    }

    public function testHandleQueryVariationUnchangedFinancialEvidence(): void
    {
        $query = Qry::create(['id' => 111]);

        $mockRefData = m::mock(Entity\System\RefData::class);
        $mockRefData->expects('getId')->withNoArgs()->andReturn('apsts_valid');

        /** @var Entity\Application\Application|m\MockInterface $mockApplication */
        $mockApplication = m::mock(Entity\Application\Application::class)->makePartial();
        $mockApplication->expects('serialize')->andReturn(['foo' => 'bar']);
        $mockApplication->expects('canAddOperatingCentresEvidence')->withNoArgs()->andReturn(true);
        $mockApplication->expects('canAddFinancialEvidence')->withNoArgs()->andReturn(false);

        $mockApplication->expects('getStatus')->withNoArgs()->andReturn(
            $mockRefData
        );

        $tm1 = m::mock(Entity\Tm\TransportManagerApplication::class)->makePartial();
        $tm1->setTmApplicationStatus(
            new Entity\System\RefData(Entity\Tm\TransportManagerApplication::STATUS_AWAITING_SIGNATURE)
        );
        $tm1->setAction('A');

        $tms = new ArrayCollection();
        $tms->add($tm1);

        $mockApplication->setId(111);
        $mockApplication->setWasAutoGranted(false);
        $mockApplication->setIsVariation(1);
        $mockApplication->setAuthSignature(1);
        $licenceType = m::mock(RefData::class);
        $mockApplication->shouldReceive('getLicenceType')->withNoArgs()->twice()->andReturn($licenceType);
        $licenceType->shouldReceive('getId')->withNoArgs()->twice()
            ->andReturn(Entity\Licence\Licence::LICENCE_TYPE_STANDARD_NATIONAL);
        $mockApplication->expects('getTransportManagers')->withNoArgs()->andReturn($tms);
        $mockApplication->setDocuments(new ArrayCollection());
        $mockApplication->expects('getLatestOutstandingApplicationFee')->withNoArgs()->andReturn(null);

        $mockFee = m::mock(Fee::class)->shouldReceive('getLatestPaymentRef')->withNoArgs()->andReturn('ref')->once()->getMock();
        $this->mockFeeRepo->shouldReceive('fetchLatestPaidFeeByApplicationId')->with(111)->andReturn($mockFee)->once();
        $this->mockCaseRepo->expects('fetchOpenCasesForApplication')->with(111)->andReturn([$this->createStub(Entity\Cases\Cases::class), $this->createStub(Entity\Cases\Cases::class)]);

        $this->mockAppRepo->shouldReceive('fetchUsingId')
            ->once()
            ->with($query)
            ->andReturn($mockApplication);
        $refdataReference = m::mock(RefData::class);
        $this->mockAppRepo->expects('getRefdataReference')->with('apsts_consideration')->andReturn($refdataReference);
        $refdataReference->shouldReceive('getId')->withNoArgs()
            ->once()
            ->andReturn('apsts_consideration');
        $result = $this->sut->handleQuery($query);

        $this->assertEquals(
            [
                'foo' => 'bar',
                'actions' => [
                    'SUPPLY_SUPPORTING_EVIDENCE' => [
                        'MISSING_EVIDENCE_OC'
                    ],
                    'APPROVE_TM' => 'APPROVE_TM'
                ],
                'reference' => 'ref',
                'outstandingFee' => false,
                'canWithdraw' => false,
                'wasAutoGranted' => false,
                'autoGrantChanges' => []
            ],
            $result->serialize()
        );
    }

    public function testHandleQueryVariationUpdatedOcWithIncrease(): void
    {
        $query = Qry::create(['id' => 111]);

        $mockRefData = m::mock(Entity\System\RefData::class);
        $mockRefData->expects('getId')->withNoArgs()->andReturn('apsts_consideration');

        /** @var Entity\Application\Application|m\MockInterface $mockApplication */
        $mockApplication = m::mock(Entity\Application\Application::class)->makePartial();
        $mockApplication->expects('serialize')->andReturn(['foo' => 'bar']);
        $mockApplication->expects('canAddOperatingCentresEvidence')->withNoArgs()->andReturn(true);
        $mockApplication->expects('canAddFinancialEvidence')->withNoArgs()->andReturn(false);

        $mockApplication->expects('getStatus')->withNoArgs()->andReturn(
            $mockRefData
        );

        /** @var Entity\Licence\LicenceOperatingCentre $loc */
        $loc = m::mock(Entity\Licence\LicenceOperatingCentre::class)->makePartial();
        $loc->setNoOfVehiclesRequired(10);

        $tm1 = m::mock(Entity\Tm\TransportManagerApplication::class)->makePartial();
        $tm1->setTmApplicationStatus(
            new Entity\System\RefData(Entity\Tm\TransportManagerApplication::STATUS_AWAITING_SIGNATURE)
        );
        $tm1->setAction('U');

        $tms = new ArrayCollection();
        $tms->add($tm1);

        $mockApplication->setId(111);
        $mockApplication->setWasAutoGranted(false);
        $mockApplication->setIsVariation(1);
        $mockApplication->setAuthSignature(1);
        $licenceType = m::mock(RefData::class);
        $mockApplication->shouldReceive('getLicenceType')->withNoArgs()->twice()->andReturn($licenceType);
        $licenceType->shouldReceive('getId')->withNoArgs()->twice()
            ->andReturn(Entity\Licence\Licence::LICENCE_TYPE_STANDARD_NATIONAL);
        $mockApplication->expects('getTransportManagers')->withNoArgs()->andReturn($tms);
        $mockApplication->setDocuments(new ArrayCollection());
        $mockApplication->expects('getLatestOutstandingApplicationFee')->withNoArgs()->andReturn(null);

        $this->mockAppRepo->shouldReceive('fetchUsingId')
            ->once()
            ->with($query)
            ->andReturn($mockApplication);
        $refdataReference = m::mock(RefData::class);
        $this->mockAppRepo->expects('getRefdataReference')->with('apsts_consideration')->andReturn($refdataReference);
        $refdataReference->shouldReceive('getId')->withNoArgs()
            ->once()
            ->andReturn('apsts_consideration');
        $mockFee = m::mock(Fee::class)->shouldReceive('getLatestPaymentRef')->withNoArgs()->andReturn('ref')->once()->getMock();
        $this->mockFeeRepo->shouldReceive('fetchLatestPaidFeeByApplicationId')->with(111)->andReturn($mockFee)->once();
        $this->mockCaseRepo->expects('fetchOpenCasesForApplication')->with(111)->andReturn([]);

        $result = $this->sut->handleQuery($query);

        $this->assertEquals(
            [
                'foo' => 'bar',
                'actions' => [
                    'SUPPLY_SUPPORTING_EVIDENCE' => [
                        'MISSING_EVIDENCE_OC'
                    ],
                    'APPROVE_TM' => 'APPROVE_TM'
                ],
                'reference' => 'ref',
                'outstandingFee' => false,
                'canWithdraw' => true,
                'wasAutoGranted' => false,
                'autoGrantChanges' => []
            ],
            $result->serialize()
        );
    }

    public function testHandleQueryVariationUpdatedOcWithoutIncrease(): void
    {
        $query = Qry::create(['id' => 111]);

        $mockRefData = m::mock(Entity\System\RefData::class);
        $mockRefData->expects('getId')->withNoArgs()->andReturn('apsts_valid');

        /** @var Entity\Application\Application|m\MockInterface $mockApplication */
        $mockApplication = m::mock(Entity\Application\Application::class)->makePartial();
        $mockApplication->expects('serialize')->andReturn(['foo' => 'bar']);
        $mockApplication->expects('canAddOperatingCentresEvidence')->withNoArgs()->andReturn(false);
        $mockApplication->expects('canAddFinancialEvidence')->withNoArgs()->andReturn(false);

        $mockApplication->expects('getStatus')->withNoArgs()->andReturn(
            $mockRefData
        );

        /** @var Entity\Licence\LicenceOperatingCentre $loc */
        $loc = m::mock(Entity\Licence\LicenceOperatingCentre::class)->makePartial();
        $loc->setNoOfVehiclesRequired(10);
        $loc->setNoOfTrailersRequired(10);

        $tm1 = m::mock(Entity\Tm\TransportManagerApplication::class)->makePartial();
        $tm1->setTmApplicationStatus(
            new Entity\System\RefData(Entity\Tm\TransportManagerApplication::STATUS_AWAITING_SIGNATURE)
        );
        $tm1->setAction('A');

        $tms = new ArrayCollection();
        $tms->add($tm1);

        $mockApplication->setId(111);
        $mockApplication->setWasAutoGranted(false);
        $mockApplication->setIsVariation(1);
        $mockApplication->setAuthSignature(1);
        $licenceType = m::mock(RefData::class);
        $mockApplication->shouldReceive('getLicenceType')->withNoArgs()->twice()->andReturn($licenceType);
        $licenceType->shouldReceive('getId')->withNoArgs()->twice()
            ->andReturn(Entity\Licence\Licence::LICENCE_TYPE_STANDARD_NATIONAL);
        $mockApplication->expects('getTransportManagers')->withNoArgs()->andReturn($tms);
        $mockApplication->setDocuments(new ArrayCollection());
        $mockApplication->expects('getLatestOutstandingApplicationFee')->withNoArgs()->andReturn(null);

        $this->mockAppRepo->shouldReceive('fetchUsingId')
            ->once()
            ->with($query)
            ->andReturn($mockApplication);
        $refdataReference = m::mock(RefData::class);
        $this->mockAppRepo->expects('getRefdataReference')->with('apsts_consideration')->andReturn($refdataReference);
        $refdataReference->shouldReceive('getId')->withNoArgs()
            ->once()
            ->andReturn('apsts_consideration');
        $mockFee = m::mock(Fee::class)->shouldReceive('getLatestPaymentRef')->withNoArgs()->andReturn('ref')->once()->getMock();
        $this->mockFeeRepo->shouldReceive('fetchLatestPaidFeeByApplicationId')->with(111)->andReturn($mockFee)->once();
        $this->mockCaseRepo->expects('fetchOpenCasesForApplication')->with(111)->andReturn([]);

        $result = $this->sut->handleQuery($query);

        $this->assertEquals(
            [
                'foo' => 'bar',
                'actions' => [
                    'APPROVE_TM' => 'APPROVE_TM'
                ],
                'reference' => 'ref',
                'outstandingFee' => false,
                'canWithdraw' => false,
                'wasAutoGranted' => false,
                'autoGrantChanges' => []
            ],
            $result->serialize()
        );
    }

    public function testHandleQueryVariationWithNoApplicationData(): void
    {
        $query = Qry::create(['id' => 111]);

        $mockRefData = m::mock(Entity\System\RefData::class);
        $mockRefData->expects('getId')->withNoArgs()->andReturn('apsts_valid');

        /** @var Entity\Application\Application|m\MockInterface $mockApplication */
        $mockApplication = m::mock(Entity\Application\Application::class)->makePartial();
        $mockApplication->expects('serialize')->with(['licence', 'status'])->andReturn(['foo' => 'bar']);

        $mockApplication->setId(111);
        $mockApplication->setWasAutoGranted(false);
        $mockApplication->setIsVariation(1);
        $licenceType = m::mock(RefData::class);
        $mockApplication->shouldReceive('getLicenceType')->withNoArgs()->twice()->andReturn($licenceType);
        $licenceType->shouldReceive('getId')->withNoArgs()->twice()
            ->andReturn(Entity\Licence\Licence::LICENCE_TYPE_STANDARD_NATIONAL);
        $mockApplication->setOperatingCentres(new ArrayCollection());
        $mockApplication->setTransportManagers(new ArrayCollection());
        $mockApplication->setDocuments(new ArrayCollection());
        $mockApplication->expects('getLatestOutstandingApplicationFee')->withNoArgs()->andReturn(null);
        $mockApplication->expects('canAddOperatingCentresEvidence')->withNoArgs()->andReturn(false);
        $mockApplication->expects('canAddFinancialEvidence')->withNoArgs()->andReturn(false);

        $mockApplication->expects('getStatus')->withNoArgs()->andReturn(
            $mockRefData
        );

        $this->mockAppRepo->shouldReceive('fetchUsingId')
            ->once()
            ->with($query)
            ->andReturn($mockApplication);
        $refdataReference = m::mock(RefData::class);
        $this->mockAppRepo->expects('getRefdataReference')->with('apsts_consideration')->andReturn($refdataReference);
        $refdataReference->shouldReceive('getId')->withNoArgs()
            ->once()
            ->andReturn('apsts_consideration');

        $mockFee = m::mock(Fee::class)->shouldReceive('getLatestPaymentRef')->withNoArgs()->andReturn('ref')->once()->getMock();
        $this->mockFeeRepo->shouldReceive('fetchLatestPaidFeeByApplicationId')->with(111)->andReturn($mockFee)->once();
        $this->mockCaseRepo->expects('fetchOpenCasesForApplication')->with(111)->andReturn([]);

        $result = $this->sut->handleQuery($query);

        $this->assertEquals(
            [
                'foo' => 'bar',
                'actions' => [],
                'reference' => 'ref',
                'outstandingFee' => false,
                'canWithdraw' => false,
                'wasAutoGranted' => false,
                'autoGrantChanges' => []
            ],
            $result->serialize()
        );
    }

    public function testHandleQueryWisthSpecialRestrictedLicence(): void
    {
        $query = Qry::create(['id' => 111]);

        $mockRefData = m::mock(Entity\System\RefData::class);
        $mockRefData->expects('getId')->withNoArgs()->andReturn('apsts_valid');

        /** @var Entity\Application\Application|m\MockInterface $mockApplication */
        $mockApplication = m::mock(Entity\Application\Application::class)->makePartial();
        $mockApplication->expects('serialize')->with(['licence', 'status'])->andReturn(['foo' => 'bar']);

        $mockApplication->expects('getStatus')->withNoArgs()->andReturn(
            $mockRefData
        );

        $tm1 = m::mock(Entity\Tm\TransportManagerApplication::class)->makePartial();

        $tms = new ArrayCollection();
        $tms->add($tm1);

        $mockApplication->setId(111);
        $mockApplication->setWasAutoGranted(false);
        $mockApplication->setIsVariation(0);
        $mockApplication->setAuthSignature(0);
        $licenceType = m::mock(RefData::class);
        $mockApplication->shouldReceive('getLicenceType')->withNoArgs()->twice()->andReturn($licenceType);
        $licenceType->shouldReceive('getId')->withNoArgs()->twice()
            ->andReturn(Entity\Licence\Licence::LICENCE_TYPE_SPECIAL_RESTRICTED);
        $mockApplication->setDocuments(new ArrayCollection());
        $mockApplication->expects('getLatestOutstandingApplicationFee')->withNoArgs()->andReturn(new \stdClass());

        $this->mockAppRepo->shouldReceive('fetchUsingId')
            ->once()
            ->with($query)
            ->andReturn($mockApplication);
        $refdataReference = m::mock(RefData::class);
        $this->mockAppRepo->expects('getRefdataReference')->with('apsts_consideration')->andReturn($refdataReference);
        $refdataReference->shouldReceive('getId')->withNoArgs()
            ->once()
            ->andReturn('apsts_consideration');

        $mockFee = m::mock(Fee::class)->shouldReceive('getLatestPaymentRef')->withNoArgs()->andReturn('ref')->once()->getMock();
        $this->mockFeeRepo->shouldReceive('fetchLatestPaidFeeByApplicationId')->with(111)->andReturn($mockFee)->once();
        $this->mockCaseRepo->expects('fetchOpenCasesForApplication')->with(111)->andReturn([]);

        $result = $this->sut->handleQuery($query);

        $this->assertEquals(
            [
                'foo' => 'bar',
                'actions' => [
                    'PRINT_SIGN_RETURN' => 'PRINT_SIGN_RETURN'
                ],
                'reference' => 'ref',
                'outstandingFee' => true,
                'canWithdraw' => false,
                'wasAutoGranted' => false,
                'autoGrantChanges' => []
            ],
            $result->serialize()
        );
    }

    public function testHandleQueryOpenCases(): void
    {
        $query = Qry::create(['id' => 111]);

        $mockRefData = m::mock(Entity\System\RefData::class);
        $mockRefData->expects('getId')->withNoArgs()->andReturn('apsts_consideration');

        /** @var Entity\Application\Application|m\MockInterface $mockApplication */
        $mockApplication = m::mock(Entity\Application\Application::class)->makePartial();
        $mockApplication->expects('serialize')->with(['licence', 'status'])->andReturn(['foo' => 'bar']);

        $mockApplication->expects('getStatus')->withNoArgs()->andReturn(
            $mockRefData
        );

        $tm1 = m::mock(Entity\Tm\TransportManagerApplication::class)->makePartial();

        $tms = new ArrayCollection();
        $tms->add($tm1);

        $mockApplication->setId(111);
        $mockApplication->setWasAutoGranted(false);
        $mockApplication->setIsVariation(0);
        $mockApplication->setAuthSignature(0);
        $licenceType = m::mock(RefData::class);
        $mockApplication->shouldReceive('getLicenceType')->withNoArgs()->twice()->andReturn($licenceType);
        $licenceType->shouldReceive('getId')->withNoArgs()->twice()
            ->andReturn(Entity\Licence\Licence::LICENCE_TYPE_SPECIAL_RESTRICTED);
        $mockApplication->setDocuments(new ArrayCollection());
        $mockApplication->expects('getLatestOutstandingApplicationFee')->withNoArgs()->andReturn(new \stdClass());

        $this->mockAppRepo->shouldReceive('fetchUsingId')
            ->once()
            ->with($query)
            ->andReturn($mockApplication);
        $refdataReference = m::mock(RefData::class);
        $this->mockAppRepo->expects('getRefdataReference')->with('apsts_consideration')->andReturn($refdataReference);
        $refdataReference->shouldReceive('getId')->withNoArgs()
            ->once()
            ->andReturn('apsts_consideration');
        $this->mockCaseRepo->expects('fetchOpenCasesForApplication')->with(111)->andReturn([$this->createStub(Entity\Cases\Cases::class), $this->createStub(Entity\Cases\Cases::class)]);
        $mockFee = m::mock(Fee::class)->shouldReceive('getLatestPaymentRef')->withNoArgs()->andReturn('ref')->once()->getMock();
        $this->mockFeeRepo->shouldReceive('fetchLatestPaidFeeByApplicationId')->with(111)->andReturn($mockFee)->once();

        $result = $this->sut->handleQuery($query);

        $this->assertEquals(
            [
                'foo' => 'bar',
                'actions' => [
                    'PRINT_SIGN_RETURN' => 'PRINT_SIGN_RETURN'
                ],
                'reference' => 'ref',
                'outstandingFee' => true,
                'canWithdraw' => false,
                'wasAutoGranted' => false,
                'autoGrantChanges' => []
            ],
            $result->serialize()
        );
    }

    public function testHandleQueryZeroOpenCases(): void
    {
        $query = Qry::create(['id' => 111]);

        $mockRefData = m::mock(Entity\System\RefData::class);
        $mockRefData->expects('getId')->withNoArgs()->andReturn('apsts_consideration');

        /** @var Entity\Application\Application|m\MockInterface $mockApplication */
        $mockApplication = m::mock(Entity\Application\Application::class)->makePartial();
        $mockApplication->expects('serialize')->with(['licence', 'status'])->andReturn(['foo' => 'bar']);

        $mockApplication->expects('getStatus')->withNoArgs()->andReturn(
            $mockRefData
        );

        $tm1 = m::mock(Entity\Tm\TransportManagerApplication::class)->makePartial();

        $tms = new ArrayCollection();
        $tms->add($tm1);

        $mockApplication->setId(111);
        $mockApplication->setIsVariation(0);
        $mockApplication->setAuthSignature(0);
        $mockApplication->setWasAutoGranted(false);
        $licenceType = m::mock(RefData::class);
        $mockApplication->shouldReceive('getLicenceType')->withNoArgs()->twice()->andReturn($licenceType);
        $licenceType->shouldReceive('getId')->withNoArgs()->twice()
            ->andReturn(Entity\Licence\Licence::LICENCE_TYPE_SPECIAL_RESTRICTED);
        $mockApplication->setDocuments(new ArrayCollection());
        $mockApplication->expects('getLatestOutstandingApplicationFee')->withNoArgs()->andReturn(new \stdClass());

        $this->mockAppRepo->shouldReceive('fetchUsingId')
            ->once()
            ->with($query)
            ->andReturn($mockApplication);
        $refdataReference = m::mock(RefData::class);
        $this->mockAppRepo->expects('getRefdataReference')->with('apsts_consideration')->andReturn($refdataReference);
        $refdataReference->shouldReceive('getId')->withNoArgs()
            ->once()
            ->andReturn('apsts_consideration');
        $this->mockCaseRepo->expects('fetchOpenCasesForApplication')->with(111)->andReturn(
            []
        );
        $mockFee = m::mock(Fee::class)->shouldReceive('getLatestPaymentRef')->withNoArgs()->andReturn('ref')->once()->getMock();
        $this->mockFeeRepo->shouldReceive('fetchLatestPaidFeeByApplicationId')->with(111)->andReturn($mockFee)->once();

        $result = $this->sut->handleQuery($query);

        $this->assertEquals(
            [
                'foo' => 'bar',
                'actions' => [
                    'PRINT_SIGN_RETURN' => 'PRINT_SIGN_RETURN'
                ],
                'reference' => 'ref',
                'outstandingFee' => true,
                'canWithdraw' => true,
                'wasAutoGranted' => false,
                'autoGrantChanges' => []
            ],
            $result->serialize()
        );
    }

    public function testHandleQueryWithAutoGrantedApplication(): void
    {
        $query = Qry::create(['id' => 111]);

        $mockRefData = m::mock(Entity\System\RefData::class);
        $mockRefData->shouldReceive('getId')->withNoArgs()->once()->andReturn('apsts_consideration');

        /** @var Entity\Application\Application|m\MockInterface $application */
        $application = m::mock(Entity\Application\Application::class)->makePartial();
        $application->setId(111);
        $application->shouldReceive('getWasAutoGranted')->withNoArgs()->once()->andReturn(true);
        $application->shouldReceive('getAutoGrantChangeSummary')->withNoArgs()->once()->andReturn([
            'messages' => [
                'Operating centre removed',
                'Vehicles reduced by 5'
            ],
            'vehicleReduction' => 5,
            'newTotal' => 10
        ]);
        $application->shouldReceive('serialize')->with(['licence', 'status'])->once()->andReturn(['foo' => 'bar']);
        $application->shouldReceive('getStatus')->withNoArgs()->once()->andReturn($mockRefData);
        $licenceType = m::mock(RefData::class);
        $application->shouldReceive('getLicenceType')->withNoArgs()->twice()->andReturn($licenceType);
        $licenceType->shouldReceive('getId')
            ->withNoArgs()->twice()->andReturn(Entity\Licence\Licence::LICENCE_TYPE_STANDARD_NATIONAL);
        $application->shouldReceive('getTransportManagers')->withNoArgs()->once()->andReturn(new ArrayCollection());
        $application->shouldReceive('getLatestOutstandingApplicationFee')->withNoArgs()->once()->andReturn(null);
        $application->shouldReceive('canAddOperatingCentresEvidence')->withNoArgs()->once()->andReturn(false);
        $application->shouldReceive('canAddFinancialEvidence')->withNoArgs()->once()->andReturn(false);
        $application->setIsVariation(0);
        $application->setAuthSignature(1);

        $this->mockAppRepo->shouldReceive('fetchUsingId')
            ->with($query)
            ->once()
            ->andReturn($application);

        $refdataReference = m::mock(RefData::class);
        $this->mockAppRepo->expects('getRefdataReference')->with('apsts_consideration')->andReturn($refdataReference);
        $refdataReference->expects('getId')->withNoArgs()
            ->andReturn('apsts_consideration');

        $this->repoMap['Fee']
            ->shouldReceive('fetchLatestPaidFeeByApplicationId')
            ->once()
            ->with(111)
            ->andReturn(null);

        $this->repoMap['Cases']
            ->shouldReceive('fetchOpenCasesForApplication')
            ->with(111)
            ->once()
            ->andReturn([]);

        $result = $this->sut->handleQuery($query);

        $resultArray = $result->serialize();

        $this->assertTrue($resultArray['wasAutoGranted']);
        $this->assertArrayHasKey('autoGrantChanges', $resultArray);
        $this->assertIsArray($resultArray['autoGrantChanges']);
        $this->assertSame(5, $resultArray['autoGrantChanges']['vehicleReduction']);
        $this->assertSame(10, $resultArray['autoGrantChanges']['newTotal']);
        $this->assertCount(2, $resultArray['autoGrantChanges']['messages']);
    }

    public function testHandleQueryWithNonAutoGrantedApplication(): void
    {
        $query = Qry::create(['id' => 111]);

        $mockRefData = m::mock(Entity\System\RefData::class);
        $mockRefData->expects('getId')->withNoArgs()->andReturn('apsts_consideration');

        /** @var Entity\Application\Application|m\MockInterface $application */
        $application = m::mock(Entity\Application\Application::class)->makePartial();
        $application->setId(111);
        $application->shouldReceive('getWasAutoGranted')->withNoArgs()->once()->andReturn(false);
        $application->shouldReceive('getAutoGrantChangeSummary')->withNoArgs()->once()->andReturn([]);
        $application->shouldReceive('serialize')->with(['licence', 'status'])->once()->andReturn(['foo' => 'bar']);
        $application->shouldReceive('getStatus')->withNoArgs()->once()->andReturn($mockRefData);
        $licenceType = m::mock(RefData::class);
        $application->shouldReceive('getLicenceType')->withNoArgs()->twice()->andReturn($licenceType);
        $licenceType->shouldReceive('getId')
            ->withNoArgs()->twice()->andReturn(Entity\Licence\Licence::LICENCE_TYPE_STANDARD_NATIONAL);
        $application->shouldReceive('getTransportManagers')->withNoArgs()->once()->andReturn(new ArrayCollection());
        $application->shouldReceive('getLatestOutstandingApplicationFee')->withNoArgs()->once()->andReturn(null);
        $application->shouldReceive('canAddOperatingCentresEvidence')->withNoArgs()->once()->andReturn(false);
        $application->shouldReceive('canAddFinancialEvidence')->withNoArgs()->once()->andReturn(false);
        $application->setIsVariation(0);
        $application->setAuthSignature(1);

        $this->mockAppRepo->shouldReceive('fetchUsingId')
            ->with($query)
            ->once()
            ->andReturn($application);

        $refdataReference = m::mock(RefData::class);
        $this->mockAppRepo->expects('getRefdataReference')->with('apsts_consideration')->andReturn($refdataReference);
        $refdataReference->shouldReceive('getId')->withNoArgs()
            ->once()
            ->andReturn('apsts_consideration');

        $this->repoMap['Fee']
            ->shouldReceive('fetchLatestPaidFeeByApplicationId')
            ->with(111)
            ->once()
            ->andReturn(null);

        $this->repoMap['Cases']
            ->shouldReceive('fetchOpenCasesForApplication')
            ->with(111)
            ->once()
            ->andReturn([]);

        $result = $this->sut->handleQuery($query);

        $resultArray = $result->serialize();

        $this->assertFalse($resultArray['wasAutoGranted']);
        $this->assertArrayHasKey('autoGrantChanges', $resultArray);
        $this->assertEmpty($resultArray['autoGrantChanges']);
    }
}
