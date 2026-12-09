<?php

namespace Olcs\Form\Model\Fieldset;

use Laminas\Form\Annotation as Form;

#[Form\Name('licence-decision-revoke')]
class LicenceStatusDecisionRevoke
{
    #[Form\Type('DateTimeSelect')]
    #[Form\Filter('DateTimeSelectNullifier')]
    #[Form\Validator('\Common\Validator\Date')]
    #[Form\Validator('Date', options: ['format' => 'Y-m-d H:i:s', 'messages' => ['dateInvalidDate' => 'datetime.compare.validation.message.invalid']])]
    #[Form\Required(true)]
    #[Form\Options(['label' => 'licence-status.revocation.from', 'create_empty_option' => true, 'max_year_delta' => '+5', 'min_year_delta' => '-5', 'display_every_minute' => true])]
    #[Form\Attributes(['required' => false])]
    public $revokeFrom = null;
}
