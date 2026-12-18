<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Domain\QueryHandler\ContinuationDetail;

use Doctrine\ORM\Query;
use Dvsa\Olcs\Api\Domain\QueryHandler\BundleSerializableInterface;
use Dvsa\Olcs\Api\Domain\QueryHandler\ContinuationDetail\Get as QueryHandler;
use Dvsa\Olcs\Api\Domain\Repository\ContinuationDetail as ContinuationDetailRepo;
use Dvsa\Olcs\Api\Domain\Repository\SystemParameter as SystemParameterRepo;
use Dvsa\Olcs\Api\Domain\Repository\Fee as FeeRepo;
use Dvsa\Olcs\Api\Domain\Repository\Document as DocumentRepo;
use Dvsa\Olcs\Transfer\Query\ContinuationDetail\Get as Qry;
use Dvsa\OlcsTest\Api\Domain\QueryHandler\QueryHandlerTestCase;
use Mockery as m;
use Dvsa\Olcs\Api\Domain\Util\DateTime\DateTime;
use Dvsa\Olcs\Api\Entity\System\RefData;
use Dvsa\Olcs\Api\Entity\Licence\AbstractContinuationDetail;
use Dvsa\Olcs\Api\Service\FinancialStandingHelperService;
use Dvsa\Olcs\Api\Entity\Licence\Licence;
use Dvsa\Olcs\Api\Entity\Fee\Fee;
use Dvsa\Olcs\Api\Entity\Fee\Transaction;
use Dvsa\Olcs\Api\Entity\DigitalSignature;

/**
 * Continuation Get test
 */
final class GetTest extends QueryHandlerTestCase
{
    public function setUp(): void
    {
        $this->sut = new QueryHandler();
        $this->mockRepo('ContinuationDetail', ContinuationDetailRepo::class);
        $this->mockRepo('Document', DocumentRepo::class);
        $this->mockRepo('SystemParameter', SystemParameterRepo::class);
        $this->mockRepo('Fee', FeeRepo::class);
        $this->mockedSmServices['FinancialStandingHelperService'] = m::mock(FinancialStandingHelperService::class);
        $this->mockedSmServices['ContinuationReview\Declaration'] = m::mock();

        parent::setUp();
    }

    private function mockContinuationDetail(array $data = []): mixed
    {
        $defaultData = [
            'getOtherFinancesAmount' => 0
        ];
        $data = array_merge($defaultData, $data);

        $continuationDetail = m::mock(AbstractContinuationDetail::class);
        $continuationDetail
            ->shouldReceive('getLicence')->withNoArgs()
            ->times(1)
            ->andReturn(
                m::mock(Licence::class)
                    ->shouldReceive('getOrganisation')->withNoArgs()
                    ->andReturn(
                        m::mock()
                            ->shouldReceive('getType')->with()->andReturn(
                                m::mock()->expects('getId')->withNoArgs()->andReturn('ORG_TYPE_ID')->getMock()
                            )->once()
                            ->shouldReceive('getId')->with()->andReturn(99)->once()
                            ->getMock()
                    )
                    ->twice()
                    ->shouldReceive('getId')->withNoArgs()
                    ->andReturn(1)
                    ->twice()
                    ->shouldReceive('getGroupedConditionsUndertakings')->withNoArgs()
                    ->andReturn(['foo'])
                    ->once()
                    ->getMock()
            )
            ->shouldReceive('serialize')
            ->with(['licence' => ['organisation', 'trafficArea', 'licenceType', 'goodsOrPsv']])
            ->andReturn(['licence_entity'])
            ->once()
            ->shouldReceive('getId')->withNoArgs()
            ->andReturn(123)
            ->once()
            ->shouldReceive('getAverageBalanceAmount')->withNoArgs()
            ->andReturn(0)
            ->once()
            ->shouldReceive('getFactoringAmount')->withNoArgs()
            ->andReturn(0)
            ->once()
            ->shouldReceive('getOverdraftAmount')->withNoArgs()
            ->andReturn(0)
            ->once()
            ->shouldReceive('getOtherFinancesAmount')->withNoArgs()
            ->andReturn($data['getOtherFinancesAmount'])
            ->once()
            ->shouldReceive('getSignatureType')->withNoArgs()
            ->andReturn(
                m::mock(RefData::class)
                    ->shouldReceive('getId')->withNoArgs()
                    ->andReturn(RefData::SIG_PHYSICAL_SIGNATURE)
                    ->once()
                    ->getMock()
            )
            ->twice()
            ->getMock();

        return $continuationDetail;
    }

