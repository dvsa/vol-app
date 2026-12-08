<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Entity\Bus;

use Dvsa\OlcsTest\Api\Entity\Abstracts\EntityTester;
use Dvsa\Olcs\Api\Domain\Exception\ForbiddenException;
use Dvsa\Olcs\Api\Entity\Bus\BusShortNotice as Entity;
use Dvsa\Olcs\Api\Entity\Bus\BusReg as BusRegEntity;
use Mockery as m;

/**
 * BusShortNotice Entity Unit Tests
 *
 * Initially auto-generated but won't be overridden
 */
final class BusShortNoticeEntityTest extends EntityTester
{
    #[\Override]
    public function setUp(): void
    {
        /** @var Entity */
        $this->entity = $this->instantiate($this->entityClass);
    }

    /**
     * Define the entity to test
     *
     * @var string
     */
    protected $entityClass = Entity::class;

    /**
     * Tests calculated values
     */
    public function testGetCalculatedBundleValues(): void
    {
        $isLatestVariation = true;

        //the bus reg entity related to short notice
        $busRegMock = m::mock(BusRegEntity::class);
        $busRegMock->shouldReceive('isLatestVariation')->withNoArgs()->once()->andReturn($isLatestVariation);

        $sut = m::mock(Entity::class)->makePartial();
        $sut->shouldReceive('getBusReg')->withNoArgs()->once()->andReturn($busRegMock);

        $result = $sut->getCalculatedBundleValues();

        $this->assertSame(true, $result['isLatestVariation']);
    }

    /**
     * Test exception is thrown when edit not allowed
     */
    public function testUpdateThrowsException(): void
    {
        $this->expectException(ForbiddenException::class);

        $busReg = m::mock(BusRegEntity::class);
        $busReg->expects('canEdit')->withNoArgs()->andThrow(ForbiddenException::class);

        $this->entity->setBusReg($busReg);

        $bankHolidayChange = 'Y';
        $unforseenChange = 'Y';
        $unforseenDetail = 'unforseen detail';
        $timetableChange =
        $timetableDetail = 'timetable detail';
        $replacementChange = 'Y';
        $replacementDetail = 'replacement detail';
        $notAvailableChange = 'Y';
        $notAvailableDetail = 'not available detail';
        $specialOccasionChange = 'N';
        $specialOccasionDetail = 'special occasion detail';
        $connectionChange = 'N';
        $connectionDetail = 'connection detail';
        $holidayChange = 'N';
        $holidayDetail = 'holiday detail';
        $trcChange = 'N';
        $trcDetail = 'trc detail';
        $policeChange = 'N';
        $policeDetail = 'police detail';

        $this->entity->update(
            $bankHolidayChange,
            $unforseenChange,
            $unforseenDetail,
            $timetableChange,
            $timetableDetail,
            $replacementChange,
            $replacementDetail,
            $notAvailableChange,
            $notAvailableDetail,
            $specialOccasionChange,
            $specialOccasionDetail,
            $connectionChange,
            $connectionDetail,
            $holidayChange,
            $holidayDetail,
            $trcChange,
            $trcDetail,
            $policeChange,
            $policeDetail
        );
    }

