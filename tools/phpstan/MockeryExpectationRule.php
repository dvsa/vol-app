<?php

declare(strict_types=1);

namespace Dvsa\Olcs\PHPStan\Rules;

use PhpParser\Node;
use PHPStan\Analyser\Scope;
use PHPStan\Node\CollectedDataNode;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/**
 * Reports what MockeryExpectationCollector found. A trait's code is collected once for each class that uses it,
 * so each finding is reported once, against the trait, and the baseline doesn't move when a class starts or
 * stops using the trait.
 *
 * @implements Rule<CollectedDataNode>
 */
final class MockeryExpectationRule implements Rule
{
    public function getNodeType(): string
    {
        return CollectedDataNode::class;
    }

    /**
     * @return list<IdentifierRuleError>
     */
    public function processNode(Node $node, Scope $scope): array
    {
        $unique = [];
        foreach ($node->get(MockeryExpectationCollector::class) as $perFunction) {
            foreach ($perFunction as [$file, $findings]) {
                foreach ($findings as [$line, $position, $identifier, $message]) {
                    $unique["$file\0$position\0$identifier\0$message"] = [$file, $line, $identifier, $message];
                }
            }
        }

        $errors = [];
        foreach ($unique as [$file, $line, $identifier, $message]) {
            $errors[] = RuleErrorBuilder::message($message)
                ->identifier($identifier)
                ->file($file)
                ->line($line)
                ->build();
        }

        return $errors;
    }
}
