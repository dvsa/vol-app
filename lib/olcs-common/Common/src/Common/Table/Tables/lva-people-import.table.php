<?php

use Common\Service\Table\Formatter\Translate;
use Common\Util\Escape;

return [
    'variables' => [
        'title' => 'lva-people-import.table.title',
        'empty_message' => 'lva-people-import.table.empty',
    ],
    'columns' => [
        [
            'title' => 'lva-people-import.column.name',
            'name' => 'name',
        ],
        [
            'title' => 'lva-people-import.column.role',
            'formatter' => function ($data) {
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
            'title' => 'lva-people-import.column.birth-date',
            'formatter' => static fn($data) => empty($data['birthMonth'])
                ? ''
                : sprintf('%02d/%d', $data['birthMonth'], $data['birthYear']),
        ],
        [
            'title' => 'lva-people-import.column.status',
            'formatter' => function ($data) {
                $canAdd = !$data['isCorporate'] && empty($data['alreadyAdded']) && !empty($data['addUrl']);

                $status = match (true) {
                    $canAdd => 'add',
                    $data['isCorporate'] => 'corporate',
                    !empty($data['alreadyAdded']) => 'added',
                    default => 'manual',
                };

                /**
                 * @var \Common\Service\Table\TableBuilder $this
                 * @psalm-scope-this \Common\Service\Table\TableBuilder
                 */
                $label = Escape::html(
                    $this->callFormatter(
                        ['formatter' => Translate::class, 'content' => 'lva-people-import.status.' . $status],
                        $data
                    )
                );

                if (!$canAdd) {
                    return $label;
                }

                return sprintf(
                    '<a class="govuk-link" href="%s">%s<span class="govuk-visually-hidden"> %s</span></a>',
                    Escape::htmlAttr($data['addUrl']),
                    $label,
                    Escape::html($data['name'])
                );
            },
        ],
    ],
];
