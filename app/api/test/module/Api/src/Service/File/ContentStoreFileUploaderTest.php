<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Service\File;

use Dvsa\Olcs\Api\Service\File\ContentStoreFileUploader;
use Dvsa\Olcs\Api\Service\File\Exception;
use Dvsa\Olcs\Api\Service\File\MimeNotAllowedException;
use Dvsa\Olcs\DocumentShare\Data\Object\File as DsFile;
use Dvsa\Olcs\DocumentShare\Service\WebDavClient as ContentStoreClient;
use Laminas\Http\Response;
use Psr\Log\LoggerInterface as Logger;
use Laminas\ServiceManager\ServiceManager;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;

#[\PHPUnit\Framework\Attributes\CoversClass(\Dvsa\Olcs\Api\Service\File\ContentStoreFileUploader::class)]
final class ContentStoreFileUploaderTest extends MockeryTestCase
{
    public const string IDENTIFIER = 'unit_Identifier';

    /** @var ContentStoreFileUploader */
    protected $sut;

    /** @var m\MockInterface  */
    protected $mockContentStoreCli;

    #[\Override]
    public function setUp(): void
    {
        $this->sut = new ContentStoreFileUploader();

        $this->mockContentStoreCli = m::mock(ContentStoreClient::class);

        $sm = m::mock(ServiceManager::class);

        $sm->shouldReceive('setService')->twice()
            ->andReturnUsing(
                function ($alias, $service) use ($sm) {
                    $sm->expects('get')->with($alias)->andReturn($service);
                    return $sm;
                }
            );

        $sm->setService('ContentStore', $this->mockContentStoreCli);
        $sm->setService('Logger', $this->createStub(\Psr\Log\LoggerInterface::class));

        $this->assertSame($this->sut, $this->sut->__invoke($sm, null));
    }

    public function testDownload(): void
    {
        $returnedFile = m::mock(DsFile::class);
        $this->mockContentStoreCli->shouldReceive('read')
            ->once()
            ->with(self::IDENTIFIER)
            ->andReturn($returnedFile);

        $this->assertEquals($returnedFile, $this->sut->download(self::IDENTIFIER));
    }

    public function testRemove(): void
    {
        $response = new \Laminas\Http\Response();
        $response->setStatusCode(200);

        $this->mockContentStoreCli->shouldReceive('remove')
            ->once()
            ->with(self::IDENTIFIER)
            ->andReturn($response);

        $this->assertSame($response, $this->sut->remove(self::IDENTIFIER));
    }

    public function testUpload(): void
    {
        $expectContent = 'unit_content';

        $file = new DsFile();
        $file->setContent($expectContent);

        $response = m::mock(Response::class);
        $response->expects('isSuccess')->withNoArgs()
            ->andReturn(true);

        $this->mockContentStoreCli->shouldReceive('write')
            ->once()
            ->with(self::IDENTIFIER, m::type(DsFile::class))
            ->andReturn($response);

        //  call & check
        $actual = $this->sut->upload(self::IDENTIFIER, $file);

        $this->assertSame($file, $actual);
        $this->assertEquals($expectContent, $actual->getContent());
        $this->assertEquals(self::IDENTIFIER, $actual->getIdentifier());
    }

    public function testUploadFail(): void
    {
        $respBody = 'unit_RespBody';

        $this->expectException(Exception::class);
        $this->expectExceptionMessage(sprintf(ContentStoreFileUploader::ERR_UNABLE_UPLOAD, $respBody, 500));

        $response = m::mock(Response::class);
        $response
            ->shouldReceive('isSuccess')->withNoArgs()->once()->andReturn(false)
            ->shouldReceive('getStatusCode')->withNoArgs()->twice()->andReturn(Response::STATUS_CODE_500)
            ->shouldReceive('getBody')->withNoArgs()->once()->andReturn($respBody);

        $this->mockContentStoreCli->shouldReceive('write')
            ->once()
            ->andReturn($response);

        $this->sut->upload(self::IDENTIFIER, new DsFile());
    }

    public function testUploadFailMime(): void
    {
        $this->expectException(MimeNotAllowedException::class);

        $response = m::mock(Response::class);
        $response
            ->shouldReceive('isSuccess')->withNoArgs()->once()->andReturn(false)
            ->shouldReceive('getStatusCode')->withNoArgs()->once()->andReturn(Response::STATUS_CODE_415);

        $this->mockContentStoreCli->shouldReceive('write')
            ->once()
            ->andReturn($response);

        $this->sut->upload(self::IDENTIFIER, new DsFile());
    }
}
