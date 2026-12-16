<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Domain\CommandHandler\Permits;

use DateTime;
use Doctrine\Common\Collections\ArrayCollection;
use Dvsa\OlcsTest\Api\Domain\CommandHandler\AbstractCommandHandlerTestCase;
use Dvsa\Olcs\Api\Domain\Command\Result;
use Dvsa\Olcs\Api\Domain\CommandHandler\Permits\AllocateIrhpApplicationPermits;
use Dvsa\Olcs\Api\Domain\Command\Permits\AllocateCandidatePermits;
use Dvsa\Olcs\Api\Domain\Command\Permits\AllocateIrhpApplicationPermits as Cmd;
use Dvsa\Olcs\Api\Entity\IrhpInterface;
use Dvsa\Olcs\Api\Entity\Permits\IrhpApplication;
use Dvsa\Olcs\Api\Entity\Permits\IrhpPermitApplication;
use Dvsa\Olcs\Api\Entity\Permits\IrhpPermitStock;
use Dvsa\Olcs\Api\Entity\System\RefData;
use Dvsa\Olcs\Api\Domain\Command\Email\SendEcmtAspgIssued;
use Dvsa\Olcs\Api\Domain\Repository\IrhpApplication as IrhpApplicationRepo;
use Dvsa\Olcs\Api\Service\Permits\Allocate\BilateralCriteria;
use Dvsa\Olcs\Api\Service\Permits\Allocate\BilateralCriteriaFactory;
use Dvsa\Olcs\Api\Service\Permits\Allocate\EmissionsStandardCriteria;
use Dvsa\Olcs\Api\Service\Permits\Allocate\EmissionsStandardCriteriaFactory;
use Dvsa\Olcs\Api\Service\Permits\Allocate\IrhpPermitAllocator;
use Mockery as m;
use RuntimeException;
use Dvsa\Olcs\Api\Entity\Permits\IrhpPermitWindow;

final class AllocateIrhpApplicationPermitsTest extends AbstractCommandHandlerTestCase
{
    private int $irhpApplicationId;

    private Cmd&m\MockInterface $command;

    public function setUp(): void
    {
        $this->mockRepo('IrhpApplication', IrhpApplicationRepo::class);

        $this->mockedSmServices = [
            'PermitsAllocateEmissionsStandardCriteriaFactory' => m::mock(EmissionsStandardCriteriaFactory::class),
            'PermitsAllocateBilateralCriteriaFactory' => m::mock(BilateralCriteriaFactory::class),
            'PermitsAllocateIrhpPermitAllocator' => m::mock(IrhpPermitAllocator::class),
        ];

        $this->sut = new AllocateIrhpApplicationPermits();

        $this->irhpApplicationId = 110;

        $this->command = m::mock(Cmd::class);
        $this->command->expects('getId')->withNoArgs()
            ->andReturn($this->irhpApplicationId);

        parent::setUp();
    }

    #[\Override]
    protected function initReferences(): void
    {
        $this->refData = [
            IrhpInterface::STATUS_VALID
        ];

        parent::initReferences();
    }

