<?php

declare(strict_types=1);

/**
 * Companies House CreateAlert command test
 *
 * @author Dan Eggleston <dan@stolenegg.com>
 */

namespace Dvsa\OlcsTest\Api\Domain\Command\CompaniesHouse;

use Dvsa\Olcs\Api\Domain\Command\CompaniesHouse\CreateAlert;

/**
 * Companies House CreateAlert command test
 *
 * @author Dan Eggleston <dan@stolenegg.com>
 */
final class CreateAlertTest extends \PHPUnit\Framework\TestCase
{
    public function testStructure(): void
    {
        $command = CreateAlert::create(
            [
                'companyNumber' => '01234567',
                'reasons' => [
                    'foo',
                    'bar',
                ]
            ]
        );

        $this->assertSame('01234567', $command->getCompanyNumber());
        $this->assertSame(['foo', 'bar'], $command->getReasons());
        $this->assertSame(
            [
                'companyNumber' => '01234567',
                'reasons' => [
                    'foo',
                    'bar',
                ],
            ],
            $command->getArrayCopy()
        );
    }
}
