<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Service\Lva\Application;

use Doctrine\Common\Collections\ArrayCollection;
use Dvsa\Olcs\Api\Entity\Application\Application as ApplicationEntity;
use Dvsa\Olcs\Api\Entity\Application\ApplicationTracking;
use Dvsa\Olcs\Api\Entity\Fee\Fee;
use Dvsa\Olcs\Api\Entity\System\RefData;
use Dvsa\Olcs\Api\Service\Lva\Application\GrantValidationService;
use Mockery as m;
use PHPUnit\Framework\Attributes\DataProvider;
use Psr\Container\ContainerInterface;

/**
 * GrantValidationServiceTest
 *
 * @author Mat Evans <mat.evans@valtech.co.uk>
 */
final class GrantValidationServiceTest extends \Mockery\Adapter\Phpunit\MockeryTestCase
{
    public $sectionAccessService;
    protected $sut;

    /**
     * Setup the helper
     */
    #[\Override]
    public function setUp(): void
    {
        $this->sectionAccessService = m::mock();

        $sm = m::mock(ContainerInterface::class);
        $sm->shouldReceive('get')->with('SectionAccessService')->once()->andReturn($this->sectionAccessService);

        $this->sut = new GrantValidationService()->__invoke($sm, GrantValidationService::class);
    }

    public function testHandleQueryNewApp(): void
    {
        $sections = [

        ];

        $expectedMessages = [
            'application-grant-error-tracking' => 'application-grant-error-tracking',
            'application-grant-error-sections' => [
                'foo' => 'bar'
            ],
            'application-grant-error-fees' => 'application-grant-error-fees',
            'application-grant-error-enforcement-area' => 'application-grant-error-enforcement-area'
        ];

        /** @var Fee $fee1 */
        $fee1 = m::mock(Fee::class)->makePartial();
        $fee1->shouldReceive('getFeeType->getFeeType->getId')
            ->andReturn(RefData::FEE_TYPE_VAR);
        $fee1->expects('getFeeStatus')->withNoArgs()
            ->andReturn(new RefData(Fee::STATUS_OUTSTANDING));

        /** @var Fee $fee2 */
        $fee2 = m::mock(Fee::class)->makePartial();
        $fee2->shouldReceive('getFeeType->getFeeType->getId')
            ->andReturn(RefData::FEE_TYPE_GRANT);
        $fee2->expects('getFeeStatus')->withNoArgs()
            ->andReturn(new RefData(Fee::STATUS_OUTSTANDING));

        $fees = new ArrayCollection();
        $fees->add($fee1);
        $fees->add($fee2);

        /** @var ApplicationEntity $application */
        $application = m::mock(ApplicationEntity::class)->makePartial();
        $application->setIsVariation(false);
        $application->shouldReceive('getApplicationTracking->isValid')
            ->with($sections)
            ->andReturn(false);

        $application->shouldReceive('getApplicationCompletion->isComplete')
            ->andReturn(false);

        $application->shouldReceive('getApplicationCompletion->getIncompleteSections')
            ->andReturn(['foo' => 'bar']);

        $application->expects('getFees')->withNoArgs()
            ->andReturn($fees);

        $application->shouldReceive('getLicence->getEnforcementArea')
            ->andReturn(null);

        $application->expects('isGoods')->withNoArgs()
            ->andReturn(true);

        $application->expects('getS4s')->withNoArgs()->andReturn(new \Doctrine\Common\Collections\ArrayCollection());
        $application->expects('getOverrideOoo')->withNoArgs()->andReturn('Y');

        $this->sectionAccessService->expects('getAccessibleSections')
            ->with($application)
            ->andReturn($sections);

        $result = $this->sut->validate($application);

        $this->assertEquals($expectedMessages, $result);
    }