    public function testHandleCommandStandard(): void
    {
        $irhpPermitApplication1PermitsRequired = 3;
        $irhpPermitApplication1 = m::mock(IrhpPermitApplication::class);
        $irhpPermitApplication1->expects('countPermitsRequired')->withNoArgs()
            ->andReturn($irhpPermitApplication1PermitsRequired);

        $irhpPermitApplication2PermitsRequired = 5;
        $irhpPermitApplication2 = m::mock(IrhpPermitApplication::class);
        $irhpPermitApplication2->expects('countPermitsRequired')->withNoArgs()
            ->andReturn($irhpPermitApplication2PermitsRequired);

        $irhpPermitApplication3PermitsRequired = 0;
        $irhpPermitApplication3 = m::mock(IrhpPermitApplication::class);
        $irhpPermitApplication3->expects('countPermitsRequired')->withNoArgs()
            ->andReturn($irhpPermitApplication3PermitsRequired);

        $irhpPermitApplications = new ArrayCollection([$irhpPermitApplication1, $irhpPermitApplication2, $irhpPermitApplication3]);

        $irhpApplication = m::mock(IrhpApplication::class);
        $irhpApplication->expects('getIssuedEmailCommand')->withNoArgs()
            ->andReturnNull();
        $irhpApplication->expects('getIrhpPermitApplications')->withNoArgs()
            ->andReturn($irhpPermitApplications);
        $irhpPermitWindow = m::mock(IrhpPermitWindow::class);
        $irhpPermitApplication1->expects('getIrhpPermitWindow')->withNoArgs()->andReturn($irhpPermitWindow);
        $irhpPermitStock = m::mock();
        $irhpPermitWindow->expects('getIrhpPermitStock')->withNoArgs()->andReturn($irhpPermitStock);
        $irhpPermitStock->expects('getAllocationMode')->withNoArgs()
            ->andReturn(IrhpPermitStock::ALLOCATION_MODE_STANDARD);
        $this->repoMap['IrhpApplication']->shouldReceive('refresh')
            ->with($irhpApplication)
            ->once()
            ->globally()
            ->ordered()
            ->andReturnNull();
        $irhpApplication->shouldReceive('proceedToValid')
            ->with($this->refData[IrhpInterface::STATUS_VALID])
            ->once()
            ->globally()
            ->ordered()
            ->andReturnNull();
        $this->repoMap['IrhpApplication']->shouldReceive('save')
            ->with($irhpApplication)
            ->once()
            ->globally()
            ->ordered()
            ->andReturnNull();

        $this->repoMap['IrhpApplication']->expects('fetchById')
            ->with($this->irhpApplicationId)
            ->andReturn($irhpApplication);

        $this->mockedSmServices['PermitsAllocateIrhpPermitAllocator']->shouldReceive('allocate')
            ->with(m::type(Result::class), $irhpPermitApplication1, null, null)
            ->times($irhpPermitApplication1PermitsRequired)
            ->andReturnNull();

        $this->mockedSmServices['PermitsAllocateIrhpPermitAllocator']->shouldReceive('allocate')
            ->with(m::type(Result::class), $irhpPermitApplication2, null, null)
            ->times($irhpPermitApplication2PermitsRequired)
            ->andReturnNull();

        $result = $this->sut->handleCommand($this->command);

        $this->assertSame(
            $this->irhpApplicationId,
            $result->getId('irhpApplication')
        );
    }

    public function testHandleCommandStandardWithExpiry(): void
    {
        $expiryDate = m::mock(DateTime::class);

        $irhpPermitApplication1PermitsRequired = 10;
        $irhpPermitApplication1 = m::mock(IrhpPermitApplication::class);
        $irhpPermitApplication1->expects('countPermitsRequired')->withNoArgs()
            ->andReturn($irhpPermitApplication1PermitsRequired);
        $irhpPermitApplication1->expects('generateExpiryDate')
            ->withNoArgs()
            ->andReturn($expiryDate);

        $irhpPermitApplications = new ArrayCollection([$irhpPermitApplication1]);

        $irhpApplication = m::mock(IrhpApplication::class);
        $irhpApplication->expects('getIssuedEmailCommand')->withNoArgs()
            ->andReturnNull();
        $irhpApplication->expects('getIrhpPermitApplications')->withNoArgs()
            ->andReturn($irhpPermitApplications);
        $irhpPermitWindow = m::mock(IrhpPermitWindow::class);
        $irhpPermitApplication1->expects('getIrhpPermitWindow')->withNoArgs()->andReturn($irhpPermitWindow);
        $irhpPermitStock = m::mock();
        $irhpPermitWindow->expects('getIrhpPermitStock')->withNoArgs()->andReturn($irhpPermitStock);
        $irhpPermitStock->expects('getAllocationMode')->withNoArgs()
            ->andReturn(IrhpPermitStock::ALLOCATION_MODE_STANDARD_WITH_EXPIRY);
        $this->repoMap['IrhpApplication']->shouldReceive('refresh')
            ->with($irhpApplication)
            ->once()
            ->globally()
            ->ordered()
            ->andReturnNull();
        $irhpApplication->shouldReceive('proceedToValid')
            ->with($this->refData[IrhpInterface::STATUS_VALID])
            ->once()
            ->globally()
            ->ordered()
            ->andReturnNull();
        $this->repoMap['IrhpApplication']->shouldReceive('save')
            ->with($irhpApplication)
            ->once()
            ->globally()
            ->ordered()
            ->andReturnNull();

        $this->repoMap['IrhpApplication']->shouldReceive('fetchById')
            ->with($this->irhpApplicationId)
            ->once()
            ->andReturn($irhpApplication);

        $this->mockedSmServices['PermitsAllocateIrhpPermitAllocator']->shouldReceive('allocate')
            ->with(m::type(Result::class), $irhpPermitApplication1, null, $expiryDate)
            ->times($irhpPermitApplication1PermitsRequired)
            ->andReturnNull();

        $result = $this->sut->handleCommand($this->command);

        $this->assertSame(
            $this->irhpApplicationId,
            $result->getId('irhpApplication')
        );
    }

