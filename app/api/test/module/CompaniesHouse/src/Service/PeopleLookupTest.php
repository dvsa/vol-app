<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\CompaniesHouse\Service;

use Dvsa\Olcs\CompaniesHouse\Service\Client;
use Dvsa\Olcs\CompaniesHouse\Service\Exception\RateLimitException;
use Dvsa\Olcs\CompaniesHouse\Service\Exception\ServiceException;
use Dvsa\Olcs\CompaniesHouse\Service\PeopleLookup;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;

#[\PHPUnit\Framework\Attributes\CoversClass(PeopleLookup::class)]
final class PeopleLookupTest extends MockeryTestCase
{
    private const string COMPANY_NO = '12345678';

    private const array DIRECTOR = [
        'name' => 'SMITHSON, Jordan Lee',
        'officer_role' => 'director',
        'date_of_birth' => ['month' => 3, 'year' => 1985],
        'former_names' => [['forenames' => 'Jo', 'surname' => 'SMYTH']],
        'links' => ['officer' => ['appointments' => '/officers/aB1_cD2-e/appointments']],
    ];

    private PeopleLookup $sut;

    private Client&m\MockInterface $client;

    #[\Override]
    public function setUp(): void
    {
        $this->client = m::mock(Client::class);
        $this->sut = new PeopleLookup($this->client);
    }

    public function testGetPeopleUsesTheListOnly(): void
    {
        $this->client->shouldReceive('getActiveOfficers')->with(self::COMPANY_NO)->once()->andReturn(
            [
                self::DIRECTOR,
                ['name' => 'RAHMAN, Ahmedur, Dr', 'officer_role' => 'llp-designated-member'],
                ['name' => 'HOLDINGS LIMITED', 'officer_role' => 'corporate-director'],
                ['name' => 'PEN, Paula', 'officer_role' => 'secretary'],
                ['name' => 'NO ROLE'],
            ]
        );
        $this->client->shouldReceive('getOfficerAppointments')->never();

        $this->assertSame(
            [
                [
                    'officerId' => 'aB1_cD2-e',
                    'name' => 'SMITHSON, Jordan Lee',
                    'role' => 'director',
                    'isCorporate' => false,
                    'title' => null,
                    'forename' => 'Jordan Lee',
                    'familyName' => 'SMITHSON',
                    'otherName' => 'Jo SMYTH',
                    'birthMonth' => 3,
                    'birthYear' => 1985,
                ],
                [
                    'officerId' => null,
                    'name' => 'RAHMAN, Ahmedur, Dr',
                    'role' => 'llp-designated-member',
                    'isCorporate' => false,
                    'title' => 'title_dr',
                    'forename' => 'Ahmedur',
                    'familyName' => 'RAHMAN',
                    'otherName' => '',
                    'birthMonth' => null,
                    'birthYear' => null,
                ],
                ['name' => 'HOLDINGS LIMITED', 'role' => 'corporate-director', 'isCorporate' => true],
            ],
            $this->sut->getPeople(self::COMPANY_NO)
        );
    }

    public function testGetPersonUsesAppointmentNameElements(): void
    {
        $this->client->shouldReceive('getActiveOfficers')->with(self::COMPANY_NO)->once()->andReturn(
            [
                ['name' => 'OTHER, Person', 'officer_role' => 'director'],
                self::DIRECTOR,
            ]
        );
        $this->client->shouldReceive('getOfficerAppointments')->with('aB1_cD2-e')->once()->andReturn(
            [
                'items' => [
                    ['appointed_to' => ['company_number' => '1']],
                    [
                        'name_elements' => [
                            'title' => 'Mr.',
                            'forename' => 'Jordan',
                            'other_forenames' => 'Lee',
                            'surname' => 'SMITHSON',
                        ],
                    ],
                ],
            ]
        );

        $this->assertSame(
            [
                'officerId' => 'aB1_cD2-e',
                'name' => 'SMITHSON, Jordan Lee',
                'role' => 'director',
                'isCorporate' => false,
                'title' => 'title_mr',
                'forename' => 'Jordan Lee',
                'familyName' => 'SMITHSON',
                'otherName' => 'Jo SMYTH',
                'birthMonth' => 3,
                'birthYear' => 1985,
            ],
            $this->sut->getPerson(self::COMPANY_NO, 'aB1_cD2-e')
        );
    }

