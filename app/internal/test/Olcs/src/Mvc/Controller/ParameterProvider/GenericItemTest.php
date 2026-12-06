<?php

declare(strict_types=1);

namespace OlcsTest\Mvc\Controller\ParameterProvider;

use Mockery\Adapter\Phpunit\MockeryTestCase as TestCase;
use Olcs\Mvc\Controller\ParameterProvider\GenericItem;
use Mockery as m;
use Laminas\Mvc\Controller\Plugin\Params;

/**
 * Class GenericItemTest
 * @package OlcsTest\Mvc\Controller\ParameterProvider
 */
final class GenericItemTest extends TestCase
{
    public function testProvideParameters(): void
    {
        $expected = [
            'case' => 21,
            'id' => 75
        ];

        $mockParams = m::mock(Params::class);

        $mockParams->expects('fromRoute')->with('case')->andReturn(21);
        $mockParams->expects('fromRoute')->with('application')->andReturn(75);

        $sut = new GenericItem(['case', 'id' => 'application']);
        $sut->setParams($mockParams);
        $data = $sut->provideParameters();

        $this->assertEquals($expected, $data);
    }
}
