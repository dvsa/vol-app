<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Domain\CommandHandler\TransportManagerLicence;

use Dvsa\OlcsTest\Api\Domain\CommandHandler\AbstractCommandHandlerTestCase;
use Dvsa\Olcs\Api\Domain\CommandHandler\TransportManagerLicence\Delete as DeleteHandler;
use Dvsa\Olcs\Transfer\Command\TransportManagerLicence\Delete as DeleteCmd;
use Dvsa\Olcs\Api\Domain\Command\Task\CreateTask as CreateTaskCmd;
use Dvsa\Olcs\Api\Domain\Command\Result;
use Dvsa\Olcs\Api\Domain\Repository\TransportManagerLicence as TmlRepo;
use Dvsa\Olcs\Api\Entity\Tm\TransportManagerLicence as TmlEntity;
use Dvsa\Olcs\Api\Entity\Licence\Licence as LicenceEntity;
use Dvsa\Olcs\Api\Entity\System\Category;
use Dvsa\Olcs\Api\Entity\System\SubCategory;
use Mockery as m;
use Doctrine\Common\Collections\ArrayCollection;
use Dvsa\Olcs\Api\Entity\Tm\TransportManager;

/**
 * DeleteTest
 *
 * @author Ian Lindsay <ian@hemera-business-services.co.uk>
 */
final class DeleteTest extends AbstractCommandHandlerTestCase
{
    /**
     * set up
     */
    public function setUp(): void
    {
        $this->sut = new DeleteHandler();
        $this->mockRepo('TransportManagerLicence', TmlRepo::class);

        parent::setUp();
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpHandleCommand')]
    public function testHandleCommand(mixed $ids, mixed $yesNo, mixed $optOutTmLetterValue): void
    {
        $licenceId1 = 111;

        $tmId1 = 333;
        $tmId2 = 444;
        $tmlId1 = $ids[0];
        $tmlId2 = $ids[1];

        $command = DeleteCmd::create([
            'ids' => [$tmlId1, $tmlId2],
            'yesNo' => $yesNo,
        ]);

        $licenceEntity1 = m::mock(LicenceEntity::class);
        $tmLicences = m::mock(ArrayCollection::class);
        $licenceEntity1->expects('getTmLicences')->withNoArgs()->andReturn($tmLicences);
        $tmLicences->shouldReceive('count')->once()->withNoArgs()->andReturn(2);
        $licenceEntity1->shouldReceive('getId')->once()->withNoArgs()->andReturn($licenceId1);

        $licenceEntity2 = m::mock(LicenceEntity::class);
        $tmLicencesMock = m::mock(ArrayCollection::class);
        $licenceEntity2->expects('getTmLicences')->withNoArgs()->andReturn($tmLicencesMock);
        $tmLicencesMock->shouldReceive('count')->once()->withNoArgs()->andReturn(1);

        $licenceEntity2->shouldReceive('setOptOutTmLetter')->once()->with($optOutTmLetterValue)->andReturnNull();

        $tmlEntity1 = m::mock(TmlEntity::class);
        $tmlEntity1->shouldReceive('getLicence')->once()->withNoArgs()->andReturn($licenceEntity1);
        $transportManager = m::mock(TransportManager::class);
        $tmlEntity1->expects('getTransportManager')->withNoArgs()->andReturn($transportManager);
        $transportManager->shouldReceive('getId')->once()->withNoArgs()->andReturn($tmId1);

        $tmlEntity2 = m::mock(TmlEntity::class);
        $tmlEntity2->shouldReceive('getLicence')->once()->withNoArgs()->andReturn($licenceEntity2);
        $transportManagerMock = m::mock(TransportManager::class);
        $tmlEntity2->expects('getTransportManager')->withNoArgs()->andReturn($transportManagerMock);
        $transportManagerMock->shouldReceive('getId')->once()->withNoArgs()->andReturn($tmId2);

        $this->repoMap['TransportManagerLicence']
            ->shouldReceive('fetchById')
            ->with($tmlId1)
            ->once()
            ->andReturn($tmlEntity1);
        $this->repoMap['TransportManagerLicence']->shouldReceive('delete')->with($tmlEntity1)->once()->andReturnNull();

        $this->repoMap['TransportManagerLicence']
            ->shouldReceive('fetchById')
            ->with($tmlId2)
            ->once()
            ->andReturn($tmlEntity2);
        $this->repoMap['TransportManagerLicence']->shouldReceive('delete')->with($tmlEntity2)->once()->andReturnNull();

        //tm 1 wasn't the last on the licence
        $task1Params = $this->createTaskParams(TmlEntity::DESC_TM_REMOVED, $licenceId1, $tmId1, 'N');
        $this->expectedSideEffect(CreateTaskCmd::class, $task1Params, new Result());

        $result = $this->sut->handleCommand($command);

        $this->assertSame(
            [
                'Transport manager licence ' . $tmlId1 . ' deleted',
                "optOutTmLetter flag set to {$optOutTmLetterValue} for licence " . $tmlId2,
                'Transport manager licence ' . $tmlId2 . ' deleted',
            ],
            $result->getMessages()
        );
    }

    public static function dpHandleCommand(): \Iterator
    {
        yield [
            'ids' => [555, 666],
            'yesNo' => null,
            'optOutTmLetterValue' => 0
        ];
        yield [
            'ids' => [555, 666],
            'yesNo' => 'Y',
            'optOutTmLetterValue' => 0
        ];
        yield [
            'ids' => [555, 666],
            'yesNo' => 'N',
            'optOutTmLetterValue' => 1
        ];
    }

    /**
     * creates params for task side effect
     *
     * @param $desc
     * @param $licenceId
     * @param $tmId
     * @param $urgent
     *
     * @return array
     */
    private function createTaskParams(mixed $desc, mixed $licenceId, mixed $tmId, mixed $urgent): array
    {
        return [
            'category' => Category::CATEGORY_APPLICATION,
            'subCategory' => SubCategory::TM_SUB_CATEGORY_TM1_REMOVAL,
            'description' => $desc,
            'licence' => $licenceId,
            'transportManager' => $tmId,
            'urgent' => $urgent
        ];
    }
}
