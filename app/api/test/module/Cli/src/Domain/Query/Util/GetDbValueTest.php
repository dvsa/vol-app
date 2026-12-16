<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Cli\Domain\Query\Util;

use Dvsa\Olcs\Cli\Domain\Query\Util\GetDbValue;

final class GetDbValueTest extends \PHPUnit\Framework\TestCase
{
    public function testStructure(): void
    {
        $parameters = [
            'entityName' => 'Application\Application',
            'propertyName' => 'isVariation',
            'filterProperty' => 'id',
            'filterValue' => '1'
        ];

        $command = GetDbValue::create($parameters);

        $this->assertSame($parameters['entityName'], $command->getEntityName());
        $this->assertSame($parameters['propertyName'], $command->getPropertyName());
        $this->assertSame($parameters['filterProperty'], $command->getFilterProperty());
        $this->assertSame($parameters['filterValue'], $command->getFilterValue());
    }
}
