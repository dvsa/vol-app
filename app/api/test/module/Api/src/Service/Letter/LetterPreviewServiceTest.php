<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Service\Letter;

use Dvsa\Olcs\Api\Entity\Application\Application;
use Dvsa\Olcs\Api\Entity\ContactDetails\ContactDetails;
use Dvsa\Olcs\Api\Entity\Letter\LetterInstance;
use Dvsa\Olcs\Api\Entity\Letter\LetterInstanceIssue;
use Dvsa\Olcs\Api\Entity\Letter\LetterInstanceSection;
use Dvsa\Olcs\Api\Entity\Letter\LetterInstanceTodo;
use Dvsa\Olcs\Api\Entity\Letter\LetterIssueTodo;
use Dvsa\Olcs\Api\Entity\Letter\LetterTodo;
use Dvsa\Olcs\Api\Entity\Letter\LetterTodoVersion;
use Dvsa\Olcs\Api\Entity\Letter\LetterIssueType;
use Dvsa\Olcs\Api\Entity\Letter\LetterIssueVersion;
use Dvsa\Olcs\Api\Entity\Letter\LetterSection;
use Dvsa\Olcs\Api\Entity\Letter\LetterSectionVersion;
use Dvsa\Olcs\Api\Entity\Letter\MasterTemplate;
use Dvsa\Olcs\Api\Entity\Licence\Licence;
use Dvsa\Olcs\Api\Entity\Organisation\Organisation;
use Dvsa\Olcs\Api\Entity\Person\Person;
use Dvsa\Olcs\Api\Entity\User\User;
use Dvsa\Olcs\Api\Service\Letter\LetterPreviewService;
use Dvsa\Olcs\Api\Service\Letter\SectionRenderer\SectionRendererInterface;
use Dvsa\Olcs\Api\Service\Letter\SectionRenderer\SectionRendererPluginManager;
use Dvsa\Olcs\Api\Service\Letter\VolGrabContextBuilder;
use Dvsa\Olcs\Api\Service\Letter\VolGrabReplacementService;
use Doctrine\Common\Collections\ArrayCollection;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Dvsa\Olcs\Api\Domain\Repository\DocTemplate;

#[\PHPUnit\Framework\Attributes\CoversClass(\Dvsa\Olcs\Api\Service\Letter\LetterPreviewService::class)]
final class LetterPreviewServiceTest extends MockeryTestCase
{
    private LetterPreviewService $sut;
    private m\MockInterface|SectionRendererPluginManager $mockRendererManager;
    private m\MockInterface $mockContentStore;
    private m\MockInterface $mockDocTemplateRepo;
    private m\MockInterface|VolGrabReplacementService $mockVolGrabReplacementService;

    #[\Override]
    public function setUp(): void
    {
        $this->mockRendererManager = m::mock(SectionRendererPluginManager::class);
        $this->mockContentStore = m::mock();
        $this->mockDocTemplateRepo = m::mock(DocTemplate::class);
        $this->mockVolGrabReplacementService = m::mock(VolGrabReplacementService::class);

        // Default: logo lookup returns empty (no logo found)
        $this->mockDocTemplateRepo->shouldReceive('fetchByTemplateSlug')
            ->with('otclogo-letters')
            ->andReturn(null)
            ->byDefault();

        $this->mockVolGrabReplacementService->shouldReceive('replaceGrabsInHtml')
            ->withAnyArgs()
            ->andReturnUsing(fn(string $html, array $context) => $html)
            ->byDefault();

        $mockAppendixRenderer = m::mock(SectionRendererInterface::class);
        $mockAppendixRenderer->shouldReceive('render')
            ->withAnyArgs()
            ->andReturn('')
            ->byDefault();

        $this->mockRendererManager->shouldReceive('get')
            ->with('appendix')
            ->andReturn($mockAppendixRenderer)
            ->byDefault();

        $this->sut = new LetterPreviewService(
            $this->mockRendererManager,
            $this->mockContentStore,
            $this->mockDocTemplateRepo,
            $this->mockVolGrabReplacementService,
            new VolGrabContextBuilder()
        );
    }

    public function testRenderPreviewWithoutTemplate(): void
    {
        $mockSectionRenderer = m::mock(SectionRendererInterface::class);
        $mockSectionRenderer->expects('render')
            ->withAnyArgs()
            ->andReturn('<div class="section">Section content</div>');

        $mockIssueRenderer = m::mock(SectionRendererInterface::class);
        $mockIssueRenderer->expects('render')
            ->withAnyArgs()
            ->andReturn('<div class="issue">Issue content</div>');

        $this->mockRendererManager->expects('get')
            ->with('content-section')
            ->andReturn($mockSectionRenderer);
        $this->mockRendererManager->expects('get')
            ->with('issue')
            ->andReturn($mockIssueRenderer);

        $mockSection = $this->createMockSection();
        $mockIssue = $this->createMockIssue('Test Issue Type', 'Issue Type Description', 1);

        $mockLetterInstance = m::mock(LetterInstance::class);
        $mockLetterInstance->expects('getLetterInstanceSections')->withNoArgs()
            ->andReturn(new ArrayCollection([$mockSection]));
        $mockLetterInstance->expects('getLetterInstanceTodos')->withNoArgs()->andReturn(new ArrayCollection());
        $mockLetterInstance->expects('getLetterInstanceIssues')->withNoArgs()
            ->andReturn(new ArrayCollection([$mockIssue]));
        $mockLetterInstance->expects('getIssuesInLetterOrder')->withNoArgs()->andReturn([$mockIssue]);
        $mockLetterInstance->shouldReceive('getLicence')->withNoArgs()->times(8)->andReturn(null);
        $mockLetterInstance->shouldReceive('getApplication')->withNoArgs()->times(4)->andReturn(null);
        $mockLetterInstance->shouldReceive('getCreatedBy')->withNoArgs()->times(4)->andReturn(null);
        $mockLetterInstance->shouldReceive('getCase')->withNoArgs()->times(4)->andReturn(null);
        $mockLetterInstance->shouldReceive('getBusReg')->withNoArgs()->times(4)->andReturn(null);
        $mockLetterInstance->shouldReceive('getTransportManager')->withNoArgs()->times(4)->andReturn(null);
        $mockLetterInstance->shouldReceive('getOrganisation')->withNoArgs()->times(4)->andReturn(null);
        $mockLetterInstance->expects('getLetterInstanceAppendices')->withNoArgs()
            ->andReturn(new ArrayCollection());

        $result = $this->sut->renderPreview($mockLetterInstance, null);

        $this->assertStringContainsString('<div class="letter-content">', $result);
        $this->assertStringContainsString('<div class="sections">', $result);
        $this->assertStringContainsString('Section content', $result);
        // Issues are rendered inline via assembly fallback (no __ISSUES__ meta-section)
        $this->assertStringContainsString('Issue content', $result);
    }

    public function testRenderPreviewWithTemplate(): void
    {
        $mockSectionRenderer = m::mock(SectionRendererInterface::class);
        $mockSectionRenderer->expects('render')
            ->withAnyArgs()
            ->andReturn('<p>Section HTML</p>');

        $mockIssueRenderer = m::mock(SectionRendererInterface::class);
        $mockIssueRenderer->expects('render')
            ->withAnyArgs()
            ->andReturn('<div class="issue">Issue HTML</div>');

        $this->mockRendererManager->expects('get')
            ->with('content-section')
            ->andReturn($mockSectionRenderer);
        $this->mockRendererManager->expects('get')
            ->with('issue')
            ->andReturn($mockIssueRenderer);

        $mockSection = $this->createMockSection();
        $mockIssue = $this->createMockIssue('Adverts', 'Advert issues', 1);

        $mockLetterInstance = m::mock(LetterInstance::class);
        $mockLetterInstance->expects('getLetterInstanceSections')->withNoArgs()
            ->andReturn(new ArrayCollection([$mockSection]));
        $mockLetterInstance->expects('getLetterInstanceTodos')->withNoArgs()->andReturn(new ArrayCollection());
        $mockLetterInstance->expects('getLetterInstanceIssues')->withNoArgs()
            ->andReturn(new ArrayCollection([$mockIssue]));
        $mockLetterInstance->expects('getIssuesInLetterOrder')->withNoArgs()->andReturn([$mockIssue]);
        $mockLetterInstance->expects('getReference')->withNoArgs()
            ->andReturn('VOL/LET/12345');
        $mockLetterInstance->shouldReceive('getCreatedOn')->with(true)->andReturn(null)->byDefault();
        $mockLetterInstance->shouldReceive('getCreatedBy')->withNoArgs()->times(5)
            ->andReturn(null);
        $mockLetterInstance->shouldReceive('getApplication')->withNoArgs()->times(5)
            ->andReturn(null);
        $mockLetterInstance->shouldReceive('getLicence')->withNoArgs()->times(10)
            ->andReturn(null);
        $mockLetterInstance->shouldReceive('getOrganisation')->withNoArgs()->times(5)
            ->andReturn(null);
        $mockLetterInstance->shouldReceive('getCase')->withNoArgs()->times(4)
            ->andReturn(null);
        $mockLetterInstance->shouldReceive('getBusReg')->withNoArgs()->times(4)
            ->andReturn(null);
        $mockLetterInstance->shouldReceive('getTransportManager')->withNoArgs()->times(4)->andReturn(null);
        $mockLetterInstance->expects('getLetterInstanceAppendices')->withNoArgs()
            ->andReturn(new ArrayCollection());

        $templateContent = '<html>{{LETTER_REFERENCE}} {{SECTIONS_CONTENT}} {{ISSUES_CONTENT}}</html>';
        $mockTemplate = m::mock(MasterTemplate::class);
        $mockTemplate->shouldReceive('getHeaderLeftContent')->withNoArgs()->andReturn(null)->byDefault();
        $mockTemplate->shouldReceive('getHeaderRightContent')->withNoArgs()->andReturn(null)->byDefault();
        $mockTemplate->shouldReceive('getSignoffContent')->withNoArgs()->andReturn(null)->byDefault();
        $mockTemplate->shouldReceive('getFooterContent')->withNoArgs()->andReturn(null)->byDefault();
        $mockTemplate->expects('getTemplateContent')->withNoArgs()
            ->andReturn($templateContent);

        $result = $this->sut->renderPreview($mockLetterInstance, $mockTemplate);

        $this->assertStringContainsString('VOL/LET/12345', $result);
        $this->assertStringContainsString('<p>Section HTML</p>', $result);
        $this->assertStringContainsString('Advert issues', $result);
    }

