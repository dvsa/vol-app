<?php

declare(strict_types=1);

namespace OlcsTest\Service\Data;

use Common\Exception\DataServiceException;
use CommonTest\Common\Service\Data\AbstractListDataServiceTestCase;
use Mockery as m;
use Olcs\Service\Data\ApplicationStatus;
use Dvsa\Olcs\Transfer\Query\DataService\ApplicationStatus as Qry;
use Laminas\Http\Response;

#[\PHPUnit\Framework\Attributes\CoversClass(\Olcs\Service\Data\ApplicationStatus::class)]
final class ApplicationStatusTest extends AbstractListDataServiceTestCase
{
    public const int ORG_ID = 9999;

    /** @var ApplicationStatus */
    private $sut;

    /** @var  \Laminas\Http\Response | m\MockInterface */
    private $mockResp;

    protected function setUp(): void
    {
        parent::setUp();

        $this->sut = new ApplicationStatus($this->abstractListDataServiceServices);

        $this->mockResp = m::mock(Response::class);
    }

    public function testSetters(): void
    {
        $this->sut->setOrgId('unit_Org');

        $this->assertEquals('unit_Org', $this->sut->getOrgId());
    }

    public function testFetchListData(): void
    {
        $results = ['results' => ['unit_Results']];

        $this->transferAnnotationBuilder
            ->shouldReceive('createQuery')
            ->with(m::type(Qry::class))
            ->once()
            ->andReturnUsing(
                function (Qry $qry) {
                    $this->assertEquals(self::ORG_ID, $qry->getOrganisation());

                    return $this->query;
                }
            );

        $this->mockResp
            ->shouldReceive('isOk')->withNoArgs()->once()->andReturn(true)
            ->getMock()->shouldAllowMockingMethod('getResult')->shouldReceive('getResult')->withNoArgs()->once()->andReturn($results);

        $this->mockHandleQuery($this->mockResp);

        $this->sut->setOrgId(self::ORG_ID);

        $this->assertEquals($results['results'], $this->sut->fetchListData());
        $this->assertEquals($results['results'], $this->sut->fetchListData()); //ensure data is cached
    }

    public function testFetchListDataWithException(): void
    {
        $this->expectException(DataServiceException::class);

        $this->transferAnnotationBuilder->shouldReceive('createQuery')
            ->with(m::type(Qry::class))
            ->once()
            ->andReturn($this->query);

        $this->mockResp->shouldReceive('isOk')->withNoArgs()->once()->andReturn(false);

        $this->mockHandleQuery($this->mockResp);

        $this->sut->fetchListData([]);
    }
}
