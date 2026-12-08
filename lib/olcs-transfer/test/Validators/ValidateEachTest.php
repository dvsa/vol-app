<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Transfer\Validators;

use Dvsa\Olcs\Transfer\Validators\EmailAddress;
use Dvsa\Olcs\Transfer\Validators\ValidateEach;
use Laminas\Validator\Digits;
use Laminas\Validator\GreaterThan;
use Laminas\Validator\IsCountable;
use Laminas\Validator\NotEmpty;
use Laminas\Validator\ValidatorInterface;
use PHPUnit\Framework\TestCase;

final class ValidateEachTest extends TestCase
{
    public function testConstructorThrowsExceptionWhenNoChildrenAreSet(): void
    {
        // Set Expectations
        $this->expectException(\Laminas\Validator\Exception\InvalidArgumentException::class);
        $this->expectExceptionMessage("Invalid option 'children'");

        // Execute
        new ValidateEach();
    }

    #[\PHPUnit\Framework\Attributes\Depends('testConstructorThrowsExceptionWhenNoChildrenAreSet')]
    public function testConstructorThrowsExceptionWhenNoChildrenAreEmpty(): void
    {
        // Set Expectations
        $this->expectException(\Laminas\Validator\Exception\InvalidArgumentException::class);
        $this->expectExceptionMessage("Invalid option 'children': option should not be empty");

        // Execute
        new ValidateEach(['children' => []]);
    }

    public function testIsValidator(): void
    {
        // Setup
        $validator = new ValidateEach(['children' => [['name' => Digits::class]]]);

        // Assert
        $this->assertInstanceOf(ValidatorInterface::class, $validator);
    }

    #[\PHPUnit\Framework\Attributes\Depends('testIsValidator')]
    public function testIsValidValidatesASingleValidValueAgainstAChildValidatorAndReturnsTrue(): void
    {
        // Setup
        $validator = new ValidateEach(['children' => [['name' => Digits::class]]]);

        // Execute
        $result = $validator->isValid(['1234']);

        // Assert
        $this->assertTrue($result);
    }

    #[\PHPUnit\Framework\Attributes\Depends('testIsValidValidatesASingleValidValueAgainstAChildValidatorAndReturnsTrue')]
    public function testIsValidValidatesASingleValidValueAgainstAChildValidatorAndSetsNoMessages(): void
    {
        // Setup
        $validator = new ValidateEach(['children' => [['name' => Digits::class]]]);

        // Execute
        $validator->isValid(['1234']);

        // Assert
        $this->assertEmpty($validator->getMessages());
    }

    #[\PHPUnit\Framework\Attributes\Depends('testIsValidValidatesASingleValidValueAgainstAChildValidatorAndReturnsTrue')]
    public function testIsValidValidatesMultipleValidValuesAgainstAChildValidatorAndReturnsTrue(): void
    {
        // Setup
        $validator = new ValidateEach(['children' => [['name' => Digits::class]]]);

        // Execute
        $result = $validator->isValid(['1234', 1]);

        // Assert
        $this->assertTrue($result);
    }

    #[\PHPUnit\Framework\Attributes\Depends('testIsValidValidatesMultipleValidValuesAgainstAChildValidatorAndReturnsTrue')]
    #[\PHPUnit\Framework\Attributes\Depends('testIsValidValidatesASingleValidValueAgainstAChildValidatorAndSetsNoMessages')]
    public function testIsValidValidatesMultipleValidValuesAgainstAChildValidatorAndSetsNoMessages(): void
    {
        // Setup
        $validator = new ValidateEach(['children' => [['name' => Digits::class]]]);

        // Execute
        $validator->isValid(['1234', 1]);

        // Assert
        $this->assertEmpty($validator->getMessages());
    }

    #[\PHPUnit\Framework\Attributes\Depends('testIsValidator')]
    public function testIsValidValidatesASingleInvalidValueAgainstAChildValidatorAndReturnsFalse(): void
    {
        // Setup
        $validator = new ValidateEach(['children' => [['name' => Digits::class]]]);

        // Execute
        $result = $validator->isValid(['12a34']);

        // Assert
        $this->assertFalse($result);
    }

    #[\PHPUnit\Framework\Attributes\Depends('testIsValidValidatesASingleInvalidValueAgainstAChildValidatorAndReturnsFalse')]
    #[\PHPUnit\Framework\Attributes\Depends('testIsValidValidatesASingleValidValueAgainstAChildValidatorAndSetsNoMessages')]
    public function testIsValidValidatesASingleInvalidValueAgainstAChildValidatorAndSetsMessages(): void
    {
        // Setup
        $validator = new ValidateEach(['children' => [['name' => Digits::class]]]);

        // Execute
        $validator->isValid(['12a34']);

        // Assert
        $this->assertCount(1, $validator->getMessages());
    }

    #[\PHPUnit\Framework\Attributes\Depends('testIsValidValidatesASingleInvalidValueAgainstAChildValidatorAndReturnsFalse')]
    public function testIsValidValidatesMultipleInvalidValuesAgainstAChildValidatorAndReturnsFalse(): void
    {
        // Setup
        $validator = new ValidateEach(['children' => [['name' => Digits::class]]]);

        // Execute
        $result = $validator->isValid(['12a34', 'a']);

        // Assert
        $this->assertFalse($result);
    }

    #[\PHPUnit\Framework\Attributes\Depends('testIsValidValidatesMultipleInvalidValuesAgainstAChildValidatorAndReturnsFalse')]
    #[\PHPUnit\Framework\Attributes\Depends('testIsValidValidatesASingleInvalidValueAgainstAChildValidatorAndSetsMessages')]
    public function testIsValidValidatesMultipleInvalidValuesAgainstAChildValidatorAndSetsMessages(): void
    {
        // Setup
        $validator = new ValidateEach(['children' => [['name' => Digits::class]]]);

        // Execute
        $validator->isValid(['12a34', 'a']);

        // Assert
        $this->assertCount(2, $validator->getMessages());
    }

