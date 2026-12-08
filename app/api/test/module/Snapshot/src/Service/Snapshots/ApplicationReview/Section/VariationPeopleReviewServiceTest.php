<?php

declare(strict_types=1);

/**
 * Variation People Review Service Test
 *
 * @author Rob Caiger <rob@clocal.co.uk>
 */

namespace Dvsa\OlcsTest\Snapshot\Service\Snapshots\ApplicationReview\Section;

use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Dvsa\Olcs\Snapshot\Service\Snapshots\ApplicationReview\Section\AbstractReviewServiceServices;
use Dvsa\Olcs\Snapshot\Service\Snapshots\ApplicationReview\Section\PeopleReviewService;
use Dvsa\Olcs\Snapshot\Service\Snapshots\ApplicationReview\Section\VariationPeopleReviewService;
use Dvsa\Olcs\Api\Entity\Organisation\Organisation;
use Laminas\I18n\Translator\TranslatorInterface;

/**
 * Variation People Review Service Test
 *
 * @author Rob Caiger <rob@clocal.co.uk>
 */
final class VariationPeopleReviewServiceTest extends MockeryTestCase
{
    private VariationPeopleReviewService $sut;

    private TranslatorInterface&m\MockInterface $mockTranslator;

    private PeopleReviewService&m\MockInterface $mockPeopleReview;

    #[\Override]
    public function setUp(): void
    {
        $this->mockTranslator = m::mock(TranslatorInterface::class);

        $abstractReviewServiceServices = m::mock(AbstractReviewServiceServices::class);
        $abstractReviewServiceServices->expects('getTranslator')
            ->withNoArgs()
            ->andReturn($this->mockTranslator);

        $this->mockPeopleReview = m::mock(PeopleReviewService::class);

        $this->sut = new VariationPeopleReviewService(
            $abstractReviewServiceServices,
            $this->mockPeopleReview
        );
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('simpleProvider')]
    public function testGetConfigFromDataSimple(mixed $orgType): void
    {
        $data = [
            'licence' => [
                'organisation' => [
                    'type' => [
                        'id' => $orgType
                    ]
                ]
            ]
        ];

        $this->mockTranslator->expects('translate')->with('variation-review-people-change')
            ->andReturnUsing(
                fn(string $string) => $string . '-translated'
            );

        $expected = ['freetext' => 'variation-review-people-change-translated'];

        $this->assertSame($expected, $this->sut->getConfigFromData($data));
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('provider')]
    public function testGetConfigFromData(mixed $data, mixed $noOfPeople, mixed $expected): void
    {
        $this->mockPeopleReview->expects('shouldShowPosition')
            ->with($data)
            ->andReturn(true)
            ->shouldReceive('getConfigFromData')
            ->times($noOfPeople)
            ->andReturn('PERSON_CONFIG');

        $this->assertSame($expected, $this->sut->getConfigFromData($data));
    }

    public static function provider(): \Iterator
    {
        yield [
            [
                'applicationOrganisationPersons' => [
                    [
                        'action' => 'A',
                        'person' => 'Andy'
                    ],
                    [
                        'action' => 'U',
                        'person' => 'Uncle Sam'
                    ],
                    [
                        'action' => 'D',
                        'person' => 'Danny'
                    ]
                ],
                'licence' => [
                    'organisation' => [
                        'type' => [
                            'id' => Organisation::ORG_TYPE_REGISTERED_COMPANY
                        ]
                    ]
                ]
            ],
            3,
            [
                'subSections' => [
                    [
                        'title' => 'variation-review-people-A-title',
                        'mainItems' => [
                            'PERSON_CONFIG'
                        ]
                    ],
                    [
                        'title' => 'variation-review-people-U-title',
                        'mainItems' => [
                            'PERSON_CONFIG'
                        ]
                    ],
                    [
                        'title' => 'variation-review-people-D-title',
                        'mainItems' => [
                            'PERSON_CONFIG'
                        ]
                    ]
                ]
            ]
        ];
    }

    public static function simpleProvider(): \Iterator
    {
        yield [Organisation::ORG_TYPE_SOLE_TRADER];
        yield [Organisation::ORG_TYPE_PARTNERSHIP];
    }
}
