<?php

declare(strict_types=1);

namespace CommonTest\Common\Service\Data;

use Common\Exception\DataServiceException;
use Common\Service\Data\ContactDetails;
use Dvsa\Olcs\Transfer\Query\ContactDetail\ContactDetailsList as Qry;
use Mockery as m;
use Common\Service\Cqrs\Response;

#[\PHPUnit\Framework\Attributes\CoversClass(\Common\Service\Data\ContactDetails::class)]
final class ContactDetailsTest extends AbstractListDataServiceTestCase
{
    /** @var ContactDetails */
    private $sut;

    #[\Override]
    protected function setUp(): void
    {
        parent::setUp();
        $this->sut = new ContactDetails($this->abstractListDataServiceServices);
    }

    public function testFetchListData(): void
    {
        $results = ['results' => 'results'];
        $params = [
            'sort'  => 'description',
            'order' => 'ASC',
            'page'  => null,
            'limit' => null,
            'contactType' => 'unit_ContactType',
        ];

        $this->transferAnnotationBuilder->shouldReceive('createQuery')
            ->with(m::type(Qry::class))
            ->once()
            ->andReturnUsing(
                function (Qry $dto) use ($params) {
                    $this->assertSame($params['sort'], $dto->getSort());
                    $this->assertSame($params['order'], $dto->getOrder());
                    $this->assertSame($params['page'], $dto->getPage());
                    $this->assertSame($params['limit'], $dto->getLimit());
                    $this->assertSame($params['contactType'], $dto->getContactType());
                    return $this->query;
                }
            );

        $mockResponse = m::mock(Response::class)
            ->shouldReceive('isOk')->withNoArgs()->andReturn(true)->once()
            ->shouldReceive('getResult')->withNoArgs()->andReturn($results)->once()
            ->getMock();

        $this->mockHandleQuery($mockResponse);

        $this->assertSame($results['results'], $this->sut->fetchListData('unit_ContactType'));
    }

    public function testSetters(): void
    {
        $this->assertNull($this->sut->getContactType());

        $this->sut->setContactType('unit_ContactType');

        $this->assertSame('unit_ContactType', $this->sut->getContactType());
    }

    public function testFetchListDataCache(): void
    {
        $data = [
            [
                'id' => 9999,
                'description' => 'EXPECTED'
            ],
        ];
        $this->sut->setData('ContactDetails', $data);

        $this->assertSame([9999 => 'EXPECTED'], $this->sut->fetchListOptions());
    }

    public function testFetchListDataWithException(): void
    {
        $this->expectException(DataServiceException::class);

        $this->transferAnnotationBuilder->shouldReceive('createQuery')
            ->with(m::type(Qry::class))
            ->once()
            ->andReturn($this->query);

        $mockResponse = m::mock(Response::class)
            ->shouldReceive('isOk')->withNoArgs()
            ->andReturn(false)
            ->once()
            ->getMock();

        $this->mockHandleQuery($mockResponse);

        $this->sut->setContactType('unit_ContactType');
        $this->sut->fetchListData([]);
    }
}
