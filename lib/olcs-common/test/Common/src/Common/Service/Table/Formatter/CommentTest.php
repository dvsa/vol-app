<?php

declare(strict_types=1);

namespace CommonTest\Service\Table\Formatter;

use Common\Service\Table\Formatter\Comment;

/**
 * Class CommentTest
 * @package CommonTest\Service\Table\Formatter
 */
final class CommentTest extends \PHPUnit\Framework\TestCase
{
    public function testFormat(): void
    {
        $sut = new Comment();
        $result = $sut->format(
            ['statusField' => "Test \nnote"],
            ['name' => 'statusField', 'formatter' => 'comment']
        );

        $this->assertSame("Test <br />\nnote", $result);

        // test empty comment
        $result = $sut->format(
            ['statusField' => null],
            ['name' => 'statusField', 'formatter' => 'comment']
        );

        $this->assertSame('', $result);

        // test comment with maxlength
        $result = $sut->format(
            ['statusField' =>  "Test \nnote"],
            ['name' => 'statusField', 'formatter' => 'comment', 'maxlength' => 8]
        );

        $this->assertSame("Test <br />\nno...", $result);

        // test comment with maxlength and custom append
        $result = $sut->format(
            ['statusField' =>  "Test \nnote"],
            ['name' => 'statusField', 'formatter' => 'comment', 'maxlength' => 8, 'append' => '[cont]']
        );

        $this->assertSame("Test <br />\nno[cont]", $result);
    }
}
