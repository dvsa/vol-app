<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Transfer\Router;

use Dvsa\Olcs\Transfer\Router\CommandConfig;

/**
 * Command Config Test
 *
 * @author Rob Caiger <rob@clocal.co.uk>
 */
final class CommandConfigTest extends \PHPUnit\Framework\TestCase
{
    public function testGetDeleteConfig(): void
    {
        $config = CommandConfig::getDeleteConfig('Foo\Bar');

        $expected = [
            'type' => \Laminas\Router\Http\Method::class,
            'options' => [
                'verb' => 'DELETE',
                'defaults' => [
                    'dto' => 'Foo\Bar'
                ]
            ]
        ];

        $this->assertEquals($expected, $config);
    }

    public function testGetPutConfig(): void
    {
        $config = CommandConfig::getPutConfig('Foo\Bar');

        $expected = [
            'type' => \Laminas\Router\Http\Method::class,
            'options' => [
                'verb' => 'PUT',
                'defaults' => [
                    'dto' => 'Foo\Bar'
                ]
            ]
        ];

        $this->assertEquals($expected, $config);
    }

    public function testGetPostConfig(): void
    {
        $config = CommandConfig::getPostConfig('Foo\Bar');

        $expected = [
            'type' => \Laminas\Router\Http\Method::class,
            'options' => [
                'verb' => 'POST',
                'defaults' => [
                    'dto' => 'Foo\Bar'
                ]
            ]
        ];

        $this->assertEquals($expected, $config);
    }
}
