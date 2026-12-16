<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Transfer\Command\Bus;

use Dvsa\Olcs\Transfer\Command\Bus\CreateNoticePeriod;

/**
 * @see CreateNoticePeriod
 */
final class CreateNoticePeriodTest extends \PHPUnit\Framework\TestCase
{
    public function testStructure(): void
    {
        $noticeArea = 'notice area';
        $standardPeriod = 123;

        $data = [
            'noticeArea' => $noticeArea,
            'standardPeriod' => $standardPeriod,
        ];

        $command = CreateNoticePeriod::create($data);

        $this->assertSame($noticeArea, $command->getNoticeArea());
        $this->assertSame($standardPeriod, $command->getStandardPeriod());
    }
}