    public function testBuildCaseworkerNameWithUser(): void
    {
        $mockSectionRenderer = m::mock(SectionRendererInterface::class);
        $mockIssueRenderer = m::mock(SectionRendererInterface::class);

        $this->mockRendererManager->expects('get')
            ->with('content-section')
            ->andReturn($mockSectionRenderer);

        $mockPerson = m::mock(Person::class);
        $mockPerson->expects('getForename')->withNoArgs()->andReturn('John');
        $mockPerson->expects('getFamilyName')->withNoArgs()->andReturn('Smith');

        $mockContactDetails = m::mock(ContactDetails::class);
        $mockContactDetails->expects('getPerson')->withNoArgs()->andReturn($mockPerson);

        $mockUser = m::mock(User::class);
        $mockUser->expects('getContactDetails')->withNoArgs()->andReturn($mockContactDetails);
        $mockUser->shouldReceive('getId')->withNoArgs()->times(3)->andReturn(1);

        $mockLetterInstance = m::mock(LetterInstance::class);
        $mockLetterInstance->expects('getLetterInstanceSections')->withNoArgs()
            ->andReturn(new ArrayCollection());
        $mockLetterInstance->expects('getLetterInstanceIssues')->withNoArgs()
            ->andReturn(new ArrayCollection());
        $mockLetterInstance->expects('getReference')->withNoArgs()
            ->andReturn('REF123');
        $mockLetterInstance->shouldReceive('getCreatedOn')->with(true)->andReturn(null)->byDefault();
        $mockLetterInstance->shouldReceive('getCreatedBy')->withNoArgs()->times(4)
            ->andReturn($mockUser);
        $mockLetterInstance->shouldReceive('getApplication')->withNoArgs()->times(4)
            ->andReturn(null);
        $mockLetterInstance->shouldReceive('getLicence')->withNoArgs()->times(8)
            ->andReturn(null);
        $mockLetterInstance->shouldReceive('getOrganisation')->withNoArgs()->times(4)
            ->andReturn(null);
        $mockLetterInstance->shouldReceive('getCase')->withNoArgs()->times(3)
            ->andReturn(null);
        $mockLetterInstance->shouldReceive('getBusReg')->withNoArgs()->times(3)
            ->andReturn(null);
        $mockLetterInstance->shouldReceive('getTransportManager')->withNoArgs()->times(3)->andReturn(null);
        $mockLetterInstance->expects('getLetterInstanceAppendices')->withNoArgs()
            ->andReturn(new ArrayCollection());

        $templateContent = '{{CASEWORKER_NAME}}';
        $mockTemplate = m::mock(MasterTemplate::class);
        $mockTemplate->shouldReceive('getHeaderLeftContent')->withNoArgs()->andReturn(null)->byDefault();
        $mockTemplate->shouldReceive('getHeaderRightContent')->withNoArgs()->andReturn(null)->byDefault();
        $mockTemplate->shouldReceive('getSignoffContent')->withNoArgs()->andReturn(null)->byDefault();
        $mockTemplate->shouldReceive('getFooterContent')->withNoArgs()->andReturn(null)->byDefault();
        $mockTemplate->expects('getTemplateContent')->withNoArgs()
            ->andReturn($templateContent);

        $result = $this->sut->renderPreview($mockLetterInstance, $mockTemplate);

        $this->assertSame('John Smith', $result);
    }

    public function testBuildCaseworkerNameFallback(): void
    {
        $mockSectionRenderer = m::mock(SectionRendererInterface::class);
        $mockIssueRenderer = m::mock(SectionRendererInterface::class);

        $this->mockRendererManager->expects('get')
            ->with('content-section')
            ->andReturn($mockSectionRenderer);

        $mockLetterInstance = m::mock(LetterInstance::class);
        $mockLetterInstance->expects('getLetterInstanceSections')->withNoArgs()
            ->andReturn(new ArrayCollection());
        $mockLetterInstance->expects('getLetterInstanceIssues')->withNoArgs()
            ->andReturn(new ArrayCollection());
        $mockLetterInstance->expects('getReference')->withNoArgs()
            ->andReturn('REF123');
        $mockLetterInstance->shouldReceive('getCreatedOn')->with(true)->andReturn(null)->byDefault();
        $mockLetterInstance->shouldReceive('getCreatedBy')->withNoArgs()->times(4)
            ->andReturn(null);
        $mockLetterInstance->shouldReceive('getApplication')->withNoArgs()->times(4)
            ->andReturn(null);
        $mockLetterInstance->shouldReceive('getLicence')->withNoArgs()->times(8)
            ->andReturn(null);
        $mockLetterInstance->shouldReceive('getOrganisation')->withNoArgs()->times(4)
            ->andReturn(null);
        $mockLetterInstance->shouldReceive('getCase')->withNoArgs()->times(3)
            ->andReturn(null);
        $mockLetterInstance->shouldReceive('getBusReg')->withNoArgs()->times(3)
            ->andReturn(null);
        $mockLetterInstance->shouldReceive('getTransportManager')->withNoArgs()->times(3)->andReturn(null);
        $mockLetterInstance->expects('getLetterInstanceAppendices')->withNoArgs()
            ->andReturn(new ArrayCollection());

        $templateContent = '{{CASEWORKER_NAME}}';
        $mockTemplate = m::mock(MasterTemplate::class);
        $mockTemplate->shouldReceive('getHeaderLeftContent')->withNoArgs()->andReturn(null)->byDefault();
        $mockTemplate->shouldReceive('getHeaderRightContent')->withNoArgs()->andReturn(null)->byDefault();
        $mockTemplate->shouldReceive('getSignoffContent')->withNoArgs()->andReturn(null)->byDefault();
        $mockTemplate->shouldReceive('getFooterContent')->withNoArgs()->andReturn(null)->byDefault();
        $mockTemplate->expects('getTemplateContent')->withNoArgs()
            ->andReturn($templateContent);

        $result = $this->sut->renderPreview($mockLetterInstance, $mockTemplate);

        $this->assertSame('Caseworker', $result);
    }

    public function testBuildEntityReferenceWithApplication(): void
    {
        $mockSectionRenderer = m::mock(SectionRendererInterface::class);
        $mockIssueRenderer = m::mock(SectionRendererInterface::class);

        $this->mockRendererManager->expects('get')
            ->with('content-section')
            ->andReturn($mockSectionRenderer);

        $mockApplication = m::mock(Application::class);
        $mockApplication->shouldReceive('getId')->withNoArgs()->times(4)->andReturn(12345);

        $mockLetterInstance = m::mock(LetterInstance::class);
        $mockLetterInstance->expects('getLetterInstanceSections')->withNoArgs()
            ->andReturn(new ArrayCollection());
        $mockLetterInstance->expects('getLetterInstanceIssues')->withNoArgs()
            ->andReturn(new ArrayCollection());
        $mockLetterInstance->expects('getReference')->withNoArgs()
            ->andReturn('REF123');
        $mockLetterInstance->shouldReceive('getCreatedOn')->with(true)->andReturn(null)->byDefault();
        $mockLetterInstance->shouldReceive('getCreatedBy')->withNoArgs()->times(4)
            ->andReturn(null);
        $mockLetterInstance->shouldReceive('getApplication')->withNoArgs()->times(4)
            ->andReturn($mockApplication);
        $mockLetterInstance->shouldReceive('getLicence')->withNoArgs()->times(7)
            ->andReturn(null);
        $mockLetterInstance->shouldReceive('getOrganisation')->withNoArgs()->times(4)
            ->andReturn(null);
        $mockLetterInstance->shouldReceive('getCase')->withNoArgs()->times(3)
            ->andReturn(null);
        $mockLetterInstance->shouldReceive('getBusReg')->withNoArgs()->times(3)
            ->andReturn(null);
        $mockLetterInstance->shouldReceive('getTransportManager')->withNoArgs()->times(3)->andReturn(null);
        $mockLetterInstance->expects('getLetterInstanceAppendices')->withNoArgs()
            ->andReturn(new ArrayCollection());

        $templateContent = '{{ENTITY_REFERENCE}}';
        $mockTemplate = m::mock(MasterTemplate::class);
        $mockTemplate->shouldReceive('getHeaderLeftContent')->withNoArgs()->andReturn(null)->byDefault();
        $mockTemplate->shouldReceive('getHeaderRightContent')->withNoArgs()->andReturn(null)->byDefault();
        $mockTemplate->shouldReceive('getSignoffContent')->withNoArgs()->andReturn(null)->byDefault();
        $mockTemplate->shouldReceive('getFooterContent')->withNoArgs()->andReturn(null)->byDefault();
        $mockTemplate->expects('getTemplateContent')->withNoArgs()
            ->andReturn($templateContent);

        $result = $this->sut->renderPreview($mockLetterInstance, $mockTemplate);

        $this->assertSame('Application: 12345', $result);
    }

    public function testBuildEntityReferenceWithLicence(): void
    {
        $mockSectionRenderer = m::mock(SectionRendererInterface::class);
        $mockIssueRenderer = m::mock(SectionRendererInterface::class);

        $this->mockRendererManager->expects('get')
            ->with('content-section')
            ->andReturn($mockSectionRenderer);

        $mockOrganisation = m::mock(Organisation::class);
        $mockOrganisation->expects('getName')->withNoArgs()->andReturn('Test Org');

        $mockLicence = m::mock(Licence::class);
        $mockLicence->shouldReceive('isNi')->withNoArgs()->andReturn(false)->byDefault();
        $mockLicence->expects('getLicNo')->withNoArgs()->andReturn('OB1234567');
        $mockLicence->shouldReceive('getId')->withNoArgs()->times(3)->andReturn(999);
        $mockLicence->expects('getOrganisation')->withNoArgs()->andReturn($mockOrganisation);

        $mockLetterInstance = m::mock(LetterInstance::class);
        $mockLetterInstance->expects('getLetterInstanceSections')->withNoArgs()
            ->andReturn(new ArrayCollection());
        $mockLetterInstance->expects('getLetterInstanceIssues')->withNoArgs()
            ->andReturn(new ArrayCollection());
        $mockLetterInstance->expects('getReference')->withNoArgs()
            ->andReturn('REF123');
        $mockLetterInstance->shouldReceive('getCreatedOn')->with(true)->andReturn(null)->byDefault();
        $mockLetterInstance->shouldReceive('getCreatedBy')->withNoArgs()->times(4)
            ->andReturn(null);
        $mockLetterInstance->shouldReceive('getApplication')->withNoArgs()->times(4)
            ->andReturn(null);
        $mockLetterInstance->shouldReceive('getLicence')->withNoArgs()->times(8)
            ->andReturn($mockLicence);
        $mockLetterInstance->shouldReceive('getOrganisation')->withNoArgs()->times(4)
            ->andReturn(null);
        $mockLetterInstance->shouldReceive('getCase')->withNoArgs()->times(3)
            ->andReturn(null);
        $mockLetterInstance->shouldReceive('getBusReg')->withNoArgs()->times(3)
            ->andReturn(null);
        $mockLetterInstance->shouldReceive('getTransportManager')->withNoArgs()->times(3)->andReturn(null);
        $mockLetterInstance->expects('getLetterInstanceAppendices')->withNoArgs()
            ->andReturn(new ArrayCollection());

        $templateContent = '{{ENTITY_REFERENCE}}';
        $mockTemplate = m::mock(MasterTemplate::class);
        $mockTemplate->shouldReceive('getHeaderLeftContent')->withNoArgs()->andReturn(null)->byDefault();
        $mockTemplate->shouldReceive('getHeaderRightContent')->withNoArgs()->andReturn(null)->byDefault();
        $mockTemplate->shouldReceive('getSignoffContent')->withNoArgs()->andReturn(null)->byDefault();
        $mockTemplate->shouldReceive('getFooterContent')->withNoArgs()->andReturn(null)->byDefault();
        $mockTemplate->expects('getTemplateContent')->withNoArgs()
            ->andReturn($templateContent);

        $result = $this->sut->renderPreview($mockLetterInstance, $mockTemplate);

        $this->assertStringContainsString('Licence: OB1234567', $result);
    }

