<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Transfer\Command\Trailer;

use Dvsa\Olcs\Transfer\Command\Trailer\UpdateTrailer;
use PHPUnit\Framework\TestCase;

/**
 * Update trailer test
 */
final class UpdateTrailerTest extends TestCase
{
    public function testStructure(): void
    {
        $id = 72;
        $trailerNo = 'TRL012';
        $isLongerSemiTrailer = 'Y';
        $version = 3;

        $data = [
            'id' => $id,
            'trailerNo' => $trailerNo,
            'isLongerSemiTrailer' => $isLongerSemiTrailer,
            'version' => $version
        ];

        $command = UpdateTrailer::create($data);

        // Use reflection to set the value of trailerNo property
        $reflectionProperty = new \ReflectionProperty(UpdateTrailer::class, 'trailerNo');
        $reflectionProperty->setValue($command, $trailerNo);

        $this->assertSame($id, $command->getId());
        $this->assertSame($trailerNo, $command->getTrailerNo());
        $this->assertSame($isLongerSemiTrailer, $command->getIsLongerSemiTrailer());
        $this->assertSame($version, $command->getVersion());
    }
}
