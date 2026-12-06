<?php

declare(strict_types=1);

namespace CommonTest\Common\Service\Cqrs;

use Common\Service\Cqrs\Response;
use Common\Service\Helper\FlashMessengerHelperService;
use CommonTest\Common\Service\Cqrs\Stub\CqrsTraitStub;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Mockery as m;
use Laminas\Http\Response as HttpResponse;

final class CqrsTraitTest extends MockeryTestCase
{
    /** @var  m\MockInterface */
    private $mockCqrsResp;

    /** @var  m\MockInterface */
    private $mockFlashMsngr;

    /** @var  CqrsTraitStub */
    private $sut;

    #[\Override]
    protected function setUp(): void
    {
        $mockHttpResp = m::mock(HttpResponse::class);

        $this->mockCqrsResp = m::mock(Response::class);
        $this->mockCqrsResp->shouldReceive('getHttpResponse')->withNoArgs()->andReturn($mockHttpResp);

        $this->mockFlashMsngr = m::mock(FlashMessengerHelperService::class);

        $this->sut = new CqrsTraitStub();
        $this->sut->setFlashMessenger($this->mockFlashMsngr);
    }

    public function testShowApiMessagesFromResponseStream(): void
    {
        $mockCqrsResp = m::mock(Response::class)
            ->expects('getHttpResponse')->withNoArgs()->andReturn(m::mock(HttpResponse\Stream::class))
            ->getMock();

        $this->sut->testShowApiMessagesFromResponse($mockCqrsResp);
    }

    public function testShowApiMessagesFromResponseMssg(): void
    {
        $messages = [
            'messages' => ['EXPECT', 'EXPECT2'],
        ];

        json_decode('aaaaa');

        $this->mockFlashMsngr
            ->shouldReceive('addErrorMessage')->once()->with('DEBUG: Error decoding json response: EXPECT_BODY')
            ->andReturnNull()
            ->shouldReceive('addErrorMessage')->times(2)->with(m::anyOf('DEBUG: EXPECT', 'DEBUG: EXPECT2'))
            ->andReturnNull();

        $this->mockCqrsResp
            ->shouldReceive('getStatusCode')->withNoArgs()->once()->andReturn(200)
            ->shouldReceive('getBody')->withNoArgs()->once()->andReturn('EXPECT_BODY')
            ->shouldReceive('isOk')->withNoArgs()->once()->andReturn(false)
            ->shouldReceive('getResult')->withNoArgs()->once()->andReturn($messages);

        $this->sut->testShowApiMessagesFromResponse($this->mockCqrsResp);
    }
}
