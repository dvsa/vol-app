<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Transfer\Command\Licence;

use Dvsa\Olcs\Transfer\Command\Licence\Overview;

/**
 * Overview test
 */
final class OverviewTest extends \PHPUnit\Framework\TestCase
{
    public function testStructure(): void
    {
        $data = [
            'id' => 111,
            'version' => 222,
            'leadTcArea' => 'B',
            'reviewDate' => '2015-06-10',
            'expiryDate' => '2016-01-02',
            'translateToWelsh' => 'Y',
        ];

        $command = Overview::create($data);

        $this->assertSame(111, $command->getId());
        $this->assertSame(222, $command->getVersion());
        $this->assertSame('B', $command->getLeadTcArea());
        $this->assertSame('2015-06-10', $command->getReviewDate());
        $this->assertSame('2016-01-02', $command->getExpiryDate());
        $this->assertSame('Y', $command->getTranslateToWelsh());
    }
}
