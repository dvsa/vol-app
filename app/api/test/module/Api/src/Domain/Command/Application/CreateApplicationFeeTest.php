<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Domain\Command\Application;

use Dvsa\Olcs\Api\Domain\Command\Application\CreateApplicationFee;

/**
 * CreateApplicationFee test
 *
 * @author Alex Peshkov <alex.peshkov@valtech.co.uk>
 */
final class CreateApplicationFeeTest extends \PHPUnit\Framework\TestCase
{
    public function testStructure(): void
    {
        $command = CreateApplicationFee::create(
            [
                'feeTypeFeeType' => 'foo',
                'description' => 'bar',
                'optional' => true,
            ]
        );

        $this->assertSame('foo', $command->getFeeTypeFeeType());
        $this->assertSame('bar', $command->getDescription());
        $this->assertTrue($command->getOptional());
    }
}
