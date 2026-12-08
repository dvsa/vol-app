<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Service\Permits\AnswersSummary;

use Dvsa\Olcs\Api\Entity\Permits\IrhpApplication;
use Dvsa\Olcs\Api\Service\Permits\AnswersSummary\AnswersSummary;
use Dvsa\Olcs\Api\Service\Permits\AnswersSummary\AnswersSummaryFactory;
use Dvsa\Olcs\Api\Service\Permits\AnswersSummary\AnswersSummaryGenerator;
use Dvsa\Olcs\Api\Service\Permits\AnswersSummary\AnswersSummaryRowsAdderInterface;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Dvsa\Olcs\Api\Entity\Permits\IrhpPermitType;

/**
 * AnswersSummaryGeneratorTest
 *
 * @author Jonathan Thomas <jonathan@opalise.co.uk>
 */
final class AnswersSummaryGeneratorTest extends MockeryTestCase
{
    private IrhpApplication&m\MockInterface $irhpApplication;

    private AnswersSummary&m\MockInterface $answersSummary;

    private AnswersSummaryRowsAdderInterface&m\MockInterface $headerAnswersSummaryRowsAdder;

    private AnswersSummaryRowsAdderInterface&m\MockInterface $defaultAnswersSummaryRowsAdder;

    private AnswersSummaryGenerator $answersSummaryGenerator;

    private AnswersSummaryRowsAdderInterface&m\MockInterface $customRowsAdderForType2;

    #[\Override]
    public function setUp(): void
    {
        $this->irhpApplication = m::mock(IrhpApplication::class);

        $this->answersSummary = m::mock(AnswersSummary::class);

        $answersSummaryFactory = m::mock(AnswersSummaryFactory::class);
        $answersSummaryFactory->shouldReceive('create')
            ->withNoArgs()
            ->once()
            ->andReturn($this->answersSummary);

        $this->headerAnswersSummaryRowsAdder = m::mock(AnswersSummaryRowsAdderInterface::class);

        $this->defaultAnswersSummaryRowsAdder = m::mock(AnswersSummaryRowsAdderInterface::class);

        $this->answersSummaryGenerator = new AnswersSummaryGenerator(
            $answersSummaryFactory,
            $this->headerAnswersSummaryRowsAdder,
            $this->defaultAnswersSummaryRowsAdder
        );

        $this->customRowsAdderForType2 = m::mock(AnswersSummaryRowsAdderInterface::class);

        $this->answersSummaryGenerator->registerCustomRowsAdder(1, m::mock(AnswersSummaryRowsAdderInterface::class));
        $this->answersSummaryGenerator->registerCustomRowsAdder(2, $this->customRowsAdderForType2);
        $this->answersSummaryGenerator->registerCustomRowsAdder(3, m::mock(AnswersSummaryRowsAdderInterface::class));
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpSnapshot')]
    public function testGenerateWithDefaultRowsAdder(mixed $isSnapshot): void
    {
        $irhpPermitType = m::mock(IrhpPermitType::class);
        $this->irhpApplication->expects('getIrhpPermitType')->withNoArgs()->andReturn($irhpPermitType);
        $irhpPermitType->expects('getId')
            ->withNoArgs()
            ->andReturn(4);

        $this->headerAnswersSummaryRowsAdder->shouldReceive('addRows')
            ->with($this->answersSummary, $this->irhpApplication, $isSnapshot)
            ->once()
            ->globally()
            ->ordered()
            ->andReturnNull();

        $this->defaultAnswersSummaryRowsAdder->shouldReceive('addRows')
            ->with($this->answersSummary, $this->irhpApplication, $isSnapshot)
            ->once()
            ->globally()
            ->ordered()
            ->andReturnNull();

        $this->assertSame(
            $this->answersSummary,
            $this->answersSummaryGenerator->generate($this->irhpApplication, $isSnapshot)
        );
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpSnapshot')]
    public function testGenerateWithCustomRowsAdder(mixed $isSnapshot): void
    {
        $irhpPermitType = m::mock(IrhpPermitType::class);
        $this->irhpApplication->expects('getIrhpPermitType')->withNoArgs()->andReturn($irhpPermitType);
        $irhpPermitType->expects('getId')
            ->withNoArgs()
            ->andReturn(2);

        $this->headerAnswersSummaryRowsAdder->shouldReceive('addRows')
            ->with($this->answersSummary, $this->irhpApplication, $isSnapshot)
            ->once()
            ->globally()
            ->ordered()
            ->andReturnNull();

        $this->customRowsAdderForType2->shouldReceive('addRows')
            ->with($this->answersSummary, $this->irhpApplication, $isSnapshot)
            ->once()
            ->globally()
            ->ordered()
            ->andReturnNull();

        $this->assertSame(
            $this->answersSummary,
            $this->answersSummaryGenerator->generate($this->irhpApplication, $isSnapshot)
        );
    }

    public static function dpSnapshot(): \Iterator
    {
        yield [true];
        yield [false];
    }
}
