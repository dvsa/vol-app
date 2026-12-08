<?php

declare(strict_types=1);

/**
 * User data service test
 *
 * @author someone <someone@valtech.co.uk>
 * @author Alex Peshkov <alex.peshkov@valtech.co.uk>
 */

namespace OlcsTest\Service\Data;

use Common\Exception\DataServiceException;
use CommonTest\Common\Service\Data\AbstractDataServiceTestCase;
use Dvsa\Olcs\Transfer\Query\User\UserList as Qry;
use Olcs\Service\Data\User;
use Mockery as m;
use Common\Service\Cqrs\Response;

/**
 * User data service test
 *
 * @author someone <someone@valtech.co.uk>
 * @author Alex Peshkov <alex.peshkov@valtech.co.uk>
 */
final class UserTest extends AbstractDataServiceTestCase
{
    private $users = [
        ['id' => 1, 'loginId' => 'Logged in user'],
        ['id' => 5, 'loginId' => 'Mr E'],
    ];

    /** @var User */
    private $sut;

    protected function setUp(): void
    {
        parent::setUp();

        $this->sut = new User($this->abstractDataServiceServices);
    }

    /**
     * Test fetchUserListData
     */
    public function testFetchUserListData(): void
    {
        $results = ['results' => 'results'];
        $params = [
            'sort' => 'loginId',
            'order' => 'ASC',
            'isInternal' => true
        ];
        $team = 99;
        $dto = Qry::create($params);

        $this->transferAnnotationBuilder->shouldReceive('createQuery')
            ->with(m::type(Qry::class))
            ->once()
            ->andReturnUsing(
                function ($dto) use ($params, $team) {
                    $this->assertSame($params['sort'], $dto->getSort());
                    $this->assertSame($params['order'], $dto->getOrder());
                    $this->assertSame($team, $dto->getTeam());
                    $this->assertSame(true, $dto->getIsInternal());
                    return $this->query;
                }
            );

        $mockResponse = m::mock(Response::class)
            ->shouldReceive('isOk')->withNoArgs()
            ->andReturn(true)
            ->once()
            ->shouldReceive('getResult')->withNoArgs()
            ->andReturn($results)
            ->twice()
            ->getMock();

        $this->mockHandleQuery($mockResponse);

        $this->sut->setTeam($team);

        $this->assertSame($results['results'], $this->sut->fetchUserListData(['isInternal' => true]));
    }

    /**
     * Test fetchUserListData with exception
     */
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

        $this->sut->fetchUserListData([]);
    }

    /**
     * Test fetchListOptions
     */
    public function testFetchListOptions(): void
    {
        $this->sut->setData('userlist', $this->users);

        $this->assertSame([1 => 'Logged in user', 5 => 'Mr E'], $this->sut->fetchListOptions([]));
    }

    /**
     * Test fetchListOptionsEmpty
     */
    public function testFetchListOptionsEmpty(): void
    {
        $this->sut->setData('userlist', false);

        $this->assertSame([], $this->sut->fetchListOptions([]));
    }
}
