<?php

namespace Dvsa\OlcsTest\Transfer;

use PHPUnit\Framework\Assert as Assert;

/**
 * Trait DtoWithoutOptionalFieldsTest
 */
trait DtoWithoutOptionalFieldsTest
{
    #[\PHPUnit\Framework\Attributes\DoesNotPerformAssertions]
    public function testDefaultValues(): void
    {
        // the test as defined by DtoTest is only relevant to Dto with optional fields
    }

    /**
     * @inheritDoc
     */
    protected function getOptionalDtoFields()
    {
        return [];
    }
}
