<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Domain\QueryHandler\Application;

use Dvsa\Olcs\Api\Domain\QueryHandler\Application\Declaration;
use Dvsa\Olcs\Snapshot\Service\Snapshots\ApplicationReview\Section\ApplicationUndertakingsReviewService;
use Dvsa\OlcsTest\Api\Domain\QueryHandler\QueryHandlerTestCase;
use Dvsa\Olcs\Api\Domain\Repository\Application as ApplicationRepo;
use Dvsa\Olcs\Api\Domain\Repository\SystemParameter as SystemParameterRepo;
use Dvsa\Olcs\Api\Domain\Repository\Fee as FeeRepo;
use Dvsa\Olcs\Api\Domain\Repository\FeeType as FeeTypeRepo;
use Dvsa\Olcs\Api\Entity\System\SystemParameter as SystemParameterEntity;
use Dvsa\Olcs\Api\Entity\Fee\FeeType as FeeTypeEntity;
use Dvsa\Olcs\Api\Entity\TrafficArea\TrafficArea as TrafficAreaEntity;
use Dvsa\Olcs\Api\Entity\System\RefData as RefDataEntity;
use Dvsa\Olcs\Transfer\Query\Application\Declaration as Qry;
use Dvsa\Olcs\Api\Service\FeesHelperService;
use Dvsa\Olcs\Api\Service\Lva\SectionAccessService;
use Dvsa\Olcs\Api\Entity\Application\Application as ApplicationEntity;
use Dvsa\Olcs\Api\Entity\Application\ApplicationCompletion;
use Dvsa\Olcs\Api\Entity\ContactDetails\ContactDetails;
use Dvsa\Olcs\Api\Entity\ContactDetails\PhoneContact;
use Dvsa\Olcs\Api\Entity\Licence\Licence;
use Dvsa\Olcs\Api\Entity\System\FeatureToggle;
use Dvsa\Olcs\Api\Entity\User\Permission;
use Dvsa\Olcs\Api\Service\Sms\SmsNumberCapture;
use Dvsa\Olcs\Api\Service\Toggle\ToggleService;
use LmcRbacMvc\Service\AuthorizationService;
use Mockery as m;
use Dvsa\Olcs\Api\Entity\Fee\Fee;
use Dvsa\Olcs\Api\Entity\DigitalSignature;

final class DeclarationTest extends QueryHandlerTestCase
{
    private m\MockInterface $toggleService;

    private bool $isExternal = false;

    public function setUp(): void
    {
        $this->toggleService = m::mock(ToggleService::class);
        $this->toggleService->shouldReceive('isEnabled')->andReturn(false)->byDefault();

        $this->sut = new Declaration();
        $this->mockRepo('Application', ApplicationRepo::class);
        $this->mockRepo('SystemParameter', SystemParameterRepo::class);
        $this->mockRepo('Fee', FeeRepo::class);
        $this->mockRepo('FeeType', FeeTypeRepo::class);
        $this->mockedSmServices = [
            'FeesHelperService' => m::mock(FeesHelperService::class),
            'SectionAccessService' => m::mock(SectionAccessService::class),
            'Review\ApplicationUndertakings' => m::mock(ApplicationUndertakingsReviewService::class),
            SmsNumberCapture::class => new SmsNumberCapture($this->toggleService),
            AuthorizationService::class => m::mock(AuthorizationService::class),
        ];
        $this->mockedSmServices[AuthorizationService::class]->shouldReceive('isGranted')
            ->with(Permission::SELFSERVE_USER, null)
            ->andReturnUsing(fn (string $permission) => $permission === Permission::SELFSERVE_USER && $this->isExternal);

        parent::setUp();
    }

