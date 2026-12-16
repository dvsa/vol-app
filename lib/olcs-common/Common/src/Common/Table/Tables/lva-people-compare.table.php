<?php

use Common\Service\Table\Formatter\Date;
use Common\Service\Table\Formatter\Translate;
use Common\Util\Escape;

return [
    'variables' => [
        'title' => 'lva-people-compare.table.title',
        'empty_message' => 'lva-people-compare.table.empty',
    ],
    'columns' => [
        [
            'title' => 'lva-people-import.column.name',
            'name' => 'name',
        ],
        [
            'title' => 'lva-people-compare.column.application-birth-date',
            'name' => 'applicationBirthDate',
            'formatter' => Date::class,
        ],
        [
            'title' => 'lva-people-compare.column.companies-house-role',
            'formatter' => function ($data) {
                if (empty($data['role'])) {
                    return '';
                }

                /**
                 * @var \Common\Service\Table\TableBuilder $this
                 * @psalm-scope-this \Common\Service\Table\TableBuilder
                 */
                return Escape::html(
                    $this->callFormatter(
                        ['formatter' => Translate::class, 'content' => 'lva-people-import.role.' . $data['role']],
                        $data
                    )
                );
            },
        ],
        [
            'title' => 'lva-people-compare.column.companies-house-birth-date',
            'formatter' => static fn($data) => empty($data['birthMonth'])
                ? ''
                : sprintf('%02d/%d', $data['birthMonth'], $data['birthYear']),
        ],
        [
            'title' => 'lva-people-compare.column.result',
            'formatter' => function ($data) {
                /**
                 * @var \Common\Service\Table\TableBuilder $this
                 * @psalm-scope-this \Common\Service\Table\TableBuilder
                 */
                return Escape::html(
                    $this->callFormatter(
                        ['formatter' => Translate::class, 'content' => 'lva-people-compare.result.' . $data['result']],
                        $data
                    )
                );
            },
        ],
    ],
];