    public function testBuildSalutationWithOrganisation(): void
    {
        $mockSectionRenderer = m::mock(SectionRendererInterface::class);
        $mockIssueRenderer = m::mock(SectionRendererInterface::class);

        $this->mockRendererManager->expects('get')
            ->with('content-section')
            ->andReturn($mockSectionRenderer);

        $mockOrganisation = m::mock(Organisation::class);
        $mockOrganisation->expects('getName')->withNoArgs()->andReturn('ACME Transport Ltd');
        $mockOrganisation->shouldReceive('getId')->withNoArgs()->times(3)->andReturn(1);

        $mockLetterInstance = m::mock(LetterInstance::class);
        $mockLetterInstance->expects('getLetterInstanceSections')->withNoArgs()
            ->andReturn(new ArrayCollection());
        $mockLetterInstance->expects('getLetterInstanceIssues')->withNoArgs()
            ->andReturn(new ArrayCollection());
        $mockLetterInstance->expects('getReference')->withNoArgs()
            ->andReturn('REF123');
        $mockLetterInstance->shouldReceive('getCreatedOn')->with(true)->andReturn(null)->byDefault();
        $mockLetterInstance->shouldReceive('getCreatedBy')->withNoArgs()->times(4)
            ->andReturn(null);
        $mockLetterInstance->shouldReceive('getApplication')->withNoArgs()->times(4)
            ->andReturn(null);
        $mockLetterInstance->shouldReceive('getLicence')->withNoArgs()->times(7)
            ->andReturn(null);
        $mockLetterInstance->shouldReceive('getOrganisation')->withNoArgs()->times(4)
            ->andReturn($mockOrganisation);
        $mockLetterInstance->shouldReceive('getCase')->withNoArgs()->times(3)
            ->andReturn(null);
        $mockLetterInstance->shouldReceive('getBusReg')->withNoArgs()->times(3)
            ->andReturn(null);
        $mockLetterInstance->shouldReceive('getTransportManager')->withNoArgs()->times(3)->andReturn(null);
        $mockLetterInstance->expects('getLetterInstanceAppendices')->withNoArgs()
            ->andReturn(new ArrayCollection());

        $templateContent = '{{SALUTATION}}';
        $mockTemplate = m::mock(MasterTemplate::class);
        $mockTemplate->shouldReceive('getHeaderLeftContent')->withNoArgs()->andReturn(null)->byDefault();
        $mockTemplate->shouldReceive('getHeaderRightContent')->withNoArgs()->andReturn(null)->byDefault();
        $mockTemplate->shouldReceive('getSignoffContent')->withNoArgs()->andReturn(null)->byDefault();
        $mockTemplate->shouldReceive('getFooterContent')->withNoArgs()->andReturn(null)->byDefault();
        $mockTemplate->expects('getTemplateContent')->withNoArgs()
            ->andReturn($templateContent);

        $result = $this->sut->renderPreview($mockLetterInstance, $mockTemplate);

        $this->assertSame('<p>Dear ACME Transport Ltd,</p>', $result);
    }

    public function testBuildSalutationFromLicenceOrganisation(): void
    {
        $mockSectionRenderer = m::mock(SectionRendererInterface::class);
        $mockIssueRenderer = m::mock(SectionRendererInterface::class);

        $this->mockRendererManager->expects('get')
            ->with('content-section')
            ->andReturn($mockSectionRenderer);

        $mockOrganisation = m::mock(Organisation::class);
        $mockOrganisation->expects('getName')->withNoArgs()->andReturn('Licence Org Ltd');

        $mockLicence = m::mock(Licence::class);
        $mockLicence->shouldReceive('isNi')->withNoArgs()->andReturn(false)->byDefault();
        $mockLicence->expects('getLicNo')->withNoArgs()->andReturn('OB123');
        $mockLicence->shouldReceive('getId')->withNoArgs()->times(3)->andReturn(1);
        $mockLicence->expects('getOrganisation')->withNoArgs()->andReturn($mockOrganisation);

        $mockLetterInstance = m::mock(LetterInstance::class);
        $mockLetterInstance->expects('getLetterInstanceSections')->withNoArgs()
            ->andReturn(new ArrayCollection());
        $mockLetterInstance->expects('getLetterInstanceIssues')->withNoArgs()
            ->andReturn(new ArrayCollection());
        $mockLetterInstance->expects('getReference')->withNoArgs()
            ->andReturn('REF123');
        $mockLetterInstance->shouldReceive('getCreatedOn')->with(true)->andReturn(null)->byDefault();
        $mockLetterInstance->shouldReceive('getCreatedBy')->withNoArgs()->times(4)
            ->andReturn(null);
        $mockLetterInstance->shouldReceive('getApplication')->withNoArgs()->times(4)
            ->andReturn(null);
        $mockLetterInstance->shouldReceive('getLicence')->withNoArgs()->times(8)
            ->andReturn($mockLicence);
        $mockLetterInstance->shouldReceive('getOrganisation')->withNoArgs()->times(4)
            ->andReturn(null);
        $mockLetterInstance->shouldReceive('getCase')->withNoArgs()->times(3)
            ->andReturn(null);
        $mockLetterInstance->shouldReceive('getBusReg')->withNoArgs()->times(3)
            ->andReturn(null);
        $mockLetterInstance->shouldReceive('getTransportManager')->withNoArgs()->times(3)->andReturn(null);
        $mockLetterInstance->expects('getLetterInstanceAppendices')->withNoArgs()
            ->andReturn(new ArrayCollection());

        $templateContent = '{{SALUTATION}}';
        $mockTemplate = m::mock(MasterTemplate::class);
        $mockTemplate->shouldReceive('getHeaderLeftContent')->withNoArgs()->andReturn(null)->byDefault();
        $mockTemplate->shouldReceive('getHeaderRightContent')->withNoArgs()->andReturn(null)->byDefault();
        $mockTemplate->shouldReceive('getSignoffContent')->withNoArgs()->andReturn(null)->byDefault();
        $mockTemplate->shouldReceive('getFooterContent')->withNoArgs()->andReturn(null)->byDefault();
        $mockTemplate->expects('getTemplateContent')->withNoArgs()
            ->andReturn($templateContent);

        $result = $this->sut->renderPreview($mockLetterInstance, $mockTemplate);

        $this->assertSame('<p>Dear Licence Org Ltd,</p>', $result);
    }

    public function testBuildSalutationFallback(): void
    {
        $mockSectionRenderer = m::mock(SectionRendererInterface::class);
        $mockIssueRenderer = m::mock(SectionRendererInterface::class);

        $this->mockRendererManager->expects('get')
            ->with('content-section')
            ->andReturn($mockSectionRenderer);

        $mockLetterInstance = m::mock(LetterInstance::class);
        $mockLetterInstance->expects('getLetterInstanceSections')->withNoArgs()
            ->andReturn(new ArrayCollection());
        $mockLetterInstance->expects('getLetterInstanceIssues')->withNoArgs()
            ->andReturn(new ArrayCollection());
        $mockLetterInstance->expects('getReference')->withNoArgs()
            ->andReturn('REF123');
        $mockLetterInstance->shouldReceive('getCreatedOn')->with(true)->andReturn(null)->byDefault();
        $mockLetterInstance->shouldReceive('getCreatedBy')->withNoArgs()->times(4)
            ->andReturn(null);
        $mockLetterInstance->shouldReceive('getApplication')->withNoArgs()->times(4)
            ->andReturn(null);
        $mockLetterInstance->shouldReceive('getLicence')->withNoArgs()->times(8)
            ->andReturn(null);
        $mockLetterInstance->shouldReceive('getOrganisation')->withNoArgs()->times(4)
            ->andReturn(null);
        $mockLetterInstance->shouldReceive('getCase')->withNoArgs()->times(3)
            ->andReturn(null);
        $mockLetterInstance->shouldReceive('getBusReg')->withNoArgs()->times(3)
            ->andReturn(null);
        $mockLetterInstance->shouldReceive('getTransportManager')->withNoArgs()->times(3)->andReturn(null);
        $mockLetterInstance->expects('getLetterInstanceAppendices')->withNoArgs()
            ->andReturn(new ArrayCollection());

        $templateContent = '{{SALUTATION}}';
        $mockTemplate = m::mock(MasterTemplate::class);
        $mockTemplate->shouldReceive('getHeaderLeftContent')->withNoArgs()->andReturn(null)->byDefault();
        $mockTemplate->shouldReceive('getHeaderRightContent')->withNoArgs()->andReturn(null)->byDefault();
        $mockTemplate->shouldReceive('getSignoffContent')->withNoArgs()->andReturn(null)->byDefault();
        $mockTemplate->shouldReceive('getFooterContent')->withNoArgs()->andReturn(null)->byDefault();
        $mockTemplate->expects('getTemplateContent')->withNoArgs()
            ->andReturn($templateContent);

        $result = $this->sut->renderPreview($mockLetterInstance, $mockTemplate);

        $this->assertSame('<p>Dear Sir or Madam,</p>', $result);
    }

