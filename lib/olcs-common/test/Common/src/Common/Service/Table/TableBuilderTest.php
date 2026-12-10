<?php

declare(strict_types=1);

namespace CommonTest\Service\Table;

use Common\Rbac\Service\Permission;
use Common\Service\Helper\UrlHelperService;
use Common\Service\Table\ContentHelper;
use Common\Service\Table\Exception\MissingFormatterException;
use Common\Service\Table\Formatter\Date;
use Common\Service\Table\Formatter\FormatterPluginManager;
use Common\Service\Table\PaginationHelper;
use Common\Service\Table\TableBuilder;
use Hamcrest\Arrays\IsArrayContainingKey;
use Hamcrest\Arrays\IsArrayContainingKeyValuePair;
use Hamcrest\Core\IsAnything;
use PHPUnit\Framework\MockObject\MockObject;
use Psr\Container\ContainerInterface;
use Laminas\Mvc\Controller\Plugin\Url;
use Dvsa\Olcs\Utils\Translation\TranslatorDelegator as Translator;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;

#[\PHPUnit\Framework\Attributes\CoversClass(\Common\Service\Table\TableBuilder::class)]
#[\PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations]
final class TableBuilderTest extends MockeryTestCase
{
    private const string TRANSLATED = '_TRSLTD_';

    private $mockFormatterPluginManager;

    #[\Override]
    protected function setup(): void
    {
        $this->mockFormatterPluginManager = m::mock(FormatterPluginManager::class);
    }

    private function getConcreteTableBuilder(bool $config = true): TableBuilder
    {
        return new TableBuilder(
            $this->getMockServiceLocator(),
            $this->getMockPermissionService(),
            $this->getMockTranslator(),
            $this->getMockUrlHelperService(),
            $this->getMockConfig($config),
            $this->mockFormatterPluginManager
        );
    }

    /**
     * Get Mock Table Builder
     *
     * @return \Common\Service\Table\TableBuilder&MockObject
     *
     * @param string[] $methods
     * @param (MockObject&Permission|MockObject&Translator|mixed)[]|null $constructorArgs
     *
     * @psalm-param list{0?: string, 1?: string, 2?: 'getContentHelper'|'getUrl', 3?: 'getServiceLocator'} $methods
     * @psalm-param list{mixed, MockObject&Permission|mixed, MockObject&Translator|mixed, mixed, mixed, mixed}|null $constructorArgs
     */
    private function getMockTableBuilder(array $methods = [], array|null $constructorArgs = null)
    {
        if (is_null($constructorArgs)) {
            $constructorArgs = [
                $this->getMockServiceLocator(),
                $this->getMockPermissionService(),
                $this->getMockTranslator(),
                $this->getMockUrlHelperService(),
                $this->getMockConfig(),
                $this->mockFormatterPluginManager
            ];
        }

        return $this->getMockBuilder(TableBuilder::class)
            ->onlyMethods($methods)
            ->setConstructorArgs($constructorArgs)
            ->getMock();
    }

    private function getMockTranslator(): Translator
    {
        $mockTranslator = $this->createPartialMock(Translator::class, ['translate']);
        $mockTranslator
            ->method('translate')
            ->willReturnCallback(
                static function ($desc): string {
                    if (!is_string($desc)) {
                        return $desc;
                    }
                    return self::TRANSLATED . $desc;
                }
            );

        return $mockTranslator;
    }

    private function getMockPermissionService(): Permission
    {
        return $this->createPartialMock(Permission::class, ['isGranted', 'isInternalReadOnly']);
    }

    private function getMockUrlHelperService(): UrlHelperService
    {
        return m::mock(UrlHelperService::class);
    }

    /**
     * @return (int|string[])[][]
     *
     * @psalm-return array{tables?: array{config: list{'/Users/wraggj/DVSA/OLCS/code/olcs-common/test/Common/src/Common/Service/Table/TestResources/'}, partials: array{html: ''}}, csrf?: array{timeout: 9999}}
     */
    private function getMockConfig($config = true): array
    {
        if (!$config) {
            return [];
        }

        return [
            'tables' => [
                'config' => [__DIR__ . '/TestResources/'],
                'partials' => [
                    'html' => ''
                ]
            ],
            'csrf' => [
                'timeout' => 9999,
            ],
        ];
    }

    private function getMockServiceLocator(): \Laminas\ServiceManager\ServiceManager
    {
        $mockSm = $this->createPartialMock(\Laminas\ServiceManager\ServiceManager::class, ['get']);
        $mockControllerPluginManager = $this->createPartialMock(\Laminas\Mvc\Controller\PluginManager::class, ['get']);

        $servicesMap = [
            ['ControllerPluginManager', true, $mockControllerPluginManager],
        ];

        $mockSm
            ->method('get')
            ->willReturnMap($servicesMap);

        return $mockSm;
    }

    /**
     * Test getContentHelper
     */
    public function testGetContentHelper(): void
    {
        $table = $this->getConcreteTableBuilder();

        $contentHelper = $table->getContentHelper();

        $this->assertInstanceOf(\Common\Service\Table\ContentHelper::class, $contentHelper);

        $contentHelper2 = $table->getContentHelper();

        $this->assertSame($contentHelper2, $contentHelper);
    }

    /**
     * Test getContentHelper without configured partials
     *
     */
    public function testGetContentHelperWithoutConfig(): void
    {
        $this->expectException(\Exception::class);

        $table = $this->getConcreteTableBuilder(false);

        $table->getContentHelper();
    }

    /**
     * Test getContentHelper without configured partials for current content type
     *
     */
    public function testGetContentHelperWithoutConfigForType(): void
    {
        $this->expectException(\Exception::class);

        $table = $this->getConcreteTableBuilder();

        $table->setContentType('csv');

        $table->getContentHelper();
    }

    /**
     * Test getPaginationHelper
     */
    public function testGetPaginationHelper(): void
    {
        $table = $this->getConcreteTableBuilder();

        $paginationHelper = $table->getPaginationHelper();

        $this->assertInstanceOf(\Common\Service\Table\PaginationHelper::class, $paginationHelper);

        $paginationHelper2 = $table->getPaginationHelper();

        $this->assertSame($paginationHelper2, $paginationHelper);
    }

    /**
     * Test getConfigFromFile
     */
    public function testGetConfigFromFile(): void
    {
        $table = $this->getConcreteTableBuilder();

        $config = $table->getConfigFromFile('sample');

        $this->assertEquals(['foo' => 'bar'], $config);
    }

    /**
     * Test getConfigFromFile with missing file
     *
     */
    public function testGetConfigFromFileWithMissingFile(): void
    {
        $this->expectException(\Exception::class);

        $table = $this->getConcreteTableBuilder();

        $table->getConfigFromFile('DoesntExist');
    }

    /**
     * Test build table calls all of the relevant methods
     */
    public function testBuildTable(): void
    {
        $table = m::mock(TableBuilder::class)->makePartial();

        $table->expects('loadConfig')->with('test');
        $table->expects('loadData')->with([]);
        $table->expects('loadParams')->with([]);
        $table->expects('setupAction')->withNoArgs();
        $table->expects('render')->withNoArgs()->andReturn('SomeHTML');

        $this->assertEquals('SomeHTML', $table->buildTable('test'));
    }

    /**
     * Test build table without render
     */
    public function testBuildTableWithoutRender(): void
    {
        $table = m::mock(TableBuilder::class)->makePartial();

        $table->expects('loadConfig')->with('test');
        $table->expects('loadData')->with([]);
        $table->expects('loadParams')->with([]);
        $table->expects('setupAction')->withNoArgs();

        $this->assertEquals($table, $table->buildTable('test', [], [], false));
    }

    /**
     * Test loadConfig without table config set
     *
     */
    public function testLoadConfigWithoutTableConfig(): void
    {
        $this->expectException(\Exception::class);

        $table = $this->getConcreteTableBuilder(false);

        $table->loadConfig('test');
    }

    /**
     * Test loadConfig with empty array
     */
    public function testLoadConfigWithEmptyArray(): void
    {
        $tableConfig = [];

        $table = $this->getMockTableBuilder(['getConfigFromFile']);

        $table->expects($this->once())
            ->method('getConfigFromFile')
            ->willReturn($tableConfig);

        $this->assertTrue($table->loadConfig('test'));

        $this->assertEquals(null, $table->getSetting('paginate'));

        $this->assertEquals('default', $table->getSetting('paginate', 'default'));

        $this->assertEquals(['class' => TableBuilder::CLASS_TABLE], $table->getAttributes());
        $this->assertEquals([], $table->getColumns());
        $this->assertEquals(['hidden' => 'default'], $table->getVariables());
    }

    /**
     * Test loadConfig With pagination settings With limit
     */
    public function testLoadConfigWithPaginationWithLimit(): void
    {
        $paginate = [
            'limit' => [
                'default' => 20,
                'options' => [
                    5, 10, 20
                ]
            ]
        ];

        $tableConfig = [
            'settings' => [
                'paginate' => $paginate
            ]
        ];

        $table = $this->getMockTableBuilder(['getConfigFromFile']);

        $table->expects($this->once())
            ->method('getConfigFromFile')
            ->willReturn($tableConfig);

        $this->assertTrue($table->loadConfig('test'));

        $this->assertEquals($paginate, $table->getSetting('paginate'));
    }

    /**
     * Test loadConfig With pagination settings Without limit
     */
    public function testLoadConfigWithPaginationWithoutLimit(): void
    {
        $paginate = [
            'limit' => [
                'default' => 10,
                'options' => [
                    10, 25, 50
                ]
            ]
        ];

        $tableConfig = [
            'settings' => [
                'paginate' => []
            ]
        ];

        $table = $this->getMockTableBuilder(['getConfigFromFile']);

        $table->expects($this->once())
            ->method('getConfigFromFile')
            ->willReturn($tableConfig);

        $this->assertTrue($table->loadConfig('test'));

        $this->assertEquals($paginate, $table->getSetting('paginate'));
    }

    /**
     * Test loadConfig With action field name
     */
    public function testLoadConfigWithActionFieldNameAndFormName(): void
    {
        $paginate = [
            'limit' => [
                'default' => 10,
                'options' => [
                    10, 25, 50
                ]
            ]
        ];

        $tableConfig = [
            'settings' => [
                'paginate' => [],
                'crud' => [
                    'formName' => 'bob',
                    'action_field_name' => 'blah'
                ]
            ]
        ];

        $table = $this->getMockTableBuilder(['getConfigFromFile']);

        $table->expects($this->once())
            ->method('getConfigFromFile')
            ->willReturn($tableConfig);

        $this->assertTrue($table->loadConfig('test'));

        $this->assertEquals($paginate, $table->getSetting('paginate'));
    }

    /**
     * Test loadData without data
     */
    public function testLoadDataWithoutData(): void
    {
        $data = [];

        $table = $this->getConcreteTableBuilder();

        $table->loadData($data);

        $this->assertEquals([], $table->getRows());
        $this->assertFalse($table->hasRows());

        $this->assertEquals(0, $table->getTotal());
    }

    /**
     * Test loadData with rows of data
     */
    public function testLoadDataWithDataRows(): void
    {
        $data = [
            ['foo' => 'bar'],
            ['foo' => 'bar']
        ];

        $table = $this->getConcreteTableBuilder();

        $table->loadData($data);

        $this->assertEquals($data, $table->getRows());
        $this->assertTrue($table->hasRows());

        $this->assertEquals(2, $table->getTotal());
    }

    /**
     * Test loadData with 1 row of data
     */
    public function testLoadDataWithOneRow(): void
    {
        $data = [
            ['foo' => 'bar'],
        ];

        $table = $this->getConcreteTableBuilder();

        $table->setVariable('title', 'Things');
        $table->setVariable('titleSingular', 'Thing');

        $table->loadData($data);

        $this->assertEquals($data, $table->getRows());
        $this->assertTrue($table->hasRows());

        $this->assertEquals(1, $table->getTotal());
        $this->assertEquals(self::TRANSLATED . 'Thing', $table->getVariable('title'));
    }

    /**
     * Test loadData with result data
     */
    public function testLoadDataWithResultData(): void
    {
        $rows = [
            ['foo' => 'bar'],
            ['foo' => 'bar']
        ];

        $data = [
            'Results' => $rows,
            'Count' => 10
        ];

        $table = $this->getConcreteTableBuilder();

        $table->loadData($data);

        $this->assertEquals($rows, $table->getRows());

        $this->assertEquals(10, $table->getTotal());
    }

    /**
     * Test loadParams Without Url
     */
    #[\PHPUnit\Framework\Attributes\DoesNotPerformAssertions]
    public function testLoadParamsWithoutUrl(): void
    {
        $params = [];

        $table = $this->getConcreteTableBuilder();

        $table->loadParams($params);
    }

    /**
     * Test loadParams With limit
     */
    public function testLoadParamsWithLimit(): void
    {
        $url = new \stdClass();

        $params = [
            'url' => $url,
            'limit' => 10
        ];

        $expected = array_merge(['page' => 1, 'sort' => '', 'order' => 'ASC'], $params);

        $table = $this->getConcreteTableBuilder();

        $table->loadParams($params);

        $this->assertSame($url, $table->getUrl());

        $this->assertEquals(10, $table->getLimit());
        $this->assertEquals('', $table->getSort());
        $this->assertEquals('ASC', $table->getOrder());
        $this->assertEquals($expected, $table->getVariables());
    }