    public function testHandleQuery(): void
    {
        $query = Qry::create(['id' => 111]);

        $mockApplication = m::mock(\Dvsa\Olcs\Api\Entity\Application\Application::class)
            ->shouldReceive('getId')->withNoArgs()
            ->andReturn(111)
            ->twice()
            ->shouldReceive('getVariationCompletion')->withNoArgs()
            ->andReturn('foo')
            ->once()
            ->shouldReceive('getDigitalSignature')->withNoArgs()
            ->andReturn(null)
            ->once()
            ->getMock();

        $mockFee = m::mock(Fee::class)
            ->shouldReceive('getGrossAmount')->withNoArgs()
            ->andReturn(123.45)
            ->once()
            ->getMock();

        $this->repoMap['Application']->expects('fetchUsingId')
            ->with($query)
            ->andReturn($mockApplication);

        $this->repoMap['SystemParameter']->shouldReceive('fetchValue')
            ->with(SystemParameterEntity::DISABLE_GDS_VERIFY_SIGNATURES)
            ->andReturn(true)
            ->once();

        $this->repoMap['Fee']->shouldReceive('fetchInterimFeesByApplicationId')
            ->with(111, true)
            ->once()
            ->andReturn([$mockFee])
            ->once();

        $mockApplication->shouldReceive('serialize')->twice()->andReturn(['foo' => 'bar']);
        $mockApplication->shouldReceive('canHaveInterimLicence')->with()->once()->andReturn(true);
        $mockApplication->shouldReceive('isLicenceUpgrade')->with()->once()->andReturn('yyy');
        $mockApplication->shouldReceive('isGoods')->with()->once()->andReturn(true);
        $mockApplication->expects('showPeriodOfGraceQuestion')->withNoArgs()->andReturnFalse();

        $this->mockedSmServices['FeesHelperService']
            ->shouldReceive('getTotalOutstandingFeeAmountForApplication')
            ->with(111)
            ->andReturn(123.45)
            ->once()
            ->getMock();

        $this->mockedSmServices['SectionAccessService']
            ->shouldReceive('getAccessibleSections')
            ->with($mockApplication)
            ->andReturn('bar')
            ->once()
            ->getMock();

        $this->mockedSmServices['Review\ApplicationUndertakings']
            ->shouldReceive('getMarkup')
            ->with(['foo' => 'bar', 'isGoods' => true, 'isInternal' => false])
            ->once()
            ->andReturn('markup')
            ->getMock();

        $expected = [
            'foo' => 'bar',
            'canHaveInterimLicence' => true,
            'isLicenceUpgrade' => 'yyy',
            'outstandingFeeTotal' => 123.45,
            'sections' => 'bar',
            'variationCompletion' => 'foo',
            'disableSignatures' => true,
            'declarations' => 'markup',
            'signature' => [],
            'interimFee' => 123.45,
            'showPeriodOfGraceQuestion' => false,
        ];

        $this->assertSame($expected, $this->sut->handleQuery($query)->serialize());
    }

