<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Domain\Service;

use Dvsa\Olcs\Api\Service\AddressHelper\AddressHelperService;
use Psr\Container\ContainerInterface;
use Mockery as m;
use Doctrine\Common\Collections\ArrayCollection;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Dvsa\Olcs\Api\Domain\Exception\ValidationException;
use Dvsa\Olcs\Api\Domain\Service\TrafficAreaValidator;
use Dvsa\Olcs\Api\Entity\System\RefData;
use Dvsa\Olcs\Api\Entity\Application\Application;
use Dvsa\Olcs\Api\Entity\TrafficArea\TrafficArea;
use Dvsa\Olcs\Api\Entity\Licence\Licence;

final class TrafficAreaValidatorTest extends MockeryTestCase
{
    protected TrafficAreaValidator $sut;

    protected m\MockInterface|AddressHelperService $addressService;

    #[\Override]
    public function setUp(): void
    {
        $this->addressService = m::mock(AddressHelperService::class);

        $container = m::mock(ContainerInterface::class);
        $container->shouldReceive('get')
            ->with(AddressHelperService::class)
            ->once()
            ->andReturn($this->addressService);

        $this->sut = new TrafficAreaValidator();
        $this->sut->__invoke($container, TrafficAreaValidator::class);
    }

    public function testCalidateForSameTrafficAreasWithPostcodeWithNullPostcode(): void
    {
        $this->addressService->shouldReceive('fetchTrafficAreaByPostcodeOrUprn')
            ->with('POSTCODE')
            ->once()
            ->andReturn(null);

        $application = m::mock(Application::class);

        $this->assertTrue($this->sut->validateForSameTrafficAreasWithPostcode($application, 'POSTCODE'));
    }

    public function testCalidateForSameTrafficAreasWithPostcode(): void
    {
        $trafficArea = m::mock(TrafficArea::class)->shouldReceive('getId')->with()->once()->andReturn('X')->getMock();

        $this->addressService->shouldReceive('fetchTrafficAreaByPostcodeOrUprn')
            ->with('POSTCODE')
            ->once()
            ->andReturn($trafficArea);

        $application = m::mock(Application::class);
        $licence = m::mock();
        $application->expects('getLicence')->withNoArgs()->andReturn($licence);
        $organisation = m::mock();
        $licence->expects('getOrganisation')->withNoArgs()->andReturn($organisation);
        $organisation->shouldReceive('getLicences')->with()->once()->andReturn([]);

        $this->assertTrue($this->sut->validateForSameTrafficAreasWithPostcode($application, 'POSTCODE'));
    }

    public function testValidateErrorWithGoodsLicence(): void
    {
        $organisation = new \Dvsa\Olcs\Api\Entity\Organisation\Organisation();
        $licence = new Licence($organisation, new RefData());
        $application = new Application($licence, new RefData(), false);
        $application->setGoodsOrPsv(new RefData(Licence::LICENCE_CATEGORY_GOODS_VEHICLE));

        $licence->addApplications($application);
        $organisation->addLicences($licence);

        $lic1 = m::mock(Licence::class);
        $status = m::mock();
        $lic1->expects('getStatus')->withNoArgs()->andReturn($status);
        $status->expects('getId')->withNoArgs()->andReturn(Licence::LICENCE_STATUS_VALID);
        $trafficArea = m::mock();
        $lic1->expects('getTrafficArea')->withNoArgs()->andReturn($trafficArea);
        $trafficArea->expects('getId')->withNoArgs()->andReturn('TA');
        $lic1->expects('hasQueuedRevocation')->withNoArgs()->andReturn(false);
        $lic1->expects('getApplications')->withNoArgs()->andReturn(new ArrayCollection());
        $lic1->expects('isGoods')->withNoArgs()->andReturn(false);
        $organisation->addLicences($lic1);

        $ta = new TrafficArea();
        $ta->setId('TA')->setName('TA_NAME');
        $lic2 = m::mock(Licence::class);
        $statusMock = m::mock();
        $lic2->expects('getStatus')->withNoArgs()->andReturn($statusMock);
        $statusMock->expects('getId')->withNoArgs()->andReturn(Licence::LICENCE_STATUS_VALID);
        $lic2->shouldReceive('getTrafficArea')->withNoArgs()->twice()->andReturn($ta);
        $lic2->expects('hasQueuedRevocation')->withNoArgs()->andReturn(false);
        $lic2->expects('isGoods')->withNoArgs()->andReturn(true);
        $organisation->addLicences($lic2);

        $result = $this->sut->validateForSameTrafficAreas($application, 'TA');

        $this->assertSame(['ERR_TA_GOODS' => 'TA_NAME'], $result);
    }

