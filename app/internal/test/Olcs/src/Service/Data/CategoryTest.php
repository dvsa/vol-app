<?php

declare(strict_types=1);

namespace OlcsTest\Service\Data;

use Common\Exception\DataServiceException;
use Olcs\Service\Data\Category;
use Mockery as m;
use Dvsa\Olcs\Transfer\Query\Category\GetList as Qry;
use CommonTest\Common\Service\Data\AbstractListDataServiceTestCase;
use Common\Service\Cqrs\Response;

#[\PHPUnit\Framework\Attributes\CoversClass(\Olcs\Service\Data\Category::class)]
final class CategoryTest extends AbstractListDataServiceTestCase
{
    /** @var Category */
    private $sut;

    protected function setUp(): void
    {
        parent::setUp();

        $this->sut = new Category($this->abstractListDataServiceServices);
    }

    public function testFetchListData(): void
    {
        $results = ['results' => 'results'];
        $params = [
            'sort' => 'description',
            'order' => 'ASC',
        ];

        $this->transferAnnotationBuilder->shouldReceive('createQuery')
            ->with(m::type(Qry::class))
            ->once()
            ->andReturnUsing(
                function (Qry $dto) use ($params) {
                    $this->assertSame($params['sort'], $dto->getSort());
                    $this->assertSame($params['order'], $dto->getOrder());
                    $this->assertSame('Y', $dto->getIsScanCategory());
                    $this->assertSame('Y', $dto->getIsOnlyWithItems());
                    return $this->query;
                }
            );

        $mockResponse = m::mock(Response::class)
            ->shouldReceive('isOk')->withNoArgs()->andReturn(true)->once()
            ->shouldReceive('getResult')->withNoArgs()->andReturn($results)->once()
            ->getMock();

        $this->sut->setCategoryType(Category::TYPE_IS_SCAN);
        $this->sut->setIsOnlyWithItems(true);

        $this->mockHandleQuery($mockResponse);

        $this->assertSame($results['results'], $this->sut->fetchListData([]));
    }

    public function testSetters(): void
    {
        $this->assertNull($this->sut->getCategoryType());
        $this->assertFalse($this->sut->getIsOnlyWithItems());

        $this->sut->setCategoryType(Category::TYPE_IS_DOC);
        $this->sut->setIsOnlyWithItems(true);

        $this->assertSame(Category::TYPE_IS_DOC, $this->sut->getCategoryType());
        $this->assertTrue($this->sut->getIsOnlyWithItems());
    }

    public function testFetchListDataCache(): void
    {
        $data = [
            [
                'id' => 9999,
                'description' => 'EXPECTED'
            ],
        ];

        $this->sut->setData('categories', $data);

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

        $this->sut->setCategoryType(Category::TYPE_IS_SCAN);

        $this->mockHandleQuery($mockResponse);

        $this->sut->fetchListData([]);
    }
}
