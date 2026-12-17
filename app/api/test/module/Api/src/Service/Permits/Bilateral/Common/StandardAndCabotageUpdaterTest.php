<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Service\Permits\Bilateral\Common;

use Dvsa\Olcs\Api\Service\Permits\Bilateral\Common\ModifiedAnswerUpdater;
use Dvsa\Olcs\Api\Service\Permits\Bilateral\Common\StandardAndCabotageUpdater;
use Dvsa\Olcs\Api\Service\Qa\QaContext;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Dvsa\Olcs\Api\Entity\Permits\IrhpPermitApplication;

/**
 * StandardAndCabotageUpdaterTest
 *
 * @author Jonathan Thomas <jonathan@opalise.co.uk>
 */
final class StandardAndCabotageUpdaterTest extends MockeryTestCase
{
    public function testUpdate(): void
    {
        $oldCabotage = 'old_cabotage_selection';
        $newCabotage = 'new_cabotage_selection';

        $qaContext = m::mock(QaContext::class);
        $qaEntity = m::mock(IrhpPermitApplication::class);
        $qaContext->expects('getQaEntity')->withNoArgs()->andReturn($qaEntity);
        $qaEntity->expects('getBilateralCabotageSelection')
            ->withNoArgs()
            ->andReturn($oldCabotage);

        $modifiedAnswerUpdater = m::mock(ModifiedAnswerUpdater::class);
        $modifiedAnswerUpdater->shouldReceive('update')
            ->with($qaContext, $oldCabotage, $newCabotage)
            ->once()
            ->andReturnNull();

        $permitUsageUpdater = new StandardAndCabotageUpdater($modifiedAnswerUpdater);
        $permitUsageUpdater->update($qaContext, $newCabotage);
    }
}
