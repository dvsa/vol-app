<?php

declare(strict_types=1);

namespace CommonTest\Controller\Plugin;

use Common\Controller\Plugin\ElasticSearch;
use Common\Controller\Plugin\ElasticSearchFactory;
use Common\Service\Data\Search\Search;
use Common\Service\Helper\FlashMessengerHelperService;
use Laminas\Form\Form;
use Laminas\Http\Request;
use Laminas\Mvc\Controller\PluginManager;
use Laminas\View\Helper\Placeholder;
use Laminas\View\Helper\Placeholder\Container;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Laminas\Mvc\MvcEvent;
use Laminas\Router\Http\Segment;
use Laminas\Router\RouteMatch;
use Laminas\Router\SimpleRouteStack;
use Laminas\View\Model\ViewModel;
use Laminas\Navigation\Page\Mvc as NavigationPage;
use CommonTest\Common\Controller\Plugin\ControllerStub;
use Psr\Container\ContainerInterface;
use Common\Service\Data\Search\SearchType;
use Laminas\Navigation\Navigation;
use Laminas\View\Helper\Placeholder\Container\AbstractContainer;

final class ElasticSearchTest extends MockeryTestCase
{
    public $mockPlaceholder;
    protected $sut;

    #[\Override]
    protected function setUp(): void
    {
        $request = m::mock(Request::class);

        $routeMatch = new RouteMatch(['controller' => 'index', 'action' => 'index', 'index' => 'SEARCHINDEX']);
        $routeMatch->setMatchedRouteName('testindex');

        $event = new MvcEvent();

        $routeStack = new SimpleRouteStack();
        $route = new Segment('/testindex/[:controller/[:action/]]');
        $routeStack->addRoute('testindex', $route);
        $route = new Segment('/dashboard/[:controller/[:action/]]');
        $routeStack->addRoute('dashboard', $route);

        $event->setRouter($routeStack);

        $event->setRouteMatch($routeMatch);
        $event->setRequest($request);

        $sm = m::mock(\Laminas\ServiceManager\ServiceManager::class)
            ->makePartial()
            ->setAllowOverride(true);

        $mockFlashMessengerHelperService = m::mock(FlashMessengerHelperService::class);
        $container = m::mock(ContainerInterface::class);
        $container->expects('get')->with(FlashMessengerHelperService::class)->andReturn($mockFlashMessengerHelperService);
        $container->shouldReceive('get')->times(5)->andReturnSelf();

        $pm = new PluginManager($container);
        $pm->setFactory(
            'ElasticSearch',
            ElasticSearchFactory::class
        );

        $this->mockPlaceholder = m::mock(Placeholder::class);
        $this->sut = new ControllerStub($this->mockPlaceholder);
        $this->sut->setEvent($event);
        $this->sut->setPluginManager($pm);
    }

    public function testInvokeOptionsSet(): void
    {
        $options = [
            'container_name' => 'testcontainer',
            'page_route' => 'testroute'
        ];

        $result = $this->sut->pluginInvoke($options);

        $this->assertSame($result->getContainerName(), $options['container_name']);
        $this->assertSame($result->getPageRoute(), $options['page_route']);
    }

    public function testInvokeDefaultOptions(): void
    {
        $result = $this->sut->pluginInvoke([]);

        $this->assertSame('global_search', $result->getContainerName());
        $this->assertSame('testindex', $result->getPageRoute());
    }

    public function testProcessSearchData(): void
    {
        $mockForm = m::mock(Form::class);
        $mockForm->shouldReceive('setData')->with(m::type('array'))->twice()->andReturnNull();
        $mockForm->expects('getObject')->withNoArgs()->andReturn($this->getMockSearchObjectArray());
        $mockForm->expects('isValid')->withNoArgs()->andReturn(true);
        $mockForm->expects('getData')->withNoArgs()->andReturn(['index' => 'SEARCHINDEX']);

        $mockContainer = m::mock(Container::class);
        $mockContainer->shouldReceive('getValue')->withNoArgs()->times(3)->andReturn($mockForm);

        $this->mockPlaceholder->shouldReceive('getContainer')->with('headerSearch')->times(3)->andReturn($mockContainer);

        $plugin = $this->sut->getPlugin();

        $plugin->processSearchData();
    }

