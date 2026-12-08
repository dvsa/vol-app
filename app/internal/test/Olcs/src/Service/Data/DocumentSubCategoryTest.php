<?php

declare(strict_types=1);

namespace OlcsTest\Service\Data;

use Olcs\Service\Data\DocumentSubCategory;
use Mockery as m;
use Dvsa\Olcs\Transfer\Query\SubCategory\GetList as Qry;
use CommonTest\Common\Service\Data\AbstractListDataServiceTestCase;
use Common\Service\Cqrs\Response;

#[\PHPUnit\Framework\Attributes\CoversClass(\Olcs\Service\Data\DocumentSubCategory::class)]
final class DocumentSubCategoryTest extends AbstractListDataServiceTestCase
{
    public const int CAT_ID = 8001;

    /** @var DocumentSubCategory */
    private $sut;

    protected function setUp(): void
    {
        parent::setUp();

        $this->sut = new DocumentSubCategory($this->abstractListDataServiceServices);
    }

    public function testFetchListData(): void
    {
        $results = ['results' => 'results'];
        $params = [
            'sort' => 'subCategoryName',
            'order' => 'ASC',
        ];

        $this->transferAnnotationBuilder->shouldReceive('createQuery')
            ->with(m::type(Qry::class))
            ->once()
            ->andReturnUsing(
                function (Qry $dto) use ($params) {
                    $this->assertSame($params['sort'], $dto->getSort());
                    $this->assertSame($params['order'], $dto->getOrder());
                    $this->assertSame(self::CAT_ID, $dto->getCategory());
                    return $this->query;
                }
            );

        $mockResponse = m::mock(Response::class)
            ->shouldReceive('isOk')->withNoArgs()->andReturn(true)->once()
            ->shouldReceive('getResult')->withNoArgs()->andReturn($results)->once()
            ->getMock();

        $this->sut->setCategory(self::CAT_ID);

        $this->mockHandleQuery($mockResponse);

        $this->assertSame($results['results'], $this->sut->fetchListData([]));
    }
}
