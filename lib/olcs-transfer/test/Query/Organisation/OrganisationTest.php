<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Transfer\Query\Organisation;

use Dvsa\Olcs\Transfer\Query\Organisation\Organisation;

/**
 * Organisation test
 */
final class OrganisationTest extends \PHPUnit\Framework\TestCase
{
    public function testStructure(): void
    {
        $command = Organisation::create(['id' => 111, 'foo' => 'bar']);

        $this->assertSame(111, $command->getId());
    }
}
