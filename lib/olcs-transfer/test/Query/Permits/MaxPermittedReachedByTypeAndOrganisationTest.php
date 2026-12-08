<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Transfer\Query\Permits;

use Dvsa\Olcs\Transfer\Query\Permits\MaxPermittedReachedByTypeAndOrganisation;

/**
 * Max permitted reached by type and organisation test
 */
final class MaxPermittedReachedByTypeAndOrganisationTest extends \PHPUnit\Framework\TestCase
{
    public function testStructure(): void
    {
        $irhpPermitTypeId = 3;
        $organisationId = 88;

        $query = MaxPermittedReachedByTypeAndOrganisation::create(
            [
                'irhpPermitType' => $irhpPermitTypeId,
                'organisation' => $organisationId,
            ]
        );

        $this->assertSame($irhpPermitTypeId, $query->getIrhpPermitType());
        $this->assertSame($organisationId, $query->getOrganisation());
    }
}
