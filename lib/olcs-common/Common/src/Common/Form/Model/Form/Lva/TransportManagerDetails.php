<?php

namespace Common\Form\Model\Form\Lva;

use Laminas\Form\Annotation as Form;

#[Form\Options(['prefer_form_input_filter' => true])]
#[Form\Name('lva-transport-manager-details')]
#[Form\Attributes(['method' => 'post'])]
#[Form\Type('Common\Form\Form')]
class TransportManagerDetails
{
    #[Form\Name('details')]
    #[Form\ComposedObject('Common\Form\Model\Form\Lva\Fieldset\TransportManager\Details')]
    #[Form\Attributes(['class' => 'fieldset'])]
    #[Form\Options(['wrapperElement' => 'div'])]
    #[Form\Flags(['priority' => -10])]
    public $details;

    #[Form\Name('homeAddress')]
    #[Form\ComposedObject('Common\Form\Model\Fieldset\Address')]
    #[Form\Options([
        'label' => 'lva-tm-details-details-homeAddress',
        'label_attributes' => ['id' => 'homeAddress'],
        'address_type' => 'postcode.type.home',
    ])]
    #[Form\Flags(['priority' => -20])]
    public $homeAddress;

    #[Form\Name('workAddress')]
    #[Form\ComposedObject('Common\Form\Model\Fieldset\Address')]
    #[Form\Options([
        'label' => 'lva-tm-details-details-workAddress',
        'address_type' => 'postcode.type.work',
    ])]
    #[Form\Flags(['priority' => -30])]
    public $workAddress;

    #[Form\Name('responsibilities')]
    #[Form\ComposedObject('Common\Form\Model\Form\Lva\Fieldset\TransportManager\Responsibilities')]
    #[Form\Options(['label' => 'lva-tm-details-details-responsibilities'])]
    #[Form\Flags(['priority' => -40])]
    public $responsibilities;

    #[Form\Name('otherEmployments')]
    #[Form\ComposedObject('Common\Form\Model\Form\Lva\Fieldset\TransportManager\OtherEmployments')]
    #[Form\Attributes(['class' => 'table__form fieldset'])]
    #[Form\Flags(['priority' => -50])]
    #[Form\Options(['wrapperElement' => 'div'])]
    public $otherEmployments;

    #[Form\Name('previousHistory')]
    #[Form\ComposedObject('Common\Form\Model\Form\Lva\Fieldset\TransportManager\PreviousHistory')]
    #[Form\Attributes(['class' => 'table__form fieldset'])]
    #[Form\Flags(['priority' => -60])]
    #[Form\Options(['wrapperElement' => 'div'])]
    public $previousHistory;

    #[Form\Name('form-actions')]
    #[Form\ComposedObject('Common\Form\Model\Form\Lva\Fieldset\TmDetailsFormActions')]
    #[Form\Attributes(['class' => 'govuk-button-group'])]
    #[Form\Flags(['priority' => -70])]
    public $formActions;
}
