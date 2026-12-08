<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Snapshot\Service\Snapshots\ApplicationReview\Section;

use Dvsa\Olcs\Api\Domain\QueryHandler\Result;
use Dvsa\Olcs\Api\Domain\QueryHandlerManager;
use Dvsa\Olcs\Snapshot\Service\Snapshots\ApplicationReview\Section\AbstractReviewServiceServices;
use Dvsa\Olcs\Snapshot\Service\Snapshots\ApplicationReview\Section\ApplicationKnowledgeExperienceReviewService;
use Dvsa\Olcs\Transfer\Query\Application\KnowledgeExperience;
use Laminas\I18n\Translator\TranslatorInterface;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;

final class ApplicationKnowledgeExperienceReviewServiceTest extends MockeryTestCase
{
    private ApplicationKnowledgeExperienceReviewService $sut;

    private TranslatorInterface&m\MockInterface $mockTranslator;

    private QueryHandlerManager&m\MockInterface $qhManager;

    #[\Override]
    public function setUp(): void
    {
        $this->mockTranslator = m::mock(TranslatorInterface::class);

        $abstractReviewServiceServices = m::mock(
            AbstractReviewServiceServices::class
        );

        $abstractReviewServiceServices
            ->expects('getTranslator')
            ->withNoArgs()
            ->andReturn($this->mockTranslator);

        $this->qhManager = m::mock(QueryHandlerManager::class);

        $this->sut = new ApplicationKnowledgeExperienceReviewService(
            $abstractReviewServiceServices,
            $this->qhManager
        );
    }

    public function testGetConfigFromDataWithOlatSelected(): void
    {
        $data = [
            'id' => 123,
        ];

        $this->mockKnowledgeExperienceQuery([
            'knowledgeExperienceOlat' => 'Y',
            'documents' => [],
        ]);

        $this->mockTranslator
            ->expects('translate')
            ->with('Yes')
            ->andReturn('Yes-translated');

        $expected = [
            'multiItems' => [
                [
                    [
                        'label' => 'application-review-knowledge-experience-olat',
                        'value' => 'Yes-translated',
                    ],
                ],
            ],
        ];

        $this->assertSame(
            $expected,
            $this->sut->getConfigFromData($data)
        );
    }

    public function testGetConfigFromDataWithEvidenceDocuments(): void
    {
        $data = [
            'id' => 123,
        ];

        $this->mockKnowledgeExperienceQuery([
            'knowledgeExperienceOlat' => 'N',
            'documents' => [
                [
                    'description' => 'foo.txt',
                ],
                [
                    'description' => 'bar.txt',
                ],
                [
                    'description' => '<img src=x onerror=alert(1)>.pdf',
                ],
            ],
        ]);

        $expected = [
            'multiItems' => [
                [
                    [
                        'label' => 'application-review-knowledge-experience-evidence',
                        'noEscape' => true,
                        'value' => 'foo.txt<br>bar.txt<br>&lt;img src=x onerror=alert(1)&gt;.pdf',
                    ],
                ],
            ],
        ];

        $this->assertSame(
            $expected,
            $this->sut->getConfigFromData($data)
        );
    }

    public function testGetConfigFromDataWithOlatSelectedAndEvidenceDocuments(): void
    {
        $data = [
            'id' => 123,
        ];

        $this->mockKnowledgeExperienceQuery([
            'knowledgeExperienceOlat' => 'Y',
            'documents' => [
                [
                    'description' => 'foo.txt',
                ],
                [
                    'description' => 'bar.txt',
                ],
            ],
        ]);

        $this->mockTranslator
            ->expects('translate')
            ->with('Yes')
            ->andReturn('Yes-translated');

        $expected = [
            'multiItems' => [
                [
                    [
                        'label' => 'application-review-knowledge-experience-evidence',
                        'noEscape' => true,
                        'value' => 'foo.txt<br>bar.txt',
                    ],
                    [
                        'label' => 'application-review-knowledge-experience-olat',
                        'value' => 'Yes-translated',
                    ],
                ],
            ],
        ];

        $this->assertSame(
            $expected,
            $this->sut->getConfigFromData($data)
        );
    }

    public function testGetConfigFromDataWithNothingSupplied(): void
    {
        $data = [
            'id' => 123,
        ];

        $this->mockKnowledgeExperienceQuery([
            'knowledgeExperienceOlat' => 'N',
            'documents' => [],
        ]);

        $expected = [
            'multiItems' => [
                [
                    [
                        'label' => 'application-review-knowledge-experience-evidence',
                        'noEscape' => true,
                        'value' => '',
                    ],
                ],
            ],
        ];

        $this->assertSame(
            $expected,
            $this->sut->getConfigFromData($data)
        );
    }

    private function mockKnowledgeExperienceQuery(array $knowledgeExperienceData): void
    {
        $result = m::mock(Result::class);
        $result->expects('serialize')
            ->withNoArgs()
            ->andReturn($knowledgeExperienceData);

        $this->qhManager
            ->expects('handleQuery')
            ->with(m::on(
                fn(KnowledgeExperience $query): bool => $query instanceof KnowledgeExperience && $query->getId() === 123
            ))
            ->andReturn($result);
    }
}