    public function testHandleCommandEmissionsCategories(): void
    {
        $irhpPermitApplication1RequiredEuro5 = 0;
        $irhpPermitApplication1RequiredEuro6 = 3;
        $irhpPermitApplication1 = m::mock(IrhpPermitApplication::class);
        $irhpPermitApplication1->expects('getRequiredEuro5')->withNoArgs()
            ->andReturn($irhpPermitApplication1RequiredEuro5);
        $irhpPermitApplication1->expects('getRequiredEuro6')->withNoArgs()
            ->andReturn($irhpPermitApplication1RequiredEuro6);

        $irhpPermitApplication2RequiredEuro5 = 7;
        $irhpPermitApplication2RequiredEuro6 = 8;
        $irhpPermitApplication2 = m::mock(IrhpPermitApplication::class);
        $irhpPermitApplication2->expects('getRequiredEuro5')->withNoArgs()
            ->andReturn($irhpPermitApplication2RequiredEuro5);
        $irhpPermitApplication2->expects('getRequiredEuro6')->withNoArgs()
            ->andReturn($irhpPermitApplication2RequiredEuro6);

        $irhpPermitApplication3RequiredEuro5 = 5;
        $irhpPermitApplication3RequiredEuro6 = 0;
        $irhpPermitApplication3 = m::mock(IrhpPermitApplication::class);
        $irhpPermitApplication3->expects('getRequiredEuro5')->withNoArgs()
            ->andReturn($irhpPermitApplication3RequiredEuro5);
        $irhpPermitApplication3->expects('getRequiredEuro6')->withNoArgs()
            ->andReturn($irhpPermitApplication3RequiredEuro6);

        $irhpPermitApplications = new ArrayCollection([$irhpPermitApplication1, $irhpPermitApplication2, $irhpPermitApplication3]);

        $irhpApplication = m::mock(IrhpApplication::class);
        $irhpApplication->expects('getIssuedEmailCommand')->withNoArgs()
            ->andReturnNull();
        $irhpApplication->expects('getIrhpPermitApplications')->withNoArgs()
            ->andReturn($irhpPermitApplications);
        $irhpPermitWindow = m::mock(IrhpPermitWindow::class);
        $irhpPermitApplication1->expects('getIrhpPermitWindow')->withNoArgs()->andReturn($irhpPermitWindow);
        $irhpPermitStock = m::mock();
        $irhpPermitWindow->expects('getIrhpPermitStock')->withNoArgs()->andReturn($irhpPermitStock);
        $irhpPermitStock->expects('getAllocationMode')->withNoArgs()
            ->andReturn(IrhpPermitStock::ALLOCATION_MODE_EMISSIONS_CATEGORIES);
        $this->repoMap['IrhpApplication']->shouldReceive('refresh')
            ->with($irhpApplication)
            ->once()
            ->globally()
            ->ordered()
            ->andReturnNull();
        $irhpApplication->shouldReceive('proceedToValid')
            ->with($this->refData[IrhpInterface::STATUS_VALID])
            ->once()
            ->globally()
            ->ordered()
            ->andReturnNull();
        $this->repoMap['IrhpApplication']->shouldReceive('save')
            ->with($irhpApplication)
            ->once()
            ->globally()
            ->ordered()
            ->andReturnNull();

        $this->repoMap['IrhpApplication']->expects('fetchById')
            ->with($this->irhpApplicationId)
            ->andReturn($irhpApplication);

        $euro5EmissionsStandardCriteria = m::mock(EmissionsStandardCriteria::class);
        $this->mockedSmServices['PermitsAllocateEmissionsStandardCriteriaFactory']->shouldReceive('create')
            ->with(RefData::EMISSIONS_CATEGORY_EURO5_REF)->times(3)
            ->andReturn($euro5EmissionsStandardCriteria);

        $euro6EmissionsStandardCriteria = m::mock(EmissionsStandardCriteria::class);
        $this->mockedSmServices['PermitsAllocateEmissionsStandardCriteriaFactory']->shouldReceive('create')
            ->with(RefData::EMISSIONS_CATEGORY_EURO6_REF)->times(3)
            ->andReturn($euro6EmissionsStandardCriteria);

        $this->mockedSmServices['PermitsAllocateIrhpPermitAllocator']->shouldReceive('allocate')
            ->with(m::type(Result::class), $irhpPermitApplication1, $euro6EmissionsStandardCriteria, null)
            ->times($irhpPermitApplication1RequiredEuro6)
            ->andReturnNull();

        $this->mockedSmServices['PermitsAllocateIrhpPermitAllocator']->shouldReceive('allocate')
            ->with(m::type(Result::class), $irhpPermitApplication2, $euro5EmissionsStandardCriteria, null)
            ->times($irhpPermitApplication2RequiredEuro5)
            ->andReturnNull();

        $this->mockedSmServices['PermitsAllocateIrhpPermitAllocator']->shouldReceive('allocate')
            ->with(m::type(Result::class), $irhpPermitApplication2, $euro6EmissionsStandardCriteria, null)
            ->times($irhpPermitApplication2RequiredEuro6)
            ->andReturnNull();

        $this->mockedSmServices['PermitsAllocateIrhpPermitAllocator']->shouldReceive('allocate')
            ->with(m::type(Result::class), $irhpPermitApplication3, $euro5EmissionsStandardCriteria, null)
            ->times($irhpPermitApplication3RequiredEuro5)
            ->andReturnNull();

        $result = $this->sut->handleCommand($this->command);

        $this->assertSame(
            $this->irhpApplicationId,
            $result->getId('irhpApplication')
        );
    }

