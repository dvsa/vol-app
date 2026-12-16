<?php

declare(strict_types=1);

namespace CommonTest\Service\Qa;

use Common\Service\Qa\FieldsetAdder;
use Common\Service\Qa\FieldsetFactory;
use Common\Service\Qa\FieldsetModifier\FieldsetModifier;
use Common\Service\Qa\FieldsetPopulatorInterface;
use Common\Service\Qa\FieldsetPopulatorProvider;
use Common\Service\Qa\UsageContext;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Laminas\Form\Fieldset;
use Laminas\Form\Form;

/**
 * FieldsetAdderTest
 *
 * @author Jonathan Thomas <jonathan@opalise.co.uk>
 */
final class FieldsetAdderTest extends MockeryTestCase
{
    public const string FIELDSET_NAME = 'fields123';

    public const string ELEMENT_TYPE = 'elementType';

    public const string SHORT_NAME = 'Cabotage';

    public const array ELEMENT_OPTIONS = [
        'elementProperty1' => 'elementValue1',
        'elementProperty2' => 'elementValue2'
    ];

    private $fieldset;

    private $form;

    private $sut;

    #[\Override]
    protected function setUp(): void
    {
        $this->fieldset = m::mock(Fieldset::class);

        $qaWrapperFieldset = m::mock(Fieldset::class);
        $qaWrapperFieldset->shouldReceive('add')
            ->with($this->fieldset)
            ->once()
            ->andReturnNull();

        $this->form = m::mock(Form::class);
        $this->form->expects('get')
            ->with('qa')
            ->andReturn($qaWrapperFieldset);

        $fieldsetFactory = m::mock(FieldsetFactory::class);
        $fieldsetFactory->shouldReceive('create')
            ->with(self::FIELDSET_NAME, self::ELEMENT_TYPE)
            ->once()
            ->andReturn($this->fieldset);

        $fieldsetPopulator = m::mock(FieldsetPopulatorInterface::class);
        $fieldsetPopulator->shouldReceive('populate')
            ->with($this->form, $this->fieldset, self::ELEMENT_OPTIONS)
            ->once()
            ->globally()
            ->ordered()
            ->andReturnNull();

        $fieldsetModifier = m::mock(FieldsetModifier::class);
        $fieldsetModifier->shouldReceive('modify')
            ->with($this->fieldset)
            ->once()
            ->globally()
            ->ordered()
            ->andReturnNull();

        $fieldsetPopulatorProvider = m::mock(FieldsetPopulatorProvider::class);
        $fieldsetPopulatorProvider->shouldReceive('get')
            ->with(self::ELEMENT_TYPE)
            ->once()
            ->andReturn($fieldsetPopulator);

        $this->sut = new FieldsetAdder($fieldsetPopulatorProvider, $fieldsetFactory, $fieldsetModifier);
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpEnabled')]
    public function testAddSelfserve($enabled, $expectedDataEnabledAttribute): void
    {
        $options = [
            'fieldsetName' => self::FIELDSET_NAME,
            'shortName' => self::SHORT_NAME,
            'type' => self::ELEMENT_TYPE,
            'element' => self::ELEMENT_OPTIONS,
            'enabled' => $enabled,
        ];

        $this->fieldset->shouldReceive('setAttribute')
            ->with('data-enabled', $expectedDataEnabledAttribute)
            ->once()
            ->andReturnNull();

        $this->sut->add($this->form, $options, UsageContext::CONTEXT_SELFSERVE);
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpEnabled')]
    public function testAddInternal($enabled, $expectedDataEnabledAttribute): void
    {
        $options = [
            'fieldsetName' => self::FIELDSET_NAME,
            'shortName' => self::SHORT_NAME,
            'type' => self::ELEMENT_TYPE,
            'element' => self::ELEMENT_OPTIONS,
            'enabled' => $enabled
        ];

        $this->fieldset->shouldReceive('setAttribute')
            ->with('data-enabled', $expectedDataEnabledAttribute)
            ->once()
            ->andReturnNull();

        $this->fieldset->shouldReceive('setLabel')
            ->with(self::SHORT_NAME)
            ->once()
            ->globally()
            ->ordered()
            ->andReturnNull();

        $this->fieldset->shouldReceive('setLabelAttributes')
            ->with([])
            ->once()
            ->globally()
            ->ordered()
            ->andReturnNull();

        $this->sut->add($this->form, $options, UsageContext::CONTEXT_INTERNAL);
    }

    /**
     * @return \Iterator<(int | string), array<(bool | string)>>
     *
     * @psalm-return list{list{true, 'true'}, list{false, 'false'}}
     */
    public static function dpEnabled(): \Iterator
    {
        yield [true, 'true'];
        yield [false, 'false'];
    }
}