    public function testValidateErrorWithPsvLicence(): void
    {
        $organisation = new \Dvsa\Olcs\Api\Entity\Organisation\Organisation();
        $licence = new Licence($organisation, new RefData());
        $application = new Application($licence, new RefData(), false);
        $application->setGoodsOrPsv(new RefData(Licence::LICENCE_CATEGORY_PSV));

        $licence->addApplications($application);
        $organisation->addLicences($licence);

        $ta = new TrafficArea();
        $ta->setId('TA')->setName('TA_NAME');
        $lic2 = m::mock(Licence::class);
        $status = m::mock();
        $lic2->expects('getStatus')->withNoArgs()->andReturn($status);
        $status->expects('getId')->withNoArgs()->andReturn(Licence::LICENCE_STATUS_VALID);
        $lic2->shouldReceive('getTrafficArea')->withNoArgs()->twice()->andReturn($ta);
        $lic2->expects('hasQueuedRevocation')->withNoArgs()->andReturn(false);
        $lic2->expects('isPsv')->withNoArgs()->andReturn(true);
        $lic2->expects('isSpecialRestricted')->withNoArgs()->andReturn(false);
        $lic2->expects('isRestricted')->withNoArgs()->andReturn(false);
        $organisation->addLicences($lic2);

        $result = $this->sut->validateForSameTrafficAreas($application, 'TA');

        $this->assertSame(['ERR_TA_PSV' => 'TA_NAME'], $result);
    }

    public function testValidateErrorWithPsvRestrictedLicence(): void
    {
        $organisation = new \Dvsa\Olcs\Api\Entity\Organisation\Organisation();
        $licence = new Licence($organisation, new RefData());
        $application = new Application($licence, new RefData(), false);
        $application->setGoodsOrPsv(new RefData(Licence::LICENCE_CATEGORY_PSV));
        $application->setLicenceType(new RefData(Licence::LICENCE_TYPE_RESTRICTED));
        $licence->addApplications($application);
        $organisation->addLicences($licence);

        $ta = new TrafficArea();
        $ta->setId('TA')->setName('TA_NAME');
        $lic2 = m::mock(Licence::class);
        $status = m::mock();
        $lic2->expects('getStatus')->withNoArgs()->andReturn($status);
        $status->expects('getId')->withNoArgs()->andReturn(Licence::LICENCE_STATUS_VALID);
        $lic2->shouldReceive('getTrafficArea')->withNoArgs()->twice()->andReturn($ta);
        $lic2->expects('hasQueuedRevocation')->withNoArgs()->andReturn(false);
        $lic2->expects('isPsv')->withNoArgs()->andReturn(true);
        $lic2->expects('isRestricted')->withNoArgs()->andReturn(true);
        $organisation->addLicences($lic2);

        $result = $this->sut->validateForSameTrafficAreas($application, 'TA');

        $this->assertSame(['ERR_TA_PSV_RES' => 'TA_NAME'], $result);
    }

