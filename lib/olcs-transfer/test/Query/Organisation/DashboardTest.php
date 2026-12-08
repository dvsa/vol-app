<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Transfer\Query\Organisation;

use Dvsa\Olcs\Transfer\Query\Organisation\Dashboard;

/**
 * Dashboard test
 */
final class DashboardTest extends \PHPUnit\Framework\TestCase
{
    public function testStructure(): void
    {
        $command = Dashboard::create(['id' => 111, 'foo' => 'bar']);

        $this->assertEquals(111, $command->getId());
    }
}