    public function testHandleCommandBilateral(): void
    {
        $irhpPermitApplication1StandardRequired = 2;
        $irhpPermitApplication1CabotageRequired = 4;
        $irhpPermitApplication1FilteredBilateralRequired = [
            IrhpPermitApplication::BILATERAL_STANDARD_REQUIRED => $irhpPermitApplication1StandardRequired,
            IrhpPermitApplication::BILATERAL_CABOTAGE_REQUIRED => $irhpPermitApplication1CabotageRequired,
        ];
        $irhpPermitApplication1PermitUsage = RefData::JOURNEY_SINGLE;
        $irhpPermitApplication1 = m::mock(IrhpPermitApplication::class);
        $irhpPermitApplication1->expects('getFilteredBilateralRequired')->withNoArgs()
            ->andReturn($irhpPermitApplication1FilteredBilateralRequired);
        $irhpPermitApplication1->shouldReceive('getBilateralPermitUsageSelection')->withNoArgs()->twice()
            ->andReturn($irhpPermitApplication1PermitUsage);

        $irhpPermitApplication2StandardRequired = 5;
        $irhpPermitApplication2FilteredBilateralRequired = [
            IrhpPermitApplication::BILATERAL_STANDARD_REQUIRED => $irhpPermitApplication2StandardRequired,
        ];
        $irhpPermitApplication2PermitUsage = RefData::JOURNEY_MULTIPLE;
        $irhpPermitApplication2 = m::mock(IrhpPermitApplication::class);
        $irhpPermitApplication2->expects('getFilteredBilateralRequired')->withNoArgs()
            ->andReturn($irhpPermitApplication2FilteredBilateralRequired);
        $irhpPermitApplication2->expects('getBilateralPermitUsageSelection')->withNoArgs()
            ->andReturn($irhpPermitApplication2PermitUsage);

        $irhpPermitApplication3MoroccoRequired = 10;
        $irhpPermitApplication3FilteredBilateralRequired = [
            IrhpPermitApplication::BILATERAL_MOROCCO_REQUIRED => $irhpPermitApplication3MoroccoRequired,
        ];
        $irhpPermitApplication3 = m::mock(IrhpPermitApplication::class);
        $irhpPermitApplication3->expects('getFilteredBilateralRequired')->withNoArgs()
            ->andReturn($irhpPermitApplication3FilteredBilateralRequired);
        $irhpPermitWindow = m::mock(IrhpPermitWindow::class);
        $irhpPermitApplication3->expects('getIrhpPermitWindow')->withNoArgs()->andReturn($irhpPermitWindow);
        $irhpPermitStock = m::mock(IrhpPermitStock::class);
        $irhpPermitWindow->expects('getIrhpPermitStock')->withNoArgs()->andReturn($irhpPermitStock);
        $permitCategory = m::mock();
        $irhpPermitStock->expects('getPermitCategory')->withNoArgs()->andReturn($permitCategory);
        $permitCategory->expects('getId')
            ->withNoArgs()
            ->andReturn(RefData::PERMIT_CAT_STANDARD_MULTIPLE_15);

        $irhpPermitApplication4MoroccoRequired = 13;
        $irhpPermitApplication4FilteredBilateralRequired = [
            IrhpPermitApplication::BILATERAL_MOROCCO_REQUIRED => $irhpPermitApplication4MoroccoRequired,
        ];
        $irhpPermitApplication4ExpiryDate = m::mock(DateTime::class);
        $irhpPermitApplication4 = m::mock(IrhpPermitApplication::class);
        $irhpPermitApplication4->expects('getFilteredBilateralRequired')->withNoArgs()
            ->andReturn($irhpPermitApplication4FilteredBilateralRequired);
        $irhpPermitWindowMock = m::mock(IrhpPermitWindow::class);
        $irhpPermitApplication4->expects('getIrhpPermitWindow')->withNoArgs()->andReturn($irhpPermitWindowMock);
        $irhpPermitStockMock = m::mock(IrhpPermitStock::class);
        $irhpPermitWindowMock->expects('getIrhpPermitStock')->withNoArgs()->andReturn($irhpPermitStockMock);
        $permitCategoryMock = m::mock();
        $irhpPermitStockMock->expects('getPermitCategory')->withNoArgs()->andReturn($permitCategoryMock);
        $permitCategoryMock->expects('getId')
            ->withNoArgs()
            ->andReturn(RefData::PERMIT_CAT_STANDARD_SINGLE);
        $irhpPermitApplication4->expects('generateExpiryDate')
            ->withNoArgs()
            ->andReturn($irhpPermitApplication4ExpiryDate);

        $irhpPermitApplication5MoroccoRequired = 19;
        $irhpPermitApplication5FilteredBilateralRequired = [
            IrhpPermitApplication::BILATERAL_MOROCCO_REQUIRED => $irhpPermitApplication5MoroccoRequired,
        ];
        $irhpPermitApplication5ExpiryDate = m::mock(DateTime::class);
        $irhpPermitApplication5 = m::mock(IrhpPermitApplication::class);
        $irhpPermitApplication5->expects('getFilteredBilateralRequired')->withNoArgs()
            ->andReturn($irhpPermitApplication5FilteredBilateralRequired);
        $irhpPermitWindowMock2 = m::mock(IrhpPermitWindow::class);
        $irhpPermitApplication5->expects('getIrhpPermitWindow')->withNoArgs()->andReturn($irhpPermitWindowMock2);
        $irhpPermitStockMock2 = m::mock(IrhpPermitStock::class);
        $irhpPermitWindowMock2->expects('getIrhpPermitStock')->withNoArgs()->andReturn($irhpPermitStockMock2);
        $permitCategoryMock2 = m::mock();
        $irhpPermitStockMock2->expects('getPermitCategory')->withNoArgs()->andReturn($permitCategoryMock2);
        $permitCategoryMock2->expects('getId')
            ->withNoArgs()
            ->andReturn(RefData::PERMIT_CAT_EMPTY_ENTRY);
        $irhpPermitApplication5->expects('generateExpiryDate')
            ->withNoArgs()
            ->andReturn($irhpPermitApplication5ExpiryDate);

        $irhpPermitApplication6MoroccoRequired = 16;
        $irhpPermitApplication6FilteredBilateralRequired = [
            IrhpPermitApplication::BILATERAL_MOROCCO_REQUIRED => $irhpPermitApplication6MoroccoRequired,
        ];
        $irhpPermitApplication6ExpiryDate = m::mock(DateTime::class);
        $irhpPermitApplication6 = m::mock(IrhpPermitApplication::class);
        $irhpPermitApplication6->expects('getFilteredBilateralRequired')->withNoArgs()
            ->andReturn($irhpPermitApplication6FilteredBilateralRequired);
        $irhpPermitWindowMock3 = m::mock(IrhpPermitWindow::class);
        $irhpPermitApplication6->expects('getIrhpPermitWindow')->withNoArgs()->andReturn($irhpPermitWindowMock3);
        $irhpPermitStockMock3 = m::mock(IrhpPermitStock::class);
        $irhpPermitWindowMock3->expects('getIrhpPermitStock')->withNoArgs()->andReturn($irhpPermitStockMock3);
        $permitCategoryMock3 = m::mock();
        $irhpPermitStockMock3->expects('getPermitCategory')->withNoArgs()->andReturn($permitCategoryMock3);
        $permitCategoryMock3->expects('getId')
            ->withNoArgs()
            ->andReturn(RefData::PERMIT_CAT_HORS_CONTINGENT);
        $irhpPermitApplication6->expects('generateExpiryDate')
            ->withNoArgs()
            ->andReturn($irhpPermitApplication6ExpiryDate);

        $irhpPermitApplications = new ArrayCollection(
            [
                $irhpPermitApplication1,
                $irhpPermitApplication2,
                $irhpPermitApplication3,
                $irhpPermitApplication4,
                $irhpPermitApplication5,
                $irhpPermitApplication6
            ]
        );

        $irhpApplication = m::mock(IrhpApplication::class);
        $irhpApplication->expects('getIssuedEmailCommand')->withNoArgs()
            ->andReturnNull();
        $irhpApplication->expects('getIrhpPermitApplications')->withNoArgs()
            ->andReturn($irhpPermitApplications);
        $irhpPermitWindowMock4 = m::mock(IrhpPermitWindow::class);
        $irhpPermitApplication1->expects('getIrhpPermitWindow')->withNoArgs()->andReturn($irhpPermitWindowMock4);
        $irhpPermitStockMock4 = m::mock();
        $irhpPermitWindowMock4->expects('getIrhpPermitStock')->withNoArgs()->andReturn($irhpPermitStockMock4);
        $irhpPermitStockMock4->expects('getAllocationMode')->withNoArgs()
            ->andReturn(IrhpPermitStock::ALLOCATION_MODE_BILATERAL);
        $this->repoMap['IrhpApplication']->shouldReceive('refresh')
            ->with($irhpApplication)
            ->once()
            ->globally()
            ->ordered()
            ->andReturnNull();
        $irhpApplication->shouldReceive('proceedToValid')
            ->with($this->refData[IrhpInterface::STATUS_VALID])
            ->once()
            ->globally()
            ->ordered()
            ->andReturnNull();
        $this->repoMap['IrhpApplication']->shouldReceive('save')
            ->with($irhpApplication)
            ->once()
            ->globally()
            ->ordered()
            ->andReturnNull();

        $this->repoMap['IrhpApplication']->expects('fetchById')
            ->with($this->irhpApplicationId)
            ->andReturn($irhpApplication);

        $standardSingleCriteria = m::mock(BilateralCriteria::class);
        $this->mockedSmServices['PermitsAllocateBilateralCriteriaFactory']->expects('create')
            ->with(IrhpPermitApplication::BILATERAL_STANDARD_REQUIRED, RefData::JOURNEY_SINGLE)
            ->andReturn($standardSingleCriteria);

        $cabotageSingleCriteria = m::mock(BilateralCriteria::class);
        $this->mockedSmServices['PermitsAllocateBilateralCriteriaFactory']->expects('create')
            ->with(IrhpPermitApplication::BILATERAL_CABOTAGE_REQUIRED, RefData::JOURNEY_SINGLE)
            ->andReturn($cabotageSingleCriteria);

        $standardMultipleCriteria = m::mock(BilateralCriteria::class);
        $this->mockedSmServices['PermitsAllocateBilateralCriteriaFactory']->expects('create')
            ->with(IrhpPermitApplication::BILATERAL_STANDARD_REQUIRED, RefData::JOURNEY_MULTIPLE)
            ->andReturn($standardMultipleCriteria);

        $this->mockedSmServices['PermitsAllocateIrhpPermitAllocator']->shouldReceive('allocate')
            ->with(m::type(Result::class), $irhpPermitApplication1, $standardSingleCriteria, null)
            ->times($irhpPermitApplication1StandardRequired)
            ->andReturnNull();

        $this->mockedSmServices['PermitsAllocateIrhpPermitAllocator']->shouldReceive('allocate')
            ->with(m::type(Result::class), $irhpPermitApplication1, $cabotageSingleCriteria, null)
            ->times($irhpPermitApplication1CabotageRequired)
            ->andReturnNull();

        $this->mockedSmServices['PermitsAllocateIrhpPermitAllocator']->shouldReceive('allocate')
            ->with(m::type(Result::class), $irhpPermitApplication2, $standardMultipleCriteria, null)
            ->times($irhpPermitApplication2StandardRequired)
            ->andReturnNull();

        $this->mockedSmServices['PermitsAllocateIrhpPermitAllocator']->shouldReceive('allocate')
            ->with(m::type(Result::class), $irhpPermitApplication3, null, null)
            ->times($irhpPermitApplication3MoroccoRequired)
            ->andReturnNull();

        $this->mockedSmServices['PermitsAllocateIrhpPermitAllocator']->shouldReceive('allocate')
            ->with(m::type(Result::class), $irhpPermitApplication4, null, $irhpPermitApplication4ExpiryDate)
            ->times($irhpPermitApplication4MoroccoRequired)
            ->andReturnNull();

        $this->mockedSmServices['PermitsAllocateIrhpPermitAllocator']->shouldReceive('allocate')
            ->with(m::type(Result::class), $irhpPermitApplication5, null, $irhpPermitApplication5ExpiryDate)
            ->times($irhpPermitApplication5MoroccoRequired)
            ->andReturnNull();

        $this->mockedSmServices['PermitsAllocateIrhpPermitAllocator']->shouldReceive('allocate')
            ->with(m::type(Result::class), $irhpPermitApplication6, null, $irhpPermitApplication6ExpiryDate)
            ->times($irhpPermitApplication6MoroccoRequired)
            ->andReturnNull();

        $result = $this->sut->handleCommand($this->command);

        $this->assertSame(
            $this->irhpApplicationId,
            $result->getId('irhpApplication')
        );
    }

