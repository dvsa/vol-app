<?php

namespace Common\Form\Model\Form\Lva;

use Laminas\Form\Annotation as Form;

#[Form\Options(['prefer_form_input_filter' => true])]
#[Form\Attributes(['method' => 'post'])]
#[Form\Type('Common\Form\Form')]
class OperatingCentres
{
    #[Form\Name('table')]
    #[Form\ComposedObject('Common\Form\Model\Fieldset\Table')]
    #[Form\Options(['error-anchor' => 'add', 'wrapperElement' => 'div'])]
    public $table;

    #[Form\Name('dataTrafficArea')]
    #[Form\ComposedObject('Common\Form\Model\Form\Lva\Fieldset\TrafficArea')]
    public $dataTrafficArea;

    #[Form\Name('data')]
    #[Form\ComposedObject('Common\Form\Model\Form\Lva\Fieldset\OperatingCentres')]
    #[Form\Options(['wrapperElement' => 'div'])]
    #[Form\Attributes(['class' => 'fieldset'])]
    public $data;

    #[Form\Name('form-actions')]
    #[Form\ComposedObject('Common\Form\Model\Form\Lva\Fieldset\FormActions')]
    #[Form\Attributes(['class' => 'govuk-button-group'])]
    public $formActions;
}
