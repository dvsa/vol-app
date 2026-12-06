<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Snapshot\Service\Snapshots\Surrender\Section;

use Dvsa\Olcs\Api\Entity\ContactDetails\Address;
use Dvsa\Olcs\Api\Entity\ContactDetails\ContactDetails;
use Dvsa\Olcs\Api\Entity\Licence\Licence;
use Dvsa\Olcs\Api\Entity\Organisation\Organisation;
use Dvsa\Olcs\Api\Entity\Surrender;
use Dvsa\Olcs\Snapshot\Service\Snapshots\Surrender\Section\AbstractReviewServiceServices;
use Dvsa\Olcs\Snapshot\Service\Snapshots\Surrender\Section\LicenceDetailsService;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Laminas\I18n\Translator\TranslatorInterface;

final class LicenceDetailsServiceTest extends MockeryTestCase
{
    /** @var LicenceDetailsService review service */
    protected $sut;

    #[\Override]
    public function setUp(): void
    {
        $mockTranslator = m::mock(TranslatorInterface::class);

        $abstractReviewServiceServices = m::mock(AbstractReviewServiceServices::class);
        $abstractReviewServiceServices->expects('getTranslator')
            ->withNoArgs()
            ->andReturn($mockTranslator);

        $this->sut = new LicenceDetailsService($abstractReviewServiceServices);
    }

    public function testGetConfigFromData(): void
    {
        $organisation = m::mock(Organisation::class);
        $organisation->expects('getName')->withNoArgs()->andReturn('OrgName');

        $address = m::mock(Address::class);
        $address->expects('getAddressLine1')->withNoArgs()->andReturn('Address Line 1');
        $address->expects('getAddressLine2')->withNoArgs()->andReturn('Address Line 2');
        $address->expects('getAddressLine3')->withNoArgs()->andReturn('Address Line 3');
        $address->expects('getAddressLine4')->withNoArgs()->andReturn('Address Line 4');
        $address->expects('getTown')->withNoArgs()->andReturn('Town');
        $address->expects('getPostcode')->withNoArgs()->andReturn('Postcode');
        $address->expects('getCountryCode')->withNoArgs()->andReturn(null);

        $contactDetails = m::mock(ContactDetails::class);
        $contactDetails->expects('getAddress')->withNoArgs()->andReturn($address);

        $licence = m::mock(Licence::class);
        $licence->expects('getLicNo')->withNoArgs()->andReturn('ABC12345');
        $licence->expects('getOrganisation')->withNoArgs()->andReturn($organisation);
        $licence->expects('getTradingName')->withNoArgs()->andReturn('Trading Name');
        $licence->expects('getCorrespondenceCd')->withNoArgs()->andReturn($contactDetails);

        $surrender = m::mock(Surrender::class);
        $surrender->expects('getLicence')->withNoArgs()->andReturn($licence);

        $markup = $this->sut->getConfigFromData($surrender);

        $expected = [
            'multiItems' => [
                [
                    [
                        'label' => 'surrender-review-licence-number',
                        'value' => 'ABC12345'
                    ],
                    [
                        'label' => 'surrender-review-licence-holder',
                        'value' => 'OrgName'
                    ],
                    [
                        'label' => 'surrender-review-licence-trading-name',
                        'value' => 'Trading Name'
                    ],
                    [
                        'label' => 'surrender-review-licence-correspondence-address',
                        'value' => 'Address Line 1, Address Line 2, Address Line 3, Address Line 4, Town, Postcode'
                    ],
                ]
            ]
        ];

        $this->assertEquals($expected, $markup);
    }
}