    /**
     * VOL-7305: The {{DVSA_ADDRESS}} placeholder used to resolve to a hardcoded
     * Leeds office address. It now resolves to an empty string — the address lives
     * in the headerRightContent slot of the matching MasterTemplate row, picked by
     * MasterTemplateResolver based on the letter's region (GB/NI). This test
     * preserves the backward-compat guarantee that the token is still recognised
     * (no leftover {{DVSA_ADDRESS}} text in the output) but produces nothing.
     */
    public function testDvsaAddressPlaceholderResolvesToEmptyForBackwardCompat(): void
    {
        $mockSectionRenderer = m::mock(SectionRendererInterface::class);
        $mockIssueRenderer = m::mock(SectionRendererInterface::class);

        $this->mockRendererManager->expects('get')
            ->with('content-section')
            ->andReturn($mockSectionRenderer);

        $mockLetterInstance = m::mock(LetterInstance::class);
        $mockLetterInstance->expects('getLetterInstanceSections')->withNoArgs()
            ->andReturn(new ArrayCollection());
        $mockLetterInstance->expects('getLetterInstanceIssues')->withNoArgs()
            ->andReturn(new ArrayCollection());
        $mockLetterInstance->expects('getReference')->withNoArgs()
            ->andReturn('REF123');
        $mockLetterInstance->shouldReceive('getCreatedOn')->with(true)->andReturn(null)->byDefault();
        $mockLetterInstance->shouldReceive('getCreatedBy')->withNoArgs()->times(4)
            ->andReturn(null);
        $mockLetterInstance->shouldReceive('getApplication')->withNoArgs()->times(4)
            ->andReturn(null);
        $mockLetterInstance->shouldReceive('getLicence')->withNoArgs()->times(8)
            ->andReturn(null);
        $mockLetterInstance->shouldReceive('getOrganisation')->withNoArgs()->times(4)
            ->andReturn(null);
        $mockLetterInstance->shouldReceive('getCase')->withNoArgs()->times(3)
            ->andReturn(null);
        $mockLetterInstance->shouldReceive('getBusReg')->withNoArgs()->times(3)
            ->andReturn(null);
        $mockLetterInstance->shouldReceive('getTransportManager')->withNoArgs()->times(3)->andReturn(null);
        $mockLetterInstance->expects('getLetterInstanceAppendices')->withNoArgs()
            ->andReturn(new ArrayCollection());

        // Template content is just the legacy placeholder — should resolve to nothing.
        $templateContent = '[start]{{DVSA_ADDRESS}}[end]';
        $mockTemplate = m::mock(MasterTemplate::class);
        $mockTemplate->shouldReceive('getHeaderLeftContent')->withNoArgs()->andReturn(null)->byDefault();
        $mockTemplate->shouldReceive('getHeaderRightContent')->withNoArgs()->andReturn(null)->byDefault();
        $mockTemplate->shouldReceive('getSignoffContent')->withNoArgs()->andReturn(null)->byDefault();
        $mockTemplate->shouldReceive('getFooterContent')->withNoArgs()->andReturn(null)->byDefault();
        $mockTemplate->expects('getTemplateContent')->withNoArgs()
            ->andReturn($templateContent);

        $result = $this->sut->renderPreview($mockLetterInstance, $mockTemplate);

        // Token recognised + replaced with empty
        $this->assertStringNotContainsString('{{DVSA_ADDRESS}}', $result);
        $this->assertStringContainsString('[start][end]', $result);
        // None of the old hardcoded literals leak through
        $this->assertStringNotContainsString('Central Licensing Office', $result);
        $this->assertStringNotContainsString('Hillcrest House', $result);
    }

    public function testRenderIssuesGroupedByType(): void
    {
        $mockSectionRenderer = m::mock(SectionRendererInterface::class);

        $mockIssueRenderer = m::mock(SectionRendererInterface::class);
        $mockIssueRenderer->shouldReceive('render')
            ->withAnyArgs()->times(3)
            ->andReturn('<div class="issue">Issue content</div>');

        $this->mockRendererManager->expects('get')
            ->with('content-section')
            ->andReturn($mockSectionRenderer);
        $this->mockRendererManager->expects('get')
            ->with('issue')
            ->andReturn($mockIssueRenderer);

        // Create two issues of same type and one of different type
        $mockIssue1 = $this->createMockIssue('Adverts', 'Advert issues with your application', 1);
        $mockIssue2 = $this->createMockIssue('Adverts', 'Advert issues with your application', 1);
        $mockIssue3 = $this->createMockIssue('Finances', 'Financial issues with your application', 2);

        $mockLetterInstance = m::mock(LetterInstance::class);
        $mockLetterInstance->expects('getLetterInstanceSections')->withNoArgs()
            ->andReturn(new ArrayCollection());
        $mockLetterInstance->expects('getLetterInstanceTodos')->withNoArgs()->andReturn(new ArrayCollection());
        $mockLetterInstance->expects('getLetterInstanceIssues')->withNoArgs()
            ->andReturn(new ArrayCollection([$mockIssue1, $mockIssue2, $mockIssue3]));
        $mockLetterInstance->expects('getIssuesInLetterOrder')
            ->withNoArgs()->andReturn([$mockIssue1, $mockIssue2, $mockIssue3]);
        $mockLetterInstance->expects('getReference')->withNoArgs()
            ->andReturn('REF123');
        $mockLetterInstance->shouldReceive('getCreatedOn')->with(true)->andReturn(null)->byDefault();
        $mockLetterInstance->shouldReceive('getCreatedBy')->withNoArgs()->times(5)
            ->andReturn(null);
        $mockLetterInstance->shouldReceive('getApplication')->withNoArgs()->times(5)
            ->andReturn(null);
        $mockLetterInstance->shouldReceive('getLicence')->withNoArgs()->times(10)
            ->andReturn(null);
        $mockLetterInstance->shouldReceive('getOrganisation')->withNoArgs()->times(5)
            ->andReturn(null);
        $mockLetterInstance->shouldReceive('getCase')->withNoArgs()->times(4)
            ->andReturn(null);
        $mockLetterInstance->shouldReceive('getBusReg')->withNoArgs()->times(4)
            ->andReturn(null);
        $mockLetterInstance->shouldReceive('getTransportManager')->withNoArgs()->times(4)->andReturn(null);
        $mockLetterInstance->expects('getLetterInstanceAppendices')->withNoArgs()
            ->andReturn(new ArrayCollection());

        // Issues are rendered via assembly fallback into SECTIONS_CONTENT (no __ISSUES__ meta-section)
        $templateContent = '{{SECTIONS_CONTENT}}';
        $mockTemplate = m::mock(MasterTemplate::class);
        $mockTemplate->shouldReceive('getHeaderLeftContent')->withNoArgs()->andReturn(null)->byDefault();
        $mockTemplate->shouldReceive('getHeaderRightContent')->withNoArgs()->andReturn(null)->byDefault();
        $mockTemplate->shouldReceive('getSignoffContent')->withNoArgs()->andReturn(null)->byDefault();
        $mockTemplate->shouldReceive('getFooterContent')->withNoArgs()->andReturn(null)->byDefault();
        $mockTemplate->expects('getTemplateContent')->withNoArgs()
            ->andReturn($templateContent);

        $result = $this->sut->renderPreview($mockLetterInstance, $mockTemplate);

        // Should have two issue-type-group divs (Adverts and Finances)
        $this->assertSame(2, substr_count($result, '<div class="issue-type-group">'));
        // Should have the issue type headings using description
        $this->assertStringContainsString('Advert issues with your application', $result);
        $this->assertStringContainsString('Financial issues with your application', $result);
        // Should have 3 issues rendered
        $this->assertSame(3, substr_count($result, '<div class="issue">Issue content</div>'));
    }

    public function testRenderSectionsPassesContextToRenderer(): void
    {
        $mockSectionRenderer = m::mock(SectionRendererInterface::class);
        $mockIssueRenderer = m::mock(SectionRendererInterface::class);

        $this->mockRendererManager->expects('get')
            ->with('content-section')
            ->andReturn($mockSectionRenderer);

        $mockSection = $this->createMockSection();

        $mockLicence = m::mock(Licence::class);
        $mockLicence->shouldReceive('isNi')->withNoArgs()->andReturn(false)->byDefault();
        $mockLicence->shouldReceive('getId')->withNoArgs()->times(3)->andReturn(123);

        $mockApplication = m::mock(Application::class);
        $mockApplication->shouldReceive('getId')->withNoArgs()->times(3)->andReturn(456);

        $mockLetterInstance = m::mock(LetterInstance::class);
        $mockLetterInstance->expects('getLetterInstanceSections')->withNoArgs()
            ->andReturn(new ArrayCollection([$mockSection]));
        $mockLetterInstance->expects('getLetterInstanceIssues')->withNoArgs()
            ->andReturn(new ArrayCollection());
        $mockLetterInstance->shouldReceive('getLicence')->withNoArgs()->times(6)
            ->andReturn($mockLicence);
        $mockLetterInstance->shouldReceive('getApplication')->withNoArgs()->times(3)
            ->andReturn($mockApplication);
        $mockLetterInstance->shouldReceive('getCreatedBy')->withNoArgs()->times(3)
            ->andReturn(null);
        $mockLetterInstance->shouldReceive('getCase')->withNoArgs()->times(3)
            ->andReturn(null);
        $mockLetterInstance->shouldReceive('getBusReg')->withNoArgs()->times(3)
            ->andReturn(null);
        $mockLetterInstance->shouldReceive('getTransportManager')->withNoArgs()->times(3)->andReturn(null);
        $mockLetterInstance->shouldReceive('getOrganisation')->withNoArgs()->times(3)
            ->andReturn(null);
        $mockLetterInstance->expects('getLetterInstanceAppendices')->withNoArgs()
            ->andReturn(new ArrayCollection());

        // Verify context is passed with licence and application IDs
        $mockSectionRenderer->shouldReceive('render')
            ->with($mockSection, m::on(fn(array $context) => isset($context['licence']) && $context['licence'] === 123
                && isset($context['application']) && $context['application'] === 456))
            ->once()
            ->andReturn('<div class="section">Content</div>');

        $result = $this->sut->renderPreview($mockLetterInstance, null);

        $this->assertStringContainsString('Content', $result);
    }

