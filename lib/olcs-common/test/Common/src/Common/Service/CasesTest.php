<?php

declare(strict_types=1);

namespace CommonTest\Service;

use Common\Service\Cases;

/**
 * Class CasesTest
 * @package CommonTest\Service
 */
final class CasesTest extends \PHPUnit\Framework\TestCase
{
    public function testCreateNrCase(): array
    {
        $case = 29;

        $data = [
            'case' => $case
        ];

        $sut = new Cases();
        $result = $sut->createNrCase($data);

        $this->assertIsArray($result);
        $this->assertSame($case, $result['case']);

        $this->assertSame(Cases::NR_CATEGORY_DEFAULT, $result['erruCaseType']);
        $this->assertSame(Cases::CASE_CATEGORY_NR, $result['caseType']);
        $this->assertSame(Cases::NR_DEFAULT_INFRINGEMENT_CATEGORY, $result['seriousInfringements'][0]['siCategory']);

        return $result;
    }
}
