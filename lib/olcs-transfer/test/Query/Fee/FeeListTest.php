<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Transfer\Query\Fee;

use Dvsa\Olcs\Transfer\Query\Fee\FeeList;

/**
 * Fee List Test
 */
final class FeeListTest extends \PHPUnit\Framework\TestCase
{
    public function testStructure(): void
    {
        $query = FeeList::create(
            [
                'application' => 11,
                'licence' => 12,
                'task' => 13,
                'busReg' => 14,
                'irfoGvPermit' => 15,
                'isMiscellaneous' => 1,
                'status' => 'current',
                'ids' => [1, 2, 3],
                'page' => 1,
                'limit' => 10,
                'sort' => 'id',
                'order' => 'ASC',
            ]
        );

        $this->assertSame(11, $query->getApplication());
        $this->assertSame(12, $query->getLicence());
        $this->assertSame(13, $query->getTask());
        $this->assertSame(14, $query->getBusReg());
        $this->assertSame(15, $query->getIrfoGvPermit());
        $this->assertSame(1, $query->getIsMiscellaneous());
        $this->assertSame('current', $query->getStatus());
        $this->assertSame([1, 2, 3], $query->getIds());

        $this->assertSame(1, $query->getPage());
        $this->assertSame(10, $query->getLimit());
        $this->assertSame('id', $query->getSort());
        $this->assertSame('ASC', $query->getOrder());

        $query->setPage(2);
        $query->setLimit(25);
        $query->setSort('invoicedDate');
        $query->setOrder('DESC');

        $this->assertSame(2, $query->getPage());
        $this->assertSame(25, $query->getLimit());
        $this->assertSame('invoicedDate', $query->getSort());
        $this->assertSame('DESC', $query->getOrder());
    }
}
