<?php

declare(strict_types=1);

/**
 * Safety Test
 *
 * @author Rob Caiger <rob@clocal.co.uk>
 * @author Alex Peshkov <alex.peshkov@valtech.co.uk>
 */

namespace Dvsa\OlcsTest\Api\Domain\QueryHandler\Licence;

use Doctrine\ORM\Query;
use Mockery as m;
use Dvsa\Olcs\Api\Domain\QueryHandler\Licence\Safety;
use Dvsa\Olcs\Api\Entity\Licence\Licence;
use Dvsa\OlcsTest\Api\Domain\QueryHandler\QueryHandlerTestCase;
use Dvsa\Olcs\Api\Domain\Repository;
use Dvsa\Olcs\Transfer\Query\Licence\Safety as Qry;
use Dvsa\Olcs\Api\Domain\QueryHandler\BundleSerializableInterface;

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
        $this->mockRepo('Licence', Repository\Licence::class);
        $this->mockRepo('Workshop', Repository\Workshop::class);

        $this->repoMap['Licence']->expects('getCategoryReference')->with(9)
            ->andReturnUsing(
                fn($category) => $category
            )
            ->shouldReceive('getSubCategoryReference')->with(190)->once()
            ->andReturnUsing(
                fn($category) => $category
            );

        parent::setUp();
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('trailersProvider')]
    public function testHandleQuery(mixed $canHaveTrailer): void
    {
        $licence = m::mock(BundleSerializableInterface::class);

        $mockSafetyDocument = m::mock()
            ->shouldReceive('serialize')->with([])
            ->andReturn(['DOCUMENT'])
            ->once()
            ->getMock();

        $licence->expects('canHaveTrailer')
            ->withNoArgs()
            ->andReturn($canHaveTrailer)
            ->shouldReceive('getLicenceDocuments')->with(9, 190)
            ->andReturn([$mockSafetyDocument])
            ->once()
            ->shouldReceive('getTotAuthTrailers')->withNoArgs()
            ->andReturn(0)
            ->once()
            ->shouldReceive('serialize')->with([])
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
        $this->repoMap['Licence']->expects('fetchSafetyDetailsUsingId')
            ->with($query)
            ->andReturn($licence);

        $this->assertEquals(
            [
                'foo' => 'bar',
                'canHaveTrailers' => $canHaveTrailer,
                'isShowTrailers' => false,
                'safetyDocuments' => [['DOCUMENT']],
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
