<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Cli\Domain\CommandHandler;

use Dvsa\Olcs\Api\Domain\Command\Document\GenerateAndStore;
use Dvsa\Olcs\Api\Entity\ContactDetails\ContactDetails;
use Dvsa\Olcs\Api\Entity\System\Category;
use Dvsa\Olcs\Api\Entity\Tm\TransportManagerLicence;
use Dvsa\Olcs\Cli\Domain\CommandHandler\LastTmLetter;
use Dvsa\Olcs\Email\Data\Message;
use Dvsa\Olcs\Email\Domain\Command\SendEmail;
use Dvsa\Olcs\Transfer\Command\Document\PrintLetter;
use Dvsa\Olcs\Transfer\Command\Task\CreateTask;
use Dvsa\OlcsTest\Api\Domain\CommandHandler\AbstractCommandHandlerTestCase;
use Dvsa\Olcs\Api\Domain\Repository;
use Mockery as m;
use Dvsa\Olcs\Api\Domain\Command\Result;
use Dvsa\Olcs\Api\Entity\Licence\Licence as LicenceEntity;
use Dvsa\Olcs\Api\Entity\User\User as UserEntity;
use Dvsa\Olcs\Api\Entity\Doc\Document as DocumentEntity;
use Dvsa\Olcs\Email\Service\TemplateRenderer;
use Laminas\Mail\Transport\Sendmail;
use Dvsa\Olcs\Email\Exception\EmailNotSentException;
use Dvsa\Olcs\Api\Entity\Organisation\Organisation;
use Dvsa\Olcs\Api\Entity\Application\Application;

final class LastTmLetterTest extends AbstractCommandHandlerTestCase
{
    public function setUp(): void
    {

        $this->sut = new LastTmLetter();

        $this->mockRepo('Licence', Repository\Licence::class);
        $this->mockRepo('User', Repository\User::class);
        $this->mockRepo('Document', Repository\Document::class);
        $this->mockRepo('DocTemplate', Repository\DocTemplate::class);
        $this->mockRepo('TransportManagerLicence', Repository\TransportManagerLicence::class);

        $this->mockedSmServices = [
            TemplateRenderer::class => m::mock(TemplateRenderer::class)
        ];

        $this->mockedSmServices[TemplateRenderer::class]->shouldReceive('renderBody')->andReturnNull();
        parent::setUp();
    }

