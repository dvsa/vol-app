<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Transfer\Query\TransportManagerApplication;

use Dvsa\Olcs\Transfer\Query\TransportManagerApplication\GetList;

/**
 * Get List Test
 */
final class GetListTest extends \PHPUnit\Framework\TestCase
{
    public function testStructure(): void
    {
        $query = GetList::create(
            [
                'user' => 11,
                'application' => 12,
                'transportManager' => 13,
                'appStatuses' => 14,
                'filterByOrgUser' => true,
            ]
        );

        $this->assertSame(11, $query->getUser());
        $this->assertSame(12, $query->getApplication());
        $this->assertSame(13, $query->getTransportManager());
        $this->assertSame(14, $query->getAppStatuses());
        $this->assertEquals(15, $query->getFilterByOrgUser());
    }
}
