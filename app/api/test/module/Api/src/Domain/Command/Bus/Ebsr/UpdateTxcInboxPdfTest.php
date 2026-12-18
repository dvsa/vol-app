<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Domain\Command\Bus\Ebsr;

use Dvsa\Olcs\Api\Domain\Command\Bus\Ebsr\UpdateTxcInboxPdf;

/**
 * Update Txc Inbox PDF Test
 *
 * @author Ian Lindsay <ian@hemera-business-services.co.uk>
 */
final class UpdateTxcInboxPdfTest extends \PHPUnit\Framework\TestCase
{
    public function testStructure(): void
    {
        $id = 1;
        $document = 2;
        $pdfType = 'pdf type';

        $command = UpdateTxcInboxPdf::create(
            [
                'id' => $id,
                'document' => $document,
                'pdfType' => $pdfType,
            ]
        );

        $this->assertSame($id, $command->getId());
        $this->assertSame($document, $command->getDocument());
        $this->assertSame($pdfType, $command->getPdfType());
    }
}