    public function testValidateErrorWithPsvSrLicence(): void
    {
        $organisation = new \Dvsa\Olcs\Api\Entity\Organisation\Organisation();
        $licence = new Licence($organisation, new RefData());
        $application = new Application($licence, new RefData(), false);
        $application->setGoodsOrPsv(new RefData(Licence::LICENCE_CATEGORY_PSV));
        $application->setLicenceType(new RefData(Licence::LICENCE_TYPE_SPECIAL_RESTRICTED));

        $licence->addApplications($application);
        $organisation->addLicences($licence);

        $ta = new TrafficArea();
        $ta->setId('TA')->setName('TA_NAME');
        $lic2 = m::mock(Licence::class);
        $status = m::mock();
        $lic2->expects('getStatus')->withNoArgs()->andReturn($status);
        $status->expects('getId')->withNoArgs()->andReturn(Licence::LICENCE_STATUS_VALID);
        $lic2->shouldReceive('getTrafficArea')->withNoArgs()->twice()->andReturn($ta);
        $lic2->expects('hasQueuedRevocation')->withNoArgs()->andReturn(false);
        $lic2->expects('isPsv')->withNoArgs()->andReturn(true);
        $lic2->expects('isSpecialRestricted')->withNoArgs()->andReturn(true);
        $organisation->addLicences($lic2);

        $result = $this->sut->validateForSameTrafficAreas($application, 'TA');

        $this->assertSame(['ERR_TA_PSV_SR' => 'TA_NAME'], $result);
    }

    public function testValidateErrorWithPsvApplication(): void
    {
        $organisation = new \Dvsa\Olcs\Api\Entity\Organisation\Organisation();
        $licence = new Licence($organisation, new RefData());
        $application = new Application($licence, new RefData(), false);
        $application->setGoodsOrPsv(new RefData(Licence::LICENCE_CATEGORY_PSV));

        $licence->addApplications($application);
        $organisation->addLicences($licence);

        $trafficArea = new TrafficArea();
        $trafficArea->setId('TA');
        $trafficArea->setName('TA_NAME');

        $app1 = m::mock(Application::class);
        $status = m::mock();
        $app1->expects('getStatus')->withNoArgs()->andReturn($status);
        $status->expects('getId')->withNoArgs()->andReturn(Application::APPLICATION_STATUS_GRANTED);
        $app1->expects('isNew')->withNoArgs()->andReturn(true);
        $app1->shouldReceive('getTrafficArea')->withNoArgs()->times(3)->andReturn($trafficArea);
        $app1->expects('isPsv')->withNoArgs()->andReturn(true);
        $app1->expects('isSpecialRestricted')->withNoArgs()->andReturn(false);

        $lic1 = m::mock(Licence::class);
        $statusMock = m::mock();
        $lic1->expects('getStatus')->withNoArgs()->andReturn($statusMock);
        $statusMock->expects('getId')->withNoArgs()->andReturn(Licence::LICENCE_STATUS_REVOKED);
        $lic1->expects('getApplications')->withNoArgs()->andReturn(new ArrayCollection([$app1]));
        $organisation->addLicences($lic1);

        $result = $this->sut->validateForSameTrafficAreas($application, 'TA');

        $this->assertSame(['ERR_TA_PSV' => 'TA_NAME'], $result);
    }

    public function testValidateErrorWithPsvSrApplication(): void
    {
        $organisation = new \Dvsa\Olcs\Api\Entity\Organisation\Organisation();
        $licence = new Licence($organisation, new RefData());
        $application = new Application($licence, new RefData(), false);
        $application->setGoodsOrPsv(new RefData(Licence::LICENCE_CATEGORY_PSV));
        $application->setLicenceType(new RefData(Licence::LICENCE_TYPE_SPECIAL_RESTRICTED));

        $licence->addApplications($application);
        $organisation->addLicences($licence);

        $trafficArea = new TrafficArea();
        $trafficArea->setId('TA');
        $trafficArea->setName('TA_NAME');

        $app1 = m::mock(Application::class);
        $status = m::mock();
        $app1->expects('getStatus')->withNoArgs()->andReturn($status);
        $status->expects('getId')->withNoArgs()->andReturn(Application::APPLICATION_STATUS_GRANTED);
        $app1->expects('isNew')->withNoArgs()->andReturn(true);
        $app1->shouldReceive('getTrafficArea')->withNoArgs()->times(3)->andReturn($trafficArea);
        $app1->expects('isPsv')->withNoArgs()->andReturn(true);
        $app1->expects('isSpecialRestricted')->withNoArgs()->andReturn(true);

        $lic1 = m::mock(Licence::class);
        $statusMock = m::mock();
        $lic1->expects('getStatus')->withNoArgs()->andReturn($statusMock);
        $statusMock->expects('getId')->withNoArgs()->andReturn(Licence::LICENCE_STATUS_REVOKED);
        $lic1->expects('getApplications')->withNoArgs()->andReturn(new ArrayCollection([$app1]));
        $organisation->addLicences($lic1);

        $result = $this->sut->validateForSameTrafficAreas($application, 'TA');

        $this->assertSame(['ERR_TA_PSV_SR' => 'TA_NAME'], $result);
    }

