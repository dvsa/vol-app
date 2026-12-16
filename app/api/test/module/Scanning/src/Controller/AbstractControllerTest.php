<?php

declare(strict_types=1);

/**
 * Abstract controller test
 *
 * @author Rob Caiger <rob@clocal.co.uk>
 */

namespace Dvsa\OlcsTest\Scanning\Controller;

use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Olcs\Logging\Log\Logger;
use Laminas\Http\Headers;
use Dvsa\Olcs\Scanning\Controller\AbstractController;
use Laminas\Http\Response;

/**
 * Abstract controller test
 *
 * @author Rob Caiger <rob@clocal.co.uk>
 */
final class AbstractControllerTest extends MockeryTestCase
{
    private AbstractController&m\MockInterface $sut;
    private Response&m\MockInterface $response;

    #[\Override]
    protected function setUp(): void
    {
        $this->response = m::mock(\Laminas\Http\Response::class)->makePartial();

        $this->sut = m::mock(\Dvsa\Olcs\Scanning\Controller\AbstractController::class)->makePartial();
        $this->sut->expects('getResponse')->withNoArgs()
            ->andReturn($this->response);

        Logger::setLogger(new \Psr\Log\NullLogger());
    }

    private function shouldErrorWith(mixed $code): void
    {
        $this->response->expects('setStatusCode')
            ->with($code)
            ->andReturnSelf()
            ->shouldReceive('getHeaders')->withNoArgs()->once()
            ->andReturn(
                m::mock(Headers::class)
                ->expects('addHeaderLine')
                ->with('Content-Type', 'application/problem+json')
                ->andReturnNull()
                ->getMock()
            );
    }

    public function testCreate(): void
    {
        $this->shouldErrorWith(405);

        $response = $this->sut->create([]);

        $this->assertInstanceOf(\Laminas\View\Model\JsonModel::class, $response);

        $this->assertSame('Method Not Allowed', $response->getVariable('title'));
    }

    public function testDelete(): void
    {
        $this->shouldErrorWith(405);

        $response = $this->sut->delete(3);

        $this->assertInstanceOf(\Laminas\View\Model\JsonModel::class, $response);

        $this->assertSame('Method Not Allowed', $response->getVariable('title'));
    }

    public function testDeleteList(): void
    {
        $this->shouldErrorWith(405);

        $response = $this->sut->deleteList();

        $this->assertInstanceOf(\Laminas\View\Model\JsonModel::class, $response);

        $this->assertSame('Method Not Allowed', $response->getVariable('title'));
    }

    public function testGet(): void
    {
        $this->shouldErrorWith(405);

        $response = $this->sut->get(2);

        $this->assertInstanceOf(\Laminas\View\Model\JsonModel::class, $response);

        $this->assertSame('Method Not Allowed', $response->getVariable('title'));
    }

    public function testGetList(): void
    {
        $this->shouldErrorWith(405);

        $response = $this->sut->getList();

        $this->assertInstanceOf(\Laminas\View\Model\JsonModel::class, $response);

        $this->assertSame('Method Not Allowed', $response->getVariable('title'));
    }

    public function testHead(): void
    {
        $this->shouldErrorWith(405);

        $response = $this->sut->head(1);

        $this->assertInstanceOf(\Laminas\View\Model\JsonModel::class, $response);

        $this->assertSame('Method Not Allowed', $response->getVariable('title'));
    }

    public function testOptions(): void
    {
        $this->shouldErrorWith(405);

        $response = $this->sut->options();

        $this->assertInstanceOf(\Laminas\View\Model\JsonModel::class, $response);

        $this->assertSame('Method Not Allowed', $response->getVariable('title'));
    }

    public function testPatch(): void
    {
        $this->shouldErrorWith(405);

        $response = $this->sut->patch(1, []);

        $this->assertInstanceOf(\Laminas\View\Model\JsonModel::class, $response);

        $this->assertSame('Method Not Allowed', $response->getVariable('title'));
    }

    public function testReplaceList(): void
    {
        $this->shouldErrorWith(405);

        $response = $this->sut->replaceList([]);

        $this->assertInstanceOf(\Laminas\View\Model\JsonModel::class, $response);

        $this->assertSame('Method Not Allowed', $response->getVariable('title'));
    }

    public function testPatchList(): void
    {
        $this->shouldErrorWith(405);

        $response = $this->sut->patchList([]);

        $this->assertInstanceOf(\Laminas\View\Model\JsonModel::class, $response);

        $this->assertSame('Method Not Allowed', $response->getVariable('title'));
    }

    public function testUpdate(): void
    {
        $this->shouldErrorWith(405);

        $response = $this->sut->update(3, []);

        $this->assertInstanceOf(\Laminas\View\Model\JsonModel::class, $response);

        $this->assertSame('Method Not Allowed', $response->getVariable('title'));
    }

    public function testNotFoundAction(): void
    {
        $this->shouldErrorWith(404);

        $response = $this->sut->notFoundAction();

        $this->assertInstanceOf(\Laminas\View\Model\JsonModel::class, $response);

        $this->assertSame('Page Not Found', $response->getVariable('title'));
    }
}
