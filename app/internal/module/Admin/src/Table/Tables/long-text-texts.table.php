<?php

use Common\Util\Escape;

$table = require __DIR__ . '/translation-key-texts.table.php';

foreach ($table['columns'] as $index => $column) {
    if (($column['name'] ?? null) !== 'translatedText') {
        continue;
    }

    $table['columns'][$index] = [
        'title' => 'Wording',
        'formatter' => static function ($row) {
            $text = preg_replace('#</(?:p|li|ul|ol|h[1-6])>#', '$0 ', (string) ($row['translatedText'] ?? ''));
            $text = trim((string) preg_replace('/\s+/', ' ', html_entity_decode(strip_tags((string) $text))));

            return Escape::html(mb_strlen($text) > 200 ? rtrim(mb_substr($text, 0, 200)) . '...' : $text);
        },
    ];
}

return $table;