    public static function dpHandleCommand(): \Iterator
    {
        $sideEffectResultsWithAllowEmail = [
            'GenerateAndStore' => [
                'ids' => [
                    'documents' => [
                        '123' => [
                            'metadata' => json_encode([
                                'details' => [
                                    'category' => Category::CATEGORY_TRANSPORT_MANAGER,
                                    'documentSubCategory' => Category::DOC_SUB_CATEGORY_TRANSPORT_MANAGER_CORRESPONDENCE,
                                    'documentTemplate' => 1,
                                    'allowEmail' => 'Y',
                                    'sendToAddress' => 'correspondenceAddress'
                                ]
                            ]),
                            'address' => 'correspondenceAddress'
                        ],
                    ]
                ]
            ],
            'CreateTask' => [
                'ids' => [
                    'assignedToUser' => 111
                ],
            ]
        ];
        yield 'no_licences_with_removed_tm' => [
            'dataProvider' => [
                'licence' => []
            ],
            'expectedResult' => [
                'id' => [],
                'messages' => []
            ]
        ];
        yield 'licence_with_removed_tm_allow_email_gb_gv' => [
            'dataProvider' => [
                'licence' => [
                    'id' => 1,
                    'licNo' => 'AB123',
                    'isNi' => false,
                    'isPsv' => false,
                    'organisation' => [
                        'allowEmail' => 'Y'
                    ],
                    'correspondenceCd' => null
                ],
                'user' => [
                    'contactDetails ' => [
                        'address' => '12 Food Road'
                    ]
                ],
                'sideEffectResults' => $sideEffectResultsWithAllowEmail

            ],
            'expectedResult' => [
                'id' => [
                    'document' => 123,
                    'correspondenceAddress' => '123',
                ],
                'messages' => [
                    "Document id '123', queued for print",
                    "Correspondence record created",
                    "Email sent"
                ]
            ]
        ];
        yield 'licence_with_removed_tm_correspondenceCd_email_null' => [
            'dataProvider' => [
                'licence' => [
                    'id' => 1,
                    'licNo' => 'AB123',
                    'isNi' => false,
                    'isPsv' => false,
                    'organisation' => [
                        'allowEmail' => 'Y'
                    ],
                    'correspondenceCd' => [
                        'emailAddress' => null
                    ]
                ],
                'user' => [
                    'contactDetails ' => [
                        'address' => '12 Food Road'
                    ]
                ],
                'sideEffectResults' => $sideEffectResultsWithAllowEmail

            ],
            'expectedResult' => [
                'id' => [
                    'document' => 123,
                    'correspondenceAddress' => '123',
                ],
                'messages' => [
                    "Document id '123', queued for print",
                    "Correspondence record created",
                    "Email sent",
                ]
            ]
        ];
        yield 'licence_with_removed_tm_correspondenceCd_with_email_not_existing_user' => [
            'dataProvider' => [
                'licence' => [
                    'id' => 1,
                    'licNo' => 'AB123',
                    'isNi' => false,
                    'isPsv' => false,
                    'organisation' => [
                        'allowEmail' => 'Y'
                    ],
                    'correspondenceCd' => [
                        'emailAddress' => 'test@email.com'
                    ]
                ],
                'user' => [
                    'contactDetails ' => [
                        'address' => '12 Food Road'
                    ],
                    'fetchFirstByEmailOrFalse' => false
                ],
                'sideEffectResults' => $sideEffectResultsWithAllowEmail

            ],
            'expectedResult' => [
                'id' => [
                    'document' => 123,
                    'correspondenceAddress' => '123',
                ],
                'messages' => [
                    "Document id '123', queued for print",
                    "Correspondence record created",
                    "Email sent",]
            ]
        ];
        yield 'licence_with_removed_tm_correspondenceCd_with_email_existing_user' => [
            'dataProvider' => [
                'licence' => [
                    'id' => 1,
                    'licNo' => 'AB123',
                    'isNi' => false,
                    'isPsv' => false,
                    'organisation' => [
                        'allowEmail' => 'Y'
                    ],
                    'correspondenceCd' => [
                        'emailAddress' => 'test@email.com'
                    ]
                ],
                'user' => [
                    'contactDetails ' => [
                        'address' => '12 Food Road'
                    ],
                    'fetchFirstByEmailOrFalse' => static fn () => m::mock(UserEntity::class)
                ],
                'sideEffectResults' => $sideEffectResultsWithAllowEmail

            ],
            'expectedResult' => [
                'id' => [
                    'document' => 123,
                    'correspondenceAddress' => '123',
                ],
                'messages' => [
                    "Document id '123', queued for print",
                    "Correspondence record created",
                    "Email sent"
                ]
            ]
        ];
        yield 'licence_with_removed_tm_allow_email_ni_gv' => [
            'dataProvider' => [
                'licence' => [
                    'id' => 1,
                    'licNo' => 'AB123',
                    'isNi' => true,
                    'isPsv' => false,
                    'organisation' => [
                        'allowEmail' => 'Y'
                    ],
                    'correspondenceCd' => null
                ],
                'user' => [
                    'contactDetails ' => [
                        'address' => '12 Food Road'
                    ]
                ],
                'sideEffectResults' => $sideEffectResultsWithAllowEmail

            ],
            'expectedResult' => [
                'id' => [
                    'document' => 123,
                    'correspondenceAddress' => '123',
                ],
                'messages' => [
                    "Document id '123', queued for print",
                    "Correspondence record created",
                    "Email sent",
                ]
            ]
        ];
        yield 'licence_with_removed_tm_not_allow_email_gb_psv' => [
            'dataProvider' => [
                'licence' => [
                    'id' => 1,
                    'licNo' => 'AB123',
                    'isNi' => false,
                    'isPsv' => true,
                    'organisation' => [
                        'allowEmail' => 'N'
                    ],
                    'correspondenceCd' => null
                ],
                'user' => [
                    'contactDetails ' => [
                        'address' => '12 Food Road'
                    ]
                ],
                'sideEffectResults' => [
                    'GenerateAndStore' => [
                        'ids' => [
                            'documents' => [
                                '123' => [
                                    'metadata' => json_encode([
                                        'details' => [
                                            'category' => Category::CATEGORY_TRANSPORT_MANAGER,
                                            'documentSubCategory' => Category::DOC_SUB_CATEGORY_TRANSPORT_MANAGER_CORRESPONDENCE,
                                            'documentTemplate' => 1,
                                            'allowEmail' => 'N',
                                            'sendToAddress' => 'correspondenceAddress'
                                        ]
                                    ]),
                                    'address' => 'correspondenceAddress'
                                ],
                            ]
                        ]
                    ],
                    'CreateTask' => [
                        'ids' => [
                            'assignedToUser' => 111
                        ]

                    ]
                ]

            ],
            'expectedResult' => [
                'id' => [
                    'document' => 123,
                    'correspondenceAddress' => '123',
                ],
                'messages' => [
                    "Document id '123', queued for print",
                ]
            ]
        ];
        yield 'multiple_removed_tms_only_one_document' => [
            'dataProvider' => [
                'licence' => [
                    'id' => 1,
                    'licNo' => 'AB123',
                    'isNi' => false,
                    'isPsv' => false,
                    'organisation' => [
                        'allowEmail' => 'Y',
                        'name' => 'Test Operator Ltd',
                    ],
                    'correspondenceCd' => [
                        'emailAddress' => 'test@email.com'
                    ]
                ],
                'user' => [
                    'fetchFirstByEmailOrFalse' => false
                ],
                'sideEffectResults' => [
                    'GenerateAndStore' => [
                        'ids' => [
                            'documents' => [
                                '123' => [
                                    'metadata' => json_encode([
                                        'details' => [
                                            'category' => Category::CATEGORY_TRANSPORT_MANAGER,
                                            'documentSubCategory' => Category::DOC_SUB_CATEGORY_TRANSPORT_MANAGER_CORRESPONDENCE,
                                            'documentTemplate' => 1285,
                                            'allowEmail' => 'Y',
                                            'sendToAddress' => 'correspondenceAddress',
                                        ]
                                    ]),
                                ],
                            ]
                        ]
                    ],
                    'CreateTask' => [
                        'ids' => []

                    ],
                ],
                'multipleRemovedTms' => true,
            ],
            'expectedResult' => [
                'id' => [
                    'document' => 123,
                    '' => 123,
                ],
                'messages' => [
                    "Document id '123', queued for print",
                    "Correspondence record created",
                    "Email sent"
                ]
            ]
        ];
        yield 'licence_with_active_variation_updated_tm_skip_ptr' => [
            'dataProvider' => [
                'licence' => [
                    'id' => 1,
                    'licNo' => 'AB123',
                    'isNi' => false,
                    'isPsv' => false,
                    'organisation' => [
                        'allowEmail' => 'Y'
                    ],
                    'correspondenceCd' => null
                ],
                'user' => [],
                'activeVariationHasUpdatedTm' => true,
                'sideEffectResults' => [
                    'GenerateAndStore' => [
                        'ids' => [
                            'documents' => []
                        ]
                    ],
                    'CreateTask' => [
                        'ids' => []
                    ]
                ],
            ],
            'expectedResult' => [
                'id' => [],
                'messages' => []
            ]
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpHandleCommand')]
    public function testHandleCommand(mixed $dataProvider, mixed $expectedResult): void
    {
        // The provider supplies the fetched user as a closure so the mock is built inside this test.
        if (($dataProvider['user']['fetchFirstByEmailOrFalse'] ?? null) instanceof \Closure) {
            $dataProvider['user']['fetchFirstByEmailOrFalse'] = $dataProvider['user']['fetchFirstByEmailOrFalse']();
        }

        $licenceRepo = $this->repoMap['Licence'];

        $licence = empty($dataProvider['licence']) ? null : m::mock(LicenceEntity::class);

        if ($licence !== null) {
            $this->mockLicence($licence, $dataProvider);

            if (!empty($dataProvider['activeVariationHasUpdatedTm'])) {
                $variation = m::mock(Application::class);
                $variation->shouldReceive('hasUpdatedTransportManagers')->withNoArgs()
                    ->once()
                    ->andReturn(true);

                $licence->shouldReceive('getActiveVariations')->withNoArgs()
                    ->once()
                    ->andReturn([$variation]);
            } else {
                $licence->shouldReceive('getActiveVariations')->withNoArgs()
                    ->once()
                    ->andReturn([]);
            }

            if (array_key_exists('fetchFirstByEmailOrFalse', $dataProvider['user'])) {
                $fetchedUser = $dataProvider['user']['fetchFirstByEmailOrFalse'];

                if ($fetchedUser instanceof m\MockInterface) {
                    $fetchedUser->shouldReceive('getTranslateToWelsh')->withNoArgs()->once()->andReturn('N');
                }

                $this->repoMap['User']
                    ->shouldReceive('fetchFirstByEmailOrFalse')->with('test@email.com')
                    ->once()
                    ->andReturn($fetchedUser);

                $this->expectedSideEffect(SendEmail::class, [], new Result());
            }
        }

        $eligibleLicences = $licence === null ? [] : [$licence];

        $licenceRepo->expects('fetchForLastTmAutoLetter')->with(2)->andReturn($eligibleLicences);

        if (!empty($eligibleLicences) && empty($dataProvider['activeVariationHasUpdatedTm'])) {
            $this->mockCorrespondenceCd($licence, $dataProvider);
            $this->caseLicenceWithRemovedTmTest($dataProvider, $eligibleLicences);
        }

        $response = $this->sut->handleCommand(\Dvsa\Olcs\Cli\Domain\Command\LastTmLetter::create([]));

        $this->assertEquals($expectedResult, $response->toArray());
    }

    public function mockCorrespondenceCd(m\MockInterface $licence, mixed $dataProvider): void
    {
        $correspondenceCdWithNullEmail = m::mock(ContactDetails::class);
        $correspondenceCdWithEmail = m::mock(ContactDetails::class);

        $correspondenceCd = $dataProvider['licence']['correspondenceCd'];

        $mockCorrespondenceCd = $correspondenceCd;
        if ($correspondenceCd !== null && $correspondenceCd['emailAddress'] === null) {
            $mockCorrespondenceCd = m::mock(ContactDetails::class);
            $mockCorrespondenceCd->expects('getEmailAddress')->withNoArgs()->andReturn(null);
        } elseif ($correspondenceCd !== null && $correspondenceCd['emailAddress'] !== null) {
            $mockCorrespondenceCd = m::mock(ContactDetails::class);
            $mockCorrespondenceCd->expects('getEmailAddress')
                ->withNoArgs()->andReturn($correspondenceCd['emailAddress']);
            $licence->expects('getTranslateToWelsh')->withNoArgs()->andReturn('N');
        }

        $licence->expects('getCorrespondenceCd')->withNoArgs()->andReturn($mockCorrespondenceCd);
    }

    private function getGenerateAndStoreResult(mixed $documents): mixed
    {
        $result = new Result();

        foreach ($documents as $id => $data) {
            $result->addId($data['address'] ?? '', $id);
            $result->addId('document', $id);
        }

        return $result;
    }

    private function getCreateTaskResult(mixed $dataProvider): mixed
    {
        $result = new Result();

        return $result;
    }

    private function getPrintLetterResult(mixed $documentId): mixed
    {
        $result = new Result();
        $result->addMessage("Document id '$documentId', queued for print");
        return $result;
    }

    private function getPrintLetterEmailResult(): mixed
    {
        $result = new Result();
        $result->addMessage('Correspondence record created');
        $result->addMessage('Email sent');

        return $result;
    }

    private function mockUser(): mixed
    {
        $caseworkerDetailsBundle = [
            'contactDetails' => [
                'address',
                'phoneContacts' => [
                    'phoneContactType'
                ],
                'person'
            ],
            'team' => [
                'trafficArea' => [
                    'contactDetails' => [
                        'address'
                    ]
                ]
            ]
        ];

        $caseworkerNameBundle = [
            'contactDetails' => [
                'person'
            ]
        ];

        $user = m::mock(UserEntity::class);
        $user->shouldReceive('serialize')
            ->with($caseworkerDetailsBundle)
            ->once()
            ->andReturn([]);
        $user->shouldReceive('serialize')
            ->with($caseworkerNameBundle)
            ->once()
            ->andReturn([]);

        return $user;
    }

    private function mockLicence(m\MockInterface $licence, mixed $dataProvider): mixed
    {

        $licenceBundle = [
            'trafficArea',
        ];

        $licence->shouldReceive('getId')->withNoArgs()->andReturn($dataProvider['licence']['id']);
        $licence->shouldReceive('getLicNo')->withNoArgs()->andReturn($dataProvider['licence']['licNo']);
        $licence->shouldReceive('isNi')->withNoArgs()->andReturn($dataProvider['licence']['isNi']);
        $licence->shouldReceive('isPsv')->withNoArgs()->andReturn($dataProvider['licence']['isPsv']);
        $organisation = m::mock(Organisation::class);
        $licence->shouldReceive('getOrganisation')->withNoArgs()->zeroOrMoreTimes()->andReturn($organisation);
        $organisation->shouldReceive('getAllowEmail')->withNoArgs()
            ->andReturn($dataProvider['licence']['organisation']['allowEmail']);

        return $licence;
    }

    /**
     * @param $dataProvider
     * @param $eligibleLicences
     */
    private function caseLicenceWithRemovedTmTest(mixed $dataProvider, mixed $eligibleLicences): void
    {
        $tmlRepo = $this->repoMap['TransportManagerLicence'];
        foreach ($eligibleLicences as $eligibleLicence) {
            if (!empty($dataProvider['multipleRemovedTms'])) {
                $tmlEntity1 = m::mock(TransportManagerLicence::class);
                $tmlEntity1->expects('getId')->withNoArgs()->andReturn(5);
                $tmlEntity1->shouldReceive('setLastTmLetterDate')->once()->andReturnNull();

                $tm1 = m::mock(\Dvsa\Olcs\Api\Entity\Tm\TransportManager::class);
                $tm1->expects('getId')->withNoArgs()->andReturn(1);
                $tmlEntity1->expects('getTransportManager')->withNoArgs()->andReturn($tm1);

                $tmlEntity2 = m::mock(TransportManagerLicence::class);
                $tmlEntity2->shouldReceive('setLastTmLetterDate')->once()->andReturnNull();

                $tm2 = m::mock(\Dvsa\Olcs\Api\Entity\Tm\TransportManager::class);

                $tmlRepo
                    ->shouldReceive('fetchRemovedTmForLicence')
                    ->with($eligibleLicence->getId(), true)
                    ->once()
                    ->andReturn([$tmlEntity1, $tmlEntity2]);

                $tmlRepo->shouldReceive('save')->with($tmlEntity1)->once()->andReturnNull();
                $tmlRepo->shouldReceive('save')->with($tmlEntity2)->once()->andReturnNull();
            } else {
                $tmlEntity = m::mock(TransportManagerLicence::class);
                $tmlEntity->expects('getId')->withNoArgs()->andReturn(5);
                $tmlEntity->expects('setLastTmLetterDate')->andReturnNull();
                $tm = m::mock(\Dvsa\Olcs\Api\Entity\Tm\TransportManager::class);
                $tm->expects('getId')->withNoArgs()->andReturn(1);

                $tmlEntity->expects('getTransportManager')->withNoArgs()->andReturn($tm);
                $tmlRepo
                    ->expects('fetchRemovedTmForLicence')
                    ->with($eligibleLicence->getId(), true)
                    ->andReturn([$tmlEntity]);
                $tmlRepo->expects('save')->andReturnNull();
            }
        }

        $documentsData = $dataProvider['sideEffectResults']['GenerateAndStore']['ids']['documents'];

        $generateAndStoreResult = $this->getGenerateAndStoreResult($documentsData);

        $this->expectedSideEffect(
            GenerateAndStore::class,
            [],
            $generateAndStoreResult
        );

        $createTaskResult = $this->getCreateTaskResult($dataProvider);
        $this->expectedSideEffect(CreateTask::class, [], $createTaskResult);

        $documents = [];
        $documentRepo = $this->repoMap['Document'];
        foreach ($documentsData as $id => $data) {
            $printLetterResult = $this->getPrintLetterResult($id);
            $this->expectedSideEffect(PrintLetter::class, [], $printLetterResult);

            $metadata = json_decode((string) $data['metadata'], true);
            if (
                $metadata['details']['sendToAddress'] === 'correspondenceAddress' &&
                $metadata['details']['allowEmail'] === 'Y'
            ) {
                $printLetterEmailResult = $this->getPrintLetterEmailResult();
                $this->expectedSideEffect(PrintLetter::class, [], $printLetterEmailResult);
            }

            $documents[$id] = m::mock(DocumentEntity::class);
            $documents[$id]->expects('getMetadata')->withNoArgs()->andReturn($data['metadata']);

            $documentRepo->shouldReceive('fetchById')->with($id)->once()->andReturn($documents[$id]);
        }
    }

    /**
     * @param $dataProvider
     */
    private function mockUserRepo(mixed $dataProvider): void
    {
        $userRepo = $this->repoMap['User'];
        $user = $this->mockUser();
        $userRepo->shouldReceive('fetchById')
            ->with($dataProvider['sideEffectResults']['CreateTask']['ids']['assignedToUser'])
            ->andReturn($user);

        if (array_key_exists('fetchFirstByEmailOrFalse', $dataProvider['user'])) {
            $fetchedUser = $dataProvider['user']['fetchFirstByEmailOrFalse'];
            if ($fetchedUser) {
                $fetchedUser->shouldReceive('getTranslateToWelsh')->andReturn('N');
            }
            $userRepo->shouldReceive('fetchFirstByEmailOrFalse')->andReturn($fetchedUser);
            $this->expectedSideEffect(SendEmail::class, [], new Result());
        }
    }

    public function testHandleCommandCreatesTaskWhenOperatorNotificationEmailFails(): void
    {
        $licenceRepo = $this->repoMap['Licence'];
        $tmlRepo = $this->repoMap['TransportManagerLicence'];

        $licence = m::mock(LicenceEntity::class);

        $dataProvider = [
            'licence' => [
                'id' => 1,
                'licNo' => 'AB123',
                'isNi' => false,
                'isPsv' => false,
                'organisation' => [
                    'allowEmail' => 'Y',
                    'name' => 'Test Operator Ltd',
                ],
                'correspondenceCd' => [
                    'emailAddress' => 'abc',
                ],
            ],
            'user' => [
                'fetchFirstByEmailOrFalse' => false,
            ],
            'sideEffectResults' => [
                'GenerateAndStore' => [
                    'ids' => [
                        'documents' => [
                            '123' => [
                                'metadata' => json_encode([
                                    'details' => [
                                        'category' => Category::CATEGORY_TRANSPORT_MANAGER,
                                        'documentSubCategory' => Category::DOC_SUB_CATEGORY_TRANSPORT_MANAGER_CORRESPONDENCE,
                                        'documentTemplate' => 919,
                                        'allowEmail' => 'N',
                                        'sendToAddress' => 'correspondenceAddress',
                                    ],
                                ]),
                                'address' => 'correspondenceAddress',
                            ],
                        ],
                    ],
                ],
                'CreateTask' => [
                    'ids' => [],
                ],
            ],
        ];

        $this->mockLicence($licence, $dataProvider);

        $licence->shouldReceive('getActiveVariations')->withNoArgs()
            ->once()
            ->andReturn([]);

        $this->mockCorrespondenceCd($licence, $dataProvider);

        $licenceRepo->shouldReceive('fetchForLastTmAutoLetter')->with(2)
            ->once()
            ->andReturn([$licence]);

        $tmlEntity = m::mock(TransportManagerLicence::class);
        $tmlEntity->expects('getId')->withNoArgs()->andReturn(5);
        $tmlEntity->shouldReceive('setLastTmLetterDate')->once()->andReturnNull();

        $tm = m::mock(\Dvsa\Olcs\Api\Entity\Tm\TransportManager::class);
        $tm->expects('getId')->withNoArgs()->andReturn(1);
        $tmlEntity->expects('getTransportManager')->withNoArgs()->andReturn($tm);

        $tmlRepo->shouldReceive('fetchRemovedTmForLicence')
            ->with(1, true)
            ->once()
            ->andReturn([$tmlEntity]);

        $tmlRepo->shouldReceive('save')
            ->with($tmlEntity)
            ->once()
            ->andReturnNull();

        $generateResult = $this->getGenerateAndStoreResult(
            $dataProvider['sideEffectResults']['GenerateAndStore']['ids']['documents']
        );

        $this->expectedSideEffect(GenerateAndStore::class, [], $generateResult);

        // Existing Last TM task
        $this->expectedSideEffect(CreateTask::class, [], new Result());

        // Print document
        $this->expectedSideEffect(
            PrintLetter::class,
            [],
            $this->getPrintLetterResult(123)
        );

        $document = m::mock(DocumentEntity::class);
        $document->shouldReceive('getMetadata')->withNoArgs()
            ->once()
            ->andReturn($dataProvider['sideEffectResults']['GenerateAndStore']['ids']['documents']['123']['metadata']);

        $this->repoMap['Document']
            ->shouldReceive('fetchById')
            ->with(123)
            ->once()
            ->andReturn($document);

        $this->repoMap['User']
            ->shouldReceive('fetchFirstByEmailOrFalse')
            ->once()
            ->with('abc')
            ->andReturn(false);

        $this->commandHandler
            ->shouldReceive('handleCommand')
            ->with(m::type(SendEmail::class), false)
            ->once()
            ->andThrow(new EmailNotSentException('Email is missing a valid to address'));

        // New missing/invalid email follow-up task
        $this->expectedSideEffect(CreateTask::class, [], new Result());

        $response = $this->sut->handleCommand(
            \Dvsa\Olcs\Cli\Domain\Command\LastTmLetter::create([])
        );

        $this->assertEquals(
            [
                'id' => [
                    'correspondenceAddress' => '123',
                    'document' => 123,
                ],
                'messages' => [
                    "Document id '123', queued for print",
                ],
            ],
            $response->toArray()
        );
    }
}