    /**
     * Tests the update function
     */
    public function testUpdate(): void
    {
        /** @var BusRegEntity $busReg */
        $busReg = m::mock(BusRegEntity::class);
        $busReg->shouldReceive('canEdit')->withNoArgs()
            ->once()
            ->andReturn(true);

        $this->entity->setBusReg($busReg);

        $bankHolidayChange = 'Y';
        $unforseenChange = 'Y';
        $unforseenDetail = 'unforseen detail';
        $timetableChange =
        $timetableDetail = 'timetable detail';
        $replacementChange = 'Y';
        $replacementDetail = 'replacement detail';
        $notAvailableChange = 'Y';
        $notAvailableDetail = 'not available detail';
        $specialOccasionChange = 'N';
        $specialOccasionDetail = 'special occasion detail';
        $connectionChange = 'N';
        $connectionDetail = 'connection detail';
        $holidayChange = 'N';
        $holidayDetail = 'holiday detail';
        $trcChange = 'N';
        $trcDetail = 'trc detail';
        $policeChange = 'N';
        $policeDetail = 'police detail';

        $this->entity->update(
            $bankHolidayChange,
            $unforseenChange,
            $unforseenDetail,
            $timetableChange,
            $timetableDetail,
            $replacementChange,
            $replacementDetail,
            $notAvailableChange,
            $notAvailableDetail,
            $specialOccasionChange,
            $specialOccasionDetail,
            $connectionChange,
            $connectionDetail,
            $holidayChange,
            $holidayDetail,
            $trcChange,
            $trcDetail,
            $policeChange,
            $policeDetail
        );

        $this->assertSame($bankHolidayChange, $this->entity->getBankHolidayChange());
        $this->assertSame($unforseenChange, $this->entity->getUnforseenChange());
        $this->assertSame($unforseenDetail, $this->entity->getUnforseenDetail());
        $this->assertSame($timetableChange, $this->entity->getTimetableChange());
        $this->assertSame($timetableDetail, $this->entity->getTimetableDetail());
        $this->assertSame($replacementChange, $this->entity->getReplacementChange());
        $this->assertSame($replacementDetail, $this->entity->getReplacementDetail());
        $this->assertSame($notAvailableChange, $this->entity->getNotAvailableChange());
        $this->assertSame($notAvailableDetail, $this->entity->getNotAvailableDetail());
        $this->assertSame($specialOccasionChange, $this->entity->getSpecialOccasionChange());
        $this->assertSame($specialOccasionDetail, $this->entity->getSpecialOccasionDetail());
        $this->assertSame($connectionChange, $this->entity->getConnectionChange());
        $this->assertSame($connectionDetail, $this->entity->getConnectionDetail());
        $this->assertSame($holidayChange, $this->entity->getHolidayChange());
        $this->assertSame($holidayDetail, $this->entity->getHolidayDetail());
        $this->assertSame($trcChange, $this->entity->getTrcChange());
        $this->assertSame($trcDetail, $this->entity->getTrcDetail());
        $this->assertSame($policeChange, $this->entity->getPoliceChange());
        $this->assertSame($policeDetail, $this->entity->getPoliceDetail());
    }

    /**
     * Tests the reset function
     */
    public function testReset(): void
    {
        $this->entity->setBankHolidayChange('Y');
        $this->entity->setUnforseenChange('Y');
        $this->entity->setUnforseenDetail('unforseen detail');
        $this->entity->setTimetableChange('Y');
        $this->entity->setTimetableDetail('timetable detail');
        $this->entity->setReplacementChange('Y');
        $this->entity->setReplacementDetail('replacement detail');
        $this->entity->setNotAvailableChange('Y');
        $this->entity->setNotAvailableDetail('not available detail');
        $this->entity->setSpecialOccasionChange('N');
        $this->entity->setSpecialOccasionDetail('special occasion detail');
        $this->entity->setConnectionChange('N');
        $this->entity->setConnectionDetail('connection detail');
        $this->entity->setHolidayChange('N');
        $this->entity->setHolidayDetail('holiday detail');
        $this->entity->setTrcChange('N');
        $this->entity->setTrcDetail('trc detail');
        $this->entity->setPoliceChange('N');
        $this->entity->setPoliceDetail('police detail');

        $this->entity->reset();

        $this->assertSame('N', $this->entity->getBankHolidayChange());
        $this->assertSame('N', $this->entity->getUnforseenChange());
        $this->assertSame(null, $this->entity->getUnforseenDetail());
        $this->assertSame('N', $this->entity->getTimetableChange());
        $this->assertSame(null, $this->entity->getTimetableDetail());
        $this->assertSame('N', $this->entity->getReplacementChange());
        $this->assertSame(null, $this->entity->getReplacementDetail());
        $this->assertSame('N', $this->entity->getNotAvailableChange());
        $this->assertSame(null, $this->entity->getNotAvailableDetail());
        $this->assertSame('N', $this->entity->getSpecialOccasionChange());
        $this->assertSame(null, $this->entity->getSpecialOccasionDetail());
        $this->assertSame('N', $this->entity->getConnectionChange());
        $this->assertSame(null, $this->entity->getConnectionDetail());
        $this->assertSame('N', $this->entity->getHolidayChange());
        $this->assertSame(null, $this->entity->getHolidayDetail());
        $this->assertSame('N', $this->entity->getTrcChange());
        $this->assertSame(null, $this->entity->getTrcDetail());
        $this->assertSame('N', $this->entity->getPoliceChange());
        $this->assertSame(null, $this->entity->getPoliceDetail());
    }

