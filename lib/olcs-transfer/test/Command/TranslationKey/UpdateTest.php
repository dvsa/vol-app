<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Transfer\Command\TranslationKey;

use Dvsa\Olcs\Transfer\Command\TranslationKey\Update;

/**
 * Update test
 */
final class UpdateTest extends \PHPUnit\Framework\TestCase
{
    public function testStructure(): void
    {
        $data = [
            'id' => 'STRID',
            'translationsArray' => [
                'en_GB' => 'English',
                'cy_GB' => 'Welsh',
                'en_NI' => 'English (NI)',
                'cy_NI' => 'Welsh (NI)'
            ]
        ];

        $command = Update::create($data);

        $this->assertSame($data['id'], $command->getId());
        $this->assertSame($data['translationsArray'], $command->getTranslationsArray());
    }
}