    public function testHandleQueryWithSignature(): void
    {
        $query = Qry::create(['id' => 111]);

        $mockDigitalSignature = m::mock(DigitalSignature::class);
        $mockDigitalSignature->shouldReceive('getSignatureName')->with()->once()->andReturn('Bob Smith');
        $mockDigitalSignature->shouldReceive('getCreatedOn')->with()->once()->andReturn('CREATED_ON');
        $mockDigitalSignature->shouldReceive('getDateOfBirth')->with()->once()->andReturn('DOB');

        $mockApplication = m::mock(\Dvsa\Olcs\Api\Entity\Application\Application::class);
        $mockApplication->shouldReceive('getId')->withNoArgs()->twice()->andReturn(111);
        $mockApplication->shouldReceive('getVariationCompletion')->withNoArgs()->once()->andReturn('foo');
        $mockApplication->shouldReceive('getDigitalSignature')->with()->times(4)->atLeast(1)->andReturn($mockDigitalSignature);

        $mockFee = m::mock(Fee::class)
            ->shouldReceive('getGrossAmount')->withNoArgs()
            ->andReturn(123.45)
            ->once()
            ->getMock();

        $this->repoMap['Application']->expects('fetchUsingId')
            ->with($query)
            ->andReturn($mockApplication);

        $this->repoMap['SystemParameter']->shouldReceive('fetchValue')
            ->with(SystemParameterEntity::DISABLE_GDS_VERIFY_SIGNATURES)
            ->andReturn(true)
            ->once();

        $this->repoMap['Fee']->shouldReceive('fetchInterimFeesByApplicationId')
            ->with(111, true)
            ->once()
            ->andReturn([$mockFee])
            ->once();

        $mockApplication->shouldReceive('serialize')->twice()->andReturn(['foo' => 'bar']);
        $mockApplication->shouldReceive('canHaveInterimLicence')->with()->once()->andReturn(true);
        $mockApplication->shouldReceive('isLicenceUpgrade')->with()->once()->andReturn('yyy');
        $mockApplication->shouldReceive('isGoods')->with()->once()->andReturn(true);
        $mockApplication->expects('showPeriodOfGraceQuestion')->withNoArgs()->andReturnTrue();

        $this->mockedSmServices['FeesHelperService']
            ->shouldReceive('getTotalOutstandingFeeAmountForApplication')
            ->with(111)
            ->andReturn(123.45)
            ->once()
            ->getMock();

        $this->mockedSmServices['SectionAccessService']
            ->shouldReceive('getAccessibleSections')
            ->with($mockApplication)
            ->andReturn('bar')
            ->once()
            ->getMock();

        $this->mockedSmServices['Review\ApplicationUndertakings']
            ->shouldReceive('getMarkup')
            ->with(['foo' => 'bar', 'isGoods' => true, 'isInternal' => false])
            ->once()
            ->andReturn('markup')
            ->getMock();

        $expected = [
            'foo' => 'bar',
            'canHaveInterimLicence' => true,
            'isLicenceUpgrade' => 'yyy',
            'outstandingFeeTotal' => 123.45,
            'sections' => 'bar',
            'variationCompletion' => 'foo',
            'disableSignatures' => true,
            'declarations' => 'markup',
            'signature' => [
                'name' => 'Bob Smith',
                'date' => 'CREATED_ON',
                'dob' => 'DOB',
            ],
            'interimFee' => 123.45,
            'showPeriodOfGraceQuestion' => true,
        ];

        $this->assertSame($expected, $this->sut->handleQuery($query)->serialize());
    }

