<?php

declare(strict_types=1);

namespace AdminTest\Table;

use PHPUnit\Framework\TestCase;

final class LongTextTableTest extends TestCase
{
    public function testTableUsesTranslationKeyColumns(): void
    {
        $table = require __DIR__ . '/../../../../module/Admin/src/Table/Tables/admin-long-text.table.php';
        $names = array_column($table['columns'], 'name');

        self::assertContains('translationKey', $names);
        self::assertContains('description', $names);
        self::assertNotContains('referenceKey', $names);
        self::assertNotContains('pageName', $names);
    }

    public function testTheWordingColumnShowsPlainTextNotMarkup(): void
    {
        $table = require __DIR__ . '/../../../../module/Admin/src/Table/Tables/long-text-texts.table.php';
        $wording = array_values(array_filter($table['columns'], static fn($column) => $column['title'] === 'Wording'))[0];

        self::assertSame(
            'I declare this &amp; that. First point Second point',
            $wording['formatter'](['translatedText' => "<p class=\"govuk-body\">I declare this &amp; that.</p>\n\n"
                . "<ul class=\"govuk-list govuk-list--bullet\">\n  <li>First point</li>\n  <li>Second point</li>\n</ul>"])
        );
        self::assertSame(
            str_repeat('a', 200) . '...',
            $wording['formatter'](['translatedText' => '<p class="govuk-body">' . str_repeat('a', 250) . '</p>'])
        );
        self::assertNotContains('translatedText', array_column($table['columns'], 'name'));
    }
}
