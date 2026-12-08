<?php

declare(strict_types=1);

/**
 * Split Screen Controller Test
 *
 * @author Rob Caiger <rob@clocal.co.uk>
 */

namespace OlcsTest\Controller;

use Common\Service\Script\ScriptFactory;
use Laminas\ServiceManager\ServiceLocatorInterface;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Olcs\Controller\SplitScreenController;

/**
 * Split Screen Controller Test
 *
 * @author Rob Caiger <rob@clocal.co.uk>
 */
final class SplitScreenControllerTest extends MockeryTestCase
{
    private SplitScreenController $sut;
    private ScriptFactory&m\MockInterface $mockScriptFactory;

    #[\Override]
    public function setUp(): void
    {
        $this->mockScriptFactory = m::mock(ScriptFactory::class)->makePartial();
        $this->sut = new SplitScreenController($this->mockScriptFactory);
    }

    public function testIndexAction(): void
    {

        // Expectations
        $this->mockScriptFactory->expects('loadFile')
            ->with('split-screen')
            ->andReturnNull();

        $view = $this->sut->indexAction();

        $this->assertSame('layout/split-screen', $view->getTemplate());
        $this->assertSame(true, $view->terminate());
    }
}