    public function testHandleQueryInterimFeeNotExist(): void
    {
        $query = Qry::create(['id' => 111]);

        $mockFeeTypeInterim = m::mock(RefDataEntity::class);
        $mockGoodsOrPsv = m::mock(RefDataEntity::class);
        $mockLicenceType = m::mock(RefDataEntity::class);
        $createdOn = '2017-01-01';

        $mockApplication = m::mock(\Dvsa\Olcs\Api\Entity\Application\Application::class)
            ->shouldReceive('getId')->withNoArgs()
            ->andReturn(111)
            ->twice()
            ->shouldReceive('getVariationCompletion')->withNoArgs()
            ->andReturn('foo')
            ->once()
            ->shouldReceive('getDigitalSignature')->withNoArgs()
            ->andReturn(null)
            ->once()
            ->shouldReceive('getGoodsOrPsv')->withNoArgs()
            ->andReturn($mockGoodsOrPsv)
            ->once()
            ->shouldReceive('getLicenceType')->withNoArgs()
            ->andReturn($mockLicenceType)
            ->once()
            ->shouldReceive('getCreatedOn')->withNoArgs()
            ->andReturn($createdOn)
            ->once()
            ->shouldReceive('getNiFlag')->withNoArgs()
            ->andReturn('Y')
            ->once()
            ->shouldReceive('hasHgvAuthorisationIncreased')->withNoArgs()
            ->andReturn(true)
            ->once()
            ->getMock();

        $this->repoMap['Application']->expects('fetchUsingId')
            ->with($query)
            ->andReturn($mockApplication)
            ->shouldReceive('getRefdataReference')
            ->with(FeeTypeEntity::FEE_TYPE_GRANTINT)
            ->andReturn($mockFeeTypeInterim)
            ->once()
            ->shouldReceive('getReference')
            ->with(TrafficAreaEntity::class, TrafficAreaEntity::NORTHERN_IRELAND_TRAFFIC_AREA_CODE)
            ->andReturn('N')
            ->once();

        $this->repoMap['SystemParameter']->shouldReceive('fetchValue')
            ->with(SystemParameterEntity::DISABLE_GDS_VERIFY_SIGNATURES)
            ->andReturn(true)
            ->once();

        $this->repoMap['Fee']->shouldReceive('fetchInterimFeesByApplicationId')
            ->with(111, true)
            ->once()
            ->andReturn([])
            ->once();

        $mockFeeType = m::mock(FeeTypeEntity::class)
            ->shouldReceive('getFixedValue')->withNoArgs()
            ->twice()
            ->andReturn(123.45)
            ->getMock();

        $this->repoMap['FeeType']->shouldReceive('fetchLatest')
            ->with(
                $mockFeeTypeInterim,
                $mockGoodsOrPsv,
                $mockLicenceType,
                m::type(\DateTime::class),
                'N',
                true
            )
            ->once()
            ->andReturn($mockFeeType)
            ->once();

        $mockApplication->shouldReceive('serialize')->twice()->andReturn(['foo' => 'bar']);
        $mockApplication->shouldReceive('canHaveInterimLicence')->with()->once()->andReturn(true);
        $mockApplication->shouldReceive('isLicenceUpgrade')->with()->once()->andReturn('yyy');
        $mockApplication->shouldReceive('isGoods')->with()->once()->andReturn(true);
        $mockApplication->expects('showPeriodOfGraceQuestion')->withNoArgs()->andReturnTrue();

        $this->mockedSmServices['FeesHelperService']
            ->shouldReceive('getTotalOutstandingFeeAmountForApplication')
            ->with(111)
            ->andReturn(123.45)
            ->once()
            ->getMock();

        $this->mockedSmServices['SectionAccessService']
            ->shouldReceive('getAccessibleSections')
            ->with($mockApplication)
            ->andReturn('bar')
            ->once()
            ->getMock();

        $this->mockedSmServices['Review\ApplicationUndertakings']
            ->shouldReceive('getMarkup')
            ->with(['foo' => 'bar', 'isGoods' => true, 'isInternal' => false])
            ->once()
            ->andReturn('markup')
            ->getMock();

        $expected = [
            'foo' => 'bar',
            'canHaveInterimLicence' => true,
            'isLicenceUpgrade' => 'yyy',
            'outstandingFeeTotal' => 123.45,
            'sections' => 'bar',
            'variationCompletion' => 'foo',
            'disableSignatures' => true,
            'declarations' => 'markup',
            'signature' => [],
            'interimFee' => 123.45,
            'showPeriodOfGraceQuestion' => true,
        ];

        $this->assertSame($expected, $this->sut->handleQuery($query)->serialize());
    }

