<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Domain\Command\Bus\Ebsr;

use Dvsa\Olcs\Api\Domain\Command\Bus\Ebsr\ProcessRequestMap;

/**
 * Process request map Test
 *
 * @author Ian Lindsay <ian@hemera-business-services.co.uk>
 */
final class ProcessRequestMapTest extends \PHPUnit\Framework\TestCase
{
    public function testStructure(): void
    {
        $id = 1;
        $user = 2;
        $scale = 'small';
        $licence = 'licence';
        $regNo = '123/45678';

        $command = ProcessRequestMap::create(
            [
                'id' => $id,
                'user' => $user,
                'scale' => $scale,
                'licence' => $licence,
                'regNo' => $regNo
            ]
        );

        $this->assertSame($id, $command->getId());
        $this->assertSame($user, $command->getUser());
        $this->assertSame($scale, $command->getScale());
        $this->assertSame($licence, $command->getLicence());
        $this->assertSame($regNo, $command->getRegNo());
    }
}
