<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Transfer\Query\Template;

use Dvsa\Olcs\Transfer\Query\Template\PreviewTemplateSource;
use PHPUnit\Framework\TestCase;

/**
 * PreviewTemplateSource Test
 */
final class PreviewTemplateSourceTest extends TestCase
{
    public function testStructure(): void
    {
        $id = 47;
        $source = '{{ var1 }} test {{ var2 }}';

        $data = [
            'id' => $id,
            'source' => $source,
        ];

        $sut = PreviewTemplateSource::create($data);

        $this->assertSame($id, $sut->getId());
        $this->assertSame($source, $sut->getSource());

        $this->assertSame(
            $data,
            $sut->getArrayCopy()
        );
    }
}
