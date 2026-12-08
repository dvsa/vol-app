<?php

declare(strict_types=1);

namespace CommonTest\Common\Form\Element;

use PHPUnit\Framework\TestCase;

final class OptionalSelectTest extends TestCase
{
    public function testSelectNotRequired(): void
    {
        $select = new \Common\Form\Element\OptionalSelect();

        $this->assertFalse($select->getInputSpecification()['required']);
    }
}