    public function testFromData(): void
    {
        $this->entity->fromData(['connectionDetail' => 'foo', 'holidayDetail' => 'bar']);
        $this->assertSame('foo', $this->entity->getConnectionDetail());
        $this->assertSame('bar', $this->entity->getHolidayDetail());
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('hasGrantableDetailsProvider')]
    public function testHasGrantableDetails(mixed $change, mixed $details, mixed $expected): void
    {
        $this->entity->setBankHolidayChange($change['bankHolidayChange']);
        $this->entity->setConnectionChange($change['connectionChange']);
        $this->entity->setHolidayChange($change['holidayChange']);
        $this->entity->setNotAvailableChange($change['notAvailableChange']);
        $this->entity->setPoliceChange($change['policeChange']);
        $this->entity->setReplacementChange($change['replacementChange']);
        $this->entity->setSpecialOccasionChange($change['specialOccasionChange']);
        $this->entity->setTimetableChange($change['timetableChange']);
        $this->entity->setTrcChange($change['trcChange']);
        $this->entity->setUnforseenChange($change['unforseenChange']);

        $this->entity->setConnectionDetail($details['connectionDetail']);
        $this->entity->setHolidayDetail($details['holidayDetail']);
        $this->entity->setNotAvailableDetail($details['notAvailableDetail']);
        $this->entity->setPoliceDetail($details['policeDetail']);
        $this->entity->setReplacementDetail($details['replacementDetail']);
        $this->entity->setSpecialOccasionDetail($details['specialOccasionDetail']);
        $this->entity->setTimetableDetail($details['timetableDetail']);
        $this->entity->setTrcDetail($details['trcDetail']);
        $this->entity->setUnforseenDetail($details['unforseenDetail']);

        $this->assertSame($this->entity->hasGrantableDetails(), $expected);
    }

    public static function hasGrantableDetailsProvider(): \Iterator
    {
        yield [
            [
                'bankHolidayChange' => 'N',
                'connectionChange' => 'N',
                'holidayChange' => 'N',
                'notAvailableChange' => 'N',
                'policeChange' => 'N',
                'replacementChange' => 'N',
                'specialOccasionChange' => 'N',
                'timetableChange' => 'N',
                'trcChange' => 'N',
                'unforseenChange' => 'N'
            ],
            [
                'connectionDetail' => '',
                'holidayDetail' => '',
                'notAvailableDetail' => '',
                'policeDetail' => '',
                'replacementDetail' => '',
                'specialOccasionDetail' => '',
                'timetableDetail' => '',
                'trcDetail' => '',
                'unforseenDetail' => ''
            ],
            false
        ];
        yield [
            [
                'bankHolidayChange' => 'Y',
                'connectionChange' => 'N',
                'holidayChange' => 'N',
                'notAvailableChange' => 'N',
                'policeChange' => 'N',
                'replacementChange' => 'N',
                'specialOccasionChange' => 'N',
                'timetableChange' => 'N',
                'trcChange' => 'N',
                'unforseenChange' => 'N'
            ],
            [
                'connectionDetail' => '',
                'holidayDetail' => '',
                'notAvailableDetail' => '',
                'policeDetail' => '',
                'replacementDetail' => '',
                'specialOccasionDetail' => '',
                'timetableDetail' => '',
                'trcDetail' => '',
                'unforseenDetail' => ''
            ],
            true
        ];
        yield [
            [
                'bankHolidayChange' => 'N',
                'connectionChange' => 'Y',
                'holidayChange' => 'N',
                'notAvailableChange' => 'N',
                'policeChange' => 'N',
                'replacementChange' => 'N',
                'specialOccasionChange' => 'N',
                'timetableChange' => 'N',
                'trcChange' => 'N',
                'unforseenChange' => 'N'
            ],
            [
                'connectionDetail' => 'foo',
                'holidayDetail' => '',
                'notAvailableDetail' => '',
                'policeDetail' => '',
                'replacementDetail' => '',
                'specialOccasionDetail' => '',
                'timetableDetail' => '',
                'trcDetail' => '',
                'unforseenDetail' => ''
            ],
            true
        ];
        yield [
            [
                'bankHolidayChange' => 'N',
                'connectionChange' => 'Y',
                'holidayChange' => 'N',
                'notAvailableChange' => 'N',
                'policeChange' => 'N',
                'replacementChange' => 'N',
                'specialOccasionChange' => 'N',
                'timetableChange' => 'N',
                'trcChange' => 'N',
                'unforseenChange' => 'N'
            ],
            [
                'connectionDetail' => '',
                'holidayDetail' => '',
                'notAvailableDetail' => '',
                'policeDetail' => '',
                'replacementDetail' => '',
                'specialOccasionDetail' => '',
                'timetableDetail' => '',
                'trcDetail' => '',
                'unforseenDetail' => ''
            ],
            false
        ];
    }
}