    public function testHandleQueryInterimFeeNotExistAndNotApplicable(): void
    {
        $query = Qry::create(['id' => 111]);

        $mockFeeTypeInterim = m::mock(RefDataEntity::class);
        $mockGoodsOrPsv = m::mock(RefDataEntity::class);
        $mockLicenceType = m::mock(RefDataEntity::class);
        $createdOn = '2017-01-01';

        $mockApplication = m::mock(\Dvsa\Olcs\Api\Entity\Application\Application::class)
            ->shouldReceive('getId')->withNoArgs()
            ->andReturn(111)
            ->twice()
            ->shouldReceive('getVariationCompletion')->withNoArgs()
            ->andReturn('foo')
            ->once()
            ->shouldReceive('getDigitalSignature')->withNoArgs()
            ->andReturn(null)
            ->once()
            ->shouldReceive('getGoodsOrPsv')->withNoArgs()
            ->andReturn($mockGoodsOrPsv)
            ->once()
            ->shouldReceive('getLicenceType')->withNoArgs()
            ->andReturn($mockLicenceType)
            ->once()
            ->shouldReceive('getCreatedOn')->withNoArgs()
            ->andReturn($createdOn)
            ->once()
            ->shouldReceive('getNiFlag')->withNoArgs()
            ->andReturn('Y')
            ->once()
            ->shouldReceive('hasHgvAuthorisationIncreased')->withNoArgs()
            ->andReturn(false)
            ->once()
            ->shouldReceive('hasLgvAuthorisationIncreased')->withNoArgs()
            ->once()
            ->andReturn(false)
            ->shouldReceive('hasAuthTrailersIncrease')->withNoArgs()
            ->andReturn(false)
            ->once()
            ->shouldReceive('hasNewOperatingCentre')->withNoArgs()
            ->andReturn(false)
            ->once()
            ->shouldReceive('hasIncreaseInOperatingCentre')->withNoArgs()
            ->andReturn(false)
            ->once()
            ->getMock();

        $this->repoMap['Application']->expects('fetchUsingId')
            ->with($query)
            ->andReturn($mockApplication)
            ->shouldReceive('getRefdataReference')
            ->with(FeeTypeEntity::FEE_TYPE_GRANTINT)
            ->andReturn($mockFeeTypeInterim)
            ->once()
            ->shouldReceive('getReference')
            ->with(TrafficAreaEntity::class, TrafficAreaEntity::NORTHERN_IRELAND_TRAFFIC_AREA_CODE)
            ->andReturn('N')
            ->once();

        $this->repoMap['SystemParameter']->shouldReceive('fetchValue')
            ->with(SystemParameterEntity::DISABLE_GDS_VERIFY_SIGNATURES)
            ->andReturn(true)
            ->once();

        $this->repoMap['Fee']->shouldReceive('fetchInterimFeesByApplicationId')
            ->with(111, true)
            ->once()
            ->andReturn([])
            ->once();

        $this->repoMap['FeeType']->shouldReceive('fetchLatest')
            ->with(
                $mockFeeTypeInterim,
                $mockGoodsOrPsv,
                $mockLicenceType,
                m::type(\DateTime::class),
                'N',
                true
            )
            ->once()
            ->andReturn(true)
            ->once();

        $mockApplication->shouldReceive('serialize')->twice()->andReturn(['foo' => 'bar']);
        $mockApplication->shouldReceive('canHaveInterimLicence')->with()->once()->andReturn(true);
        $mockApplication->shouldReceive('isLicenceUpgrade')->with()->once()->andReturn('yyy');
        $mockApplication->shouldReceive('isGoods')->with()->once()->andReturn(true);
        $mockApplication->expects('showPeriodOfGraceQuestion')->withNoArgs()->andReturnTrue();

        $this->mockedSmServices['FeesHelperService']
            ->shouldReceive('getTotalOutstandingFeeAmountForApplication')
            ->with(111)
            ->andReturn(123.45)
            ->once()
            ->getMock();

        $this->mockedSmServices['SectionAccessService']
            ->shouldReceive('getAccessibleSections')
            ->with($mockApplication)
            ->andReturn('bar')
            ->once()
            ->getMock();

        $this->mockedSmServices['Review\ApplicationUndertakings']
            ->shouldReceive('getMarkup')
            ->with(['foo' => 'bar', 'isGoods' => true, 'isInternal' => false])
            ->once()
            ->andReturn('markup')
            ->getMock();

        $expected = [
            'foo' => 'bar',
            'canHaveInterimLicence' => true,
            'isLicenceUpgrade' => 'yyy',
            'outstandingFeeTotal' => 123.45,
            'sections' => 'bar',
            'variationCompletion' => 'foo',
            'disableSignatures' => true,
            'declarations' => 'markup',
            'signature' => [],
            'interimFee' => null,
            'showPeriodOfGraceQuestion' => true,
        ];

        $this->assertSame($expected, $this->sut->handleQuery($query)->serialize());
    }

