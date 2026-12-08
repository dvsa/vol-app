<?php

declare(strict_types=1);

namespace CommonTest\Controller;

use Common\Controller\FileController;
use Common\Service\Cqrs\Response;
use Dvsa\Olcs\Transfer\Query as TransferQry;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase as TestCase;
use Laminas\Mvc\Controller\Plugin;
use Dvsa\Olcs\Transfer\Query\Document\DownloadGuide;
use Dvsa\Olcs\Transfer\Query\Document\Download;

#[\PHPUnit\Framework\Attributes\CoversClass(\Common\Controller\FileController::class)]
final class FileControllerTest extends TestCase
{
    /** @var  m\MockInterface */
    private $mockParams;

    /** @var  m\MockInterface */
    private $sut;

    #[\Override]
    protected function setUp(): void
    {
        $this->mockParams = m::mock(Plugin\Params::class . '[fromRoute, fromQuery]');

        $this->sut = m::mock(FileController::class . '[handleQuery, params, notFoundAction]');
        $this->sut->shouldAllowMockingMethod('params')->shouldReceive('params')->withNoArgs()->times(3)->andReturn($this->mockParams);
    }

    public function testDownloadOk(): void
    {
        $id = '99999';

        $this->mockParams->expects('fromRoute')->with('identifier')->andReturn($id);
        $this->mockParams->expects('fromQuery')->with('inline')->andReturn(1);
        $this->mockParams->expects('fromQuery')->with('slug')->andReturn(0);

        $origResponse = new \Laminas\Http\Response();
        $origResponse->getHeaders()->addHeaderLine('should', 'not-appear');
        $origResponse->getHeaders()->addHeaderLine('Content-Length', 'CONTENT_LENGTH');
        $origResponse->getHeaders()->addHeaderLine('Content-Disposition', 'CONTENT_DISPOSITION');
        $origResponse->getHeaders()->addHeaderLine('Content-Type', 'CONTENT_TYPE');
        $origResponse->getHeaders()->addHeaderLine('foo', 'bar');
        $origResponse->setContent('CONTENT');

        $mockResp = m::mock(Response::class);
        $mockResp->expects('isOk')->withNoArgs()->andReturn(true);
        $mockResp->expects('getHttpResponse')->withNoArgs()->andReturn($origResponse);

        $this->sut
            ->shouldAllowMockingMethod('handleQuery')->expects('handleQuery')
            ->with(m::type(TransferQry\Document\Download::class))
            ->andReturnUsing(
                static function (Download $arg) use ($id, $mockResp) {
                    static::assertInstanceOf(TransferQry\Document\Download ::class, $arg);
                    /** @var TransferQry\Document\Download $arg */
                    static::assertSame($id, $arg->getIdentifier());
                    static::assertTrue($arg->isInline());
                    return $mockResp;
                }
            );

        /** @var \Laminas\Http\Response $response */
        $response = $this->sut->downloadAction();

        $this->assertCount(3, $response->getHeaders());
        $this->assertSame('CONTENT_LENGTH', $response->getHeaders()->get('Content-Length')->getFieldValue());
        $this->assertSame('CONTENT_DISPOSITION', $response->getHeaders()->get('Content-Disposition')->getFieldValue());
        $this->assertSame('CONTENT_TYPE', $response->getHeaders()->get('Content-Type')->getFieldValue());
        $this->assertSame('CONTENT', $response->getContent());
    }

