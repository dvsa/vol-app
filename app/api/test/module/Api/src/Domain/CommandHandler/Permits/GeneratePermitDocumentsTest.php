<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Domain\CommandHandler\Permits;

use Doctrine\ORM\Query;
use Dvsa\Olcs\Api\Domain\Command\IrhpPermit\GenerateCoverLetterDocument;
use Dvsa\Olcs\Api\Domain\Command\IrhpPermit\GeneratePermitDocument;
use Dvsa\Olcs\Api\Domain\Command\Permits\GeneratePermitDocuments as Cmd;
use Dvsa\Olcs\Api\Domain\Command\Result;
use Dvsa\Olcs\Api\Domain\CommandHandler\Permits\GeneratePermitDocuments as Sut;
use Dvsa\Olcs\Api\Domain\Repository\IrhpPermit as IrhpPermitRepo;
use Dvsa\Olcs\Api\Entity\ContactDetails\Country as CountryEntity;
use Dvsa\Olcs\Api\Entity\Licence\Licence;
use Dvsa\Olcs\Api\Entity\Permits\IrhpPermit as IrhpPermitEntity;
use Dvsa\Olcs\Api\Entity\Permits\IrhpPermitApplication as IrhpPermitApplicationEntity;
use Dvsa\Olcs\Api\Entity\Permits\IrhpPermitStock as IrhpPermitStockEntity;
use Dvsa\Olcs\Api\Entity\Permits\IrhpPermitType as IrhpPermitTypeEntity;
use Dvsa\OlcsTest\Api\Domain\CommandHandler\AbstractCommandHandlerTestCase;
use Mockery as m;
use Dvsa\Olcs\Api\Entity\Permits\IrhpPermitWindow;
use Dvsa\Olcs\Api\Entity\Permits\IrhpApplication;

/**
 * GeneratePermitDocumentsTest
 */
final class GeneratePermitDocumentsTest extends AbstractCommandHandlerTestCase
{
    public function setUp(): void
    {
        $this->sut = new Sut();
        $this->mockRepo('IrhpPermit', IrhpPermitRepo::class);

        parent::setUp();
    }

    public function testHandleCommand(): void
    {
        $irhpPermitId1 = 1;
        $irhpPermitId2 = 2;
        $irhpPermitId3 = 3;

        $command = Cmd::Create(
            [
                'ids' => [
                    $irhpPermitId1, $irhpPermitId2, $irhpPermitId3
                ]
            ]
        );

        $irhpPermitType = m::mock(IrhpPermitTypeEntity::class);
        $irhpPermitType->shouldReceive('isBilateral')
            ->withNoArgs()->times(6)
            ->andReturn(false)
            ->shouldReceive('isMultilateral')
            ->withNoArgs()->times(3)
            ->andReturn(false)
            ->shouldReceive('isEcmtShortTerm')
            ->withNoArgs()->times(3)
            ->andReturn(false)
            ->shouldReceive('isEcmtRemoval')
            ->withNoArgs()->times(3)
            ->andReturn(false);

        $irhpPermitApplication1 = m::mock(IrhpPermitApplicationEntity::class);
        $irhpPermitWindow = m::mock(IrhpPermitWindow::class);
        $irhpPermitApplication1->expects('getIrhpPermitWindow')->withNoArgs()->andReturn($irhpPermitWindow);
        $irhpPermitStock = m::mock();
        $irhpPermitWindow->expects('getIrhpPermitStock')->withNoArgs()->andReturn($irhpPermitStock);
        $irhpPermitStock->expects('getIrhpPermitType')
            ->withNoArgs()
            ->andReturn($irhpPermitType);

        $irhpPermitApplication2 = m::mock(IrhpPermitApplicationEntity::class);
        $irhpPermitWindowMock = m::mock(IrhpPermitWindow::class);
        $irhpPermitApplication2->expects('getIrhpPermitWindow')->withNoArgs()->andReturn($irhpPermitWindowMock);
        $irhpPermitStockMock = m::mock();
        $irhpPermitWindowMock->expects('getIrhpPermitStock')->withNoArgs()->andReturn($irhpPermitStockMock);
        $irhpPermitStockMock->expects('getIrhpPermitType')
            ->withNoArgs()
            ->andReturn($irhpPermitType);

        $irhpPermitApplication3 = m::mock(IrhpPermitApplicationEntity::class);
        $irhpPermitWindowMock2 = m::mock(IrhpPermitWindow::class);
        $irhpPermitApplication3->expects('getIrhpPermitWindow')->withNoArgs()->andReturn($irhpPermitWindowMock2);
        $irhpPermitStockMock2 = m::mock();
        $irhpPermitWindowMock2->expects('getIrhpPermitStock')->withNoArgs()->andReturn($irhpPermitStockMock2);
        $irhpPermitStockMock2->expects('getIrhpPermitType')
            ->withNoArgs()
            ->andReturn($irhpPermitType);

        $irhpPermit1 = m::mock(IrhpPermitEntity::class);
        $irhpPermit1->expects('getIrhpPermitApplication')->withNoArgs()->andReturn($irhpPermitApplication1);
        $irhpPermit1->shouldReceive('getId')->withNoArgs()->twice()->andReturn($irhpPermitId1);

        $irhpPermit2 = m::mock(IrhpPermitEntity::class);
        $irhpPermit2->expects('getIrhpPermitApplication')->withNoArgs()->andReturn($irhpPermitApplication2);
        $irhpPermit2->shouldReceive('getId')->withNoArgs()->twice()->andReturn($irhpPermitId2);

        $irhpPermit3 = m::mock(IrhpPermitEntity::class);
        $irhpPermit3->expects('getIrhpPermitApplication')->withNoArgs()->andReturn($irhpPermitApplication3);
        $irhpPermit3->shouldReceive('getId')->withNoArgs()->twice()->andReturn($irhpPermitId3);

        $this->repoMap['IrhpPermit']->expects('fetchById')
            ->with($irhpPermitId1, Query::HYDRATE_OBJECT)
            ->andReturn($irhpPermit1)
            ->shouldReceive('fetchById')
            ->with($irhpPermitId2, Query::HYDRATE_OBJECT)->once()
            ->andReturn($irhpPermit2)
            ->shouldReceive('fetchById')
            ->with($irhpPermitId3, Query::HYDRATE_OBJECT)->once()
            ->andReturn($irhpPermit3);

        $this->expectedSideEffect(
            GenerateCoverLetterDocument::class,
            [
                'irhpPermit' => $irhpPermitId1,
            ],
            new Result()->addId('letters', 101)->addMessage('Cover letter #1 generated')
        );

        $this->expectedSideEffect(
            GenerateCoverLetterDocument::class,
            [
                'irhpPermit' => $irhpPermitId2,
            ],
            new Result()->addId('letters', 102)->addMessage('Cover letter #2 generated')
        );

        $this->expectedSideEffect(
            GenerateCoverLetterDocument::class,
            [
                'irhpPermit' => $irhpPermitId3,
            ],
            new Result()->addId('letters', 103)->addMessage('Cover letter #3 generated')
        );

        $this->expectedSideEffect(
            GeneratePermitDocument::class,
            [
                'irhpPermit' => $irhpPermitId1,
            ],
            new Result()->addId('permits', 201)->addMessage('Permit #1 generated')
        );

        $this->expectedSideEffect(
            GeneratePermitDocument::class,
            [
                'irhpPermit' => $irhpPermitId2,
            ],
            new Result()->addId('permits', 202)->addMessage('Permit #2 generated')
        );

        $this->expectedSideEffect(
            GeneratePermitDocument::class,
            [
                'irhpPermit' => $irhpPermitId3,
            ],
            new Result()->addId('permits', 203)->addMessage('Permit #3 generated')
        );

        $result = $this->sut->handleCommand($command);

        $this->assertInstanceOf(Result::class, $result);
        $expected = [
            'id' => [
                'permits' => [201, 202, 203],
                'letters' => [101, 102, 103],
            ],
            'messages' => [
                'Cover letter #1 generated',
                'Permit #1 generated',
                'Cover letter #2 generated',
                'Permit #2 generated',
                'Cover letter #3 generated',
                'Permit #3 generated'
            ]
        ];

        $this->assertEquals($expected, $result->toArray());
    }

