<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Db\Controller;

use Dvsa\Olcs\Db\Controller\SearchController;
use Dvsa\Olcs\Db\Service\Search\Search;
use Laminas\Mvc\Controller\Plugin\Params;
use Laminas\Mvc\Controller\PluginManager;
use Mockery as m;

final class SearchControllerTest extends m\Adapter\Phpunit\MockeryTestCase
{
    private Search&m\MockInterface $mockSearchService;

    private SearchController $sut;

    #[\Override]
    public function setUp(): void
    {
        $this->mockSearchService = m::mock(Search::class);
        $this->sut = new SearchController($this->mockSearchService);
    }
    public function testGetList(): void
    {
        $mockParams = m::mock(Params::class);
        $mockParams->expects('__invoke')->withNoArgs()->twice()->andReturnSelf();
        $mockParams->expects('fromRoute')->withNoArgs()->andReturn([]);
        $mockParams->expects('fromQuery')->withNoArgs()->andReturn(
            [
                'q' => 'test',
                'index' => 'application',
                'page' => 1,
                'limit' => 10,
                'sort' => 'someField',
                'order' => 'desc'
            ]
        );

        $mockPluginManager = m::mock(PluginManager::class);
        $mockPluginManager->expects('setController')->times(3)->andReturnNull();
        $mockPluginManager->expects('get')->with('params', null)->times(2)->andReturn($mockParams);

        $this->mockSearchService->expects('search')->with('test', ['application'], 1, 10)->andReturn('resultSet');
        $this->mockSearchService->expects('setSort')->with('someField')->andReturnNull();
        $this->mockSearchService->expects('setOrder')->with('desc')->andReturnNull();

        $this->sut->setPluginManager($mockPluginManager);

        $this->assertSame(
            '{"Response":{"Code":200,"Message":"OK","Summary":"Results found","Data":"resultSet"}}',
            $this->sut->getList()->getContent()
        );
    }
}
