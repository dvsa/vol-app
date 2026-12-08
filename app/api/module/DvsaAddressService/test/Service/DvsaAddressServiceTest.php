<?php

namespace Dvsa\Olcs\DvsaAddressService\Service;

use Dvsa\Olcs\DvsaAddressService\Client\DvsaAddressServiceClient;

final class DvsaAddressServiceTest extends \PHPUnit\Framework\TestCase
{
    public function testLookupAddress(): void
    {
        $logger = $this->createStub(\Psr\Log\LoggerInterface::class);
        $dvsaAddressServiceClient = $this->createMock(DvsaAddressServiceClient::class);
        $dvsaAddressService = new DvsaAddressService($logger, $dvsaAddressServiceClient);

        $query = 'query';

        $dvsaAddressServiceClient->expects($this->once())
            ->method('lookupAddress')
            ->with($query)
            ->willReturn([]);

        $this->assertSame([], $dvsaAddressService->lookupAddress($query));
    }

    public function testLookupAddressReturnsEmptyArrayWhenValidationExceptionIsThrown(): void
    {
        $logger = $this->createMock(\Psr\Log\LoggerInterface::class);
        $dvsaAddressServiceClient = $this->createMock(DvsaAddressServiceClient::class);
        $dvsaAddressService = new DvsaAddressService($logger, $dvsaAddressServiceClient);

        $query = 'query';

        $dvsaAddressServiceClient->expects($this->once())
            ->method('lookupAddress')
            ->with($query)
            ->willThrowException(new \Dvsa\Olcs\DvsaAddressService\Exception\ValidationException('Validation exception'));

        $logger->expects($this->once())
            ->method('debug')
            ->with('DVSA Address Service: Invalid query string: Validation exception', [
                'query' => $query,
                'exception' => new \Dvsa\Olcs\DvsaAddressService\Exception\ValidationException('Validation exception')
            ]);

        $this->assertSame([], $dvsaAddressService->lookupAddress($query));
    }

    public function testLookupAddressThrowsServiceExceptionWhenServiceExceptionIsThrown(): void
    {
        $logger = $this->createMock(\Psr\Log\LoggerInterface::class);
        $dvsaAddressServiceClient = $this->createMock(DvsaAddressServiceClient::class);
        $dvsaAddressService = new DvsaAddressService($logger, $dvsaAddressServiceClient);

        $query = 'query';

        $dvsaAddressServiceClient->expects($this->once())
            ->method('lookupAddress')
            ->with($query)
            ->willThrowException(new \Dvsa\Olcs\DvsaAddressService\Exception\ServiceException('Service exception'));

        $logger->expects($this->once())
            ->method('error')
            ->with('DVSA Address Service: Error looking up address by query: Service exception', [
                'query' => $query,
                'exception' => new \Dvsa\Olcs\DvsaAddressService\Exception\ServiceException('Service exception'),
                'trace' => (new \Dvsa\Olcs\DvsaAddressService\Exception\ServiceException('Service exception'))->getTraceAsString()
            ]);

        $this->expectException(\Dvsa\Olcs\DvsaAddressService\Exception\ServiceException::class);
        $this->expectExceptionMessage('Service exception');

        $dvsaAddressService->lookupAddress($query);
    }
}