    /**
     * Test loadParams With default limit
     */
    public function testLoadParamsWithDefaultLimit(): void
    {
        $url = new \stdClass();

        $params = [
            'url' => $url
        ];

        $tableConfig = [
            'variables' => [
                'foo' => 'bar',
                'title' => 'Test',
            ],
            'settings' => [
                'paginate' => []
            ]
        ];

        $expectedVariables = $params;

        $expectedVariables['foo'] = 'bar';
        $expectedVariables['title'] = self::TRANSLATED . 'Test';

        $expectedVariables['hidden'] = 'default';
        $expectedVariables['limit'] = 10;
        $expectedVariables['page'] = 1;
        $expectedVariables['sort'] = '';
        $expectedVariables['order'] = 'ASC';

        $table = $this->getMockTableBuilder(['getConfigFromFile']);

        $table->expects($this->once())
            ->method('getConfigFromFile')
            ->willReturn($tableConfig);

        $table->loadConfig('test');

        $table->loadParams($params);

        $this->assertSame($url, $table->getUrl());

        $this->assertEquals(10, $table->getLimit());
        $this->assertEquals('', $table->getSort());
        $this->assertEquals('ASC', $table->getOrder());
        $this->assertEquals($expectedVariables, $table->getVariables());
    }

    /**
     * Test loadParams With Query
     */
    public function testLoadParamsWithQuery(): void
    {
        $query = new \stdClass();

        $params = [
            'url' => 'foo',
            'query' => $query,
        ];

        $table = $this->getConcreteTableBuilder();

        $table->loadParams($params);

        $this->assertSame($query, $table->getQuery());
    }

    /**
     * Test setupAction with action set
     */
    public function testSetupActionWithActionSet(): void
    {
        $variables = [
            'action' => '/'
        ];

        $table = $this->getMockTableBuilder(['getVariables', 'getUrl']);

        $table
            ->method('getVariables')
            ->willReturn($variables);

        $table->setupAction();

        $table->expects($this->never())
            ->method('getUrl');
    }

    /**
     * Test setupAction without action set
     */
    public function testSetupActionWithoutActionSet(): void
    {
        $variables = [];

        $mockUrl = $this->createPartialMock(Url::class, ['fromRoute']);

        $mockUrl->expects($this->once())
            ->method('fromRoute')
            ->willReturn('/someaction');

        $table = $this->getMockTableBuilder(['getVariables', 'getUrl']);

        $table
            ->method('getVariables')
            ->willReturn($variables);

        $table->expects($this->once())
            ->method('getUrl')
            ->willReturn($mockUrl);

        $table->setupAction();
    }

    /**
     * Test setupAction with action_route set
     */
    public function testSetupActionWithActionRouteSet(): void
    {
        $variables = [
            'action_route' => ['route' => 'someroute', 'params' => ['foo' => 'bar']]
        ];

        $mockUrl = $this->createPartialMock(Url::class, ['fromRoute']);

        $mockUrl->expects($this->once())
            ->method('fromRoute')
            ->willReturn('/someaction');

        $table = $this->getMockTableBuilder(['getVariables', 'getUrl']);

        $table
            ->method('getVariables')
            ->willReturn($variables);

        $table->expects($this->once())
            ->method('getUrl')
            ->willReturn($mockUrl);

        $table->setupAction();
    }

    /**
     * Test render
     */
    public function testRender(): void
    {

        $mockContentHelper = $this->createPartialMock(ContentHelper::class, ['replaceContent']);

        $mockContentHelper->expects($this->once())
            ->method('replaceContent')
            ->with('HTML', [])
            ->willReturn('MORE HTML');

        $table = $this->getMockTableBuilder(['renderTable', 'getVariables', 'getContentHelper']);

        $table->expects($this->once())
            ->method('renderTable')
            ->willReturn('HTML');

        $table->expects($this->once())
            ->method('getVariables')
            ->willReturn([]);

        $table->expects($this->once())
            ->method('getContentHelper')
            ->willReturn($mockContentHelper);

        $this->assertEquals('MORE HTML', $table->render());
    }

    /**
     * Test renderTableFooter without footer
     */
    public function testRenderTableFooterWithoutFooter(): void
    {
        $table = $this->getConcreteTableBuilder();

        $this->assertEquals('', $table->renderTableFooter());
    }

    /**
     * Test renderTableFooter
     */
    public function testRenderTableFooter(): void
    {
        $footer = [
            [
                'type' => 'th',
                'colspan' => 2,
                'content' => 'foo',
                'formatter' => static fn(): string => 'ABC',
                'align' => 'right',
            ],
            [
                'format' => 'HTML'
            ]
        ];

        $table = $this->getMockTableBuilder(
            [
                'getContentHelper',
            ]
        );

        $mockContentHelper = $this->createPartialMock(ContentHelper::class, ['replaceContent']);

        $mockContentHelper
            ->method('replaceContent')
            ->willReturnCallback(
                static fn($string) => $string
            );

        $table
            ->method('getContentHelper')
            ->willReturn($mockContentHelper);

        $table->setFooter($footer);

        $this->assertEquals('{{[elements/tableFooter]}}', $table->renderTableFooter());
    }

    /**
     * Test renderTable For Hybrid
     */
    public function testRenderTableForHybrid(): void
    {
        $settings = [
            'crud' => 'foo',
            'paginate' => 'bar'
        ];

        $table = $this->getMockTableBuilder(['setType', 'renderLayout']);

        $table->expects($this->once())
            ->method('setType')
            ->with(TableBuilder::TYPE_HYBRID);

        $table->expects($this->once())
            ->method('renderLayout')
            ->with('crud');

        $table->setSettings($settings);

        $table->renderTable();
    }

    /**
     * Test renderTable For Crud
     */
    public function testRenderTableForCrud(): void
    {
        $settings = [
            'crud' => 'foo'
        ];

        $table = $this->getMockTableBuilder(['setType', 'renderLayout']);

        $table->expects($this->once())
            ->method('setType')
            ->with(TableBuilder::TYPE_CRUD);

        $table->expects($this->once())
            ->method('renderLayout')
            ->with('crud');

        $table->setSettings($settings);

        $table->renderTable();

        $csrfElm = $table->getCsrfElement();
        $this->assertEquals('security', $csrfElm->getName());
        $this->assertEquals([
            'csrf_options' => [
                'timeout' => 9999,
            ],
        ], $csrfElm->getOptions());
    }

    /**
     * Test renderTable For SubmissionSection
     */
    public function testRenderTableForSubmissionSection(): void
    {
        $settings = [
            'submission_section' => 'foo'
        ];

        $table = $this->getMockTableBuilder(['setType', 'renderLayout']);

        $table->expects($this->once())
            ->method('setType')
            ->with(TableBuilder::TYPE_DEFAULT);

        $table->expects($this->once())
            ->method('renderLayout')
            ->with('submission-section');

        $table->setSettings($settings);

        $table->renderTable();
    }

    /**
     * Test renderTable For Crud within form
     */
    public function testRenderTableForCrudWithinForm(): void
    {
        $settings = [
            'crud' => 'foo'
        ];

        $variables = [
            'within_form' => true
        ];

        $table = $this->getMockTableBuilder(['setType', 'renderLayout']);

        $table->expects($this->once())
            ->method('setType')
            ->with(TableBuilder::TYPE_FORM_TABLE);

        $table->expects($this->once())
            ->method('renderLayout')
            ->with('default');

        $table->setSettings($settings);

        $table->setVariables($variables);

        $table->renderTable();
    }

    /**
     * Test renderTable For pagination
     */
    public function testRenderTableForPagination(): void
    {
        $settings = [
            'paginate' => 'foo'
        ];

        $table = $this->getMockTableBuilder(['setType', 'renderLayout']);

        $table->expects($this->once())
            ->method('setType')
            ->with(TableBuilder::TYPE_PAGINATE);

        $table->expects($this->once())
            ->method('renderLayout')
            ->with('default');

        $table->setSettings($settings);

        $table->renderTable();
    }

    /**
     * Test renderTable default
     */
    public function testRenderTableDefault(): void
    {
        $settings = [];

        $table = $this->getMockTableBuilder(['setType', 'renderLayout']);

        $table->expects($this->once())
            ->method('setType')
            ->with(TableBuilder::TYPE_DEFAULT);

        $table->expects($this->once())
            ->method('renderLayout')
            ->with('default');

        $table->setSettings($settings);

        $table->renderTable();
    }

    /**
     * Test renderLayout
     */
    public function testRenderLayout(): void
    {
        $name = 'foo';

        $table = $this->getMockTableBuilder(['getContentHelper']);

        $mockContentHelper = $this->createPartialMock(ContentHelper::class, ['renderLayout']);

        $mockContentHelper->expects($this->once())
            ->method('renderLayout')
            ->with($name)
            ->willReturn($name);

        $table->expects($this->once())
            ->method('getContentHelper')
            ->willReturn($mockContentHelper);

        $this->assertEquals($name, $table->renderLayout($name));
    }

    /**
     * Test renderTotal Without pagination
     */
    public function testRenderTotalWithoutPagination(): void
    {
        $table = $this->getConcreteTableBuilder();

        $table->setType(TableBuilder::TYPE_CRUD);

        $this->assertEquals('', $table->renderTotal());
    }

    /**
     * Test renderTotal With pagination
     */
    public function testRenderTotalWithPagination(): void
    {
        $total = 10;

        $expectedTotal = 10;

        $mockContentHelper = $this->createPartialMock(ContentHelper::class, ['replaceContent']);

        $mockContentHelper->expects($this->once())
            ->method('replaceContent')
            ->with(' {{[elements/total]}}', ['total' => $expectedTotal])
            ->willReturn($expectedTotal);

        $table = $this->getMockTableBuilder(['getContentHelper', 'shouldPaginate']);

        $table->expects($this->once())
            ->method('getContentHelper')
            ->willReturn($mockContentHelper);

        $table->expects($this->once())
            ->method('shouldPaginate')
            ->willReturn(true);

        $table->setTotal($total);

        $this->assertEquals($expectedTotal, $table->renderTotal());
    }

    /**
     * Test renderTotal With pagination With 1 result
     */
    public function testRenderTotalWithPaginationWith1(): void
    {
        $total = 1;

        $expectedTotal = 1;

        $mockContentHelper = $this->createPartialMock(ContentHelper::class, ['replaceContent']);

        $mockContentHelper->expects($this->once())
            ->method('replaceContent')
            ->with(' {{[elements/total]}}', ['total' => $expectedTotal])
            ->willReturn($expectedTotal);

        $table = $this->getMockTableBuilder(['getContentHelper', 'shouldPaginate']);

        $table->expects($this->once())
            ->method('getContentHelper')
            ->willReturn($mockContentHelper);

        $table->expects($this->once())
            ->method('shouldPaginate')
            ->willReturn(true);

        $table->setTotal($total);

        $this->assertEquals($expectedTotal, $table->renderTotal());
    }

    /**
     * Test renderTotal Without pagination but with showTotal setting
     */
    public function testRenderTotalWithoutPaginationWithShowTotal(): void
    {
        $total = 10;
        $expectedTotal = 10;

        $mockContentHelper = $this->createPartialMock(ContentHelper::class, ['replaceContent']);

        $mockContentHelper->expects($this->once())
            ->method('replaceContent')
            ->with(' {{[elements/total]}}', ['total' => $expectedTotal])
            ->willReturn($expectedTotal);

        $table = m::mock(TableBuilder::class)->makePartial()->shouldAllowMockingProtectedMethods();

        $table->expects('getContentHelper')->withNoArgs()->andReturn($mockContentHelper);
        $table->expects('shouldPaginate')->withNoArgs()->andReturnFalse();
        $table->expects('getSetting')->with('overrideTotal', false)->andReturnFalse();
        $table->expects('getSetting')->with('showTotal', false)->andReturnTrue();

        $table->setTotal($total);

        $this->assertEquals($expectedTotal, $table->renderTotal());
    }

    /**
     * Test renderTotal override
     */
    public function testRenderTotalWithOverride(): void
    {
        $total = 10;
        $expectedTotal = '';

        $table = $this->getMockTableBuilder(['getSetting']);

        $table->expects($this->once())
            ->method('getSetting')
            ->with('overrideTotal', false)
            ->willReturn(true);

        $table->setTotal($total);

        $this->assertEquals($expectedTotal, $table->renderTotal());
    }

    /**
     * Test renderActions With Pagination
     */
    public function testRenderActionsWithoutCrud(): void
    {
        $table = $this->getConcreteTableBuilder();

        $table->setType(TableBuilder::TYPE_PAGINATE);

        $this->assertEquals('', $table->renderActions());
    }

    /**
     * Test renderActions without actions
     */
    public function testRenderActionsWithoutActions(): void
    {
        $settings = [
            'crud' => []
        ];

        $table = $this->getConcreteTableBuilder();

        $table->setType(TableBuilder::TYPE_CRUD);

        $table->setSettings($settings);

        $this->assertEquals('', $table->renderActions());
    }

