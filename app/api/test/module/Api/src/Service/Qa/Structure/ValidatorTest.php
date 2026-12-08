<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Service\Qa\Structure;

use Dvsa\Olcs\Api\Service\Qa\Structure\Validator;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use RuntimeException;

/**
 * ValidatorTest
 *
 * @author Jonathan Thomas <jonathan@opalise.co.uk>
 */
final class ValidatorTest extends MockeryTestCase
{
    private Validator $validator;

    private string $rule;

    private array $params;

    #[\Override]
    public function setUp(): void
    {
        $this->rule = 'Between';

        $this->params = [
            'min' => 0,
            'max' => 47
        ];

        $this->validator = new Validator($this->rule, $this->params);
    }

    public function testGetRepresentation(): void
    {
        $expectedRepresentation = [
            'rule' => $this->rule,
            'params' => $this->params
        ];

        $this->assertSame(
            $expectedRepresentation,
            $this->validator->getRepresentation()
        );
    }

    public function testHasRuleTrue(): void
    {
        $this->assertTrue(
            $this->validator->hasRule($this->rule)
        );
    }

    public function testHasRuleFalse(): void
    {
        $this->assertFalse(
            $this->validator->hasRule('OtherRule')
        );
    }

    public function testSetParameter(): void
    {
        $this->validator->setParameter('min', 41);

        $expectedRepresentation = [
            'rule' => $this->rule,
            'params' => [
                'min' => 41,
                'max' => 47
            ]
        ];

        $this->assertSame(
            $expectedRepresentation,
            $this->validator->getRepresentation()
        );
    }

    public function testSetParameterNotFound(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Parameter foo not found in validator');

        $this->validator->setParameter('foo', 28);
    }
}
