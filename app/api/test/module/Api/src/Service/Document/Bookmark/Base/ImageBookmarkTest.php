<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Service\Document\Bookmark\Base;

use Dvsa\OlcsTest\Api\Service\Document\Bookmark\Base\Stub\ImageBookmarkStub;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Dvsa\Olcs\Api\Service\Document\Parser\ParserInterface;

#[\PHPUnit\Framework\Attributes\CoversClass(\Dvsa\Olcs\Api\Service\Document\Bookmark\Base\ImageBookmark::class)]
final class ImageBookmarkTest extends MockeryTestCase
{
    public function testGetImageFail(): void
    {
        $name = 'unit_Name';

        $mockFs = m::mock();
        $mockFs->expects('read')->with('/templates/Image/unit_Name.jpg')->andReturn(null);

        /** @var ImageBookmarkStub|m\MockInterface $sut */
        $sut = new ImageBookmarkStub();
        $sut->setFileStore($mockFs);

        //  expect
        $this->expectException(\RuntimeException::class);

        //  call
        $sut->getImage($name);
    }

    public function testGetImageFailWhenFileReadReturnsFalse(): void
    {
        $mockFs = m::mock();
        // The content store returns File|false (never null); a missing image must still raise,
        // not fatal on getContent() against a bool.
        $mockFs->expects('read')->with('/templates/Image/unit_Name.jpg')->andReturn(false);

        $sut = new ImageBookmarkStub();
        $sut->setFileStore($mockFs);

        $this->expectException(\RuntimeException::class);

        $sut->getImage('unit_Name');
    }

    public function testGetImageOk(): void
    {
        $name = 'unit_Name';

        $expectWidth = 21;
        $expectHeight = 11;

        // base64 representation of an empty, white 21x11 jpeg
        $expectContent = base64_decode(
            '/9j/4AAQSkZJRgABAQAAAQABAAD/2wBDAAMCAgICAgMCAgIDAwMDBAYEBAQEBAgGBgUGCQgKCgkICQkKDA8' .
            'MCgsOCwkJDRENDg8QEBEQCgwSExIQEw8QEBD/wAALCAALABUBAREA/8QAFQABAQAAAAAAAAAAAAAAAAAAAA' .
            'n/xAAUEAEAAAAAAAAAAAAAAAAAAAAA/9oACAEBAAA/AKpgA//Z'
        );

        $mockFile = m::mock()
            ->expects('getContent')
            ->withNoArgs()
            ->andReturn($expectContent)
            ->getMock();

        $mockFs = m::mock()
            ->expects('read')
            ->with('/templates/Image/' . $name . '.jpg')
            ->andReturn($mockFile)
            ->getMock();

        /** @var \Dvsa\Olcs\Api\Service\Document\Parser\ParserInterface|m\MockInterface $mockParser */
        $mockParser = m::mock(ParserInterface::class)
            ->expects('renderImage')
            ->with($expectContent, $expectWidth, $expectHeight, 'jpeg')
            ->andReturn('EXPECTED')
            ->getMock();

        /** @var ImageBookmarkStub $sut */
        $sut = new ImageBookmarkStub();
        $sut->setParser($mockParser);
        $sut->setFileStore($mockFs);

        $this->assertSame('EXPECTED', $sut->getImage($name));
    }
}