    public function testTrimActionsHaveRows(): void
    {
        $settings = [
            'crud' => [
                'actions' => [
                    'action_1' => [
                        'requireRows' => true,
                    ],
                    'action_2' => [
                        'requireRows' => false,
                    ],
                ],
            ]
        ];

        $mockContentHelper = m::mock(\Common\Service\Table\ContentHelper::class);
        $mockContentHelper
            ->shouldReceive('replaceContent')
            ->times(2)
            ->with('{{[elements/actionButton]}}', m::any())
            ->andReturnUsing(
                static fn($content, $details) => $details['name']
            );
        $mockContentHelper
            ->shouldReceive('replaceContent')
            ->once()
            ->with(
                '{{[elements/actionContainer]}}',
                [
                    'content' => 'action_1action_2',
                ]
            );

        $table = $this->getMockTableBuilder(['getContentHelper']);
        $table
            ->setType(TableBuilder::TYPE_CRUD)
            ->setRows(['HAVE ROWS'])
            ->setSettings($settings);

        $table
            ->method('getContentHelper')
            ->willReturn($mockContentHelper);

        $table->renderActions();
    }

    public function testTrimActionsReadOnlyUser(): void
    {
        $settings = [
            'crud' => [
                'actions' => [
                    'action_1' => [
                    ],
                    'action_3' => [
                        'keepForReadOnly' => true,
                    ],
                    'action_4' => [
                        'keepForReadOnly' => false,
                    ],
                ],
            ]
        ];

        $mockContentHelper = m::mock(\Common\Service\Table\ContentHelper::class);
        $mockContentHelper
            ->shouldReceive('replaceContent')
            ->with('{{[elements/actionButton]}}', m::any())
            ->andReturnUsing(
                static fn($content, $details) => $details['name']
            );
        $mockContentHelper
            ->shouldReceive('replaceContent')
            ->once()
            ->with(
                '{{[elements/actionContainer]}}',
                [
                    'content' => 'action_3',
                ]
            );

        $table = $this->getMockTableBuilder(['getContentHelper', 'isInternalReadOnly']);
        $table
            ->setType(TableBuilder::TYPE_CRUD)
            ->setRows([])
            ->setSettings($settings);

        $table
            ->method('getContentHelper')
            ->willReturn($mockContentHelper);

        $table->expects($this->exactly(2))
            ->method('isInternalReadOnly')
            ->willReturn(true);

        $table->renderActions();
    }

    public function testTrimActionsNoRows(): void
    {
        $settings = [
            'crud' => [
                'actions' => [
                    'action_1' => [
                        'requireRows' => true,
                    ],
                    'action_2' => [
                        'requireRows' => false,
                    ],
                    'action_3' => [
                    ],
                ],
            ]
        ];

        $mockContentHelper = m::mock(\Common\Service\Table\ContentHelper::class);
        $mockContentHelper
            ->shouldReceive('replaceContent')
            ->with('{{[elements/actionButton]}}', m::any())
            ->andReturnUsing(
                static fn($content, $details) => $details['name']
            );
        $mockContentHelper
            ->shouldReceive('replaceContent')
            ->once()
            ->with(
                '{{[elements/actionContainer]}}',
                [
                    'content' => 'action_2action_3',
                ]
            );

        $table = $this->getMockTableBuilder(['getContentHelper', 'isInternalReadOnly']);
        $table
            ->setType(TableBuilder::TYPE_CRUD)
            ->setRows([])
            ->setSettings($settings);

        $table
            ->method('getContentHelper')
            ->willReturn($mockContentHelper);

        $table
            ->method('isInternalReadOnly')
            ->willReturn(false);

        $table->renderActions();
    }

    public function testEmptySafetyTableRendersAddButtonWithErrorAnchorId(): void
    {
        $table = $this->getMockTableBuilder(
            ['isInternalReadOnly'],
            [
                $this->getMockServiceLocator(),
                $this->getMockPermissionService(),
                $this->getMockTranslator(),
                $this->getMockUrlHelperService(),
                ['tables' => ['partials' => ['html' => __DIR__ . '/../../../../../../Common/view/table/']]],
                $this->mockFormatterPluginManager,
            ]
        );
        $table->method('isInternalReadOnly')->willReturn(false);
        $config = require __DIR__ . '/../../../../../../Common/src/Common/Table/Tables/lva-safety.table.php';
        $table->setType(TableBuilder::TYPE_FORM_TABLE)
            ->setRows([])
            ->setSettings($config['settings']);

        $markup = $table->renderActions();

        self::assertStringContainsString('id="add"', $markup);
        self::assertStringContainsString('Add safety inspector', $markup);
    }

    /**
     * Test renderActions
     */
    public function testRenderActions(): void
    {
        $settings = [
            'crud' => [
                'actions' => [
                    'add' => [],
                    'edit' => [],
                    'foo' => [],
                    'bar' => [],
                    'cake' => [],
                    'baz' => [],
                ]
            ]
        ];

        $mockContentHelper = $this->createPartialMock(ContentHelper::class, ['replaceContent']);

        $mockContentHelper
            ->expects($this->once())
            ->method('replaceContent')
            ->with('{{[elements/actionContainer]}}')
            ->willReturnCallback(
                static function ($content, $vars) {
                    unset($content);
                    return $vars;
                }
            );

        $table = $this->getMockTableBuilder(['getContentHelper', 'renderButtonActions']);

        $table->setType(TableBuilder::TYPE_CRUD);
        $table->setSettings($settings);

        $table->expects($this->once())
            ->method('renderButtonActions')
            ->willReturn('EXPECTED');

        $table->expects($this->once())
            ->method('getContentHelper')
            ->willReturn($mockContentHelper);

        $this->assertEquals(['content' => 'EXPECTED'], $table->renderActions());
    }

    /**
     * Test renderActions With Dropdown
     */
    public function testRenderActionsWithDropdown(): void
    {
        $settings = [
            'crud' => [
                'actions' => [
                    'add' => [],
                    'edit' => [],
                    'foo' => [],
                    'bar' => [],
                    'cake' => [],
                    'baz' => [],
                    'top' => []
                ]
            ]
        ];

        $mockContentHelper = $this->createPartialMock(ContentHelper::class, ['replaceContent']);

        $mockContentHelper
            ->expects($this->once())
            ->method('replaceContent')
            ->with('{{[elements/actionContainer]}}')
            ->willReturnCallback(
                static function ($content, $vars) {
                    unset($content);
                    return $vars;
                }
            );

        $table = $this->getMockTableBuilder(['getContentHelper', 'renderDropdownActions']);

        $table->expects($this->once())
            ->method('renderDropdownActions')
            ->willReturn('DROPDOWN');

        $table->expects($this->once())
            ->method('getContentHelper')
            ->willReturn($mockContentHelper);

        $table->setType(TableBuilder::TYPE_CRUD);

        $table->setSettings($settings);

        $this->assertEquals(['content' => 'DROPDOWN'], $table->renderActions());
    }

    /**
     * Test renderActions with format override
     * (Default behaviour is dropdown for > 4 actions)
     */
    public function testRenderActionsWithFormatOverrideButtons(): void
    {
        $settings = [
            'crud' => [
                'actions' => [
                    'add' => [],
                    'edit' => [],
                    'foo' => [],
                    'bar' => [],
                    'cake' => []
                ]
            ],
            'actionFormat' => 'buttons'
        ];

        $mockContentHelper = $this->createPartialMock(ContentHelper::class, ['replaceContent']);

        $mockContentHelper
            ->expects($this->once())
            ->method('replaceContent')
            ->with('{{[elements/actionContainer]}}')
            ->willReturnCallback(
                static function ($content, $vars) {
                    unset($content);
                    return $vars;
                }
            );

        $table = $this->getMockTableBuilder(['getContentHelper', 'renderButtonActions']);

        $table->expects($this->once())
            ->method('renderButtonActions')
            ->willReturn('BUTTONS');

        $table->expects($this->once())
            ->method('getContentHelper')
            ->willReturn($mockContentHelper);

        $table->setType(TableBuilder::TYPE_CRUD);

        $table->setSettings($settings);

        $this->assertEquals(['content' => 'BUTTONS'], $table->renderActions());
    }

    /**
     * Test renderActions with format override
     * (Default behaviour is buttons for <= 4 actions)
     */
    public function testRenderActionsWithFormatOverrideDropdown(): void
    {
        $settings = [
            'crud' => [
                'actions' => [
                    'foo' => [],
                    'bar' => [],
                ]
            ],
            'actionFormat' => 'dropdown'
        ];

        $mockContentHelper = $this->createPartialMock(ContentHelper::class, ['replaceContent']);

        $mockContentHelper
            ->expects($this->once())
            ->method('replaceContent')
            ->with('{{[elements/actionContainer]}}')
            ->willReturnCallback(
                static function ($content, $vars) {
                    unset($content);
                    return $vars;
                }
            );

        $table = $this->getMockTableBuilder(['getContentHelper', 'renderDropdownActions']);

        $table->expects($this->once())
            ->method('renderDropdownActions')
            ->willReturn('DROPDOWN');

        $table->expects($this->once())
            ->method('getContentHelper')
            ->willReturn($mockContentHelper);

        $table->setType(TableBuilder::TYPE_CRUD);

        $table->setSettings($settings);

        $this->assertEquals(['content' => 'DROPDOWN'], $table->renderActions());
    }

    /**
     * Test renderAttributes
     */
    public function testRenderAttributes(): void
    {
        $attributes = [];

        $mockContentHelper = $this->createPartialMock(ContentHelper::class, ['renderAttributes']);

        $mockContentHelper->expects($this->once())
            ->method('renderAttributes')
            ->with($attributes);

        $table = $this->getMockTableBuilder(['getContentHelper']);

        $table->expects($this->once())
            ->method('getContentHelper')
            ->willReturn($mockContentHelper);

        $table->renderAttributes($attributes);
    }

    /**
     * Test renderAttributes without attributes
     */
    public function testRenderAttributesWithoutAttributes(): void
    {
        $mockContentHelper = $this->createPartialMock(ContentHelper::class, ['renderAttributes']);

        $mockContentHelper->expects($this->once())
            ->method('renderAttributes')
            ->with([]);

        $table = $this->getMockTableBuilder(['getContentHelper']);

        $table->expects($this->once())
            ->method('getContentHelper')
            ->willReturn($mockContentHelper);

        $table->renderAttributes();
    }

    /**
     * Test renderDropdownActions
     */
    public function testRenderDropdownActions(): void
    {
        $actions = [
            [
                'foo1' => 'bar1'
            ],
            [
                'foo2' => 'bar2'
            ]
        ];

        $mockContentHelper = m::mock(ContentHelper::class)->makePartial();

        $mockContentHelper->expects('replaceContent')
            ->with('{{[elements/actionOption]}}', ['foo1' => 'bar1'])
            ->andReturn('option1');

        $mockContentHelper->expects('replaceContent')
            ->with('{{[elements/actionOption]}}', ['foo2' => 'bar2'])
            ->andReturn('option2');

        $mockContentHelper->expects('replaceContent')
            ->with('{{[elements/actionSelect]}}', ['option' => 'option1option2', 'action_field_name' => 'action'])
            ->andReturn('content');

        $table = $this->getMockTableBuilder(['getContentHelper']);

        $table
            ->method('getContentHelper')
            ->willReturn($mockContentHelper);

        $this->assertEquals('content', $table->renderDropdownActions($actions));
    }

    /**
     * Test renderButtonActions
     */
    public function testRenderButtonActions(): void
    {
        $actions = [
            [
                'foo1' => 'bar1'
            ],
            [
                'foo2' => 'bar2'
            ]
        ];

        $mockContentHelper = m::mock(ContentHelper::class);

        $mockContentHelper->expects('replaceContent')
            ->with('{{[elements/actionButton]}}', ['foo1' => 'bar1']);

        $mockContentHelper->expects('replaceContent')
            ->with('{{[elements/actionButton]}}', ['foo2' => 'bar2']);

        $table = $this->getMockTableBuilder(['getContentHelper']);

        $table
            ->method('getContentHelper')
            ->willReturn($mockContentHelper);

        $table->renderButtonActions($actions);
    }

    /**
     * Test renderButtonActions with collapseAt value set
     */
    public function testRenderButtonActionsCollapse(): void
    {
        $actions = [
            [
                'foo' => 'bar'
            ],
            [
                'bar' => 'cake'
            ],
            [
                'action_3' => 'unit_1|',
            ],
            [
                'action_4' => 'unit_2|',
            ],
        ];

        $mockContentHelper = m::mock(\Common\Service\Table\ContentHelper::class);
        $mockContentHelper
            ->shouldReceive('replaceContent')
            ->times(4)
            ->with('{{[elements/actionButton]}}', m::any())
            ->andReturnUsing(
                static fn($content, $details) => key($details) . '-' . current($details)
            );
        $mockContentHelper
            ->shouldReceive('replaceContent')
            ->with(
                '{{[elements/moreActions]}}',
                [
                    'content' => 'action_3-unit_1|action_4-unit_2|',
                    'label' => self::TRANSLATED . 'table_button_more_actions',
                ]
            );

        $table = $this->getMockTableBuilder(['getContentHelper']);

        $table
            ->method('getContentHelper')
            ->willReturn($mockContentHelper);

        $table->renderButtonActions($actions, 2);
    }

    /**
     * Test renderFooter Without pagination
     */
    public function testRenderFooterWithoutPagination(): void
    {
        $table = $this->getConcreteTableBuilder();

        $table->setType(TableBuilder::TYPE_CRUD);

        $this->assertEquals('', $table->renderFooter());
    }

    /**
     * Test renderFooter
     */
    public function testRenderFooter(): void
    {
        $settings = [
            'paginate' => [
                'limit' => [
                    'options' => [10, 20, 30]
                ]
            ]
        ];

        $table = $this->getMockTableBuilder(['renderLayout']);

        $table->expects($this->once())
            ->method('renderLayout')
            ->with('pagination');

        $table->setSettings($settings);

        $table->setType(TableBuilder::TYPE_PAGINATE);

        $table->setLimit(10);

        $table->setTotal(100);

        $table->renderFooter();
    }

