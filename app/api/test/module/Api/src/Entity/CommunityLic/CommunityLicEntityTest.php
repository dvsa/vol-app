<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Entity\CommunityLic;

use Doctrine\Common\Collections\ArrayCollection;
use Dvsa\Olcs\Api\Entity\System\RefData;
use Dvsa\OlcsTest\Api\Entity\Abstracts\EntityTester;
use Dvsa\Olcs\Api\Entity\CommunityLic\CommunityLic as CommunityLicEntity;
use Dvsa\Olcs\Api\Entity\CommunityLic\CommunityLicSuspension;
use Dvsa\Olcs\Api\Entity\CommunityLic\CommunityLicSuspensionReason;
use Dvsa\Olcs\Api\Entity\CommunityLic\CommunityLicWithdrawal;
use Mockery as m;
use Doctrine\Common\Collections\Criteria;

/**
 * CommunityLic Entity Unit Tests
 *
 * Initially auto-generated but won't be overridden
 */
final class CommunityLicEntityTest extends EntityTester
{
    /**
     * Define the entity to test
     *
     * @var string
     */
    protected $entityClass = CommunityLicEntity::class;

    public function testUpdateCommunityLic(): void
    {
        $data = [
            'status' => 'status',
            'specifiedDate' => '2015-01-01',
            'serialNoPrefix' => 'A',
            'licence' => 1,
            'issueNo' => 0
        ];

        $sut = m::mock(CommunityLicEntity::class)->makePartial();
        $sut->updateCommunityLic($data);

        $this->assertSame('status', $sut->getStatus());
        $this->assertSame('2015-01-01', $sut->getSpecifiedDate());
        $this->assertSame('A', $sut->getSerialNoPrefix());
        $this->assertSame(1, $sut->getLicence());
        $this->assertSame(0, $sut->getIssueNo());
    }

    public function testChangeStatusAndExpiryDate(): void
    {
        $sut = m::mock(CommunityLicEntity::class)->makePartial();
        $sut->changeStatusAndExpiryDate('status', '2015-01-01');
        $this->assertSame('status', $sut->getStatus());
        $this->assertSame('2015-01-01', $sut->getExpiredDate());
    }

    public function testGetCalculatedBundleValues(): void
    {
        $sut = m::mock(CommunityLicEntity::class)->makePartial()
            ->shouldReceive('getStatus')->withNoArgs()
            ->andReturn(
                m::mock(RefData::class)
                ->shouldReceive('getId')->withNoArgs()
                ->andReturn(CommunityLicEntity::STATUS_PENDING)
                ->times(3)
                ->getMock()
            )
            ->times(3)
            ->getMock();

        $expected = [
            'futureSuspension' => null,
            'currentSuspension' => null,
            'currentWithdrawal' => null,
        ];

        $this->assertSame($expected, $sut->getCalculatedBundleValues());
    }

    public function testGetFutureSuspension(): void
    {
        $suspension = new CommunityLicSuspension();

        $type1 = m::mock(RefData::class)->makePartial()
            ->setId('foo');

        $type2 = m::mock(RefData::class)->makePartial()
            ->setId('bar');

        $reason1 = new CommunityLicSuspensionReason($suspension, $type1);
        $reason2 = new CommunityLicSuspensionReason($suspension, $type2);

        $reasons = new ArrayCollection();
        $reasons->add($reason1);
        $reasons->add($reason2);

        $suspension->setStartDate(new \DateTime('3016-01-01'));
        $suspension->setEndDate(new \DateTime('3017-01-01'));
        $suspension->setId(1);
        $suspension->setVersion(2);
        $suspension->setCommunityLicSuspensionReasons($reasons);

        $suspensions = new ArrayCollection();
        $suspensions->add($suspension);

        $sut = m::mock(CommunityLicEntity::class)->makePartial()
            ->shouldReceive('getStatus')->withNoArgs()
            ->andReturn(
                m::mock(RefData::class)
                    ->shouldReceive('getId')->withNoArgs()
                    ->andReturn(CommunityLicEntity::STATUS_ACTIVE)
                    ->once()
                    ->getMock()
            )
            ->once()
            ->shouldReceive('getCommunityLicSuspensions')->withNoArgs()
            ->andReturn(
                m::mock(ArrayCollection::class)
                    ->expects('matching')
                    ->with(m::type(Criteria::class))
                    ->andReturn($suspensions)
                    ->getMock()
            )
            ->once()
            ->getMock();

        $result = $sut->getFutureSuspension();

        $expected = [
            'startDate' => new \DateTime('3016-01-01'),
            'endDate' => new \DateTime('3017-01-01'),
            'reasons' => ['foo', 'bar'],
            'id' => 1,
            'version' => 2
        ];

        $this->assertEquals($result, $expected);
    }

