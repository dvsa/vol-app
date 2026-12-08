<?php

declare(strict_types=1);

namespace CommonTest\Common\Service\Data\Search;

use Common\Data\Object\Search\Aggregations\Terms\MergedStatus;
use Common\Data\Object\Search\Aggregations\Terms\TermsAbstract;
use Common\Data\Object\Search\InternalSearchAbstract;
use Common\Service\Data\Search\Search;
use Common\Service\Data\Search\SearchTypeManager;
use Common\Service\Table\TableFactory;
use Common\Util\RestClient;
use CommonTest\Common\Service\Data\Search\Asset\SearchType;
use Laminas\Http\Request;
use Laminas\Http\Request as HttpRequest;
use Laminas\Stdlib\ArrayObject;
use Laminas\View\HelperPluginManager as ViewHelperManager;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Common\Data\Object\Search\SearchAbstract;

/**
 * Class SearchTest
 * @package OlcsTest\Service\Data\Search
 */
final class SearchTest extends MockeryTestCase
{
    /** @var  m\MockInterface */
    private $tableService;

    /** @var  m\MockInterface */
    private $viewHelperManager;

    /** @var  m\MockInterface */
    private $searchTypeManager;

    /** @var Search */
    private $sut;

    #[\Override]
    protected function setUp(): void
    {
        $this->tableService = m::mock(TableFactory::class);
        $this->viewHelperManager = m::mock(ViewHelperManager::class);
        $this->searchTypeManager = m::mock(SearchTypeManager::class);

        $this->sut = new Search(
            $this->tableService,
            $this->viewHelperManager,
            $this->searchTypeManager
        );
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('provideGetLimit')]
    public function testGetLimit($query, $expected): void
    {
        $this->sut->setQuery($query);

        $this->assertSame($expected, $this->sut->getLimit());
    }

    /**
     * @return \Iterator<(int | string), array<(\ArrayObject | int | \Laminas\Stdlib\ArrayObject | null)>>
     *
     * @psalm-return list{list{\ArrayObject, 15}, list{ArrayObject<never, never>, 10}, list{null, 10}}
     */
    public static function provideGetLimit(): \Iterator
    {
        $stubQuery = new QueryStub(15);
        yield [$stubQuery, 15];
        yield [new ArrayObject(), 10];
        yield [null, 10];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('provideGetPage')]
    public function testGetPage($query, $expected): void
    {
        $this->sut->setQuery($query);

        $this->assertSame($expected, $this->sut->getPage());
    }

    /**
     * @return \Iterator<(int | string), array<(\ArrayObject | int | \Laminas\Stdlib\ArrayObject | null)>>
     *
     * @psalm-return list{list{\ArrayObject, 3}, list{ArrayObject<never, never>, 1}, list{null, 1}}
     */
    public static function provideGetPage(): \Iterator
    {
        $stubQuery = new QueryStub(15, 3);
        yield [$stubQuery, 3];
        yield [new ArrayObject(), 1];
        yield [null, 1];
    }

    public function testFetchResultsTable(): void
    {
        $this->searchTypeManager->expects('get')->with('application')->andReturn(new SearchType());

        $this->tableService->expects('buildTable')->andReturn('table');

        $mockRequest = m::mock(HttpRequest::class);

        $this->sut->setData('results', ['results']);
        $this->sut->setIndex('application');
        $this->sut->setRequest($mockRequest);

        $this->assertSame('table', $this->sut->fetchResultsTable());
    }

    public function testFetchResultsTableNoResults(): void
    {
        $this->searchTypeManager->expects('get')->with('application')->andReturn(new SearchType());

        $this->tableService->expects('buildTable')->andReturn('table');

        $mockRequest = m::mock(HttpRequest::class);

        $this->sut->setData('results', false);
        $this->sut->setIndex('application');
        $this->sut->setRequest($mockRequest);

        $this->assertSame('table', $this->sut->fetchResultsTable());
    }

