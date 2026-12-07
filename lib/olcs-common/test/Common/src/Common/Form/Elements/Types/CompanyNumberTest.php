<?php

declare(strict_types=1);

namespace CommonTest\Form\Elements\Types;

use Common\Form\Elements\Types\CompanyNumber;

#[\PHPUnit\Framework\Attributes\CoversClass(CompanyNumber::class)]
final class CompanyNumberTest extends \PHPUnit\Framework\TestCase
{
    public function testCompanyNumberInputHasAccessibleName(): void
    {
        $element = new CompanyNumber();

        $this->assertSame(
            'application_your-business_business-details.data.company_number',
            $element->get('company_number')->getAttribute('aria-label')
        );
    }
}
