<?php

declare(strict_types=1);

/**
 * Variation Operating Centre Test
 *
 * @author Rob Caiger <rob@clocal.co.uk>
 */

namespace Dvsa\OlcsTest\Api\Domain\QueryHandler\VariationOperatingCentre;

use Mockery as m;
use Dvsa\Olcs\Api\Domain\QueryHandler\VariationOperatingCentre\VariationOperatingCentre;
use Dvsa\OlcsTest\Api\Domain\QueryHandler\QueryHandlerTestCase;
use Dvsa\Olcs\Transfer\Query\VariationOperatingCentre\VariationOperatingCentre as Qry;
use Dvsa\Olcs\Transfer\Query\ApplicationOperatingCentre\ApplicationOperatingCentre;
use Dvsa\Olcs\Transfer\Query\LicenceOperatingCentre\LicenceOperatingCentre;
use LmcRbacMvc\Service\AuthorizationService;
use Dvsa\OlcsTest\Api\Entity\User as UserEntity;
use Dvsa\Olcs\Api\Entity\User\User;

/**
 * Variation Operating Centre Test
 *
 * @author Rob Caiger <rob@clocal.co.uk>
 */
final class VariationOperatingCentreTest extends QueryHandlerTestCase
{
    public function setUp(): void
    {
        $this->sut = new VariationOperatingCentre();

        /** @var UserEntity $currentUser */
        $currentUser = m::mock(User::class)->makePartial();
        $this->mockedSmServices = [
            AuthorizationService::class => m::mock(AuthorizationService::class),
        ];

        parent::setUp();
    }

    public function testHandleQuery(): void
    {
        $query = Qry::create(['id' => 'A111']);

        $response = m::mock();
        $response->shouldReceive('setValue')
            ->once()
            ->with('canUpdateAddress', false)
            ->andReturnNull();
        $response->shouldReceive('serialize')->with()->once()->andReturn(['action' => 'U']);

        $this->queryHandler->expects('handleQuery')
            ->andReturnUsing(
                function (ApplicationOperatingCentre $dto) use ($response) {

                    $this->assertInstanceOf(ApplicationOperatingCentre::class, $dto);
                    $data = $dto->getArrayCopy();

                    $this->assertSame(111, $data['id']);

                    return $response;
                }
            );

        $this->assertSame($response, $this->sut->handleQuery($query));
    }

    public function testHandleQueryAddedOperatingCentre(): void
    {
        $query = Qry::create(['id' => 'A111']);

        $response = m::mock();
        $response->shouldReceive('setValue')
            ->once()
            ->with('canUpdateAddress', true)
            ->andReturnNull();
        $response->shouldReceive('serialize')->with()->once()->andReturn(['action' => 'A']);

        $this->queryHandler->expects('handleQuery')
            ->andReturnUsing(
                function (ApplicationOperatingCentre $dto) use ($response) {

                    $this->assertInstanceOf(ApplicationOperatingCentre::class, $dto);
                    $data = $dto->getArrayCopy();

                    $this->assertSame(111, $data['id']);

                    return $response;
                }
            );

        $this->assertSame($response, $this->sut->handleQuery($query));
    }

    public function testHandleQueryLicence(): void
    {
        $query = Qry::create(['id' => 'L111']);

        $response = m::mock();
        $response->shouldReceive('setValue')
            ->once()
            ->with('canUpdateAddress', false)
            ->andReturnNull();

        $this->queryHandler->expects('handleQuery')
            ->andReturnUsing(
                function (LicenceOperatingCentre $dto) use ($response) {

                    $this->assertInstanceOf(LicenceOperatingCentre::class, $dto);
                    $data = $dto->getArrayCopy();

                    $this->assertSame(111, $data['id']);

                    return $response;
                }
            );

        $this->assertSame($response, $this->sut->handleQuery($query));
    }

    public function testHandleQueryNeither(): void
    {
        $this->expectException(\Exception::class);

        $query = Qry::create(['id' => 'X111']);

        $this->assertEquals('RESPONSE', $this->sut->handleQuery($query));
    }
}