    private function mockDigitalSignature(): m\MockInterface
    {
        return m::mock(DigitalSignature::class)->shouldReceive('getSignatureName')->with()->once()->andReturn('NAME')
            ->shouldReceive('getCreatedOn')->with()->once()->andReturn('DATE')
            ->shouldReceive('getDateOfBirth')->with()->once()->andReturn('DOB')
            ->getMock();
    }

    public function testHandleQuery(): void
    {
        $query = Qry::create(['id' => 123]);

        $continuationDetail = $this->mockContinuationDetail();

        $continuationDetail->shouldReceive('getDigitalSignature')->with()->once()->andReturn(null);

        $this->repoMap['ContinuationDetail']
            ->shouldReceive('fetchUsingId')->with($query)->once()->andReturn($continuationDetail);

        $this->repoMap['Document']
            ->shouldReceive('fetchListForContinuationDetail')->with(123, Query::HYDRATE_ARRAY)->once()
            ->andReturn(['document1', 'document2']);

        $this->repoMap['SystemParameter']
            ->shouldReceive('getDisableSelfServeCardPayments')->withNoArgs()
            ->andReturn(false)
            ->once();
        $this->repoMap['SystemParameter']
            ->shouldReceive('getDisableGdsVerifySignatures')->withNoArgs()
            ->andReturn('DISABLE_SIGNATURES')
            ->once();

        $mockFee = m::mock(BundleSerializableInterface::class)
            ->shouldReceive('serialize')
            ->with(['feeType' => ['feeType'], 'licence'])
            ->andReturn(['fee_entity'])
            ->once()
            ->getMock();

        $mockContinuationFee = m::mock(Fee::class)
            ->shouldReceive('getLatestTransaction')->withNoArgs()
            ->andReturn(
                m::mock(Transaction::class)
                ->shouldReceive('getCompletedDate')
                ->with(true)
                ->andReturn(new DateTime('now'))
                ->once()
                ->getMock()
            )
            ->once()
            ->shouldReceive('getLatestPaymentRef')->withNoArgs()
            ->andReturn('OLCS-12345')
            ->once()
            ->getMock();

        $this->repoMap['Fee']
            ->shouldReceive('fetchOutstandingContinuationFeesByLicenceId')
            ->with(1)
            ->andReturn([$mockFee])
            ->once()
            ->shouldReceive('fetchLatestPaidContinuationFee')
            ->with(1)
            ->andReturn($mockContinuationFee)
            ->once();

        $this->mockedSmServices['FinancialStandingHelperService']
            ->shouldReceive('getFinanceCalculationForOrganisation')->with(99)->once()->andReturn('123.99');

        $this->mockedSmServices['ContinuationReview\Declaration']
            ->shouldReceive('getDeclarationMarkup')->with($continuationDetail)->once()
            ->andReturn('DECLARATIONS');

        $this->assertEquals(
            [
                'licence_entity',
                'financeRequired' => '123.99',
                'disableCardPayments' => false,
                'fees' => [
                    ['fee_entity']
                ],
                'documents' => ['document1', 'document2'],
                'organisationTypeId' => 'ORG_TYPE_ID',
                'declarations' => 'DECLARATIONS',
                'disableSignatures' => 'DISABLE_SIGNATURES',
                'hasOutstandingContinuationFee' => true,
                'signature' => [],
                'reference' => 'OLCS-12345',
                'isFinancialEvidenceRequired' => true,
                'conditionsUndertakings' => ['foo'],
                'isPhysicalSignature' => true,
            ],
            $this->sut->handleQuery($query)->serialize()
        );
    }

