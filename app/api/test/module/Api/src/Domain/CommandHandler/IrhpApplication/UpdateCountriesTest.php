<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Domain\CommandHandler\IrhpApplication;

use DateTime;
use Doctrine\Common\Collections\ArrayCollection;
use Dvsa\OlcsTest\Api\Domain\CommandHandler\AbstractCommandHandlerTestCase;
use Dvsa\Olcs\Api\Domain\CommandHandler\IrhpApplication\UpdateCountries;
use Dvsa\Olcs\Api\Domain\Exception\ValidationException;
use Dvsa\Olcs\Api\Entity\ContactDetails\Country;
use Dvsa\Olcs\Api\Entity\Permits\IrhpApplication;
use Dvsa\Olcs\Api\Entity\Permits\IrhpPermitApplication;
use Dvsa\Olcs\Api\Entity\Permits\IrhpPermitWindow;
use Dvsa\Olcs\Api\Entity\Permits\IrhpPermitType;
use Dvsa\Olcs\Api\Domain\Repository\IrhpApplication as IrhpApplicationRepo;
use Dvsa\Olcs\Api\Domain\Repository\IrhpPermitApplication as IrhpPermitApplicationRepo;
use Dvsa\Olcs\Api\Domain\Repository\IrhpPermitWindow as IrhpPermitWindowRepo;
use Dvsa\Olcs\Api\Service\Qa\AnswerSaver\ApplicationAnswersClearer;
use Dvsa\Olcs\Transfer\Command\IrhpApplication\UpdateCountries as UpdateCountriesCmd;
use Mockery as m;

final class UpdateCountriesTest extends AbstractCommandHandlerTestCase
{
    public function setUp(): void
    {
        $this->mockRepo('IrhpApplication', IrhpApplicationRepo::class);
        $this->mockRepo('IrhpPermitApplication', IrhpPermitApplicationRepo::class);
        $this->mockRepo('IrhpPermitWindow', IrhpPermitWindowRepo::class);
        $this->sut = m::mock(UpdateCountries::class)->makePartial()->shouldAllowMockingProtectedMethods();

        $this->mockedSmServices = [
            'QaApplicationAnswersClearer' => m::mock(ApplicationAnswersClearer::class),
        ];

        parent::setUp();
    }

    #[\Override]
    protected function initReferences(): void
    {
        $this->references = [
            Country::class => [
                'DE' => m::mock(Country::class),
                'FR' => m::mock(Country::class),
                'NL' => m::mock(Country::class),
            ]
        ];

        parent::initReferences();
    }

    public function testHandleCommandWhenNoCountrySelected(): void
    {
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('At least one country must be selected.');

        $id = 1;
        $countries = [];

        $irhpApplication = m::mock(IrhpApplication::class);
        $irhpApplication->shouldReceive('canUpdateCountries')
            ->never()
            ->shouldReceive('setCountrys')
            ->never();

        $this->repoMap['IrhpApplication']->shouldReceive('fetchById')
            ->never()
            ->shouldReceive('saveOnFlush')
            ->never()
            ->shouldReceive('flushAll')
            ->never();

        $this->repoMap['IrhpPermitWindow']->shouldReceive('fetchOpenWindowsByCountry')
            ->never();

        $this->repoMap['IrhpPermitApplication']->shouldReceive('saveOnFlush')
            ->never()
            ->shouldReceive('deleteOnFlush')
            ->never();

        $command = UpdateCountriesCmd::create(
            [
                'id' => $id,
                'countries' => $countries,
            ]
        );

        $this->sut->handleCommand($command);
    }

    public function testHandleCommandWhenCannotUpdate(): void
    {
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('IRHP application cannot be updated.');

        $id = 1;
        $countries = ['DE', 'FR', 'NL'];

        $irhpApplication = m::mock(IrhpApplication::class);
        $irhpApplication->shouldReceive('canUpdateCountries')
            ->withNoArgs()
            ->once()
            ->andReturnFalse()
            ->shouldReceive('setCountrys')
            ->never();

        $this->repoMap['IrhpApplication']->shouldReceive('fetchById')
            ->with($id)
            ->once()
            ->andReturn($irhpApplication)
            ->shouldReceive('saveOnFlush')
            ->never()
            ->shouldReceive('flushAll')
            ->never();

        $command = UpdateCountriesCmd::create(
            [
                'id' => $id,
                'countries' => $countries,
            ]
        );

        $this->sut->handleCommand($command);
    }

