<?php

namespace Common\Form\Model\Form\Lva\Fieldset;

use Laminas\Form\Annotation as Form;

class OperatingCentreAdvertDetails
{
    #[Form\Type('\Common\Form\Elements\Types\HtmlTranslated')]
    public $guidance;

    #[Form\Name('permission')]
    #[Form\ComposedObject('Common\Form\Model\Form\Lva\Fieldset\OperatingCentrePermission')]
    #[Form\Options(['label' => 'lva-operating-centre-newspaper-permission'])]
    public $permission;
}
