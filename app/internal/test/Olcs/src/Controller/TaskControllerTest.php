<?php

declare(strict_types=1);

namespace OlcsTest\Controller;

use Common\Controller\Plugin\Redirect;
use Common\Service\Cqrs\Exception\NotFoundException;
use Common\Service\Cqrs\Response;
use Dvsa\Olcs\Transfer\Query\Bus\SearchViewList;
use Dvsa\Olcs\Transfer\Util\Annotation\AnnotationBuilder;
use Laminas\Filter\FilterPluginManager;
use Laminas\Http\Response as HttpResponse;
use Laminas\ServiceManager\ServiceManager;
use Laminas\Validator\ValidatorPluginManager;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Olcs\Controller\TaskController as Sut;

final class TaskControllerTest extends MockeryTestCase
{
    private Sut&m\MockInterface $sut;

    #[\Override]
    public function setUp(): void
    {
        parent::setUp();

        $this->sut = m::mock(Sut::class)
            ->makePartial()
            ->shouldAllowMockingProtectedMethods();

        $this->sut->shouldReceive('getTaskDetails')
            ->once()
            ->withNoArgs()
            ->andReturn(['linkType' => 'Bus Registration', 'linkId' => 99, 'linkDisplay' => 'PB1234567/1', 'licenceId' => 5]);
        $this->sut->shouldReceive('getBusReg')->once()->with(99)->andThrow(new NotFoundException());
    }

    public function testEditActionDeletedBusRegRedirectsToServiceDetails(): void
    {
        $this->mockVariationSearch(['results' => [['id' => 100]]]);

        $response = $this->mockRedirect('licence/bus-details/service', ['licence' => 5, 'busRegId' => 100]);

        $this->assertSame($response, $this->sut->editAction());
    }

    public function testEditActionDeletedBusRegWithNoVariationRedirectsToBusList(): void
    {
        $this->mockVariationSearch(['results' => []]);

        $response = $this->mockRedirect('licence/bus', ['licence' => 5]);

        $this->assertSame($response, $this->sut->editAction());
    }

    private function mockVariationSearch(array $result): void
    {
        $response = m::mock(Response::class);
        $response->shouldReceive('getResult')->once()->withNoArgs()->andReturn($result);

        $this->sut->shouldAllowMockingMethod('handleQuery')->shouldReceive('handleQuery')
            ->once()
            ->with(m::on(
                static fn(mixed $query): bool => $query instanceof SearchViewList
                    && $query->getLicId() === 5
                    && $query->getRegNo() === 'PB1234567/1'
                    && $query->getPage() === 1
                    && $query->getLimit() === 10
                    && $query->getSort() === 'routeNo'
                    && $query->getOrder() === 'ASC'
                    && self::isValidQuery($query)
            ))
            ->andReturn($response);
    }

    private static function isValidQuery(SearchViewList $query): bool
    {
        $serviceManager = m::mock(ServiceManager::class);

        $builder = new AnnotationBuilder();
        $builder->setFilterManager(new FilterPluginManager($serviceManager));
        $builder->setValidatorManager(new ValidatorPluginManager($serviceManager));

        return $builder->createQuery($query)->isValid();
    }

    private function mockRedirect(string $route, array $params): m\MockInterface
    {
        $response = m::mock(HttpResponse::class);

        $redirect = m::mock(Redirect::class);
        $redirect->shouldReceive('toRouteAjax')->once()->with($route, $params)->andReturn($response);

        $this->sut->shouldAllowMockingMethod('redirect')->shouldReceive('redirect')->once()->withNoArgs()->andReturn($redirect);

        return $response;
    }
}