    public function testBuildVolGrabContextWithAllEntities(): void
    {
        $mockSectionRenderer = m::mock(SectionRendererInterface::class);
        $mockIssueRenderer = m::mock(SectionRendererInterface::class);

        $this->mockRendererManager->expects('get')
            ->with('content-section')
            ->andReturn($mockSectionRenderer);

        $mockSection = $this->createMockSection();

        $mockLicence = m::mock(Licence::class);
        $mockLicence->shouldReceive('isNi')->withNoArgs()->andReturn(false)->byDefault();
        $mockLicence->shouldReceive('getId')->withNoArgs()->times(3)->andReturn(111);

        $mockApplication = m::mock(Application::class);
        $mockApplication->shouldReceive('getId')->withNoArgs()->times(3)->andReturn(222);

        $mockUser = m::mock(User::class);
        $mockUser->shouldReceive('getId')->withNoArgs()->times(3)->andReturn(333);

        $mockCase = m::mock(\Dvsa\Olcs\Api\Entity\Cases\Cases::class);
        $mockCase->shouldReceive('getId')->withNoArgs()->times(3)->andReturn(444);

        $mockBusReg = m::mock(\Dvsa\Olcs\Api\Entity\Bus\BusReg::class);
        $mockBusReg->shouldReceive('getId')->withNoArgs()->times(3)->andReturn(555);

        $mockOrganisation = m::mock(Organisation::class);
        $mockOrganisation->shouldReceive('getId')->withNoArgs()->times(3)->andReturn(666);

        $mockLetterInstance = m::mock(LetterInstance::class);
        $mockLetterInstance->expects('getLetterInstanceSections')->withNoArgs()
            ->andReturn(new ArrayCollection([$mockSection]));
        $mockLetterInstance->expects('getLetterInstanceIssues')->withNoArgs()
            ->andReturn(new ArrayCollection());
        $mockLetterInstance->shouldReceive('getLicence')->withNoArgs()->times(6)
            ->andReturn($mockLicence);
        $mockLetterInstance->shouldReceive('getApplication')->withNoArgs()->times(3)
            ->andReturn($mockApplication);
        $mockLetterInstance->shouldReceive('getCreatedBy')->withNoArgs()->times(3)
            ->andReturn($mockUser);
        $mockLetterInstance->shouldReceive('getCase')->withNoArgs()->times(3)
            ->andReturn($mockCase);
        $mockLetterInstance->shouldReceive('getBusReg')->withNoArgs()->times(3)
            ->andReturn($mockBusReg);
        $mockLetterInstance->shouldReceive('getOrganisation')->withNoArgs()->times(3)
            ->andReturn($mockOrganisation);
        $mockLetterInstance->shouldReceive('getTransportManager')->withNoArgs()->times(3)->andReturn(null);
        $mockLetterInstance->expects('getLetterInstanceAppendices')->withNoArgs()
            ->andReturn(new ArrayCollection());

        // Verify all context IDs are present
        $mockSectionRenderer->shouldReceive('render')
            ->with($mockSection, m::on(fn(array $context) => $context['licence'] === 111
                && $context['application'] === 222
                && $context['user'] === 333
                && $context['case'] === 444
                && $context['busRegId'] === 555
                && $context['organisation'] === 666))
            ->once()
            ->andReturn('<div class="section">Content</div>');

        $result = $this->sut->renderPreview($mockLetterInstance, null);

        $this->assertStringContainsString('Content', $result);
    }

    public function testBuildVolGrabContextWithNullEntities(): void
    {
        $mockSectionRenderer = m::mock(SectionRendererInterface::class);
        $mockIssueRenderer = m::mock(SectionRendererInterface::class);

        $this->mockRendererManager->expects('get')
            ->with('content-section')
            ->andReturn($mockSectionRenderer);

        $mockSection = $this->createMockSection();

        $mockLetterInstance = m::mock(LetterInstance::class);
        $mockLetterInstance->expects('getLetterInstanceSections')->withNoArgs()
            ->andReturn(new ArrayCollection([$mockSection]));
        $mockLetterInstance->expects('getLetterInstanceIssues')->withNoArgs()
            ->andReturn(new ArrayCollection());
        $mockLetterInstance->shouldReceive('getLicence')->withNoArgs()->times(6)
            ->andReturn(null);
        $mockLetterInstance->shouldReceive('getApplication')->withNoArgs()->times(3)
            ->andReturn(null);
        $mockLetterInstance->shouldReceive('getCreatedBy')->withNoArgs()->times(3)
            ->andReturn(null);
        $mockLetterInstance->shouldReceive('getCase')->withNoArgs()->times(3)
            ->andReturn(null);
        $mockLetterInstance->shouldReceive('getBusReg')->withNoArgs()->times(3)
            ->andReturn(null);
        $mockLetterInstance->shouldReceive('getTransportManager')->withNoArgs()->times(3)->andReturn(null);
        $mockLetterInstance->shouldReceive('getOrganisation')->withNoArgs()->times(3)
            ->andReturn(null);
        $mockLetterInstance->expects('getLetterInstanceAppendices')->withNoArgs()
            ->andReturn(new ArrayCollection());

        // Context carries isNi=false (default) even when all linked entities are null
        $mockSectionRenderer->shouldReceive('render')
            ->with($mockSection, ['isNi' => false])
            ->once()
            ->andReturn('<div class="section">Content</div>');

        $result = $this->sut->renderPreview($mockLetterInstance, null);

        $this->assertStringContainsString('Content', $result);
    }

    public function testRenderIssuesPassesContextToRenderer(): void
    {
        $mockSectionRenderer = m::mock(SectionRendererInterface::class);
        $mockIssueRenderer = m::mock(SectionRendererInterface::class);

        $this->mockRendererManager->expects('get')
            ->with('content-section')
            ->andReturn($mockSectionRenderer);
        $this->mockRendererManager->expects('get')
            ->with('issue')
            ->andReturn($mockIssueRenderer);

        $mockIssue = $this->createMockIssue('Test Type', 'Test Description', 1);

        $mockLicence = m::mock(Licence::class);
        $mockLicence->shouldReceive('isNi')->withNoArgs()->andReturn(false)->byDefault();
        $mockLicence->shouldReceive('getId')->withNoArgs()->times(4)->andReturn(789);

        $mockLetterInstance = m::mock(LetterInstance::class);
        $mockLetterInstance->expects('getLetterInstanceSections')->withNoArgs()
            ->andReturn(new ArrayCollection());
        $mockLetterInstance->expects('getLetterInstanceTodos')->withNoArgs()->andReturn(new ArrayCollection());
        $mockLetterInstance->expects('getLetterInstanceIssues')->withNoArgs()
            ->andReturn(new ArrayCollection([$mockIssue]));
        $mockLetterInstance->expects('getIssuesInLetterOrder')->withNoArgs()->andReturn([$mockIssue]);
        $mockLetterInstance->shouldReceive('getLicence')->withNoArgs()->times(8)
            ->andReturn($mockLicence);
        $mockLetterInstance->shouldReceive('getApplication')->withNoArgs()->times(4)
            ->andReturn(null);
        $mockLetterInstance->shouldReceive('getCreatedBy')->withNoArgs()->times(4)
            ->andReturn(null);
        $mockLetterInstance->shouldReceive('getCase')->withNoArgs()->times(4)
            ->andReturn(null);
        $mockLetterInstance->shouldReceive('getBusReg')->withNoArgs()->times(4)
            ->andReturn(null);
        $mockLetterInstance->shouldReceive('getTransportManager')->withNoArgs()->times(4)->andReturn(null);
        $mockLetterInstance->shouldReceive('getOrganisation')->withNoArgs()->times(4)
            ->andReturn(null);
        $mockLetterInstance->expects('getLetterInstanceAppendices')->withNoArgs()
            ->andReturn(new ArrayCollection());

        // Verify context is passed to issue renderer
        $mockIssueRenderer->shouldReceive('render')
            ->with($mockIssue, m::on(fn(array $context) => isset($context['licence']) && $context['licence'] === 789))
            ->once()
            ->andReturn('<div class="issue">Issue content</div>');

        $result = $this->sut->renderPreview($mockLetterInstance, null);

        $this->assertStringContainsString('Issue content', $result);
    }

    public function testRenderPreviewCallsVolGrabReplacementOnFinalHtml(): void
    {
        $mockSectionRenderer = m::mock(SectionRendererInterface::class);
        $mockSectionRenderer->expects('render')
            ->withAnyArgs()
            ->andReturn('<p>Section content with [[TODAYS_DATE]]</p>');

        $mockIssueRenderer = m::mock(SectionRendererInterface::class);

        $this->mockRendererManager->expects('get')
            ->with('content-section')
            ->andReturn($mockSectionRenderer);

        $mockSection = $this->createMockSection();

        $mockLicence = m::mock(Licence::class);
        $mockLicence->shouldReceive('isNi')->withNoArgs()->andReturn(false)->byDefault();
        $mockLicence->shouldReceive('getId')->withNoArgs()->times(3)->andReturn(123);
        $mockLicence->expects('getLicNo')->withNoArgs()->andReturn('OB123');
        $mockLicence->expects('getOrganisation')->withNoArgs()->andReturn(null);

        $mockLetterInstance = m::mock(LetterInstance::class);
        $mockLetterInstance->expects('getLetterInstanceSections')->withNoArgs()
            ->andReturn(new ArrayCollection([$mockSection]));
        $mockLetterInstance->expects('getLetterInstanceIssues')->withNoArgs()
            ->andReturn(new ArrayCollection());
        $mockLetterInstance->expects('getReference')->withNoArgs()
            ->andReturn('REF123');
        $mockLetterInstance->shouldReceive('getCreatedOn')->with(true)->andReturn(null)->byDefault();
        $mockLetterInstance->shouldReceive('getCreatedBy')->withNoArgs()->times(4)
            ->andReturn(null);
        $mockLetterInstance->shouldReceive('getApplication')->withNoArgs()->times(4)
            ->andReturn(null);
        $mockLetterInstance->shouldReceive('getLicence')->withNoArgs()->times(8)
            ->andReturn($mockLicence);
        $mockLetterInstance->shouldReceive('getOrganisation')->withNoArgs()->times(4)
            ->andReturn(null);
        $mockLetterInstance->shouldReceive('getCase')->withNoArgs()->times(3)
            ->andReturn(null);
        $mockLetterInstance->shouldReceive('getBusReg')->withNoArgs()->times(3)
            ->andReturn(null);
        $mockLetterInstance->shouldReceive('getTransportManager')->withNoArgs()->times(3)->andReturn(null);
        $mockLetterInstance->expects('getLetterInstanceAppendices')->withNoArgs()
            ->andReturn(new ArrayCollection());

        $templateContent = '<html>{{SECTIONS_CONTENT}} [[TODAYS_DATE]]</html>';
        $mockTemplate = m::mock(MasterTemplate::class);
        $mockTemplate->shouldReceive('getHeaderLeftContent')->withNoArgs()->andReturn(null)->byDefault();
        $mockTemplate->shouldReceive('getHeaderRightContent')->withNoArgs()->andReturn(null)->byDefault();
        $mockTemplate->shouldReceive('getSignoffContent')->withNoArgs()->andReturn(null)->byDefault();
        $mockTemplate->shouldReceive('getFooterContent')->withNoArgs()->andReturn(null)->byDefault();
        $mockTemplate->expects('getTemplateContent')->withNoArgs()
            ->andReturn($templateContent);

        $this->mockVolGrabReplacementService->shouldReceive('replaceGrabsInHtml')
            ->once()
            ->with(m::on(fn($html) => str_contains((string) $html, '[[TODAYS_DATE]]')), m::on(fn(array $context) => isset($context['licence']) && $context['licence'] === 123))
            ->andReturn('<html><p>Section content with 23rd January 2026</p> 23rd January 2026</html>');

        $result = $this->sut->renderPreview($mockLetterInstance, $mockTemplate);

        $this->assertStringContainsString('23rd January 2026', $result);
        $this->assertStringNotContainsString('[[TODAYS_DATE]]', $result);
    }