    public function testFetchResults(): void
    {
        $index = 'INDEX_NAME';

        $mockRestClient = m::mock(RestClient::class);
        $mockRestClient->shouldReceive('get')
            ->with('INDEX_NAME?q=SEARCH&limit=10&page=1&sort=field_name&order=desc')->once()->andReturnUsing(
                function ($uri) {
                    // This is the main assertion that test the uri is generated correctly
                    $this->assertSame('INDEX_NAME?q=SEARCH&limit=10&page=1&sort=field_name&order=desc', $uri);
                    return ['Filters' => []];
                }
            );

        $mockIndex = m::mock(SearchAbstract::class);
        $mockIndex->shouldReceive('getFilters')->withNoArgs()->times(5)->andReturn([]);
        $mockIndex->shouldReceive('getDateRanges')->withNoArgs()->times(3)->andReturn([]);
        $mockIndex->expects('getSearchIndices')->withNoArgs()->andReturn($index);

        $this->searchTypeManager->shouldReceive('get')->with($index)->times(9)->andReturn($mockIndex);

        $get = m::mock();
        $this->viewHelperManager->expects('get')->with('placeholder')->andReturn($get);
        $container = m::mock();
        $get->expects('getContainer')->with('searchFilter')->andReturn($container);
        $container->expects('getValue')->withNoArgs()->andReturn(m::mock(\Common\Form\Form::class));

        $mockRequest = m::mock(HttpRequest::class);
        $mockRequest->shouldReceive('getPost')->withNoArgs()->twice()->andReturn([]);
        $mockRequest->shouldReceive('getQuery')->withNoArgs()->twice()->andReturn([]);

        $this->sut->setIndex($index);
        $this->sut->setRequest($mockRequest);
        $this->sut->setQuery(new \ArrayObject(['sort' => ['order' => 'field_name-desc']], \ArrayObject::ARRAY_AS_PROPS));
        $this->sut->setRestClient($mockRestClient);
        $this->sut->setSearch('SEARCH');
        $this->sut->fetchResults();
    }

    public function testFetchResultsNoSortOrder(): void
    {
        $index = 'INDEX_NAME';

        $mockRestClient = m::mock(RestClient::class);
        $mockRestClient->shouldReceive('get')
            ->with('INDEX_NAME?q=SEARCH&limit=10&page=1&sort=&order=')->once()->andReturnUsing(
                function ($uri) {
                    // This is the main assertion that test the uri is generated correctly
                    $this->assertSame('INDEX_NAME?q=SEARCH&limit=10&page=1&sort=&order=', $uri);
                    return ['Filters' => []];
                }
            );

        $mockIndex = m::mock(SearchAbstract::class);
        $mockIndex->shouldReceive('getFilters')->withNoArgs()->times(5)->andReturn([]);
        $mockIndex->shouldReceive('getDateRanges')->withNoArgs()->times(3)->andReturn([]);
        $mockIndex->expects('getSearchIndices')->withNoArgs()->andReturn($index);

        $this->searchTypeManager->shouldReceive('get')->with($index)->times(9)->andReturn($mockIndex);

        $get = m::mock();
        $this->viewHelperManager->expects('get')->with('placeholder')->andReturn($get);
        $container = m::mock();
        $get->expects('getContainer')->with('searchFilter')->andReturn($container);
        $container->expects('getValue')->withNoArgs()->andReturn(m::mock(\Common\Form\Form::class));

        $mockRequest = m::mock(HttpRequest::class);
        $mockRequest->shouldReceive('getPost')->with()->twice()->andReturn([]);
        $mockRequest->shouldReceive('getQuery')->with()->twice()->andReturn([]);

        $this->sut->setIndex($index);
        $this->sut->setRequest($mockRequest);
        $this->sut->setRestClient($mockRestClient);
        $this->sut->setSearch('SEARCH');
        $this->sut->fetchResults();
    }

    public function testUpdateFilterValuesFromFormHandlesBoolean(): void
    {
        $request = m::mock(Request::class);
        $request->shouldReceive('getPost')->withNoArgs()
                ->once()
                ->andReturn([
                    'filter' => [
                        'merged' => '0',
                    ],
                ]);
        $request->shouldReceive('getQuery')->withNoArgs()
                ->once()
                ->andReturn([]);
        $this->sut->setRequest($request);

        $booleanTerm = m::mock(MergedStatus::class);
        $booleanTerm->shouldReceive('getKey')->withNoArgs()
                    ->times(3)
                    ->andReturn('merged');
        $booleanTerm->shouldReceive('setValue')
                    ->once()
                    ->with('0')
                    ->andReturnNull();

        $internalSearchAbstract = m::mock(InternalSearchAbstract::class);
        $internalSearchAbstract->shouldReceive('getFilters')->withNoArgs()
                               ->once()
                               ->andReturn([$booleanTerm]);

        $this->searchTypeManager->shouldReceive('get')
                                ->with('')
                                ->once()
                                ->andReturn($internalSearchAbstract);

        $this->sut->updateFilterValuesFromForm();
    }
}