    /**
     * Test renderLimitOptions Without limit options
     */
    #[\PHPUnit\Framework\Attributes\Depends('testRenderLimitOptionsIsDefined')]
    public function testRenderLimitOptionsWithoutLimitOptions(): void
    {
        $settings = [
            'paginate' => [
                'limit' => [
                    'options' => []
                ]
            ]
        ];

        $table = $this->getConcreteTableBuilder();

        $table->setSettings($settings);

        $this->assertEquals('', $table->renderLimitOptions());
    }

    /**
     * Test renderLimitOptions
     */
    #[\PHPUnit\Framework\Attributes\Depends('testRenderLimitOptionsIsDefined')]
    public function testRenderLimitOptions(): void
    {
        $settings = [
            'paginate' => [
                'limit' => [
                    'options' => [
                        10, 20, 30
                    ]
                ]
            ]
        ];

        $mockContentHelper = m::mock(ContentHelper::class)->makePartial();

        $mockContentHelper->expects('replaceContent')
            ->with('{{[elements/limitLink]}}', ['option' => '10', 'link' => ''])
            ->andReturn('10');

        $mockContentHelper->expects('replaceContent')
            ->with('{{[elements/limitOption]}}', ['class' => PaginationHelper::CLASS_PAGINATION_ITEM_CURRENT, 'option' => '10']);

        $mockContentHelper->expects('replaceContent')
            ->with('{{[elements/limitLink]}}', ['option' => '20', 'link' => ''])
            ->andReturn('20');

        $mockContentHelper->expects('replaceContent')
            ->with('{{[elements/limitOption]}}', ['class' => '', 'option' => '20']);

        $mockContentHelper->expects('replaceContent')
            ->with('{{[elements/limitLink]}}', ['option' => '30', 'link' => ''])
            ->andReturn('30');

        $mockContentHelper->expects('replaceContent')
            ->with('{{[elements/limitOption]}}', ['class' => '', 'option' => '30']);

        $mockUrl = $this->createPartialMock(Url::class, ['fromRoute']);

        $table = $this->getMockTableBuilder(['getContentHelper', 'getUrl']);

        $table
            ->method('getContentHelper')
            ->willReturn($mockContentHelper);

        $table
            ->method('getUrl')
            ->willReturn($mockUrl);

        $table->setSettings($settings);

        $table->setLimit(10);

        $this->assertEquals('', $table->renderLimitOptions());
    }

    /**
     * Test renderLimitOptions with query enabled
     */
    #[\PHPUnit\Framework\Attributes\Depends('testRenderLimitOptionsIsDefined')]
    public function testRenderLimitOptionsWithQueryEnabled(): void
    {
        $settings = [
            'paginate' => [
                'limit' => [
                    'options' => [
                        10, 20, 30
                    ]
                ]
            ]
        ];

        $mockContentHelper = m::mock(ContentHelper::class);

        $mockContentHelper->expects('replaceContent')
            ->with('{{[elements/limitLink]}}', ['option' => '10', 'link' => '?foo=bar&page=1&limit=30'])
            ->andReturn('10');

        $mockContentHelper->expects('replaceContent')
            ->with('{{[elements/limitOption]}}', ['class' => PaginationHelper::CLASS_PAGINATION_ITEM_CURRENT, 'option' => '10']);

        $mockContentHelper->expects('replaceContent')
            ->with('{{[elements/limitLink]}}', ['option' => '20', 'link' => '?foo=bar&page=1&limit=30'])
            ->andReturn('20');

        $mockContentHelper->expects('replaceContent')
            ->with('{{[elements/limitOption]}}', ['class' => '', 'option' => '20']);

        $mockContentHelper->expects('replaceContent')
            ->with('{{[elements/limitLink]}}', ['option' => '30', 'link' => '?foo=bar&page=1&limit=30'])
            ->andReturn('30');

        $mockContentHelper->expects('replaceContent')
            ->with('{{[elements/limitOption]}}', ['class' => '', 'option' => '30']);

        $mockQuery = [
            'foo' => 'bar',
            'page' => '1',
            'limit' => '30'
        ];

        $mockUrl = $this->createPartialMock(Url::class, ['fromRoute']);
        $mockUrl
            ->method('fromRoute')
            ->willReturn('?' . http_build_query($mockQuery));

        $table = $this->getMockTableBuilder(['getContentHelper', 'getQuery', 'getUrl']);

        $table
            ->method('getContentHelper')
            ->willReturn($mockContentHelper);

        $table
            ->method('getQuery')
            ->willReturn($mockQuery);

        $table
            ->method('getUrl')
            ->willReturn($mockUrl);

        $table->setSettings($settings);

        $table->setLimit(10);

        $this->assertEquals('', $table->renderLimitOptions());
    }

    #[\PHPUnit\Framework\Attributes\Depends('renderPageOptionsIsDefined')]
    public function testRenderPageOptionsWithoutOptions(): void
    {
        $options = [
            'previous' => [],
            'next' => [],
            'links' => [],
        ];

        $mockPaginationHelper = $this->createPartialMock(PaginationHelper::class, ['getOptions']);

        $mockPaginationHelper->expects($this->once())
            ->method('getOptions')
            ->willReturn($options);

        $table = $this->getMockTableBuilder(['getPaginationHelper']);

        $table->expects($this->once())
            ->method('getPaginationHelper')
            ->willReturn($mockPaginationHelper);

        $this->assertEquals('', $table->renderPageOptions());
    }

    #[\PHPUnit\Framework\Attributes\Depends('renderPageOptionsIsDefined')]
    public function testRenderPageOptions(): void
    {
        $options = [
            'previous' => [
                'page' => 1,
                'limit' => 10,
                'link' => '',
            ],
            'links' => [
                2 => [
                    'page' => 2,
                    'label' => '2',
                    'link' => '',
                ],
                'ellipse' => [
                    'page' => null,
                    'label' => '...',
                ],
                3 => [
                    'page' => 3,
                    'label' => '3',
                    'link' => '',
                ],
            ],
            'next' => [
                'page' => 4,
                'limit' => 10,
                'link' => '',
            ],
        ];

        $mockPaginationHelper = $this->createPartialMock(PaginationHelper::class, ['getOptions']);

        $mockPaginationHelper->expects($this->once())
            ->method('getOptions')
            ->willReturn($options);

        $mockUrl = $this->createPartialMock(Url::class, ['fromRoute']);

        $mockContentHelper = m::mock(ContentHelper::class);

        $paginationLinkPrevious = '[paginationLinkPrevious]';
        $mockContentHelper->expects('replaceContent')
            ->with('{{[elements/paginationPrevious]}}', $options['previous'])
            ->andReturn($paginationLinkPrevious);

        $paginationLinkNext = '[paginationLinkNext]';
        $mockContentHelper->expects('replaceContent')
            ->with('{{[elements/paginationNext]}}', $options['next'])
            ->andReturn($paginationLinkNext);

        $mockContentHelper->expects('replaceContent')
            ->with('{{[elements/paginationEllipses]}}', $options['links']['ellipse'])
            ->andReturn('[paginationLinkEllipse]');

        $mockContentHelper->expects('replaceContent')
            ->with('{{[elements/paginationLink]}}', $options['links'][2])
            ->andReturn('[paginationLink1]');

        $mockContentHelper->expects('replaceContent')
            ->with('{{[elements/paginationLink]}}', $options['links'][3])
            ->andReturn('[paginationLink2]');

        $mockContentHelper->expects('replaceContent')
            ->with(
                '{{[elements/paginationItem]}}',
                [
                    'class' => '',
                    'page' => 2,
                    'label' => '2',
                    'link' => '',
                    'option' => '[paginationLink1]',
                ]
            )
            ->andReturn('[linkedPaginationItem1]');

        $mockContentHelper->expects('replaceContent')
            ->with(
                '{{[elements/paginationItem]}}',
                [
                    'class' => '',
                    'page' => 3,
                    'label' => '3',
                    'link' => '',
                    'option' => '[paginationLink2]',
                ]
            )
            ->andReturn('[linkedPaginationItem2]');

        $expectedListContents = '[linkedPaginationItem1][paginationLinkEllipse][linkedPaginationItem2]';
        $expectedListsMarkup = '<ul>' . $expectedListContents . '</ul>';

        $mockContentHelper->expects('replaceContent')
            ->with('{{[elements/paginationList]}}', ['items' => $expectedListContents])
            ->andReturn($expectedListsMarkup);

        $table = $this->getMockTableBuilder(['getPaginationHelper', 'getUrl', 'getContentHelper']);

        $table->setPage(2);

        $table->expects($this->once())
            ->method('getPaginationHelper')
            ->willReturn($mockPaginationHelper);

        $table->expects($this->exactly(4))
            ->method('getUrl')
            ->willReturn($mockUrl);

        $table
            ->method('getContentHelper')
            ->willReturn($mockContentHelper);

        $this->assertEquals(
            $paginationLinkPrevious . $expectedListsMarkup . $paginationLinkNext,
            $table->renderPageOptions()
        );
    }

    /**
     * Test renderHeaderColumn Without options
     */
    public function testRenderHeaderColumnWithoutOptions(): void
    {
        $column = [];

        $mockContentHelper = $this->createPartialMock(ContentHelper::class, ['replaceContent']);

        $mockContentHelper->expects($this->once())
            ->method('replaceContent')
            ->with('{{[elements/th]}}');

        $table = $this->getMockTableBuilder(['getContentHelper']);

        $table
            ->method('getContentHelper')
            ->willReturn($mockContentHelper);

        $table->renderHeaderColumn($column);
    }

    /**
     * Test renderHeaderColumn With custom content
     */
    public function testRenderHeaderColumnWithCustomContent(): void
    {
        $column = [];

        $mockContentHelper = $this->createPartialMock(ContentHelper::class, ['replaceContent']);

        $mockContentHelper->expects($this->once())
            ->method('replaceContent')
            ->with('{{[elements/foo]}}');

        $table = $this->getMockTableBuilder(['getContentHelper']);

        $table
            ->method('getContentHelper')
            ->willReturn($mockContentHelper);

        $table->renderHeaderColumn($column, '{{[elements/foo]}}');
    }

    /**
     * Test renderHeaderColumn With sort current order asc
     */
    public function testRenderHeaderColumnWithSortCurrentOrderAsc(): void
    {
        $column = [
            'sort' => 'foo'
        ];

        $expectedColumn = [
            'sort' => 'foo',
            'scope' => 'col',
            'class' => TableBuilder::CLASS_TABLE_HEADER . ' sortable ascending',
            'ariaSort' => ' aria-sort="ascending"',
            'order' => 'DESC',
            'link' => 'LINK'
        ];

        $mockContentHelper = m::mock(ContentHelper::class);

        $mockContentHelper->expects('replaceContent')
            ->with('{{[elements/sortColumn]}}', $expectedColumn)
            ->andReturn('[generatedSortColumn]');

        $mockContentHelper->expects('replaceContent')
            ->with(
                '{{[elements/foo]}}',
                [
                    'sort' => 'foo',
                    'scope' => 'col',
                    'class' => TableBuilder::CLASS_TABLE_HEADER . ' sortable ascending',
                    'ariaSort' => ' aria-sort="ascending"',
                    'order' => 'DESC',
                    'link' => 'LINK',
                    'title' => '[generatedSortColumn]'
                ]
            )
            ->andReturn('[generatedFoo]');

        $mockUrl = $this->createPartialMock(Url::class, ['fromRoute']);

        $mockUrl->expects($this->once())
            ->method('fromRoute')
            ->willReturn('LINK');

        $table = $this->getMockTableBuilder(['getContentHelper', 'getUrl']);

        $table->expects($this->once())
            ->method('getUrl')
            ->willReturn($mockUrl);

        $table
            ->method('getContentHelper')
            ->willReturn($mockContentHelper);

        $table->setSort('foo');
        $table->setOrder('ASC');

        $this->assertEquals(
            '[generatedFoo]',
            $table->renderHeaderColumn($column, '{{[elements/foo]}}')
        );
    }

    /**
     * Test renderHeaderColumn With sort current order desc
     */
    public function testRenderHeaderColumnWithSortCurrentOrderDesc(): void
    {
        $column = [
            'sort' => 'foo'
        ];

        $expectedColumn = [
            'sort' => 'foo',
            'scope' => 'col',
            'class' => TableBuilder::CLASS_TABLE_HEADER . ' sortable descending',
            'ariaSort' => ' aria-sort="descending"',
            'order' => 'ASC',
            'link' => 'LINK'
        ];

        $mockContentHelper = m::mock(ContentHelper::class);

        $mockContentHelper->expects('replaceContent')
            ->with('{{[elements/sortColumn]}}', $expectedColumn)
            ->andReturn('[generatedSortColumn]');

        $mockContentHelper->expects('replaceContent')
            ->with(
                '{{[elements/foo]}}',
                [
                    'sort' => 'foo',
                    'scope' => 'col',
                    'class' => TableBuilder::CLASS_TABLE_HEADER . ' sortable descending',
                    'ariaSort' => ' aria-sort="descending"',
                    'order' => 'ASC',
                    'link' => 'LINK',
                    'title' => '[generatedSortColumn]',
                ]
            )
            ->andReturn('[generatedFoo]');

        $mockUrl = $this->createPartialMock(Url::class, ['fromRoute']);

        $mockUrl->expects($this->once())
            ->method('fromRoute')
            ->willReturn('LINK');

        $table = $this->getMockTableBuilder(['getContentHelper', 'getUrl']);

        $table->expects($this->once())
            ->method('getUrl')
            ->willReturn($mockUrl);

        $table
            ->method('getContentHelper')
            ->willReturn($mockContentHelper);

        $table->setSort('foo');
        $table->setOrder('DESC');

        $this->assertEquals(
            '[generatedFoo]',
            $table->renderHeaderColumn($column, '{{[elements/foo]}}')
        );
    }

