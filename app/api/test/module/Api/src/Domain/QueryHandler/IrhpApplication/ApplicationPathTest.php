<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Domain\QueryHandler\IrhpApplication;

use DateTime;
use Dvsa\Olcs\Api\Domain\QueryHandler\IrhpApplication\ApplicationPath;
use Dvsa\Olcs\Api\Domain\Repository\IrhpApplication as IrhpApplicationRepo;
use Dvsa\Olcs\Api\Entity\Permits\IrhpApplication as IrhpApplicationEntity;
use Dvsa\Olcs\Api\Entity\Generic\ApplicationPath as ApplicationPathEntity;
use Dvsa\Olcs\Api\Entity\Generic\ApplicationStep as ApplicationStepEntity;
use Dvsa\Olcs\Api\Service\Qa\Element\FormFragment;
use Dvsa\Olcs\Transfer\Query\IrhpApplication\ApplicationPath as ApplicationPathQry;
use Dvsa\OlcsTest\Api\Domain\QueryHandler\QueryHandlerTestCase;
use Mockery as m;
use Dvsa\Olcs\Api\Service\Qa\Structure\FormFragmentGenerator;
use Doctrine\Common\Collections\ArrayCollection;

final class ApplicationPathTest extends QueryHandlerTestCase
{
    public function setUp(): void
    {
        $this->sut = new ApplicationPath();

        $this->mockRepo('IrhpApplication', IrhpApplicationRepo::class);

        $this->mockedSmServices = [
            'QaFormFragmentGenerator' => m::mock(FormFragmentGenerator::class),
        ];

        parent::setUp();
    }

    public function testHandleQuery(): void
    {
        $irhpApplicationId = 458;

        $query = ApplicationPathQry::create(
            [
                'id' => $irhpApplicationId,
            ]
        );

        $applicationStepEntity1 = m::mock(ApplicationStepEntity::class);
        $applicationStepEntity2 = m::mock(ApplicationStepEntity::class);
        $applicationStepEntity3 = m::mock(ApplicationStepEntity::class);

        $applicationStepEntities = [
            $applicationStepEntity1,
            $applicationStepEntity2,
            $applicationStepEntity3,
        ];

        $applicationPathEntity = m::mock(ApplicationPathEntity::class);
        $applicationSteps = m::mock(ArrayCollection::class);
        $applicationPathEntity->expects('getApplicationSteps')->withNoArgs()->andReturn($applicationSteps);
        $applicationSteps->expects('getValues')->withNoArgs()
            ->andReturn($applicationStepEntities);

        $irhpApplicationEntity = m::mock(IrhpApplicationEntity::class);
        $irhpApplicationEntity->expects('getActiveApplicationPath')->withNoArgs()
            ->andReturn($applicationPathEntity);

        $this->repoMap['IrhpApplication']->expects('fetchUsingId')
            ->with($query)
            ->andReturn($irhpApplicationEntity);

        $formFragment = m::mock(\Dvsa\Olcs\Api\Service\Qa\Structure\FormFragment::class);
        $formFragmentRepresentation = ['formFragmentRepresentation'];
        $formFragment->expects('getRepresentation')->withNoArgs()
            ->andReturn($formFragmentRepresentation);

        $this->mockedSmServices['QaFormFragmentGenerator']->shouldReceive('generate')
            ->with($applicationStepEntities, $irhpApplicationEntity)
            ->once()
            ->andReturn($formFragment);

        $this->assertSame(
            $formFragmentRepresentation,
            $this->sut->handleQuery($query)
        );
    }
}
