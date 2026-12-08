<?php

declare(strict_types=1);

namespace OlcsTest\Service\Data;

use Common\Service\Helper\FlashMessengerHelperService;
use CommonTest\Common\Service\Data\AbstractDataServiceTestCase;
use Olcs\Service\Data\Licence;
use Mockery as m;
use Dvsa\Olcs\Transfer\Query\Licence\GetList as Qry;
use Common\Service\Cqrs\Response;

/**
 * Licence data service test
 *
 * @author Alex Peshkov <alex.peshkov@valtech.co.uk>
 */
final class LicenceTest extends AbstractDataServiceTestCase
{
    /** @var Licence */
    private $sut;

    /** @var FlashMessengerHelperService */
    protected $flashMessengerHelper;

    protected function setUp(): void
    {
        parent::setUp();

        $this->flashMessengerHelper = m::mock(FlashMessengerHelperService::class);

        $this->sut = new Licence(
            $this->abstractDataServiceServices,
            $this->flashMessengerHelper
        );
    }

    /**
     * Test fetchLicenceListData
     */
    public function testFetchLicenceListData(): void
    {
        $results = ['results' => 'results'];
        $params = [
            'sort' => Licence::DEFAULT_SORT,
            'order' => Licence::DEFAULT_ORDER,
            'organisation' => 1,
            'excludeStatuses' => [],
        ];
        $dto = Qry::create($params);

        $this->transferAnnotationBuilder->shouldReceive('createQuery')
            ->with(m::type(Qry::class))
            ->once()
            ->andReturnUsing(
                function ($dto) use ($params) {
                    $this->assertSame($params['sort'], $dto->getSort());
                    $this->assertSame($params['order'], $dto->getOrder());
                    $this->assertSame($params['excludeStatuses'], []);
                    $this->assertSame(1, $params['organisation']);
                    return $this->query;
                }
            );

        $mockResponse = m::mock(Response::class)
            ->shouldReceive('isOk')->withNoArgs()
            ->andReturn(true)
            ->once()
            ->shouldReceive('getResult')->withNoArgs()
            ->andReturn($results)
            ->twice()
            ->getMock();

        $this->sut->setOrganisationId(1);
        $this->mockHandleQuery($mockResponse);

        $this->assertSame($results['results'], $this->sut->fetchLicenceListData());
    }

    /**
     * Test fetchLicenceListData
     */
    public function testFetchLicenceListDataResponseNotOk(): void
    {
        $this->transferAnnotationBuilder->shouldReceive('createQuery')
            ->with(m::type(Qry::class))
            ->once()
            ->andReturn($this->query);

        $mockResponse = m::mock(Response::class)
            ->shouldReceive('isOk')->withNoArgs()
            ->andReturn(false)
            ->once()
            ->getMock();

        $this->mockHandleQuery($mockResponse);

        $this->flashMessengerHelper->shouldReceive('addErrorMessage')
            ->with('unknown-error')
            ->once()
            ->andReturnNull();

        $this->assertSame([], $this->sut->fetchLicenceListData());
    }

    public function testFetchListOption(): void
    {
        $this->transferAnnotationBuilder->shouldReceive('createQuery')
            ->with(m::type(Qry::class))
            ->once()
            ->andReturn($this->query);

        $mockResponse = m::mock(Response::class)
            ->shouldReceive('isOk')->withNoArgs()
            ->andReturn(true)
            ->once()
            ->shouldReceive('getResult')->withNoArgs()
            ->andReturn(['results' => [['licNo' => 'AB123', 'id' => 123]]])
            ->twice()
            ->getMock();

        $this->mockHandleQuery($mockResponse);

        $this->assertSame([123 => 'AB123'], $this->sut->fetchListOptions('context'));
    }

    public function testFetchListOptionNoResults(): void
    {
        $this->transferAnnotationBuilder->shouldReceive('createQuery')
            ->with(m::type(Qry::class))
            ->once()
            ->andReturn($this->query);

        $mockResponse = m::mock(Response::class)
            ->shouldReceive('isOk')->withNoArgs()
            ->andReturn(true)
            ->once()
            ->shouldReceive('getResult')->withNoArgs()
            ->andReturn(['results' => 'foo'])
            ->twice()
            ->getMock();

        $this->mockHandleQuery($mockResponse);

        $this->assertSame([], $this->sut->fetchListOptions('context'));
    }
}
