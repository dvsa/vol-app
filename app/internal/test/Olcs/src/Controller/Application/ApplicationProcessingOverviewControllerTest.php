<?php

declare(strict_types=1);

namespace OlcsTest\Controller\Application\Processing;

use Common\Service\Data\PluginManager as DataServiceManager;
use Common\Service\Helper\ComplaintsHelperService;
use Common\Service\Helper\FlashMessengerHelperService;
use Common\Service\Helper\FormHelperService;
use Common\Service\Helper\OppositionHelperService;
use Common\Service\Script\ScriptFactory;
use Common\Service\Table\TableFactory;
use Laminas\ServiceManager\ServiceLocatorInterface;
use Laminas\Router\Http\TreeRouteStack;
use Laminas\View\HelperPluginManager;
use Olcs\Controller\Application\Processing\ApplicationProcessingOverviewController;
use Laminas\Mvc\Controller\Plugin\Redirect;
use Laminas\Mvc\Controller\PluginManager;
use Laminas\Router\RouteMatch;
use Laminas\Mvc\MvcEvent;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Psr\Container\ContainerInterface;
use Laminas\Navigation\Navigation;

#[\PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations]
final class ApplicationProcessingOverviewControllerTest extends MockeryTestCase
{
    public function testIndexActionRedirects(): void
    {
        $controller = $this->getController('index');

        $redirect = $this->createMock(Redirect::class);
        $redirect->expects($this->once())->method('toRoute');

        $controller->getPluginManager()
            ->setService('redirect', $redirect);

        $controller->indexAction();
    }

    private function getController(mixed $action): ApplicationProcessingOverviewController
    {
        $mockScriptFactory = m::mock(ScriptFactory::class);
        $mockFormHelper = m::mock(FormHelperService::class);
        $mockTableFactory = m::mock(TableFactory::class);
        $mockViewHelperManager = m::mock(HelperPluginManager::class);
        $mockDataServiceManager = m::mock(DataServiceManager::class);
        $mockOppositionHelper = m::mock(OppositionHelperService::class);
        $mockComplaintsHelper = m::mock(ComplaintsHelperService::class);
        $mockFlashMessengerHelper = m::mock(FlashMessengerHelperService::class);
        $mockRouter = m::mock(TreeRouteStack::class);
        $mockNavigation = m::mock(Navigation::class);

        $controller = new ApplicationProcessingOverviewController(
            $mockScriptFactory,
            $mockFormHelper,
            $mockTableFactory,
            $mockViewHelperManager,
            $mockDataServiceManager,
            $mockOppositionHelper,
            $mockComplaintsHelper,
            $mockFlashMessengerHelper,
            $mockRouter,
            $mockNavigation
        );
        $routeMatch = new RouteMatch(
            [
                'application' => 'internal',
                'controller' => ApplicationProcessingOverviewController::class,
                'action' => $action
            ]
        );

        $event = new MvcEvent();
        $event->setRouter($this->createStub(TreeRouteStack::class));
        $event->setRouteMatch($routeMatch);

        $pluginManager = new PluginManager($this->createStub(ContainerInterface::class));

        $controller->setEvent($event);
        $controller->setPluginManager($pluginManager);

        return $controller;
    }
}
