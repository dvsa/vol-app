<?php

namespace Common\Form\Model\Form\Lva\Fieldset;

use Laminas\Form\Annotation as Form;

class OperatingCentreAdvertDetails
{
    #[Form\Type('\Common\Form\Elements\Types\HtmlTranslated')]
    public $guidance;

    #[Form\Name('permission')]
    #[Form\ComposedObject('Common\Form\Model\Form\Lva\Fieldset\OperatingCentrePermission')]
    #[Form\Attributes(['class' => 'govuk-form-group'])]
    #[Form\Options(['wrapperElement' => 'div'])]
    public $permission;
}
