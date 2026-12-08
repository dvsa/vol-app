<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Domain\Command\Document;

use Dvsa\Olcs\Api\Domain\Command\Document\GenerateAndStoreWithMultipleAddresses;
use Mockery\Adapter\Phpunit\MockeryTestCase;

final class GenerateAndStoreWithMultipleAddressesTest extends MockeryTestCase
{
    public function testStructure(): void
    {
        $command = GenerateAndStoreWithMultipleAddresses::create(
            [
                'GenerateCommandData' => [],
                'addressBookmark' => [],
                'sendToAddresses' => [],
                'bookmarkBundle' => []
            ]
        );

        $this->assertSame([], $command->getGenerateCommandData());
        $this->assertSame([], $command->getAddressBookmark());
        $this->assertSame([], $command->getSendToAddresses());
        $this->assertSame([], $command->getBookmarkBundle());
    }
}