    /**
     * Test renderHeaderColumn With sort
     */
    public function testRenderHeaderColumnWithSort(): void
    {
        $column = [
            'sort' => 'foo'
        ];

        $expectedColumn = [
            'sort' => 'foo',
            'scope' => 'col',
            'class' => TableBuilder::CLASS_TABLE_HEADER . ' sortable',
            'order' => 'ASC',
            'link' => 'LINK'
        ];

        $mockContentHelper = m::mock(ContentHelper::class);

        $mockContentHelper->expects('replaceContent')
            ->with('{{[elements/sortColumn]}}', $expectedColumn)
            ->andReturn('[generatedSortColumn]');

        $mockContentHelper->expects('replaceContent')
            ->with(
                '{{[elements/foo]}}',
                [
                    'sort' => 'foo',
                    'scope' => 'col',
                    'class' => TableBuilder::CLASS_TABLE_HEADER . ' sortable',
                    'order' => 'ASC',
                    'link' => 'LINK',
                    'title' => '[generatedSortColumn]',
                ]
            )
            ->andReturn('[generatedFoo]');

        $mockUrl = $this->createPartialMock(Url::class, ['fromRoute']);

        $mockUrl->expects($this->once())
            ->method('fromRoute')
            ->willReturn('LINK');

        $table = $this->getMockTableBuilder(['getContentHelper', 'getUrl']);

        $table->expects($this->once())
            ->method('getUrl')
            ->willReturn($mockUrl);

        $table
            ->method('getContentHelper')
            ->willReturn($mockContentHelper);

        $table->setSort('bar');
        $table->setOrder('DESC');

        $this->assertEquals(
            '[generatedFoo]',
            $table->renderHeaderColumn($column, '{{[elements/foo]}}')
        );
    }

    /**
     * Test renderHeaderColumn With pre-set width
     */
    public function testRenderHeaderColumnWithWidthAndTitle(): void
    {
        $column = [
            'width' => 'checkbox',
            'title' => 'Title',
        ];

        $expectedColumn = [
            'width' => '24px',
            'title' => self::TRANSLATED . 'Title',
            'scope' => 'col',
            'class' => TableBuilder::CLASS_TABLE_HEADER,
        ];

        $mockContentHelper = $this->createPartialMock(ContentHelper::class, ['replaceContent']);

        $mockContentHelper->expects($this->once())
            ->method('replaceContent')
            ->with('{{[elements/th]}}', $expectedColumn);

        $table = $this->getMockTableBuilder(['getContentHelper']);

        $table
            ->method('getContentHelper')
            ->willReturn($mockContentHelper);

        $table->renderHeaderColumn($column);
    }

    /**
     * Test renderHeaderColumn when disabled
     */
    public function testRenderHeaderColumnWhenDisabled(): void
    {
        $column = [
            'hideWhenDisabled' => true
        ];

        $table = $this->getMockTableBuilder(['getContentHelper']);
        $table->setDisabled(true);

        $response = $table->renderHeaderColumn($column);

        $this->assertEquals(null, $response);
    }


    /**
     * Test renderHeaderColumn with alignment
     */
    public function testRenderHeaderColumnWithAlign(): void
    {
        $column = [
            'align' => 'right',
        ];

        $expectedColumn = [
            'class' => TableBuilder::CLASS_TABLE_HEADER . ' right',
            'scope' => 'col'
        ];

        $mockContentHelper = $this->createPartialMock(ContentHelper::class, ['replaceContent']);

        $mockContentHelper->expects($this->once())
            ->method('replaceContent')
            ->with('{{[elements/th]}}', $expectedColumn);

        $table = $this->getMockTableBuilder(['getContentHelper']);

        $table
            ->method('getContentHelper')
            ->willReturn($mockContentHelper);

        $table->renderHeaderColumn($column);
    }


    /**
     * Test renderHeaderColumn with sort and alignment
     */
    public function testRenderHeaderColumnWithSortAndAlign(): void
    {
        $column = [
            'sort' => 'foo',
            'align' => 'right',
        ];

        $expectedColumn = [
            'class' => TableBuilder::CLASS_TABLE_HEADER . ' right sortable',
            'sort' => 'foo',
            'scope' => 'col',
            'order' => 'ASC',
            'link' => 'LINK',
        ];

        $mockContentHelper = m::mock(ContentHelper::class);

        $mockContentHelper->expects('replaceContent')
            ->with('{{[elements/sortColumn]}}', $expectedColumn)
            ->andReturn('[generatedSortColumn]');

        $mockContentHelper->expects('replaceContent')
            ->with(
                '{{[elements/th]}}',
                [
                    'sort' => 'foo',
                    'scope' => 'col',
                    'class' => TableBuilder::CLASS_TABLE_HEADER . ' right sortable',
                    'order' => 'ASC',
                    'link' => 'LINK',
                    'title' => '[generatedSortColumn]',
                ]
            )
            ->andReturn('[generatedTh]');

        $mockUrl = $this->createPartialMock(Url::class, ['fromRoute']);

        $mockUrl->expects($this->once())
            ->method('fromRoute')
            ->willReturn('LINK');

        $table = $this->getMockTableBuilder(['getContentHelper', 'getUrl']);

        $table
            ->method('getContentHelper')
            ->willReturn($mockContentHelper);

        $table->expects($this->once())
            ->method('getUrl')
            ->willReturn($mockUrl);

        $this->assertEquals(
            '[generatedTh]',
            $table->renderHeaderColumn($column)
        );
    }

    /**
     * Test renderBodyColumn when disabled
     */
    public function testRenderBodyColumnWhenDisabled(): void
    {
        $column = [
            'hideWhenDisabled' => true
        ];

        $table = $this->getMockTableBuilder(['getContentHelper']);
        $table->setDisabled(true);

        $response = $table->renderBodyColumn([], $column);

        $this->assertEquals(null, $response);
    }

    /**
     * Test renderHeaderColumn when incorrect permission set
     */
    public function testRenderHeaderColumnWhenPermissionWontAllow(): void
    {
        $column = [
            'permissionRequisites' => ['incorrectPermission']
        ];

        $table = $this->getMockTableBuilder(['getContentHelper']);

        $response = $table->renderHeaderColumn($column);

        $this->assertEquals(null, $response);
    }

    /**
     * Test renderBodyColumn when incorrect permission set
     */
    public function testRenderBodyColumnWhenPermissionWontAllow(): void
    {
        $column = [
            'permissionRequisites' => ['incorrectPermission']
        ];

        $table = $this->getMockTableBuilder(['getContentHelper']);

        $response = $table->renderBodyColumn([], $column);

        $this->assertEquals(null, $response);
    }

    /**
     * Test renderHeaderColumn when correct permission set
     */
    public function testRenderHeaderColumnWhenPermissionWillAllow(): void
    {
        $column = [
            'permissionRequisites' => ['correctPermission']
        ];

        $mockContentHelper = $this->createPartialMock(ContentHelper::class, ['replaceContent']);
        $mockContentHelper->expects($this->once())
            ->method('replaceContent');

        $mockAuthService = $this->createPartialMock(Permission::class, ['isGranted']);

        $mockAuthService->expects($this->once())
            ->method('isGranted')
            ->willReturn(true);

        $constructorArgs = [
            $this->getMockServiceLocator(),
            $mockAuthService,
            $this->getMockTranslator(),
            $this->getMockUrlHelperService(),
            $this->getMockConfig(),
            $this->mockFormatterPluginManager
        ];

        $table = $this->getMockTableBuilder(['getContentHelper'], $constructorArgs);

        $table
            ->method('getContentHelper')
            ->willReturn($mockContentHelper);

        $response = $table->renderHeaderColumn($column);

        $this->assertEquals(null, $response);
    }

    /**
     * Test renderBodyColumn when correct permission set
     */
    public function testRenderBodyColumnWhenPermissionWillAllow(): void
    {
        $column = [
            'permissionRequisites' => ['correctPermission']
        ];

        $mockContentHelper = $this->createPartialMock(ContentHelper::class, ['replaceContent']);
        $mockContentHelper->expects($this->once())
            ->method('replaceContent');

        $mockAuthService = $this->createPartialMock(Permission::class, ['isGranted']);

        $mockAuthService->expects($this->once())
            ->method('isGranted')
            ->willReturn(true);

        $constructorArgs = [
            $this->getMockServiceLocator(),
            $mockAuthService,
            $this->getMockTranslator(),
            $this->getMockUrlHelperService(),
            $this->getMockConfig(),
            $this->mockFormatterPluginManager
        ];

        $table = $this->getMockTableBuilder(['getContentHelper'], $constructorArgs);
        $table
            ->method('getContentHelper')
            ->willReturn($mockContentHelper);

        $response = $table->renderBodyColumn([], $column);

        $this->assertEquals(null, $response);
    }

    /**
     * Test renderBodyColumn With Empty Row With Empty Column
     */
    public function testRenderBodyColumnEmptyRowEmptyColumn(): void
    {
        $row = [];

        $column = [];

        $mockContentHelper = $this->createPartialMock(ContentHelper::class, ['replaceContent']);

        $mockContentHelper->expects($this->once())
            ->method('replaceContent')
            ->with('{{[elements/td]}}', ['content' => '', 'attrs' => ' class="' . TableBuilder::CLASS_TABLE_CELL . '"']);

        $table = $this->getMockTableBuilder(['getContentHelper']);

        $table
            ->method('getContentHelper')
            ->willReturn($mockContentHelper);

        $table->renderBodyColumn($row, $column);
    }

    /**
     * Test renderBodyColumn With Name
     */
    public function testRenderBodyColumnWithName(): void
    {
        $row = [
            'foo' => 'bar'
        ];

        $column = [
            'name' => 'foo'
        ];

        $mockContentHelper = $this->createPartialMock(ContentHelper::class, ['replaceContent']);

        $mockContentHelper->expects($this->once())
            ->method('replaceContent')
            ->with('{{[elements/td]}}', ['content' => 'bar', 'attrs' => ' class="' . TableBuilder::CLASS_TABLE_CELL . '"']);

        $table = $this->getMockTableBuilder(['getContentHelper']);

        $table
            ->method('getContentHelper')
            ->willReturn($mockContentHelper);

        $table->renderBodyColumn($row, $column);
    }

    /**
     * A column naming a to-many field renders an empty cell, not the word "Array"
     *
     * The report tables name collection fields directly — admin-cases-open-report's Outcome column
     * is `outcomes` — and rely on a formatter to flatten them. RefData returns '' for an empty
     * collection, which counts as no content and drops the raw array through to here. Escaping it
     * would stringify it, and (string)[] is "Array".
     */
    public function testRenderBodyColumnWithNameHoldingAnArray(): void
    {
        $row = [
            'outcomes' => []
        ];

        $column = [
            'name' => 'outcomes'
        ];

        $mockContentHelper = $this->createPartialMock(ContentHelper::class, ['replaceContent']);

        $mockContentHelper->expects($this->once())
            ->method('replaceContent')
            ->with('{{[elements/td]}}', ['content' => '', 'attrs' => ' class="' . TableBuilder::CLASS_TABLE_CELL . '"']);

        $table = $this->getMockTableBuilder(['getContentHelper']);

        $table
            ->method('getContentHelper')
            ->willReturn($mockContentHelper);

        $table->renderBodyColumn($row, $column);
    }

    /**
     * Test renderBodyColumn With Align
     */
    public function testRenderBodyColumnWithAlign(): void
    {
        $row = [
            'foo' => 'bar'
        ];

        $column = [
            'name' => 'foo',
            'align' => 'right',
        ];

        $mockContentHelper = $this->createPartialMock(ContentHelper::class, ['replaceContent']);

        $mockContentHelper->expects($this->once())
            ->method('replaceContent')
            ->with('{{[elements/td]}}', ['content' => 'bar', 'attrs' => ' class="' . TableBuilder::CLASS_TABLE_CELL . ' right"']);

        $table = $this->getMockTableBuilder(['getContentHelper']);

        $table
            ->method('getContentHelper')
            ->willReturn($mockContentHelper);

        $table->renderBodyColumn($row, $column);
    }

    /**
     * Test renderBodyColumn with data heading
     */
    public function testRenderBodyColumnWithDataHeading(): void
    {
        $row = [
            'foo' => 'bar'
        ];

        $column = [
            'name' => 'foo',
            'title' => '<div>Foo</div>',
        ];

        $mockContentHelper = $this->createPartialMock(ContentHelper::class, ['replaceContent']);

        $mockContentHelper->expects($this->once())
            ->method('replaceContent')
            ->with('{{[elements/td]}}', ['content' => 'bar', 'attrs' => ' class="' . TableBuilder::CLASS_TABLE_CELL . '" data-heading="_TRSLTD_Foo"']);

        $table = $this->getMockTableBuilder(['getContentHelper', 'getColumns']);

        $table
            ->method('getContentHelper')
            ->willReturn($mockContentHelper);

        $table->expects($this->once())
            ->method('getColumns')
            ->willReturn([$column]);

        $table->renderBodyColumn($row, $column);
    }

