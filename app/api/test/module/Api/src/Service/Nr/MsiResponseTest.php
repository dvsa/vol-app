<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Service\Nr;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\PersistentCollection;
use Dvsa\Olcs\Api\Domain\Exception\ForbiddenException;
use Dvsa\Olcs\Api\Entity\Cases\Cases as CasesEntity;
use Dvsa\Olcs\Api\Entity\ContactDetails\ContactDetails;
use Dvsa\Olcs\Api\Entity\Licence\Licence;
use Dvsa\Olcs\Api\Entity\Si\ErruRequest as ErruRequestEntity;
use Dvsa\Olcs\Api\Entity\Si\SeriousInfringement as SiEntity;
use Dvsa\Olcs\Api\Entity\Si\SiPenalty as SiPenaltyEntity;
use Dvsa\Olcs\Api\Service\Nr\MsiResponse;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Olcs\XmlTools\Xml\XmlNodeBuilder;
use Dvsa\Olcs\Api\Entity\Si\SiPenaltyType;
use Dvsa\Olcs\Api\Entity\Si\SiPenaltyErruRequested;
use Dvsa\Olcs\Api\Entity\System\RefData;
use Dvsa\Olcs\Api\Entity\ContactDetails\Address;

final class MsiResponseTest extends MockeryTestCase
{
    public function testCreateThrowsException(): void
    {
        $this->expectException(ForbiddenException::class);

        $cases = m::mock(CasesEntity::class);
        $cases->expects('canSendMsiResponse')->withNoArgs()->andReturnFalse();

        $sut = new MsiResponse(m::mock(XmlNodeBuilder::class), "3.4");
        $sut->create($cases);
    }

    public function testCreateWithLicenceNoContactDetails(): void
    {
        $licence = m::mock(Licence::class);
        $licence->expects('getContactAddress')->withNoArgs()->andReturnNull();

        $this->commonCreateAssertions(
            $licence,
            MsiResponse::AUTHORITY_TC,
            'unknown',
            'unknown',
            'unknown'
        );
    }

    public function testCreateWithLicenceAndContactDetails(): void
    {
        $address = 'address';
        $postcode = 'postcode';
        $city = 'city';

        $addressDetails = [
            'addressLine1' => $address,
            'postcode' => $postcode,
            'town' => $city,
        ];

        $contactDetails = m::mock(ContactDetails::class);
        $addressMock = m::mock(Address::class);
        $contactDetails->expects('getAddress')->withNoArgs()->andReturn($addressMock);
        $addressMock->expects('toArray')->withNoArgs()->andReturn($addressDetails);

        $licence = m::mock(Licence::class);
        $licence->expects('getContactAddress')->withNoArgs()->andReturn($contactDetails);

        $this->commonCreateAssertions(
            $licence,
            MsiResponse::AUTHORITY_TC,
            $city,
            $address,
            $postcode
        );
    }

    public function testCreateWithLicenceAndEmptyContactDetails(): void
    {
        $contactDetails = m::mock(ContactDetails::class);
        $address = m::mock(Address::class);
        $contactDetails->expects('getAddress')->withNoArgs()->andReturn($address);
        $address->expects('toArray')->withNoArgs()->andReturn([]);

        $licence = m::mock(Licence::class);
        $licence->expects('getContactAddress')->withNoArgs()->andReturn($contactDetails);

        $this->commonCreateAssertions(
            $licence,
            MsiResponse::AUTHORITY_TC,
            'unknown',
            'unknown',
            'unknown'
        );
    }

    public function testCreateWithNoLicence(): void
    {
        $this->commonCreateAssertions(
            null,
            MsiResponse::AUTHORITY_TRU,
            'unknown',
            'unknown',
            'unknown'
        );
    }

