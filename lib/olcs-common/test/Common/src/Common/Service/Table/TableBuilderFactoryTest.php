<?php

declare(strict_types=1);

namespace CommonTest\Service\Table;

use Common\Rbac\Service\Permission;
use Common\Service\Helper\UrlHelperService;
use Common\Service\Table\Formatter\FormatterPluginManager;
use Common\Service\Table\TableBuilder;
use Common\Service\Table\TableBuilderFactory;
use Dvsa\Olcs\Utils\Translation\TranslatorDelegator as Translator;
use Laminas\ServiceManager\ServiceManager;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Mockery as m;

final class TableBuilderFactoryTest extends MockeryTestCase
{
    /**
     * Test createService
     */
    public function testInvoke(): void
    {
        $config = ['config1', 'config2'];

        $permissionService = m::mock(Permission::class);
        $translator = m::mock(Translator::class);
        $urlHelperService = m::mock(UrlHelperService::class);
        $formatterPluginManager = m::mock(FormatterPluginManager::class);

        $serviceLocator = m::mock(ServiceManager::class);

        $serviceLocator->expects('get')
            ->with('Config')
            ->andReturn($config);

        $serviceLocator->expects('get')
            ->with(Permission::class)
            ->andReturn($permissionService);

        $serviceLocator->expects('get')
            ->with('translator')
            ->andReturn($translator);

        $serviceLocator->expects('get')
            ->with('Helper\Url')
            ->andReturn($urlHelperService);

        $serviceLocator->expects('get')
            ->with(FormatterPluginManager::class)
            ->andReturn($formatterPluginManager);

        $tableFactory = new TableBuilderFactory();
        $tableBuilder = $tableFactory->__invoke($serviceLocator, TableBuilder::class);

        $this->assertInstanceOf(\Common\Service\Table\TableBuilder::class, $tableBuilder);
    }
}