    /**
     * Test renderBodyColumn with data custom attributes
     */
    public function testRenderBodyColumnWithAttributes(): void
    {
        $row = [
            'foo' => 'bar'
        ];

        $column = [
            'name' => 'foo',
            'align' => 'centre'
        ];

        $customAttributes = ['colspan' => '2', 'class' => 'a-class', 'data-empty' => ' '];

        $mockContentHelper = $this->createPartialMock(ContentHelper::class, ['replaceContent']);

        $mockContentHelper->expects($this->once())
            ->method('replaceContent')
            ->with('{{[elements/td]}}', ['content' => 'bar', 'attrs' => ' class="' . TableBuilder::CLASS_TABLE_CELL . ' centre a-class" colspan="2"']);

        $table = $this->getMockTableBuilder(['getContentHelper', 'getColumns']);

        $table
            ->method('getContentHelper')
            ->willReturn($mockContentHelper);

        $table->expects($this->once())
            ->method('getColumns')
            ->willReturn([$column]);

        $table->renderBodyColumn($row, $column, '{{[elements/td]}}', $customAttributes);
    }

    /**
     * A CSV export is assembled by a CSV writer, not by the markup pipeline.
     *
     * Asserts the composition rather than the quoting rules — the rules belong to league/csv and
     * are its tests' job. What is ours is that the CSV path goes through the writer at all, and
     * that it no longer runs the finished file back through replaceContent(): a cell containing
     * "{{title}}" used to be silently blanked, which is data loss that no amount of per-field
     * encoding can reach.
     */
    public function testRenderCsvIsWellFormedAndDoesNotRetemplateValues(): void
    {
        $mockContentHelper = $this->createPartialMock(ContentHelper::class, ['replaceContent']);

        // The CSV element partials are bare "{{content}}" and "{{title}}", so returning the value
        // is what they do.
        $mockContentHelper->method('replaceContent')->willReturnCallback(
            static fn(string $wrapper, array $replacements): string
                => (string)($replacements['content'] ?? $replacements['title'] ?? '')
        );

        $table = $this->getMockTableBuilder(['getContentHelper']);
        $table->method('getContentHelper')->willReturn($mockContentHelper);

        $table->setContentType(TableBuilder::CONTENT_TYPE_CSV);
        $table->setColumns([['title' => 'VRM', 'name' => 'vrm'], ['title' => 'Notes', 'name' => 'notes']]);
        $table->setRows([
            ['vrm' => 'AB12 CDE', 'notes' => 'comma, inside'],
            ['vrm' => "quote \" inside", 'notes' => "newline\ninside"],
            ['vrm' => '=cmd|\' /c calc\'!A1', 'notes' => 'formula'],
            ['vrm' => 'has {{title}} token', 'notes' => 'not a template'],
        ]);

        $records = $this->parseCsv($table->render());

        $this->assertCount(5, $records, 'One header and four rows: a comma or a newline in a value must not start a new field or record.');

        foreach ($records as $record) {
            $this->assertCount(2, $record, 'Every record has exactly the two columns declared.');
        }

        // The mock translator prefixes what it is given, which is how the header proves it went
        // through renderHeaderColumn rather than being written out raw.
        $this->assertSame(['_TRSLTD_VRM', '_TRSLTD_Notes'], $records[0]);
        $this->assertSame(['AB12 CDE', 'comma, inside'], $records[1]);
        $this->assertSame(['quote " inside', "newline\ninside"], $records[2]);
        $this->assertSame('\'=cmd|\' /c calc\'!A1', $records[3][0], 'EscapeFormula prefixes a formula-leading value.');
        $this->assertSame('has {{title}} token', $records[4][0], 'A value that looks like a template token survives untouched.');
    }

    /**
     * Read a CSV back the way a spreadsheet would.
     *
     * @return array<int, array<int, string|null>>
     */
    private function parseCsv(string $csv): array
    {
        $handle = fopen('php://memory', 'r+');
        fwrite($handle, $csv);
        rewind($handle);

        $records = [];

        while (($record = fgetcsv($handle, 0, ',', '"', '')) !== false) {
            $records[] = $record;
        }

        fclose($handle);

        return $records;
    }

    /**
     * Test renderBodyColumn Custom Wrapper
     */
    public function testRenderBodyColumnCustomWrapper(): void
    {
        $row = [];

        $column = [];

        $mockContentHelper = $this->createPartialMock(ContentHelper::class, ['replaceContent']);

        $mockContentHelper->expects($this->once())
            ->method('replaceContent')
            ->with('{{[elements/foo]}}', ['content' => '', 'attrs' => ' class="' . TableBuilder::CLASS_TABLE_CELL . '"']);

        $table = $this->getMockTableBuilder(['getContentHelper']);

        $table
            ->method('getContentHelper')
            ->willReturn($mockContentHelper);

        $table->renderBodyColumn($row, $column, '{{[elements/foo]}}');
    }

    /**
     * Test renderBodyColumn With Format
     */
    public function testRenderBodyColumnWithFormat(): void
    {
        $row = [
            'test' => 'bar'
        ];

        $column = [
            'format' => 'FOO'
        ];

        $mockContentHelper = m::mock(ContentHelper::class)->makePartial();

        // Third argument true: a 'format' template is developer markup with row data substituted
        // into it, so the values are escaped while the template is left raw.
        $mockContentHelper->expects('replaceContent')
            ->with('FOO', $row, true)
            ->andReturn('FOOBAR');

        $table = $this->getMockTableBuilder(['getContentHelper']);

        $table
            ->method('getContentHelper')
            ->willReturn($mockContentHelper);

        $table->renderBodyColumn($row, $column);
    }

    /**
     * Test renderBodyColumn With Formatter
     */
    public function testRenderBodyColumnWithFormatter(): void
    {
        $row = [
            'date' => date('Y-m-d')
        ];

        $column = [
            'formatter' => Date::class,
            'name' => 'date'
        ];

        $mockContentHelper = $this->createPartialMock(ContentHelper::class, ['replaceContent']);

        $mockContentHelper->expects($this->once())
            ->method('replaceContent')
            ->with('{{[elements/td]}}', ['content' => date('d/m/Y'), 'attrs' => ' class="' . TableBuilder::CLASS_TABLE_CELL . '"']);

        $table = $this->getMockTableBuilder(['getContentHelper']);

        $table
            ->method('getContentHelper')
            ->willReturn($mockContentHelper);

        $this->mockFormatterPluginManager->shouldReceive('has')->with(Date::class)->andReturn(true);
        $mockDateFormatter = m::mock(Date::class)->makePartial();
        $mockDateFormatter->shouldReceive('format')->with(date('Y-m-d'))->andReturn(date('d/m/Y'));
        $this->mockFormatterPluginManager->shouldReceive('get')->with(Date::class)->andReturn($mockDateFormatter);

        $table->renderBodyColumn($row, $column);
    }

    /**
     * Test renderBodyColumn With Formatter And Action Type
     */
    public function testRenderBodyColumnWithFormatterAndActionType(): void
    {
        $row = [
            'id' => 1,
            'date' => date('Y-m-d')
        ];

        $column = [
            'type' => 'Action',
            'class' => '',
            'action' => 'edit',
            'formatter' => Date::class,
            'name' => 'date'
        ];

        $mockContentHelper = $this->createPartialMock(ContentHelper::class, ['replaceContent']);

        $expected = '<button data-prevent-double-click="true" data-module="govuk-button" role="link" type="submit" class="action-button-link " name="action[edit][1]" >' . date('d/m/Y') . '</button>';
        $mockContentHelper->expects($this->once())
            ->method('replaceContent')
            ->with(
                '{{[elements/td]}}',
                ['content' => $expected, 'attrs' => ' class="' . TableBuilder::CLASS_TABLE_CELL . '"']
            );

        $table = $this->getMockTableBuilder(['getContentHelper']);

        $table
            ->method('getContentHelper')
            ->willReturn($mockContentHelper);

        $this->mockFormatterPluginManager->shouldReceive('has')->with(Date::class)->andReturn(true);
        $mockDateFormatter = m::mock(Date::class)->makePartial();
        $mockDateFormatter->shouldReceive('format')->with(date('Y-m-d'))->andReturn(date('d/m/Y'));
        $this->mockFormatterPluginManager->shouldReceive('get')->with(Date::class)->andReturn($mockDateFormatter);

        $table->renderBodyColumn($row, $column);
    }

    /**
     * Test renderBodyColumn With Invalid Formatter
     */
    public function testRenderBodyColumnWithInvalidFormatter(): void
    {
        $this->expectException(MissingFormatterException::class);
        $this->expectExceptionMessage('Missing table formatter: Blah');

        $column = [
            'formatter' => 'Blah'
        ];

        $table = $this->getMockTableBuilder(['getContentHelper']);

        $table->renderBodyColumn([], $column);
    }

    /**
     * Test renderBodyColumn With Formatter Returning Array
     */
    public function testRenderBodyColumnWithFormatterReturningArray(): void
    {
        $row = [
            'date' => date('Y-m-d')
        ];

        $column = [
            'formatter' => /**
             * @return string[]
             *
             * @psalm-return array{date: 'Something Else'}
             */
            static fn(): array => ['date' => 'Something Else'],
            'name' => 'date'
        ];

        $mockContentHelper = $this->createPartialMock(ContentHelper::class, ['replaceContent']);

        $mockContentHelper->expects($this->once())
            ->method('replaceContent')
            ->with('{{[elements/td]}}', ['content' => 'Something Else', 'attrs' => ' class="' . TableBuilder::CLASS_TABLE_CELL . '"']);

        $table = $this->getMockTableBuilder(['getContentHelper']);

        $table
            ->method('getContentHelper')
            ->willReturn($mockContentHelper);

        $table->renderBodyColumn($row, $column);
    }

    /**
     * Test renderBodyColumn With Selector Type
     */
    public function testRenderBodyColumnWithSelectorType(): void
    {
        $row = [
            'id' => 1
        ];

        $column = [
            'type' => 'Selector'
        ];

        $mockContentHelper = $this->createPartialMock(ContentHelper::class, ['replaceContent']);

        $mockContentHelper->expects($this->once())
            ->method('replaceContent')
            ->with(
                '{{[elements/td]}}',
                self::callback(static fn($vars) =>
                    preg_match('/^<input type="radio" name="id" value="1" id="table-selection-[0-9a-f]{16}-[0-9]+" \\/>$/', $vars['content']) === 1
                    && $vars['attrs'] === ' class="' . TableBuilder::CLASS_TABLE_CELL . '"')
            );

        $table = $this->getMockTableBuilder(['getContentHelper']);

        $table
            ->method('getContentHelper')
            ->willReturn($mockContentHelper);

        $table->renderBodyColumn($row, $column);
    }

    public function testTemplateSelectionLabelUsesEscapedRowData(): void
    {
        $table = $this->getMockTableBuilder(['getContentHelper']);
        $table->method('getContentHelper')->willReturn(new ContentHelper(
            __DIR__ . '/../../../../../../Common/view/table/'
        ));
        $column = [
            'format' => '{{[elements/radio]}}',
            'label-callback' => static fn($row) => 'Select team ' . $row['name'],
        ];

        $output = $table->renderBodyColumn(['id' => 7, 'name' => 'A & B'], $column);

        self::assertMatchesRegularExpression('/id="(table-selection-[0-9a-f]{16}-[0-9]+)".*for="\\1"/s', $output);
        self::assertStringContainsString('name="id" value="7"', $output);
        self::assertStringContainsString('Select team A &amp; B</span>', $output);
    }

    public function testTemplateSelectionKeepsDefaultLabel(): void
    {
        $table = $this->getMockTableBuilder(['getContentHelper']);
        $table->method('getContentHelper')->willReturn(new ContentHelper(
            __DIR__ . '/../../../../../../Common/view/table/'
        ));

        $output = $table->renderBodyColumn(['id' => 8], ['format' => '{{[elements/checkbox]}}']);

        self::assertMatchesRegularExpression('/id="(table-selection-[0-9a-f]{16}-[0-9]+)".*for="\\1"/s', $output);
        self::assertStringContainsString('name="id[]" value="8"', $output);
        self::assertStringContainsString('Select row</span>', $output);
    }

    public function testSelectionIdsAreUniqueAcrossTablesWithIdenticalRows(): void
    {
        $html = '';
        for ($i = 0; $i < 2; $i++) {
            $table = $this->getMockTableBuilder(['getContentHelper']);
            $table->method('getContentHelper')->willReturn(new ContentHelper(
                __DIR__ . '/../../../../../../Common/view/table/'
            ));
            $column = ['type' => 'Checkbox', 'label-callback' => static fn($row) => 'Select ' . $row['name']];
            $html .= '<table><thead><tr>' . $table->renderHeaderColumn($column) . '</tr></thead><tbody><tr>'
                . $table->renderBodyColumn(['id' => 7, 'name' => 'Example'], $column)
                . '</tr></tbody></table>';
        }

        $document = new \DOMDocument();
        $document->loadHTML($html);
        $inputs = $document->getElementsByTagName('input');
        $labels = $document->getElementsByTagName('label');
        self::assertCount(4, $inputs);
        self::assertCount(4, $labels);
        $ids = [];
        foreach ($inputs as $index => $input) {
            $id = $input->getAttribute('id');
            self::assertNotSame('', $id);
            self::assertSame($id, $labels->item($index)->getAttribute('for'));
            $ids[] = $id;
        }
        self::assertCount(4, array_unique($ids));
        self::assertSame('id[]', $inputs->item(1)->getAttribute('name'));
        self::assertSame('7', $inputs->item(1)->getAttribute('value'));
        self::assertSame('id[]', $inputs->item(3)->getAttribute('name'));
        self::assertSame('7', $inputs->item(3)->getAttribute('value'));
    }

