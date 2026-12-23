<?php

/**
 * CompanyNumber
 *
 * @author Someone <someone@valtech.co.uk>
 */

namespace Common\Form\Elements\Types;

use Laminas\Form\Fieldset;

/**
 * CompanyNumber
 *
 * @author Someone <someone@valtech.co.uk>
 */
class CompanyNumber extends Fieldset
{
    public function __construct($name = null, $options = [])
    {
        parent::__construct($name);
        $this->setOptions($options);

        $this->setAttribute('class', 'lookup');
        $this->setAttribute('data-company-number-lookup', 'true');

        $this->add(
            [
                'type' => \Common\Form\Elements\Types\PlainText::class,
                'name' => 'description',
                'attributes' => [
                    'data-container-class' => 'hint',
                    'id' => 'company-number-hint',
                ],
                'options' => [
                    'value' => 'selfserve-business-registered-company-description',
                    'render-id' => true,
                ]
            ]
        );

        $this->add(
            [
                'type' => \Common\Form\Elements\InputFilters\CompanyNumber::class,
                'name' => 'company_number',
                'attributes' => [
                    'id' => 'company_number',
                    'data-container-class' => 'inline',
                    'aria-label' => 'application_your-business_business-details.data.company_number',
                    'aria-describedby' => 'company-number-hint',
                    'pattern' => '\d*'
                ],
            ]
        );

        $this->add(
            [
                'type' => 'button',
                'name' => 'submit_lookup_company',
                'options' => [
                    'label' => 'Find company',
                ],
                'attributes' => [
                    'class' => 'govuk-button',
                    'data-container-class' => 'inline',
                    'type' => 'submit',
                ],
            ]
        );
    }

    #[\Override]
    public function setOptions(iterable $options)
    {
        parent::setOptions($options);
        $this->setOption('wrapperElement', 'div');

        $attributes = $this->getLabelAttributes();
        $classes = preg_split('/\s+/', trim($attributes['class'] ?? ''), -1, PREG_SPLIT_NO_EMPTY);
        if (!in_array('legend', $classes, true)) {
            $classes[] = 'legend';
        }
        $attributes['class'] = implode(' ', $classes);
        $attributes['for'] = 'company_number';
        $this->setLabelAttributes($attributes);

        return $this;
    }


    #[\Override]
    public function setMessages($messages): void
    {
        $this->messages = $messages;
    }

    #[\Override]
    public function getMessages(?string $elementName = null): array
    {
        return is_array($current = current($this->messages)) ? $current : [];
    }
}
