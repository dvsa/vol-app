<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Controller;

use Mockery as m;

final class ControllerPluginManagerHelper
{
    /**
     * @param $class
     * @return m\MockInterface
     */
    public function getMockPlugin(mixed $class): m\MockInterface
    {
        if (!str_contains($class, '\\')) {
            $class = 'Laminas\Mvc\Controller\Plugin\\' . $class;
        }

        $mockPlugin = m::mock($class);
        $mockPlugin->shouldAllowMockingMethod('__invoke')->shouldReceive('__invoke')->withNoArgs()->andReturnSelf();
        return $mockPlugin;
    }

    /**
     * @param $plugins
     * @return m\MockInterface|\Laminas\Mvc\Controller\PluginManager
     */
    public function getMockPluginManager(mixed $plugins): m\MockInterface
    {
        $mockPluginManager = m::mock(\Laminas\Mvc\Controller\PluginManager::class);
        $mockPluginManager->shouldReceive('setController')->andReturnNull();

        foreach ($plugins as $name => $class) {
            $mockPlugin = $this->getMockPlugin($class);
            $mockPluginManager->shouldReceive('get')->with($name, '')->andReturn($mockPlugin);
            $mockPluginManager->expects('get')->with($name)->andReturn($mockPlugin);
        }

        return $mockPluginManager;
    }
}
