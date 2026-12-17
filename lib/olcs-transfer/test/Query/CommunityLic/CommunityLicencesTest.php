<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Transfer\Query\CommunityLic;

use Dvsa\Olcs\Transfer\Query\CommunityLic\CommunityLicences;

/**
 *  Community licences test
 */
final class CommunityLicencesTest extends \PHPUnit\Framework\TestCase
{
    public function testStructure(): void
    {
        $query = CommunityLicences::create(
            [
                'sort' => 'id',
                'order' => 'ASC',
                'statuses' => 'foo',
                'licence' => 1
            ]
        );
        $this->assertSame(1, $query->getLicence());
        $this->assertSame('foo', $query->getStatuses());
        $this->assertSame('ASC', $query->getOrder());
        $this->assertSame('id', $query->getSort());
    }
}
