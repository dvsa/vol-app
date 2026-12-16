<?php

declare(strict_types=1);

/**
 * Create Document Test
 *
 * @author Alex Peshkov <alex.peshkov@valtech.co.uk>
 */

namespace Dvsa\OlcsTest\Api\Domain\Command\Document;

use Dvsa\Olcs\Api\Domain\Command\Document\CreateDocument;

/**
 * Create Document Test
 *
 * @author Alex Peshkov <alex.peshkov@valtech.co.uk>
 */
final class CreateDocumentTest extends \PHPUnit\Framework\TestCase
{
    public function testStructure(): void
    {
        $command = CreateDocument::create(
            [
                'identifier' => 1,
                'description' => 'desc',
                'filename' => 'filename',
                'licence' => 2,
                'category' => 3,
                'subCategory' => 4,
                'isExternal' => 1,
                'issuedDate' => '2015-01-01',
                'size' => 100,
                'user' => 1,
                'isPostSubmissionUpload' => 0
            ]
        );

        $this->assertSame(1, $command->getIdentifier());
        $this->assertSame('desc', $command->getDescription());
        $this->assertSame('filename', $command->getFilename());
        $this->assertSame(2, $command->getLicence());
        $this->assertSame(3, $command->getCategory());
        $this->assertSame(4, $command->getSubCategory());
        $this->assertSame(1, $command->getIsExternal());
        $this->assertSame('2015-01-01', $command->getIssuedDate());
        $this->assertSame(100, $command->getSize());
        $this->assertSame(1, $command->getUser());
        $this->assertSame(0, $command->getIsPostSubmissionUpload());
    }
}