    public function testHandleQueryNoTransaction(): void
    {
        $query = Qry::create(['id' => 123]);

        $continuationDetail = $this->mockContinuationDetail();

        $continuationDetail->shouldReceive('getDigitalSignature')->with()->once()->andReturn(null);

        $this->repoMap['ContinuationDetail']
            ->shouldReceive('fetchUsingId')->with($query)->once()->andReturn($continuationDetail);

        $this->repoMap['Document']
            ->shouldReceive('fetchListForContinuationDetail')->with(123, Query::HYDRATE_ARRAY)->once()
            ->andReturn(['document1', 'document2']);

        $this->repoMap['SystemParameter']
            ->shouldReceive('getDisableSelfServeCardPayments')->withNoArgs()
            ->andReturn(false)
            ->once();
        $this->repoMap['SystemParameter']
            ->shouldReceive('getDisableGdsVerifySignatures')->withNoArgs()
            ->andReturn('DISABLE_SIGNATURES')
            ->once();

        $mockFee = m::mock(BundleSerializableInterface::class)
            ->shouldReceive('serialize')
            ->with(['feeType' => ['feeType'], 'licence'])
            ->andReturn(['fee_entity'])
            ->once()
            ->getMock();

        $mockContinuationFee = m::mock(Fee::class)
            ->expects('getLatestTransaction')->withNoArgs()
            ->andReturn(null)
            ->getMock();

        $this->repoMap['Fee']
            ->shouldReceive('fetchOutstandingContinuationFeesByLicenceId')
            ->with(1)
            ->andReturn([$mockFee])
            ->once()
            ->shouldReceive('fetchLatestPaidContinuationFee')
            ->with(1)
            ->andReturn($mockContinuationFee)
            ->once();

        $this->mockedSmServices['FinancialStandingHelperService']
            ->shouldReceive('getFinanceCalculationForOrganisation')->with(99)->once()->andReturn('123.99');

        $this->mockedSmServices['ContinuationReview\Declaration']
            ->shouldReceive('getDeclarationMarkup')->with($continuationDetail)->once()
            ->andReturn('DECLARATIONS');

        $this->assertEquals(
            [
                'licence_entity',
                'financeRequired' => '123.99',
                'disableCardPayments' => false,
                'fees' => [
                    ['fee_entity']
                ],
                'documents' => ['document1', 'document2'],
                'organisationTypeId' => 'ORG_TYPE_ID',
                'declarations' => 'DECLARATIONS',
                'disableSignatures' => 'DISABLE_SIGNATURES',
                'hasOutstandingContinuationFee' => true,
                'signature' => [],
                'reference' => null,
                'isFinancialEvidenceRequired' => true,
                'conditionsUndertakings' => ['foo'],
                'isPhysicalSignature' => true,
            ],
            $this->sut->handleQuery($query)->serialize()
        );
    }

    public function testHandleQueryWithSignature(): void
    {
        $query = Qry::create(['id' => 123]);

        $continuationDetail = $this->mockContinuationDetail(
            [
                'getOtherFinancesAmount' => 10000
            ]
        );

        $continuationDetail->shouldReceive('getDigitalSignature')->with()->times(4)->andReturn(
            $this->mockDigitalSignature()
        );

        $this->repoMap['ContinuationDetail']
            ->shouldReceive('fetchUsingId')->with($query)->once()->andReturn($continuationDetail);

        $this->repoMap['Document']
            ->shouldReceive('fetchListForContinuationDetail')->with(123, Query::HYDRATE_ARRAY)->once()
            ->andReturn(['document1', 'document2']);

        $this->repoMap['SystemParameter']
            ->shouldReceive('getDisableSelfServeCardPayments')->withNoArgs()
            ->andReturn(false)
            ->once();
        $this->repoMap['SystemParameter']
            ->shouldReceive('getDisableGdsVerifySignatures')->withNoArgs()
            ->andReturn('DISABLE_SIGNATURES')
            ->once();

        $mockFee = m::mock(BundleSerializableInterface::class)
            ->shouldReceive('serialize')
            ->with(['feeType' => ['feeType'], 'licence'])
            ->andReturn(['fee_entity'])
            ->once()
            ->getMock();

        $mockContinuationFee = m::mock(Fee::class)
            ->shouldReceive('getLatestTransaction')->withNoArgs()
            ->andReturn(
                m::mock(Transaction::class)
                    ->shouldReceive('getCompletedDate')
                    ->with(true)
                    ->andReturn(new DateTime('now')->sub(new \DateInterval('P60D')))
                    ->once()
                    ->getMock()
            )
            ->once()
            ->getMock();

        $this->repoMap['Fee']
            ->shouldReceive('fetchOutstandingContinuationFeesByLicenceId')
            ->with(1)
            ->andReturn([$mockFee])
            ->once()
            ->shouldReceive('fetchLatestPaidContinuationFee')
            ->with(1)
            ->andReturn($mockContinuationFee)
            ->once();

        $this->mockedSmServices['FinancialStandingHelperService']
            ->shouldReceive('getFinanceCalculationForOrganisation')->with(99)->once()->andReturn('123.99');

        $this->mockedSmServices['ContinuationReview\Declaration']
            ->shouldReceive('getDeclarationMarkup')->with($continuationDetail)->once()
            ->andReturn('DECLARATIONS');

        $this->assertEquals(
            [
                'licence_entity',
                'financeRequired' => '123.99',
                'disableCardPayments' => false,
                'fees' => [
                    ['fee_entity']
                ],
                'documents' => ['document1', 'document2'],
                'organisationTypeId' => 'ORG_TYPE_ID',
                'declarations' => 'DECLARATIONS',
                'disableSignatures' => 'DISABLE_SIGNATURES',
                'hasOutstandingContinuationFee' => true,
                'signature' => [
                    'name' => 'NAME',
                    'date' => 'DATE',
                    'dob' => 'DOB',
                ],
                'reference' => null,
                'isFinancialEvidenceRequired' => false,
                'conditionsUndertakings' => ['foo'],
                'isPhysicalSignature' => true,
            ],
            $this->sut->handleQuery($query)->serialize()
        );
    }