    public function testGetCurrentSuspension(): void
    {
        $suspension = new CommunityLicSuspension();

        $type1 = m::mock(RefData::class)->makePartial()
            ->setId('foo');

        $type2 = m::mock(RefData::class)->makePartial()
            ->setId('bar');

        $reason1 = new CommunityLicSuspensionReason($suspension, $type1);
        $reason2 = new CommunityLicSuspensionReason($suspension, $type2);

        $reasons = new ArrayCollection();
        $reasons->add($reason1);
        $reasons->add($reason2);

        $suspension->setStartDate(new \DateTime('2000-01-01'));
        $suspension->setEndDate(new \DateTime('3016-01-01'));
        $suspension->setId(1);
        $suspension->setVersion(2);
        $suspension->setCommunityLicSuspensionReasons($reasons);

        $suspensions = new ArrayCollection();
        $suspensions->add($suspension);

        $sut = m::mock(CommunityLicEntity::class)->makePartial()
            ->shouldReceive('getStatus')->withNoArgs()
            ->andReturn(
                m::mock(RefData::class)
                    ->shouldReceive('getId')->withNoArgs()
                    ->andReturn(CommunityLicEntity::STATUS_SUSPENDED)
                    ->once()
                    ->getMock()
            )
            ->once()
            ->shouldReceive('getCommunityLicSuspensions')->withNoArgs()
            ->andReturn(
                m::mock(ArrayCollection::class)
                    ->expects('matching')
                    ->with(m::type(Criteria::class))
                    ->andReturn($suspensions)
                    ->getMock()
            )
            ->once()
            ->getMock();

        $result = $sut->getCurrentSuspension();

        $expected = [
            'startDate' => new \DateTime('2000-01-01'),
            'endDate' => new \DateTime('3016-01-01'),
            'reasons' => ['foo', 'bar'],
            'id' => 1,
            'version' => 2
        ];

        $this->assertEquals($result, $expected);
    }

    public function testGetCurrentWithdrawal(): void
    {
        $withdrawal = new CommunityLicWithdrawal();

        $withdrawal->setStartDate(new \DateTime('2000-01-01'));
        $withdrawal->setId(1);

        $withdrawals = new ArrayCollection();
        $withdrawals->add($withdrawal);

        $sut = m::mock(CommunityLicEntity::class)->makePartial()
            ->shouldReceive('getStatus')->withNoArgs()
            ->andReturn(
                m::mock(RefData::class)
                    ->shouldReceive('getId')->withNoArgs()
                    ->andReturn(CommunityLicEntity::STATUS_WITHDRAWN)
                    ->once()
                    ->getMock()
            )
            ->once()
            ->shouldReceive('getCommunityLicWithdrawals')->withNoArgs()
            ->andReturn(
                m::mock(ArrayCollection::class)
                ->expects('matching')
                ->with(m::type(Criteria::class))
                ->andReturn($withdrawals)
                ->getMock()
            )
            ->once()
            ->getMock();

        $result = $sut->getCurrentWithdrawal();

        $expected = [
            'startDate' => new \DateTime('2000-01-01'),
            'id' => 1,
        ];

        $this->assertEquals($result, $expected);
    }

