<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Domain\Command\Document;

use Dvsa\Olcs\Api\Domain\Command\Document\UploadCsv as UploadCsvCmd;

/**
 * @see UploadCsvCmd
 */
final class UploadCsvTest extends \PHPUnit\Framework\TestCase
{
    public function testStructure(): void
    {
        $csvContent = ['content'];
        $fileDescription = 'file description';
        $category = 555;
        $subCategory = 666;
        $user = 777;

        $command = UploadCsvCmd::create(
            [
                'csvContent' => $csvContent,
                'fileDescription' => $fileDescription,
                'category' => $category,
                'subCategory' => $subCategory,
                'user' => $user,
            ]
        );

        $this->assertSame($csvContent, $command->getCsvContent());
        $this->assertSame($fileDescription, $command->getFileDescription());
        $this->assertSame($category, $command->getCategory());
        $this->assertSame($subCategory, $command->getSubCategory());
        $this->assertSame($user, $command->getUser());
    }
}
