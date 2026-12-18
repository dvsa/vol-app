<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Service\Qa;

use Dvsa\Olcs\Api\Domain\Exception\ForbiddenException;
use Dvsa\Olcs\Api\Domain\Repository\ApplicationStep as ApplicationStepRepo;
use Dvsa\Olcs\Api\Entity\Generic\ApplicationPath;
use Dvsa\Olcs\Api\Entity\Generic\ApplicationStep;
use Dvsa\Olcs\Api\Service\Qa\QaContext;
use Dvsa\Olcs\Api\Service\Qa\QaContextFactory;
use Dvsa\Olcs\Api\Service\Qa\QaContextGenerator;
use Dvsa\Olcs\Api\Service\Qa\QaEntityInterface;
use Dvsa\Olcs\Api\Service\Qa\QaEntityProvider;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;

/**
 * QaContextGeneratorTest
 *
 * @author Jonathan Thomas <jonathan@opalise.co.uk>
 */
final class QaContextGeneratorTest extends MockeryTestCase
{
    private string $slug = 'removals-eligibility';

    private int $irhpApplicationId = 77;

    private int $irhpPermitApplicationId = 123;

    private QaEntityInterface&m\MockInterface $qaEntity;

    private ApplicationStepRepo&m\MockInterface $applicationStepRepo;

    private QaContextFactory&m\MockInterface $qaContextFactory;

    private QaContextGenerator $qaContextGenerator;

    #[\Override]
    public function setUp(): void
    {
        $this->qaEntity = m::mock(QaEntityInterface::class);

        $this->applicationStepRepo = m::mock(ApplicationStepRepo::class);

        $qaEntityProvider = m::mock(QaEntityProvider::class);
        $qaEntityProvider->expects('get')
            ->with($this->irhpApplicationId, $this->irhpPermitApplicationId)
            ->andReturn($this->qaEntity);

        $this->qaContextFactory = m::mock(QaContextFactory::class);

        $this->qaContextGenerator = new QaContextGenerator(
            $this->applicationStepRepo,
            $qaEntityProvider,
            $this->qaContextFactory
        );
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpTestGenerate')]
    public function testGenerate(bool $hasPreviousApplicationStep, mixed $qaEntityAnswer): void
    {
        $previousApplicationStep = $hasPreviousApplicationStep ? m::mock(ApplicationStep::class) : null;

        $applicationPathId = 44;

        $applicationPath = m::mock(ApplicationPath::class);
        $applicationPath->expects('getId')->withNoArgs()
            ->andReturn($applicationPathId);

        $this->qaEntity->expects('isApplicationPathEnabled')
            ->withNoArgs()
            ->andReturnTrue();
        $this->qaEntity->expects('isNotYetSubmitted')
            ->withNoArgs()
            ->andReturnTrue();
        $this->qaEntity->shouldReceive('getAnswer')
            ->with($previousApplicationStep)
            ->andReturn($qaEntityAnswer);
        $this->qaEntity->expects('getActiveApplicationPath')
            ->withNoArgs()
            ->andReturn($applicationPath);

        $applicationStep = m::mock(ApplicationStep::class);
        $applicationStep->expects('getPreviousApplicationStep')
            ->withNoArgs()
            ->andReturn($previousApplicationStep);

        $this->applicationStepRepo->expects('fetchByApplicationPathIdAndSlug')
            ->with($applicationPathId, $this->slug)
            ->andReturn($applicationStep);

        $qaContext = m::mock(QaContext::class);

        $this->qaContextFactory->expects('create')
            ->with($applicationStep, $this->qaEntity)
            ->andReturn($qaContext);

        $returnedQaContext = $this->qaContextGenerator->generate(
            $this->irhpApplicationId,
            $this->irhpPermitApplicationId,
            $this->slug
        );

        $this->assertSame($qaContext, $returnedQaContext);
    }

    public static function dpTestGenerate(): \Iterator
    {
        yield [false, null];
        yield [true, '128'];
    }

    public function testExceptionOnApplicationPathNotEnabled(): void
    {
        $this->expectException(ForbiddenException::class);
        $this->expectExceptionMessage(QaContextGenerator::ERR_QA_NOT_SUPPORTED);

        $this->qaEntity->expects('isApplicationPathEnabled')
            ->withNoArgs()
            ->andReturnFalse();

        $this->qaContextGenerator->generate($this->irhpApplicationId, $this->irhpPermitApplicationId, $this->slug);
    }

    public function testExceptionOnAlreadySubmitted(): void
    {
        $this->expectException(ForbiddenException::class);
        $this->expectExceptionMessage(QaContextGenerator::ERR_ALREADY_SUBMITTED);

        $this->qaEntity->expects('isApplicationPathEnabled')
            ->withNoArgs()
            ->andReturnTrue();
        $this->qaEntity->expects('isNotYetSubmitted')
            ->withNoArgs()
            ->andReturnFalse();

        $this->qaContextGenerator->generate($this->irhpApplicationId, $this->irhpPermitApplicationId, $this->slug);
    }

    public function testExceptionOnNotAccessible(): void
    {
        $this->expectException(ForbiddenException::class);
        $this->expectExceptionMessage(QaContextGenerator::ERR_NOT_ACCESSIBLE);

        $applicationPathId = 44;

        $applicationPath = m::mock(ApplicationPath::class);
        $applicationPath->expects('getId')->withNoArgs()
            ->andReturn($applicationPathId);

        $previousApplicationStep = m::mock(ApplicationStep::class);

        $this->qaEntity->expects('isApplicationPathEnabled')
            ->withNoArgs()
            ->andReturnTrue();
        $this->qaEntity->expects('isNotYetSubmitted')
            ->withNoArgs()
            ->andReturnTrue();
        $this->qaEntity->expects('getAnswer')
            ->with($previousApplicationStep)
            ->andReturn(null);
        $this->qaEntity->expects('getActiveApplicationPath')
            ->withNoArgs()
            ->andReturn($applicationPath);

        $applicationStep = m::mock(ApplicationStep::class);
        $applicationStep->expects('getPreviousApplicationStep')
            ->withNoArgs()
            ->andReturn($previousApplicationStep);

        $this->applicationStepRepo->expects('fetchByApplicationPathIdAndSlug')
            ->with($applicationPathId, $this->slug)
            ->andReturn($applicationStep);

        $this->qaContextGenerator->generate($this->irhpApplicationId, $this->irhpPermitApplicationId, $this->slug);
    }
}
