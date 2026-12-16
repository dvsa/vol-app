<?php

declare(strict_types=1);

namespace Dvsa\Olcs\PHPStan\Rules;

use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\ArrayItem;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\ArrowFunction;
use PhpParser\Node\Expr\Closure;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\FunctionLike;
use PhpParser\Node\Identifier;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\ClassLike;
use PHPStan\Analyser\Scope;
use PHPStan\Collectors\Collector;

/**
 * Holds Mockery expectations to the policy in docs/app/testing.md: every expects() and shouldReceive() names its
 * arguments and its return, and every shouldReceive() its count. Also reports the forms that let a test pass
 * without checking anything: shouldIgnoreMissing(), allows() and 'a->b' chains.
 * MockeryExpectationRule reports what this collects: per function, its file (a trait's own, not the using
 * class's) and its findings, each [line, file position, identifier, message].
 *
 * @phpstan-type Finding array{int, int, string, string}
 * @phpstan-type Collected array{string, list<Finding>}
 * @implements Collector<FunctionLike, Collected>
 */
final class MockeryExpectationCollector implements Collector
{
    private const STARTERS = ['shouldReceive', 'expects', 'allows', 'shouldNotReceive'];
    private const WITH = ['with', 'withNoArgs', 'withArgs', 'withSomeOfArgs'];
    private const EXACT_COUNTS = ['once', 'twice', 'times', 'never'];
    private const LOOSE_COUNTS = ['zeroOrMoreTimes', 'atLeast', 'atMost', 'between'];

    public function getNodeType(): string
    {
        return FunctionLike::class;
    }

    /**
     * @return Collected|null
     */
    public function processNode(Node $node, Scope $scope): ?array
    {
        // an arrow function's body is checked with the function around it
        if ($node instanceof ArrowFunction) {
            return null;
        }

        $calls = [];
        foreach ($node->getStmts() ?? [] as $stmt) {
            $this->collect($stmt, $calls);
        }

        $inner = [];
        foreach ($calls as $call) {
            if ($call->var instanceof MethodCall) {
                $inner[spl_object_id($call->var)] = true;
            }
        }

        $errors = [];
        foreach ($calls as $call) {
            if (!isset($inner[spl_object_id($call)])) {
                array_push($errors, ...$this->checkChain($call));
            }
        }

        if ($errors === []) {
            return null;
        }
        $file = $scope->isInTrait() ? $scope->getTraitReflection()->getFileName() : null;

        return [$file ?? $scope->getFile(), $errors];
    }

    /**
     * @param list<MethodCall> $calls
     */
    private function collect(Node $node, array &$calls): void
    {
        // closures and classes declared inside are checked as functions of their own
        if ($node instanceof Closure || $node instanceof ClassLike) {
            return;
        }
        if ($node instanceof MethodCall) {
            $calls[] = $node;
        }
        foreach ($node->getSubNodeNames() as $name) {
            $sub = $node->$name;
            foreach (is_array($sub) ? $sub : [$sub] as $child) {
                if ($child instanceof Node) {
                    $this->collect($child, $calls);
                }
            }
        }
    }

    /**
     * @return list<Finding>
     */
    private function checkChain(MethodCall $top): array
    {
        $chain = [];
        for ($call = $top; $call instanceof MethodCall; $call = $call->var) {
            if ($call->name instanceof Identifier) {
                array_unshift($chain, $call);
            }
        }

        $errors = [];
        $segment = null;
        foreach ($chain as $call) {
            $name = $this->name($call);
            if ($name === 'shouldIgnoreMissing') {
                $errors[] = $this->error(
                    'shouldIgnoreMissing() lets the mock absorb any call; expect each call instead.',
                    'mockery.ignoreMissing',
                    $call,
                );
            }
            if (in_array($name, self::STARTERS, true)) {
                if ($segment !== null) {
                    array_push($errors, ...$this->checkExpectation($segment));
                }
                $segment = [$call];
            } elseif ($segment !== null) {
                $segment[] = $call;
            }
        }
        if ($segment !== null) {
            array_push($errors, ...$this->checkExpectation($segment));
        }

        return $errors;
    }

