<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Transfer\Command\TranslationKeyText;

use Dvsa\Olcs\Transfer\Command\TranslationKeyText\Delete;

/**
 * Delete test
 */
final class DeleteTest extends \PHPUnit\Framework\TestCase
{
    public function testStructure(): void
    {
        $data = [
            'id' => 'STRID'
        ];

        $command = Delete::create($data);

        $this->assertEquals($data['id'], $command->getId());
    }
}
