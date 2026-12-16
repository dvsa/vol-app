<?php

declare(strict_types=1);

/**
 * Schedule41ApproveTest.php
 *
 * @author Josh Curtis <josh.curtis@valtech.co.uk>
 */

namespace Dvsa\OlcsTest\Api\Domain\CommandHandler\Application;

use Doctrine\Common\Collections\Criteria;
use Dvsa\Olcs\Api\Domain\Command\Result;
use Dvsa\Olcs\Api\Domain\Command\Schedule41\ApproveS4;
use Dvsa\Olcs\Api\Domain\CommandHandler\Application\Schedule41Approve;
use Dvsa\Olcs\Api\Domain\Repository\Application as ApplicationRepo;
use Dvsa\Olcs\Api\Entity\Application\Application;
use Dvsa\Olcs\Api\Entity\Application\S4;
use Dvsa\Olcs\Api\Entity\Licence\Licence;
use Dvsa\Olcs\Api\Entity\System\RefData;
use Dvsa\Olcs\Transfer\Command\Application\Schedule41Approve as Cmd;
use Dvsa\OlcsTest\Api\Domain\CommandHandler\AbstractCommandHandlerTestCase;
use Mockery as m;

/**
 * Class Schedule41ApproveTest
 *
 * @package Dvsa\OlcsTest\Api\Domain\CommandHandler\Licence
 *
 * @author Josh Curtis <josh.curtis@valtech.co.uk>
 */
final class Schedule41ApproveTest extends AbstractCommandHandlerTestCase
{
    public function setUp(): void
    {
        $this->sut = new Schedule41Approve();
        $this->mockRepo('Application', ApplicationRepo::class);

        parent::setUp();
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dataProviderTestHandleCommand')]
    public function testHandleCommand(mixed $expectedSection, mixed $isNew, mixed $isNi, mixed $isTrueS4): void
    {
        $data = [
            'id' => 1,
            'trueS4' => $isTrueS4,
        ];

        $command = Cmd::create($data);

        $application = m::mock(Application::class);
        $licence = m::mock(Licence::class);

        $keptS4 = new S4($application, $licence);
        $keptS4->setId(14);

        $decidedS4 = new S4($application, $licence);
        $decidedS4->setId(15);
        $decidedS4->setOutcome(new RefData(S4::STATUS_REFUSED));

        $agreedS4 = new S4($application, $licence);
        $agreedS4->setId(16);
        $agreedS4->setAgreedDate('2026-01-02T03:04:05+0000');

        $application->shouldReceive('getS4s')->with()->once()->andReturn(
            new \Doctrine\Common\Collections\ArrayCollection([$decidedS4, $keptS4, $agreedS4])
        );
        $trafficArea = new \Dvsa\Olcs\Api\Entity\TrafficArea\TrafficArea();
        $trafficArea->setIsNi($isNi);
        $trafficArea->setId('B');
        $application->shouldReceive('getTrafficArea')->with()->twice()->andReturn($trafficArea);
        $application->expects('isNew')->with()->andReturn($isNew);
        $application->shouldReceive('getId')->with()->andReturn(1);

        $this->repoMap['Application']->shouldReceive('fetchById')->with(1)->once()->andReturn($application);

        $this->expectedSideEffect(
            ApproveS4::class,
            [
                'id' => 14,
                'isTrueS4' => ($isTrueS4 === 'Y') ? 'Y' : 'N',
                'status' => null
            ],
            new Result()
        );

        $this->expectedSideEffect(
            \Dvsa\Olcs\Transfer\Command\Publication\Application::class,
            [
                'id' => 1,
                'trafficArea' => 'B',
                'publicationSection' => $expectedSection
            ],
            new Result()
        );

        if ($isTrueS4 !== 'Y') {
            $this->expectedSideEffect(
                \Dvsa\Olcs\Api\Domain\Command\Application\CreateTexTask::class,
                ['id' => 1],
                new Result()
            );
        }

        $this->sut->handleCommand($command);
    }

    public static function dataProviderTestHandleCommand(): \Iterator
    {
        // expectedSection, isNew, isNi, isTrueS4
        yield 'New application' => [16, true, false, 'Y'];
        yield 'New application2' => [16, true, false, 'N'];
        yield 'New application2 null' => [16, true, false, null];
        yield 'New application NI' => [29, true, true, 'Y'];
        yield 'New application2 NI' => [29, true, true, 'N'];
        yield 'New application2 NI null' => [29, true, true, null];
        yield 'Variation untrue S4' => [17, false, false, 'N'];
        yield 'Variation untrue S4 null' => [17, false, false, null];
        yield 'Variation untrue S4 NI' => [30, false, true, 'N'];
        yield 'Variation untrue S4 NI null' => [30, false, true, null];
        yield 'Variation true S4' => [18, false, false, 'Y'];
        yield 'Variation true S4 NI' => [31, false, true, 'Y'];
    }
}
