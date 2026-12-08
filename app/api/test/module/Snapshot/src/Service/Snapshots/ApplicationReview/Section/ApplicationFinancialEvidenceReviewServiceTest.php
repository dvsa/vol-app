<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Snapshot\Service\Snapshots\ApplicationReview\Section;

use Dvsa\Olcs\Api\Domain\QueryHandlerManager;
use Dvsa\Olcs\Api\Entity\Application\Application;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Dvsa\Olcs\Snapshot\Service\Snapshots\ApplicationReview\Section\AbstractReviewServiceServices;
use Dvsa\Olcs\Snapshot\Service\Snapshots\ApplicationReview\Section\ApplicationFinancialEvidenceReviewService;
use Laminas\I18n\Translator\TranslatorInterface;
use Dvsa\Olcs\Transfer\Query\Application\FinancialEvidence;

/**
 * Application Financial Evidence Review Service Test
 *
 * @author Rob Caiger <rob@clocal.co.uk>
 */
final class ApplicationFinancialEvidenceReviewServiceTest extends MockeryTestCase
{
    private ApplicationFinancialEvidenceReviewService $sut;

    private TranslatorInterface&m\MockInterface $mockTranslator;

    private QueryHandlerManager&m\MockInterface $qhManager;

    #[\Override]
    public function setUp(): void
    {
        $this->mockTranslator = m::mock(TranslatorInterface::class);

        $abstractReviewServiceServices = m::mock(AbstractReviewServiceServices::class);
        $abstractReviewServiceServices->expects('getTranslator')
            ->withNoArgs()
            ->andReturn($this->mockTranslator);

        $this->qhManager = m::mock(QueryHandlerManager::class);

        $this->sut = new ApplicationFinancialEvidenceReviewService(
            $abstractReviewServiceServices,
            $this->qhManager
        );
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('uploadProvider')]
    public function testGetConfigFromDataWithoutDocs(mixed $uploaded, mixed $reviewText): void
    {
        $data = [
            'id' => 123,
            'financialEvidenceUploaded' => $uploaded
        ];

        $expected = [
            'multiItems' => [
                [
                    [
                        'label' => 'application-review-financial-evidence-no-of-vehicles',
                        'value' => 6
                    ],
                    [
                        'label' => 'application-review-financial-evidence-required-finance',
                        'value' => '£123,456'
                    ],
                    [
                        'label' => 'application-review-financial-evidence-evidence',
                        'noEscape' => true,
                        'value' => $reviewText
                    ]
                ]
            ]
        ];

        $handleQuery = m::mock();
        $this->qhManager->expects('handleQuery')->with(m::type(FinancialEvidence::class))->andReturn($handleQuery);
        $handleQuery->expects('serialize')->withNoArgs()
            ->andReturn(
                [
                    'financialEvidence' => [
                        'requiredFinance' => 123456,
                        'applicationVehicles' => 1,
                        'otherLicenceVehicles' => 2,
                        'otherApplicationVehicles' => 3
                    ],
                ]
            );

        $this->mockTranslator->expects('translate')
            ->andReturnUsing(
                fn(string $string) => $string . '-translated'
            );

        $this->assertSame($expected, $this->sut->getConfigFromData($data));
    }

    public static function uploadProvider(): \Iterator
    {
        yield [
            Application::FINANCIAL_EVIDENCE_SEND_IN_POST,
            'application-review-financial-evidence-evidence-post-translated'
        ];
        yield [
            Application::FINANCIAL_EVIDENCE_UPLOAD_LATER,
            'application-review-financial-evidence-evidence-later-translated'
        ];
    }

    public function testGetConfigFromDataWithDocs(): void
    {
        $data = [
            'id' => 123,
            'financialEvidenceUploaded' => Application::FINANCIAL_EVIDENCE_UPLOADED
        ];

        $expected = [
            'multiItems' => [
                [
                    [
                        'label' => 'application-review-financial-evidence-no-of-vehicles',
                        'value' => 6
                    ],
                    [
                        'label' => 'application-review-financial-evidence-required-finance',
                        'value' => '£123,456'
                    ],
                    [
                        'label' => 'application-review-financial-evidence-evidence',
                        'noEscape' => true,
                        'value' => 'foo.txt<br>bar.txt'
                    ]
                ]
            ]
        ];

        $document1 = [
            'description' => 'foo.txt'
        ];
        $document2 = [
            'description' => 'bar.txt'
        ];

        $handleQuery = m::mock();
        $this->qhManager->expects('handleQuery')->with(m::type(FinancialEvidence::class))->andReturn($handleQuery);
        $handleQuery->expects('serialize')->withNoArgs()
            ->andReturn(
                [
                    'financialEvidence' => [
                        'requiredFinance' => 123456,
                        'applicationVehicles' => 1,
                        'otherLicenceVehicles' => 2,
                        'otherApplicationVehicles' => 3
                    ],
                    'documents' => [
                        $document1,
                        $document2
                    ]
                ]
            );

        $this->assertSame($expected, $this->sut->getConfigFromData($data));
    }
}
