<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Domain\CommandHandler\Application;

use Dvsa\Olcs\Api\Domain\Command\Application\UpdateApplicationCompletion;
use Dvsa\Olcs\Api\Domain\Command\Result;
use Dvsa\Olcs\Api\Domain\CommandHandler\Application\UpdatePeopleCompaniesHouseDetails;
use Dvsa\Olcs\Api\Domain\Repository\Application;
use Dvsa\Olcs\Api\Entity\Application\Application as ApplicationEntity;
use Dvsa\Olcs\Transfer\Command\Application\UpdatePeopleCompaniesHouseDetails as Cmd;
use Dvsa\OlcsTest\Api\Domain\CommandHandler\AbstractCommandHandlerTestCase;
use Mockery as m;

#[\PHPUnit\Framework\Attributes\CoversClass(UpdatePeopleCompaniesHouseDetails::class)]
final class UpdatePeopleCompaniesHouseDetailsTest extends AbstractCommandHandlerTestCase
{
    public function setUp(): void
    {
        $this->sut = new UpdatePeopleCompaniesHouseDetails();
        $this->mockRepo('Application', Application::class);

        parent::setUp();
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpDetails')]
    public function testHandleCommand(?string $details, ?string $stored): void
    {
        $command = Cmd::create(['id' => 111, 'details' => $details]);

        $application = m::mock(ApplicationEntity::class);
        $application->expects('setPeopleCompaniesHouseDetails')->with($stored)->andReturnNull();
        $application->shouldReceive('getId')->withNoArgs()->twice()->andReturn(111);

        $this->repoMap['Application']->expects('fetchUsingId')->with($command)->andReturn($application);
        $this->repoMap['Application']->expects('save')->with($application)->andReturnNull();

        $this->expectedSideEffect(
            UpdateApplicationCompletion::class,
            ['id' => 111, 'section' => 'people'],
            (new Result())->addMessage('People section status is unchanged')
        );

        $this->assertSame(
            [
                'id' => ['application' => 111],
                'messages' => ['Companies House explanation updated', 'People section status is unchanged'],
            ],
            $this->sut->handleCommand($command)->toArray()
        );
    }

    public static function dpDetails(): array
    {
        return [
            'text' => ['One director resigned last week.', 'One director resigned last week.'],
            'empty' => ['', null],
            'zero' => ['0', '0'],
            'not sent' => [null, null],
        ];
    }
}