    public function testHandleCommandWithoutExistingData(): void
    {
        $id = 1;
        $countries = ['DE', 'FR', 'NL'];

        $window1 = m::mock(IrhpPermitWindow::class);
        $window1->expects('getId')->withNoArgs()
            ->andReturn(101);

        $window2 = m::mock(IrhpPermitWindow::class);
        $window2->expects('getId')->withNoArgs()
            ->andReturn(102);

        $existingIrhpPermitApplications = [];
        $openWindows = [$window1, $window2];

        $irhpApplication = m::mock(IrhpApplication::class);
        $irhpApplication->shouldReceive('canUpdateCountries')
            ->withNoArgs()
            ->once()
            ->andReturn(true)
            ->shouldReceive('getIrhpPermitApplications')
            ->withNoArgs()
            ->once()
            ->andReturn($existingIrhpPermitApplications)
            ->shouldReceive('resetCheckAnswersAndDeclaration')
            ->withNoArgs()
            ->once()
            ->andReturnNull()
            ->shouldReceive('setCountrys')
            ->withArgs(fn(ArrayCollection $arg) => $arg instanceof ArrayCollection
                && $arg->count() == 3
                && $arg->contains($this->references[Country::class]['DE'])
                && $arg->contains($this->references[Country::class]['FR'])
                && $arg->contains($this->references[Country::class]['NL']))
            ->once()
            ->andReturnNull();

        $this->repoMap['IrhpApplication']->shouldReceive('fetchById')
            ->with($id)
            ->once()
            ->andReturn($irhpApplication)
            ->shouldReceive('saveOnFlush')
            ->with($irhpApplication)
            ->once()
            ->andReturnNull()
            ->shouldReceive('flushAll')
            ->withNoArgs()
            ->once()
            ->andReturnNull();

        $this->repoMap['IrhpPermitWindow']->shouldReceive('fetchOpenWindowsByCountry')
            ->with(
                IrhpPermitType::IRHP_PERMIT_TYPE_ID_BILATERAL,
                $countries,
                m::type(DateTime::class)
            )
            ->once()
            ->andReturn($openWindows);

        $this->repoMap['IrhpPermitApplication']->shouldReceive('deleteOnFlush')
            ->never();

        $command = UpdateCountriesCmd::create(
            [
                'id' => $id,
                'countries' => $countries,
            ]
        );

        $result = $this->sut->handleCommand($command);

        $this->assertSame($id, $result->getId('irhpApplication'));
        $this->assertSame(
            [
                'Countries updated for IRHP application'
            ],
            $result->getMessages()
        );
    }

    public function testHandleCommandWithExistingData(): void
    {
        $id = 1;
        $countries = ['DE', 'FR', 'NL'];

        $window1 = m::mock(IrhpPermitWindow::class);
        $window1->expects('getId')->withNoArgs()
            ->andReturn(101);

        $window2 = m::mock(IrhpPermitWindow::class);
        $window2->shouldReceive('getId')->withNoArgs()->times(3)
            ->andReturn(102);

        $window3 = m::mock(IrhpPermitWindow::class);
        $window3->expects('getId')->withNoArgs()
            ->andReturn(103);

        $irhpPermitApp2 = m::mock(IrhpPermitApplication::class);
        $irhpPermitApp2->expects('getId')->withNoArgs()
            ->andReturn(202)
            ->shouldReceive('getIrhpPermitWindow')->withNoArgs()->once()
            ->andReturn($window2);

        $irhpPermitApp3 = m::mock(IrhpPermitApplication::class);
        $irhpPermitApp3->expects('getId')->withNoArgs()
            ->andReturn(203)
            ->shouldReceive('getIrhpPermitWindow')->withNoArgs()->once()
            ->andReturn($window3);

        $existingIrhpPermitApplications = [$irhpPermitApp2, $irhpPermitApp3];
        $openWindows = [$window1, $window2];

        $irhpApplication = m::mock(IrhpApplication::class);
        $irhpApplication->shouldReceive('canUpdateCountries')
            ->withNoArgs()
            ->once()
            ->andReturn(true)
            ->shouldReceive('getIrhpPermitApplications')
            ->withNoArgs()
            ->once()
            ->andReturn($existingIrhpPermitApplications)
            ->shouldReceive('resetCheckAnswersAndDeclaration')
            ->withNoArgs()
            ->once()
            ->andReturnNull()
            ->shouldReceive('setCountrys')
            ->withArgs(fn(ArrayCollection $arg) => $arg instanceof ArrayCollection
                && $arg->count() == 3
                && $arg->contains($this->references[Country::class]['DE'])
                && $arg->contains($this->references[Country::class]['FR'])
                && $arg->contains($this->references[Country::class]['NL']))
            ->once()
            ->andReturnNull();

        $this->repoMap['IrhpApplication']->shouldReceive('fetchById')
            ->with($id)
            ->once()
            ->andReturn($irhpApplication)
            ->shouldReceive('saveOnFlush')
            ->with($irhpApplication)
            ->once()
            ->andReturnNull()
            ->shouldReceive('flushAll')
            ->withNoArgs()
            ->once()
            ->andReturnNull();

        $this->repoMap['IrhpPermitWindow']->shouldReceive('fetchOpenWindowsByCountry')
            ->with(
                IrhpPermitType::IRHP_PERMIT_TYPE_ID_BILATERAL,
                $countries,
                m::type(DateTime::class)
            )
            ->once()
            ->andReturn($openWindows);

        $this->repoMap['IrhpPermitApplication']->shouldReceive('saveOnFlush')
            ->with($irhpPermitApp2)
            ->never()
            ->shouldReceive('saveOnFlush')
            ->with($irhpPermitApp3)
            ->never()
            ->shouldReceive('deleteOnFlush')
            ->with($irhpPermitApp2)
            ->never()
            ->shouldReceive('fetchById')
            ->with(203)
            ->once()
            ->andReturn($irhpPermitApp3)
            ->shouldReceive('deleteOnFlush')
            ->with($irhpPermitApp3)
            ->once()
            ->andReturnNull();

        $this->mockedSmServices['QaApplicationAnswersClearer']->shouldReceive('clear')
            ->with($irhpPermitApp3)
            ->once()
            ->andReturnNull();

        $command = UpdateCountriesCmd::create(
            [
                'id' => $id,
                'countries' => $countries,
            ]
        );

        $result = $this->sut->handleCommand($command);

        $this->assertSame($id, $result->getId('irhpApplication'));
        $this->assertSame(
            [
                'Countries updated for IRHP application'
            ],
            $result->getMessages()
        );
    }
}