    public function testHandleQueryInterimFeeTypeNotExist(): void
    {
        $query = Qry::create(['id' => 111]);

        $mockFeeTypeInterim = m::mock(RefDataEntity::class);
        $mockGoodsOrPsv = m::mock(RefDataEntity::class);
        $mockLicenceType = m::mock(RefDataEntity::class);
        $createdOn = '2017-01-01';

        $mockApplication = m::mock(\Dvsa\Olcs\Api\Entity\Application\Application::class)
            ->shouldReceive('getId')->withNoArgs()
            ->andReturn(111)
            ->twice()
            ->shouldReceive('getVariationCompletion')->withNoArgs()
            ->andReturn('foo')
            ->once()
            ->shouldReceive('getDigitalSignature')->withNoArgs()
            ->andReturn(null)
            ->once()
            ->shouldReceive('getGoodsOrPsv')->withNoArgs()
            ->andReturn($mockGoodsOrPsv)
            ->once()
            ->shouldReceive('getLicenceType')->withNoArgs()
            ->andReturn($mockLicenceType)
            ->once()
            ->shouldReceive('getCreatedOn')->withNoArgs()
            ->andReturn($createdOn)
            ->once()
            ->shouldReceive('getNiFlag')->withNoArgs()
            ->andReturn('Y')
            ->once()
            ->getMock();

        $this->repoMap['Application']->expects('fetchUsingId')
            ->with($query)
            ->andReturn($mockApplication)
            ->shouldReceive('getRefdataReference')
            ->with(FeeTypeEntity::FEE_TYPE_GRANTINT)
            ->andReturn($mockFeeTypeInterim)
            ->once()
            ->shouldReceive('getReference')
            ->with(TrafficAreaEntity::class, TrafficAreaEntity::NORTHERN_IRELAND_TRAFFIC_AREA_CODE)
            ->andReturn('N')
            ->once();

        $this->repoMap['SystemParameter']->shouldReceive('fetchValue')
            ->with(SystemParameterEntity::DISABLE_GDS_VERIFY_SIGNATURES)
            ->andReturn(true)
            ->once();

        $this->repoMap['Fee']->shouldReceive('fetchInterimFeesByApplicationId')
            ->with(111, true)
            ->once()
            ->andReturn([])
            ->once();

        $this->repoMap['FeeType']->shouldReceive('fetchLatest')
            ->with(
                $mockFeeTypeInterim,
                $mockGoodsOrPsv,
                $mockLicenceType,
                m::type(\DateTime::class),
                'N',
                true
            )
            ->once()
            ->andReturnNull()
            ->once();

        $mockApplication->shouldReceive('serialize')->twice()->andReturn(['foo' => 'bar']);
        $mockApplication->shouldReceive('canHaveInterimLicence')->with()->once()->andReturn(true);
        $mockApplication->shouldReceive('isLicenceUpgrade')->with()->once()->andReturn('yyy');
        $mockApplication->shouldReceive('isGoods')->with()->once()->andReturn(true);
        $mockApplication->expects('showPeriodOfGraceQuestion')->withNoArgs()->andReturnTrue();

        $this->mockedSmServices['FeesHelperService']
            ->shouldReceive('getTotalOutstandingFeeAmountForApplication')
            ->with(111)
            ->andReturn(123.45)
            ->once()
            ->getMock();

        $this->mockedSmServices['SectionAccessService']
            ->shouldReceive('getAccessibleSections')
            ->with($mockApplication)
            ->andReturn('bar')
            ->once()
            ->getMock();

        $this->mockedSmServices['Review\ApplicationUndertakings']
            ->shouldReceive('getMarkup')
            ->with(['foo' => 'bar', 'isGoods' => true, 'isInternal' => false])
            ->once()
            ->andReturn('markup')
            ->getMock();

        $expected = [
            'foo' => 'bar',
            'canHaveInterimLicence' => true,
            'isLicenceUpgrade' => 'yyy',
            'outstandingFeeTotal' => 123.45,
            'sections' => 'bar',
            'variationCompletion' => 'foo',
            'disableSignatures' => true,
            'declarations' => 'markup',
            'signature' => [],
            'interimFee' => null,
            'showPeriodOfGraceQuestion' => true,
        ];

        $this->assertSame($expected, $this->sut->handleQuery($query)->serialize());
    }