    /**
     * Test renderBodyColumn With Selector Type And Fieldset
     */
    public function testRenderBodyColumnWithSelectorTypeAndFieldset(): void
    {
        $row = [
            'id' => 1
        ];

        $column = [
            'type' => 'Selector'
        ];

        $mockContentHelper = $this->createPartialMock(ContentHelper::class, ['replaceContent']);

        $mockContentHelper->expects($this->once())
            ->method('replaceContent')
            ->with(
                '{{[elements/td]}}',
                self::callback(static fn($vars) =>
                    preg_match('/^<input type="radio" name="table\\[id\\]" value="1" id="table-selection-[0-9a-f]{16}-[0-9]+" \\/>$/', $vars['content']) === 1
                    && $vars['attrs'] === ' class="' . TableBuilder::CLASS_TABLE_CELL . '"')
            );

        $table = $this->getMockTableBuilder(['getContentHelper']);

        $table->setFieldset('table');

        $table
            ->method('getContentHelper')
            ->willReturn($mockContentHelper);

        $table->renderBodyColumn($row, $column);
    }

    /**
     * Test renderBodyColumn With Action Type
     */
    public function testRenderBodyColumnWithActionType(): void
    {
        $row = [
            'id' => 1,
            'foo' => 'bar'
        ];

        $column = [
            'type' => 'Action',
            'name' => 'foo',
            'class' => '',
            'action' => 'edit'
        ];

        $mockContentHelper = $this->createPartialMock(ContentHelper::class, ['replaceContent']);

        $mockContentHelper->expects($this->once())
            ->method('replaceContent')
            ->with(
                '{{[elements/td]}}',
                [
                    'content' => '<button data-prevent-double-click="true" data-module="govuk-button" role="link" type="submit" class="action-button-link " name="action[edit][1]" >bar</button>',
                    'attrs' => ' class="' . TableBuilder::CLASS_TABLE_CELL . '"',
                ]
            );

        $table = $this->getMockTableBuilder(['getContentHelper']);

        $table
            ->method('getContentHelper')
            ->willReturn($mockContentHelper);

        $table->renderBodyColumn($row, $column);
    }

    /**
     * Test renderBodyColumn With Action Type And Fieldset
     */
    public function testRenderBodyColumnWithActionTypeAndFieldset(): void
    {
        $row = [
            'id' => 1,
            'foo' => 'bar'
        ];

        $column = [
            'type' => 'Action',
            'name' => 'foo',
            'class' => '',
            'action' => 'edit'
        ];

        $mockContentHelper = $this->createPartialMock(ContentHelper::class, ['replaceContent']);

        $mockContentHelper->expects($this->once())
            ->method('replaceContent')
            ->with(
                '{{[elements/td]}}',
                [
                    'content' => '<button data-prevent-double-click="true" data-module="govuk-button" role="link" type="submit" class="action-button-link " name="table[action][edit][1]" >bar</button>',
                    'attrs' => ' class="' . TableBuilder::CLASS_TABLE_CELL . '"',
                ]
            );

        $table = $this->getMockTableBuilder(['getContentHelper']);

        $table->setFieldset('table');

        $table
            ->method('getContentHelper')
            ->willReturn($mockContentHelper);

        $table->renderBodyColumn($row, $column);
    }

    /**
     * Test renderExtraRows with rows
     */
    public function testRenderExtraRowsWithRows(): void
    {
        $table = $this->getMockTableBuilder(['getRows']);

        $table->expects($this->once())
            ->method('getRows')
            ->willReturn(['foo' => 'bar']);

        $this->assertEquals('', $table->renderExtraRows());
    }

    /**
     * Test renderExtraRows without rows with custom message
     */
    public function testRenderExtraRowsWithoutRowsCustomMessage(): void
    {
        $mockTranslator = $this->createPartialMock(Translator::class, ['translate']);

        $mockTranslator
            ->method('translate')
            ->willReturnCallback(
                static fn($string): string => $string
            );

        $constructorArgs = [
            $this->getMockServiceLocator(),
            $this->getMockPermissionService(),
            $mockTranslator,
            $this->getMockUrlHelperService(),
            $this->getMockConfig(),
            $this->mockFormatterPluginManager
        ];

        $table = $this->getMockTableBuilder(
            ['getRows', 'getColumns', 'getContentHelper', 'getServiceLocator'],
            $constructorArgs
        );

        $table->setVariables(['empty_message' => 'Empty']);

        $table->expects($this->once())
            ->method('getRows')
            ->willReturn([]);

        $table->expects($this->once())
            ->method('getColumns')
            ->willReturn(['foo']);

        $mockContentHelper = m::mock(ContentHelper::class)->makePartial();

        $mockContentHelper->expects('replaceContent')
            ->with('{{[elements/emptyRow]}}', ['colspan' => 1, 'message' => 'Empty'])
            ->andReturn('CONTENT');

        $table
            ->method('getContentHelper')
            ->willReturn($mockContentHelper);

        $this->assertEquals('CONTENT', $table->renderExtraRows());
    }

    /**
     * Test renderExtraRows without rows
     */
    public function testRenderExtraRowsWithoutRows(): void
    {
        $mockTranslator = $this->createPartialMock(Translator::class, ['translate']);

        $mockTranslator
            ->method('translate')
            ->willReturnCallback(
                static fn($string): string => $string
            );

        $constructorArgs = [
            $this->getMockServiceLocator(),
            $this->getMockPermissionService(),
            $mockTranslator,
            $this->getMockUrlHelperService(),
            $this->getMockConfig(),
            $this->mockFormatterPluginManager
        ];

        $table = $this->getMockTableBuilder(
            ['getRows', 'getColumns', 'getContentHelper', 'getServiceLocator'],
            $constructorArgs
        );

        $table->expects($this->once())
            ->method('getRows')
            ->willReturn([]);

        $table->expects($this->once())
            ->method('getColumns')
            ->willReturn(['foo']);

        $mockContentHelper = $this->createPartialMock(ContentHelper::class, ['replaceContent']);

        $mockContentHelper->expects($this->once())
            ->method('replaceContent')
            ->with('{{[elements/emptyRow]}}', ['colspan' => 1, 'message' => 'The table is empty'])
            ->willReturn('CONTENT');

        $table->expects($this->once())
            ->method('getContentHelper')
            ->willReturn($mockContentHelper);

        $this->assertEquals('CONTENT', $table->renderExtraRows());
    }

    /**
     * Test action field name and fieldset
     */
    public function testActionFieldNameAndFieldset(): void
    {
        $actionName = 'foo';

        $fieldset = 'table';

        $table = $this->getConcreteTableBuilder();

        $table->setActionFieldName($actionName);

        $this->assertEquals($actionName, $table->getActionFieldName());

        $table->setFieldset($fieldset);

        $this->assertEquals($fieldset, $table->getFieldset());

        $this->assertEquals($fieldset . '[' . $actionName . ']', $table->getActionFieldName());
    }

    /**
     * Test get and set footer
     */
    public function testGetFooter(): void
    {
        $table = $this->getConcreteTableBuilder();

        $table->setFooter(['Foo' => 'Bar']);

        $this->assertEquals(['Foo' => 'Bar'], $table->getFooter());
    }

    /**
     * Test get and set variable
     */
    public function testGetVariable(): void
    {
        $table = $this->getConcreteTableBuilder();

        $vars = [
            'foo' => 'bar',
            'bar' => 'cake'
        ];

        $table->setVariables($vars);

        $this->assertEquals('bar', $table->getVariable('foo'));

        $table->setVariable('foo', 'cake');

        $this->assertEquals('cake', $table->getVariable('foo'));
    }

    /**
     * Test remove column method
     */
    public function testRemoveColumn(): void
    {
        $table = $this->getConcreteTableBuilder();

        $columns = [
            ['name' => 'name1'],
            ['name' => 'name2']
        ];

        $table->setColumns($columns);

        $this->assertTrue($table->hasColumn('name1'));

        $table->removeColumn('name1');

        $this->assertFalse($table->hasColumn('name1'));
    }

    /**
     * Test remove column method if no name property exists
     */
    public function testRemoveColumnNoNameExists(): void
    {
        $table = $this->getConcreteTableBuilder();
        $columns = [
            ['name' => 'name1'],
            ['foo' => 'bar']
        ];
        $table->setColumns($columns);
        $table->removeColumn('name1');

        $newColumns = $table->getColumns();
        $this->assertCount(1, $newColumns);
    }

    /**
     * Test get and set settings
     */
    public function testGetSettings(): void
    {
        $table = $this->getConcreteTableBuilder();

        $table->setSettings(['Foo' => 'Bar']);

        $this->assertEquals(['Foo' => 'Bar'], $table->getSettings());
    }

    public function testIsRowDisabled(): void
    {
        // Stubbed data
        $settings = [];
        $row = [];

        $mockAuthService = m::mock(Permission::class);
        $mockAuthService->shouldReceive('isGranted')
            ->with(m::type('string'))
            ->andReturn(true);
        $mockTranslatorService = m::mock(Translator::class);

        // Setup
        $sut = new TableBuilder(
            $this->getMockServiceLocator(),
            $mockAuthService,
            $mockTranslatorService,
            $this->getMockUrlHelperService(),
            $this->getMockConfig(),
            $this->mockFormatterPluginManager
        );

        $sut->setSettings($settings);

        $this->assertFalse($sut->isRowDisabled($row));
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('providerIsRowDisabled')]
    public function testIsRowDisabledWithDisabled($disabled): void
    {
        // Stubbed data
        $settings = [
            'row-disabled-callback' => static fn($row) => $row['disabled']
        ];
        $row = [
            'disabled' => $disabled
        ];

        $mockAuthService = m::mock(Permission::class);
        $mockAuthService->shouldReceive('isGranted')
            ->with(m::type('string'))
            ->andReturn(true);
        $mockTranslatorService = m::mock(Translator::class);

        // Setup
        $sut = new TableBuilder(
            $this->getMockServiceLocator(),
            $mockAuthService,
            $mockTranslatorService,
            $this->getMockUrlHelperService(),
            $this->getMockConfig(),
            $this->mockFormatterPluginManager
        );

        $sut->setSettings($settings);

        $this->assertEquals($disabled, $sut->isRowDisabled($row));
    }

    /**
     * @return \Iterator<(int | string), array<bool>>
     *
     * @psalm-return list{list{true}, list{false}}
     */
    public static function providerIsRowDisabled(): \Iterator
    {
        yield [true];
        yield [false];
    }

    public function testRemoveActions(): void
    {
        $tableConfig = [
            'crud' => [
                'actions' => [
                    'foo' => [],
                    'bar' => [],
                ]
            ]
        ];

        /** @var TableBuilder $table */
        $table = m::mock(TableBuilder::class)->makePartial();

        $table->setSettings($tableConfig);

        $table->expects('removeAction')
            ->with('foo');

        $table->expects('removeAction')
            ->with('bar');

        $table->expects('removeColumn')
            ->with('actionLinks');

        $table->removeActions();
    }

    public function testDisableAction(): void
    {
        $tableConfig = [
            'settings' => [
                'paginate' => [],
                'crud' => [
                    'actions' => [
                        'foo' => [],
                        'bar' => []
                    ]
                ]
            ]
        ];

        $table = $this->getMockTableBuilder(['getConfigFromFile']);

        $table->expects($this->once())
            ->method('getConfigFromFile')
            ->willReturn($tableConfig);

        $table->loadConfig('test');

        $table->disableAction('foo');

        $this->assertEquals(
            [
                'foo' => ['disabled' => 'disabled'],
                'bar' => [],
            ],
            $table->getSettings()['crud']['actions']
        );
    }

    public function testGetEmptyMessage(): void
    {
        $message = 'foo';
        $config = [
            'tables' => [
                'config' => [__DIR__ . '/TestResources/'],
                'partials' => [
                    'html' => '',
                    'csv' => ''
                ]
            ]
        ];
        $mockAuthService = m::mock(Permission::class);
        $mockAuthService->shouldReceive('isGranted')
            ->with(m::type('string'))
            ->andReturn(true);

        $mockTranslator = m::mock(Translator::class);
        $mockTranslator->shouldReceive('translate')
            ->with($message)
            ->andReturn($message);

        $sut = new TableBuilder(
            $this->getMockServiceLocator(),
            $mockAuthService,
            $mockTranslator,
            $this->getMockUrlHelperService(),
            $config,
            $this->mockFormatterPluginManager
        );

        $sut->setEmptyMessage($message);
        $this->assertEquals($message, $sut->getEmptyMessage());
    }

    public function testAddAction(): void
    {
        $tableConfig = [
            'settings' => [
                'paginate' => [],
                'crud' => [
                    'actions' => [
                        'foo' => [],
                        'bar' => []
                    ]
                ]
            ]
        ];

        $table = $this->getMockTableBuilder(['getConfigFromFile']);

        $table->expects($this->once())
            ->method('getConfigFromFile')
            ->willReturn($tableConfig);

        $table->loadConfig('test');

        $table->addAction('new', ['key' => 'value']);

        $settings = $table->getSetting('crud');

        $this->assertEquals(
            [
                'actions' => [
                    'foo' => [],
                    'bar' => [],
                    'new' => ['key' => 'value']
                ]
            ],
            $settings
        );
    }