    public function testHandleCommandBilateralMoroccoException(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Unknown permit category: other_permit_cat');

        $irhpPermitApplicationFilteredBilateralRequired = [
            IrhpPermitApplication::BILATERAL_MOROCCO_REQUIRED => 4,
        ];
        $irhpPermitApplication = m::mock(IrhpPermitApplication::class);
        $irhpPermitApplication->expects('getFilteredBilateralRequired')->withNoArgs()
            ->andReturn($irhpPermitApplicationFilteredBilateralRequired);
        $irhpPermitWindow = m::mock(IrhpPermitWindow::class);
        $irhpPermitApplication
            ->shouldReceive('getIrhpPermitWindow')
            ->withNoArgs()
            ->twice()
            ->andReturn($irhpPermitWindow);
        $irhpPermitStock = m::mock(IrhpPermitStock::class);
        $irhpPermitWindow->shouldReceive('getIrhpPermitStock')->withNoArgs()->twice()->andReturn($irhpPermitStock);
        $permitCategory = m::mock();
        $irhpPermitStock->expects('getPermitCategory')->withNoArgs()->andReturn($permitCategory);
        $permitCategory->expects('getId')
            ->withNoArgs()
            ->andReturn('other_permit_cat');

        $irhpPermitApplications = new ArrayCollection([$irhpPermitApplication]);

        $irhpApplication = m::mock(IrhpApplication::class);
        $irhpApplication->expects('getIrhpPermitApplications')->withNoArgs()
            ->andReturn($irhpPermitApplications);
        $irhpPermitStock->expects('getAllocationMode')->withNoArgs()
            ->andReturn(IrhpPermitStock::ALLOCATION_MODE_BILATERAL);
        $this->repoMap['IrhpApplication']->shouldReceive('refresh')
            ->with($irhpApplication)
            ->once()
            ->globally()
            ->ordered()
            ->andReturnNull();

        $this->repoMap['IrhpApplication']->expects('fetchById')
            ->with($this->irhpApplicationId)
            ->andReturn($irhpApplication);

        $this->sut->handleCommand($this->command);
    }