    public function testHandleQueryNewAppSr(): void
    {
        $sections = [

        ];

        $expectedMessages = [
            'application-grant-error-tracking' => 'application-grant-error-tracking',
            'application-grant-error-sections' => [
                'foo' => 'bar'
            ],
            'application-grant-error-fees' => 'application-grant-error-fees',
            'application-grant-error-enforcement-area' => 'application-grant-error-enforcement-area'
        ];

        /** @var Fee $fee1 */
        $fee1 = m::mock(Fee::class)->makePartial();
        $fee1->shouldReceive('getFeeType->getFeeType->getId')
            ->andReturn(RefData::FEE_TYPE_VAR);
        $fee1->expects('getFeeStatus')->withNoArgs()
            ->andReturn(new RefData(Fee::STATUS_OUTSTANDING));

        /** @var Fee $fee2 */
        $fee2 = m::mock(Fee::class)->makePartial();
        $fee2->shouldReceive('getFeeType->getFeeType->getId')
            ->andReturn(RefData::FEE_TYPE_GRANT);
        $fee2->expects('getFeeStatus')->withNoArgs()
            ->andReturn(new RefData(Fee::STATUS_OUTSTANDING));

        $fees = new ArrayCollection();
        $fees->add($fee1);
        $fees->add($fee2);

        /** @var ApplicationEntity $application */
        $application = m::mock(ApplicationEntity::class)->makePartial();
        $application->setIsVariation(false);
        $application->shouldReceive('getApplicationTracking->isValid')
            ->with($sections)
            ->andReturn(false);

        $application->shouldReceive('getApplicationCompletion->isComplete')
            ->andReturn(false);

        $application->shouldReceive('getApplicationCompletion->getIncompleteSections')
            ->andReturn(['foo' => 'bar']);

        $application->expects('getFees')->withNoArgs()
            ->andReturn($fees);

        $application->shouldReceive('getLicence->getEnforcementArea')
            ->andReturn(null);

        $application->expects('isGoods')->withNoArgs()
            ->andReturn(true)
            ->shouldReceive('isSpecialRestricted')->withNoArgs()->once()
            ->andReturn(true);

        $application->expects('getS4s')->withNoArgs()->andReturn(new \Doctrine\Common\Collections\ArrayCollection());
        $application->expects('getOverrideOoo')->withNoArgs()->andReturn('Y');

        $this->sectionAccessService->expects('getAccessibleSections')
            ->with($application)
            ->andReturn($sections);

        $result = $this->sut->validate($application);
        $this->assertEquals($expectedMessages, $result);
    }

    public function testHandleQueryNewAppCanGrant(): void
    {
        $sections = [

        ];

        $fees = new ArrayCollection();

        /** @var ApplicationEntity $application */
        $application = m::mock(ApplicationEntity::class)->makePartial();
        $application->setIsVariation(false);
        $application->shouldReceive('getApplicationTracking->isValid')
            ->with($sections)
            ->andReturn(true);

        $application->shouldReceive('getApplicationCompletion->isComplete')
            ->andReturn(true);

        $application->expects('getFees')->withNoArgs()
            ->andReturn($fees);

        $application->shouldReceive('getLicence->getEnforcementArea')
            ->andReturn(['foo']);

        $application->expects('isGoods')->withNoArgs()
            ->andReturn(false)
            ->shouldReceive('isSpecialRestricted')->withNoArgs()->twice()
            ->andReturn(true);

        $application->expects('getS4s')->withNoArgs()->andReturn(new \Doctrine\Common\Collections\ArrayCollection());
        $application->expects('getOverrideOoo')->withNoArgs()->andReturn('Y');

        $this->sectionAccessService->expects('getAccessibleSections')
            ->with($application)
            ->andReturn($sections);

        $result = $this->sut->validate($application);
        $this->assertEquals([], $result);
    }

    public function testHandleQueryVariation(): void
    {
        $sections = [

        ];

        $expectedMessages = [
            'application-grant-error-tracking' => 'application-grant-error-tracking',
            'variation-grant-error-no-change' => 'variation-grant-error-no-change',
            'application-grant-error-fees' => 'application-grant-error-fees'
        ];

        /** @var Fee $fee1 */
        $fee1 = m::mock(Fee::class)->makePartial();
        $fee1->shouldReceive('getFeeType->getFeeType->getId')
            ->andReturn(RefData::FEE_TYPE_VAR);
        $fee1->expects('getFeeStatus')->withNoArgs()
            ->andReturn(new RefData(Fee::STATUS_OUTSTANDING));

        /** @var Fee $fee2 */
        $fee2 = m::mock(Fee::class)->makePartial();
        $fee2->shouldReceive('getFeeType->getFeeType->getId')
            ->andReturn(RefData::FEE_TYPE_GRANT);
        $fee2->expects('getFeeStatus')->withNoArgs()
            ->andReturn(new RefData(Fee::STATUS_OUTSTANDING));

        $fees = new ArrayCollection();
        $fees->add($fee1);
        $fees->add($fee2);

        /** @var ApplicationEntity $application */
        $application = m::mock(ApplicationEntity::class)->makePartial();
        $application->setIsVariation(true);
        $application->shouldReceive('getApplicationTracking->isValid')
            ->with($sections)
            ->andReturn(false);

        $application->expects('hasVariationChanges')->withNoArgs()
            ->andReturn(false);

        $application->expects('getFees')->withNoArgs()
            ->andReturn($fees);

        $application->expects('getS4s')->withNoArgs()->andReturn(new \Doctrine\Common\Collections\ArrayCollection());
        $application->expects('getOverrideOoo')->withNoArgs()->andReturn('Y');

        $this->sectionAccessService->expects('getAccessibleSections')
            ->with($application)
            ->andReturn($sections);

        $result = $this->sut->validate($application);

        $this->assertEquals($expectedMessages, $result);
    }

