<?php

declare(strict_types=1);

/**
 * Application Utility test
 *
 * @author Rob Caiger <rob@clocal.co.uk>
 */

namespace OlcsTest\Service\Utility;

use Common\RefData;
use Olcs\Service\Utility\ApplicationUtility;

/**
 * Application Utility Test
 *
 * @author Rob Caiger <rob@clocal.co.uk>
 */
final class ApplicationUtilityTest extends \PHPUnit\Framework\TestCase
{
    private ApplicationUtility $sut;

    public function setUp(): void
    {
        $this->sut = new ApplicationUtility();
    }

    public function testAlterCreateApplicationData(): void
    {
        $data = [
            'foo' => 'bar',
            'status' => 'foo'
        ];

        $expectedData = [
            'foo' => 'bar',
            'status' => RefData::APPLICATION_STATUS_UNDER_CONSIDERATION
        ];

        $this->assertSame($expectedData, $this->sut->alterCreateApplicationData($data));
    }
}
