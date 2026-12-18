<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\CompaniesHouse\Service;

use Dvsa\Olcs\CompaniesHouse\Service\Client;
use Dvsa\Olcs\CompaniesHouse\Service\DisqualificationLookup;
use Dvsa\Olcs\CompaniesHouse\Service\Exception\RateLimitException;
use Dvsa\Olcs\CompaniesHouse\Service\Exception\ServiceException;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;

#[\PHPUnit\Framework\Attributes\CoversClass(DisqualificationLookup::class)]
final class DisqualificationLookupTest extends MockeryTestCase
{
    private const array RECORD = [
        'title' => 'Mr',
        'forename' => 'Jordan',
        'other_forenames' => 'Lee',
        'surname' => 'SMITHSON',
        'date_of_birth' => '1985-03-14',
        'disqualifications' => [
            [
                'disqualified_from' => '2025-10-21',
                'disqualified_until' => '2036-10-20',
                'disqualification_type' => 'court-order',
                'case_identifier' => 'CV-2025-000001',
                'company_names' => ['EXAMPLE HAULAGE LIMITED'],
                'court_name' => 'Example County Court',
                'reason' => [
                    'act' => 'company-directors-disqualification-act-1986',
                    'section' => '6',
                    'description_identifier' => 'court-to-disqualify-unfit-directors-of-insolvent-companies',
                ],
                'address' => ['postal_code' => 'AB1 2CD'],
            ],
        ],
    ];

    private DisqualificationLookup $sut;

    private Client&m\MockInterface $client;

    #[\Override]
    public function setUp(): void
    {
        $this->client = m::mock(Client::class);
        $this->sut = new DisqualificationLookup($this->client);
    }

    public function testMatchesOnNameAndMonthOfBirth(): void
    {
        $this->client->shouldReceive('searchDisqualifiedOfficers')->with('Jordan Lee Smithson')->once()->andReturn(
            [
                $this->item('Jordan SMITHSON', '1985-04-14T00:00:00', 'wrong-month'),
                $this->item('Jordana SMITHSON', '1985-03-14T00:00:00', 'wrong-forename'),
                $this->item('Jordan Lee SMITHSON-JONES', '1985-03-14T00:00:00', 'wrong-surname'),
                ['title' => 'JORDAN SMITHSON LIMITED', 'links' => ['self' => '/disqualified-officers/corporate/x']],
                $this->item('Jordan Lee SMITHSON', '1985-03-14T00:00:00', 'aB1_cD2-e'),
            ]
        );
        $this->client->shouldReceive('getNaturalDisqualification')->with('aB1_cD2-e')->once()->andReturn(self::RECORD);

        $this->assertSame(
            [
                'matches' => [
                    [
                        'name' => 'Mr Jordan Lee SMITHSON',
                        'birthDate' => '1985-03-14',
                        'birthDateMatches' => false,
                        'detailsAvailable' => true,
                        'disqualifications' => [
                            [
                                'startDate' => '2025-10-21',
                                'endDate' => '2036-10-20',
                                'periodMonths' => 132,
                                'type' => 'court-order',
                                'caseIdentifier' => 'CV-2025-000001',
                                'companyNames' => ['EXAMPLE HAULAGE LIMITED'],
                                'courtName' => 'Example County Court',
                                'act' => 'company-directors-disqualification-act-1986',
                                'section' => '6',
                                'reason' => 'court-to-disqualify-unfit-directors-of-insolvent-companies',
                            ],
                        ],
                    ],
                ],
                'more' => false,
            ],
            $this->sut->find('Jordan Lee', 'Smithson', new \DateTime('1985-03-01'))
        );
    }

    public function testFullDateOfBirthMatchIsFlagged(): void
    {
        $this->client->expects('searchDisqualifiedOfficers')->with('Jordan SMITHSON')->andReturn(
            [$this->item('Jordan Lee SMITHSON', '1985-03-14T00:00:00', 'aB1_cD2-e')]
        );
        $this->client->expects('getNaturalDisqualification')->with('aB1_cD2-e')->andReturn(self::RECORD);

        $found = $this->sut->find('Jordan', 'SMITHSON', new \DateTime('1985-03-14'));

        $this->assertTrue($found['matches'][0]['birthDateMatches']);
    }

    public function testNameAloneIsUsedWithoutADateOfBirth(): void
    {
        $this->client->expects('searchDisqualifiedOfficers')->with('Jordan Smithson')->andReturn(
            [$this->item('Jordan Lee SMITHSON', '1970-01-01T00:00:00', 'aB1_cD2-e')]
        );
        $this->client->shouldReceive('getNaturalDisqualification')->with('aB1_cD2-e')->once()->andReturn(self::RECORD);

        $this->assertCount(1, $this->sut->find('Jordan', 'Smithson', null)['matches']);
    }

    public function testARegisterEntryWithoutADateOfBirthIsStillAMatch(): void
    {
        $record = self::RECORD;
        unset($record['date_of_birth']);

        $this->client->expects('searchDisqualifiedOfficers')->with('Jordan Smithson')->andReturn(
            [$this->item('Jordan SMITHSON', null, 'aB1_cD2-e')]
        );
        $this->client->shouldReceive('getNaturalDisqualification')->with('aB1_cD2-e')->once()->andReturn($record);

        $match = $this->sut->find('Jordan', 'Smithson', new \DateTime('1985-03-14'))['matches'][0];

        $this->assertNull($match['birthDate']);
        $this->assertFalse($match['birthDateMatches']);
    }