    public function testHandleCommandForBilateral(): void
    {
        $countryId = CountryEntity::ID_NORWAY;

        $irhpPermitId1 = 1;
        $irhpPermitId2 = 2;
        $irhpPermitId3 = 3;

        $licenceId1 = 10;
        $licenceId2 = 11;

        $command = Cmd::Create(
            [
                'ids' => [
                    $irhpPermitId1, $irhpPermitId2, $irhpPermitId3
                ]
            ]
        );

        $irhpPermitType = m::mock(IrhpPermitTypeEntity::class);
        $irhpPermitType->shouldReceive('isBilateral')
            ->withNoArgs()->times(6)
            ->andReturn(true);

        $irhpPermitStock = m::mock(IrhpPermitStockEntity::class);
        $irhpPermitStock->shouldReceive('getIrhpPermitType')
            ->withNoArgs()->times(3)
            ->andReturn($irhpPermitType);
        $country = m::mock(CountryEntity::class);
        $irhpPermitStock->shouldReceive('getCountry')->withNoArgs()->times(3)->andReturn($country);
        $country->shouldReceive('getId')
            ->withNoArgs()->times(3)
            ->andReturn($countryId);

        $irhpPermitApplication1 = m::mock(IrhpPermitApplicationEntity::class);
        $irhpPermitWindow = m::mock(IrhpPermitWindow::class);
        $irhpPermitApplication1->expects('getIrhpPermitWindow')->withNoArgs()->andReturn($irhpPermitWindow);
        $irhpPermitWindow->expects('getIrhpPermitStock')
            ->withNoArgs()
            ->andReturn($irhpPermitStock);
        $irhpApplication = m::mock(IrhpApplication::class);
        $irhpPermitApplication1->expects('getIrhpApplication')->withNoArgs()->andReturn($irhpApplication);
        $licence = m::mock();
        $irhpApplication->expects('getLicence')->withNoArgs()->andReturn($licence);
        $licence->expects('getId')
            ->withNoArgs()
            ->andReturn($licenceId1);

        $irhpPermitApplication2 = m::mock(IrhpPermitApplicationEntity::class);
        $irhpPermitWindowMock = m::mock(IrhpPermitWindow::class);
        $irhpPermitApplication2->expects('getIrhpPermitWindow')->withNoArgs()->andReturn($irhpPermitWindowMock);
        $irhpPermitWindowMock->expects('getIrhpPermitStock')
            ->withNoArgs()
            ->andReturn($irhpPermitStock);
        $irhpApplicationMock = m::mock(IrhpApplication::class);
        $irhpPermitApplication2->expects('getIrhpApplication')->withNoArgs()->andReturn($irhpApplicationMock);
        $licenceMock = m::mock();
        $irhpApplicationMock->expects('getLicence')->withNoArgs()->andReturn($licenceMock);
        $licenceMock->expects('getId')
            ->withNoArgs()
            ->andReturn($licenceId1);

        $irhpPermitApplication3 = m::mock(IrhpPermitApplicationEntity::class);
        $irhpPermitWindowMock2 = m::mock(IrhpPermitWindow::class);
        $irhpPermitApplication3->expects('getIrhpPermitWindow')->withNoArgs()->andReturn($irhpPermitWindowMock2);
        $irhpPermitWindowMock2->expects('getIrhpPermitStock')
            ->withNoArgs()
            ->andReturn($irhpPermitStock);
        $irhpApplicationMock2 = m::mock(IrhpApplication::class);
        $irhpPermitApplication3->expects('getIrhpApplication')->withNoArgs()->andReturn($irhpApplicationMock2);
        $licenceMock2 = m::mock();
        $irhpApplicationMock2->expects('getLicence')->withNoArgs()->andReturn($licenceMock2);
        $licenceMock2->expects('getId')
            ->withNoArgs()
            ->andReturn($licenceId2);

        $irhpPermit1 = m::mock(IrhpPermitEntity::class);
        $irhpPermit1->expects('getIrhpPermitApplication')->withNoArgs()->andReturn($irhpPermitApplication1);
        $irhpPermit1->shouldReceive('getId')->withNoArgs()->twice()->andReturn($irhpPermitId1);

        $irhpPermit2 = m::mock(IrhpPermitEntity::class);
        $irhpPermit2->expects('getIrhpPermitApplication')->withNoArgs()->andReturn($irhpPermitApplication2);
        $irhpPermit2->expects('getId')->withNoArgs()->andReturn($irhpPermitId2);

        $irhpPermit3 = m::mock(IrhpPermitEntity::class);
        $irhpPermit3->expects('getIrhpPermitApplication')->withNoArgs()->andReturn($irhpPermitApplication3);
        $irhpPermit3->shouldReceive('getId')->withNoArgs()->twice()->andReturn($irhpPermitId3);

        $this->repoMap['IrhpPermit']->expects('fetchById')
            ->with($irhpPermitId1, Query::HYDRATE_OBJECT)
            ->andReturn($irhpPermit1)
            ->shouldReceive('fetchById')
            ->with($irhpPermitId2, Query::HYDRATE_OBJECT)->once()
            ->andReturn($irhpPermit2)
            ->shouldReceive('fetchById')
            ->with($irhpPermitId3, Query::HYDRATE_OBJECT)->once()
            ->andReturn($irhpPermit3);

        $this->expectedSideEffect(
            GenerateCoverLetterDocument::class,
            [
                'irhpPermit' => $irhpPermitId1,
            ],
            new Result()->addId('letters', 101)->addMessage('Cover letter #1 generated')
        );

        $this->expectedSideEffect(
            GenerateCoverLetterDocument::class,
            [
                'irhpPermit' => $irhpPermitId3,
            ],
            new Result()->addId('letters', 103)->addMessage('Cover letter #3 generated')
        );

        $this->expectedSideEffect(
            GeneratePermitDocument::class,
            [
                'irhpPermit' => $irhpPermitId1,
            ],
            new Result()->addId('permits', 201)->addMessage('Permit #1 generated')
        );

        $this->expectedSideEffect(
            GeneratePermitDocument::class,
            [
                'irhpPermit' => $irhpPermitId2,
            ],
            new Result()->addId('permits', 202)->addMessage('Permit #2 generated')
        );

        $this->expectedSideEffect(
            GeneratePermitDocument::class,
            [
                'irhpPermit' => $irhpPermitId3,
            ],
            new Result()->addId('permits', 203)->addMessage('Permit #3 generated')
        );

        $result = $this->sut->handleCommand($command);

        $this->assertInstanceOf(Result::class, $result);
        $expected = [
            'id' => [
                'permits' => [201, 202, 203],
                'letters' => [101, 103],
            ],
            'messages' => [
                'Cover letter #1 generated',
                'Permit #1 generated',
                'Permit #2 generated',
                'Cover letter #3 generated',
                'Permit #3 generated'
            ]
        ];

        $this->assertEquals($expected, $result->toArray());
    }

