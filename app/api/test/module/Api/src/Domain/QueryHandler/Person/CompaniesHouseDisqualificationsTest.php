<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Domain\QueryHandler\Person;

use Dvsa\Olcs\Api\Domain\QueryHandler\Person\CompaniesHouseDisqualifications;
use Dvsa\Olcs\Api\Domain\Repository;
use Dvsa\Olcs\Api\Entity\Person\Person;
use Dvsa\Olcs\CompaniesHouse\Service\DisqualificationLookup;
use Dvsa\Olcs\CompaniesHouse\Service\Exception\RateLimitException;
use Dvsa\Olcs\Transfer\Query\Person\CompaniesHouseDisqualifications as Query;
use Dvsa\OlcsTest\Api\Domain\QueryHandler\QueryHandlerTestCase;
use Mockery as m;

#[\PHPUnit\Framework\Attributes\CoversClass(CompaniesHouseDisqualifications::class)]
final class CompaniesHouseDisqualificationsTest extends QueryHandlerTestCase
{
    /** @var CompaniesHouseDisqualifications */
    protected $sut;

    public function setUp(): void
    {
        $this->sut = new CompaniesHouseDisqualifications();
        $this->mockRepo('Person', Repository\Person::class);
        $this->mockedSmServices[DisqualificationLookup::class] = m::mock(DisqualificationLookup::class);

        parent::setUp();
    }

    public function testMatchesAreReturned(): void
    {
        $query = $this->expectPerson('1985-03-14');

        $this->mockedSmServices[DisqualificationLookup::class]->shouldReceive('find')->once()
            ->with(
                'Jordan Lee',
                'Smithson',
                m::on(fn($date) => $date instanceof \DateTimeInterface && $date->format('Y-m-d') === '1985-03-14')
            )
            ->andReturn(['matches' => [['name' => 'Mr Jordan Lee SMITHSON']], 'more' => true]);

        $this->assertSame(
            ['count' => 1, 'result' => [['name' => 'Mr Jordan Lee SMITHSON']], 'more' => true],
            $this->sut->handleQuery($query)
        );
    }

    public function testPersonWithoutADateOfBirth(): void
    {
        $query = $this->expectPerson(null);

        $this->mockedSmServices[DisqualificationLookup::class]->shouldReceive('find')->once()
            ->with('Jordan Lee', 'Smithson', null)->andReturn(['matches' => [], 'more' => false]);

        $this->assertSame(['count' => 0, 'result' => [], 'more' => false], $this->sut->handleQuery($query));
    }

    public function testServiceFailure(): void
    {
        $query = $this->expectPerson(null);

        $this->mockedSmServices[DisqualificationLookup::class]
            ->shouldReceive('find')
            ->with('Jordan Lee', 'Smithson', null)->once()->andThrow(new RateLimitException('Rate limit exceeded'));

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('Rate limit exceeded');

        $this->sut->handleQuery($query);
    }

    private function expectPerson(?string $birthDate): Query
    {
        $query = Query::create(['id' => 12]);

        $person = new Person();
        $person->setForename('Jordan Lee')->setFamilyName('Smithson')->setBirthDate($birthDate);

        $this->repoMap['Person']->expects('fetchUsingId')->with($query)->andReturn($person);

        return $query;
    }
}
