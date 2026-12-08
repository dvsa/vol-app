<?php

// A PHP config, not neon, so the rule classes are loaded before PHPStan builds its container.
require_once __DIR__ . '/MockeryExpectationCollector.php';
require_once __DIR__ . '/MockeryExpectationRule.php';
require_once __DIR__ . '/MockeryStringClassRule.php';

return [
    'services' => [
        ['class' => Dvsa\Olcs\PHPStan\Rules\MockeryExpectationCollector::class, 'tags' => ['phpstan.collector']],
        ['class' => Dvsa\Olcs\PHPStan\Rules\MockeryExpectationRule::class, 'tags' => ['phpstan.rules.rule']],
        ['class' => Dvsa\Olcs\PHPStan\Rules\MockeryStringClassRule::class, 'tags' => ['phpstan.rules.rule']],
    ],
];