    #[\PHPUnit\Framework\Attributes\Depends('testIsValidValidatesASingleInvalidValueAgainstAChildValidatorAndSetsMessages')]
    public function testIsValidSetsMessagesWithKeysEqualToTheIndexOfTheInvalidArrayItemAndTheOriginalValidatorKey(): void
    {
        // Setup
        $validator = new ValidateEach(['children' => [['name' => Digits::class]]]);
        $expectedKeys = [sprintf('0.%s', Digits::NOT_DIGITS)];

        // Execute
        $validator->isValid(['12a34']);

        // Assert
        $this->assertSame($expectedKeys, array_keys($validator->getMessages()));
    }

    #[\PHPUnit\Framework\Attributes\Depends('testIsValidSetsMessagesWithKeysEqualToTheIndexOfTheInvalidArrayItemAndTheOriginalValidatorKey')]
    public function testIsValidSetsMessagesWithKeysEqualToTheIndexOfTheInvalidArrayItemAndTheOriginalValidatorKeyWhenSomeValuesAreValidAndOthersAreNot(): void
    {
        // Setup
        $validator = new ValidateEach(['children' => [['name' => Digits::class]]]);
        $expectedKeys = [sprintf('1.%s', Digits::NOT_DIGITS)];

        // Execute
        $validator->isValid([1, 'a']);

        // Assert
        $this->assertSame($expectedKeys, array_keys($validator->getMessages()));
    }

    #[\PHPUnit\Framework\Attributes\Depends('testIsValidValidatesASingleValidValueAgainstAChildValidatorAndReturnsTrue')]
    public function testIsValidValidatesAValidValueAgainstMultipleChildValidatorsAndReturnsTrue(): void
    {
        // Setup
        $validator = new ValidateEach(['children' => [['name' => Digits::class], ['name' => NotEmpty::class]]]);

        // Execute
        $result = $validator->isValid([1]);

        // Assert
        $this->assertTrue($result);
    }

    #[\PHPUnit\Framework\Attributes\Depends('testIsValidValidatesASingleValidValueAgainstAChildValidatorAndSetsNoMessages')]
    public function testIsValidValidatesAValidValueAgainstMultipleChildValidatorsAndDoesNotSetMessages(): void
    {
        // Setup
        $validator = new ValidateEach(['children' => [['name' => Digits::class], ['name' => NotEmpty::class]]]);

        // Execute
        $validator->isValid([1]);

        // Assert
        $this->assertEmpty($validator->getMessages());
    }

    #[\PHPUnit\Framework\Attributes\Depends('testIsValidValidatesASingleInvalidValueAgainstAChildValidatorAndReturnsFalse')]
    public function testIsValidValidatesAnInvalidValueAgainstMultipleChildValidatorsAndReturnsFalse(): void
    {
        // Setup
        $validator = new ValidateEach(['children' => [['name' => Digits::class], ['name' => EmailAddress::class]]]);

        // Execute
        $result = $validator->isValid(['0']);

        // Assert
        $this->assertFalse($result);
    }

    #[\PHPUnit\Framework\Attributes\Depends('testIsValidValidatesASingleInvalidValueAgainstAChildValidatorAndSetsMessages')]
    public function testIsValidValidatesAnInvalidValueAgainstMultipleChildValidatorsAndSetsMessages(): void
    {
        // Setup
        $validator = new ValidateEach(['children' => [['name' => Digits::class], ['name' => EmailAddress::class]]]);

        // Execute
        $validator->isValid(['0']);

        // Assert
        $this->assertCount(1, $validator->getMessages());
    }

    #[\PHPUnit\Framework\Attributes\Depends('testIsValidValidatesAnInvalidValueAgainstMultipleChildValidatorsAndSetsMessages')]
    #[\PHPUnit\Framework\Attributes\Depends('testIsValidSetsMessagesWithKeysEqualToTheIndexOfTheInvalidArrayItemAndTheOriginalValidatorKey')]
    public function testIsValidSetsMessagesWithKeysEqualToTheIndexOfTheInvalidArrayItemAndTheOriginalValidatorKeyWithMultipleValidators(): void
    {
        // Setup
        $validator = new ValidateEach(['children' => [['name' => Digits::class], ['name' => EmailAddress::class]]]);
        $expectedKeys = [
            sprintf('0.%s', EmailAddress::INVALID_FORMAT),
            sprintf('1.%s', Digits::NOT_DIGITS),
        ];

        // Execute
        $validator->isValid(['0', 'contact@dvsa.gov.uk']);

        // Assert
        $this->assertSame($expectedKeys, array_keys($validator->getMessages()));
    }

    #[\PHPUnit\Framework\Attributes\Depends('testIsValidator')]
    public function testIsValidConfiguresTheOptionsForAChildValidator(): void
    {
        // Setup
        $validator = new ValidateEach(['children' => [['name' => GreaterThan::class, 'options' => ['min' => 0]]]]);

        // Execute
        $result = $validator->isValid([0]);

        // Assert
        $this->assertFalse($result);
    }

    #[\PHPUnit\Framework\Attributes\Depends('testIsValidator')]
    public function testGetMessagesReturnsNonUniqueMessagesWhenRepeatedForMultipleKeys(): void
    {
        // Setup
        $validator = new ValidateEach(['children' => [['name' => Digits::class]]]);

        // Execute
        $validator->isValid(['a', 'b']);

        // Assert
        $this->assertCount(2, $validator->getMessages());
    }
}