    public function testGetSearchForm(): void
    {
        $mockForm = m::mock(Form::class);

        $mockContainer = m::mock(Container::class);
        $mockContainer->expects('getValue')->withNoArgs()->andReturn($mockForm);

        $this->mockPlaceholder->expects('getContainer')->with('headerSearch')->andReturn($mockContainer);

        $plugin = $this->sut->getPlugin();
        $plugin->setSearchData(['index' => 'SEARCHINDEX', 'search' => 'foo']);

        $result = $plugin->getSearchForm();
        $this->assertSame($result, $mockForm);
    }

    public function testGetFiltersForm(): void
    {
        $mockForm = m::mock(Form::class);
        $mockForm->expects('setAttribute')->with(
            'action',
            m::type('string')
        )->andReturnNull();
        $mockForm->expects('setData')->with(['index' => 'SEARCHINDEX', 'search' => 'foo'])->andReturnNull();

        $mockContainer = m::mock(Container::class);
        $mockContainer->expects('getValue')->withNoArgs()->andReturn($mockForm);

        $this->mockPlaceholder->expects('getContainer')->with('searchFilter')->andReturn($mockContainer);

        $plugin = $this->sut->getPlugin();
        $plugin->setSearchData(['index' => 'SEARCHINDEX', 'search' => 'foo']);

        $result = $plugin->getFiltersForm();
        $this->assertSame($result, $mockForm);
    }

    public function testSearchAction(): void
    {
        $mockForm = m::mock(Form::class);
        $mockForm->shouldReceive('getObject')->withNoArgs()->twice()->andReturn($this->getMockSearchObjectArray());
        $mockForm->expects('setAttribute')->with(
            'action',
            m::type('string')
        )->andReturnNull();
        $mockForm->shouldReceive('setData')->times(4)->andReturnNull();
        $mockForm->expects('isValid')->withNoArgs()->andReturn(true);
        $mockForm->expects('getData')->withNoArgs()->andReturn(['index' => 'SEARCHINDEX']);

        $indexes = new Navigation();
        $results = ['search-results'];

        $mockSearchTypeService = m::mock(SearchType::class);
        $mockSearchTypeService->expects('getNavigation')->with(
            m::type('string'),
            m::type('array')
        )->andReturn($indexes);

        $mockQuery = m::mock();
        $mockRequest = m::mock(Search::class);
        $mockIndex = m::mock(Search::class);

        $mockQuery->expects('setRequest')->with(m::type('object'))->andReturn($mockRequest);
        $mockRequest->expects('setIndex')->with('SEARCHINDEX')->andReturn($mockIndex);
        $mockIndex->expects('setSearch')->with('SEARCH')->andReturnSelf();

        $mockSearchService = m::mock(Search::class);
        $mockSearchService->expects('setQuery')->with(m::type('object'))->andReturn($mockQuery);
        $mockSearchService->expects('fetchResultsTable')->withNoArgs()->andReturn($results);

        $mockContainer = m::mock(Container::class);
        $mockContainer->shouldReceive('getValue')->withNoArgs()->times(6)->andReturn($mockForm);

        $this->mockPlaceholder->expects('getContainer')->with('searchFilter')->andReturn($mockContainer);
        $this->mockPlaceholder->shouldReceive('getContainer')->with('headerSearch')->times(5)->andReturn($mockContainer);

        $plugin = $this->sut->getPlugin();
        $plugin->setSearchData(['index' => 'SEARCHINDEX', 'search' => 'foo']);
        $plugin->setSearchTypeService($mockSearchTypeService);
        $plugin->setSearchService($mockSearchService);

        $resultView = $plugin->searchAction();

        $this->assertSame($resultView->indexes, $indexes);
        $this->assertSame($resultView->results, $results);
    }

    public function testSetNavigationCurrentLocation(): void
    {
        $plugin = $this->sut->getPlugin();
        $plugin->navigationId = 'home';

        $mockNavigationService = m::mock(Search::class);
        $mockNavigationService->shouldAllowMockingMethod('findOneBy')->expects('findOneBy')->with('id', 'home')->andReturnSelf();
        $mockNavigationService->shouldAllowMockingMethod('setActive')->expects('setActive')->withNoArgs()->andReturnNull();
        $plugin->setNavigationService($mockNavigationService);

        $this->assertTrue($plugin->setNavigationCurrentLocation());
    }