    public function testHandleQueryWithSignatureContinuationFeeNotPaid(): void
    {
        $query = Qry::create(['id' => 123]);

        $continuationDetail = $this->mockContinuationDetail(
            [
                'getOtherFinancesAmount' => 10000
            ]
        );

        $continuationDetail->shouldReceive('getDigitalSignature')->with()->times(4)->andReturn(
            $this->mockDigitalSignature()
        );

        $this->repoMap['ContinuationDetail']
            ->shouldReceive('fetchUsingId')->with($query)->once()->andReturn($continuationDetail);

        $this->repoMap['Document']
            ->shouldReceive('fetchListForContinuationDetail')->with(123, Query::HYDRATE_ARRAY)->once()
            ->andReturn(['document1', 'document2']);

        $this->repoMap['SystemParameter']
            ->shouldReceive('getDisableSelfServeCardPayments')->withNoArgs()
            ->andReturn(false)
            ->once();
        $this->repoMap['SystemParameter']
            ->shouldReceive('getDisableGdsVerifySignatures')->withNoArgs()
            ->andReturn('DISABLE_SIGNATURES')
            ->once();

        $mockFee = m::mock(BundleSerializableInterface::class)
            ->shouldReceive('serialize')
            ->with(['feeType' => ['feeType'], 'licence'])
            ->andReturn(['fee_entity'])
            ->once()
            ->getMock();

        $this->repoMap['Fee']
            ->shouldReceive('fetchOutstandingContinuationFeesByLicenceId')
            ->with(1)
            ->andReturn([$mockFee])
            ->once()
            ->shouldReceive('fetchLatestPaidContinuationFee')
            ->with(1)
            ->andReturn(null)
            ->once();

        $this->mockedSmServices['FinancialStandingHelperService']
            ->shouldReceive('getFinanceCalculationForOrganisation')->with(99)->once()->andReturn('123.99');

        $this->mockedSmServices['ContinuationReview\Declaration']
            ->shouldReceive('getDeclarationMarkup')->with($continuationDetail)->once()
            ->andReturn('DECLARATIONS');

        $this->assertSame(
            [
                'licence_entity',
                'financeRequired' => '123.99',
                'disableCardPayments' => false,
                'fees' => [
                    ['fee_entity']
                ],
                'documents' => ['document1', 'document2'],
                'organisationTypeId' => 'ORG_TYPE_ID',
                'declarations' => 'DECLARATIONS',
                'disableSignatures' => 'DISABLE_SIGNATURES',
                'hasOutstandingContinuationFee' => true,
                'signature' => [
                    'name' => 'NAME',
                    'date' => 'DATE',
                    'dob' => 'DOB',
                ],
                'reference' => null,
                'isFinancialEvidenceRequired' => false,
                'isPhysicalSignature' => true,
                'conditionsUndertakings' => ['foo'],
            ],
            $this->sut->handleQuery($query)->serialize()
        );
    }
}
