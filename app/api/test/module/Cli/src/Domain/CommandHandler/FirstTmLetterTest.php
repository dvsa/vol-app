<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Cli\Domain\CommandHandler;

use Dvsa\Olcs\Api\Domain\Command\Document\GenerateAndStore;
use Dvsa\Olcs\Api\Domain\Command\Result;
use Dvsa\Olcs\Api\Domain\Repository;
use Dvsa\Olcs\Api\Entity\ContactDetails\ContactDetails;
use Dvsa\Olcs\Api\Entity\Licence\Licence as LicenceEntity;
use Dvsa\Olcs\Api\Entity\System\Category;
use Dvsa\Olcs\Api\Entity\Tm\TransportManager;
use Dvsa\Olcs\Api\Entity\Tm\TransportManagerLicence;
use Dvsa\Olcs\Api\Entity\User\User as UserEntity;
use Dvsa\Olcs\Cli\Domain\CommandHandler\FirstTmLetter;
use Dvsa\Olcs\Email\Domain\Command\SendEmail;
use Dvsa\Olcs\Email\Service\TemplateRenderer;
use Dvsa\Olcs\Transfer\Command\Task\CreateTask;
use Dvsa\OlcsTest\Api\Domain\CommandHandler\AbstractCommandHandlerTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use Mockery as m;
use Dvsa\Olcs\Email\Exception\EmailNotSentException;
use Dvsa\Olcs\Api\Entity\Organisation\Organisation;

final class FirstTmLetterTest extends AbstractCommandHandlerTestCase
{
    public function setUp(): void
    {
        $this->sut = new FirstTmLetter();

        $this->mockRepo('Licence', Repository\Licence::class);
        $this->mockRepo('User', Repository\User::class);
        $this->mockRepo('Document', Repository\Document::class);
        $this->mockRepo('DocTemplate', Repository\DocTemplate::class);
        $this->mockRepo('TransportManagerLicence', Repository\TransportManagerLicence::class);

        $this->mockedSmServices = [
            TemplateRenderer::class => m::mock(TemplateRenderer::class),
        ];
        $this->mockedSmServices[TemplateRenderer::class]->shouldReceive('renderBody')->andReturnNull();

        parent::setUp();
    }

