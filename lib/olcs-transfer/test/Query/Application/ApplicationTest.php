<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Transfer\Query\Application;

use Dvsa\Olcs\Transfer\Query\Application\Application;

/**
 * Application test
 */
final class ApplicationTest extends \PHPUnit\Framework\TestCase
{
    public function testStructure(): void
    {
        $command = Application::create(['id' => 111, 'foo' => 'bar', 'validateAppCompletion' => true]);

        $this->assertEquals(111, $command->getId());
        $this->assertTrue($command->getValidateAppCompletion());
    }
}
