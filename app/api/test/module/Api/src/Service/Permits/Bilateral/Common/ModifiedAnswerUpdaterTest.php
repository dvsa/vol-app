<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Service\Permits\Bilateral\Common;

use Dvsa\Olcs\Api\Service\Permits\Bilateral\Common\ModifiedAnswerUpdater;
use Dvsa\Olcs\Api\Service\Qa\AnswerSaver\ApplicationAnswersClearer;
use Dvsa\Olcs\Api\Service\Qa\AnswerSaver\GenericAnswerWriter;
use Dvsa\Olcs\Api\Service\Qa\QaContext;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;

/**
 * ModifiedAnswerUpdaterTest
 *
 * @author Jonathan Thomas <jonathan@opalise.co.uk>
 */
final class ModifiedAnswerUpdaterTest extends MockeryTestCase
{
    private QaContext&m\MockInterface $qaContext;

    private GenericAnswerWriter&m\MockInterface $genericAnswerWriter;

    private ApplicationAnswersClearer&m\MockInterface $applicationAnswersClearer;

    private ModifiedAnswerUpdater $modifiedAnswerUpdater;

    #[\Override]
    public function setUp(): void
    {
        $this->qaContext = m::mock(QaContext::class);

        $this->genericAnswerWriter = m::mock(GenericAnswerWriter::class);

        $this->applicationAnswersClearer = m::mock(ApplicationAnswersClearer::class);

        $this->modifiedAnswerUpdater = new ModifiedAnswerUpdater(
            $this->genericAnswerWriter,
            $this->applicationAnswersClearer
        );
    }

    public function testUpdateAnswerChanged(): void
    {
        $newAnswer = 'new_answer';

        $this->applicationAnswersClearer->shouldReceive('clearAfterApplicationStep')
            ->with($this->qaContext)
            ->once()
            ->andReturnNull();

        $this->genericAnswerWriter->shouldReceive('write')
            ->with($this->qaContext, $newAnswer)
            ->once()
            ->andReturnNull();

        $this->modifiedAnswerUpdater->update($this->qaContext, 'old_answer', $newAnswer);
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpUpdateOldAnswerNullOrAnswerNotChanged')]
    public function testUpdateOldAnswerNullOrAnswerNotChanged(mixed $oldAnswer): void
    {
        $newAnswer = 'answer';

        $this->genericAnswerWriter->shouldReceive('write')
            ->with($this->qaContext, $newAnswer)
            ->once()
            ->andReturnNull();

        $this->modifiedAnswerUpdater->update($this->qaContext, $oldAnswer, $newAnswer);
    }

    public static function dpUpdateOldAnswerNullOrAnswerNotChanged(): \Iterator
    {
        yield ['answer'];
        yield [null];
    }
}