    public function testRenderPreviewWithoutTemplateCallsVolGrabReplacement(): void
    {
        $mockSectionRenderer = m::mock(SectionRendererInterface::class);
        $mockSectionRenderer->expects('render')
            ->withAnyArgs()
            ->andReturn('<div class="section">Content</div>');

        $mockIssueRenderer = m::mock(SectionRendererInterface::class);

        $this->mockRendererManager->expects('get')
            ->with('content-section')
            ->andReturn($mockSectionRenderer);

        $mockSection = $this->createMockSection();

        $mockLetterInstance = m::mock(LetterInstance::class);
        $mockLetterInstance->expects('getLetterInstanceSections')->withNoArgs()
            ->andReturn(new ArrayCollection([$mockSection]));
        $mockLetterInstance->expects('getLetterInstanceIssues')->withNoArgs()
            ->andReturn(new ArrayCollection());
        $mockLetterInstance->shouldReceive('getLicence')->withNoArgs()->times(6)->andReturn(null);
        $mockLetterInstance->shouldReceive('getApplication')->withNoArgs()->times(3)->andReturn(null);
        $mockLetterInstance->shouldReceive('getCreatedBy')->withNoArgs()->times(3)->andReturn(null);
        $mockLetterInstance->shouldReceive('getCase')->withNoArgs()->times(3)->andReturn(null);
        $mockLetterInstance->shouldReceive('getBusReg')->withNoArgs()->times(3)->andReturn(null);
        $mockLetterInstance->shouldReceive('getTransportManager')->withNoArgs()->times(3)->andReturn(null);
        $mockLetterInstance->shouldReceive('getOrganisation')->withNoArgs()->times(3)->andReturn(null);
        $mockLetterInstance->expects('getLetterInstanceAppendices')->withNoArgs()
            ->andReturn(new ArrayCollection());

        // Override default mock to verify vol-grab replacement is called even without template.
        // Context now always carries isNi (VOL-7305) even when no licence is attached.
        $this->mockVolGrabReplacementService->shouldReceive('replaceGrabsInHtml')
            ->once()
            ->with('<div class="letter-content"><div class="sections"><div class="section">Content</div></div></div>', ['isNi' => false])
            ->andReturnUsing(fn(string $html, array $context) => $html);

        $result = $this->sut->renderPreview($mockLetterInstance, null);

        $this->assertStringContainsString('<div class="letter-content">', $result);
    }

    public function testRenderPreviewIsNiOverrideReachesGrabContext(): void
    {
        // A Region override must reach the grab context, not just the master template
        // resolver — otherwise an NI-override preview renders NI chrome with the GB
        // OTC logo and GB-context grabs.
        $mockSectionRenderer = m::mock(SectionRendererInterface::class);
        $mockSectionRenderer->expects('render')
            ->withAnyArgs()
            ->andReturn('<div class="section">Content</div>');

        $this->mockRendererManager->expects('get')
            ->with('content-section')
            ->andReturn($mockSectionRenderer);

        $mockLicence = m::mock(Licence::class);
        $mockLicence->shouldReceive('getId')->withNoArgs()->times(3)->andReturn(7);

        $mockLetterInstance = m::mock(LetterInstance::class);
        $mockLetterInstance->expects('getLetterInstanceSections')->withNoArgs()
            ->andReturn(new ArrayCollection([$this->createMockSection()]));
        $mockLetterInstance->expects('getLetterInstanceIssues')->withNoArgs()
            ->andReturn(new ArrayCollection());
        $mockLetterInstance->shouldReceive('getLicence')->withNoArgs()->times(3)->andReturn($mockLicence);
        $mockLetterInstance->shouldReceive('getApplication')->withNoArgs()->times(3)->andReturn(null);
        $mockLetterInstance->shouldReceive('getCreatedBy')->withNoArgs()->times(3)->andReturn(null);
        $mockLetterInstance->shouldReceive('getCase')->withNoArgs()->times(3)->andReturn(null);
        $mockLetterInstance->shouldReceive('getBusReg')->withNoArgs()->times(3)->andReturn(null);
        $mockLetterInstance->shouldReceive('getTransportManager')->withNoArgs()->times(3)->andReturn(null);
        $mockLetterInstance->shouldReceive('getOrganisation')->withNoArgs()->times(3)->andReturn(null);
        $mockLetterInstance->expects('getLetterInstanceAppendices')->withNoArgs()
            ->andReturn(new ArrayCollection());

        $this->mockVolGrabReplacementService->shouldReceive('replaceGrabsInHtml')
            ->once()
            ->with('<div class="letter-content"><div class="sections"><div class="section">Content</div></div></div>', ['licence' => 7, 'isNi' => true])
            ->andReturnUsing(fn(string $html, array $context) => $html);

        $this->sut->renderPreview($mockLetterInstance, null, isNiOverride: true);
    }

    public function testRenderPreviewToleratesSeedShapedSlotJson(): void
    {
        // The 7.6.0 ETL seed wrote chrome slots without the top-level 'time' and per-block
        // 'id' fields the EditorJS parser mandates. Rendering must normalise rather than 500.
        $sut = new LetterPreviewService(
            $this->mockRendererManager,
            $this->mockContentStore,
            $this->mockDocTemplateRepo,
            $this->mockVolGrabReplacementService,
            new VolGrabContextBuilder(),
            new \Dvsa\Olcs\Api\Service\EditorJs\ConverterService()
        );

        $this->mockVolGrabReplacementService->expects('replaceGrabs')
            ->withAnyArgs()
            ->andReturnUsing(fn(string $json, array $context) => $json);

        $mockRenderer = m::mock(SectionRendererInterface::class);
        $mockRenderer->shouldReceive('render')->withAnyArgs()->andReturn('')->byDefault();
        $this->mockRendererManager->shouldReceive('get')
            ->with(m::type('string'))
            ->andReturn($mockRenderer)
            ->byDefault();

        $mockLetterInstance = m::mock(LetterInstance::class);
        $mockLetterInstance->expects('getLetterInstanceSections')->withNoArgs()->andReturn(new ArrayCollection());
        $mockLetterInstance->expects('getLetterInstanceIssues')->withNoArgs()->andReturn(new ArrayCollection());
        $mockLetterInstance->expects('getLetterInstanceAppendices')->withNoArgs()->andReturn(new ArrayCollection());
        $mockLetterInstance->expects('getReference')->withNoArgs()->andReturn('REF123');
        $mockLetterInstance->shouldReceive('getCreatedOn')->with(true)->andReturn(null)->byDefault();
        $mockLetterInstance->shouldReceive('getCreatedBy')->withNoArgs()->times(4)->andReturn(null);
        $mockLetterInstance->shouldReceive('getApplication')->withNoArgs()->times(4)->andReturn(null);
        $mockLetterInstance->shouldReceive('getLicence')->withNoArgs()->times(8)->andReturn(null);
        $mockLetterInstance->shouldReceive('getOrganisation')->withNoArgs()->times(4)->andReturn(null);
        $mockLetterInstance->shouldReceive('getCase')->withNoArgs()->times(3)->andReturn(null);
        $mockLetterInstance->shouldReceive('getBusReg')->withNoArgs()->times(3)->andReturn(null);
        $mockLetterInstance->shouldReceive('getTransportManager')->withNoArgs()->times(3)->andReturn(null);

        $mockTemplate = m::mock(MasterTemplate::class);
        $mockTemplate->expects('getHeaderLeftContent')->withNoArgs()->andReturn(null);
        $mockTemplate->expects('getHeaderRightContent')->withNoArgs()->andReturn([
            // seed shape: no 'time', blocks without 'id'
            'version' => '2.28.2',
            'blocks' => [
                ['type' => 'paragraph', 'data' => ['text' => 'Office of the Traffic Commissioner']],
            ],
        ]);
        $mockTemplate->expects('getSignoffContent')->withNoArgs()->andReturn(null);
        $mockTemplate->expects('getFooterContent')->withNoArgs()->andReturn(null);
        $mockTemplate->expects('getTemplateContent')->withNoArgs()->andReturn('{{HEADER_RIGHT_CONTENT}}');

        $result = $sut->renderPreview($mockLetterInstance, $mockTemplate);

        $this->assertStringContainsString('Office of the Traffic Commissioner', $result);
    }

    public function testOtcLogoFallsBackToLegacySlugWhenRegionSlugMissing(): void
    {
        $sut = $this->createSutWithRealConverter();

        // 1x1 transparent PNG — the purifier verifies data-URI payloads are real images.
        $pngBinary = base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg=='
        );

        $mockDocument = m::mock();
        $mockDocument->shouldReceive('getIdentifier')->withNoArgs()->twice()->andReturn('templates/Image/OTClogo.png');

        $mockDocTemplate = m::mock();
        $mockDocTemplate->shouldReceive('getDocument')->withNoArgs()->twice()->andReturn($mockDocument);

        $this->mockDocTemplateRepo->expects('fetchByTemplateSlug')
            ->with('otclogo-letters-gb')
            ->andReturn(null);
        $this->mockDocTemplateRepo->shouldReceive('fetchByTemplateSlug')
            ->with('otclogo-letters')->twice()
            ->andReturn($mockDocTemplate);

        $mockFile = m::mock();
        $mockFile->shouldReceive('getContent')->withNoArgs()->twice()->andReturn($pngBinary);
        $this->mockContentStore->shouldReceive('read')
            ->with('templates/Image/OTClogo.png')->twice()
            ->andReturn($mockFile);

        $result = $sut->renderPreview(
            $this->createMinimalLetterInstance(),
            $this->createChromeTemplate(['[[OTC_LOGO]]'], '{{HEADER_LEFT_CONTENT}}')
        );