    public function testHandleQueryVariationAlt(): void
    {
        $sections = [

        ];

        $expectedMessages = [
            'application-grant-error-tracking' => 'application-grant-error-tracking',
            'variation-grant-error-sections' => ['foo' => 'bar'],
            'application-grant-error-fees' => 'application-grant-error-fees'
        ];

        /** @var Fee $fee1 */
        $fee1 = m::mock(Fee::class)->makePartial();
        $fee1->shouldReceive('getFeeType->getFeeType->getId')
            ->andReturn(RefData::FEE_TYPE_VAR);
        $fee1->expects('getFeeStatus')->withNoArgs()
            ->andReturn(new RefData(Fee::STATUS_OUTSTANDING));

        /** @var Fee $fee2 */
        $fee2 = m::mock(Fee::class)->makePartial();
        $fee2->shouldReceive('getFeeType->getFeeType->getId')
            ->andReturn(RefData::FEE_TYPE_GRANT);
        $fee2->expects('getFeeStatus')->withNoArgs()
            ->andReturn(new RefData(Fee::STATUS_OUTSTANDING));

        $fees = new ArrayCollection();
        $fees->add($fee1);
        $fees->add($fee2);

        /** @var ApplicationEntity $application */
        $application = m::mock(ApplicationEntity::class)->makePartial();
        $application->setIsVariation(true);
        $application->shouldReceive('getApplicationTracking->isValid')
            ->with($sections)
            ->andReturn(false);

        $application->expects('hasVariationChanges')->withNoArgs()
            ->andReturn(true);

        $application->expects('getSectionsRequiringAttention')->withNoArgs()
            ->andReturn(['foo' => 'bar']);

        $application->expects('getFees')->withNoArgs()
            ->andReturn($fees);

        $application->expects('getS4s')->withNoArgs()->andReturn(new \Doctrine\Common\Collections\ArrayCollection());
        $application->expects('getOverrideOoo')->withNoArgs()->andReturn('Y');

        $this->sectionAccessService->expects('getAccessibleSections')
            ->with($application)
            ->andReturn($sections);

        $result = $this->sut->validate($application);

        $this->assertEquals($expectedMessages, $result);
    }

    public function testHandleCommandS4Validation(): void
    {
        $s4 = m::mock(\Dvsa\Olcs\Api\Entity\Application\S4::class)->makePartial();

        /* @var $application ApplicationEntity */
        $application = m::mock(ApplicationEntity::class)->makePartial();
        $application->setId(111);
        $application->setS4s(new \Doctrine\Common\Collections\ArrayCollection());
        $application->addS4s($s4);
        $application->expects('getOverrideOoo')->withNoArgs()->andReturn('Y');
        $application->shouldReceive('getApplicationTracking->isValid')->andReturn(true);
        $application->shouldReceive('getApplicationCompletion->isComplete')->andReturn(false);
        $application->shouldReceive('getApplicationCompletion->getIncompleteSections')->andReturn(['foo' => 'bar']);
        $application->expects('getFees')->withNoArgs()->andReturn(new ArrayCollection());
        $application->shouldReceive('getLicence->getEnforcementArea')->andReturn(null);

        $this->sectionAccessService->expects('getAccessibleSections')->andReturn([]);

        $result = $this->sut->validate($application);

        $this->assertArrayHasKey('APP-GRA-S4-EMPTY', $result);
        $this->assertArrayNotHasKey('APP-GRA-OOOD-UNKNOWN', $result);
        $this->assertArrayNotHasKey('APP-GRA-OORD-UNKNOWN', $result);
    }

