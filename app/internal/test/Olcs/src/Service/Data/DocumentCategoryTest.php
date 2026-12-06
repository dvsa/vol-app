<?php

declare(strict_types=1);

namespace OlcsTest\Service\Data;

use Olcs\Service\Data\DocumentCategory;
use Mockery as m;
use Dvsa\Olcs\Transfer\Query\Category\GetList as Qry;
use CommonTest\Common\Service\Data\AbstractListDataServiceTestCase;

#[\PHPUnit\Framework\Attributes\CoversClass(\Olcs\Service\Data\DocumentCategory::class)]
final class DocumentCategoryTest extends AbstractListDataServiceTestCase
{
    /** @var DocumentCategory */
    private $sut;

    protected function setUp(): void
    {
        parent::setUp();

        $this->sut = new DocumentCategory($this->abstractListDataServiceServices);
    }

    public function testFetchListData(): void
    {
        $results = ['results' => 'results'];
        $params = [
            'sort' => 'description',
            'order' => 'ASC',
            'isDocCategory' => 'Y'
        ];

        $this->transferAnnotationBuilder->shouldReceive('createQuery')
            ->with(m::type(Qry::class))
            ->once()
            ->andReturnUsing(
                function (Qry $dto) use ($params) {
                    $this->assertEquals($params['sort'], $dto->getSort());
                    $this->assertEquals($params['order'], $dto->getOrder());
                    $this->assertEquals($params['isDocCategory'], $dto->getIsDocCategory());
                    return $this->query;
                }
            );

        $mockResponse = m::mock()
            ->shouldReceive('isOk')->withNoArgs()
            ->andReturn(true)
            ->once()
            ->shouldReceive('getResult')->withNoArgs()
            ->andReturn($results)
            ->once()
            ->getMock();

        $this->sut->setCategoryType(DocumentCategory::TYPE_IS_DOC);

        $this->mockHandleQuery($mockResponse);

        $this->assertEquals($results['results'], $this->sut->fetchListData([]));
    }
}