    public static function dpHandleCommandForBilateralWithSuppressedCoverLetter(): \Iterator
    {
        yield [CountryEntity::ID_BELARUS];
        yield [CountryEntity::ID_GEORGIA];
        yield [CountryEntity::ID_KAZAKHSTAN];
        yield [CountryEntity::ID_MOROCCO];
        yield [CountryEntity::ID_RUSSIA];
        yield [CountryEntity::ID_TUNISIA];
        yield [CountryEntity::ID_TURKEY];
        yield [CountryEntity::ID_UKRAINE];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpHandleCommandForBilateralWithSuppressedCoverLetter')]
    public function testHandleCommandForBilateralWithSuppressedCoverLetter(mixed $countryId): void
    {
        $irhpPermitId1 = 1;
        $irhpPermitId2 = 2;
        $irhpPermitId3 = 3;

        $command = Cmd::Create(
            [
                'ids' => [
                    $irhpPermitId1, $irhpPermitId2, $irhpPermitId3
                ]
            ]
        );

        $irhpPermitType = m::mock(IrhpPermitTypeEntity::class);
        $irhpPermitType->shouldReceive('isBilateral')
            ->withNoArgs()->times(3)
            ->andReturn(true);

        $irhpPermitStock = m::mock(IrhpPermitStockEntity::class);
        $irhpPermitStock->shouldReceive('getIrhpPermitType')
            ->withNoArgs()->times(3)
            ->andReturn($irhpPermitType);
        $country = m::mock(CountryEntity::class);
        $irhpPermitStock->shouldReceive('getCountry')->withNoArgs()->times(3)->andReturn($country);
        $country->shouldReceive('getId')
            ->withNoArgs()->times(3)
            ->andReturn($countryId);

        $irhpPermitApplication1 = m::mock(IrhpPermitApplicationEntity::class);
        $irhpPermitWindow = m::mock(IrhpPermitWindow::class);
        $irhpPermitApplication1->expects('getIrhpPermitWindow')->withNoArgs()->andReturn($irhpPermitWindow);
        $irhpPermitWindow->expects('getIrhpPermitStock')
            ->withNoArgs()
            ->andReturn($irhpPermitStock);

        $irhpPermitApplication2 = m::mock(IrhpPermitApplicationEntity::class);
        $irhpPermitWindowMock = m::mock(IrhpPermitWindow::class);
        $irhpPermitApplication2->expects('getIrhpPermitWindow')->withNoArgs()->andReturn($irhpPermitWindowMock);
        $irhpPermitWindowMock->expects('getIrhpPermitStock')
            ->withNoArgs()
            ->andReturn($irhpPermitStock);

        $irhpPermitApplication3 = m::mock(IrhpPermitApplicationEntity::class);
        $irhpPermitWindowMock2 = m::mock(IrhpPermitWindow::class);
        $irhpPermitApplication3->expects('getIrhpPermitWindow')->withNoArgs()->andReturn($irhpPermitWindowMock2);
        $irhpPermitWindowMock2->expects('getIrhpPermitStock')
            ->withNoArgs()
            ->andReturn($irhpPermitStock);

        $irhpPermit1 = m::mock(IrhpPermitEntity::class);
        $irhpPermit1->expects('getIrhpPermitApplication')->withNoArgs()->andReturn($irhpPermitApplication1);
        $irhpPermit1->expects('getId')->withNoArgs()->andReturn($irhpPermitId1);

        $irhpPermit2 = m::mock(IrhpPermitEntity::class);
        $irhpPermit2->expects('getIrhpPermitApplication')->withNoArgs()->andReturn($irhpPermitApplication2);
        $irhpPermit2->expects('getId')->withNoArgs()->andReturn($irhpPermitId2);

        $irhpPermit3 = m::mock(IrhpPermitEntity::class);
        $irhpPermit3->expects('getIrhpPermitApplication')->withNoArgs()->andReturn($irhpPermitApplication3);
        $irhpPermit3->expects('getId')->withNoArgs()->andReturn($irhpPermitId3);

        $this->repoMap['IrhpPermit']->expects('fetchById')
            ->with($irhpPermitId1, Query::HYDRATE_OBJECT)
            ->andReturn($irhpPermit1)
            ->shouldReceive('fetchById')
            ->with($irhpPermitId2, Query::HYDRATE_OBJECT)->once()
            ->andReturn($irhpPermit2)
            ->shouldReceive('fetchById')
            ->with($irhpPermitId3, Query::HYDRATE_OBJECT)->once()
            ->andReturn($irhpPermit3);

        $this->expectedSideEffect(
            GeneratePermitDocument::class,
            [
                'irhpPermit' => $irhpPermitId1,
            ],
            new Result()->addId('permits', 201)->addMessage('Permit #1 generated')
        );

        $this->expectedSideEffect(
            GeneratePermitDocument::class,
            [
                'irhpPermit' => $irhpPermitId2,
            ],
            new Result()->addId('permits', 202)->addMessage('Permit #2 generated')
        );

        $this->expectedSideEffect(
            GeneratePermitDocument::class,
            [
                'irhpPermit' => $irhpPermitId3,
            ],
            new Result()->addId('permits', 203)->addMessage('Permit #3 generated')
        );

        $result = $this->sut->handleCommand($command);

        $this->assertInstanceOf(Result::class, $result);
        $expected = [
            'id' => [
                'permits' => [201, 202, 203],
            ],
            'messages' => [
                'Permit #1 generated',
                'Permit #2 generated',
                'Permit #3 generated'
            ]
        ];

        $this->assertSame($expected, $result->toArray());
    }

    public function testHandleCommandForMultilateral(): void
    {
        $irhpPermitId1 = 1;
        $irhpPermitId2 = 2;
        $irhpPermitId3 = 3;

        $licenceId1 = 10;
        $licenceId2 = 11;

        $command = Cmd::Create(
            [
                'ids' => [
                    $irhpPermitId1, $irhpPermitId2, $irhpPermitId3
                ]
            ]
        );

        $irhpPermitType = m::mock(IrhpPermitTypeEntity::class);
        $irhpPermitType->shouldReceive('isBilateral')
            ->withNoArgs()->times(6)
            ->andReturn(false)
            ->shouldReceive('isMultilateral')
            ->withNoArgs()->times(3)
            ->andReturn(true);

        $irhpPermitApplication1 = m::mock(IrhpPermitApplicationEntity::class);
        $irhpPermitWindow = m::mock(IrhpPermitWindow::class);
        $irhpPermitApplication1->expects('getIrhpPermitWindow')->withNoArgs()->andReturn($irhpPermitWindow);
        $irhpPermitStock = m::mock();
        $irhpPermitWindow->expects('getIrhpPermitStock')->withNoArgs()->andReturn($irhpPermitStock);
        $irhpPermitStock->expects('getIrhpPermitType')
            ->withNoArgs()
            ->andReturn($irhpPermitType);
        $irhpApplication = m::mock(IrhpApplication::class);
        $irhpPermitApplication1->expects('getIrhpApplication')->withNoArgs()->andReturn($irhpApplication);
        $licence = m::mock();
        $irhpApplication->expects('getLicence')->withNoArgs()->andReturn($licence);
        $licence->expects('getId')
            ->withNoArgs()
            ->andReturn($licenceId1);

        $irhpPermitApplication2 = m::mock(IrhpPermitApplicationEntity::class);
        $irhpPermitWindowMock = m::mock(IrhpPermitWindow::class);
        $irhpPermitApplication2->expects('getIrhpPermitWindow')->withNoArgs()->andReturn($irhpPermitWindowMock);
        $irhpPermitStockMock = m::mock();
        $irhpPermitWindowMock->expects('getIrhpPermitStock')->withNoArgs()->andReturn($irhpPermitStockMock);
        $irhpPermitStockMock->expects('getIrhpPermitType')
            ->withNoArgs()
            ->andReturn($irhpPermitType);
        $irhpApplicationMock = m::mock(IrhpApplication::class);
        $irhpPermitApplication2->expects('getIrhpApplication')->withNoArgs()->andReturn($irhpApplicationMock);
        $licenceMock = m::mock();
        $irhpApplicationMock->expects('getLicence')->withNoArgs()->andReturn($licenceMock);
        $licenceMock->expects('getId')
            ->withNoArgs()
            ->andReturn($licenceId1);

        $irhpPermitApplication3 = m::mock(IrhpPermitApplicationEntity::class);
        $irhpPermitWindowMock2 = m::mock(IrhpPermitWindow::class);
        $irhpPermitApplication3->expects('getIrhpPermitWindow')->withNoArgs()->andReturn($irhpPermitWindowMock2);
        $irhpPermitStockMock2 = m::mock();
        $irhpPermitWindowMock2->expects('getIrhpPermitStock')->withNoArgs()->andReturn($irhpPermitStockMock2);
        $irhpPermitStockMock2->expects('getIrhpPermitType')
            ->withNoArgs()
            ->andReturn($irhpPermitType);
        $irhpApplicationMock2 = m::mock(IrhpApplication::class);
        $irhpPermitApplication3->expects('getIrhpApplication')->withNoArgs()->andReturn($irhpApplicationMock2);
        $licenceMock2 = m::mock();
        $irhpApplicationMock2->expects('getLicence')->withNoArgs()->andReturn($licenceMock2);
        $licenceMock2->expects('getId')
            ->withNoArgs()
            ->andReturn($licenceId2);

        $irhpPermit1 = m::mock(IrhpPermitEntity::class);
        $irhpPermit1->expects('getIrhpPermitApplication')->withNoArgs()->andReturn($irhpPermitApplication1);
        $irhpPermit1->shouldReceive('getId')->withNoArgs()->twice()->andReturn($irhpPermitId1);

        $irhpPermit2 = m::mock(IrhpPermitEntity::class);
        $irhpPermit2->expects('getIrhpPermitApplication')->withNoArgs()->andReturn($irhpPermitApplication2);
        $irhpPermit2->expects('getId')->withNoArgs()->andReturn($irhpPermitId2);

        $irhpPermit3 = m::mock(IrhpPermitEntity::class);
        $irhpPermit3->expects('getIrhpPermitApplication')->withNoArgs()->andReturn($irhpPermitApplication3);
        $irhpPermit3->shouldReceive('getId')->withNoArgs()->twice()->andReturn($irhpPermitId3);

        $this->repoMap['IrhpPermit']->expects('fetchById')
            ->with($irhpPermitId1, Query::HYDRATE_OBJECT)
            ->andReturn($irhpPermit1)
            ->shouldReceive('fetchById')
            ->with($irhpPermitId2, Query::HYDRATE_OBJECT)->once()
            ->andReturn($irhpPermit2)
            ->shouldReceive('fetchById')
            ->with($irhpPermitId3, Query::HYDRATE_OBJECT)->once()
            ->andReturn($irhpPermit3);

        $this->expectedSideEffect(
            GenerateCoverLetterDocument::class,
            [
                'irhpPermit' => $irhpPermitId1,
            ],
            new Result()->addId('letters', 101)->addMessage('Cover letter #1 generated')
        );

        $this->expectedSideEffect(
            GenerateCoverLetterDocument::class,
            [
                'irhpPermit' => $irhpPermitId3,
            ],
            new Result()->addId('letters', 103)->addMessage('Cover letter #3 generated')
        );

        $this->expectedSideEffect(
            GeneratePermitDocument::class,
            [
                'irhpPermit' => $irhpPermitId1,
            ],
            new Result()->addId('permits', 201)->addMessage('Permit #1 generated')
        );

        $this->expectedSideEffect(
            GeneratePermitDocument::class,
            [
                'irhpPermit' => $irhpPermitId2,
            ],
            new Result()->addId('permits', 202)->addMessage('Permit #2 generated')
        );

        $this->expectedSideEffect(
            GeneratePermitDocument::class,
            [
                'irhpPermit' => $irhpPermitId3,
            ],
            new Result()->addId('permits', 203)->addMessage('Permit #3 generated')
        );

        $result = $this->sut->handleCommand($command);

        $this->assertInstanceOf(Result::class, $result);
        $expected = [
            'id' => [
                'permits' => [201, 202, 203],
                'letters' => [101, 103],
            ],
            'messages' => [
                'Cover letter #1 generated',
                'Permit #1 generated',
                'Permit #2 generated',
                'Cover letter #3 generated',
                'Permit #3 generated'
            ]
        ];

        $this->assertEquals($expected, $result->toArray());
    }

    /**
     * Handler instances are shared, so a second batch must not include ids from the first batch
     * and must still generate a cover letter for a licence already seen in the first batch
     */
    public function testHandleCommandCalledTwiceResetsState(): void
    {
        $licenceId = 10;

        $irhpPermitType = m::mock(IrhpPermitTypeEntity::class);
        $irhpPermitType->shouldReceive('isBilateral')->withNoArgs()->times(4)->andReturn(false);
        $irhpPermitType->shouldReceive('isMultilateral')->withNoArgs()->twice()->andReturn(true);
        $irhpPermitType->shouldNotReceive('isEcmtShortTerm');
        $irhpPermitType->shouldNotReceive('isEcmtRemoval');

        foreach ([1, 2] as $irhpPermitId) {
            $irhpPermitStock = m::mock(IrhpPermitStockEntity::class);
            $irhpPermitStock->expects('getIrhpPermitType')->withNoArgs()->andReturn($irhpPermitType);

            $irhpPermitWindow = m::mock(IrhpPermitWindow::class);
            $irhpPermitWindow->expects('getIrhpPermitStock')->withNoArgs()->andReturn($irhpPermitStock);

            $licence = m::mock(Licence::class);
            $licence->expects('getId')->withNoArgs()->andReturn($licenceId);

            $irhpApplication = m::mock(IrhpApplication::class);
            $irhpApplication->expects('getLicence')->withNoArgs()->andReturn($licence);

            $irhpPermitApplication = m::mock(IrhpPermitApplicationEntity::class);
            $irhpPermitApplication->expects('getIrhpPermitWindow')->withNoArgs()->andReturn($irhpPermitWindow);
            $irhpPermitApplication->expects('getIrhpApplication')->withNoArgs()->andReturn($irhpApplication);

            $irhpPermit = m::mock(IrhpPermitEntity::class);
            $irhpPermit->expects('getIrhpPermitApplication')->withNoArgs()->andReturn($irhpPermitApplication);
            $irhpPermit->shouldReceive('getId')->withNoArgs()->twice()->andReturn($irhpPermitId);

            $this->repoMap['IrhpPermit']->expects('fetchById')
                ->with($irhpPermitId, Query::HYDRATE_OBJECT)
                ->andReturn($irhpPermit);
        }

        $this->expectedSideEffect(
            GenerateCoverLetterDocument::class,
            ['irhpPermit' => 1],
            new Result()->addId('coveringLetter', 101)
        );
        $this->expectedSideEffect(
            GenerateCoverLetterDocument::class,
            ['irhpPermit' => 2],
            new Result()->addId('coveringLetter', 102)
        );
        $this->expectedSideEffect(
            GeneratePermitDocument::class,
            ['irhpPermit' => 1],
            new Result()->addId('permit', 201)
        );
        $this->expectedSideEffect(
            GeneratePermitDocument::class,
            ['irhpPermit' => 2],
            new Result()->addId('permit', 202)
        );

        $this->sut->handleCommand(Cmd::create(['ids' => [1]]));
        $result = $this->sut->handleCommand(Cmd::create(['ids' => [2]]));

        $this->assertSame(
            ['coveringLetter' => 102, 'permit' => 202],
            $result->getIds()
        );
    }

    public function testHandleCommandForEcmtShortTerm(): void
    {
        $irhpPermitId1 = 1;
        $irhpPermitId2 = 2;
        $irhpPermitId3 = 3;

        $licenceId1 = 10;
        $licenceId2 = 11;

        $command = Cmd::Create(
            [
                'ids' => [
                    $irhpPermitId1, $irhpPermitId2, $irhpPermitId3
                ]
            ]
        );

        $irhpPermitType = m::mock(IrhpPermitTypeEntity::class);
        $irhpPermitType->shouldReceive('isBilateral')
            ->withNoArgs()->times(6)
            ->andReturn(false)
            ->shouldReceive('isMultilateral')
            ->withNoArgs()->times(3)
            ->andReturn(false)
            ->shouldReceive('isEcmtShortTerm')
            ->withNoArgs()->times(3)
            ->andReturn(true);

        $irhpPermitApplication1 = m::mock(IrhpPermitApplicationEntity::class);
        $irhpPermitWindow = m::mock(IrhpPermitWindow::class);
        $irhpPermitApplication1->expects('getIrhpPermitWindow')->withNoArgs()->andReturn($irhpPermitWindow);
        $irhpPermitStock = m::mock();
        $irhpPermitWindow->expects('getIrhpPermitStock')->withNoArgs()->andReturn($irhpPermitStock);
        $irhpPermitStock->expects('getIrhpPermitType')
            ->withNoArgs()
            ->andReturn($irhpPermitType);
        $irhpApplication = m::mock(IrhpApplication::class);
        $irhpPermitApplication1->expects('getIrhpApplication')->withNoArgs()->andReturn($irhpApplication);
        $licence = m::mock();
        $irhpApplication->expects('getLicence')->withNoArgs()->andReturn($licence);
        $licence->expects('getId')
            ->withNoArgs()
            ->andReturn($licenceId1);

        $irhpPermitApplication2 = m::mock(IrhpPermitApplicationEntity::class);
        $irhpPermitWindowMock = m::mock(IrhpPermitWindow::class);
        $irhpPermitApplication2->expects('getIrhpPermitWindow')->withNoArgs()->andReturn($irhpPermitWindowMock);
        $irhpPermitStockMock = m::mock();
        $irhpPermitWindowMock->expects('getIrhpPermitStock')->withNoArgs()->andReturn($irhpPermitStockMock);
        $irhpPermitStockMock->expects('getIrhpPermitType')
            ->withNoArgs()
            ->andReturn($irhpPermitType);
        $irhpApplicationMock = m::mock(IrhpApplication::class);
        $irhpPermitApplication2->expects('getIrhpApplication')->withNoArgs()->andReturn($irhpApplicationMock);
        $licenceMock = m::mock();
        $irhpApplicationMock->expects('getLicence')->withNoArgs()->andReturn($licenceMock);
        $licenceMock->expects('getId')
            ->withNoArgs()
            ->andReturn($licenceId1);

        $irhpPermitApplication3 = m::mock(IrhpPermitApplicationEntity::class);
        $irhpPermitWindowMock2 = m::mock(IrhpPermitWindow::class);
        $irhpPermitApplication3->expects('getIrhpPermitWindow')->withNoArgs()->andReturn($irhpPermitWindowMock2);
        $irhpPermitStockMock2 = m::mock();
        $irhpPermitWindowMock2->expects('getIrhpPermitStock')->withNoArgs()->andReturn($irhpPermitStockMock2);
        $irhpPermitStockMock2->expects('getIrhpPermitType')
            ->withNoArgs()
            ->andReturn($irhpPermitType);
        $irhpApplicationMock2 = m::mock(IrhpApplication::class);
        $irhpPermitApplication3->expects('getIrhpApplication')->withNoArgs()->andReturn($irhpApplicationMock2);
        $licenceMock2 = m::mock();
        $irhpApplicationMock2->expects('getLicence')->withNoArgs()->andReturn($licenceMock2);
        $licenceMock2->expects('getId')
            ->withNoArgs()
            ->andReturn($licenceId2);

        $irhpPermit1 = m::mock(IrhpPermitEntity::class);
        $irhpPermit1->expects('getIrhpPermitApplication')->withNoArgs()->andReturn($irhpPermitApplication1);
        $irhpPermit1->shouldReceive('getId')->withNoArgs()->twice()->andReturn($irhpPermitId1);

        $irhpPermit2 = m::mock(IrhpPermitEntity::class);
        $irhpPermit2->expects('getIrhpPermitApplication')->withNoArgs()->andReturn($irhpPermitApplication2);
        $irhpPermit2->expects('getId')->withNoArgs()->andReturn($irhpPermitId2);

        $irhpPermit3 = m::mock(IrhpPermitEntity::class);
        $irhpPermit3->expects('getIrhpPermitApplication')->withNoArgs()->andReturn($irhpPermitApplication3);
        $irhpPermit3->shouldReceive('getId')->withNoArgs()->twice()->andReturn($irhpPermitId3);

        $this->repoMap['IrhpPermit']->expects('fetchById')
            ->with($irhpPermitId1, Query::HYDRATE_OBJECT)
            ->andReturn($irhpPermit1)
            ->shouldReceive('fetchById')
            ->with($irhpPermitId2, Query::HYDRATE_OBJECT)->once()
            ->andReturn($irhpPermit2)
            ->shouldReceive('fetchById')
            ->with($irhpPermitId3, Query::HYDRATE_OBJECT)->once()
            ->andReturn($irhpPermit3);

        $this->expectedSideEffect(
            GenerateCoverLetterDocument::class,
            [
                'irhpPermit' => $irhpPermitId1,
            ],
            new Result()->addId('letters', 101)->addMessage('Cover letter #1 generated')
        );

        $this->expectedSideEffect(
            GenerateCoverLetterDocument::class,
            [
                'irhpPermit' => $irhpPermitId3,
            ],
            new Result()->addId('letters', 103)->addMessage('Cover letter #3 generated')
        );

        $this->expectedSideEffect(
            GeneratePermitDocument::class,
            [
                'irhpPermit' => $irhpPermitId1,
            ],
            new Result()->addId('permits', 201)->addMessage('Permit #1 generated')
        );

        $this->expectedSideEffect(
            GeneratePermitDocument::class,
            [
                'irhpPermit' => $irhpPermitId2,
            ],
            new Result()->addId('permits', 202)->addMessage('Permit #2 generated')
        );

        $this->expectedSideEffect(
            GeneratePermitDocument::class,
            [
                'irhpPermit' => $irhpPermitId3,
            ],
            new Result()->addId('permits', 203)->addMessage('Permit #3 generated')
        );

        $result = $this->sut->handleCommand($command);

        $this->assertInstanceOf(Result::class, $result);
        $expected = [
            'id' => [
                'permits' => [201, 202, 203],
                'letters' => [101, 103],
            ],
            'messages' => [
                'Cover letter #1 generated',
                'Permit #1 generated',
                'Permit #2 generated',
                'Cover letter #3 generated',
                'Permit #3 generated'
            ]
        ];

        $this->assertEquals($expected, $result->toArray());
    }

    public function testHandleCommandForEcmtRemoval(): void
    {
        $irhpPermitId1 = 1;
        $irhpPermitId2 = 2;
        $irhpPermitId3 = 3;

        $licenceId1 = 10;
        $licenceId2 = 11;

        $command = Cmd::Create(
            [
                'ids' => [
                    $irhpPermitId1, $irhpPermitId2, $irhpPermitId3
                ]
            ]
        );

        $irhpPermitType = m::mock(IrhpPermitTypeEntity::class);
        $irhpPermitType->shouldReceive('isBilateral')
            ->withNoArgs()->times(6)
            ->andReturn(false)
            ->shouldReceive('isMultilateral')
            ->withNoArgs()->times(3)
            ->andReturn(false)
            ->shouldReceive('isEcmtShortTerm')
            ->withNoArgs()->times(3)
            ->andReturn(false)
            ->shouldReceive('isEcmtRemoval')
            ->withNoArgs()->times(3)
            ->andReturn(true);

        $irhpPermitApplication1 = m::mock(IrhpPermitApplicationEntity::class);
        $irhpPermitWindow = m::mock(IrhpPermitWindow::class);
        $irhpPermitApplication1->expects('getIrhpPermitWindow')->withNoArgs()->andReturn($irhpPermitWindow);
        $irhpPermitStock = m::mock();
        $irhpPermitWindow->expects('getIrhpPermitStock')->withNoArgs()->andReturn($irhpPermitStock);
        $irhpPermitStock->expects('getIrhpPermitType')
            ->withNoArgs()
            ->andReturn($irhpPermitType);
        $irhpApplication = m::mock(IrhpApplication::class);
        $irhpPermitApplication1->expects('getIrhpApplication')->withNoArgs()->andReturn($irhpApplication);
        $licence = m::mock();
        $irhpApplication->expects('getLicence')->withNoArgs()->andReturn($licence);
        $licence->expects('getId')
            ->withNoArgs()
            ->andReturn($licenceId1);

        $irhpPermitApplication2 = m::mock(IrhpPermitApplicationEntity::class);
        $irhpPermitWindowMock = m::mock(IrhpPermitWindow::class);
        $irhpPermitApplication2->expects('getIrhpPermitWindow')->withNoArgs()->andReturn($irhpPermitWindowMock);
        $irhpPermitStockMock = m::mock();
        $irhpPermitWindowMock->expects('getIrhpPermitStock')->withNoArgs()->andReturn($irhpPermitStockMock);
        $irhpPermitStockMock->expects('getIrhpPermitType')
            ->withNoArgs()
            ->andReturn($irhpPermitType);
        $irhpApplicationMock = m::mock(IrhpApplication::class);
        $irhpPermitApplication2->expects('getIrhpApplication')->withNoArgs()->andReturn($irhpApplicationMock);
        $licenceMock = m::mock();
        $irhpApplicationMock->expects('getLicence')->withNoArgs()->andReturn($licenceMock);
        $licenceMock->expects('getId')
            ->withNoArgs()
            ->andReturn($licenceId1);

        $irhpPermitApplication3 = m::mock(IrhpPermitApplicationEntity::class);
        $irhpPermitWindowMock2 = m::mock(IrhpPermitWindow::class);
        $irhpPermitApplication3->expects('getIrhpPermitWindow')->withNoArgs()->andReturn($irhpPermitWindowMock2);
        $irhpPermitStockMock2 = m::mock();
        $irhpPermitWindowMock2->expects('getIrhpPermitStock')->withNoArgs()->andReturn($irhpPermitStockMock2);
        $irhpPermitStockMock2->expects('getIrhpPermitType')
            ->withNoArgs()
            ->andReturn($irhpPermitType);
        $irhpApplicationMock2 = m::mock(IrhpApplication::class);
        $irhpPermitApplication3->expects('getIrhpApplication')->withNoArgs()->andReturn($irhpApplicationMock2);
        $licenceMock2 = m::mock();
        $irhpApplicationMock2->expects('getLicence')->withNoArgs()->andReturn($licenceMock2);
        $licenceMock2->expects('getId')
            ->withNoArgs()
            ->andReturn($licenceId2);

        $irhpPermit1 = m::mock(IrhpPermitEntity::class);
        $irhpPermit1->expects('getIrhpPermitApplication')->withNoArgs()->andReturn($irhpPermitApplication1);
        $irhpPermit1->shouldReceive('getId')->withNoArgs()->twice()->andReturn($irhpPermitId1);

        $irhpPermit2 = m::mock(IrhpPermitEntity::class);
        $irhpPermit2->expects('getIrhpPermitApplication')->withNoArgs()->andReturn($irhpPermitApplication2);
        $irhpPermit2->expects('getId')->withNoArgs()->andReturn($irhpPermitId2);

        $irhpPermit3 = m::mock(IrhpPermitEntity::class);
        $irhpPermit3->expects('getIrhpPermitApplication')->withNoArgs()->andReturn($irhpPermitApplication3);
        $irhpPermit3->shouldReceive('getId')->withNoArgs()->twice()->andReturn($irhpPermitId3);

        $this->repoMap['IrhpPermit']->expects('fetchById')
            ->with($irhpPermitId1, Query::HYDRATE_OBJECT)
            ->andReturn($irhpPermit1)
            ->shouldReceive('fetchById')
            ->with($irhpPermitId2, Query::HYDRATE_OBJECT)->once()
            ->andReturn($irhpPermit2)
            ->shouldReceive('fetchById')
            ->with($irhpPermitId3, Query::HYDRATE_OBJECT)->once()
            ->andReturn($irhpPermit3);

        $this->expectedSideEffect(
            GenerateCoverLetterDocument::class,
            [
                'irhpPermit' => $irhpPermitId1,
            ],
            new Result()->addId('letters', 101)->addMessage('Cover letter #1 generated')
        );

        $this->expectedSideEffect(
            GenerateCoverLetterDocument::class,
            [
                'irhpPermit' => $irhpPermitId3,
            ],
            new Result()->addId('letters', 103)->addMessage('Cover letter #3 generated')
        );

        $this->expectedSideEffect(
            GeneratePermitDocument::class,
            [
                'irhpPermit' => $irhpPermitId1,
            ],
            new Result()->addId('permits', 201)->addMessage('Permit #1 generated')
        );

        $this->expectedSideEffect(
            GeneratePermitDocument::class,
            [
                'irhpPermit' => $irhpPermitId2,
            ],
            new Result()->addId('permits', 202)->addMessage('Permit #2 generated')
        );

        $this->expectedSideEffect(
            GeneratePermitDocument::class,
            [
                'irhpPermit' => $irhpPermitId3,
            ],
            new Result()->addId('permits', 203)->addMessage('Permit #3 generated')
        );

        $result = $this->sut->handleCommand($command);

        $this->assertInstanceOf(Result::class, $result);
        $expected = [
            'id' => [
                'permits' => [201, 202, 203],
                'letters' => [101, 103],
            ],
            'messages' => [
                'Cover letter #1 generated',
                'Permit #1 generated',
                'Permit #2 generated',
                'Cover letter #3 generated',
                'Permit #3 generated'
            ]
        ];

        $this->assertEquals($expected, $result->toArray());
    }
}