    public function testGetPersonLeavesUnrecognisedTitleEmpty(): void
    {
        $this->client->shouldReceive('getActiveOfficers')->with('12345678')->once()->andReturn([self::DIRECTOR]);
        $this->client->shouldReceive('getOfficerAppointments')->with('aB1_cD2-e')->once()->andReturn(
            ['items' => [['name_elements' => ['title' => 'Lord', 'forename' => 'Jordan', 'surname' => 'SMITHSON']]]]
        );

        $person = $this->sut->getPerson(self::COMPANY_NO, 'aB1_cD2-e');

        $this->assertNull($person['title']);
        $this->assertSame('Jordan', $person['forename']);
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpAppointmentFailures')]
    public function testGetPersonFallsBackToTheListNameWhenAppointmentsFail(\Throwable $failure): void
    {
        $this->client->shouldReceive('getActiveOfficers')->with('12345678')->once()->andReturn([self::DIRECTOR]);
        $this->client->shouldReceive('getOfficerAppointments')->with('aB1_cD2-e')->once()->andThrow($failure);

        $person = $this->sut->getPerson(self::COMPANY_NO, 'aB1_cD2-e');

        $this->assertNull($person['title']);
        $this->assertSame('Jordan Lee', $person['forename']);
        $this->assertSame('SMITHSON', $person['familyName']);
    }

    public static function dpAppointmentFailures(): array
    {
        return [
            'rate limited' => [new RateLimitException('limit')],
            'service error' => [new ServiceException('down')],
            'timeout' => [new \Laminas\Http\Client\Adapter\Exception\TimeoutException('slow')],
        ];
    }

    public function testGetPersonFallsBackWhenAppointmentsHaveNoNameElements(): void
    {
        $this->client->shouldReceive('getActiveOfficers')->with('12345678')->once()->andReturn([self::DIRECTOR]);
        $this->client->shouldReceive('getOfficerAppointments')->with('aB1_cD2-e')->once()->andReturn(['items' => [[]]]);

        $this->assertSame('SMITHSON', $this->sut->getPerson(self::COMPANY_NO, 'aB1_cD2-e')['familyName']);
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpNotImportable')]
    public function testGetPersonReturnsNullForAnyoneNotImportable(array $officers): void
    {
        $this->client->shouldReceive('getActiveOfficers')->with('12345678')->once()->andReturn($officers);
        $this->client->shouldReceive('getOfficerAppointments')->never();

        $this->assertNull($this->sut->getPerson(self::COMPANY_NO, 'aB1_cD2-e'));
    }

    public static function dpNotImportable(): array
    {
        return [
            'not an officer of this company' => [[['name' => 'OTHER, Person', 'officer_role' => 'director']]],
            'secretary' => [[['officer_role' => 'secretary'] + self::DIRECTOR]],
            'corporate' => [[['officer_role' => 'corporate-director'] + self::DIRECTOR]],
            'link is not an officer link' => [
                [
                    ['links' => ['officer' => ['appointments' => '/officers/../aB1_cD2-e/appointments']]]
                    + self::DIRECTOR,
                ],
            ],
        ];
    }

    public function testListFailureIsNotSwallowed(): void
    {
        $this->client->shouldReceive('getActiveOfficers')
            ->with('12345678')->once()->andThrow(new RateLimitException('limit'));

        $this->expectException(RateLimitException::class);

        $this->sut->getPeople(self::COMPANY_NO);
    }
    public function testGetPersonPrefersTheNameFiledForThisCompany(): void
    {
        $this->client->expects('getActiveOfficers')->with('12345678')->andReturn([self::DIRECTOR]);
        $this->client->expects('getOfficerAppointments')->with('aB1_cD2-e')->andReturn(
            [
                'items' => [
                    [
                        'appointed_to' => ['company_number' => '99999999'],
                        'name_elements' => ['forename' => 'Jordy', 'surname' => 'SMITHSON'],
                    ],
                    [
                        'appointed_to' => ['company_number' => self::COMPANY_NO],
                        'name_elements' => ['title' => 'Dr', 'forename' => 'Jordan', 'surname' => 'SMITHSON'],
                    ],
                ],
            ]
        );

        $person = $this->sut->getPerson(self::COMPANY_NO, 'aB1_cD2-e');

        $this->assertSame('Jordan', $person['forename']);
        $this->assertSame('title_dr', $person['title']);
    }

    public function testGetPersonUsesAnotherAppointmentWhenThisCompanyIsNotListed(): void
    {
        $this->client->expects('getActiveOfficers')->with('12345678')->andReturn([self::DIRECTOR]);
        $this->client->expects('getOfficerAppointments')->with('aB1_cD2-e')->andReturn(
            [
                'items' => [
                    [
                        'appointed_to' => ['company_number' => '99999999'],
                        'name_elements' => ['forename' => 'Jordy', 'surname' => 'SMITHSON'],
                    ],
                ],
            ]
        );

        $this->assertSame('Jordy', $this->sut->getPerson(self::COMPANY_NO, 'aB1_cD2-e')['forename']);
    }
    public function testNamesAreCutToWhatAPersonRecordHolds(): void
    {
        $this->client->expects('getActiveOfficers')->with('12345678')->andReturn(
            [
                [
                    'name' => str_repeat('S', 34) . ' ' . str_repeat('S', 5) . ',  ' . str_repeat('F', 40),
                    'officer_role' => 'director',
                    'former_names' => [['forenames' => str_repeat('O', 30), 'surname' => str_repeat('N', 30)]],
                ],
            ]
        );

        $person = $this->sut->getPeople(self::COMPANY_NO)[0];

        $this->assertSame(str_repeat('S', 34), $person['familyName']);
        $this->assertSame(str_repeat('F', 35), $person['forename']);
        $this->assertSame(str_repeat('O', 30) . ' ' . str_repeat('N', 4), $person['otherName']);
    }
}
