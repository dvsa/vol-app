<?php

declare(strict_types=1);

namespace OlcsTest\Data\Mapper;

use Olcs\Data\Mapper\CompaniesHouseDisqualification;
use PHPUnit\Framework\TestCase;

#[\PHPUnit\Framework\Attributes\CoversClass(CompaniesHouseDisqualification::class)]
final class CompaniesHouseDisqualificationTest extends TestCase
{
    private const array DISQUALIFICATION = [
        'startDate' => '2025-10-21',
        'endDate' => '2036-10-20',
        'periodMonths' => 132,
        'type' => 'court-order',
        'caseIdentifier' => 'CV-2025-000001',
        'companyNames' => ['EXAMPLE HAULAGE LIMITED', 'EXAMPLE FREIGHT LTD'],
        'courtName' => 'Example County Court',
        'act' => 'company-directors-disqualification-act-1986',
        'section' => '6',
        'reason' => 'court-to-disqualify-unfit-directors-of-insolvent-companies',
    ];

    public function testFormValuesComeFromTheMatch(): void
    {
        $this->assertSame(
            [
                'notes' => "Mr Jordan Lee SMITHSON, born 14/03/1985 (full date of birth matches).\r\n"
                    . 'Disqualified 21/10/2025 to 20/10/2036 (court order). Case CV-2025-000001. '
                    . 'Example County Court. Companies: EXAMPLE HAULAGE LIMITED, EXAMPLE FREIGHT LTD. '
                    . 'Company directors disqualification act 1986, section 6.',
                'isDisqualified' => 'Y',
                'startDate' => '2025-10-21',
                'period' => '132',
            ],
            CompaniesHouseDisqualification::mapFromResult(
                ['result' => [$this->match(true, [self::DISQUALIFICATION])], 'more' => false]
            )
        );
    }

    public function testTheDisqualificationEndingLastIsUsed(): void
    {
        $earlier = ['startDate' => '2020-01-01', 'endDate' => '2030-01-01', 'periodMonths' => 120];
        $openEnded = ['startDate' => '2019-05-01', 'endDate' => null, 'periodMonths' => null];

        $formData = CompaniesHouseDisqualification::mapFromResult(
            [
                'result' => [
                    $this->match(false, [$earlier, self::DISQUALIFICATION]),
                    $this->match(false, [$openEnded]),
                ],
            ]
        );

        $this->assertSame('2019-05-01', $formData['startDate']);
        $this->assertSame('', $formData['period']);
        $this->assertStringContainsString('full date of birth not confirmed', $formData['notes']);
        $this->assertStringContainsString('Disqualified 01/05/2019 to date not given.', $formData['notes']);
    }

    public function testAPersonWhoseFullDateOfBirthMatchesIsPreferred(): void
    {
        $later = ['startDate' => '2024-01-01', 'endDate' => '2040-01-01', 'periodMonths' => 192];

        $formData = CompaniesHouseDisqualification::mapFromResult(
            ['result' => [$this->match(false, [$later]), $this->match(true, [self::DISQUALIFICATION])]]
        );

        $this->assertSame('2025-10-21', $formData['startDate']);
        $this->assertStringContainsString('Disqualified 01/01/2024 to 01/01/2040.', $formData['notes']);
    }

    public function testAMatchWithoutDetailsIsNotedButFillsNoDates(): void
    {
        $match = ['detailsAvailable' => false] + $this->match(true, []);

        $this->assertSame(
            [
                'notes' => "Mr Jordan Lee SMITHSON, born 14/03/1985 (full date of birth matches).\r\n"
                    . 'Companies House did not return the details of this disqualification.',
            ],
            CompaniesHouseDisqualification::mapFromResult(['result' => [$match], 'more' => false])
        );
    }

    public function testFurtherMatchesAreMentioned(): void
    {
        $formData = CompaniesHouseDisqualification::mapFromResult(
            ['result' => [$this->match(true, [self::DISQUALIFICATION])], 'more' => true]
        );

        $this->assertStringEndsWith(
            "\r\nCompanies House has more possible matches than are listed here.",
            $formData['notes']
        );
    }

    public function testAMissingDateOfBirthIsSaidSo(): void
    {
        $match = ['birthDate' => null] + $this->match(false, [self::DISQUALIFICATION]);

        $this->assertStringStartsWith(
            'Mr Jordan Lee SMITHSON, born date not given (full date of birth not confirmed).',
            CompaniesHouseDisqualification::mapFromResult(['result' => [$match]])['notes']
        );
    }

    private function match(bool $birthDateMatches, array $disqualifications): array
    {
        return [
            'name' => 'Mr Jordan Lee SMITHSON',
            'birthDate' => '1985-03-14',
            'birthDateMatches' => $birthDateMatches,
            'detailsAvailable' => true,
            'disqualifications' => $disqualifications,
        ];
    }
}