    public function testDownloadGuideOk(): void
    {
        $identifier = 'ABCDE12345';

        $this->mockParams->expects('fromRoute')->with('identifier')->andReturn(base64_encode($identifier));
        $this->mockParams->expects('fromQuery')->with('inline')->andReturn(0);
        $this->mockParams->expects('fromQuery')->with('slug')->andReturn(1);

        $origResponse = new \Laminas\Http\Response();
        $origResponse->getHeaders()->addHeaderLine('should', 'not-appear');
        $origResponse->getHeaders()->addHeaderLine('Content-Length', 'CONTENT_LENGTH');
        $origResponse->getHeaders()->addHeaderLine('Content-Disposition', 'CONTENT_DISPOSITION');
        $origResponse->getHeaders()->addHeaderLine('Content-Type', 'CONTENT_TYPE');
        $origResponse->getHeaders()->addHeaderLine('foo', 'bar');
        $origResponse->setContent('CONTENT');

        $mockResp = m::mock(Response::class);
        $mockResp->expects('isOk')->withNoArgs()->andReturn(true);
        $mockResp->expects('getHttpResponse')->withNoArgs()->andReturn($origResponse);

        $this->sut
            ->shouldAllowMockingMethod('handleQuery')->expects('handleQuery')
            ->with(m::type(TransferQry\Document\DownloadGuide::class))
            ->andReturnUsing(
                static function (DownloadGuide $arg) use ($identifier, $mockResp) {
                    static::assertInstanceOf(TransferQry\Document\DownloadGuide::class, $arg);
                    /** @var TransferQry\Document\DownloadGuide $arg */
                    static::assertSame($identifier, $arg->getIdentifier());
                    static::assertFalse($arg->isInline());
                    static::assertTrue($arg->getIsSlug());
                    return $mockResp;
                }
            );

        /** @var \Laminas\Http\Response $response */
        $response = $this->sut->downloadAction();

        $this->assertCount(3, $response->getHeaders());
        $this->assertSame('CONTENT_LENGTH', $response->getHeaders()->get('Content-Length')->getFieldValue());
        $this->assertSame('CONTENT_DISPOSITION', $response->getHeaders()->get('Content-Disposition')->getFieldValue());
        $this->assertSame('CONTENT_TYPE', $response->getHeaders()->get('Content-Type')->getFieldValue());
        $this->assertSame('CONTENT', $response->getContent());
    }

    /**
     * The API sets these on document responses; this controller is the shared getfile handler for
     * both frontend apps, so dropping them here would silently undo the protection for every user
     * -facing download while leaving the API-direct path protected.
     */
    public function testSecurityHeadersAreForwarded(): void
    {
        $this->mockParams->expects('fromRoute')->with('identifier')->andReturn('99999');
        $this->mockParams->expects('fromQuery')->with('inline')->andReturn(1);
        $this->mockParams->expects('fromQuery')->with('slug')->andReturn(0);

        $origResponse = new \Laminas\Http\Response();
        $origResponse->getHeaders()->addHeaderLine('Content-Type', 'text/html');
        $origResponse->getHeaders()->addHeaderLine('X-Content-Type-Options', 'nosniff');
        $origResponse->getHeaders()->addHeaderLine('Content-Security-Policy', 'sandbox allow-scripts');
        $origResponse->getHeaders()->addHeaderLine('should', 'not-appear');

        $mockResp = m::mock(Response::class);
        $mockResp->expects('isOk')->withNoArgs()->andReturn(true);
        $mockResp->expects('getHttpResponse')->withNoArgs()->andReturn($origResponse);

        $this->sut->shouldAllowMockingMethod('handleQuery')->expects('handleQuery')
            ->with(m::type(TransferQry\Document\Download::class))
            ->andReturn($mockResp);

        $headers = $this->sut->downloadAction()->getHeaders()->toString();

        $this->assertStringContainsString('X-Content-Type-Options: nosniff', $headers);
        $this->assertStringContainsString('Content-Security-Policy: sandbox allow-scripts', $headers);
        $this->assertStringNotContainsString('not-appear', $headers);
    }

    public function testFailExceptionErrDownload(): void
    {
        $identifier = '8999';

        $this->mockParams->expects('fromRoute')->with('identifier')->andReturn($identifier);
        $this->mockParams->shouldReceive('fromQuery')->withAnyArgs()->twice()->andReturn(null);

        $mockResp = m::mock(Response::class);
        $mockResp->expects('isOk')->withNoArgs()->andReturn(false);

        $this->sut->shouldAllowMockingMethod('handleQuery')->expects('handleQuery')
            ->with(m::type(TransferQry\Document\Download::class))
            ->andReturn($mockResp);

        $this->expectException(\RuntimeException::class);

        $this->assertEquals('EXPECTED_ERR_NOT_FOUND', $this->sut->downloadAction());
    }
}