    public function testHandleCommandCandidatePermits(): void
    {
        $irhpPermitApplication1Id = 57;
        $irhpPermitApplication1 = m::mock(IrhpPermitApplication::class);
        $irhpPermitApplication1->expects('getId')->withNoArgs()
            ->andReturn($irhpPermitApplication1Id);

        $irhpPermitApplications = new ArrayCollection([$irhpPermitApplication1]);

        $irhpApplication = m::mock(IrhpApplication::class);
        $irhpApplication->expects('getIssuedEmailCommand')->withNoArgs()
            ->andReturnNull();
        $irhpApplication->expects('getIrhpPermitApplications')->withNoArgs()
            ->andReturn($irhpPermitApplications);
        $irhpPermitWindow = m::mock(IrhpPermitWindow::class);
        $irhpPermitApplication1->expects('getIrhpPermitWindow')->withNoArgs()->andReturn($irhpPermitWindow);
        $irhpPermitStock = m::mock();
        $irhpPermitWindow->expects('getIrhpPermitStock')->withNoArgs()->andReturn($irhpPermitStock);
        $irhpPermitStock->expects('getAllocationMode')->withNoArgs()
            ->andReturn(IrhpPermitStock::ALLOCATION_MODE_CANDIDATE_PERMITS);
        $this->repoMap['IrhpApplication']->shouldReceive('refresh')
            ->with($irhpApplication)
            ->once()
            ->globally()
            ->ordered()
            ->andReturnNull();
        $irhpApplication->shouldReceive('proceedToValid')
            ->with($this->refData[IrhpInterface::STATUS_VALID])
            ->once()
            ->globally()
            ->ordered()
            ->andReturnNull();
        $this->repoMap['IrhpApplication']->shouldReceive('save')
            ->with($irhpApplication)
            ->once()
            ->globally()
            ->ordered()
            ->andReturnNull();

        $this->repoMap['IrhpApplication']->expects('fetchById')
            ->with($this->irhpApplicationId)
            ->andReturn($irhpApplication);

        $this->expectedSideEffect(
            AllocateCandidatePermits::class,
            ['id' => $irhpPermitApplication1Id],
            new Result()
        );

        $result = $this->sut->handleCommand($this->command);

        $this->assertSame(
            $this->irhpApplicationId,
            $result->getId('irhpApplication')
        );
    }