    public function testValidateErrorWithGoodsLicenceSameLicence(): void
    {
        $organisation = new \Dvsa\Olcs\Api\Entity\Organisation\Organisation();
        $licence = new Licence($organisation, new RefData());
        $application = new Application($licence, new RefData(), false);
        $application->setGoodsOrPsv(new RefData(Licence::LICENCE_CATEGORY_GOODS_VEHICLE));

        $licence->addApplications($application);
        $organisation->addLicences($licence);

        $lic1 = m::mock(Licence::class);
        $lic1->shouldReceive('getTrafficArea->getId')->andReturn('TA');
        $lic1->shouldReceive('getTrafficArea->getName')->andReturn('TA_NAME');
        $lic1->expects('getApplications')->withNoArgs()->andReturn(new ArrayCollection());
        $lic1->expects('getOrganisation')->withNoArgs()->andReturn($organisation);
        $organisation->addLicences($lic1);

        $application->setLicence($lic1);

        $result = $this->sut->validateForSameTrafficAreas($application, 'TA');

        $this->assertTrue($result);
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dataProviderActiveLicenceStatusTypes')]
    public function testValidateErrorWithGoodsLicenceStatus(mixed $licenceStatus, mixed $expectValidationMessage): void
    {
        $organisation = new \Dvsa\Olcs\Api\Entity\Organisation\Organisation();
        $licence = new Licence($organisation, new RefData());
        $application = new Application($licence, new RefData(), false);
        $application->setGoodsOrPsv(new RefData(Licence::LICENCE_CATEGORY_GOODS_VEHICLE));

        $licence->addApplications($application);
        $organisation->addLicences($licence);

        $trafficArea = new TrafficArea();
        $trafficArea->setId('TA')->setName('TA_NAME');

        $lic1 = m::mock(Licence::class);
        $status = m::mock();
        $lic1->expects('getStatus')->withNoArgs()->andReturn($status);
        $status->expects('getId')->withNoArgs()->andReturn($licenceStatus);
        $lic1->shouldReceive('getTrafficArea')->withNoArgs()->andReturn($trafficArea);
        $lic1->shouldReceive('hasQueuedRevocation')->withNoArgs()->andReturn(false);
        $lic1->shouldReceive('getApplications')->withNoArgs()->andReturn(new ArrayCollection());
        $lic1->shouldReceive('isGoods')->withNoArgs()->andReturn(true);
        $organisation->addLicences($lic1);

        $result = $this->sut->validateForSameTrafficAreas($application, 'TA');

        if ($expectValidationMessage) {
            $this->assertSame(['ERR_TA_GOODS' => 'TA_NAME'], $result);
        } else {
            $this->assertTrue($result);
        }
    }

    public function testValidateErrorWithGoodsLicenceHasQueuedRevocation(): void
    {
        $organisation = new \Dvsa\Olcs\Api\Entity\Organisation\Organisation();
        $licence = new Licence($organisation, new RefData());
        $application = new Application($licence, new RefData(), false);
        $application->setGoodsOrPsv(new RefData(Licence::LICENCE_CATEGORY_GOODS_VEHICLE));

        $licence->addApplications($application);
        $organisation->addLicences($licence);

        $lic1 = m::mock(Licence::class);
        $status = m::mock();
        $lic1->expects('getStatus')->withNoArgs()->andReturn($status);
        $status->expects('getId')->withNoArgs()->andReturn(Licence::LICENCE_STATUS_VALID);
        $lic1->shouldReceive('getTrafficArea->getId')->andReturn('TA');
        $lic1->shouldReceive('getTrafficArea->getName')->andReturn('TA_NAME');
        $lic1->expects('hasQueuedRevocation')->withNoArgs()->andReturn(true);
        $lic1->expects('getApplications')->withNoArgs()->andReturn(new ArrayCollection());
        $organisation->addLicences($lic1);

        $result = $this->sut->validateForSameTrafficAreas($application, 'TA');

        $this->assertTrue($result);
    }

    public function testValidateErrorWithGoodsLicenceDifferentTrafficArea(): void
    {
        $organisation = new \Dvsa\Olcs\Api\Entity\Organisation\Organisation();
        $licence = new Licence($organisation, new RefData());
        $application = new Application($licence, new RefData(), false);
        $application->setGoodsOrPsv(new RefData(Licence::LICENCE_CATEGORY_GOODS_VEHICLE));

        $licence->addApplications($application);
        $organisation->addLicences($licence);

        $lic1 = m::mock(Licence::class);
        $status = m::mock();
        $lic1->expects('getStatus')->withNoArgs()->andReturn($status);
        $status->expects('getId')->withNoArgs()->andReturn(Licence::LICENCE_STATUS_VALID);
        $trafficArea = m::mock();
        $lic1->expects('getTrafficArea')->withNoArgs()->andReturn($trafficArea);
        $trafficArea->expects('getId')->withNoArgs()->andReturn('TA');
        $lic1->expects('hasQueuedRevocation')->withNoArgs()->andReturn(false);
        $lic1->expects('getApplications')->withNoArgs()->andReturn(new ArrayCollection());
        $organisation->addLicences($lic1);

        $result = $this->sut->validateForSameTrafficAreas($application, 'TA2');

        $this->assertTrue($result);
    }

    public function testValidateErrorWithGoodsApplication(): void
    {
        $organisation = new \Dvsa\Olcs\Api\Entity\Organisation\Organisation();
        $licence = new Licence($organisation, new RefData());
        $application = new Application($licence, new RefData(), false);
        $application->setGoodsOrPsv(new RefData(Licence::LICENCE_CATEGORY_GOODS_VEHICLE));

        $licence->addApplications($application);
        $organisation->addLicences($licence);

        $trafficArea = new TrafficArea();
        $trafficArea->setId('TA');
        $trafficArea->setName('TA_NAME');

        $app1 = m::mock(Application::class);
        $status = m::mock();
        $app1->expects('getStatus')->withNoArgs()->andReturn($status);
        $status->expects('getId')->withNoArgs()->andReturn(Application::APPLICATION_STATUS_GRANTED);
        $app1->expects('isNew')->withNoArgs()->andReturn(true);
        $app1->shouldReceive('getTrafficArea')->withNoArgs()->twice()->andReturn($trafficArea);
        $app1->expects('isGoods')->withNoArgs()->andReturn(false);

        $app2 = m::mock(Application::class);
        $statusMock = m::mock();
        $app2->expects('getStatus')->withNoArgs()->andReturn($statusMock);
        $statusMock->expects('getId')->withNoArgs()->andReturn(Application::APPLICATION_STATUS_GRANTED);
        $app2->expects('isNew')->withNoArgs()->andReturn(true);
        $app2->shouldReceive('getTrafficArea')->withNoArgs()->times(3)->andReturn($trafficArea);
        $app2->expects('isGoods')->withNoArgs()->andReturn(true);

        $lic1 = m::mock(Licence::class);
        $statusMock2 = m::mock();
        $lic1->expects('getStatus')->withNoArgs()->andReturn($statusMock2);
        $statusMock2->expects('getId')->withNoArgs()->andReturn(Licence::LICENCE_STATUS_REVOKED);
        $lic1->expects('getApplications')->withNoArgs()->andReturn(new ArrayCollection([$app1, $app2]));
        $organisation->addLicences($lic1);

        $result = $this->sut->validateForSameTrafficAreas($application, 'TA');

        $this->assertSame(['ERR_TA_GOODS' => 'TA_NAME'], $result);
    }

    public function testValidateErrorWithGoodsApplicationSameApp(): void
    {
        $organisation = new \Dvsa\Olcs\Api\Entity\Organisation\Organisation();
        $licence = new Licence($organisation, new RefData());
        $application = new Application($licence, new RefData(), false);
        $application->setGoodsOrPsv(new RefData(Licence::LICENCE_CATEGORY_GOODS_VEHICLE));

        $licence->addApplications($application);
        $organisation->addLicences($licence);

        $trafficArea = new TrafficArea();
        $trafficArea->setId('TA');
        $trafficArea->setName('TA_NAME');

        $app1 = m::mock(Application::class);
        $app1->shouldReceive('getLicence')->withNoArgs()->times(3)->andReturn($licence);

        $lic1 = m::mock(Licence::class);
        $status = m::mock();
        $lic1->expects('getStatus')->withNoArgs()->andReturn($status);
        $status->expects('getId')->withNoArgs()->andReturn(Licence::LICENCE_STATUS_REVOKED);
        $lic1->expects('getApplications')->withNoArgs()->andReturn(new ArrayCollection([$app1]));
        $organisation->addLicences($lic1);

        $result = $this->sut->validateForSameTrafficAreas($app1, 'TA');

        $this->assertTrue($result);
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dataProviderActiveApplicationStatusTypes')]
    public function testValidateErrorWithGoodsApplicationStatus(mixed $status, mixed $expectValidationMessage): void
    {
        $organisation = new \Dvsa\Olcs\Api\Entity\Organisation\Organisation();
        $licence = new Licence($organisation, new RefData());
        $application = new Application($licence, new RefData(), false);
        $application->setGoodsOrPsv(new RefData(Licence::LICENCE_CATEGORY_GOODS_VEHICLE));

        $licence->addApplications($application);
        $organisation->addLicences($licence);

        $trafficArea = new TrafficArea();
        $trafficArea->setId('TA');
        $trafficArea->setName('TA_NAME');

        $app1 = m::mock(Application::class);
        $statusMock = m::mock();
        $app1->expects('getStatus')->withNoArgs()->andReturn($statusMock);
        $statusMock->expects('getId')->withNoArgs()->andReturn($status);
        $app1->shouldReceive('isNew')->withNoArgs()->andReturn(true);
        $app1->shouldReceive('getTrafficArea')->withNoArgs()->andReturn($trafficArea);
        $app1->shouldReceive('isGoods')->withNoArgs()->andReturn(true);

        $lic1 = m::mock(Licence::class);
        $statusMock2 = m::mock();
        $lic1->expects('getStatus')->withNoArgs()->andReturn($statusMock2);
        $statusMock2->expects('getId')->withNoArgs()->andReturn(Licence::LICENCE_STATUS_REVOKED);
        $lic1->expects('getApplications')->withNoArgs()->andReturn(new ArrayCollection([$app1]));
        $organisation->addLicences($lic1);
        $organisation->addLicences($licence);

        $result = $this->sut->validateForSameTrafficAreas($application, 'TA');

        if ($expectValidationMessage) {
            $this->assertSame(['ERR_TA_GOODS' => 'TA_NAME'], $result);
        } else {
            $this->assertTrue($result);
        }
    }

    public static function dataProviderActiveLicenceStatusTypes(): \Iterator
    {
        yield [Licence::LICENCE_STATUS_VALID, true];
        yield [Licence::LICENCE_STATUS_SUSPENDED, true];
        yield [Licence::LICENCE_STATUS_CURTAILED, true];
        yield [Licence::LICENCE_STATUS_CANCELLED, false];
        yield [Licence::LICENCE_STATUS_CONTINUATION_NOT_SOUGHT, false];
        yield [Licence::LICENCE_STATUS_GRANTED, false];
        yield [Licence::LICENCE_STATUS_NOT_SUBMITTED, false];
        yield [Licence::LICENCE_STATUS_REFUSED, false];
        yield [Licence::LICENCE_STATUS_REVOKED, false];
        yield [Licence::LICENCE_STATUS_SURRENDERED, false];
        yield [Licence::LICENCE_STATUS_TERMINATED, false];
        yield [Licence::LICENCE_STATUS_UNDER_CONSIDERATION, false];
        yield [Licence::LICENCE_STATUS_UNLICENSED, false];
        yield [Licence::LICENCE_STATUS_WITHDRAWN, false];
    }

    public static function dataProviderActiveApplicationStatusTypes(): \Iterator
    {
        yield [Application::APPLICATION_STATUS_NOT_SUBMITTED, true];
        yield [Application::APPLICATION_STATUS_UNDER_CONSIDERATION, true];
        yield [Application::APPLICATION_STATUS_GRANTED, true];
        yield [Application::APPLICATION_STATUS_CANCELLED, false];
        yield [Application::APPLICATION_STATUS_CURTAILED, false];
        yield [Application::APPLICATION_STATUS_NOT_TAKEN_UP, false];
        yield [Application::APPLICATION_STATUS_REFUSED, false];
        yield [Application::APPLICATION_STATUS_VALID, false];
        yield [Application::APPLICATION_STATUS_WITHDRAWN, false];
    }

    public function testValidateTrafficAreaWithPostcodeWithEmptyPostcode(): void
    {
        $postcode = '';

        $app = m::mock(Application::class);

        $exception = false;
        try {
            $this->sut->validateTrafficAreaWithPostcode($app, $postcode);
        } catch (\Exception) {
            $exception = true;
        }

        $this->assertFalse($exception);
    }

    public function testValidateTrafficAreaWithPostcodeWithAddressServiceFailure(): void
    {
        $postcode = 'AB1 2CD';

        $this->addressService->shouldReceive('fetchTrafficAreaByPostcodeOrUprn')
            ->with($postcode)
            ->once()
            ->andThrow(new \Exception());

        $app = m::mock(Application::class);

        $exception = false;
        try {
            $this->sut->validateTrafficAreaWithPostcode($app, $postcode);
        } catch (\Exception) {
            $exception = true;
        }

        $this->assertFalse($exception);
    }

    public function testValidateTrafficAreaWithPostcodeWithNoTaMatched(): void
    {
        $postcode = 'AB1 2CD';

        $this->addressService->shouldReceive('fetchTrafficAreaByPostcodeOrUprn')
            ->with($postcode)
            ->once()
            ->andReturn(null);

        $app = m::mock(Application::class);

        $exception = false;
        try {
            $this->sut->validateTrafficAreaWithPostcode($app, $postcode);
        } catch (\Exception) {
            $exception = true;
        }

        $this->assertFalse($exception);
    }

    public function testValidateTrafficAreaWithPostcodeForGbAppAndNiTa(): void
    {
        $postcode = 'AB1 2CD';

        $trafficArea = new TrafficArea();
        $trafficArea->setId(TrafficArea::NORTHERN_IRELAND_TRAFFIC_AREA_CODE);

        $this->addressService->shouldReceive('fetchTrafficAreaByPostcodeOrUprn')
            ->with($postcode)
            ->once()
            ->andReturn($trafficArea);

        $app = m::mock(Application::class);
        $app->shouldReceive('isNew')
            ->withNoArgs()
            ->once()
            ->andReturnTrue()
            ->shouldReceive('getNiFlag')
            ->withNoArgs()
            ->once()
            ->andReturn('N');

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage(TrafficAreaValidator::ERR_TA_NI_APP);

        $this->sut->validateTrafficAreaWithPostcode($app, $postcode);
    }

    public function testValidateTrafficAreaWithPostcodeForNiAppAndNiTa(): void
    {
        $postcode = 'AB1 2CD';

        $trafficArea = new TrafficArea();
        $trafficArea->setId(TrafficArea::NORTHERN_IRELAND_TRAFFIC_AREA_CODE);

        $this->addressService->shouldReceive('fetchTrafficAreaByPostcodeOrUprn')
            ->with($postcode)
            ->once()
            ->andReturn($trafficArea);

        $app = m::mock(Application::class);
        $app->shouldReceive('isNew')
            ->withNoArgs()
            ->once()
            ->andReturnTrue()
            ->shouldReceive('getNiFlag')
            ->withNoArgs()
            ->once()
            ->andReturn('Y');

        $exception = false;
        try {
            $this->sut->validateTrafficAreaWithPostcode($app, $postcode);
        } catch (\Exception) {
            $exception = true;
        }

        $this->assertFalse($exception);
    }
}