    public function testExtractSearchData(): void
    {
        $plugin = $this->sut->getPlugin();

        $result = $plugin->extractSearchData();

        $this->assertArrayHasKey('index', $result);
        $this->assertSame('SEARCHINDEX', $result['index']);
    }

    public function testConfigureNavigation(): void
    {
        $mockSearchTypeService = m::mock(SearchType::class);
        $mockSearchService = m::mock(Search::class);

        $mi = m::mock(\Laminas\Navigation\Navigation::class);
        $mi->expects('findOneBy')->with('id', 'search-da')->andReturnSelf();
        $mi->shouldAllowMockingMethod('setActive')->expects('setActive')->with(true)->andReturnNull();

        $mockSearchTypeService->expects('getNavigation')->with(
            'internal-search',
            ['search' => 'foo']
        )->andReturn($mi);

        $page = m::mock(NavigationPage::class);

        $mi->shouldReceive('findOneBy')->with('id', 'remove-id')->once()->andReturn($page);
        $mi->shouldReceive('removePage')->with($page, true)->once()->andReturnTrue();

        $this->mockPlaceholder->shouldReceive('getContainer')->with('horizontalNavigationContainer')->andReturn(m::mock(AbstractContainer::class)->shouldReceive('set')->once()->with($mi)->getMock());

        $plugin = $this->sut->getPlugin();
        $plugin->setSearchTypeService($mockSearchTypeService);
        $plugin->setSearchService($mockSearchService);
        $plugin->setSearchData(['search' => 'foo', 'index' => 'da']);

        new ViewModel();
        $plugin->configureNavigation(['remove-id']);
    }

    /**
     * @return string[]
     *
     * @psalm-return array{index: 'foo', search: 'SEARCH'}
     */
    private function getMockSearchObjectArray(): array
    {
        return [
            'index' => 'foo',
            'search' => 'SEARCH'
        ];
    }

    public function testGenerateResults(): void
    {
        $mockForm = m::mock(Form::class);
        $mockForm->expects('getObject')->withNoArgs()->andReturn($this->getMockSearchObjectArray());

        $mockContainer = m::mock(Container::class);
        $mockContainer->expects('getValue')->withNoArgs()->andReturn($mockForm);

        $this->mockPlaceholder->expects('getContainer')->with('headerSearch')->andReturn($mockContainer);

        $mockSearchTypeService = m::mock(SearchType::class);
        $mockSearchService = m::mock(Search::class);

        $mockQuery = m::mock();
        $mockRequest = m::mock(Search::class);
        $mockIndex = m::mock(Search::class);

        $mockQuery->expects('setRequest')->with(m::type('object'))->andReturn($mockRequest);
        $mockRequest->expects('setIndex')->with('SEARCHINDEX')->andReturn($mockIndex);
        $mockIndex->expects('setSearch')->with('SEARCH')->andReturnSelf();

        $mockSearchService->expects('setQuery')->with(m::type('object'))->andReturn($mockQuery);
        $mockSearchService->expects('fetchResultsTable')->withNoArgs()->andReturn('RESULTS');

        $plugin = $this->sut->getPlugin();
        $plugin->setSearchTypeService($mockSearchTypeService);
        $plugin->setSearchService($mockSearchService);

        $view = new ViewModel();
        $result = $plugin->generateResults($view);

        $this->assertSame('RESULTS', $result->results);
    }

    public function testGetSetContainerName(): void
    {
        $plugin = $this->sut->pluginInvoke([]);

        $plugin->setContainerName('testContainerName');
        $this->assertSame('testContainerName', $plugin->getContainerName());
    }

    public function testGetSetSearchData(): void
    {
        $plugin = $this->sut->pluginInvoke([]);

        $plugin->setSearchData('testsearchdata');
        $this->assertSame('testsearchdata', $plugin->getSearchData());
    }

    public function testGetSetPageRoute(): void
    {
        $plugin = $this->sut->pluginInvoke([]);

        $plugin->setPageRoute('testpageroute');
        $this->assertSame('testpageroute', $plugin->getPageRoute());
    }
}
