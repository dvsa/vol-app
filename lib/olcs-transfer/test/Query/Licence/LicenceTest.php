<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Transfer\Query\Licence;

use Dvsa\Olcs\Transfer\Query\Licence\Licence;

/**
 * Licence test
 */
final class LicenceTest extends \PHPUnit\Framework\TestCase
{
    public function testStructure(): void
    {
        $command = Licence::create(['id' => 111, 'foo' => 'bar']);

        $this->assertSame(111, $command->getId());
    }
}
