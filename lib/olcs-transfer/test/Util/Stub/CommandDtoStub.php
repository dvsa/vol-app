<?php

/**
 * Command Dto Stub
 *
 * @author Rob Caiger <rob@clocal.co.uk>
 */

namespace Dvsa\OlcsTest\Transfer\Util\Stub;

use Dvsa\Olcs\Transfer\Util\Attribute as Transfer;
use Dvsa\Olcs\Transfer\Command\AbstractCommand;

#[Transfer\RouteName("test/route")]
#[Transfer\Method("POST")]
final class CommandDtoStub extends AbstractCommand
{
    #[Transfer\Filter("Laminas\Filter\Digits")]
    #[Transfer\Validator("Laminas\Validator\Digits")]
    #[Transfer\Validator("Laminas\Validator\GreaterThan", options: ["min" => 1])]
    protected $id;

    #[Transfer\ArrayInput]
    #[Transfer\ArrayFilter("Dvsa\Olcs\Transfer\Filter\FilterEmptyItems")]
    #[Transfer\ArrayFilter("Dvsa\Olcs\Transfer\Filter\UniqueItems")]
    #[Transfer\ArrayValidator("Laminas\Validator\NotEmpty", options: ["type" => "array"])]
    #[Transfer\Filter("Laminas\Filter\StringTrim")]
    protected array $list = [];

    #[Transfer\Partial("Dvsa\OlcsTest\Transfer\Util\Stub\PartialStub")]
    protected $structured;

    #[Transfer\Optional]
    protected $imOptional;

    /**
     * @return mixed
     */
    public function getId()
    {
        return $this->id;
    }

    /**
     * @return mixed
     */
    public function getList()
    {
        return $this->list;
    }

    /**
     * @return mixed
     */
    public function getStructured()
    {
        return $this->structured;
    }

    /**
     * @return mixed
     */
    public function getImOptional()
    {
        return $this->imOptional;
    }
}
