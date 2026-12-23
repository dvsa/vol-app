<?php

/**
 *
 * @author Ian Lindsay <ian@hemera-business-services.co.uk>
 *
 */

namespace Common\Form\Elements\InputFilters;

use Laminas\InputFilter\InputProviderInterface;

/**
 *
 * @author Ian Lindsay <ian@hemera-business-services.co.uk>
 *
 */
class DateNotRequiredNotInFuture extends DateNotInFuture implements InputProviderInterface
{
    protected $required = false;

    #[\Override]
    public function getValidators()
    {
        return [
            ['name' => 'Date', 'options' => ['format' => 'Y-m-d']],
            ['name' => \Dvsa\Olcs\Transfer\Validators\DateOfBirth::class, 'options' => ['format' => 'Y-m-d']],
        ];
    }
}