    public function commonCreateAssertions(
        ?Licence $licence,
        string $authority,
        string $city,
        string $address,
        string $postCode,
    ): void {
        $siPenaltyTypeId1 = 101;
        $siPenaltyTypeId2 = 102;
        $penaltyRequestedIdentifier1 = 888;
        $penaltyRequestedIdentifier2 = 999;
        $reasonNotImposed = 'reason not imposed';
        $notificationNumber = 214124;
        $erruOriginatingAuthority = 'originating authority';
        $erruTransportUndertaking = 'transport undertaking';
        $startDate = '2015-01-31';
        $endDate = '2015-05-16';
        $workflowId = "FB4F5CE2-4D38-4AB8-8185-03947C939393";
        $communityLicenceNumber = 'GBUK/OB1234567/00001';
        $totAuthVehicles = 10;
        $communityLicenceStatus = 'Active';
        $schemaVersion = '3.5';

        $penalty1 = m::mock(SiPenaltyEntity::class)->makePartial();
        $siPenaltyType = m::mock(SiPenaltyType::class);
        $penalty1->expects('getSiPenaltyType')->withNoArgs()->andReturn($siPenaltyType);
        $siPenaltyType->expects('getId')->withNoArgs()->andReturn($siPenaltyTypeId1);
        $penalty1->expects('getStartDate')->withNoArgs()->andReturnNull();
        $penalty1->expects('getEndDate')->withNoArgs()->andReturnNull();
        $penalty1->expects('getImposed')->withNoArgs()->andReturn('N');
        $penalty1->expects('getReasonNotImposed')->withNoArgs()->andReturn($reasonNotImposed);
        $siPenaltyErruRequested = m::mock(SiPenaltyErruRequested::class);
        $penalty1->expects('getSiPenaltyErruRequested')->withNoArgs()->andReturn($siPenaltyErruRequested);
        $siPenaltyErruRequested->expects('getPenaltyRequestedIdentifier')
            ->withNoArgs()
            ->andReturn($penaltyRequestedIdentifier1);

        $penalty2 = m::mock(SiPenaltyEntity::class);
        $siPenaltyTypeMock = m::mock(SiPenaltyType::class);
        $penalty2->expects('getSiPenaltyType')->withNoArgs()->andReturn($siPenaltyTypeMock);
        $siPenaltyTypeMock->expects('getId')->withNoArgs()->andReturn($siPenaltyTypeId2);
        $penalty2->expects('getStartDate')->withNoArgs()->andReturn($startDate);
        $penalty2->expects('getEndDate')->withNoArgs()->andReturn($endDate);
        $penalty2->expects('getImposed')->withNoArgs()->andReturn('Y');
        $penalty2->shouldReceive('getReasonNotImposed')->never();
        $siPenaltyErruRequestedMock = m::mock(SiPenaltyErruRequested::class);
        $penalty2->expects('getSiPenaltyErruRequested')->withNoArgs()->andReturn($siPenaltyErruRequestedMock);
        $siPenaltyErruRequestedMock->expects('getPenaltyRequestedIdentifier')
            ->withNoArgs()
            ->andReturn($penaltyRequestedIdentifier2);

        $appliedPenalties = new PersistentCollection(
            m::mock(EntityManagerInterface::class),
            m::mock(\Doctrine\ORM\Mapping\ClassMetadata::class),
            new ArrayCollection([$penalty1, $penalty2])
        );

        $seriousInfringement = m::mock(SiEntity::class);
        $seriousInfringement->expects('getAppliedPenalties')->withNoArgs()->andReturn($appliedPenalties);

        $seriousInfringements = new ArrayCollection([$seriousInfringement]);

        $erruRequest = m::mock(ErruRequestEntity::class);
        $erruRequest->expects('getNotificationNumber')->withNoArgs()->andReturn($notificationNumber);
        $erruRequest->expects('getWorkflowId')->withNoArgs()->andReturn($workflowId);
        $erruRequest->expects('getTransportUndertakingName')->withNoArgs()->andReturn($erruTransportUndertaking);
        $erruRequest->expects('getOriginatingAuthority')->withNoArgs()->andReturn($erruOriginatingAuthority);
        $erruRequest->expects('getCommunityLicenceNumber')->withNoArgs()->andReturn($communityLicenceNumber);
        $erruRequest->expects('getTotAuthVehicles')->withNoArgs()->andReturn($totAuthVehicles);
        $communityLicenceStatusMock = m::mock(RefData::class);
        $erruRequest->expects('getCommunityLicenceStatus')->withNoArgs()->andReturn($communityLicenceStatusMock);
        $communityLicenceStatusMock->expects('getDescription')->withNoArgs()->andReturn($communityLicenceStatus);

        $cases = m::mock(CasesEntity::class);
        $cases->expects('canSendMsiResponse')->withNoArgs()->andReturnTrue();
        $cases->expects('getSeriousInfringements')->withNoArgs()->andReturn($seriousInfringements);
        $cases->expects('getLicence')->withNoArgs()->andReturn($licence);
        $cases->expects('getErruRequest')->withNoArgs()->andReturn($erruRequest);

        $expectedXmlResponse = 'xml';
        $xmlNodeBuilder = m::mock(XmlNodeBuilder::class)->makePartial();
        $xmlNodeBuilder->expects('buildTemplate')->withNoArgs()->andReturn($expectedXmlResponse);

        $sut = new MsiResponse($xmlNodeBuilder, $schemaVersion);
        $actualXmlResponse = $sut->create($cases);

        $header = [
            'name' => 'Header',
            'attributes' => [
                'version' => $schemaVersion,
                'technicalId' => $sut->getTechnicalId(),
                'workflowId' => $workflowId,
                'sentAt' => $sut->getResponseDateTime(),
                'timeoutValue' => $sut->getTimeoutDateTime(),
                'from' => 'UK',
                'to' => 'EU',
            ],
        ];

        $body = [
            'name' => 'Body',
            'attributes' => [
                'businessCaseId' => $notificationNumber,
                'originatingAuthority' => $erruOriginatingAuthority,
                'respondingAuthority' => $authority,
                'statusCode' => 'OK',
            ],
            'nodes' => [
                0 => [
                    'name' => 'TransportUndertaking',
                    'attributes' => [
                        'transportUndertakingName' => $erruTransportUndertaking,
                        'communityLicenceNumber' => $communityLicenceNumber,
                        'communityLicenceStatus' => $communityLicenceStatus,
                        'numberOfVehicles' => $totAuthVehicles,
                    ],
                    'nodes' => [
                        0 => [
                            'name' => 'TransportUndertakingAddress',
                            'attributes' => [
                                'address' => $address,
                                'postCode' => $postCode,
                                'city' => $city,
                                'country' => 'UK',
                            ],
                        ],
                    ],
                ],
                1 => [
                    'name' => 'PenaltiesImposed',
                    'nodes' => [
                        0 => [
                            'name' => 'PenaltyImposed',
                            'attributes' => [
                                'authorityImposingPenalty' => $authority,
                                'penaltyTypeImposed' => $siPenaltyTypeId1,
                                'penaltyRequestedIdentifier' => $penaltyRequestedIdentifier1,
                                'isImposed' => 'false',
                                'reason' => $reasonNotImposed,
                            ]
                        ],
                        1 => [
                            'name' => 'PenaltyImposed',
                            'attributes' => [
                                'authorityImposingPenalty' => $authority,
                                'penaltyTypeImposed' => $siPenaltyTypeId2,
                                'penaltyRequestedIdentifier' => $penaltyRequestedIdentifier2,
                                'isImposed' => 'true',
                                'startDate' => $startDate,
                                'endDate' => $endDate,
                            ],
                        ],
                    ],
                ],
            ],
        ];

        $expectedXmlData = [
            'Header' => $header,
            'Body' => $body
        ];

        $this->assertSame($expectedXmlData, $sut->getXmlBuilder()->getData());
        $this->assertSame($expectedXmlResponse, $actualXmlResponse);
    }
}
