<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Transfer\Command;

use Dvsa\Olcs\Transfer\Command\AbstractSaveBusinessDetails;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;

#[\PHPUnit\Framework\Attributes\CoversClass(\Dvsa\Olcs\Transfer\Command\AbstractSaveBusinessDetails::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\Dvsa\Olcs\Transfer\Command\Licence\UpdateBusinessDetails::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\Dvsa\Olcs\Transfer\Command\Application\UpdateBusinessDetails::class)]
final class AbstractSaveBusinessDetailsTest extends MockeryTestCase
{
    public function testGetSet(): void
    {
        $data = [
            'id' => 111,
            'version' => 2,
            'name' => 'myname',
            'natureOfBusiness' => 'mynob',
            'companyOrLlpNo' => 'mynumber',
            'registeredAddress' => 'myaddress',
            'tradingNames' => ['mytradingnames'],
            'partial' => false,
            'allowEmail' => 'unit_AllowEmail',
        ];

        /** @var AbstractSaveBusinessDetails | m\MockInterface $sut */
        $sut = m::mock(AbstractSaveBusinessDetails::class)->makePartial();
        $sut->exchangeArray($data);

        $this->assertSame(111, $sut->getId());
        $this->assertSame(2, $sut->getVersion());
        $this->assertSame('myname', $sut->getName());
        $this->assertSame('mynob', $sut->getNatureOfBusiness());
        $this->assertSame('mynumber', $sut->getCompanyOrLlpNo());
        $this->assertSame('myaddress', $sut->getRegisteredAddress());
        $this->assertSame(['mytradingnames'], $sut->getTradingNames());
        $this->assertSame(false, $sut->getPartial());
        $this->assertSame('unit_AllowEmail', $sut->getAllowEmail());
    }
}
