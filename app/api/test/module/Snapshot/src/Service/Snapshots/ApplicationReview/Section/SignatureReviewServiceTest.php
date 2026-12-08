<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Snapshot\Service\Snapshots\ApplicationReview\Section;

use Dvsa\Olcs\Api\Entity\DigitalSignature;
use Dvsa\Olcs\Api\Entity\Organisation\Organisation;
use Dvsa\Olcs\Api\Entity\System\RefData;
use Dvsa\Olcs\Snapshot\Service\Snapshots\ApplicationReview\Section\AbstractReviewServiceServices;
use Dvsa\Olcs\Snapshot\Service\Snapshots\ApplicationReview\Section\SignatureReviewService;
use Laminas\I18n\Translator\TranslatorInterface;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Mockery as m;

final class SignatureReviewServiceTest extends MockeryTestCase
{
    /**
     * @var SignatureReviewService
     */
    protected $sut;

    /** @var TranslatorInterface */
    protected $translator;

    #[\Override]
    public function setUp(): void
    {
        $this->translator = m::mock(TranslatorInterface::class);

        $abstractReviewServiceServices = m::mock(AbstractReviewServiceServices::class);
        $abstractReviewServiceServices->expects('getTranslator')
            ->withNoArgs()
            ->andReturn($this->translator);

        $this->sut = new SignatureReviewService($abstractReviewServiceServices);
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('physicalSignatureDataProvider')]
    public function testPhysicalSignature(mixed $data, mixed $expected): void
    {
        $this->translator->expects('translate')
            ->with($expected['markup'])
            ->andReturn($expected['markup'] . '-translated');

        $this->translator->expects('translate')
            ->with($expected['signature_address'])
            ->andReturn($expected['signature_address'] . '-translated');

        $this->translator->expects('translate')
            ->with('markup-application_undertakings_signature')
            ->andReturn('markup-application_undertakings_signature-translated');

        $signatureType = m::mock(RefData::class);
        $signatureType->expects('getId')->withNoArgs()
            ->andReturn(RefData::SIG_PHYSICAL_SIGNATURE);

        $organisation = m::mock(Organisation::class);
        $type = m::mock(RefData::class);
        $organisation->expects('getType')->withNoArgs()->andReturn($type);
        $type->expects('getId')->withNoArgs()->andReturn($data['org_type']);

        $markup = $this->sut->getConfigFromData([
            'signatureType' => $signatureType,
            'digitalSignature' => null,
            'organisation' => $organisation,
            'isNi' => $data['is_ni']
        ]);

        $expected = [
            'markup' => "markup-application_undertakings_signature-translated"
        ];

        $this->assertSame($expected, $markup);
    }

    public function testDigitalSignature(): void
    {
        $signature = m::mock(DigitalSignature::class);
        $signature->expects('getSignatureName')->withNoArgs()->andReturn('test-name');
        $signature->expects('getDateOfBirth')->withNoArgs()->andReturn("2019-01-29");
        $signature->expects('getCreatedOn')->with(true)->andReturn("2019-01-29");

        $this->translator->expects('translate')
            ->with('markup-signature-digital')
            ->andReturn('%s__%s__%s__translated');

        $signatureType = m::mock(RefData::class);
        $signatureType->expects('getId')->withNoArgs()
            ->andReturn(RefData::SIG_DIGITAL_SIGNATURE);

        $markup = $this->sut->getConfigFromData([
            'signatureType' => $signatureType,
            'digitalSignature' => $signature
        ]);
        $expected = ['markup' => "test-name__29 Jan 2019__29 Jan 2019__translated"];

        $this->assertSame($expected, $markup);
    }

    public static function physicalSignatureDataProvider(): \Iterator
    {
        yield 'is_not_ni' => [
            'data' => [
                'is_ni' => false,
                'org_type' => Organisation::ORG_TYPE_REGISTERED_COMPANY
            ],
            'expected' => [
                'signature_address' => 'markup-application_undertakings_signature_address_gb',
                'markup' => 'undertakings_directors_signature'
            ]
        ];
        yield 'is_ni' => [
            'data' => [
                'is_ni' => true,
                'org_type' => Organisation::ORG_TYPE_REGISTERED_COMPANY
            ],
            'expected' => [
                'signature_address' => 'markup-application_undertakings_signature_address_ni',
                'markup' => 'undertakings_directors_signature'
            ]
        ];
        yield 'registered_company' => [
            'data' => [
                'is_ni' => false,
                'org_type' => Organisation::ORG_TYPE_REGISTERED_COMPANY
            ],
            'expected' => [
                'signature_address' => 'markup-application_undertakings_signature_address_gb',
                'markup' => 'undertakings_directors_signature'
            ]
        ];
        yield 'llp' => [
            'data' => [
                'is_ni' => false,
                'org_type' => Organisation::ORG_TYPE_LLP
            ],
            'expected' => [
                'signature_address' => 'markup-application_undertakings_signature_address_gb',
                'markup' => 'undertakings_directors_signature'
            ]
        ];
        yield 'partnership' => [
            'data' => [
                'is_ni' => false,
                'org_type' => Organisation::ORG_TYPE_PARTNERSHIP
            ],
            'expected' => [
                'signature_address' => 'markup-application_undertakings_signature_address_gb',
                'markup' => 'undertakings_partners_signature'
            ]
        ];
        yield 'sole_trader' => [
            'data' => [
                'is_ni' => false,
                'org_type' => Organisation::ORG_TYPE_SOLE_TRADER
            ],
            'expected' => [
                'signature_address' => 'markup-application_undertakings_signature_address_gb',
                'markup' => 'undertakings_owners_signature'
            ]
        ];
        yield 'other' => [
            'data' => [
                'is_ni' => false,
                'org_type' => Organisation::ORG_TYPE_OTHER
            ],
            'expected' => [
                'signature_address' => 'markup-application_undertakings_signature_address_gb',
                'markup' => 'undertakings_responsiblepersons_signature'
            ]
        ];
        yield 'irfo' => [
            'data' => [
                'is_ni' => false,
                'org_type' => Organisation::ORG_TYPE_IRFO
            ],
            'expected' => [
                'signature_address' => 'markup-application_undertakings_signature_address_gb',
                'markup' => 'undertakings_responsiblepersons_signature'
            ]
        ];
    }
}
