<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Service\Nr;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\PersistentCollection;
use Dvsa\Olcs\Api\Entity\Cases\Cases as CasesEntity;
use Dvsa\Olcs\Api\Entity\ContactDetails\ContactDetails;
use Dvsa\Olcs\Api\Entity\Licence\Licence;
use Dvsa\Olcs\Api\Entity\Si\ErruRequest as ErruRequestEntity;
use Dvsa\Olcs\Api\Entity\Si\SeriousInfringement as SiEntity;
use Dvsa\Olcs\Api\Entity\Si\SiPenalty as SiPenaltyEntity;
use Dvsa\Olcs\Api\Entity\Tm\TransportManager;
use Dvsa\Olcs\Api\Service\Nr\CheckGoodRepute;
use Dvsa\Olcs\Api\Service\Nr\MsiResponse;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Olcs\Logging\Log\Logger;
use Olcs\XmlTools\Xml\XmlNodeBuilder;
use Psr\Log\NullLogger;
use Dvsa\Olcs\Api\Entity\Si\SiPenaltyType;
use Dvsa\Olcs\Api\Entity\Si\SiPenaltyErruRequested;
use Dvsa\Olcs\Api\Entity\ContactDetails\Address;
use Dvsa\Olcs\Api\Entity\System\RefData;
use Dvsa\Olcs\Api\Entity\ContactDetails\Country;

final class ErruXmlXsdValidationTest extends MockeryTestCase
{
    private const string XML_NS = 'https://webgate.ec.testa.eu/move-hub/erru/3.5';
    private const string ERRU_VERSION = '3.5';
    private const string XSD_DIR = __DIR__ . '/../../../../../../module/Api/data/nr/xsd/3.5/';

    /**
     * Restores the static Logger facade. Without this, the mock this test installs stays
     * installed for whatever test runs next, which then fails on log calls it never made.
     */
    protected function tearDown(): void
    {
        Logger::setLogger(new NullLogger());

        parent::tearDown();
    }

    public function testMsiResponseXmlValidatesAgainstXsd(): void
    {
        $xmlBuilder = new XmlNodeBuilder('NotifyCheckResult_Response', self::XML_NS, []);
        $sut = new MsiResponse($xmlBuilder, self::ERRU_VERSION);

        $cases = $this->buildMsiMocks();
        $xmlString = $sut->create($cases);

        $this->assertXmlValidatesAgainstXsd($xmlString, self::XSD_DIR . 'NotifyCheckResult_Response.xsd');
    }

    public function testCheckGoodReputeXmlValidatesAgainstXsd(): void
    {
        Logger::setLogger(new NullLogger());

        $xmlBuilder = new XmlNodeBuilder('CheckGoodRepute_Request', self::XML_NS, []);
        $sut = new CheckGoodRepute($xmlBuilder, self::ERRU_VERSION);

        $transportManager = $this->buildCgrMocks();
        $xmlString = $sut->create($transportManager);

        $this->assertXmlValidatesAgainstXsd($xmlString, self::XSD_DIR . 'CheckGoodRepute_Request.xsd');
    }