    public function testHandleCommandCandidatePermitsWithIssuedEmail(): void
    {
        $irhpPermitApplication1Id = 57;
        $irhpPermitApplication1 = m::mock(IrhpPermitApplication::class);
        $irhpPermitApplication1->expects('getId')->withNoArgs()
            ->andReturn($irhpPermitApplication1Id);

        $irhpPermitApplications = new ArrayCollection([$irhpPermitApplication1]);

        $irhpApplication = m::mock(IrhpApplication::class);
        $irhpApplication->expects('getIssuedEmailCommand')->withNoArgs()
            ->andReturn(SendEcmtApsgIssued::class);
        $irhpApplication->expects('getIrhpPermitApplications')->withNoArgs()
            ->andReturn($irhpPermitApplications);
        $irhpPermitWindow = m::mock(IrhpPermitWindow::class);
        $irhpPermitApplication1->expects('getIrhpPermitWindow')->withNoArgs()->andReturn($irhpPermitWindow);
        $irhpPermitStock = m::mock();
        $irhpPermitWindow->expects('getIrhpPermitStock')->withNoArgs()->andReturn($irhpPermitStock);
        $irhpPermitStock->expects('getAllocationMode')->withNoArgs()
            ->andReturn(IrhpPermitStock::ALLOCATION_MODE_CANDIDATE_PERMITS);
        $this->repoMap['IrhpApplication']->shouldReceive('refresh')
            ->with($irhpApplication)
            ->once()
            ->globally()
            ->ordered()
            ->andReturnNull();
        $irhpApplication->shouldReceive('proceedToValid')
            ->with($this->refData[IrhpInterface::STATUS_VALID])
            ->once()
            ->globally()
            ->ordered()
            ->andReturnNull();
        $this->repoMap['IrhpApplication']->shouldReceive('save')
            ->with($irhpApplication)
            ->once()
            ->globally()
            ->ordered()
            ->andReturnNull();

        $this->repoMap['IrhpApplication']->expects('fetchById')
            ->with($this->irhpApplicationId)
            ->andReturn($irhpApplication);

        $this->expectedSideEffect(
            AllocateCandidatePermits::class,
            ['id' => $irhpPermitApplication1Id],
            new Result()
        );

        $this->expectedEmailQueueSideEffect(
            SendEcmtApsgIssued::class,
            ['id' => $this->irhpApplicationId],
            $this->irhpApplicationId,
            new Result()
        );

        $result = $this->sut->handleCommand($this->command);

        $this->assertSame(
            $this->irhpApplicationId,
            $result->getId('irhpApplication')
        );
    }