    public function testIsActiveTrue(): void
    {
        $sut = m::mock(CommunityLicEntity::class)->makePartial();
        $status = m::mock(RefData::class);
        $sut->expects('getStatus')->withNoArgs()->andReturn($status);
        $status->expects('getId')->withNoArgs()
            ->andReturn(CommunityLicEntity::STATUS_ACTIVE);

        $this->assertTrue($sut->isActive());
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpTestIsActiveFalse')]
    public function testIsActiveFalse(mixed $status): void
    {
        $sut = m::mock(CommunityLicEntity::class)->makePartial();
        $statusMock = m::mock(RefData::class);
        $sut->expects('getStatus')->withNoArgs()->andReturn($statusMock);
        $statusMock->expects('getId')->withNoArgs()
            ->andReturn($status);

        $this->assertFalse($sut->isActive());
    }

    public static function dpTestIsActiveFalse(): \Iterator
    {
        yield [CommunityLicEntity::STATUS_PENDING];
        yield [CommunityLicEntity::STATUS_EXPIRED];
        yield [CommunityLicEntity::STATUS_WITHDRAWN];
        yield [CommunityLicEntity::STATUS_SUSPENDED];
        yield [CommunityLicEntity::STATUS_ANNUL];
        yield [CommunityLicEntity::STATUS_RETURNDED];
    }

    private function createCommunityLicWithStatus(string $status): CommunityLicEntity
    {
        $sut = new CommunityLicEntity();
        $sut->setStatus((new RefData())->setId($status));

        return $sut;
    }

    private function createSuspensionStarting(mixed $startDate, int $id): CommunityLicSuspension
    {
        $suspension = new CommunityLicSuspension();
        $suspension->setStartDate($startDate);
        $suspension->setId($id);

        return $suspension;
    }

    private function createWithdrawalStarting(mixed $startDate, int $id): CommunityLicWithdrawal
    {
        $withdrawal = new CommunityLicWithdrawal();
        $withdrawal->setStartDate($startDate);
        $withdrawal->setId($id);

        return $withdrawal;
    }

    public function testGetFutureSuspensionUsesTheSuspensionStartingInAYear(): void
    {
        $sut = $this->createCommunityLicWithStatus(CommunityLicEntity::STATUS_ACTIVE);
        $sut->setCommunityLicSuspensions(
            new ArrayCollection(
                [
                    $this->createSuspensionStarting(new \DateTime('yesterday'), 1),
                    $this->createSuspensionStarting(new \DateTime('+1 year'), 2),
                ]
            )
        );

        $this->assertSame(2, $sut->getFutureSuspension()['id']);
    }

    #[\PHPUnit\Framework\Attributes\Group('pins-current-behaviour')]
    public function testGetFutureSuspensionIgnoresALoadedDateString(): void
    {
        $sut = $this->createCommunityLicWithStatus(CommunityLicEntity::STATUS_ACTIVE);
        $sut->setCommunityLicSuspensions(
            new ArrayCollection([$this->createSuspensionStarting('2099-01-02T03:04:05+0000', 1)])
        );

        $this->assertNull($sut->getFutureSuspension());
    }

    public function testGetCurrentSuspensionUsesALoadedPastDateString(): void
    {
        $sut = $this->createCommunityLicWithStatus(CommunityLicEntity::STATUS_SUSPENDED);
        $sut->setCommunityLicSuspensions(
            new ArrayCollection(
                [
                    $this->createSuspensionStarting(new \DateTime('+1 year'), 1),
                    $this->createSuspensionStarting('2000-01-02T03:04:05+0000', 2),
                ]
            )
        );

        $this->assertSame(2, $sut->getCurrentSuspension()['id']);
    }

    #[\PHPUnit\Framework\Attributes\Group('pins-current-behaviour')]
    public function testGetCurrentSuspensionAlsoReturnsALoadedFutureDateString(): void
    {
        $sut = $this->createCommunityLicWithStatus(CommunityLicEntity::STATUS_SUSPENDED);
        $sut->setCommunityLicSuspensions(
            new ArrayCollection([$this->createSuspensionStarting('2099-01-02T03:04:05+0000', 1)])
        );

        $this->assertSame(1, $sut->getCurrentSuspension()['id']);
    }

    public function testGetCurrentSuspensionIgnoresASuspensionStartingInAYear(): void
    {
        $sut = $this->createCommunityLicWithStatus(CommunityLicEntity::STATUS_SUSPENDED);
        $sut->setCommunityLicSuspensions(
            new ArrayCollection([$this->createSuspensionStarting(new \DateTime('+1 year'), 1)])
        );

        $this->assertNull($sut->getCurrentSuspension());
    }

    public function testGetCurrentWithdrawalUsesALoadedPastDateString(): void
    {
        $sut = $this->createCommunityLicWithStatus(CommunityLicEntity::STATUS_WITHDRAWN);
        $sut->setCommunityLicWithdrawals(
            new ArrayCollection(
                [
                    $this->createWithdrawalStarting(new \DateTime('+1 year'), 1),
                    $this->createWithdrawalStarting('2000-01-02T03:04:05+0000', 2),
                ]
            )
        );

        $this->assertSame(2, $sut->getCurrentWithdrawal()['id']);
    }

    #[\PHPUnit\Framework\Attributes\Group('pins-current-behaviour')]
    public function testGetCurrentWithdrawalAlsoReturnsALoadedFutureDateString(): void
    {
        $sut = $this->createCommunityLicWithStatus(CommunityLicEntity::STATUS_WITHDRAWN);
        $sut->setCommunityLicWithdrawals(
            new ArrayCollection([$this->createWithdrawalStarting('2099-01-02T03:04:05+0000', 1)])
        );

        $this->assertSame(1, $sut->getCurrentWithdrawal()['id']);
    }

    public function testGetCurrentWithdrawalIgnoresAWithdrawalStartingInAYear(): void
    {
        $sut = $this->createCommunityLicWithStatus(CommunityLicEntity::STATUS_WITHDRAWN);
        $sut->setCommunityLicWithdrawals(
            new ArrayCollection([$this->createWithdrawalStarting(new \DateTime('+1 year'), 1)])
        );

        $this->assertNull($sut->getCurrentWithdrawal());
    }
}
