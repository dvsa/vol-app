<?php

/**
 * Type of licence form
 *
 * @author Rob Caiger <rob@clocal.co.uk>
 */

namespace Common\Form\Model\Form\Lva;

use Laminas\Form\Annotation as Form;
use Common\Form\Model\Form\Traits\VersionTrait;

#[Form\Name('lva-type-of-licence')]
#[Form\Options(['prefer_form_input_filter' => true])]
#[Form\Attributes(['method' => 'post'])]
#[Form\Type('Common\Form\Form')]
class TypeOfLicence
{
    use VersionTrait;

    #[Form\Name('type-of-licence')]
    #[Form\ComposedObject('Common\Form\Model\Form\Lva\Fieldset\TypeOfLicence')]
    #[Form\Options(['wrapperElement' => 'div'])]
    #[Form\Attributes(['class' => 'fieldset'])]
    public $typeOfLicence;

    #[Form\Name('form-actions')]
    #[Form\ComposedObject('Common\Form\Model\Form\Lva\Fieldset\FormActions')]
    #[Form\Attributes(['class' => 'govuk-button-group'])]
    public $formActions;
}
