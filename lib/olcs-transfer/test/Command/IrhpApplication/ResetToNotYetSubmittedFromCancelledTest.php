<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Transfer\Command\IrhpApplication;

use Dvsa\Olcs\Transfer\Command\IrhpApplication\ResetToNotYetSubmittedFromCancelled;

/**
 * ResetToNotYetSubmittedFromCancelledTest
 */
final class ResetToNotYetSubmittedFromCancelledTest extends \PHPUnit\Framework\TestCase
{
    public function testStructure(): void
    {
        $id = 127;

        $data = ['id' => $id];

        $command = ResetToNotYetSubmittedFromCancelled::create($data);

        $this->assertEquals($id, $command->getId());
    }
}