    public function testNamesWithAccentsMatchWhateverTheirCase(): void
    {
        $this->client->expects('searchDisqualifiedOfficers')->with('JOSÉ González')->andReturn(
            [$this->item('José  GONZÁLEZ', '1985-03-14T00:00:00', 'aB1_cD2-e')]
        );
        $this->client->shouldReceive('getNaturalDisqualification')->with('aB1_cD2-e')->once()->andReturn(self::RECORD);

        $this->assertCount(1, $this->sut->find('JOSÉ', 'González', null)['matches']);
    }

    public function testARecordCompaniesHouseWillNotReturnIsStillAMatch(): void
    {
        $this->client->expects('searchDisqualifiedOfficers')->with('Jordan Smithson')->andReturn(
            [$this->item('Jordan  Lee SMITHSON', '1985-03-14T00:00:00', 'aB1_cD2-e')]
        );
        $this->client->expects('getNaturalDisqualification')->with('aB1_cD2-e')
            ->andThrow(new ServiceException('Error response (500) Unable to process the request.'));

        $this->assertSame(
            [
                'matches' => [
                    [
                        'name' => 'Jordan Lee SMITHSON',
                        'birthDate' => '1985-03-14',
                        'birthDateMatches' => true,
                        'detailsAvailable' => false,
                        'disqualifications' => [],
                    ],
                ],
                'more' => false,
            ],
            $this->sut->find('Jordan', 'Smithson', new \DateTime('1985-03-14'))
        );
    }

    public function testNoMoreThanFiveRecordsAreFetched(): void
    {
        $this->client->expects('searchDisqualifiedOfficers')->with('Jordan Smithson')->andReturn(
            array_fill(0, 8, $this->item('Jordan SMITHSON', '1985-03-14T00:00:00', 'aB1_cD2-e'))
        );
        $this->client->shouldReceive('getNaturalDisqualification')
            ->with('aB1_cD2-e')->times(5)->andReturn(self::RECORD);

        $found = $this->sut->find('Jordan', 'Smithson', null);

        $this->assertCount(5, $found['matches']);
        $this->assertTrue($found['more']);
    }

    public function testExactlyFiveMatchesAreNotReportedAsMore(): void
    {
        $this->client->expects('searchDisqualifiedOfficers')->with('Jordan Smithson')->andReturn(
            array_fill(0, 5, $this->item('Jordan SMITHSON', '1985-03-14T00:00:00', 'aB1_cD2-e'))
        );
        $this->client->shouldReceive('getNaturalDisqualification')
            ->with('aB1_cD2-e')->times(5)->andReturn(self::RECORD);

        $this->assertFalse($this->sut->find('Jordan', 'Smithson', null)['more']);
    }

    public function testNoResults(): void
    {
        $this->client->expects('searchDisqualifiedOfficers')->with('Jordan Smithson')->andReturn([]);
        $this->client->shouldReceive('getNaturalDisqualification')->never();

        $this->assertSame(['matches' => [], 'more' => false], $this->sut->find('Jordan', 'Smithson', null));
    }

    public function testBlankNamesNeverMatch(): void
    {
        $this->client->expects('searchDisqualifiedOfficers')->with('Smithson')->andReturn(
            [$this->item('Jordan SMITHSON', '1985-03-14T00:00:00', 'aB1_cD2-e')]
        );
        $this->client->shouldReceive('getNaturalDisqualification')->never();

        $this->assertSame([], $this->sut->find('', 'Smithson', null)['matches']);
    }

    public function testOpenEndedDisqualificationHasNoPeriod(): void
    {
        $record = self::RECORD;
        unset($record['disqualifications'][0]['disqualified_until']);

        $this->client->expects('searchDisqualifiedOfficers')->with('Jordan Smithson')->andReturn(
            [$this->item('Jordan SMITHSON', '1985-03-14T00:00:00', 'aB1_cD2-e')]
        );
        $this->client->expects('getNaturalDisqualification')->with('aB1_cD2-e')->andReturn($record);

        $disqualification = $this->sut->find('Jordan', 'Smithson', null)['matches'][0]['disqualifications'][0];

        $this->assertNull($disqualification['endDate']);
        $this->assertNull($disqualification['periodMonths']);
    }

    public function testAFailedSearchIsNotSwallowed(): void
    {
        $this->client->expects('searchDisqualifiedOfficers')
            ->with('Jordan Smithson')->andThrow(new ServiceException('down'));

        $this->expectException(ServiceException::class);

        $this->sut->find('Jordan', 'Smithson', null);
    }

    public function testTheRateLimitIsNotMistakenForAMissingRecord(): void
    {
        $this->client->expects('searchDisqualifiedOfficers')->with('Jordan Smithson')->andReturn(
            [$this->item('Jordan SMITHSON', '1985-03-14T00:00:00', 'aB1_cD2-e')]
        );
        $this->client->expects('getNaturalDisqualification')
            ->with('aB1_cD2-e')->andThrow(new RateLimitException('slow down'));

        $this->expectException(RateLimitException::class);

        $this->sut->find('Jordan', 'Smithson', null);
    }

    private function item(string $title, ?string $birthDate, string $id): array
    {
        return array_filter(
            [
                'title' => $title,
                'date_of_birth' => $birthDate,
                'links' => ['self' => '/disqualified-officers/natural/' . $id],
            ]
        );
    }
}
