<?php

declare(strict_types=1);

namespace OlcsTest\View\Helper;

use Common\Service\Table\Formatter\Address;
use Olcs\View\Helper\Address as AddressHelper;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;

/**
 * Class AddressTest
 * @package OlcsTest\View\Helper
 */
final class AddressTest extends MockeryTestCase
{
    private Address&m\MockInterface $addressFormatter;
    private AddressHelper $sut;

    protected function setUp(): void
    {
        $this->addressFormatter = m::mock(Address::class);
        $this->sut = new AddressHelper($this->addressFormatter);
    }
    public function testInvoke(): void
    {
        $address =  [
            'addressLine1' => 'Unit 9',
            'addressLine2' => 'Shapely Industrial Estate',
            'addressLine3' => 'Harehills',
            'addressLine4' => '',
            'postcode' => 'LS9 2FA',
            'town' => 'Leeds'
        ];

        $string = 'Unit 9, Shapely Industrial Estate, Harehills, Leeds, LS9 2FA';

        $this->addressFormatter->expects('format')
            ->with($address, ['addressFields' => ['addressLine1', 'addressLine2', 'addressLine3', 'addressLine4', 'town', 'postcode', 'countryCode']])
            ->andReturn($string);

        $this->assertSame($string, $this->sut->__invoke($address));
    }
}