    public function testHandleCommandUnknownAllocationMode(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Unknown allocation mode: unknown-allocation-mode');

        $irhpPermitApplication1Id = 57;
        $irhpPermitApplication1 = m::mock(IrhpPermitApplication::class);

        $irhpPermitApplications = new ArrayCollection([$irhpPermitApplication1]);

        $irhpApplication = m::mock(IrhpApplication::class);
        $irhpApplication->expects('getIrhpPermitApplications')->withNoArgs()
            ->andReturn($irhpPermitApplications);
        $irhpPermitWindow = m::mock(IrhpPermitWindow::class);
        $irhpPermitApplication1->expects('getIrhpPermitWindow')->withNoArgs()->andReturn($irhpPermitWindow);
        $irhpPermitStock = m::mock();
        $irhpPermitWindow->expects('getIrhpPermitStock')->withNoArgs()->andReturn($irhpPermitStock);
        $irhpPermitStock->expects('getAllocationMode')->withNoArgs()
            ->andReturn('unknown-allocation-mode');
        $this->repoMap['IrhpApplication']->shouldReceive('refresh')
            ->with($irhpApplication)
            ->once()
            ->andReturnNull();

        $this->repoMap['IrhpApplication']->expects('fetchById')
            ->with($this->irhpApplicationId)
            ->andReturn($irhpApplication);

        $this->sut->handleCommand($this->command);
    }
}
