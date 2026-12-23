<?php

namespace Common\Form\Model\Form\Lva\Fieldset\TransportManager;

use Common\Form\Model\Fieldset\MultipleFileUpload;
use Laminas\Form\Annotation as Form;

#[Form\Attributes(['class' => 'file-uploader'])]
class Certificate extends MultipleFileUpload
{
    // Not required, as an ajax upload doesn't post this field and would show this error alongside its own
    #[Form\Required(false)]
    #[Form\ContinueIfEmpty(true)]
    #[Form\Type('Hidden')]
    #[Form\Options(['fieldset-attributes' => ['id' => 'details[certificate][file]']])]
    #[Form\Validator('Common\Validator\FileUploadCountV2', options: ['min' => 1, 'message' => 'lva-tm-details-details-certificate-required'])]
    public $fileCount;
}
