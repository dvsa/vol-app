<?php

declare(strict_types=1);

namespace CommonTest\Common\Controller\Lva\Adapters;

use Common\Controller\Lva\Adapters\AbstractConditionsUndertakingsAdapter;
use Common\RefData;
use Common\Service\Script\ScriptFactory;
use Psr\Container\ContainerInterface;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;

final class AbstractConditionsUndertakingsAdapterTest extends MockeryTestCase
{
    private AbstractConditionsUndertakingsAdapter&m\MockInterface $sut;

    private ContainerInterface&m\MockInterface $container;

    #[\Override]
    protected function setUp(): void
    {
        $this->container = m::mock(ContainerInterface::class);

        // Mock it as it is abstract
        $this->sut = m::mock(AbstractConditionsUndertakingsAdapter::class, [$this->container])
            ->makePartial()
            // We need to mock some unimplemented abstract methods
            ->shouldAllowMockingProtectedMethods();
    }

    public function testAttachMainScripts(): void
    {
        $mockScript = m::mock();

        $this->container->expects('get')->with(ScriptFactory::class)->andReturn($mockScript);

        $mockScript->expects('loadFile')
            ->with('lva-crud')
            ->andReturnNull();

        $this->sut->attachMainScripts();
    }

    public function testCanEditRecord(): void
    {
        $this->assertTrue($this->sut->canEditRecord(1, 2));
    }

    public function testGetTableName(): void
    {
        $this->assertSame('lva-conditions-undertakings', $this->sut->getTableName());
    }

    public function testAlterTable(): void
    {
        $table = m::mock(\Common\Service\Table\TableBuilder::class);
        $table->expects('removeAction')->with('restore')->andReturnNull();

        $this->assertNull($this->sut->alterTable($table));
    }

    public function testProcessDataForSave(): void
    {
        $id = 123;
        $data = [
            'fields' => [
                'attachedTo' => RefData::ATTACHED_TO_LICENCE
            ]
        ];
        $expected = [
            'fields' => [
                'attachedTo' => RefData::ATTACHED_TO_LICENCE,
                'operatingCentre' => null
            ]
        ];

        $return = $this->sut->processDataForSave($data, $id);

        $this->assertSame($expected, $return);
    }

    public function testProcessDataForSaveWithOperatingCentre(): void
    {
        $id = 123;
        $data = [
            'fields' => [
                'attachedTo' => 'foo'
            ]
        ];
        $expected = [
            'fields' => [
                'attachedTo' => RefData::ATTACHED_TO_OPERATING_CENTRE,
                'operatingCentre' => 'foo'
            ]
        ];

        $return = $this->sut->processDataForSave($data, $id);

        $this->assertSame($expected, $return);
    }
}
