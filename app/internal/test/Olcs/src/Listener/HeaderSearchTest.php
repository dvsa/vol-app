<?php

declare(strict_types=1);

namespace OlcsTest\Listener;

use Common\Service\Helper\FormHelperService;
use Common\Service\Helper\TranslationHelperService;
use Laminas\EventManager\EventManagerInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use Psr\Container\ContainerInterface;
use Mockery as m;
use Common\Rbac\User;
use Mockery\Adapter\Phpunit\MockeryTestCase as TestCase;
use Olcs\Form\Element\SearchDateRangeFieldset;
use Olcs\Form\Element\SearchFilterFieldset;
use Olcs\Form\Element\SearchOrderFieldset;
use Olcs\Form\Model\Form;
use Olcs\Listener\HeaderSearch;
use Laminas\Mvc\MvcEvent;
use Laminas\View\Helper\Placeholder;
use LmcRbacMvc\Identity\IdentityProviderInterface;
use Common\Service\Data\Search\Search;
use Laminas\Form\FormElementManager;
use Laminas\View\HelperPluginManager;

final class HeaderSearchTest extends TestCase
{
    private HeaderSearch $sut;

    private FormHelperService&m\MockInterface $mockFormHlp;
    private ContainerInterface&m\MockInterface $mockSm;
    private Search&m\MockInterface $mockSearchSrv;
    private FormElementManager&m\MockInterface $mockFormElmMngr;
    private HelperPluginManager&m\MockInterface $mockViewHlprMngr;
    private IdentityProviderInterface&m\MockInterface $mockAuthService;

    #[\Override]
    public function setUp(): void
    {
        $this->mockFormHlp = m::mock(\Common\Service\Helper\FormHelperService::class);
        $this->mockSearchSrv = m::mock(\Common\Service\Data\Search\Search::class);
        $this->mockFormElmMngr = m::mock(\Laminas\Form\FormElementManager::class);
        $this->mockViewHlprMngr = m::mock(\Laminas\View\HelperPluginManager::class);
        $this->mockAuthService = m::mock(IdentityProviderInterface::class);
        $mockTransHelper = m::mock(TranslationHelperService::class);

        $this->mockSm = m::mock(ContainerInterface::class);
        $this->mockSm
            ->shouldReceive('get')->with('DataServiceManager')->andReturnSelf()
            ->shouldReceive('get')->with(FormHelperService::class)->andReturn($this->mockFormHlp)
            ->shouldReceive('get')->with(\Common\Service\Data\Search\Search::class)->andReturn($this->mockSearchSrv)
            ->shouldReceive('get')->with('FormElementManager')->andReturn($this->mockFormElmMngr)
            ->shouldReceive('get')->with(TranslationHelperService::class)->andReturn($mockTransHelper)
            ->shouldReceive('get')->with(IdentityProviderInterface::class)->andReturn($this->mockAuthService)
            ->shouldReceive('get')->with('ViewHelperManager')->andReturn($this->mockViewHlprMngr);

        $this->sut = new HeaderSearch();
    }

    public function testAttach(): void
    {
        /** @var EventManagerInterface | m\MockInterface $mockEventManager */
        $mockEventManager = m::mock(EventManagerInterface::class);
        $mockEventManager->expects('attach')
            ->with(
                MvcEvent::EVENT_DISPATCH,
                m::on(function (\Closure $listener) {
                    $rf = new \ReflectionFunction($listener);
                    return $rf->getClosureThis() === $this->sut && $rf->getName() === 'onDispatch';
                }),
                20
            )
            ->andReturnNull();

        $this->sut->attach($mockEventManager);
    }

    #[DataProvider('dpOnDispatch')]
    public function testOnDispatch(mixed $userData, mixed $setTimes): void
    {
        $index = 'licence';

        $params = ['test' => 'value'];

        $mockForm = new \Laminas\Form\Form();

        $this->mockSearchSrv
            ->expects('setIndex')->with($index)->andReturnNull();

        $sff = new SearchFilterFieldset();
        $sff->setName('filter');
        $sff->setSearchService($this->mockSearchSrv);
        $this->mockFormElmMngr->expects('get')
            ->with('SearchFilterFieldset', ['index' => $index, 'name' => 'filter'])
            ->andReturn($sff);

        $srf = new SearchDateRangeFieldset();
        $srf->setName('dateRanges');
        $srf->setSearchService($this->mockSearchSrv);
        $this->mockFormElmMngr->expects('get')
            ->with('SearchDateRangeFieldset', ['index' => $index, 'name' => 'dateRanges'])
            ->andReturn($srf);

        $sof = new SearchOrderFieldset();
        $sof->setName('sort');
        $sof->setSearchService($this->mockSearchSrv);
        $this->mockFormElmMngr->expects('get')
            ->with(SearchOrderFieldset::class, ['index' => $index, 'name' => 'sort'])
            ->andReturn($sof);

        $mockHsForm = \Mockery::mock();

        $this->mockFormHlp
            ->expects('createForm')->with(Form\HeaderSearch::class, false)->andReturn($mockHsForm)
            ->shouldReceive('createForm')->with(Form\SearchFilter::class, false)->once()->andReturn($mockForm);

        $userObject = new User();
        $userObject->setUserData($userData);

        $this->mockAuthService->expects('getIdentity')->withNoArgs()
            ->andReturn($userObject);

        $mockElement = \Mockery::mock();
        $mockHsForm->shouldReceive('get')->with('index')->andReturn($mockElement);
        $mockHsForm->shouldReceive('bind')->once()->andReturnNull();

        $mockElement->shouldReceive('setValueOptions')->times($setTimes)->withAnyArgs()->andReturnNull();

        $placeholder = new Placeholder();
        $placeholder->getContainer('headerSearch')->set('foobar');

        $this->mockViewHlprMngr->shouldReceive('get')->with('placeholder')->twice()->andReturn($placeholder);

        /** @var \Laminas\Mvc\MvcEvent | m\MockInterface $mockEvent */
        $mockEvent = m::mock(\Laminas\Mvc\MvcEvent::class);
        $mockEvent->expects('getRouteMatch')->withNoArgs()->andReturnSelf();
        $mockEvent->expects('getParam')->with('index')->andReturn($index);

        $this->sut->__invoke($this->mockSm, HeaderSearch::class);
        $this->sut->onDispatch($mockEvent);
    }

    public static function dpOnDispatch(): \Iterator
    {
        yield 'loggedin' => [
            [
                'id' => 'usr123',
                'dataAccess' => [
                    'allowedSearchIndexes' => [
                        'licence' => 'licence'
                    ]
                ]
            ],
            1
        ];
        yield 'notloggedin' => [
            [],
            0
        ];
    }

    public function testInvoke(): void
    {
        $service = $this->sut->__invoke($this->mockSm, HeaderSearch::class);

        $this->assertSame($this->sut, $service);
        $this->assertSame($this->mockViewHlprMngr, $this->sut->getViewHelperManager());
        $this->assertSame($this->mockSearchSrv, $this->sut->getSearchService());
        $this->assertSame($this->mockFormElmMngr, $this->sut->getFormElementManager());
    }

    public function testGetViewHelperManager(): void
    {
        $this->sut->setViewHelperManager('foo');
        $this->assertSame('foo', $this->sut->getViewHelperManager());
    }

    public function testSetViewHelperManager(): void
    {
        $this->assertSame($this->sut->setViewHelperManager('foo'), $this->sut);
        $this->assertSame('foo', $this->sut->getViewHelperManager());
    }
}