    /**
     * @param non-empty-list<MethodCall> $segment
     * @return list<Finding>
     */
    private function checkExpectation(array $segment): array
    {
        $start = $segment[0];
        $starter = $this->name($start);
        $args = $start->getArgs();

        $chains = $this->chains($args);
        if ($chains !== []) {
            return array_map(
                fn (string $chain): array => $this->error(
                    sprintf("'%s' makes Mockery invent a mock for each link; mock each link explicitly.", $chain),
                    'mockery.demeterChain',
                    $start,
                ),
                $chains,
            );
        }
        if ($starter === 'allows') {
            return [$this->error(
                'allows() is never checked; use expects() or shouldReceive() with a count.',
                'mockery.allows',
                $start,
            )];
        }

        $rest = array_slice($segment, 1);
        // Mockery names methods in strings; anything else is an array of them or a PHPUnit mock's expects()
        $named = array_filter(
            $args,
            static fn (Arg $arg): bool => $arg->value instanceof String_ || $arg->value instanceof Variable,
        );
        if (
            $starter === 'shouldNotReceive'
            || count($named) !== count($args)
            || $this->name($rest[0] ?? $start) === 'method'
        ) {
            return [];
        }

        $argsGiven = false;
        if ($args === []) {
            // expects()->method($arg): the next call names the method and its arguments
            if ($rest === []) {
                return [];
            }
            $expectation = sprintf('%s()->%s()', $starter, $this->name($rest[0]));
            $rest = array_slice($rest, 1);
            $argsGiven = true;
        } else {
            $expectation = sprintf('%s(%s)', $starter, implode(', ', array_map($this->describe(...), $args)));
        }

        $names = array_map($this->name(...), $rest);
        if (in_array('never', $names, true)) {
            return [];
        }

        $errors = [];
        if (!$argsGiven && array_intersect($names, self::WITH) === []) {
            $errors[] = $this->error(
                sprintf('%s has no with() or withNoArgs().', $expectation),
                'mockery.missingWith',
                $start,
            );
        }
        $returns = array_filter(
            $names,
            static fn (string $n): bool => str_starts_with($n, 'andReturn') || str_starts_with($n, 'andThrow')
                || in_array($n, ['andYield', 'passthru'], true),
        );
        if ($returns === []) {
            $errors[] = $this->error(
                sprintf('%s has no andReturn...() or andThrow...().', $expectation),
                'mockery.missingReturn',
                $start,
            );
        }
        if ($starter === 'shouldReceive') {
            if (array_intersect($names, self::LOOSE_COUNTS) !== []) {
                $errors[] = $this->error(
                    sprintf('%s has a loose count; give the exact count.', $expectation),
                    'mockery.looseCount',
                    $start,
                );
            } elseif (array_intersect($names, self::EXACT_COUNTS) === []) {
                $errors[] = $this->error(
                    sprintf('%s has no count; use expects() or add once(), twice() or times().', $expectation),
                    'mockery.missingCount',
                    $start,
                );
            }
        }

        return $errors;
    }

    /**
     * Mockery takes several method names, or an array of them as keys to return values, and any one can be a chain
     *
     * @param array<Arg> $args
     * @return list<string>
     */
    private function chains(array $args): array
    {
        $chains = [];
        foreach ($args as $arg) {
            $names = $arg->value instanceof Array_
                ? array_map(static fn (?ArrayItem $item): ?Expr => $item?->key, $arg->value->items)
                : [$arg->value];
            foreach ($names as $name) {
                if ($name instanceof String_ && str_contains($name->value, '->')) {
                    $chains[] = $name->value;
                }
            }
        }

        return $chains;
    }

    private function name(MethodCall $call): string
    {
        return $call->name instanceof Identifier ? $call->name->toString() : '';
    }

    private function describe(Arg $arg): string
    {
        $value = $arg->value;
        if ($value instanceof String_) {
            return "'" . $value->value . "'";
        }

        return $value instanceof Variable && is_string($value->name) ? '$' . $value->name : '...';
    }

    /**
     * @return Finding
     */
    private function error(string $message, string $identifier, MethodCall $call): array
    {
        // the method name's own position: a fluent statement starts on its first line, not this call's
        return [$call->name->getStartLine(), $call->name->getStartFilePos(), $identifier, $message];
    }
}
