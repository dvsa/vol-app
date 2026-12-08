<?php

declare(strict_types=1);

/**
 * Safety Test
 *
 * @author Rob Caiger <rob@clocal.co.uk>
 * @author Alex Peshkov <alex.peshkov@valtech.co.uk>
 */

namespace Dvsa\OlcsTest\Api\Domain\QueryHandler\Application;

use Doctrine\ORM\Query;
use Mockery as m;
use Dvsa\Olcs\Api\Domain\QueryHandler\Application\Safety;
use Dvsa\Olcs\Api\Entity\Licence\Licence;
use Dvsa\OlcsTest\Api\Domain\QueryHandler\QueryHandlerTestCase;
use Dvsa\Olcs\Api\Domain\Repository;
use Dvsa\Olcs\Transfer\Query\Application\Safety as Qry;
use Dvsa\Olcs\Api\Domain\QueryHandler\BundleSerializableInterface;
use Dvsa\Olcs\Api\Entity\Application\Application;

/**
 * Safety Test
 *
 * @author Rob Caiger <rob@clocal.co.uk>
 * @author Alex Peshkov <alex.peshkov@valtech.co.uk>
 */
final class SafetyTest extends QueryHandlerTestCase
{
    public function setUp(): void
    {
        $this->sut = new Safety();
        $this->mockRepo('Application', Repository\Application::class);
        $this->mockRepo('Workshop', Repository\Workshop::class);

        $this->repoMap['Application']->expects('getCategoryReference')->with(9)
            ->andReturnUsing(
                fn(int $category) => $category
            )
            ->shouldReceive('getSubCategoryReference')->with(190)->once()
            ->andReturnUsing(
                fn(int $category) => $category
            );

        parent::setUp();
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('trailersProvider')]
    public function testHandleQuery(mixed $canHaveTrailer): void
    {
        $application = m::mock(Application::class);

        $application->expects('canHaveTrailer')
            ->withNoArgs()
            ->andReturn($canHaveTrailer)
            ->shouldReceive('getApplicationDocuments')->with(9, 190)
            ->andReturn(
                [
                    m::mock(BundleSerializableInterface::class)->expects('serialize')
                        ->with([])->andReturn(['foo' => 'bar'])
                        ->getMock()
                ]
            )
            ->once()
            ->shouldReceive('getTotAuthTrailers')->withNoArgs()
            ->andReturn(0)
            ->once()
            ->shouldReceive('serialize')->with(['licence' => ['tachographIns']])
            ->andReturn(['foo' => 'bar'])
            ->once()
            ->getMock();

        $query = Qry::create(['id' => 111]);

        $mockWorkshop = m::mock();
        $mockWorkshop->shouldReceive('serialize')->with(['contactDetails' => ['address']])->once()
            ->andReturn('SERIALIZED WORKSHOP');
        $this->repoMap['Workshop']->shouldReceive('fetchList')->with($query, Query::HYDRATE_OBJECT)->once()
            ->andReturn([$mockWorkshop]);
        $this->repoMap['Workshop']->shouldReceive('fetchCount')->with($query)->once()->andReturn(99);
        $this->repoMap['Application']->expects('fetchUsingId')
            ->with($query)
            ->andReturn($application);

        $this->assertEquals(
            [
                'foo' => 'bar',
                'canHaveTrailers' => $canHaveTrailer,
                'isShowTrailers' => false,
                'safetyDocuments' => [['foo' => 'bar']],
                'workshops' => [
                    'results' => ['SERIALIZED WORKSHOP'],
                    'count' => 99,
                ]
            ],
            $this->sut->handleQuery($query)->serialize()
        );
    }

    public static function trailersProvider(): \Iterator
    {
        yield [true];
        yield [false];
    }
}
