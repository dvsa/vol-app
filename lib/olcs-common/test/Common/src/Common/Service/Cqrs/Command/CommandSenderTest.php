<?php

declare(strict_types=1);

namespace CommonTest\Common\Service\Cqrs\Command;

use Common\Service\Cqrs\Command\CommandSender;
use Dvsa\Olcs\Transfer\Command\CommandInterface;
use Laminas\ServiceManager\ServiceManager;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Dvsa\Olcs\Transfer\Util\Annotation\AnnotationBuilder;

final class CommandSenderTest extends MockeryTestCase
{
    private CommandSender $sut;

    private m\MockInterface $commandService;

    private AnnotationBuilder&m\MockInterface $annotationBuilder;

    #[\Override]
    protected function setUp(): void
    {
        $this->sut = new CommandSender();

        $this->commandService = m::mock();
        $this->annotationBuilder = m::mock(AnnotationBuilder::class);

        $sm = new ServiceManager();

        $sm->setService('CommandService', $this->commandService);
        $sm->setService('TransferAnnotationBuilder', $this->annotationBuilder);

        $service = $this->sut->__invoke($sm, CommandSender::class);

        $this->assertSame($service, $this->sut);
    }

    public function testSend(): void
    {
        $command = m::mock(CommandInterface::class);
        $constructedCommand = m::mock();
        $response = m::mock();

        $this->annotationBuilder->shouldReceive('createCommand')
            ->once()
            ->with($command)
            ->andReturn($constructedCommand);

        $this->commandService->shouldReceive('send')
            ->once()
            ->with($constructedCommand)
            ->andReturn($response);

        $this->assertSame($response, $this->sut->send($command));
    }
}