    public function testStaleAddressesCompletionShownIncompleteSoSubmitIsNotOffered(): void
    {
        // Addresses completed before sms_number_capture went on, no SMS number yet
        $this->isExternal = true;
        $this->toggleService->expects('isEnabled')->with(FeatureToggle::SMS_NUMBER_CAPTURE)->andReturn(true);

        $query = Qry::create(['id' => 7]);

        $correspondenceCd = m::mock(ContactDetails::class);
        $correspondenceCd->expects('getPhoneContacts')
            ->withNoArgs()->andReturn(new \Doctrine\Common\Collections\ArrayCollection());
        $licence = m::mock(Licence::class);
        $licence->expects('getCorrespondenceCd')->withNoArgs()->andReturn($correspondenceCd);
        $completion = m::mock(ApplicationCompletion::class);
        $completion->expects('getAddressesStatus')->withNoArgs()->andReturn(ApplicationCompletion::STATUS_COMPLETE);

        $application = m::mock(ApplicationEntity::class);
        $application->expects('isVariation')->withNoArgs()->andReturn(false);
        $application->expects('isLicenceUpgrade')->withNoArgs()->andReturnNull();
        $application->expects('getDigitalSignature')->withNoArgs()->andReturnNull();
        $application->expects('getVariationCompletion')->withNoArgs()->andReturnNull();
        $application->expects('showPeriodOfGraceQuestion')->withNoArgs()->andReturnFalse();
        $application->expects('getId')->withNoArgs()->andReturnNull();
        $application->expects('isGoods')->withNoArgs()->andReturnNull();
        $application->expects('getStatus')->withNoArgs()
            ->andReturn(new RefDataEntity(ApplicationEntity::APPLICATION_STATUS_NOT_SUBMITTED));
        $application->expects('getApplicationCompletion')->withNoArgs()->andReturn($completion);
        $application->expects('getLicence')->withNoArgs()->andReturn($licence);
        $application->expects('canHaveInterimLicence')->withNoArgs()->andReturn(false);
        $application->shouldReceive('serialize')->twice()->andReturn([
            'applicationCompletion' => ['addressesStatus' => ApplicationCompletion::STATUS_COMPLETE, 'peopleStatus' => 2],
        ]);

        $this->repoMap['Application']->expects('fetchUsingId')->with($query)->andReturn($application);
        $this->repoMap['SystemParameter']->expects('fetchValue')
            ->with(SystemParameterEntity::DISABLE_GDS_VERIFY_SIGNATURES)->andReturn(false);
        $this->mockedSmServices['FeesHelperService']->expects('getTotalOutstandingFeeAmountForApplication')
            ->with(null)->andReturn(0);
        $this->mockedSmServices['SectionAccessService']->expects('getAccessibleSections')->andReturn([]);
        $this->mockedSmServices['Review\ApplicationUndertakings']->expects('getMarkup')->andReturn('markup');

        $data = $this->sut->handleQuery($query)->serialize();

        $this->assertSame(ApplicationCompletion::STATUS_INCOMPLETE, $data['applicationCompletion']['addressesStatus']);
        $this->assertSame(2, $data['applicationCompletion']['peopleStatus']);
    }
}
