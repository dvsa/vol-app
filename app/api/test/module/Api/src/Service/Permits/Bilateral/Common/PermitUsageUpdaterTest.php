<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Service\Permits\Bilateral\Common;

use Dvsa\Olcs\Api\Service\Permits\Bilateral\Common\ModifiedAnswerUpdater;
use Dvsa\Olcs\Api\Service\Permits\Bilateral\Common\PermitUsageUpdater;
use Dvsa\Olcs\Api\Service\Qa\QaContext;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Dvsa\Olcs\Api\Entity\Permits\IrhpPermitApplication;

/**
 * PermitUsageUpdaterTest
 *
 * @author Jonathan Thomas <jonathan@opalise.co.uk>
 */
final class PermitUsageUpdaterTest extends MockeryTestCase
{
    public function testUpdate(): void
    {
        $oldPermitUsage = 'old_permit_usage_selection';
        $newPermitUsage = 'new_permit_usage_selection';

        $qaContext = m::mock(QaContext::class);
        $qaEntity = m::mock(IrhpPermitApplication::class);
        $qaContext->expects('getQaEntity')->withNoArgs()->andReturn($qaEntity);
        $qaEntity->expects('getBilateralPermitUsageSelection')
            ->withNoArgs()
            ->andReturn($oldPermitUsage);

        $modifiedAnswerUpdater = m::mock(ModifiedAnswerUpdater::class);
        $modifiedAnswerUpdater->shouldReceive('update')
            ->with($qaContext, $oldPermitUsage, $newPermitUsage)
            ->once()
            ->andReturnNull();

        $permitUsageUpdater = new PermitUsageUpdater($modifiedAnswerUpdater);
        $permitUsageUpdater->update($qaContext, $newPermitUsage);
    }
}
