<?php

declare(strict_types=1);

namespace CommonTest\View\Helper;

use Common\View\Helper\ApplicationName;

/**
 * Test ApplicationName view helper
 *
 * @author Rob Caiger <rob@clocal.co.uk>
 */
final class ApplicationNameTest extends \PHPUnit\Framework\TestCase
{
    /**
     * Test render without version
     */
    public function testRenderWithoutApplicationName(): void
    {
        $config = [];
        $sut = new ApplicationName($config);

        $this->assertSame('', $sut->__invoke());
        $this->assertSame('', $sut->render());
    }

    /**
     * Test render with version
     */
    public function testRenderWithApplicationName(): void
    {
        $config = ['application-name' => 'Yo'];
        $sut = new ApplicationName($config);

        $this->assertSame('Yo', $sut->__invoke());
        $this->assertSame('Yo', $sut->render());
    }
}