    private function buildMsiMocks(): CasesEntity
    {
        $penalty1 = m::mock(SiPenaltyEntity::class)->makePartial();
        $siPenaltyType = m::mock(SiPenaltyType::class);
        $penalty1->expects('getSiPenaltyType')->withNoArgs()->andReturn($siPenaltyType);
        $siPenaltyType->expects('getId')->withNoArgs()->andReturn(101);
        $penalty1->expects('getStartDate')->withNoArgs()->andReturnNull();
        $penalty1->expects('getEndDate')->withNoArgs()->andReturnNull();
        $penalty1->expects('getImposed')->withNoArgs()->andReturn('N');
        $penalty1->expects('getReasonNotImposed')->withNoArgs()->andReturn('Further sanction not required');
        $siPenaltyErruRequested = m::mock(SiPenaltyErruRequested::class);
        $penalty1->expects('getSiPenaltyErruRequested')->withNoArgs()->andReturn($siPenaltyErruRequested);
        $siPenaltyErruRequested->expects('getPenaltyRequestedIdentifier')->withNoArgs()->andReturn(1);

        $penalty2 = m::mock(SiPenaltyEntity::class);
        $siPenaltyTypeMock = m::mock(SiPenaltyType::class);
        $penalty2->expects('getSiPenaltyType')->withNoArgs()->andReturn($siPenaltyTypeMock);
        $siPenaltyTypeMock->expects('getId')->withNoArgs()->andReturn(301);
        $penalty2->expects('getStartDate')->withNoArgs()->andReturn('2024-02-01');
        $penalty2->expects('getEndDate')->withNoArgs()->andReturn('2024-08-01');
        $penalty2->expects('getImposed')->withNoArgs()->andReturn('Y');
        $siPenaltyErruRequestedMock = m::mock(SiPenaltyErruRequested::class);
        $penalty2->expects('getSiPenaltyErruRequested')->withNoArgs()->andReturn($siPenaltyErruRequestedMock);
        $siPenaltyErruRequestedMock->expects('getPenaltyRequestedIdentifier')->withNoArgs()->andReturn(2);

        $appliedPenalties = new PersistentCollection(
            m::mock(EntityManagerInterface::class),
            m::mock(\Doctrine\ORM\Mapping\ClassMetadata::class),
            new ArrayCollection([$penalty1, $penalty2])
        );

        $si = m::mock(SiEntity::class);
        $si->expects('getAppliedPenalties')->withNoArgs()->andReturn($appliedPenalties);

        $contactDetails = m::mock(ContactDetails::class);
        $address = m::mock(Address::class);
        $contactDetails->expects('getAddress')->withNoArgs()->andReturn($address);
        $address->expects('toArray')->withNoArgs()->andReturn([
            'addressLine1' => '123 Test Street',
            'postcode' => 'LS1 1AA',
            'town' => 'Leeds',
        ]);

        $licence = m::mock(Licence::class);
        $licence->expects('getContactAddress')->withNoArgs()->andReturn($contactDetails);

        $erruRequest = m::mock(ErruRequestEntity::class);
        $erruRequest->expects('getWorkflowId')->withNoArgs()->andReturn('e933f62c-ceae-4833-b022-c4f69e2211ef');
        $erruRequest->expects('getNotificationNumber')->withNoArgs()->andReturn('0ffefb6b-6344-4a60-9a53-4381c32f');
        $erruRequest->expects('getOriginatingAuthority')->withNoArgs()->andReturn('Driver and Vehicle Agency');
        $erruRequest->expects('getTransportUndertakingName')->withNoArgs()->andReturn('Test Transport Ltd');
        $erruRequest->expects('getCommunityLicenceNumber')->withNoArgs()->andReturn('UKGB/OB1234567/00001');
        $erruRequest->expects('getTotAuthVehicles')->withNoArgs()->andReturn(10);
        $communityLicenceStatus = m::mock(RefData::class);
        $erruRequest->expects('getCommunityLicenceStatus')->withNoArgs()->andReturn($communityLicenceStatus);
        $communityLicenceStatus->expects('getDescription')->withNoArgs()->andReturn('Active');

        $cases = m::mock(CasesEntity::class);
        $cases->expects('canSendMsiResponse')->withNoArgs()->andReturnTrue();
        $cases->expects('getLicence')->withNoArgs()->andReturn($licence);
        $cases->expects('getErruRequest')->withNoArgs()->andReturn($erruRequest);
        $cases->expects('getSeriousInfringements')->withNoArgs()->andReturn(new ArrayCollection([$si]));

        return $cases;
    }

    private function buildCgrMocks(): TransportManager
    {
        $person = m::mock(\Dvsa\Olcs\Api\Entity\Person\Person::class);
        $person->expects('getFamilyName')->withNoArgs()->andReturn('Smith');
        $person->expects('getForename')->withNoArgs()->andReturn('John');
        $person->expects('getBirthDate')->withNoArgs()->andReturn('1980-05-15');
        $person->expects('getBirthPlace')->withNoArgs()->andReturn('London');

        $qualification = m::mock(\Dvsa\Olcs\Api\Entity\Tm\TmQualification::class);
        $countryCode = m::mock(Country::class);
        $qualification->expects('getCountryCode')->withNoArgs()->andReturn($countryCode);
        $countryCode->expects('getId')->withNoArgs()->andReturn('GB');
        $qualification->expects('getSerialNo')->withNoArgs()->andReturn('CPC001');
        $qualification->expects('getIssuedDate')->withNoArgs()->andReturn('2015-06-01');

        $qualifications = new ArrayCollection([$qualification]);

        $homeCd = m::mock(\Dvsa\Olcs\Api\Entity\ContactDetails\ContactDetails::class);
        $homeCd->expects('getPerson')->withNoArgs()->andReturn($person);

        $tm = m::mock(TransportManager::class);
        $tm->expects('hasReputeCheckAddress')->withNoArgs()->andReturnTrue();
        $tm->expects('getMostRecentQualification')->withNoArgs()->andReturn($qualifications);
        $tm->expects('getHomeCd')->withNoArgs()->andReturn($homeCd);

        return $tm;
    }

    private function assertXmlValidatesAgainstXsd(string $xml, string $xsdPath): void
    {
        $this->assertFileExists($xsdPath, "XSD file not found: $xsdPath");

        $dom = new \DOMDocument();
        $dom->loadXML($xml);

        libxml_use_internal_errors(true);
        $isValid = $dom->schemaValidate($xsdPath);
        $errors = libxml_get_errors();
        libxml_clear_errors();
        libxml_use_internal_errors(false);

        $errorMessages = [];
        foreach ($errors as $error) {
            $errorMessages[] = sprintf('Line %d: %s', $error->line, trim($error->message));
        }

        $this->assertTrue(
            $isValid,
            "XML failed XSD validation:\n" . implode("\n", $errorMessages) . "\n\nXML:\n" . $xml
        );
    }
}
