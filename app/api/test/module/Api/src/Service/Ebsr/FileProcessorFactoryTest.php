<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Service\Ebsr;

use Dvsa\Olcs\Api\Service\Ebsr\FileProcessor;
use Dvsa\Olcs\Api\Service\Ebsr\FileProcessorFactory;
use Dvsa\Olcs\Api\Service\File\FileUploaderInterface;
use Laminas\Filter\Decompress;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase as TestCase;
use Psr\Container\ContainerInterface;

/**
 * Class FileProcessorFactoryTest
 * @package Dvsa\OlcsTest\Api\Service\Ebsr
 */
final class FileProcessorFactoryTest extends TestCase
{
    public function testInvoke(): void
    {
        $mockUploader = m::mock(FileUploaderInterface::class);

        $mockFilter = m::mock(Decompress::class);
        $mockFilter->expects('setAdapter')->with('zip')->andReturnNull();

        $mockSl = m::mock(ContainerInterface::class);
        $mockSl->expects('get')->with('config')->andReturn([]);

        $mockSl->expects('get')->with('FilterManager')->andReturnSelf();
        $mockSl->expects('get')->with('Decompress')->andReturn($mockFilter);

        $mockSl->expects('get')->with('FileUploader')->andReturn($mockUploader);

        $sut = new FileProcessorFactory();

        $this->assertInstanceOf(FileProcessor::class, $sut->__invoke($mockSl, FileProcessor::class));
    }
}
