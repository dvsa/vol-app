<?php

namespace Olcs\Form\Model\Form;

use Laminas\Form\Annotation as Form;

/**
 * @codeCoverageIgnore No methods
 */
#[Form\Name('transport-manager')]
#[Form\Attributes(['method' => 'post'])]
#[Form\Type('Common\Form\Form')]
#[Form\Options(['prefer_form_input_filter' => true, 'label' => 'Transport Manager', 'action_lcfirst' => false])]
class TransportManager
{
    #[Form\Name('transport-manager-details')]
    #[Form\ComposedObject('Olcs\Form\Model\Fieldset\TransportManagerDetails')]
    public $transportManagerDetails = null;

    #[Form\Name('home-address')]
    #[Form\ComposedObject('Common\Form\Model\Fieldset\AddressOptional')]
    #[Form\Options([
        'label' => 'transport-manager-details-home-address',
        'input_label' => 'Home address postcode',
        'button_label' => 'Find home address',
        'manual_link_label' => 'Enter home address manually',
    ])]
    public $homeAddress = null;

    #[Form\Name('work-address')]
    #[Form\ComposedObject('Common\Form\Model\Fieldset\AddressOptional')]
    #[Form\Options([
        'label' => 'transport-manager-details-work-address',
        'input_label' => 'Work address postcode',
        'button_label' => 'Find work address',
        'manual_link_label' => 'Enter work address manually',
    ])]
    public $workAddress = null;

    #[Form\Name('form-actions')]
    #[Form\ComposedObject('Olcs\Form\Model\Fieldset\TransportManagerActions')]
    public $transportManagerActions = null;
}
