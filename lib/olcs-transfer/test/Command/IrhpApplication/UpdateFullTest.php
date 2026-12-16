<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Transfer\Command\IrhpApplication;

use Dvsa\Olcs\Transfer\Command\IrhpApplication\UpdateFull;

/**
 * Update full test
 *
 * @author Jonathan Thomas <jonathan@opalise.co.uk>
 */
final class UpdateFullTest extends \PHPUnit\Framework\TestCase
{
    public function testStructure(): void
    {
        $id = 456;
        $dateReceived = '2020-09-01';
        $permitsRequired = [
            'permitsRequiredKey1' => 'permitsRequiredValue1',
            'permitsRequiredKey2' => 'permitsRequiredValue2',
        ];
        $declaration = 1;
        $postData = [
            'postDataKey1' => 'postDataValue1',
            'postDataKey2' => 'postDataValue2',
        ];
        $checked = true;
        $corCertificateNumber = 'UKCR21/00562';

        $data = [
            'id' => $id,
            'dateReceived' => $dateReceived,
            'permitsRequired' => $permitsRequired,
            'declaration' => $declaration,
            'postData' => $postData,
            'checked' => $checked,
            'corCertificateNumber' => $corCertificateNumber,
        ];

        $command = UpdateFull::create($data);

        $this->assertSame($id, $command->getId());
        $this->assertSame($dateReceived, $command->getDateReceived());
        $this->assertSame($permitsRequired, $command->getPermitsRequired());
        $this->assertSame($declaration, $command->getDeclaration());
        $this->assertSame($postData, $command->getPostData());
        $this->assertSame($checked, $command->getChecked());
        $this->assertSame($corCertificateNumber, $command->getCorCertificateNumber());
    }
}
