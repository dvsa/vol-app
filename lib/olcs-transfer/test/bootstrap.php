<?php

declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';

// A stub for a method the mocked class doesn't have would otherwise keep passing after a rename.
Mockery::getConfiguration()->allowMockingNonExistentMethods(false);