    public function testCheckForActionLinks(): void
    {
        $tableConfig = [
            'settings' => [
                'paginate' => [],
                'crud' => [
                    'actions' => []
                ]
            ],
            'columns' => [
                ['bar'],
                [
                    'type' => 'ActionLinks',
                    'keepForReadOnly' => true,
                ],
                [
                    'type' => 'ActionLinks',
                ],
                [
                    'type' => 'DeltaActionLinks'
                ]
            ]
        ];

        $mockTranslator = m::mock(Translator::class);
        $mockTranslator->shouldReceive('translate')
            ->with(m::type('string'))
            ->andReturn('foo');

        $mockPermissionService = m::mock(Permission::class);
        $mockPermissionService->shouldReceive('isInternalReadOnly')
            ->withNoArgs()
            ->andReturnTrue()
            ->getMock();

        $sut = new TableBuilder(
            $this->getMockServiceLocator(),
            $mockPermissionService,
            $mockTranslator,
            $this->getMockUrlHelperService(),
            $this->getMockConfig(),
            $this->mockFormatterPluginManager
        );

        $sut->loadConfig($tableConfig);
        $this->assertEquals(
            [
                ['bar'],
                [
                    'type' => 'ActionLinks',
                    'keepForReadOnly' => true,
                ],
            ],
            $sut->getColumns()
        );
    }

    public function testSetSetting(): void
    {
        $table = $this->getConcreteTableBuilder();

        $table->setSetting('collapseAt', 2);
        $this->assertEquals(2, $table->getSetting('collapseAt'));
    }

    public function testGetAction(): void
    {
        $table = $this->getConcreteTableBuilder();

        $table->setSetting('crud', ['actions' => []]);

        $action = ['foo', 'bar'];
        $table->addAction('add', $action);
        $this->assertEquals($table->getAction('add'), $action);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function getUrlParameterNameMapIsDefined(): void
    {
        // Set Up
        $table = $this->setUpSut();

        // Assert
        $this->assertIsCallable(static fn(): array => $table->getUrlParameterNameMap());
    }

    /**
     *
     *
     * @return string[]
     *
     * @psalm-return array<string, string>
     */
    #[\PHPUnit\Framework\Attributes\Depends('getUrlParameterNameMapIsDefined')]
    #[\PHPUnit\Framework\Attributes\Test]
    public function getUrlParameterNameMapReturnsAnArray(): array
    {
        // Set Up
        $table = $this->setUpSut();

        // Execute
        $map = $table->getUrlParameterNameMap();

        // Assert
        $this->assertIsArray($map);

        return $map;
    }

    #[\PHPUnit\Framework\Attributes\Depends('getUrlParameterNameMapReturnsAnArray')]
    #[\PHPUnit\Framework\Attributes\Test]
    public function getUrlParameterNameMapReturnsAnEmptyArrayByDefault($map): void
    {
        // Assert
        $this->assertEmpty($map);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function setUrlParameterNameMapIsDefined(): void
    {
        // Set Up
        $table = $this->setUpSut();

        // Assert
        $this->assertIsCallable(static fn(array $urlParamNameMap): \Common\Service\Table\TableBuilder => $table->setUrlParameterNameMap($urlParamNameMap));
    }

    #[\PHPUnit\Framework\Attributes\Depends('setUrlParameterNameMapIsDefined')]
    #[\PHPUnit\Framework\Attributes\Test]
    public function setUrlParameterNameMapReturnsSelf(): void
    {
        // Set Up
        $table = $this->setUpSut();

        // Execute
        $result = $table->setUrlParameterNameMap([]);

        // Assert
        $this->assertSame($result, $table);
    }

    #[\PHPUnit\Framework\Attributes\Depends('setUrlParameterNameMapIsDefined')]
    #[\PHPUnit\Framework\Attributes\Depends('getUrlParameterNameMapIsDefined')]
    #[\PHPUnit\Framework\Attributes\Test]
    public function setUrlParameterNameMapSetsMappings(): void
    {
        // Set Up
        $table = $this->setUpSut();
        $expectedMappings = ['foo' => 'bar'];

        // Execute
        $table->setUrlParameterNameMap($expectedMappings);

        // Assert
        $this->assertSame($expectedMappings, $table->getUrlParameterNameMap());
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function testRenderLimitOptionsIsDefined(): void
    {
        // Set Up
        $table = $this->getConcreteTableBuilder();

        // Assert
        $this->assertIsCallable([$table, 'renderLimitOptions']);
    }

    /**
     * @return \Iterator<(int | string), array<string>>
     */
    public static function pageAndLimitUrlParameterNamesDataProvider(): \Iterator
    {
        yield 'default query parameter name name used for limiting query results' => ['limit'];
        yield 'default query parameter name name used for selecting a page' => ['page'];
    }

    #[\PHPUnit\Framework\Attributes\Depends('testRenderLimitOptionsIsDefined')]
    #[\PHPUnit\Framework\Attributes\DataProvider('pageAndLimitUrlParameterNamesDataProvider')]
    #[\PHPUnit\Framework\Attributes\Test]
    public function renderLimitOptionsDefaultUrlParameterNames(string $urlParameterName): void
    {
        // Set Up
        $table = $this->setUpSut();
        $table->setSetting('paginate', ['limit' => ['options' => ['1']]]);

        // Define Expectations
        $queryWithLimitMatcher = IsArrayContainingKey::hasKeyInArray($urlParameterName);
        $optionsMatcher = IsArrayContainingKeyValuePair::hasKeyValuePair('query', $queryWithLimitMatcher);
        $any = IsAnything::anything();
        $table->getUrl()->shouldReceive('fromRoute')->once()->with($any, $any, $optionsMatcher, $any);

        // Execute
        $table->renderLimitOptions();
    }

    /**
     * @return \Iterator<(int | string), array<string>>
     */
    public static function mappedPageAndLimitUrlParameterNamesDataProvider(): \Iterator
    {
        yield 'mapped limit url parameter' => ['limit', 'foo'];
        yield 'mapped page url parameter' => ['page', 'bar'];
    }

    #[\PHPUnit\Framework\Attributes\Depends('renderLimitOptionsDefaultUrlParameterNames')]
    #[\PHPUnit\Framework\Attributes\DataProvider('mappedPageAndLimitUrlParameterNamesDataProvider')]
    #[\PHPUnit\Framework\Attributes\Test]
    public function renderLimitOptionsMapsUrlParameterNames(string $originalName, string $mappedName): void
    {
        // Set Up
        $table = $this->setUpSut();
        $table->setUrlParameterNameMap([$originalName => $mappedName]);
        $table->loadParams(['url' => $table->getUrl()]);
        $table->setSetting('paginate', ['limit' => ['options' => ['1']]]);

        $queryWithLimitMatcher = IsArrayContainingKey::hasKeyInArray($mappedName);
        $optionsMatcher = IsArrayContainingKeyValuePair::hasKeyValuePair('query', $queryWithLimitMatcher);
        $any = IsAnything::anything();

        // Define Expectations
        $table->getUrl()->shouldReceive('fromRoute')->once()->with($any, $any, $optionsMatcher, $any);

        // Execute
        $table->renderLimitOptions();
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function renderPageOptionsIsDefined(): void
    {
        // Set Up
        $table = $this->getConcreteTableBuilder();

        // Assert
        $this->assertIsCallable([$table, 'renderPageOptions']);
    }

    #[\PHPUnit\Framework\Attributes\Depends('renderPageOptionsIsDefined')]
    #[\PHPUnit\Framework\Attributes\DataProvider('pageAndLimitUrlParameterNamesDataProvider')]
    #[\PHPUnit\Framework\Attributes\Test]
    public function renderPageOptionsDefaultUrlParameterNames(string $urlParameterName): void
    {
        // Set Up
        $table = $this->setUpSut();
        $table->setTotal(100);

        $queryWithLimitMatcher = IsArrayContainingKey::hasKeyInArray($urlParameterName);
        $optionsMatcher = IsArrayContainingKeyValuePair::hasKeyValuePair('query', $queryWithLimitMatcher);
        $any = IsAnything::anything();

        // Define Expectations
        $table->getUrl()->shouldReceive('fromRoute')->atLeast()->once()->with($any, $any, $optionsMatcher, $any);

        // Execute
        $table->renderPageOptions();
    }

    #[\PHPUnit\Framework\Attributes\Depends('renderPageOptionsDefaultUrlParameterNames')]
    #[\PHPUnit\Framework\Attributes\DataProvider('mappedPageAndLimitUrlParameterNamesDataProvider')]
    #[\PHPUnit\Framework\Attributes\Test]
    public function renderPageOptionsMapsUrlParameterNames(string $originalName, string $mappedName): void
    {
        // Set Up
        $table = $this->setUpSut();
        $table->setUrlParameterNameMap([$originalName => $mappedName]);
        $table->setTotal(100);

        $queryWithLimitMatcher = IsArrayContainingKey::hasKeyInArray($mappedName);
        $optionsMatcher = IsArrayContainingKeyValuePair::hasKeyValuePair('query', $queryWithLimitMatcher);
        $any = IsAnything::anything();

        // Define Expectations
        $table->getUrl()->shouldReceive('fromRoute')->atLeast()->once()->with($any, $any, $optionsMatcher, $any);

        // Execute
        $table->renderPageOptions();
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function renderHeaderColumnIsDefined(): void
    {
        // Set Up
        $table = $this->getConcreteTableBuilder();

        // Assert
        $this->assertIsCallable([$table, 'renderHeaderColumn']);
    }

    /**
     * @return \Iterator<(int | string), array<string>>
     */
    public static function sortAndOrderUrlParameterNamesDataProvider(): \Iterator
    {
        yield 'default query parameter name name used for sorting query results' => ['sort'];
        yield 'default query parameter name name used for ordering query results' => ['order'];
    }

    #[\PHPUnit\Framework\Attributes\Depends('renderHeaderColumnIsDefined')]
    #[\PHPUnit\Framework\Attributes\DataProvider('sortAndOrderUrlParameterNamesDataProvider')]
    #[\PHPUnit\Framework\Attributes\Test]
    public function renderHeaderColumnDefaultUrlParameterNames(string $urlParameterName): void
    {
        // Set Up
        $table = $this->setUpSut();
        $queryWithLimitMatcher = IsArrayContainingKey::hasKeyInArray($urlParameterName);
        $optionsMatcher = IsArrayContainingKeyValuePair::hasKeyValuePair('query', $queryWithLimitMatcher);
        $any = IsAnything::anything();

        // Define Expectations
        $table->getUrl()->shouldReceive('fromRoute')->atLeast()->once()->with($any, $any, $optionsMatcher, $any);

        // Execute
        $table->renderHeaderColumn(['sort' => 'foo']);
    }

    /**
     * @return \Iterator<(int | string), array<string>>
     */
    public static function mappedSortAndOrderUrlParameterNamesDataProvider(): \Iterator
    {
        yield 'mapped sort url parameter' => ['sort', 'foo'];
        yield 'mapped order url parameter' => ['order', 'bar'];
    }

    #[\PHPUnit\Framework\Attributes\Depends('renderHeaderColumnDefaultUrlParameterNames')]
    #[\PHPUnit\Framework\Attributes\DataProvider('mappedSortAndOrderUrlParameterNamesDataProvider')]
    #[\PHPUnit\Framework\Attributes\Test]
    public function renderHeaderColumnMapsUrlParameterNames(string $originalName, string $mappedName): void
    {
        // Set Up
        $table = $this->setUpSut();
        $table->setUrlParameterNameMap([$originalName => $mappedName]);
        $table->setTotal(100);

        $queryWithLimitMatcher = IsArrayContainingKey::hasKeyInArray($mappedName);
        $optionsMatcher = IsArrayContainingKeyValuePair::hasKeyValuePair('query', $queryWithLimitMatcher);
        $any = IsAnything::anything();

        // Define Expectations
        $table->getUrl()->shouldReceive('fromRoute')->atLeast()->once()->with($any, $any, $optionsMatcher, $any);

        // Execute
        $table->renderHeaderColumn(['sort' => 'foo']);
    }

    protected function setUpSut(): TableBuilder
    {
        $sut = $this->getConcreteTableBuilder();

        $urlPlugin = m::mock(Url::class);
        $urlPlugin->shouldIgnoreMissing('');

        $sut->loadParams(['url' => $urlPlugin]);
        return $sut;
    }

    public function testGetTranslator(): void
    {
        $translator = m::mock(Translator::class);

        $tableBuilder = new TableBuilder(
            $this->getMockServiceLocator(),
            $this->getMockPermissionService(),
            $translator,
            $this->getMockUrlHelperService(),
            $this->getMockConfig(),
            $this->mockFormatterPluginManager
        );

        $this->assertSame(
            $translator,
            $tableBuilder->getTranslator()
        );
    }

    public function testGetServiceLocator(): void
    {
        $serviceLocator = m::mock(ContainerInterface::class);

        $tableBuilder = new TableBuilder(
            $serviceLocator,
            $this->getMockPermissionService(),
            $this->getMockTranslator(),
            $this->getMockUrlHelperService(),
            $this->getMockConfig(),
            $this->mockFormatterPluginManager
        );

        $this->assertSame(
            $serviceLocator,
            $tableBuilder->getServiceLocator()
        );
    }
}
