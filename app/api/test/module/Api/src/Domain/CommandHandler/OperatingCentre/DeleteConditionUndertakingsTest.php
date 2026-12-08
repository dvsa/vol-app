<?php

declare(strict_types=1);

/**
 * Delete Condition/Undertakings Test
 *
 * @author Dan Eggleston <dan@stolenegg.com>
 */

namespace Dvsa\OlcsTest\Api\Domain\CommandHandler\OperatingCentre;

use Doctrine\Common\Collections\ArrayCollection;
use Dvsa\Olcs\Api\Domain\Command\OperatingCentre\DeleteConditionUndertakings as Cmd;
use Dvsa\Olcs\Api\Domain\CommandHandler\OperatingCentre\DeleteConditionUndertakings as CommandHandler;
use Dvsa\Olcs\Api\Domain\Repository;
use Dvsa\Olcs\Api\Entity\OperatingCentre\OperatingCentre;
use Dvsa\Olcs\Api\Entity\Application\Application;
use Dvsa\Olcs\Api\Entity\Licence\Licence;
use Dvsa\Olcs\Api\Entity\Cases\ConditionUndertaking;
use Dvsa\OlcsTest\Api\Domain\CommandHandler\AbstractCommandHandlerTestCase;
use Mockery as m;
use Doctrine\Common\Collections\Criteria;

/**
 * Delete Condition/Undertakings Test
 *
 * @author Dan Eggleston <dan@stolenegg.com>
 */
final class DeleteConditionUndertakingsTest extends AbstractCommandHandlerTestCase
{
    public function setUp(): void
    {
        $this->sut = new CommandHandler();
        $this->mockRepo('ConditionUndertaking', Repository\ConditionUndertaking::class);

        parent::setUp();
    }

    #[\Override]
    protected function initReferences(): void
    {
        $this->refData = [];

        $this->references = [
            OperatingCentre::class => [
                1 => m::mock(OperatingCentre::class),
            ],
            Application::class => [
                11 => m::mock(Application::class)->makePartial(),
            ],
            Licence::class => [
                22 => m::mock(Licence::class)->makePartial(),
            ],
            ConditionUndertaking::class => [
                101 => m::mock(ConditionUndertaking::class)->makePartial(),
                102 => m::mock(ConditionUndertaking::class)->makePartial(),
            ],
        ];

        parent::initReferences();
    }

    public function testHandleCommandApplicationWrongStatus(): void
    {
        $oc = $this->mapReference(OperatingCentre::class, 1);
        $application = $this->mapReference(Application::class, 11);

        $application->expects('isUnderConsideration')->withNoArgs()->andReturn(false);

        $data = [
            'operatingCentre' => $oc,
            'application' => $application,
        ];

        $command = Cmd::create($data);

        $result = $this->sut->handleCommand($command);

        $expected = [
            'id' => [],
            'messages' => []
        ];

        $this->assertSame($expected, $result->toArray());
    }

    public function testHandleCommandApplication(): void
    {
        $oc = $this->mapReference(OperatingCentre::class, 1);
        $application = $this->mapReference(Application::class, 11);

        $application->expects('isUnderConsideration')->withNoArgs()->andReturn(true);

        $data = [
            'operatingCentre' => $oc,
            'application' => $application,
        ];

        $criteria = null;
        $conditionUndertakings = new ArrayCollection([
            $this->mapReference(ConditionUndertaking::class, 101)->setApplication($application),
            $this->mapReference(ConditionUndertaking::class, 102)->setApplication($application),
            m::mock(ConditionUndertaking::class)->makePartial()->setApplication(m::mock(Application::class)->makePartial()),
        ]);
        $conditionUndertakingsMock = m::mock(ArrayCollection::class);
        $oc->expects('getConditionUndertakings')->withNoArgs()->andReturn($conditionUndertakingsMock);
        $conditionUndertakingsMock->shouldReceive('matching')
            ->once()
            ->andReturnUsing(
                function (Criteria $c) use (&$criteria, $conditionUndertakings) {
                    $criteria = $c;
                    return $conditionUndertakings->matching($c);
                }
            );

        $this->repoMap['ConditionUndertaking']
            ->shouldReceive('delete')
            ->with($this->mapReference(ConditionUndertaking::class, 101))
            ->once()
            ->andReturnNull()
            ->shouldReceive('delete')
            ->with($this->mapReference(ConditionUndertaking::class, 102))
            ->once()
            ->andReturnNull();

        $command = Cmd::create($data);

        $result = $this->sut->handleCommand($command);

        $expr = $criteria->getWhereExpression();
        $this->assertSame('application', $expr->getField());
        $this->assertSame($application, $expr->getValue()->getValue());
        $this->assertSame('=', $expr->getOperator());

        $expected = [
            'id' => [],
            'messages' => [
                '2 Condition/Undertaking(s) removed for Operating Centre 1',
            ]
        ];

        $this->assertSame($expected, $result->toArray());
    }

    public function testHandleCommandLicence(): void
    {
        $oc = $this->mapReference(OperatingCentre::class, 1);
        $licence = $this->mapReference(Licence::class, 22);

        $data = [
            'operatingCentre' => $oc,
            'licence' => $licence,
        ];

        $criteria = null;
        $conditionUndertakings = new ArrayCollection([
            $this->mapReference(ConditionUndertaking::class, 101)->setLicence($licence),
            $this->mapReference(ConditionUndertaking::class, 102)->setLicence($licence),
            m::mock(ConditionUndertaking::class)->makePartial()->setLicence(m::mock(Licence::class)->makePartial()),
        ]);
        $conditionUndertakingsMock = m::mock(ArrayCollection::class);
        $oc->expects('getConditionUndertakings')->withNoArgs()->andReturn($conditionUndertakingsMock);
        $conditionUndertakingsMock->shouldReceive('matching')
            ->once()
            ->andReturnUsing(
                function (Criteria $c) use (&$criteria, $conditionUndertakings) {
                    $criteria = $c;
                    return $conditionUndertakings->matching($c);
                }
            );

        $this->repoMap['ConditionUndertaking']
            ->shouldReceive('delete')
            ->with($this->mapReference(ConditionUndertaking::class, 101))
            ->once()
            ->andReturnNull()
            ->shouldReceive('delete')
            ->with($this->mapReference(ConditionUndertaking::class, 102))
            ->once()
            ->andReturnNull();

        $command = Cmd::create($data);

        $result = $this->sut->handleCommand($command);

        $expr = $criteria->getWhereExpression();
        $this->assertSame('licence', $expr->getField());
        $this->assertSame($licence, $expr->getValue()->getValue());
        $this->assertSame('=', $expr->getOperator());

        $expected = [
            'id' => [],
            'messages' => [
                '2 Condition/Undertaking(s) removed for Operating Centre 1',
            ]
        ];

        $this->assertSame($expected, $result->toArray());
    }
}
