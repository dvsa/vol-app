<?php

declare(strict_types=1);

namespace CommonTest\Filter;

use Laminas\Filter\Decompress;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Common\Filter\DecompressToTmp;
use Mockery as m;

/**
 * Class DecompressUploadToTmpTest
 *
 * This test mocks register_shutdown_function in the Common\Filter namespace, this mock will affect other tests in the
 * same namespace.
 *
 * @package CommonTest\Filter
 */
#[\PHPUnit\Framework\Attributes\Group('UnsafeMocking')]
final class DecompressToTmpTest extends MockeryTestCase
{
    public function testFilter(): void
    {
        $filename = 'testFile.zip';
        $tmpDir = '/tmp/';
        $extractDir = '/tmp/zipUvf4glz/';
        $filePath = '/tmp/zipUvf4glz/testFile/';

        if (!function_exists('Common\Filter\register_shutdown_function')) {
            eval('namespace Common\Filter; function register_shutdown_function ($callback) { $callback(); }');
        }

        $mockFilter = m::mock(Decompress::class);
        $mockFilter->expects('filter')->with($filename)->andReturn($filePath);

        $mockFileSystem = m::mock(\Common\Filesystem\Filesystem::class);
        $mockFileSystem->expects('createTmpDir')->with($tmpDir, 'zip')->andReturn($extractDir);
        $mockFileSystem->expects('remove')->with($extractDir)->andReturnNull();

        $mockFilter->shouldReceive('getAdapterOptions')->withNoArgs()->once()->andReturn([]);
        $mockFilter->shouldReceive('setAdapterOptions')
            ->with(['target' => $extractDir])->once()->andReturn(Decompress::class);

        $sut = new DecompressToTmp();
        $sut->setDecompressFilter($mockFilter);
        $sut->setTempRootDir($tmpDir);
        $sut->setFileSystem($mockFileSystem);

        $result = $sut->filter($filename);

        $this->assertEquals($filePath, $result);
    }
}