        $this->assertStringContainsString('data:image/png;base64', $result);
    }

    public function testOtcLogoMissingFileRendersWithoutLogoNotFatal(): void
    {
        // ContentStore::read() returns File|false — a missing file must degrade to a
        // logo-less letter, not fatal with 'getContent() on bool'.
        $spyLogger = m::mock(\Psr\Log\LoggerInterface::class);
        $spyLogger->shouldReceive('warning')->once()->andReturnNull();
        \Olcs\Logging\Log\Logger::setLogger($spyLogger);

        try {
            $sut = $this->createSutWithRealConverter();

            $mockDocument = m::mock();
            $mockDocument->shouldReceive('getIdentifier')
                ->withNoArgs()->times(3)->andReturn('templates/Image/OTClogo.png');
            $mockDocTemplate = m::mock();
            $mockDocTemplate->shouldReceive('getDocument')->withNoArgs()->times(3)->andReturn($mockDocument);

            $this->mockDocTemplateRepo->shouldReceive('fetchByTemplateSlug')->times(3)
                ->andReturn($mockDocTemplate);
            $this->mockContentStore->shouldReceive('read')
                ->with('templates/Image/OTClogo.png')->times(3)
                ->andReturn(false);

            $result = $sut->renderPreview(
                $this->createMinimalLetterInstance(),
                $this->createChromeTemplate(['[[OTC_LOGO]]'], '{{HEADER_LEFT_CONTENT}}')
            );

            $this->assertStringNotContainsString('[[OTC_LOGO]]', $result);
            $this->assertStringNotContainsString('data:image', $result);
        } finally {
            \Olcs\Logging\Log\Logger::setLogger(new \Psr\Log\NullLogger());
        }
    }

    public function testOtcLogoNonImagePayloadRendersWithoutLogo(): void
    {
        // A stored logo the purifier would reject (SVG/WebP/corrupt) must degrade
        // visibly here, not vanish silently downstream in cleanOutputHtml.
        $spyLogger = m::mock(\Psr\Log\LoggerInterface::class);
        $spyLogger->shouldReceive('warning')->times(3)->andReturnNull();
        \Olcs\Logging\Log\Logger::setLogger($spyLogger);

        try {
            $sut = $this->createSutWithRealConverter();

            $mockDocument = m::mock();
            $mockDocument->shouldReceive('getIdentifier')
                ->withNoArgs()->times(3)->andReturn('templates/Image/OTClogo.svg');
            $mockDocTemplate = m::mock();
            $mockDocTemplate->shouldReceive('getDocument')->withNoArgs()->times(3)->andReturn($mockDocument);

            $this->mockDocTemplateRepo->shouldReceive('fetchByTemplateSlug')->times(3)
                ->andReturn($mockDocTemplate);

            $mockFile = m::mock();
            $mockFile->shouldReceive('getContent')
                ->withNoArgs()->times(3)->andReturn('<svg xmlns="http://www.w3.org/2000/svg"/>');
            $this->mockContentStore->shouldReceive('read')
                ->with('templates/Image/OTClogo.svg')->times(3)->andReturn($mockFile);

            $result = $sut->renderPreview(
                $this->createMinimalLetterInstance(),
                $this->createChromeTemplate(['[[OTC_LOGO]]'], '{{HEADER_LEFT_CONTENT}}')
            );

            $this->assertStringNotContainsString('data:', $result);
            $this->assertStringNotContainsString('[[OTC_LOGO]]', $result);
        } finally {
            \Olcs\Logging\Log\Logger::setLogger(new \Psr\Log\NullLogger());
        }
    }

    public function testSlotWithUnsupportedBlockTypeRendersEmptyNotFatal(): void
    {
        // The Setono renderer only supports paragraph/header/list; an 'image' or
        // 'table' block in a seeded/imported slot must degrade to an empty slot,
        // not 500 the whole letter.
        $spyLogger = m::mock(\Psr\Log\LoggerInterface::class);
        $spyLogger->shouldReceive('warning')->once()->andReturnNull();
        \Olcs\Logging\Log\Logger::setLogger($spyLogger);

        try {
            $sut = $this->createSutWithRealConverter();

            $mockTemplate = m::mock(MasterTemplate::class);
            $mockTemplate->expects('getHeaderLeftContent')->withNoArgs()->andReturn([
                'time' => 1234567890,
                'version' => '2.31.0',
                'blocks' => [
                    ['id' => 'x1', 'type' => 'image', 'data' => ['url' => 'http://example.com/x.png']],
                ],
            ]);
            $mockTemplate->expects('getHeaderRightContent')->withNoArgs()->andReturn(null);
            $mockTemplate->expects('getSignoffContent')->withNoArgs()->andReturn(null);
            $mockTemplate->expects('getFooterContent')->withNoArgs()->andReturn(null);
            $mockTemplate->expects('getTemplateContent')->withNoArgs()
                ->andReturn('BEFORE[{{HEADER_LEFT_CONTENT}}]AFTER');

            $result = $sut->renderPreview($this->createMinimalLetterInstance(), $mockTemplate);

            $this->assertStringContainsString('BEFORE[]AFTER', $result);
        } finally {
            \Olcs\Logging\Log\Logger::setLogger(new \Psr\Log\NullLogger());
        }
    }

    public function testOtcLogoResolutionFailureIsLoggedNotFatal(): void
    {
        $spyLogger = m::mock(\Psr\Log\LoggerInterface::class);
        $spyLogger->shouldReceive('warning')->twice()->andReturnNull();
        \Olcs\Logging\Log\Logger::setLogger($spyLogger);

        try {
            $sut = $this->createSutWithRealConverter();

            $this->mockDocTemplateRepo->expects('fetchByTemplateSlug')
                ->with('otclogo-letters-gb')
                ->andThrow(new \RuntimeException('doc store down'));
            $this->mockDocTemplateRepo->shouldReceive('fetchByTemplateSlug')
                ->with('otclogo-letters')->twice()
                ->andReturn(null);

            $result = $sut->renderPreview(
                $this->createMinimalLetterInstance(),
                $this->createChromeTemplate(['[[OTC_LOGO]]'], '{{HEADER_LEFT_CONTENT}}')
            );

            // Letter still renders, token stripped rather than leaked
            $this->assertStringNotContainsString('[[OTC_LOGO]]', $result);
        } finally {
            \Olcs\Logging\Log\Logger::setLogger(new \Psr\Log\NullLogger());
        }
    }

    private function createSutWithRealConverter(): LetterPreviewService
    {
        $this->mockVolGrabReplacementService->shouldReceive('replaceGrabs')
            ->withAnyArgs()
            ->andReturnUsing(fn(string $json, array $context) => $json)
            ->byDefault();

        $mockRenderer = m::mock(SectionRendererInterface::class);
        $mockRenderer->shouldReceive('render')->withAnyArgs()->andReturn('')->byDefault();
        $this->mockRendererManager->shouldReceive('get')
            ->with(m::type('string'))
            ->andReturn($mockRenderer)
            ->byDefault();

        return new LetterPreviewService(
            $this->mockRendererManager,
            $this->mockContentStore,
            $this->mockDocTemplateRepo,
            $this->mockVolGrabReplacementService,
            new VolGrabContextBuilder(),
            new \Dvsa\Olcs\Api\Service\EditorJs\ConverterService()
        );
    }

    private function createMinimalLetterInstance(): m\MockInterface
    {
        $mockLetterInstance = m::mock(LetterInstance::class);
        $mockLetterInstance->shouldReceive('getLetterInstanceSections')
            ->withNoArgs()->andReturn(new ArrayCollection())->byDefault();
        $mockLetterInstance->shouldReceive('getLetterInstanceTodos')->andReturn(new ArrayCollection())->byDefault();
        $mockLetterInstance->shouldReceive('getLetterInstanceIssues')->andReturn(new ArrayCollection())->byDefault();
        $mockLetterInstance->shouldReceive('getLetterInstanceAppendices')
            ->withNoArgs()->andReturn(new ArrayCollection())->byDefault();
        $mockLetterInstance->shouldReceive('getReference')->withNoArgs()->andReturn('REF123');
        $mockLetterInstance->shouldReceive('getCreatedOn')->andReturn(null)->byDefault();
        $mockLetterInstance->shouldReceive('getCreatedBy')->withNoArgs()->times(4)->andReturn(null);
        $mockLetterInstance->shouldReceive('getApplication')->withNoArgs()->times(4)->andReturn(null);
        $mockLetterInstance->shouldReceive('getLicence')->withNoArgs()->times(8)->andReturn(null);
        $mockLetterInstance->shouldReceive('getOrganisation')->withNoArgs()->times(4)->andReturn(null);
        $mockLetterInstance->shouldReceive('getCase')->withNoArgs()->andReturn(null);
        $mockLetterInstance->shouldReceive('getBusReg')->withNoArgs()->andReturn(null);
        $mockLetterInstance->shouldReceive('getTransportManager')->withNoArgs()->andReturn(null);

        return $mockLetterInstance;
    }

    private function createPlainTemplate(string $templateContent): m\MockInterface
    {
        $mockTemplate = m::mock(MasterTemplate::class);
        $mockTemplate->expects('getHeaderLeftContent')->withNoArgs()->andReturn(null);
        $mockTemplate->expects('getHeaderRightContent')->withNoArgs()->andReturn(null);
        $mockTemplate->expects('getSignoffContent')->withNoArgs()->andReturn(null);
        $mockTemplate->expects('getFooterContent')->withNoArgs()->andReturn(null);
        $mockTemplate->expects('getTemplateContent')->withNoArgs()->andReturn($templateContent);

        return $mockTemplate;
    }

    public function testLetterDateIsTheDayTheLetterWasGenerated(): void
    {
        $this->mockVolGrabReplacementService->expects('replaceGrabsInHtml')
            ->with('Date: 1st September 2026', ['isNi' => false])
            ->andReturnUsing(fn (string $html) => $html);

        $mockLetterInstance = $this->createMinimalLetterInstance();
        $mockLetterInstance->expects('getCreatedOn')->with(true)->andReturn(new \DateTime('2026-09-01 10:15:00'));

        $result = $this->createSutWithRealConverter()
            ->renderPreview($mockLetterInstance, $this->createPlainTemplate('Date: {{LETTER_DATE}}'));

        $this->assertSame('Date: 1st September 2026', $result);
    }

    public function testLetterDateFallsBackToTodayWhenNotYetPersisted(): void
    {
        $this->mockVolGrabReplacementService->expects('replaceGrabsInHtml')
            ->with('Date: ' . date('jS F Y'), ['isNi' => false])
            ->andReturnUsing(fn (string $html) => $html);

        $mockLetterInstance = $this->createMinimalLetterInstance();
        $mockLetterInstance->expects('getCreatedOn')->with(true)->andReturn(null);

        $result = $this->createSutWithRealConverter()
            ->renderPreview($mockLetterInstance, $this->createPlainTemplate('Date: {{LETTER_DATE}}'));

        $this->assertSame('Date: ' . date('jS F Y'), $result);
    }

    /**
     * @param string[] $headerLeftParagraphs
     */
    private function createChromeTemplate(array $headerLeftParagraphs, string $templateContent): m\MockInterface
    {
        $blocks = [];
        foreach ($headerLeftParagraphs as $i => $text) {
            $blocks[] = ['id' => 'blk-' . $i, 'type' => 'paragraph', 'data' => ['text' => $text]];
        }

        $mockTemplate = m::mock(MasterTemplate::class);
        $mockTemplate->expects('getHeaderLeftContent')->withNoArgs()->andReturn([
            'time' => 1234567890,
            'version' => '2.31.0',
            'blocks' => $blocks,
        ]);
        $mockTemplate->expects('getHeaderRightContent')->withNoArgs()->andReturn(null);
        $mockTemplate->expects('getSignoffContent')->withNoArgs()->andReturn(null);
        $mockTemplate->expects('getFooterContent')->withNoArgs()->andReturn(null);
        $mockTemplate->expects('getTemplateContent')->withNoArgs()->andReturn($templateContent);

        return $mockTemplate;
    }

    public function testTodosRenderInBlockContainerNotList(): void
    {
        // VOL-7280: the to-do group must not be a <ul> — each to-do is a block,
        // so bullets inside a to-do's own content stay top-level and solid.
        $mockIssueRenderer = m::mock(SectionRendererInterface::class);
        $mockIssueRenderer->expects('render')->andReturn('<div class="issue">Issue body</div>');
        $mockTodoRenderer = m::mock(SectionRendererInterface::class);
        $mockTodoRenderer->expects('render')->andReturn('<div class="todo-item">Upload statements</div>');

        $this->mockRendererManager->expects('get')->with('issue')->andReturn($mockIssueRenderer);
        $this->mockRendererManager->expects('get')->with('todo')->andReturn($mockTodoRenderer);
        $this->mockRendererManager->shouldReceive('get')->with('content-section')->andReturn($mockIssueRenderer)->byDefault();

        $mockIssue = $this->createMockIssue('Adverts', 'Advert issues with your application', 1);

        $mockTodo = m::mock(\Dvsa\Olcs\Api\Entity\Letter\LetterInstanceTodo::class);

        $mockLetterInstance = $this->createMinimalLetterInstance();
        $mockLetterInstance->expects('getLetterInstanceIssues')->withNoArgs()
            ->andReturn(new ArrayCollection([$mockIssue]));
        $mockLetterInstance->expects('getIssuesInLetterOrder')->withNoArgs()->andReturn([$mockIssue]);
        $mockLetterInstance->expects('getLetterInstanceTodos')->withNoArgs()
            ->andReturn(new ArrayCollection([$mockTodo]));
        $mockLetterInstance->expects('getPlacementIssuesByTodo')
            ->withNoArgs()->andReturn([spl_object_id($mockTodo) => $mockIssue]);

        $result = $this->sut->renderPreview($mockLetterInstance, null);

        $this->assertStringContainsString('<div class="todo-list">', $result);
        $this->assertStringNotContainsString('<ul class="todo-list">', $result);
        $this->assertStringContainsString('What you need to do', $result);
    }

    private function realTodoVersion(int $id, string $name): LetterTodoVersion
    {
        $todo = new LetterTodo();
        $todo->setId($id);

        $version = new LetterTodoVersion();
        $version->setId($id * 10);
        $version->setName($name);
        $version->setLetterTodo($todo);

        return $version;
    }

    /**
     * @param LetterTodoVersion[] $todoVersions
     */
    private function realIssue(
        LetterInstance $letter,
        ?LetterIssueType $type,
        string $heading,
        int $displayOrder,
        array $todoVersions
    ): LetterInstanceIssue {
        $issueVersion = new LetterIssueVersion();
        $issueVersion->setHeading($heading);
        if ($type !== null) {
            $issueVersion->setLetterIssueType($type);
        }
        foreach ($todoVersions as $todoVersion) {
            $issueTodo = new LetterIssueTodo();
            $issueTodo->setLetterTodoVersion($todoVersion);
            $issueVersion->addLetterIssueTodo($issueTodo);
        }

        $issue = new LetterInstanceIssue();
        $issue->setId($displayOrder + 100);
        $issue->setDisplayOrder($displayOrder);
        $issue->setLetterIssueVersion($issueVersion);
        $letter->addLetterInstanceIssue($issue);

        return $issue;
    }

    private function realTodo(LetterInstance $letter, LetterInstanceIssue $owner, LetterTodoVersion $version, int $displayOrder): void
    {
        $todo = new LetterInstanceTodo();
        $todo->setLetterTodoVersion($version);
        $todo->setDisplayOrder($displayOrder);
        $owner->addLetterInstanceTodo($todo);
        $letter->addLetterInstanceTodo($todo);
    }

    private function realIssueType(int $id, string $name): LetterIssueType
    {
        $type = new LetterIssueType();
        $type->setId($id);
        $type->setName($name);
        $type->setDescription($name);

        return $type;
    }

    private function stubIssueAndTodoRenderers(): void
    {
        $issueRenderer = m::mock(SectionRendererInterface::class);
        $issueRenderer->shouldReceive('render')
            ->andReturnUsing(fn(LetterInstanceIssue $issue) => '[issue:' . $issue->getLetterIssueVersion()->getHeading() . ']');
        $todoRenderer = m::mock(SectionRendererInterface::class);
        $todoRenderer->shouldReceive('render')->times(3)
            // a to-do the caseworker wrote has no library to-do behind it
            ->andReturnUsing(fn(LetterInstanceTodo $todo) => '[todo:' . ($todo->getLetterTodoVersion()?->getName() ?? 'own') . ']');

        $this->mockRendererManager->expects('get')->with('issue')->andReturn($issueRenderer);
        $this->mockRendererManager->expects('get')->with('todo')->andReturn($todoRenderer);
        $this->mockRendererManager->shouldReceive('get')->with('content-section')->andReturn($issueRenderer)->byDefault();
    }

    /**
     * The letter lists a group's issues and then what the operator needs to do about them, in
     * one "What you need to do" block for the group. (VOL-7737 put each issue's to-dos straight
     * after it; that was only wanted on the edit page, and the letter went back to this.)
     * A to-do shared by several issues shows once, after all of them. A group with nothing to
     * do gets no heading.
     */
    public function testEachGroupOfIssuesIsFollowedByItsTodos(): void
    {
        $this->stubIssueAndTodoRenderers();

        $finances = $this->realIssueType(1, 'Finances');
        $centre = $this->realIssueType(2, 'Operating centre');
        $statements = $this->realTodoVersion(1, 'Statements');
        $shared = $this->realTodoVersion(2, 'Shared');
        $lease = $this->realTodoVersion(3, 'Lease');

        $letter = new LetterInstance();
        $a = $this->realIssue($letter, $finances, 'A', 0, [$statements, $shared]);
        $b = $this->realIssue($letter, $finances, 'B', 1, [$shared, $lease]);
        $this->realIssue($letter, $centre, 'C', 2, []);
        $this->realTodo($letter, $a, $statements, 0);
        $this->realTodo($letter, $a, $shared, 1);
        $this->realTodo($letter, $b, $lease, 2);

        $result = $this->sut->renderPreview($letter, null);
        $plain = preg_replace('/<[^>]+>/', '', $result);

        $this->assertSame(
            'Finances[issue:A][issue:B]What you need to do[todo:Statements][todo:Shared][todo:Lease]'
            . 'Operating centre[issue:C]',
            $plain
        );
    }

    /**
     * A to-do shared by issues in different groups goes with the last of them, so it still
     * comes after every issue it is for
     */
    public function testATodoSharedAcrossGroupsIsListedWithTheLastOfItsIssues(): void
    {
        $this->stubIssueAndTodoRenderers();

        $finances = $this->realIssueType(1, 'Finances');
        $centre = $this->realIssueType(2, 'Operating centre');
        $statements = $this->realTodoVersion(1, 'Statements');
        $shared = $this->realTodoVersion(2, 'Shared');
        $lease = $this->realTodoVersion(3, 'Lease');

        $letter = new LetterInstance();
        $a = $this->realIssue($letter, $finances, 'A', 0, [$statements, $shared]);
        $b = $this->realIssue($letter, $centre, 'B', 1, [$lease, $shared]);
        $this->realTodo($letter, $a, $statements, 0);
        $this->realTodo($letter, $a, $shared, 1);
        $this->realTodo($letter, $b, $lease, 2);

        $result = $this->sut->renderPreview($letter, null);
        $plain = preg_replace('/<[^>]+>/', '', $result);

        $this->assertSame(
            'Finances[issue:A]What you need to do[todo:Statements]'
            . 'Operating centre[issue:B]What you need to do[todo:Shared][todo:Lease]',
            $plain
        );
    }

    /**
     * A to-do the caseworker wrote on an Other issue is listed with its own issue's group, after
     * the group's library to-dos. An issue with no type goes under "Other Issues", and its
     * to-dos with it.
     */
    public function testACaseworkersOwnTodoAndAnUntypedIssuesTodosAreListedWithTheirGroup(): void
    {
        $this->stubIssueAndTodoRenderers();

        $finances = $this->realIssueType(1, 'Finances');
        $statements = $this->realTodoVersion(1, 'Statements');
        $evidence = $this->realTodoVersion(2, 'Evidence');

        $letter = new LetterInstance();
        $a = $this->realIssue($letter, $finances, 'A', 0, [$statements]);
        $other = $this->realIssue($letter, $finances, 'Other', 1, []);
        $untyped = $this->realIssue($letter, null, 'U', 2, [$evidence]);
        $this->realTodo($letter, $a, $statements, 0);
        $own = new LetterInstanceTodo();
        $own->setDisplayOrder(1);
        $other->addLetterInstanceTodo($own);
        $letter->addLetterInstanceTodo($own);
        $this->realTodo($letter, $untyped, $evidence, 2);

        $result = $this->sut->renderPreview($letter, null);
        $plain = preg_replace('/<[^>]+>/', '', $result);

        $this->assertSame(
            'Finances[issue:A][issue:Other]What you need to do[todo:Statements][todo:own]'
            . 'Other Issues[issue:U]What you need to do[todo:Evidence]',
            $plain
        );
    }

    private function createMockIssue(string $typeName, string $typeDescription, int $typeId): m\MockInterface
    {
        $mockIssueType = m::mock(LetterIssueType::class);
        $mockIssueType->shouldReceive('getId')->withNoArgs()->andReturn($typeId);
        $mockIssueType->expects('getDescription')->withNoArgs()->andReturn($typeDescription);

        $mockIssueVersion = m::mock(LetterIssueVersion::class);
        $mockIssueVersion->shouldReceive('getLetterIssueType')->withNoArgs()->andReturn($mockIssueType);

        $mockIssue = m::mock(LetterInstanceIssue::class);
        $mockIssue->shouldReceive('getLetterIssueVersion')->withNoArgs()->andReturn($mockIssueVersion);

        return $mockIssue;
    }

    private function createMockSection(string $sectionKey = 'test-section'): m\MockInterface
    {
        $mockLetterSection = m::mock(LetterSection::class);
        $mockLetterSection->expects('getSectionKey')->withNoArgs()->andReturn($sectionKey);

        $mockSectionVersion = m::mock(LetterSectionVersion::class);
        $mockSectionVersion->expects('getLetterSection')->withNoArgs()->andReturn($mockLetterSection);

        $mockSection = m::mock(LetterInstanceSection::class);
        $mockSection->expects('getLetterSectionVersion')->withNoArgs()->andReturn($mockSectionVersion);

        return $mockSection;
    }
}
