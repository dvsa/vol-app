<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Entity\System;

use Dvsa\Olcs\Api\Domain\Util\DateTime\DateTime;
use Dvsa\Olcs\Api\Entity\System\PublicHoliday as Entity;
use Dvsa\OlcsTest\Api\Entity\Abstracts\EntityTester;

#[\PHPUnit\Framework\Attributes\CoversClass(\Dvsa\Olcs\Api\Entity\System\PublicHoliday::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\Dvsa\Olcs\Api\Entity\System\AbstractPublicHoliday::class)]
final class PublicHolidayEntityTest extends EntityTester
{
    protected $entityClass = Entity::class;

    public function testCreate(): void
    {
        $expectDate = new DateTime();
        $isEngland = 'Y';
        $isWales = 'N';
        $isScotland = 'Y';
        $isNi = 'Y';

        $entity = new Entity($expectDate, $isEngland, $isWales, $isScotland, $isNi);

        $this->assertSame($expectDate, $entity->getPublicHolidayDate());
        $this->assertSame('Y', $entity->getIsEngland());
        $this->assertSame('N', $entity->getIsWales());
        $this->assertSame('Y', $entity->getIsScotland());
        $this->assertSame('Y', $entity->getIsNi());
    }
}