    public function testHandleCommandOppositionUnknown(): void
    {
        /** @var ApplicationEntity $application */
        $application = m::mock(ApplicationEntity::class)->makePartial();
        $application->setId(111);
        $application->expects('getS4s')->withNoArgs()->andReturn(new \Doctrine\Common\Collections\ArrayCollection());
        $application->expects('getOutOfOppositionDate')->withNoArgs()->andReturn(ApplicationEntity::UNKNOWN);
        $application->expects('getOutOfRepresentationDate')->withNoArgs()->andReturn(ApplicationEntity::UNKNOWN);

        $application->shouldReceive('getApplicationTracking->isValid')->andReturn(true);
        $application->shouldReceive('getApplicationCompletion->isComplete')->andReturn(false);
        $application->shouldReceive('getApplicationCompletion->getIncompleteSections')->andReturn(['foo' => 'bar']);
        $application->expects('getFees')->withNoArgs()->andReturn(new ArrayCollection());
        $application->shouldReceive('getLicence->getEnforcementArea')->andReturn(null);

        $this->sectionAccessService->expects('getAccessibleSections')->andReturn([]);

        $result = $this->sut->validate($application);

        $this->assertArrayNotHasKey('APP-GRA-S4-EMPTY', $result);
        $this->assertArrayHasKey('APP-GRA-OOOD-UNKNOWN', $result);
        $this->assertArrayHasKey('APP-GRA-OORD-UNKNOWN', $result);
    }

    public function testHandleCommandOppositionNotPassed(): void
    {
        /** @var ApplicationEntity $application */
        $application = m::mock(ApplicationEntity::class)->makePartial();
        $application->setId(111);
        $application->expects('getS4s')->withNoArgs()->andReturn(new \Doctrine\Common\Collections\ArrayCollection());
        $application->expects('getOutOfOppositionDate')->withNoArgs()->andReturn(new \DateTime('2093-12-02'));
        $application->expects('getOutOfRepresentationDate')->withNoArgs()->andReturn(new \DateTime('2056-03-23'));

        $application->shouldReceive('getApplicationTracking->isValid')->andReturn(true);
        $application->shouldReceive('getApplicationCompletion->isComplete')->andReturn(false);
        $application->shouldReceive('getApplicationCompletion->getIncompleteSections')->andReturn(['foo' => 'bar']);
        $application->expects('getFees')->withNoArgs()->andReturn(new ArrayCollection());
        $application->shouldReceive('getLicence->getEnforcementArea')->andReturn(null);

        $this->sectionAccessService->expects('getAccessibleSections')->andReturn([]);

        $result = $this->sut->validate($application);

        $this->assertArrayNotHasKey('APP-GRA-S4-EMPTY', $result);
        $this->assertArrayHasKey('APP-GRA-OOOD-NOT-PASSED', $result);
        $this->assertArrayHasKey('APP-GRA-OORD-NOT-PASSED', $result);
    }

    /**
     * Sections with no application_tracking status (such as the read-only
     * financial evidence assessment page) must not reach ApplicationTracking::isValid(),
     * which builds a status getter per section name and would otherwise call an
     * undefined method. A real tracking entity is used so the getter-building path runs.
     */
    #[DataProvider('untrackedSectionProvider')]
    public function testUntrackedSectionsAreExcludedFromTrackingValidation(bool $isVariation): void
    {
        $sections = [
            'financial_evidence' => [],
            'financial_evidence_assessment' => [],
        ];

        /** @var ApplicationEntity $application */
        $application = m::mock(ApplicationEntity::class)->makePartial();
        $application->setIsVariation($isVariation);

        // Every tracked section is accepted, so isValid() reaches the untracked section.
        $tracking = new ApplicationTracking($application);
        $tracking->setFinancialEvidenceStatus(ApplicationTracking::STATUS_ACCEPTED);

        $application->expects('getApplicationTracking')->withNoArgs()->andReturn($tracking);
        $application->expects('getS4s')->withNoArgs()->andReturn(new ArrayCollection());
        $application->expects('getOverrideOoo')->withNoArgs()->andReturn('Y');
        $application->expects('getFees')->withNoArgs()->andReturn(new ArrayCollection());
        $application->shouldReceive('getApplicationCompletion->isComplete')->andReturn(true);
        $application->shouldReceive('isGoods')->withNoArgs()->andReturn(true);
        $application->shouldReceive('getLicence->getEnforcementArea')->andReturn(['foo']);
        $application->shouldReceive('hasVariationChanges')->withNoArgs()->andReturn(true);
        $application->shouldReceive('getSectionsRequiringAttention')->withNoArgs()->andReturn([]);

        $this->sectionAccessService->expects('getAccessibleSections')
            ->with($application)
            ->andReturn($sections);

        $result = $this->sut->validate($application);

        $this->assertArrayNotHasKey('application-grant-error-tracking', $result);
        $this->assertEquals([], $result);
    }

    public static function untrackedSectionProvider(): array
    {
        return [
            'new application' => [false],
            'variation' => [true],
        ];
    }
}