    public static function dpHandleCommand(): \Iterator
    {
        $sideEffectResults = [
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
                                ],
                            ]),
                        ],
                    ],
                ],
            ],
            'CreateTask' => [
                'ids' => [
                ],
            ],
        ];
        yield 'no_licences' => [
            'dataProvider' => [
                'licence' => [],
                'sideEffectResults' => $sideEffectResults,
            ],
            'expectedResult' => [
                'id' => [],
                'messages' => [],
            ],
        ];
        yield 'licence_with_removed_tm_no_correspondence_cd' => [
            'dataProvider' => [
                'licence' => [
                    'id' => 1,
                    'licNo' => 'AB123',
                    'isNi' => false,
                    'isPsv' => false,
                    'translateToWelsh' => 'N',
                    'organisation' => [
                        'allowEmail' => 'Y',
                        'name' => 'Test Operator Ltd',
                    ],
                    'correspondenceCd' => null,
                ],
                'user' => [],
                'sideEffectResults' => $sideEffectResults,
            ],
            'expectedResult' => [
                'id' => [
                    'document' => 123,
                ],
                'messages' => [],
            ],
        ];
        yield 'licence_with_removed_tm_correspondence_cd_email_null' => [
            'dataProvider' => [
                'licence' => [
                    'id' => 1,
                    'licNo' => 'AB123',
                    'isNi' => false,
                    'isPsv' => false,
                    'translateToWelsh' => 'N',
                    'organisation' => [
                        'allowEmail' => 'Y',
                        'name' => 'Test Operator Ltd',
                    ],
                    'correspondenceCd' => [
                        'emailAddress' => null,
                    ],
                ],
                'user' => [],
                'sideEffectResults' => $sideEffectResults,
            ],
            'expectedResult' => [
                'id' => [
                    'document' => 123,
                ],
                'messages' => [],
            ],
        ];
        yield 'licence_with_removed_tm_email_not_registered_user' => [
            'dataProvider' => [
                'licence' => [
                    'id' => 1,
                    'licNo' => 'AB123',
                    'isNi' => false,
                    'isPsv' => false,
                    'translateToWelsh' => 'N',
                    'organisation' => [
                        'allowEmail' => 'Y',
                        'name' => 'Test Operator Ltd',
                    ],
                    'correspondenceCd' => [
                        'emailAddress' => 'test@email.com',
                    ],
                ],
                'user' => [
                    'fetchFirstByEmailOrFalse' => false,
                ],
                'sideEffectResults' => $sideEffectResults,
            ],
            'expectedResult' => [
                'id' => [
                    'document' => 123,
                ],
                'messages' => [],
            ],
        ];
        yield 'licence_with_removed_tm_email_registered_user' => [
            'dataProvider' => [
                'licence' => [
                    'id' => 1,
                    'licNo' => 'AB123',
                    'isNi' => false,
                    'isPsv' => false,
                    'translateToWelsh' => 'N',
                    'organisation' => [
                        'allowEmail' => 'Y',
                        'name' => 'Test Operator Ltd',
                    ],
                    'correspondenceCd' => [
                        'emailAddress' => 'test@email.com',
                    ],
                ],
                'user' => [
                    'fetchFirstByEmailOrFalse' => static fn () => m::mock(UserEntity::class),
                ],
                'sideEffectResults' => $sideEffectResults,
            ],
            'expectedResult' => [
                'id' => [
                    'document' => 123,
                ],
                'messages' => [],
            ],
        ];
        yield 'licence_ni_template_path' => [
            'dataProvider' => [
                'licence' => [
                    'id' => 1,
                    'licNo' => 'AB123',
                    'isNi' => true,
                    'isPsv' => false,
                    'translateToWelsh' => 'N',
                    'organisation' => [
                        'allowEmail' => 'Y',
                        'name' => 'Test Operator Ltd',
                    ],
                    'correspondenceCd' => null,
                ],
                'user' => [],
                'sideEffectResults' => $sideEffectResults,
            ],
            'expectedResult' => [
                'id' => [
                    'document' => 123,
                ],
                'messages' => [],
            ],
        ];
        yield 'licence_psv_template_path' => [
            'dataProvider' => [
                'licence' => [
                    'id' => 1,
                    'licNo' => 'AB123',
                    'isNi' => false,
                    'isPsv' => true,
                    'translateToWelsh' => 'N',
                    'organisation' => [
                        'allowEmail' => 'Y',
                        'name' => 'Test Operator Ltd',
                    ],
                    'correspondenceCd' => null,
                ],
                'user' => [],
                'sideEffectResults' => $sideEffectResults,
            ],
            'expectedResult' => [
                'id' => [
                    'document' => 123,
                ],
                'messages' => [],
            ],
        ];
    }

    #[DataProvider('dpHandleCommand')]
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
            $this->mockCorrespondenceCd($licence, $dataProvider);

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

        // NOTE: FirstTmLetter uses LETTER_FIRST
        $licenceRepo->shouldReceive('fetchForLastTmAutoLetter')->with(1)->once()->andReturn($eligibleLicences);

        if (!empty($eligibleLicences)) {
            $this->caseLicenceWithRemovedTmTest($dataProvider, $eligibleLicences);
        }

        $response = $this->sut->handleCommand(\Dvsa\Olcs\Cli\Domain\Command\FirstTmLetter::create([]));

        $this->assertSame($expectedResult, $response->toArray());
    }

    public function testHandleCommandGeneratesOneDocumentAndUpdatesAllRemovedTms(): void
    {
        $licenceRepo = $this->repoMap['Licence'];
        $tmlRepo = $this->repoMap['TransportManagerLicence'];

        $licence = m::mock(LicenceEntity::class);

        $this->mockLicence($licence, [
            'licence' => [
                'id' => 1,
                'licNo' => 'AB123',
                'isNi' => false,
                'isPsv' => false,
                'translateToWelsh' => 'N',
                'organisation' => [
                    'allowEmail' => 'Y',
                    'name' => 'Test Operator Ltd',
                ],
                'correspondenceCd' => null,
            ],
        ]);

        $this->mockCorrespondenceCd($licence, [
            'licence' => [
                'correspondenceCd' => null,
            ],
        ]);

        $licenceRepo->shouldReceive('fetchForLastTmAutoLetter')->with(1)
            ->once()
            ->andReturn([$licence]);

        $tm = m::mock(TransportManager::class);
        $tm->expects('getId')->withNoArgs()->andReturn(1);

        $removedTm1 = m::mock(TransportManagerLicence::class);
        $removedTm1->expects('getId')->withNoArgs()->andReturn(10);
        $removedTm1->expects('getTransportManager')->withNoArgs()->andReturn($tm);
        $removedTm1->shouldReceive('setLastTmFirstEmailDate')->once()->andReturnNull();

        $removedTm2 = m::mock(TransportManagerLicence::class);
        $removedTm2->shouldReceive('setLastTmFirstEmailDate')->once()->andReturnNull();

        $tmlRepo->shouldReceive('fetchRemovedTmForLicence')
            ->with(1)
            ->once()
            ->andReturn([$removedTm1, $removedTm2]);

        $tmlRepo->shouldReceive('save')->with($removedTm1)->once()->andReturnNull();
        $tmlRepo->shouldReceive('save')->with($removedTm2)->once()->andReturnNull();

        $generateResult = new Result();
        $generateResult->addId('document', 123);
        $this->expectedSideEffect(GenerateAndStore::class, [], $generateResult);

        $this->expectedSideEffect(CreateTask::class, [], new Result());

        $response = $this->sut->handleCommand(\Dvsa\Olcs\Cli\Domain\Command\FirstTmLetter::create([]));

        $this->assertSame(
            [
                'id' => [
                    'document' => 123,
                ],
                'messages' => [],
            ],
            $response->toArray()
        );
    }

    private function mockLicence(m\MockInterface $licence, array $dataProvider): void
    {
        $licenceBundle = ['trafficArea'];

        $licence->shouldReceive('getId')->withNoArgs()->andReturn($dataProvider['licence']['id']);
        $licence->shouldReceive('getLicNo')->withNoArgs()->andReturn($dataProvider['licence']['licNo']);
        $licence->expects('isNi')->withNoArgs()->andReturn($dataProvider['licence']['isNi']);
        $licence->shouldReceive('isPsv')->withNoArgs()->andReturn($dataProvider['licence']['isPsv']);
        $licence->shouldReceive('getTranslateToWelsh')
            ->withNoArgs()->andReturn($dataProvider['licence']['translateToWelsh']);

        // organisation chain used in both generateDocuments + email
        $organisation = m::mock(Organisation::class);
        $licence->shouldReceive('getOrganisation')->withNoArgs()->atLeast()->once()->andReturn($organisation);
        $organisation->expects('getAllowEmail')->withNoArgs()
            ->andReturn($dataProvider['licence']['organisation']['allowEmail']);
        $organisation->shouldReceive('getName')->withNoArgs()
            ->andReturn($dataProvider['licence']['organisation']['name']);
    }

    private function mockCorrespondenceCd(m\MockInterface $licence, array $dataProvider): void
    {
        $correspondenceCd = $dataProvider['licence']['correspondenceCd'] ?? null;

        if ($correspondenceCd === null) {
            $licence->expects('getCorrespondenceCd')->withNoArgs()->andReturn(null);
            return;
        }

        $mockCd = m::mock(ContactDetails::class);
        $mockCd->expects('getEmailAddress')->withNoArgs()->andReturn($correspondenceCd['emailAddress']);
        $licence->expects('getCorrespondenceCd')->withNoArgs()->andReturn($mockCd);
    }

    private function mockUserForDocGeneration(): UserEntity
    {
        $caseworkerDetailsBundle = [
            'contactDetails' => [
                'address',
                'phoneContacts' => [
                    'phoneContactType',
                ],
                'person',
            ],
            'team' => [
                'trafficArea' => [
                    'contactDetails' => [
                        'address',
                    ],
                ],
            ],
        ];

        $caseworkerNameBundle = [
            'contactDetails' => [
                'person',
            ],
        ];

        $user = m::mock(UserEntity::class);
        $user->shouldReceive('serialize')->with($caseworkerDetailsBundle)->once()->andReturn([]);
        $user->shouldReceive('serialize')->with($caseworkerNameBundle)->once()->andReturn([]);

        return $user;
    }

    /**
     * Sets up removed TM mocks + expected side effects:
     * - CreateTask
     * - GenerateAndStore
     * - optional SendEmail side effect when correspondence email present (tests where user array includes fetchFirstByEmailOrFalse)
     */
    private function caseLicenceWithRemovedTmTest(array $dataProvider, array $eligibleLicences): void
    {

        $tmlRepo = $this->repoMap['TransportManagerLicence'];

        foreach ($eligibleLicences as $eligibleLicence) {
            $tmlEntity = m::mock(TransportManagerLicence::class);
            $tmlEntity->expects('getId')->withNoArgs()->andReturn(5);

            $tm = m::mock(TransportManager::class);
            $tm->expects('getId')->withNoArgs()->andReturn(1);
            $tmlEntity->expects('getTransportManager')->withNoArgs()->andReturn($tm);

            $tmlEntity->shouldReceive('setLastTmFirstEmailDate')->once()->andReturnNull();
            $tmlRepo->shouldReceive('save')->with($tmlEntity)->once()->andReturnNull();

            $tmlRepo->shouldReceive('fetchRemovedTmForLicence')
                ->with($eligibleLicence->getId())
                ->once()
                ->andReturn([$tmlEntity]);
        }

        $documentsData = $dataProvider['sideEffectResults']['GenerateAndStore']['ids']['documents'];
        $generateAndStoreResult = $this->getGenerateAndStoreResult($documentsData);

        $this->expectedSideEffect(GenerateAndStore::class, [], $generateAndStoreResult);

        $createTaskResult = $this->getCreateTaskResult($dataProvider);
        $this->expectedSideEffect(CreateTask::class, [], $createTaskResult);
    }

    private function mockUserRepo(array $dataProvider): void
    {
        $userRepo = $this->repoMap['User'];

        $userRepo->shouldReceive('fetchById')
            ->with($dataProvider['sideEffectResults']['CreateTask']['ids']['assignedToUser'])
            ->andReturn($this->mockUserForDocGeneration());

        if (array_key_exists('fetchFirstByEmailOrFalse', $dataProvider['user'])) {
            $fetchedUser = $dataProvider['user']['fetchFirstByEmailOrFalse'];

            if ($fetchedUser instanceof m\MockInterface) {
                $fetchedUser->shouldReceive('getTranslateToWelsh')->andReturn('N');
            }

            $userRepo->shouldReceive('fetchFirstByEmailOrFalse')->andReturn($fetchedUser);

            $this->expectedSideEffect(SendEmail::class, [], new Result());
        }
    }

    private function getGenerateAndStoreResult(array $documents): Result
    {
        $result = new Result();
        foreach ($documents as $id => $data) {
            $result->addId('document', $id);
        }
        return $result;
    }

    private function getCreateTaskResult(array $dataProvider): Result
    {
        $result = new Result();

        return $result;
    }

    public function testHandleCommandCreatesTaskWhenOperatorNotificationEmailFails(): void
    {
        $licenceRepo = $this->repoMap['Licence'];
        $tmlRepo = $this->repoMap['TransportManagerLicence'];

        $licence = m::mock(LicenceEntity::class);

        $this->mockLicence($licence, [
            'licence' => [
                'id' => 1,
                'licNo' => 'AB123',
                'isNi' => false,
                'isPsv' => false,
                'translateToWelsh' => 'N',
                'organisation' => [
                    'allowEmail' => 'Y',
                    'name' => 'Test Operator Ltd',
                ],
                'correspondenceCd' => [
                    'emailAddress' => 'abc',
                ],
            ],
        ]);

        $this->mockCorrespondenceCd($licence, [
            'licence' => [
                'correspondenceCd' => [
                    'emailAddress' => 'abc',
                ],
            ],
        ]);

        $licenceRepo->shouldReceive('fetchForLastTmAutoLetter')->with(1)
            ->once()
            ->andReturn([$licence]);

        $tm = m::mock(TransportManager::class);
        $tm->expects('getId')->withNoArgs()->andReturn(1);

        $removedTm = m::mock(TransportManagerLicence::class);
        $removedTm->expects('getId')->withNoArgs()->andReturn(10);
        $removedTm->expects('getTransportManager')->withNoArgs()->andReturn($tm);
        $removedTm->shouldReceive('setLastTmFirstEmailDate')->once()->andReturnNull();

        $tmlRepo->shouldReceive('fetchRemovedTmForLicence')
            ->with(1)
            ->once()
            ->andReturn([$removedTm]);

        $tmlRepo->shouldReceive('save')
            ->with($removedTm)
            ->once()
            ->andReturnNull();

        $generateResult = new Result();
        $generateResult->addId('document', 123);

        $this->expectedSideEffect(GenerateAndStore::class, [], $generateResult);

        $this->expectedSideEffect(CreateTask::class, [], new Result());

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

        $this->expectedSideEffect(CreateTask::class, [], new Result());

        $response = $this->sut->handleCommand(
            \Dvsa\Olcs\Cli\Domain\Command\FirstTmLetter::create([])
        );

        $this->assertSame(
            [
                'id' => [
                    'document' => 123,
                ],
                'messages' => [],
            ],
            $response->toArray()
        );
    }
}
