<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Service\Publication;

use ArrayObject;
use Dvsa\Olcs\Api\Entity;
use Dvsa\Olcs\Api\Service\Publication;
use Dvsa\Olcs\Api\Service\Publication\ImmutableArrayObject;
use Dvsa\Olcs\Api\Service\Publication\PublicationGenerator;
use Laminas\ServiceManager\ServiceLocatorInterface;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Dvsa\Olcs\Api\Service\Publication\Context\ContextInterface;

#[\PHPUnit\Framework\Attributes\CoversClass(\Dvsa\Olcs\Api\Service\Publication\PublicationGenerator::class)]
final class PublicationGeneratorTest extends MockeryTestCase
{
    /** @var ServiceLocatorInterface|m\MockInterface */
    private $mockCtxMngr;
    /** @var ServiceLocatorInterface|m\MockInterface */
    private $mockProcessMngr;

    #[\Override]
    public function setUp(): void
    {
        $this->mockCtxMngr = m::mock(Publication\Context\PluginManager::class);
        $this->mockProcessMngr = m::mock(Publication\Process\PluginManager::class);
    }

    public function testCreatePublicationOk(): void
    {
        $cfg = [
            'pubKey' => [
                'context' => [
                    'unit_CtxCls1',
                ],
                'process' => [
                    'unit_ProceeeCls1',
                ],
            ],
        ];

        $expectPub = m::mock(Entity\Publication\PublicationLink::class);
        $expectCtx = ['unit_expectCtx'];

        //  mock context manager
        $mockCtxClass = m::mock(ContextInterface::class)
            ->shouldReceive('provide')->times(1)->with($expectPub, m::type(ArrayObject::class))->andReturnNull()
            ->getMock();

        $this->mockCtxMngr->shouldReceive('get')->times(1)->with('unit_CtxCls1')->andReturn($mockCtxClass);

        //  mock process manager
        $mockProcessClass = m::mock()
            ->shouldReceive('process')->times(1)->with($expectPub, m::type(ImmutableArrayObject::class))
            ->andReturnNull()
            ->getMock();

        $this->mockProcessMngr->shouldReceive('get')->times(1)->with('unit_ProceeeCls1')->andReturn($mockProcessClass);

        //  call & check
        $sut = new PublicationGenerator($cfg, $this->mockCtxMngr, $this->mockProcessMngr);
        $actual = $sut->createPublication('pubKey', $expectPub, $expectCtx);

        $this->assertSame($expectPub, $actual);
    }

    public function testCreatePublicationFailInvalidCfg(): void
    {
        //  expect
        $this->expectException(\Exception::class);

        //  call
        $sut = new PublicationGenerator([], $this->mockCtxMngr, $this->mockProcessMngr);
        $sut->createPublication('invalidKey', null, null);
    }

    public function testCreatePublicationFailInvalidProcess(): void
    {
        $cfg = [
            'pubKey' => [
                'context' => [
                    'unit_CtxCls1',
                ],
            ],
        ];

        $expectPub = m::mock(Entity\Publication\PublicationLink::class);
        $expectCtx = ['unit_expectCtx'];

        //  mock context manager
        $mockCtxClass = m::mock(ContextInterface::class);
        $mockCtxClass->expects('provide')->andReturnNull();

        $this->mockCtxMngr->expects('get')->with('unit_CtxCls1')->andReturn($mockCtxClass);

        //  expect
        $this->expectException(\Exception::class);

        //  call
        $sut = new PublicationGenerator($cfg, $this->mockCtxMngr, $this->mockProcessMngr);
        $sut->createPublication('pubKey', $expectPub, $expectCtx);
    }
}
