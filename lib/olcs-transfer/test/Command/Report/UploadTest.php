<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Transfer\Command\Report;

use Dvsa\Olcs\Transfer\Command\Report\Upload;

/**
 * Upload test
 */
final class UploadTest extends \PHPUnit\Framework\TestCase
{
    public function testStructure(): void
    {
        $data = [
            'reportType' => 'type',
            'filename' => 'file_name.txt',
            'content' => 'file content',
            'templateSlug' => 'imaslug',
            'name' => 'imaname'
        ];

        $command = Upload::create($data);

        $this->assertSame('type', $command->getReportType());
        $this->assertSame('file_name.txt', $command->getFilename());
        $this->assertSame('file content', $command->getContent());
        $this->assertSame(
            [
                'reportType' => 'type',
                'filename' => 'file_name.txt',
                'content' => 'file content',
                'templateSlug' => 'imaslug',
                'name' => 'imaname'
            ],
            $command->getArrayCopy()
        );
    }
}
