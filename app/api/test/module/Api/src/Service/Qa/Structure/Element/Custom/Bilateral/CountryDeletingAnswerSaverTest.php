<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Service\Qa\Structure\Element\Custom\Bilateral;

use Dvsa\Olcs\Api\Entity\Generic\ApplicationStep;
use Dvsa\Olcs\Api\Service\Qa\AnswerSaver\GenericAnswerWriter;
use Dvsa\Olcs\Api\Service\Qa\QaContext;
use Dvsa\Olcs\Api\Service\Qa\Structure\Element\Custom\Bilateral\ClientReturnCodeHandler;
use Dvsa\Olcs\Api\Service\Qa\Structure\Element\Custom\Bilateral\CountryDeletingAnswerSaver;
use Dvsa\Olcs\Api\Service\Qa\Structure\Element\GenericAnswerFetcher;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;

/**
 * CountryDeletingAnswerSaverTest
 *
 * @author Jonathan Thomas <jonathan@opalise.co.uk>
 */
final class CountryDeletingAnswerSaverTest extends MockeryTestCase
{
    public const string YES_VALUE = 'yes_value';

    public const array POST_DATA = [
        'key1' => 'value1',
        'key2' => 'value2',
    ];

    private ApplicationStep&m\MockInterface $applicationStep;

    private QaContext&m\MockInterface $qaContext;

    private GenericAnswerFetcher&m\MockInterface $genericAnswerFetcher;

    private GenericAnswerWriter&m\MockInterface $genericAnswerWriter;

    private ClientReturnCodeHandler&m\MockInterface $clientReturnCodeHandler;

    private CountryDeletingAnswerSaver $countryDeletingAnswerSaver;

    #[\Override]
    public function setUp(): void
    {
        $this->applicationStep = m::mock(ApplicationStep::class);

        $this->qaContext = m::mock(QaContext::class);
        $this->qaContext->expects('getApplicationStepEntity')
            ->withNoArgs()
            ->andReturn($this->applicationStep);

        $this->genericAnswerFetcher = m::mock(GenericAnswerFetcher::class);

        $this->genericAnswerWriter = m::mock(GenericAnswerWriter::class);

        $this->clientReturnCodeHandler = m::mock(ClientReturnCodeHandler::class);

        $this->countryDeletingAnswerSaver = new CountryDeletingAnswerSaver(
            $this->genericAnswerFetcher,
            $this->genericAnswerWriter,
            $this->clientReturnCodeHandler
        );
    }

    public function testSaveAnswerIsYes(): void
    {
        $this->genericAnswerFetcher->expects('fetch')
            ->with($this->applicationStep, self::POST_DATA)
            ->andReturn('Y');

        $this->genericAnswerWriter->shouldReceive('write')
            ->with($this->qaContext, self::YES_VALUE)
            ->once()
            ->andReturnNull();

        $this->assertNull(
            $this->countryDeletingAnswerSaver->save($this->qaContext, self::POST_DATA, self::YES_VALUE)
        );
    }

    public function testSaveAnswerIsNotYes(): void
    {
        $clientReturnCode = 'RETURN_CODE';

        $this->genericAnswerFetcher->expects('fetch')
            ->with($this->applicationStep, self::POST_DATA)
            ->andReturn('N');

        $this->clientReturnCodeHandler->shouldReceive('handle')
            ->with($this->qaContext)
            ->once()
            ->andReturn($clientReturnCode);

        $this->assertSame(
            $clientReturnCode,
            $this->countryDeletingAnswerSaver->save($this->qaContext, self::POST_DATA, self::YES_VALUE)
        );
    }
}
