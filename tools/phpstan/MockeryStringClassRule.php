<?php

declare(strict_types=1);

namespace Dvsa\Olcs\PHPStan\Rules;

use PhpParser\Node;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\String_;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/**
 * Reports m::mock('Some\Class'): a class named in a string isn't checked and doesn't follow a rename.
 * 'overload:' and 'alias:' mocks and partial mocks written as 'Class[method]' have to be strings.
 *
 * @implements Rule<StaticCall>
 */
final class MockeryStringClassRule implements Rule
{
    public function getNodeType(): string
    {
        return StaticCall::class;
    }

    /**
     * @return list<IdentifierRuleError>
     */
    public function processNode(Node $node, Scope $scope): array
    {
        if (!$node->class instanceof Name || !$node->name instanceof Identifier) {
            return [];
        }
        if (
            ltrim($scope->resolveName($node->class), '\\') !== 'Mockery'
            || !in_array($node->name->toLowerString(), ['mock', 'spy'], true)
        ) {
            return [];
        }
        $first = $node->getArgs()[0]->value ?? null;
        if (!$first instanceof String_ || preg_match('/^(overload|alias):|\[/', $first->value)) {
            return [];
        }

        return [
            RuleErrorBuilder::message(
                sprintf("Name the mocked class with ::class instead of the string '%s'.", $first->value),
            )
                ->identifier('mockery.stringClass')
                ->build(),
        ];
    }
}
