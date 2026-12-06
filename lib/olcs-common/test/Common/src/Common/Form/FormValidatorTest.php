<?php

declare(strict_types=1);

namespace CommonTest\Form\View\Helper;

use Common\Test\MockeryTestCase;
use Common\Form\FormValidator;
use Common\Form\Form;
use Mockery;
use Mockery\MockInterface;

/**
 * @see FormValidator
 */
final class FormValidatorTest extends MockeryTestCase
{
    /**
     * @var FormValidator
     */
    protected $sut;

    #[\PHPUnit\Framework\Attributes\Test]
    public function isValidIsCallable(): void
    {
        // Setup
        $this->setUpSut();

        // Assert
        $this->assertIsCallable(fn(\Laminas\Form\Form $form): bool => $this->sut->isValid($form));
    }

    #[\PHPUnit\Framework\Attributes\Depends('isValidIsCallable')]
    #[\PHPUnit\Framework\Attributes\Test]
    public function isValidReturnsABoolean(): void
    {
        // Setup
        $this->setUpSut();
        $form = $this->formThatIsValid();

        // Assert
        $this->assertIsBool($this->sut->isValid($form));
    }

    #[\PHPUnit\Framework\Attributes\Depends('isValidReturnsABoolean')]
    #[\PHPUnit\Framework\Attributes\Test]
    public function isValidReturnsABooleanThatIsTrueWhenAFormIsValid(): void
    {
        // Setup
        $this->setUpSut();
        $form = $this->formThatIsValid();

        // Assert
        $this->assertTrue($this->sut->isValid($form));
    }

    #[\PHPUnit\Framework\Attributes\Depends('isValidReturnsABoolean')]
    #[\PHPUnit\Framework\Attributes\Test]
    public function isValidReturnsABooleanThatIsFalseWhenAFormIsNotValid(): void
    {
        // Setup
        $this->setUpSut();
        $form = $this->formThatIsInvalid();

        // Assert
        $this->assertFalse($this->sut->isValid($form));
    }

    protected function setUpSut(): void
    {
        $this->sut = new FormValidator();
    }

    protected function form(): MockInterface
    {
        $instance = Mockery::mock(Form::class);
        $instance->shouldIgnoreMissing();
        return $instance;
    }

    protected function formThatIsValid(): MockInterface
    {
        $instance = $this->form();
        $instance->expects('isValid')->withNoArgs()->andReturn(true);
        return $instance;
    }

    protected function formThatIsInvalid(): MockInterface
    {
        $instance = $this->form();
        $instance->expects('isValid')->withNoArgs()->andReturn(false);
        return $instance;
    }
}
