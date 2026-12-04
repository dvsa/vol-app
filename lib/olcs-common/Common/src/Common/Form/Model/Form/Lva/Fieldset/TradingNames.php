<?php

namespace Common\Form\Model\Form\Lva\Fieldset;

use Laminas\Form\Annotation as Form;

/**
 * @codeCoverageIgnore Auto-generated file with no methods
 */
#[Form\Attributes(['class' => 'trading-name-field'])]
#[Form\Options(['wrapperElement' => 'div'])]
class TradingNames extends Base
{
    #[Form\Attributes(['class' => 'long'])]
    #[Form\Options([
        'label' => 'trading-name',
        'label_options' => ['always_wrap' => true],
    ])]
    #[Form\Required(false)]
    #[Form\Type('Text')]
    #[Form\Filter('Laminas\Filter\StringTrim')]
    #[Form\Validator('Laminas\Validator\StringLength', options: ['min' => 1, 'max' => 70])]
    public $name;
}
