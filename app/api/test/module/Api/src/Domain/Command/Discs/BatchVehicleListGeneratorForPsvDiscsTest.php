<?php

declare(strict_types=1);

/**
 * BatchVehicleListGeneratorForPsvDiscs Test
 *
 * @author Alex Peshkov <alex.peshkov@valtech.co.uk>
 */

namespace Dvsa\OlcsTest\Api\Domain\Command\Discs;

use Dvsa\Olcs\Api\Domain\Command\Discs\BatchVehicleListGeneratorForPsvDiscs;

/**
 * BatchVehicleListGeneratorForPsvDiscs Test
 *
 * @author Alex Peshkov <alex.peshkov@valtech.co.uk>
 */
final class BatchVehicleListGeneratorForPsvDiscsTest extends \PHPUnit\Framework\TestCase
{
    public function testStructure(): void
    {
        $command = BatchVehicleListGeneratorForPsvDiscs::create(
            [
                'bookmarks' => ['b1', 'b2'],
                'queries' => ['q1', 'q2'],
                'user' => 1
            ]
        );

        $this->assertSame(['b1', 'b2'], $command->getBookmarks());
        $this->assertSame(['q1', 'q2'], $command->getQueries());
        $this->assertSame(1, $command->getUser());
    }
}
