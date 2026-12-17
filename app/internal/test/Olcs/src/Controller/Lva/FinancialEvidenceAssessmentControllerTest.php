<?php

declare(strict_types=1);

namespace OlcsTest\Controller\Lva;

use Common\Service\Cqrs\Response as CqrsResponse;
use Common\Service\Helper\FlashMessengerHelperService;
use Common\Service\Helper\FormHelperService;
use Common\Service\Helper\RestrictionHelperService;
use Common\Service\Helper\StringHelperService;
use Common\Service\Table\TableFactory;
use Dvsa\Olcs\Transfer\Command\Document\AcceptDocumentAnalysisReview;
use Dvsa\Olcs\Transfer\Command\Document\OverrideDocumentAnalysisFlag;
use Dvsa\Olcs\Transfer\Command\Document\OverridePassedDocumentAnalysisFlag;
use Dvsa\Olcs\Transfer\Command\Document\UpdateDocumentAnalysisAssessmentStatus;
use Dvsa\Olcs\Transfer\Enum\Document\AssessmentStatus;
use Dvsa\Olcs\Transfer\Query\Document\DocumentAnalysisList;
use Dvsa\Olcs\Utils\Translation\NiTextTranslation;
use Laminas\Form\ElementInterface;
use Laminas\Form\Form;
use Laminas\Http\PhpEnvironment\Request;
use Laminas\Http\Response;
use Laminas\Mvc\Controller\Plugin\Redirect;
use Laminas\Mvc\Controller\Plugin\Url;
use Laminas\ServiceManager\Exception\ServiceNotCreatedException;
use Laminas\Session\Container;
use Laminas\Stdlib\Parameters;
use Laminas\View\Model\ViewModel;
use LmcRbacMvc\Service\AuthorizationService;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Olcs\Controller\Lva\AbstractFinancialEvidenceAssessmentController;
use Olcs\Controller\Lva\Application\FinancialEvidenceAssessmentController as ApplicationController;
use Olcs\Controller\Lva\Factory\Controller\FinancialEvidenceAssessmentControllerFactory;
use Olcs\Controller\Lva\Licence\FinancialEvidenceAssessmentController as LicenceController;
use Olcs\Controller\Lva\Variation\FinancialEvidenceAssessmentController as VariationController;
use Olcs\Data\Mapper\FinancialEvidenceAssessmentReview as ReviewPageMapper;
use Olcs\Form\Model\Form\Lva\FinancialEvidenceAssessmentReview;
use Olcs\Form\Model\Form\Lva\FinancialEvidenceDecision;
use Olcs\Form\Model\Form\Lva\FinancialEvidenceIssueOverride;
use Olcs\Form\Model\Form\Lva\FinancialEvidenceOverrideRules;
use Olcs\Form\Model\Form\Lva\FinancialEvidencePassOverride;
use PHPUnit\Framework\Attributes\DataProvider;
use Psr\Container\ContainerInterface;

/**
 * Behaviour shared by the licence, application and variation assessment pages.
 */
final class FinancialEvidenceAssessmentControllerTest extends MockeryTestCase
{
    /**
     * A variation is an application in the API, so only the licence page scopes by licence.
     */
    public static function contextProvider(): \Iterator
    {
        yield 'licence' => [LicenceController::class, 'licence'];
        yield 'application' => [ApplicationController::class, 'application'];
        yield 'variation' => [VariationController::class, 'application'];
    }

    #[DataProvider('contextProvider')]
    public function testAnalysesAreScopedToTheLvaContextAndSuccessOnly(string $class, string $expectedKey): void
    {
        $sut = $this->createSut($class);
        $sut->expects('getIdentifier')->withNoArgs()->andReturn(42);

        $sut->shouldAllowMockingMethod('handleQuery')->expects('handleQuery')
            ->with(m::on(static function (DocumentAnalysisList $query) use ($expectedKey): bool {
                if (!$query instanceof DocumentAnalysisList) {
                    return false;
                }

                $otherKey = $expectedKey === 'licence' ? 'application' : 'licence';

                // Asserting the other scope is absent stops a query leaking across contexts.
                // The paging and ordering fields are required by the transfer validation, and
                // the API's completion ordering is what makes the first row "Latest".
                return (int) $query->{'get' . ucfirst($expectedKey)}() === 42
                    && $query->{'get' . ucfirst($otherKey)}() === null
                    && $query->getStatus() === 'SUCCESS'
                    && $query->getPage() === 1
                    && $query->getLimit() === 100
                    && $query->getSort() === 'completedAt'
                    && $query->getOrder() === 'DESC';
            }))
            ->andReturn($this->okResponse([]));

        $sut->expects('render')->andReturnUsing(static fn(ViewModel $view) => $view);

        $view = $sut->indexAction();

        $this->assertSame([], $view->getVariable('tabs'));
        $this->assertFalse($view->getVariable('hasDocuments'));
    }

    /**
     * Tabs come solely from successful analyses, in the order the API returns them (newest
     * completion first, as the query asks), with the date carried on each analysis. No document
     * list is queried.
     */
    public function testTabsAreBuiltFromAnalysesOnly(): void
    {
        $sut = $this->createSut(LicenceController::class);
        $sut->expects('getIdentifier')->withNoArgs()->andReturn(42);

        $sut->shouldAllowMockingMethod('handleQuery')->expects('handleQuery')
            ->once()
            ->andReturn($this->okResponse([
                ['id' => 2, 'documentId' => 12, 'documentDate' => '2026-02-02 00:00:00', 'completedAt' => '2026-02-03 00:00:00'],
                ['id' => 1, 'documentId' => 11, 'documentDate' => '2026-01-02 00:00:00', 'completedAt' => '2026-01-03 00:00:00'],
                ['id' => 3, 'documentId' => 13, 'documentDate' => null, 'completedAt' => '2025-12-01 00:00:00'],
            ]));

        $sut->expects('render')->andReturnUsing(static fn(ViewModel $view) => $view);

        $view = $sut->indexAction();
        $tabs = $view->getVariable('tabs');

        $this->assertTrue($view->getVariable('hasDocuments'));
        $this->assertSame(['latest', 'analysis-1', 'analysis-3'], array_column($tabs, 'id'));
        $this->assertSame(['lva-financial-evidence-assessment-tab-latest', '02/01/2026', 'lva-financial-evidence-assessment-tab-unknown-date'], array_column($tabs, 'label'));
        // Only the latest tab swaps its label: it reads as its date like the others once deselected.
        $this->assertSame(['02/02/2026', null, null], array_column($tabs, 'unselectedLabel'));
        $this->assertSame('02/02/2026', $tabs[0]['date']);
    }

    /**
     * A latest analysis with no document date still needs something to show once deselected,
     * and it should match what an older tab without a date shows.
     */
    public function testLatestTabWithoutADateFallsBackToUnknownDateWhenUnselected(): void
    {
        $sut = $this->createSut(LicenceController::class);
        $sut->expects('getIdentifier')->withNoArgs()->andReturn(42);

        $sut->shouldAllowMockingMethod('handleQuery')->expects('handleQuery')
            ->once()
            ->andReturn($this->okResponse([
                ['id' => 2, 'documentId' => 12, 'documentDate' => null, 'completedAt' => '2026-02-03 00:00:00'],
            ]));

        $sut->expects('render')->andReturnUsing(static fn(ViewModel $view) => $view);

        $tabs = $sut->indexAction()->getVariable('tabs');

        $this->assertSame('lva-financial-evidence-assessment-tab-latest', $tabs[0]['label']);
        $this->assertSame('lva-financial-evidence-assessment-tab-unknown-date', $tabs[0]['unselectedLabel']);
    }

    /**
     * Each tab carries its panel content from the mapper: the document link, the summary rows
     * built from the API's normalised result, and the issue count. The mapper has its own tests;
     * this proves the controller feeds it the analysis and keeps what it returns.
     */
    public function testTabsCarryTheMappedAssessmentContent(): void
    {
        $sut = $this->createSut(ApplicationController::class);
        $sut->expects('getIdentifier')->withNoArgs()->andReturn(42);

        $sut->shouldAllowMockingMethod('handleQuery')->expects('handleQuery')
            ->once()
            ->andReturn($this->okResponse([
                [
                    'id' => 2,
                    'documentId' => 12,
                    'documentDescription' => 'August statement',
                    'documentFilename' => null,
                    'documentDate' => '2026-02-02 00:00:00',
                    'completedAt' => '2026-02-03 00:00:00',
                    'resultNormalised' => [
                        'version' => 1,
                        'rows' => [
                            'bank' => ['flag' => null, 'remark' => null, 'value' => 'Example Bank', 'checks' => []],
                            'name' => ['flag' => 'fail', 'remark' => 'Wrong entity.', 'value' => 'Someone', 'checks' => []],
                            // A flagged row missing from the payload reads as skipped (an issue), so the rest pass.
                            'authenticity' => ['flag' => 'pass', 'remark' => null, 'value' => null, 'checks' => []],
                            'statementDate' => ['flag' => 'pass', 'remark' => null, 'value' => null, 'checks' => []],
                            'statementPeriod' => ['flag' => 'pass', 'remark' => null, 'value' => null, 'checks' => []],
                            'averageFunds' => ['flag' => 'pass', 'remark' => null, 'value' => null, 'checks' => []],
                            'largeDeposit' => ['flag' => 'pass', 'remark' => null, 'value' => null, 'checks' => []],
                        ],
                    ],
                ],
                // A stored report the API could not normalise still gets a tab.
                ['id' => 1, 'documentId' => 11, 'documentDate' => null, 'completedAt' => '2026-01-03 00:00:00', 'resultNormalised' => null],
            ]));

        $sut->expects('render')->andReturnUsing(static fn(ViewModel $view) => $view);

        $tabs = $sut->indexAction()->getVariable('tabs');

        $this->assertSame(['id' => 12, 'name' => 'August statement'], $tabs[0]['document']);
        $this->assertTrue($tabs[0]['hasAssessment']);
        $this->assertCount(8, $tabs[0]['rows']);
        $this->assertSame('Example Bank', $tabs[0]['rows'][0]['value']);
        $this->assertSame('FAIL', $tabs[0]['rows'][3]['flag']);
        $this->assertSame(1, $tabs[0]['issueCount']);

        $this->assertFalse($tabs[1]['hasAssessment']);
        $this->assertSame([], $tabs[1]['rows']);
    }

    /** A failed API call shows no tabs rather than erroring the page. */
    public function testFailedAnalysisQueryShowsNoTabs(): void
    {
        $sut = $this->createSut(ApplicationController::class);
        $sut->expects('getIdentifier')->withNoArgs()->andReturn(42);

        $response = m::mock(CqrsResponse::class);
        $response->expects('isOk')->withNoArgs()->andReturnFalse();
        $sut->shouldAllowMockingMethod('handleQuery')->expects('handleQuery')->andReturn($response);
        $sut->expects('render')->andReturnUsing(static fn(ViewModel $view) => $view);

        $this->assertSame([], $sut->indexAction()->getVariable('tabs'));
    }

    /** The view renders the review form built by the form helper, CSRF element included. */
    public function testViewCarriesTheReviewForm(): void
    {
        $reviewForm = m::mock(Form::class);

        $sut = $this->createSut(ApplicationController::class, null, $reviewForm);
        $sut->expects('getIdentifier')->withNoArgs()->andReturn(42);
        $sut->shouldAllowMockingMethod('handleQuery')->expects('handleQuery')->andReturn($this->okResponse([]));
        $sut->expects('render')->andReturnUsing(static fn(ViewModel $view) => $view);

        $this->assertSame($reviewForm, $sut->indexAction()->getVariable('reviewForm'));
    }

    public static function assessmentStatusProvider(): \Iterator
    {
        // A decided review cannot be accepted again; anything undecided still can.
        yield 'approved' => ['APPROVED', 'lva-financial-evidence-assessment-status-approved', 'govuk-tag--green', false];
        yield 'rejected' => ['REJECTED', 'lva-financial-evidence-assessment-status-rejected', 'govuk-tag--red', false];
        yield 'pending' => ['PENDING', 'lva-financial-evidence-assessment-status-pending', 'govuk-tag--grey', true];
        yield 'not reviewed' => [null, 'lva-financial-evidence-assessment-status-unknown', 'govuk-tag--grey', true];
        yield 'unrecognised' => ['SOMETHING_ELSE', 'lva-financial-evidence-assessment-status-unknown', 'govuk-tag--grey', true];
    }

    #[DataProvider('assessmentStatusProvider')]
    public function testTabsCarryTheCaseworkerReview(
        ?string $assessmentStatus,
        string $expectedStatus,
        string $expectedTag,
        bool $expectedCanReview
    ): void {
        $sut = $this->createSut(ApplicationController::class);
        $sut->expects('getIdentifier')->withNoArgs()->andReturn(42);
        $sut->shouldAllowMockingMethod('handleQuery')->expects('handleQuery')->andReturn($this->okResponse([
            $this->assessedAnalysis(9, 'pass', $assessmentStatus),
        ]));
        $sut->expects('render')->andReturnUsing(static fn(ViewModel $view) => $view);

        $tab = $sut->indexAction()->getVariable('tabs')[0];

        $this->assertSame(9, $tab['analysisId']);
        $this->assertSame($expectedStatus, $tab['status']);
        $this->assertSame($expectedTag, $tab['statusTag']);
        $this->assertSame($expectedCanReview, $tab['canReview']);
    }

    /** Without an assessment there is nothing to decide on, so the review is not offered. */
    public function testTabWithoutAnAssessmentCannotBeReviewed(): void
    {
        $sut = $this->createSut(ApplicationController::class);
        $sut->expects('getIdentifier')->withNoArgs()->andReturn(42);
        $sut->shouldAllowMockingMethod('handleQuery')->expects('handleQuery')->andReturn($this->okResponse([
            ['id' => 9, 'documentId' => 12, 'documentDate' => null, 'resultNormalised' => null],
        ]));
        $sut->expects('render')->andReturnUsing(static fn(ViewModel $view) => $view);

        $this->assertFalse($sut->indexAction()->getVariable('tabs')[0]['canReview']);
    }

    /**
     * Accepting sends the API the analysis id and nothing else: no status, no context, nothing
     * posted beyond the id. The API decides the outcome and the page reports what it decided.
     */
    public static function contextClassProvider(): \Iterator
    {
        foreach (self::contextProvider() as $name => [$class]) {
            yield $name => [$class];
        }
    }

    #[DataProvider('contextClassProvider')]
    public function testAcceptSendsOnlyTheAnalysisIdAndReportsTheApiOutcome(string $class): void
    {
        $flashMessenger = m::mock(FlashMessengerHelperService::class);
        $flashMessenger->expects('addSuccessMessage')->with('lva-financial-evidence-assessment-message-accepted-approved')
            ->andReturnNull();

        $post = [
            'analysisId' => '9',
            'review' => AbstractFinancialEvidenceAssessmentController::REVIEW_ACCEPT,
            'application' => '666',
            'licence' => '666',
            'status' => 'REJECTED',
        ];

        $sut = $this->createSut($class, $flashMessenger, $this->reviewForm($post, true));
        $sut->expects('getIdentifier')->withNoArgs()->andReturn(42);
        $sut->shouldReceive('getRequest')->withNoArgs()->twice()->andReturn($this->postRequest($post));
        $sut->shouldAllowMockingMethod('handleQuery')->expects('handleQuery')->andReturn($this->okResponse([
            $this->assessedAnalysis(8, 'pass'),
            // The page's own view of the flags plays no part in the outcome.
            $this->assessedAnalysis(9, 'fail'),
        ]));
        $sut->shouldAllowMockingMethod('handleCommand')->expects('handleCommand')
            ->with(m::on(static fn(AcceptDocumentAnalysisReview $command): bool => $command instanceof AcceptDocumentAnalysisReview
                && $command->getArrayCopy() === ['id' => 9]))
            ->andReturn($this->commandResponse(true, 'APPROVED'));
        $response = $this->expectRedirectToRefresh($sut);

        $this->assertSame($response, $sut->indexAction());
    }

    public static function outcomeProvider(): \Iterator
    {
        yield 'approved' => [
            true,
            'APPROVED',
            'addSuccessMessage',
            'lva-financial-evidence-assessment-message-accepted-approved',
        ];
        yield 'rejected' => [
            true,
            'REJECTED',
            'addWarningMessage',
            'lva-financial-evidence-assessment-message-accepted-rejected',
        ];
        yield 'api refused it' => [false, null, 'addErrorMessage', 'lva-financial-evidence-assessment-message-review-not-recorded'];
        yield 'api reported no outcome' => [true, null, 'addErrorMessage', 'lva-financial-evidence-assessment-message-review-not-recorded'];
        yield 'api reported an outcome this app does not know' => [
            true,
            'SOMETHING_ELSE',
            'addErrorMessage',
            'lva-financial-evidence-assessment-message-review-not-recorded',
        ];
    }

    #[DataProvider('outcomeProvider')]
    public function testAcceptReportsTheOutcome(bool $ok, ?string $status, string $flashMethod, string $message): void
    {
        $flashMessenger = m::mock(FlashMessengerHelperService::class);
        $flashMessenger->expects($flashMethod)->with($message)->andReturnNull();

        $post = ['analysisId' => '9', 'review' => AbstractFinancialEvidenceAssessmentController::REVIEW_ACCEPT];

        $sut = $this->createSut(ApplicationController::class, $flashMessenger, $this->reviewForm($post, true));
        $sut->shouldAllowMockingMethod('handleCommand')->expects('handleCommand')->andReturn($this->commandResponse($ok, $status));
        $sut->expects('getIdentifier')->withNoArgs()->andReturn(42);
        $sut->shouldReceive('getRequest')->withNoArgs()->twice()->andReturn($this->postRequest($post));
        $sut->shouldAllowMockingMethod('handleQuery')->expects('handleQuery')->andReturn($this->okResponse([$this->assessedAnalysis(9, 'pass')]));
        $response = $this->expectRedirectToRefresh($sut);

        $this->assertSame($response, $sut->indexAction());
    }

    /** An analysis that is not on this page (another application's, or not successful) is not sent. */
    public function testAcceptForAnAnalysisNotOnThePageSendsNothing(): void
    {
        $flashMessenger = m::mock(FlashMessengerHelperService::class);
        $flashMessenger->expects('addUnknownError')->withNoArgs()->andReturnNull();

        $post = ['analysisId' => '9', 'review' => AbstractFinancialEvidenceAssessmentController::REVIEW_ACCEPT];

        $sut = $this->createSut(ApplicationController::class, $flashMessenger, $this->reviewForm($post, true));
        $sut->shouldAllowMockingMethod('handleCommand')->shouldNotReceive('handleCommand');
        $sut->expects('getIdentifier')->withNoArgs()->andReturn(42);
        $sut->shouldReceive('getRequest')->withNoArgs()->twice()->andReturn($this->postRequest($post));
        $sut->shouldAllowMockingMethod('handleQuery')->expects('handleQuery')->andReturn($this->okResponse([$this->assessedAnalysis(8, 'pass')]));
        $response = $this->expectRedirectToRefresh($sut);

        $this->assertSame($response, $sut->indexAction());
    }

    public function testAcceptWithoutAnAssessmentSendsNothing(): void
    {
        $flashMessenger = m::mock(FlashMessengerHelperService::class);
        $flashMessenger->expects('addErrorMessage')->with('lva-financial-evidence-assessment-message-no-assessment')
            ->andReturnNull();

        $post = ['analysisId' => '9', 'review' => AbstractFinancialEvidenceAssessmentController::REVIEW_ACCEPT];

        $sut = $this->createSut(ApplicationController::class, $flashMessenger, $this->reviewForm($post, true));
        $sut->shouldAllowMockingMethod('handleCommand')->shouldNotReceive('handleCommand');
        $sut->expects('getIdentifier')->withNoArgs()->andReturn(42);
        $sut->shouldReceive('getRequest')->withNoArgs()->twice()->andReturn($this->postRequest($post));
        $sut->shouldAllowMockingMethod('handleQuery')->expects('handleQuery')->andReturn($this->okResponse([
            ['id' => 9, 'documentId' => 12, 'documentDate' => null, 'resultNormalised' => null],
        ]));
        $response = $this->expectRedirectToRefresh($sut);

        $this->assertSame($response, $sut->indexAction());
    }

    public static function rejectedPostProvider(): \Iterator
    {
        // The form is valid, but the post asks for no review action, or one not supported yet.
        yield 'no review action' => [['analysisId' => '9'], true];
        yield 'unknown review action' => [['analysisId' => '9', 'review' => 'reject'], true];
        // The form's validation (e.g. a missing or non-numeric analysis id) fails.
        yield 'invalid form' => [['analysisId' => '9 OR 1=1', 'review' => 'accept'], false];
    }

    /** A post the page did not build sends nothing. */
    #[DataProvider('rejectedPostProvider')]
    public function testRejectedPostSendsNothing(array $post, bool $formIsValid): void
    {
        $flashMessenger = m::mock(FlashMessengerHelperService::class);
        $flashMessenger->expects('addUnknownError')->withNoArgs()->andReturnNull();

        $sut = $this->createSut(ApplicationController::class, $flashMessenger, $this->reviewForm($post, $formIsValid));
        $sut->shouldReceive('getRequest')->withNoArgs()->twice()->andReturn($this->postRequest($post));
        $sut->shouldAllowMockingMethod('handleQuery')->shouldNotReceive('handleQuery');
        $sut->shouldAllowMockingMethod('handleCommand')->shouldNotReceive('handleCommand');
        $response = $this->expectRedirectToRefresh($sut);

        $this->assertSame($response, $sut->indexAction());
    }

    /**
     * The API's refusal to approve is recognised by its error key, whatever text comes with it,
     * and shown through this page's own translation key, which says what to do next.
     */
    public static function approvalRefusalProvider(): \Iterator
    {
        yield 'api wording' => ['Wording from the API', AbstractFinancialEvidenceAssessmentController::MSG_UNCHANGED_ISSUES];
        yield 'no usable wording' => [['unexpected' => 'shape'], AbstractFinancialEvidenceAssessmentController::MSG_UNCHANGED_ISSUES];
    }

    #[DataProvider('approvalRefusalProvider')]
    public function testRefusedApprovalShowsWhatToDoNext(mixed $apiMessage, string $expected): void
    {
        $flashMessenger = m::mock(FlashMessengerHelperService::class);
        $flashMessenger->expects('addErrorMessage')->with($expected)->andReturnNull();

        $response = $this->decide(
            $flashMessenger,
            $this->refusal([AbstractFinancialEvidenceAssessmentController::ERR_UNCHANGED_ISSUES => $apiMessage])
        );

        $this->assertInstanceOf(Response::class, $response);
    }

    public function testOtherRefusalsReadAsNotRecorded(): void
    {
        $flashMessenger = m::mock(FlashMessengerHelperService::class);
        $flashMessenger->expects('addErrorMessage')->with('lva-financial-evidence-assessment-message-decision-not-recorded')
            ->andReturnNull();

        $this->decide($flashMessenger, $this->refusal(['SOMETHING_ELSE' => 'Not for the caseworker']));
    }

    public function testTheRefusalIsShownThroughItsTranslationKey(): void
    {
        $this->assertSame(
            'lva-financial-evidence-assessment-error-unchanged-issues',
            AbstractFinancialEvidenceAssessmentController::MSG_UNCHANGED_ISSUES
        );
    }

    #[DataProvider('contextProvider')]
    public function testFactoryCreatesEachContext(string $class, string $scopeKey): void
    {
        $formHelper = m::mock(FormHelperService::class);
        $container = m::mock(ContainerInterface::class);
        $container->expects('get')->with(NiTextTranslation::class)->andReturn(m::mock(NiTextTranslation::class));
        $container->expects('get')->with(AuthorizationService::class)->andReturn(m::mock(AuthorizationService::class));
        $container->expects('get')->with(StringHelperService::class)->andReturn(new StringHelperService());
        $container->expects('get')->with(RestrictionHelperService::class)->andReturn(m::mock(RestrictionHelperService::class));
        $container->expects('get')->with(FlashMessengerHelperService::class)->andReturn(m::mock(FlashMessengerHelperService::class));
        $container->expects('get')->with(FormHelperService::class)->andReturn($formHelper);
        $container->expects('get')->with(TableFactory::class)->andReturn(m::mock(TableFactory::class));
        $container->expects('get')->with('navigation')->andReturn([]);

        $controller = (new FinancialEvidenceAssessmentControllerFactory())($container, $class);

        $this->assertInstanceOf($class, $controller);
        // Proves each concrete controller's $lva maps to the scope the API query will use.
        $this->assertSame(
            $scopeKey,
            (new \ReflectionMethod($controller, 'getIdentifierIndex'))->invoke($controller)
        );

        if ($controller instanceof LicenceController) {
            // Exercise the trait through the real factory so a missing dependency cannot hide behind a mock.
            $form = m::mock(Form::class);
            $formHelper->expects('createForm')->with('HeaderSearch', false, false)->andReturn($form);
            $form->expects('bind')->with(m::on(
                static fn(Container $session): bool => $session instanceof Container && $session->getName() === 'search'
            ))->andReturnNull();

            $this->assertSame($form, $controller->getSearchForm());
            // Reusing the form preserves the header search query without rebinding the session.
            $this->assertSame($form, $controller->getSearchForm());
        }
    }

    public function testFactoryRejectsUnrelatedClasses(): void
    {
        $this->expectException(ServiceNotCreatedException::class);

        (new FinancialEvidenceAssessmentControllerFactory())(m::mock(ContainerInterface::class), \stdClass::class);
    }

    // ---- changeReviewAction ----

    public function testChangeReviewForAnAnalysisNotOnThePageGoesBackToTheTabs(): void
    {
        $flash = m::mock(FlashMessengerHelperService::class);
        $flash->expects('addUnknownError')->withNoArgs()->andReturnNull();

        $sut = $this->createSut(ApplicationController::class, $flash);
        $sut->shouldAllowMockingMethod('params')->expects('params')->with('child_id')->andReturn('9');
        $sut->expects('getIdentifier')->withNoArgs()->andReturn(42);
        $sut->shouldAllowMockingMethod('handleQuery')->expects('handleQuery')->andReturn($this->okResponse([$this->assessedAnalysis(8, 'fail')]));
        $response = new Response();
        $sut->expects('redirectToIndex')->withNoArgs()->andReturn($response);

        $this->assertSame($response, $sut->changeReviewAction());
    }

    public function testChangeReviewWithoutAnAssessmentGoesBackToTheTabs(): void
    {
        $flash = m::mock(FlashMessengerHelperService::class);
        $flash->expects('addErrorMessage')->with('lva-financial-evidence-assessment-message-no-assessment')
            ->andReturnNull();

        $sut = $this->createSut(ApplicationController::class, $flash);
        $sut->shouldAllowMockingMethod('params')->expects('params')->with('child_id')->andReturn('9');
        $sut->expects('getIdentifier')->withNoArgs()->andReturn(42);
        $sut->shouldAllowMockingMethod('handleQuery')->expects('handleQuery')->andReturn($this->okResponse([
            ['id' => 9, 'documentId' => 12, 'documentDate' => null, 'resultNormalised' => null],
        ]));
        $response = new Response();
        $sut->expects('redirectToIndex')->withNoArgs()->andReturn($response);

        $this->assertSame($response, $sut->changeReviewAction());
    }

    public function testChangeReviewShowsIssuesPassesAndBothForms(): void
    {
        $analysisIdElement = m::mock(ElementInterface::class);
        $analysisIdElement->expects('setValue')->with('9')->andReturnNull();
        $decisionForm = m::mock(Form::class);
        $decisionForm->expects('get')->with('analysisId')->andReturn($analysisIdElement);
        $overrideForm = m::mock(Form::class);
        $passOverrideForm = m::mock(Form::class);

        $formHelper = m::mock(FormHelperService::class);
        $formHelper->expects('createForm')->with(FinancialEvidenceIssueOverride::class, true, false)->andReturn($overrideForm);
        $formHelper->expects('createForm')->with(FinancialEvidencePassOverride::class, true, false)->andReturn($passOverrideForm);
        $formHelper->expects('createForm')->with(FinancialEvidenceDecision::class, true, false)->andReturn($decisionForm);

        $analysis = $this->assessedAnalysis(9, 'fail');
        $expectedPage = ReviewPageMapper::mapFromAnalysis($analysis);

        $tableFactory = m::mock(TableFactory::class);
        $tableFactory->expects('prepareTable')
            ->with('financial-evidence-assessment-passes', $expectedPage['passes'])
            ->andReturn('rendered-table');

        $url = m::mock(Url::class);
        $url->expects('fromRoute')
            ->with('lva-application/financial_evidence_assessment', [], [], true)
            ->andReturn('/back');

        $sut = $this->createSut(ApplicationController::class, null, null, $formHelper, $tableFactory);
        $sut->shouldAllowMockingMethod('params')->expects('params')->with('child_id')->andReturn('9');
        $sut->expects('getIdentifier')->withNoArgs()->andReturn(42);
        $sut->shouldReceive('getRequest')->withNoArgs()->twice()->andReturn(new Request());
        $sut->shouldAllowMockingMethod('handleQuery')->expects('handleQuery')->andReturn($this->okResponse([$analysis]));
        $sut->shouldAllowMockingMethod('url')->expects('url')->withNoArgs()->andReturn($url);
        $sut->expects('render')->andReturnUsing(static fn(ViewModel $view) => $view);

        $view = $sut->changeReviewAction();

        $this->assertSame('sections/lva/financial-evidence-assessment-change-review', $view->getTemplate());
        $this->assertSame(9, $view->getVariable('analysisId'));
        $this->assertSame($expectedPage['issues'], $view->getVariable('issues'));
        $this->assertSame($expectedPage['passes'], $view->getVariable('passes'));
        $this->assertSame($expectedPage['passCount'], $view->getVariable('passCount'));
        $this->assertSame('rendered-table', $view->getVariable('passesTable'));
        $this->assertFalse($view->getVariable('showPassOverride'));
        $this->assertSame($overrideForm, $view->getVariable('overrideForm'));
        $this->assertSame($passOverrideForm, $view->getVariable('passOverrideForm'));
        $this->assertSame($decisionForm, $view->getVariable('decisionForm'));
        $this->assertSame('/back', $view->getVariable('backUrl'));
    }

    /** ?view=passes switches the page to showing the passes with their own change-to-fail forms. */
    public function testChangeReviewWithViewPassesQuerySetsShowPassOverride(): void
    {
        $analysisIdElement = m::mock(ElementInterface::class);
        $analysisIdElement->expects('setValue')->with('9')->andReturnSelf();
        $decisionForm = m::mock(Form::class);
        $decisionForm->expects('get')->with('analysisId')->andReturn($analysisIdElement);

        $formHelper = m::mock(FormHelperService::class);
        $formHelper->expects('createForm')->with(FinancialEvidenceIssueOverride::class, true, false)->andReturn(m::mock(Form::class));
        $formHelper->expects('createForm')->with(FinancialEvidencePassOverride::class, true, false)->andReturn(m::mock(Form::class));
        $formHelper->expects('createForm')->with(FinancialEvidenceDecision::class, true, false)->andReturn($decisionForm);

        $tableFactory = m::mock(TableFactory::class);
        $tableFactory->expects('prepareTable')->andReturn('rendered-table');

        $request = new Request();
        $request->setQuery(new Parameters(['view' => 'passes']));

        $sut = $this->createSut(ApplicationController::class, null, null, $formHelper, $tableFactory);
        $sut->shouldAllowMockingMethod('params')->expects('params')->with('child_id')->andReturn('9');
        $sut->expects('getIdentifier')->withNoArgs()->andReturn(42);
        $sut->shouldReceive('getRequest')->withNoArgs()->twice()->andReturn($request);
        $sut->shouldAllowMockingMethod('handleQuery')->expects('handleQuery')->andReturn($this->okResponse([$this->assessedAnalysis(9, 'fail')]));
        $sut->shouldAllowMockingMethod('url')->expects('url')->andReturn(m::mock(Url::class)->allows('fromRoute')->andReturn('/back')->getMock());
        $sut->expects('render')->andReturnUsing(static fn(ViewModel $view) => $view);

        $view = $sut->changeReviewAction();

        $this->assertTrue($view->getVariable('showPassOverride'));
    }

    /** A post that names neither of the page's three buttons sends nothing. */
    public function testChangeReviewPostWithNeitherButtonSendsNothing(): void
    {
        $flash = m::mock(FlashMessengerHelperService::class);
        $flash->expects('addUnknownError')->withNoArgs()->andReturnNull();

        $formHelper = m::mock(FormHelperService::class);
        $formHelper->shouldReceive('createForm')->times(3)->andReturn(m::mock(Form::class));

        $sut = $this->createSut(ApplicationController::class, $flash, null, $formHelper);
        $sut->shouldAllowMockingMethod('params')->expects('params')->with('child_id')->andReturn('9');
        $sut->expects('getIdentifier')->withNoArgs()->andReturn(42);
        $sut->shouldReceive('getRequest')->withNoArgs()->times(3)->andReturn($this->postRequest(['analysisId' => '9']));
        $sut->shouldAllowMockingMethod('handleQuery')->expects('handleQuery')->andReturn($this->okResponse([$this->assessedAnalysis(9, 'fail')]));
        $sut->shouldAllowMockingMethod('handleCommand')->shouldNotReceive('handleCommand');
        $response = $this->expectRedirectBackToChangeReview($sut);

        $this->assertSame($response, $sut->changeReviewAction());
    }

    // ---- processOverride: fail or skipped to pass ----

    public function testOverrideSendsTheRowAndReasonAndReportsSuccess(): void
    {
        $post = ['analysisId' => '9', 'row' => 'largeDeposit', 'changeRecommendation' => 'Y', 'comment' => 'Checked by hand'];
        $flash = m::mock(FlashMessengerHelperService::class);
        $flash->expects('addSuccessMessage')->with('lva-financial-evidence-assessment-message-changed-to-pass')
            ->andReturnNull();

        $sut = $this->createSut(ApplicationController::class, $flash);
        $sut->shouldReceive('getRequest')->withNoArgs()->twice()->andReturn($this->postRequest($post));
        $sut->shouldAllowMockingMethod('handleCommand')->expects('handleCommand')
            ->with(m::on(static fn(OverrideDocumentAnalysisFlag $c): bool => $c instanceof OverrideDocumentAnalysisFlag
                && (int)$c->getId() === 9 && $c->getRow() === 'largeDeposit' && $c->getComment() === 'Checked by hand'
                && $c->getChangeRecommendation() === 'Y'))
            ->andReturn($this->commandResponse(true, null));
        $response = $this->expectRedirectBackToChangeReview($sut);

        $this->assertSame($response, $this->override($sut, $post, true));
    }

    public function testOverrideRefusedByTheApiReadsAsNotRecorded(): void
    {
        $post = ['analysisId' => '9', 'row' => 'largeDeposit', 'changeRecommendation' => 'Y', 'comment' => 'Because'];
        $flash = m::mock(FlashMessengerHelperService::class);
        $flash->expects('addErrorMessage')->with('lva-financial-evidence-assessment-message-change-not-recorded')
            ->andReturnNull();

        $sut = $this->createSut(ApplicationController::class, $flash);
        $sut->shouldReceive('getRequest')->withNoArgs()->twice()->andReturn($this->postRequest($post));
        $sut->shouldAllowMockingMethod('handleCommand')->expects('handleCommand')->andReturn($this->commandResponse(false, null));
        $this->expectRedirectBackToChangeReview($sut);

        $this->override($sut, $post, true);
    }

    public function testOverrideChoosingNoChangesNothing(): void
    {
        $post = ['analysisId' => '9', 'row' => 'largeDeposit', 'changeRecommendation' => 'N', 'comment' => ''];

        $sut = $this->createSut(ApplicationController::class);
        $sut->shouldReceive('getRequest')->withNoArgs()->twice()->andReturn($this->postRequest($post));
        $sut->shouldAllowMockingMethod('handleCommand')->shouldNotReceive('handleCommand');
        $this->expectRedirectBackToChangeReview($sut);

        $this->override($sut, $post, true);
    }

    /** "No" with a reason still given is saved as a note: the flag is not changed. */
    public function testOverrideChoosingNoWithAReasonSavesANote(): void
    {
        $post = ['analysisId' => '9', 'row' => 'largeDeposit', 'changeRecommendation' => 'N', 'comment' => 'Just a note'];
        $flash = m::mock(FlashMessengerHelperService::class);
        $flash->expects('addSuccessMessage')->with('lva-financial-evidence-assessment-message-comment-saved')
            ->andReturnNull();

        $sut = $this->createSut(ApplicationController::class, $flash);
        $sut->shouldReceive('getRequest')->withNoArgs()->twice()->andReturn($this->postRequest($post));
        $sut->shouldAllowMockingMethod('handleCommand')->expects('handleCommand')
            ->with(m::on(static fn(OverrideDocumentAnalysisFlag $c): bool => $c instanceof OverrideDocumentAnalysisFlag
                && $c->getComment() === 'Just a note' && $c->getChangeRecommendation() === 'N'))
            ->andReturn($this->commandResponse(true, null));
        $response = $this->expectRedirectBackToChangeReview($sut);

        $this->assertSame($response, $this->override($sut, $post, true));
    }

    /**
     * The form holds the reason rule (and every other rule the caseworker can fall foul of). When
     * it does not validate on their fields, nothing is flashed or sent and the page is drawn
     * again for that issue, with the form's own messages.
     */
    public function testOverrideWithoutAReasonShowsTheFormsErrorOnTheIssue(): void
    {
        $post = ['analysisId' => '9', 'row' => 'largeDeposit', 'changeRecommendation' => 'Y', 'comment' => ''];
        $form = $this->reviewForm($post, false, ['comment' => ['lva-financial-evidence-assessment-error-reason-required']]);

        $sut = $this->createSut(ApplicationController::class, m::mock(FlashMessengerHelperService::class));
        $sut->expects('getRequest')->withNoArgs()->andReturn($this->postRequest($post));
        $sut->shouldAllowMockingMethod('handleCommand')->shouldNotReceive('handleCommand');
        $sut->shouldAllowMockingMethod('redirect')->shouldNotReceive('redirect');

        $this->assertNull($this->override($sut, $post, false, null, $form));
        $this->assertSame('largeDeposit', $this->overrideErrorRow($sut));
    }

    /**
     * Whether a reason is needed depends on the analyser's own flag for the check, which the
     * controller gives the form from the page it built - whatever the post says.
     */
    #[DataProvider('analyserFlagProvider')]
    public function testOverrideGivesTheFormTheChecksAnalyserFlag(string $journey, string $flag, string $expected): void
    {
        $post = [
            'analysisId' => '9',
            'row' => 'largeDeposit',
            'changeRecommendation' => 'N',
            'comment' => '',
            FinancialEvidenceOverrideRules::CONTEXT_ANALYSER_FLAG => 'SKIPPED',
        ];

        $form = m::mock(Form::class);
        $form->expects('setData')->with(m::on(
            static fn(array $data): bool => $data[FinancialEvidenceOverrideRules::CONTEXT_ANALYSER_FLAG] === $expected
        ))->andReturnNull();
        $form->expects('isValid')->withNoArgs()->andReturnFalse();
        $form->expects('getMessages')->withNoArgs()->andReturn(['comment' => ['x']]);

        $sut = $this->createSut(ApplicationController::class, m::mock(FlashMessengerHelperService::class));
        $sut->expects('getRequest')->withNoArgs()->andReturn($this->postRequest($post));

        $page = ReviewPageMapper::mapFromAnalysis($this->assessedAnalysis(9, $flag));

        $this->assertNull((new \ReflectionMethod($sut, 'processOverride'))->invoke($sut, $journey, $form, 9, $page));
    }

    public static function analyserFlagProvider(): \Iterator
    {
        yield 'a fail' => [AbstractFinancialEvidenceAssessmentController::CHANGE_OVERRIDE, 'fail', 'FAIL'];
        yield 'a skipped check' => [AbstractFinancialEvidenceAssessmentController::CHANGE_OVERRIDE, 'skipped', 'SKIPPED'];
        yield 'a pass' => [AbstractFinancialEvidenceAssessmentController::CHANGE_OVERRIDE_PASS, 'pass', 'PASS'];
    }

    /** A skipped check (nothing was found to assess) does not need a reason to change it. */
    public function testOverrideWithoutAReasonOnASkippedCheckIsAllowed(): void
    {
        $post = ['analysisId' => '9', 'row' => 'largeDeposit', 'changeRecommendation' => 'Y', 'comment' => ''];
        $flash = m::mock(FlashMessengerHelperService::class);
        $flash->expects('addSuccessMessage')->with('lva-financial-evidence-assessment-message-changed-to-pass')
            ->andReturnNull();

        $sut = $this->createSut(ApplicationController::class, $flash);
        $sut->shouldReceive('getRequest')->withNoArgs()->twice()->andReturn($this->postRequest($post));
        $sut->shouldAllowMockingMethod('handleCommand')->expects('handleCommand')
            ->with(m::on(static fn(OverrideDocumentAnalysisFlag $c): bool => $c instanceof OverrideDocumentAnalysisFlag && $c->getComment() === ''))
            ->andReturn($this->commandResponse(true, null));
        $response = $this->expectRedirectBackToChangeReview($sut);

        $this->assertSame($response, $this->override($sut, $post, true, $this->assessedAnalysis(9, 'skipped')));
    }

    /** An invalid form the caseworker cannot put right (no message on their fields) reads as an unknown error. */
    public function testOverrideWithAnInvalidFormThatIsNotTheirsToFixReadsAsUnknownError(): void
    {
        $post = ['analysisId' => 'x', 'row' => 'largeDeposit', 'changeRecommendation' => 'N'];
        $flash = m::mock(FlashMessengerHelperService::class);
        $flash->expects('addUnknownError')->withNoArgs()->andReturnNull();

        $sut = $this->createSut(ApplicationController::class, $flash);
        $sut->shouldReceive('getRequest')->withNoArgs()->twice()->andReturn($this->postRequest($post));
        $sut->shouldAllowMockingMethod('handleCommand')->shouldNotReceive('handleCommand');
        $this->expectRedirectBackToChangeReview($sut);

        $this->override($sut, $post, false);
        $this->assertNull($this->overrideErrorRow($sut));
    }

    /** The posted analysis must be the one the page was opened for. */
    public function testOverrideForAnotherAnalysisSendsNothing(): void
    {
        $post = ['analysisId' => '10', 'row' => 'largeDeposit', 'changeRecommendation' => 'Y', 'comment' => 'x'];
        $flash = m::mock(FlashMessengerHelperService::class);
        $flash->expects('addUnknownError')->withNoArgs()->andReturnNull();

        $sut = $this->createSut(ApplicationController::class, $flash);
        $sut->shouldReceive('getRequest')->withNoArgs()->twice()->andReturn($this->postRequest($post));
        $sut->shouldAllowMockingMethod('handleCommand')->shouldNotReceive('handleCommand');
        $this->expectRedirectBackToChangeReview($sut);

        $this->override($sut, $post, true);
    }

    public static function unchangeableRowProvider(): \Iterator
    {
        yield 'not an issue' => ['bank'];
        yield 'unknown' => ['nonsense'];
    }

    /** A row that is not an issue on this page (a pass, or made up) is a stale or edited form: nothing is sent. */
    #[DataProvider('unchangeableRowProvider')]
    public function testOverrideOfARowThatCannotBeChangedSendsNothing(string $row): void
    {
        $post = ['analysisId' => '9', 'row' => $row, 'changeRecommendation' => 'Y', 'comment' => 'x'];
        $flash = m::mock(FlashMessengerHelperService::class);
        $flash->expects('addUnknownError')->withNoArgs()->andReturnNull();

        $sut = $this->createSut(ApplicationController::class, $flash);
        $sut->shouldReceive('getRequest')->withNoArgs()->twice()->andReturn($this->postRequest($post));
        $sut->shouldAllowMockingMethod('handleCommand')->shouldNotReceive('handleCommand');
        $this->expectRedirectBackToChangeReview($sut);

        $this->override($sut, $post, true, null, $this->untouchedForm());
    }

    /**
     * The answer on an issue can be revisited, like a pass's: the form stays on an issue already
     * changed to a pass, so "Yes" again is sent and replaces the comment.
     */
    public function testOverrideOnAnIssueAlreadyChangedUpdatesTheComment(): void
    {
        $post = ['analysisId' => '9', 'row' => 'name', 'changeRecommendation' => 'Y', 'comment' => 'A better reason'];
        $flash = m::mock(FlashMessengerHelperService::class);
        $flash->expects('addSuccessMessage')->with('lva-financial-evidence-assessment-message-changed-to-pass')
            ->andReturnNull();

        $sut = $this->createSut(ApplicationController::class, $flash);
        $sut->shouldReceive('getRequest')->withNoArgs()->twice()->andReturn($this->postRequest($post));
        $sut->shouldAllowMockingMethod('handleCommand')->expects('handleCommand')
            ->with(m::on(static fn(OverrideDocumentAnalysisFlag $c): bool => $c instanceof OverrideDocumentAnalysisFlag
                && $c->getRow() === 'name' && $c->getChangeRecommendation() === 'Y'
                && $c->getComment() === 'A better reason'))
            ->andReturn($this->commandResponse(true, null));
        $this->expectRedirectBackToChangeReview($sut);

        $this->override($sut, $post, true, $this->analysisWithNameChangedToAPass());
    }

    /** "No" on an issue that was changed to a pass changes it back to the analyser's flag. */
    public function testOverrideChoosingNoOnAChangedIssueChangesItBack(): void
    {
        $post = ['analysisId' => '9', 'row' => 'name', 'changeRecommendation' => 'N', 'comment' => 'Changed in error'];
        $flash = m::mock(FlashMessengerHelperService::class);
        $flash->expects('addSuccessMessage')->with('lva-financial-evidence-assessment-message-changed-back-to-original')
            ->andReturnNull();

        $sut = $this->createSut(ApplicationController::class, $flash);
        $sut->shouldReceive('getRequest')->withNoArgs()->twice()->andReturn($this->postRequest($post));
        $sut->shouldAllowMockingMethod('handleCommand')->expects('handleCommand')
            ->with(m::on(static fn(OverrideDocumentAnalysisFlag $c): bool => $c instanceof OverrideDocumentAnalysisFlag
                && $c->getRow() === 'name' && $c->getChangeRecommendation() === 'N'))
            ->andReturn($this->commandResponse(true, null));
        $this->expectRedirectBackToChangeReview($sut);

        $this->override($sut, $post, true, $this->analysisWithNameChangedToAPass());
    }

    /** "No" with nothing typed on an issue already answered is sent, and the API clears the caseworker's entry. */
    #[DataProvider('answeredIssueProvider')]
    public function testOverrideChoosingNoWithNothingTypedClearsAnAnsweredIssue(string $flag, string $message): void
    {
        $post = ['analysisId' => '9', 'row' => 'name', 'changeRecommendation' => 'N', 'comment' => ''];
        $flash = m::mock(FlashMessengerHelperService::class);
        $flash->expects('addSuccessMessage')->with($message)->andReturnNull();

        $analysis = $this->analysisWithNameChangedToAPass();
        $analysis['resultNormalised']['rows']['name']['flag'] = $flag;

        $sut = $this->createSut(ApplicationController::class, $flash);
        $sut->shouldReceive('getRequest')->withNoArgs()->twice()->andReturn($this->postRequest($post));
        $sut->shouldAllowMockingMethod('handleCommand')->expects('handleCommand')
            ->with(m::on(static fn(OverrideDocumentAnalysisFlag $c): bool => $c instanceof OverrideDocumentAnalysisFlag
                && $c->getRow() === 'name' && $c->getChangeRecommendation() === 'N' && $c->getComment() === ''))
            ->andReturn($this->commandResponse(true, null));
        $this->expectRedirectBackToChangeReview($sut);

        $this->override($sut, $post, true, $analysis);
    }

    public static function answeredIssueProvider(): \Iterator
    {
        yield 'changed to a pass' => ['pass', 'lva-financial-evidence-assessment-message-changed-back-to-original'];
        // The same override with the flag left as a fail is a note.
        yield 'a note' => ['fail', 'lva-financial-evidence-assessment-message-comment-removed'];
    }

    /** Every flagged check failed by the analyser, with "name" since changed to a pass by a caseworker. */
    private function analysisWithNameChangedToAPass(): array
    {
        $analysis = $this->assessedAnalysis(9, 'fail');
        $analysis['resultNormalised']['rows']['name'] = [
            'flag' => 'pass', 'remark' => null, 'value' => null, 'checks' => [],
            'override' => ['originalFlag' => 'fail', 'comment' => 'First reason', 'changedBy' => 'Jo', 'changedOn' => null],
        ];

        return $analysis;
    }


    // ---- processOverride: pass to fail ----

    public function testPassOverrideSendsTheRowAndReasonAndReportsSuccess(): void
    {
        $post = ['analysisId' => '9', 'row' => 'largeDeposit', 'changeRecommendation' => 'Y', 'comment' => 'Checked by hand'];
        $flash = m::mock(FlashMessengerHelperService::class);
        $flash->expects('addSuccessMessage')->with('lva-financial-evidence-assessment-message-changed-to-fail')
            ->andReturnNull();

        $sut = $this->createSut(ApplicationController::class, $flash);
        $sut->shouldReceive('getRequest')->withNoArgs()->twice()->andReturn($this->postRequest($post));
        $sut->shouldAllowMockingMethod('handleCommand')->expects('handleCommand')
            ->with(m::on(static fn(OverridePassedDocumentAnalysisFlag $c): bool => $c instanceof OverridePassedDocumentAnalysisFlag
                && (int)$c->getId() === 9 && $c->getRow() === 'largeDeposit' && $c->getComment() === 'Checked by hand'
                && $c->getChangeRecommendation() === 'Y'))
            ->andReturn($this->commandResponse(true, null));
        $response = $this->expectRedirectBackToChangeReview($sut);

        $this->assertSame($response, $this->passOverride($sut, $post, true));
    }

    public function testPassOverrideRefusedByTheApiReadsAsNotRecorded(): void
    {
        $post = ['analysisId' => '9', 'row' => 'largeDeposit', 'changeRecommendation' => 'Y', 'comment' => 'Because'];
        $flash = m::mock(FlashMessengerHelperService::class);
        $flash->expects('addErrorMessage')->with('lva-financial-evidence-assessment-message-change-not-recorded')
            ->andReturnNull();

        $sut = $this->createSut(ApplicationController::class, $flash);
        $sut->shouldReceive('getRequest')->withNoArgs()->twice()->andReturn($this->postRequest($post));
        $sut->shouldAllowMockingMethod('handleCommand')->expects('handleCommand')->andReturn($this->commandResponse(false, null));
        $this->expectRedirectBackToChangeReview($sut);

        $this->passOverride($sut, $post, true);
    }

    public function testPassOverrideChoosingNoChangesNothing(): void
    {
        $post = ['analysisId' => '9', 'row' => 'largeDeposit', 'changeRecommendation' => 'N', 'comment' => ''];

        $sut = $this->createSut(ApplicationController::class);
        $sut->shouldReceive('getRequest')->withNoArgs()->twice()->andReturn($this->postRequest($post));
        $sut->shouldAllowMockingMethod('handleCommand')->shouldNotReceive('handleCommand');
        $this->expectRedirectBackToChangeReview($sut);

        $this->passOverride($sut, $post, true);
    }

    /** "No" with a reason still given is saved as a note: the flag is not changed. */
    public function testPassOverrideChoosingNoWithAReasonSavesANote(): void
    {
        $post = ['analysisId' => '9', 'row' => 'largeDeposit', 'changeRecommendation' => 'N', 'comment' => 'Just a note'];
        $flash = m::mock(FlashMessengerHelperService::class);
        $flash->expects('addSuccessMessage')->with('lva-financial-evidence-assessment-message-comment-saved')
            ->andReturnNull();

        $sut = $this->createSut(ApplicationController::class, $flash);
        $sut->shouldReceive('getRequest')->withNoArgs()->twice()->andReturn($this->postRequest($post));
        $sut->shouldAllowMockingMethod('handleCommand')->expects('handleCommand')
            ->with(m::on(static fn(OverridePassedDocumentAnalysisFlag $c): bool => $c instanceof OverridePassedDocumentAnalysisFlag
                && $c->getComment() === 'Just a note' && $c->getChangeRecommendation() === 'N'))
            ->andReturn($this->commandResponse(true, null));
        $response = $this->expectRedirectBackToChangeReview($sut);

        $this->assertSame($response, $this->passOverride($sut, $post, true));
    }

    /**
     * The form holds every rule the caseworker can fall foul of, with its message. When it does
     * not validate on the fields they fill in, nothing is flashed, nothing is sent and the page
     * is not redirected: it is drawn again for that check, with the form's own messages.
     */
    #[DataProvider('caseworkerFieldProvider')]
    public function testPassOverrideShowsTheFormsOwnErrorsOnTheCheck(array $messages): void
    {
        $post = ['analysisId' => '9', 'row' => 'largeDeposit', 'changeRecommendation' => 'Y', 'comment' => ''];

        $sut = $this->createSut(ApplicationController::class, m::mock(FlashMessengerHelperService::class));
        $sut->expects('getRequest')->withNoArgs()->andReturn($this->postRequest($post));
        $sut->shouldAllowMockingMethod('handleCommand')->shouldNotReceive('handleCommand');
        $sut->shouldAllowMockingMethod('redirect')->shouldNotReceive('redirect');

        $this->assertNull($this->passOverride($sut, $post, false, null, $this->reviewForm($post, false, $messages)));
        $this->assertSame('largeDeposit', $this->overrideErrorRow($sut));
    }

    public static function caseworkerFieldProvider(): \Iterator
    {
        yield 'no answer' => [['changeRecommendation' => ['lva-financial-evidence-assessment-error-answer-required']]];
        yield 'no reason' => [['comment' => ['lva-financial-evidence-assessment-error-reason-required']]];
        yield 'too long' => [['comment' => ['lva-financial-evidence-assessment-error-comment-too-long']]];
        yield 'both fields' => [['changeRecommendation' => ['x'], 'comment' => ['y']]];
    }

    /**
     * An invalid form the caseworker cannot put right reads as an unknown error: a hidden field
     * with a bad value or an expired security token, alone or alongside a field error.
     */
    #[DataProvider('brokenFormProvider')]
    public function testPassOverrideWithABrokenFormReadsAsUnknownError(string $row, array $messages): void
    {
        $post = ['analysisId' => '9', 'row' => $row, 'changeRecommendation' => 'Y', 'comment' => ''];
        $flash = m::mock(FlashMessengerHelperService::class);
        $flash->expects('addUnknownError')->withNoArgs()->andReturnNull();

        $sut = $this->createSut(ApplicationController::class, $flash);
        $sut->shouldReceive('getRequest')->withNoArgs()->twice()->andReturn($this->postRequest($post));
        $sut->shouldAllowMockingMethod('handleCommand')->shouldNotReceive('handleCommand');
        $response = $this->expectRedirectBackToChangeReview($sut);

        $this->assertSame($response, $this->passOverride($sut, $post, false, null, $this->reviewForm($post, false, $messages)));
        $this->assertNull($this->overrideErrorRow($sut));
    }

    public static function brokenFormProvider(): \Iterator
    {
        yield 'a hidden field' => ['largeDeposit', ['analysisId' => ['not digits']]];
        yield 'the security token' => ['largeDeposit', ['security' => ['expired']]];
        yield 'a hidden field as well as a visible one' => ['largeDeposit', ['row' => ['x'], 'comment' => ['y']]];
        yield 'no messages at all' => ['largeDeposit', []];
    }

    /** The posted analysis must be the one the page was opened for. */
    public function testPassOverrideForAnotherAnalysisSendsNothing(): void
    {
        $post = ['analysisId' => '10', 'row' => 'largeDeposit', 'changeRecommendation' => 'Y', 'comment' => 'x'];
        $flash = m::mock(FlashMessengerHelperService::class);
        $flash->expects('addUnknownError')->withNoArgs()->andReturnNull();

        $sut = $this->createSut(ApplicationController::class, $flash);
        $sut->shouldReceive('getRequest')->withNoArgs()->twice()->andReturn($this->postRequest($post));
        $sut->shouldAllowMockingMethod('handleCommand')->shouldNotReceive('handleCommand');
        $this->expectRedirectBackToChangeReview($sut);

        $this->passOverride($sut, $post, true);
    }

    /**
     * The answer on a passed check can be revisited (agreed with UX): the form stays on a check
     * already changed to a fail, so "Yes" again is sent and replaces the comment.
     */
    public function testPassOverrideOnACheckAlreadyChangedUpdatesTheComment(): void
    {
        $post = ['analysisId' => '9', 'row' => 'name', 'changeRecommendation' => 'Y', 'comment' => 'A better reason'];
        $flash = m::mock(FlashMessengerHelperService::class);
        $flash->expects('addSuccessMessage')->with('lva-financial-evidence-assessment-message-changed-to-fail')
            ->andReturnNull();

        $sut = $this->createSut(ApplicationController::class, $flash);
        $sut->shouldReceive('getRequest')->withNoArgs()->twice()->andReturn($this->postRequest($post));
        $sut->shouldAllowMockingMethod('handleCommand')->expects('handleCommand')
            ->with(m::on(static fn(OverridePassedDocumentAnalysisFlag $c): bool => $c instanceof OverridePassedDocumentAnalysisFlag
                && $c->getRow() === 'name' && $c->getChangeRecommendation() === 'Y'
                && $c->getComment() === 'A better reason'))
            ->andReturn($this->commandResponse(true, null));
        $this->expectRedirectBackToChangeReview($sut);

        $this->passOverride($sut, $post, true, $this->analysisWithNameChangedToAFail());
    }

    /** "No" on a check that was changed to a fail changes it back to a pass. */
    public function testPassOverrideChoosingNoOnAChangedCheckChangesItBack(): void
    {
        $post = ['analysisId' => '9', 'row' => 'name', 'changeRecommendation' => 'N', 'comment' => 'Changed in error'];
        $flash = m::mock(FlashMessengerHelperService::class);
        $flash->expects('addSuccessMessage')->with('lva-financial-evidence-assessment-message-changed-back-to-pass')
            ->andReturnNull();

        $sut = $this->createSut(ApplicationController::class, $flash);
        $sut->shouldReceive('getRequest')->withNoArgs()->twice()->andReturn($this->postRequest($post));
        $sut->shouldAllowMockingMethod('handleCommand')->expects('handleCommand')
            ->with(m::on(static fn(OverridePassedDocumentAnalysisFlag $c): bool => $c instanceof OverridePassedDocumentAnalysisFlag
                && $c->getRow() === 'name' && $c->getChangeRecommendation() === 'N'
                && $c->getComment() === 'Changed in error'))
            ->andReturn($this->commandResponse(true, null));
        $this->expectRedirectBackToChangeReview($sut);

        $this->passOverride($sut, $post, true, $this->analysisWithNameChangedToAFail());
    }

    /**
     * "No" means the analyser's outcome stands. With nothing typed on a check the caseworker has
     * already answered, that is sent, and the API deletes their entry: a change to a fail is
     * undone, a note is removed.
     */
    #[DataProvider('answeredCheckProvider')]
    public function testPassOverrideChoosingNoWithNothingTypedClearsAnAnsweredCheck(string $flag, string $message): void
    {
        $post = ['analysisId' => '9', 'row' => 'name', 'changeRecommendation' => 'N', 'comment' => '  '];
        $flash = m::mock(FlashMessengerHelperService::class);
        $flash->expects('addSuccessMessage')->with($message)->andReturnNull();

        $analysis = $this->analysisWithNameChangedToAFail();
        $analysis['resultNormalised']['rows']['name']['flag'] = $flag;

        $sut = $this->createSut(ApplicationController::class, $flash);
        $sut->shouldReceive('getRequest')->withNoArgs()->twice()->andReturn($this->postRequest($post));
        $sut->shouldAllowMockingMethod('handleCommand')->expects('handleCommand')
            ->with(m::on(static fn(OverridePassedDocumentAnalysisFlag $c): bool => $c instanceof OverridePassedDocumentAnalysisFlag
                && $c->getRow() === 'name' && $c->getChangeRecommendation() === 'N' && $c->getComment() === ''))
            ->andReturn($this->commandResponse(true, null));
        $this->expectRedirectBackToChangeReview($sut);

        $this->passOverride($sut, $post, true, $analysis);
    }

    public static function answeredCheckProvider(): \Iterator
    {
        yield 'changed to a fail' => ['fail', 'lva-financial-evidence-assessment-message-changed-back-to-pass'];
        // The same override with the flag left as a pass is a note.
        yield 'a note' => ['pass', 'lva-financial-evidence-assessment-message-comment-removed'];
    }

    /** Every flagged check passed by the analyser, with "name" since changed to a fail by a caseworker. */
    private function analysisWithNameChangedToAFail(): array
    {
        $analysis = $this->assessedAnalysis(9, 'pass');
        $analysis['resultNormalised']['rows']['name'] = [
            'flag' => 'fail', 'remark' => null, 'value' => null, 'checks' => [],
            'override' => ['originalFlag' => 'pass', 'comment' => 'First reason', 'changedBy' => 'Jo', 'changedOn' => null],
        ];

        return $analysis;
    }

    public static function unchangeablePassRowProvider(): \Iterator
    {
        yield 'not a pass' => ['statementDate'];
        yield 'not flagged' => ['bank'];
        yield 'unknown' => ['nonsense'];
    }

    /** A row that is not a flagged pass on this page is a stale or edited form: nothing is sent. */
    #[DataProvider('unchangeablePassRowProvider')]
    public function testPassOverrideOfARowThatCannotBeChangedSendsNothing(string $row): void
    {
        $post = ['analysisId' => '9', 'row' => $row, 'changeRecommendation' => 'Y', 'comment' => 'x'];
        $flash = m::mock(FlashMessengerHelperService::class);
        $flash->expects('addUnknownError')->withNoArgs()->andReturnNull();

        // A mix of a fail (statementDate, an issue not a pass) and passes, so only the genuine
        // flagged passes (not statementDate, bank or made-up rows) are changeable.
        $analysis = $this->assessedAnalysis(9, 'pass');
        $analysis['resultNormalised']['rows']['statementDate'] = [
            'flag' => 'fail', 'remark' => null, 'value' => null, 'checks' => [],
        ];

        $sut = $this->createSut(ApplicationController::class, $flash);
        $sut->shouldReceive('getRequest')->withNoArgs()->twice()->andReturn($this->postRequest($post));
        $sut->shouldAllowMockingMethod('handleCommand')->shouldNotReceive('handleCommand');
        $this->expectRedirectBackToChangeReview($sut);

        $this->passOverride($sut, $post, true, $analysis, $this->untouchedForm());
    }

    // ---- processDecision (the refusals are covered above) ----

    /** No decision selected is shown against the field: the page is drawn again, nothing is flashed or sent. */
    public function testDecisionWithoutASelectionShowsTheFormsError(): void
    {
        $post = ['analysisId' => '9', 'saveDecision' => 'decide'];

        $sut = $this->createSut(ApplicationController::class, m::mock(FlashMessengerHelperService::class));
        $sut->expects('getRequest')->withNoArgs()->andReturn($this->postRequest($post));
        $sut->shouldAllowMockingMethod('handleCommand')->shouldNotReceive('handleCommand');
        $sut->shouldAllowMockingMethod('redirect')->shouldNotReceive('redirect');

        $form = $this->reviewForm($post, false, ['decision' => [FinancialEvidenceDecision::MSG_DECISION_REQUIRED]]);

        $this->assertNull((new \ReflectionMethod($sut, 'processDecision'))->invoke($sut, $form, 9));
        $this->assertNull($this->overrideErrorRow($sut));
    }

    /** An invalid decision form the caseworker cannot put right reads as an unknown error. */
    public function testDecisionWithABrokenFormReadsAsUnknownError(): void
    {
        $post = ['analysisId' => 'x', 'decision' => 'APPROVED', 'saveDecision' => 'decide'];
        $flash = m::mock(FlashMessengerHelperService::class);
        $flash->expects('addUnknownError')->withNoArgs()->andReturnNull();

        $sut = $this->createSut(ApplicationController::class, $flash);
        $sut->shouldReceive('getRequest')->withNoArgs()->twice()->andReturn($this->postRequest($post));
        $sut->shouldAllowMockingMethod('handleCommand')->shouldNotReceive('handleCommand');
        $response = $this->expectRedirectBackToChangeReview($sut);

        $form = $this->reviewForm($post, false, ['analysisId' => ['not digits']]);

        $this->assertSame($response, (new \ReflectionMethod($sut, 'processDecision'))->invoke($sut, $form, 9));
    }

    public function testDecisionForAnotherAnalysisSendsNothing(): void
    {
        $post = ['analysisId' => '10', 'decision' => 'APPROVED', 'saveDecision' => 'decide'];
        $flash = m::mock(FlashMessengerHelperService::class);
        $flash->expects('addUnknownError')->withNoArgs()->andReturnNull();

        $sut = $this->createSut(ApplicationController::class, $flash);
        $sut->shouldReceive('getRequest')->withNoArgs()->twice()->andReturn($this->postRequest($post));
        $sut->shouldAllowMockingMethod('handleCommand')->shouldNotReceive('handleCommand');
        $this->expectRedirectBackToChangeReview($sut);

        (new \ReflectionMethod($sut, 'processDecision'))->invoke($sut, $this->reviewForm($post, true), 9);
    }

    public static function decisionProvider(): \Iterator
    {
        yield 'approved' => ['APPROVED', 'lva-financial-evidence-assessment-message-evidence-accepted'];
        yield 'rejected' => ['REJECTED', 'lva-financial-evidence-assessment-message-evidence-rejected'];
    }

    /** A recorded decision ends the review, so the caseworker goes back to the tabs. */
    #[DataProvider('decisionProvider')]
    public function testARecordedDecisionReportsItAndReturnsToTheTabs(string $decision, string $message): void
    {
        $post = ['analysisId' => '9', 'decision' => $decision, 'saveDecision' => 'decide'];
        $flash = m::mock(FlashMessengerHelperService::class);
        $flash->expects('addSuccessMessage')->with($message)->andReturnNull();

        $sut = $this->createSut(ApplicationController::class, $flash);
        $sut->expects('getRequest')->withNoArgs()->andReturn($this->postRequest($post));
        $sut->shouldAllowMockingMethod('handleCommand')->expects('handleCommand')
            ->with(m::on(static fn(UpdateDocumentAnalysisAssessmentStatus $c): bool => $c instanceof UpdateDocumentAnalysisAssessmentStatus
                && (int)$c->getId() === 9 && $c->getStatus() === $decision))
            ->andReturn($this->commandResponse(true, $decision));
        $response = new Response();
        $sut->expects('redirectToIndex')->withNoArgs()->andReturn($response);

        $this->assertSame(
            $response,
            (new \ReflectionMethod($sut, 'processDecision'))->invoke($sut, $this->reviewForm($post, true), 9)
        );
    }

    // ---- status mapping and routes ----

    public static function statusProvider(): \Iterator
    {
        yield 'approved' => ['APPROVED', 'lva-financial-evidence-assessment-status-approved', 'govuk-tag--green'];
        yield 'rejected' => ['REJECTED', 'lva-financial-evidence-assessment-status-rejected', 'govuk-tag--red'];
        yield 'pending' => ['PENDING', 'lva-financial-evidence-assessment-status-pending', 'govuk-tag--grey'];
        yield 'unknown' => [null, 'lva-financial-evidence-assessment-status-unknown', 'govuk-tag--grey'];
    }

    #[DataProvider('statusProvider')]
    public function testStatusMapsToALabelAndATagColour(?string $status, string $label, string $tag): void
    {
        $sut = $this->createSut(ApplicationController::class);
        $enum = $status === null ? null : AssessmentStatus::from($status);

        $this->assertSame($label, (new \ReflectionMethod($sut, 'mapStatus'))->invoke($sut, $enum));
        $this->assertSame($tag, (new \ReflectionMethod($sut, 'mapStatusTagClass'))->invoke($sut, $enum));
    }

    public static function sectionRouteProvider(): \Iterator
    {
        yield 'licence' => [LicenceController::class, 'lva-licence/financial_evidence_assessment'];
        yield 'application' => [ApplicationController::class, 'lva-application/financial_evidence_assessment'];
        yield 'variation' => [VariationController::class, 'lva-variation/financial_evidence_assessment'];
    }

    #[DataProvider('sectionRouteProvider')]
    public function testSectionRouteFollowsTheLvaContext(string $class, string $route): void
    {
        $sut = $this->createSut($class);

        $this->assertSame($route, (new \ReflectionMethod($sut, 'sectionRoute'))->invoke($sut));
    }

    /** Runs processOverride's fail-to-pass journey for analysis 9 against $analysis (default: every flagged row failing). */
    private function override(
        m\MockInterface $sut,
        array $post,
        bool $formIsValid,
        ?array $analysis = null,
        ?Form $form = null
    ): mixed {
        $page = ReviewPageMapper::mapFromAnalysis($analysis ?? $this->assessedAnalysis(9, 'fail'));

        return (new \ReflectionMethod($sut, 'processOverride'))->invoke(
            $sut,
            AbstractFinancialEvidenceAssessmentController::CHANGE_OVERRIDE,
            $form ?? $this->reviewForm($post, $formIsValid),
            9,
            $page
        );
    }

    /** Runs processOverride's pass-to-fail journey for analysis 9 against $analysis (default: every flagged row passing). */
    private function passOverride(
        m\MockInterface $sut,
        array $post,
        bool $formIsValid,
        ?array $analysis = null,
        ?Form $form = null
    ): mixed {
        $page = ReviewPageMapper::mapFromAnalysis($analysis ?? $this->assessedAnalysis(9, 'pass'));

        return (new \ReflectionMethod($sut, 'processOverride'))->invoke(
            $sut,
            AbstractFinancialEvidenceAssessmentController::CHANGE_OVERRIDE_PASS,
            $form ?? $this->reviewForm($post, $formIsValid),
            9,
            $page
        );
    }

    /** The check whose form the controller has marked to be shown again with errors, if any. */
    private function overrideErrorRow(m\MockInterface $sut): ?string
    {
        return (new \ReflectionProperty(AbstractFinancialEvidenceAssessmentController::class, 'overrideErrorRow'))
            ->getValue($sut);
    }

    /** A form that must not be given anything: the post is refused before it is validated. */
    private function untouchedForm(): Form|m\MockInterface
    {
        $form = m::mock(Form::class);
        $form->shouldNotReceive('setData');
        $form->shouldNotReceive('isValid');

        return $form;
    }

    /**
     * @param class-string<AbstractFinancialEvidenceAssessmentController> $class
     */
    private function createSut(
        string $class,
        ?FlashMessengerHelperService $flashMessenger = null,
        ?Form $reviewForm = null,
        ?FormHelperService $formHelper = null,
        ?TableFactory $tableFactory = null
    ): AbstractFinancialEvidenceAssessmentController|m\MockInterface {
        // The review form comes from the form helper, which adds its CSRF element.
        if ($formHelper === null) {
            $formHelper = m::mock(FormHelperService::class);
            $formHelper->allows('createForm')
                ->with(FinancialEvidenceAssessmentReview::class, true, false)
                ->andReturn($reviewForm ?? m::mock(Form::class));
        }

        $sut = m::mock($class, [
            m::mock(NiTextTranslation::class),
            m::mock(AuthorizationService::class),
            new StringHelperService(),
            m::mock(RestrictionHelperService::class),
            $flashMessenger ?? m::mock(FlashMessengerHelperService::class),
            $formHelper,
            $tableFactory ?? m::mock(TableFactory::class),
            [],
        ])->makePartial()->shouldAllowMockingProtectedMethods();

        // Building the link needs the router, which a unit test has none of; the route is config.
        $sut->allows('changeReviewUrl')->andReturnUsing(static fn(int $id): string => '/change-review/' . $id);

        return $sut;
    }

    /**
     * A successful analysis as DocumentAnalysisList returns it, with a current normalised result
     * whose six flagged rows all carry $flag (bank and bank address are never flagged).
     */
    private function assessedAnalysis(int $id, string $flag, ?string $assessmentStatus = null): array
    {
        $rows = [];

        foreach (['authenticity', 'name', 'statementDate', 'statementPeriod', 'averageFunds', 'largeDeposit'] as $key) {
            $rows[$key] = ['flag' => $flag, 'remark' => null, 'value' => null, 'checks' => []];
        }

        $rows['bank'] = ['flag' => null, 'remark' => null, 'value' => 'Example Bank', 'checks' => []];
        $rows['bankAddress'] = ['flag' => null, 'remark' => null, 'value' => '1 Example Street', 'checks' => []];

        return [
            'id' => $id,
            'documentId' => 100 + $id,
            'documentDate' => null,
            'assessmentStatus' => $assessmentStatus,
            'resultNormalised' => ['version' => 1, 'rows' => $rows],
        ];
    }

    /**
     * A review form that receives the post and reports the given validity. The decision form is
     * given the post as it came; an override form is given it as an array, with the check's
     * analyser flag added by the controller, so only the posted keys are compared here.
     *
     * @param array<string, mixed> $post
     */
    private function reviewForm(array $post, bool $isValid, array $messages = []): Form|m\MockInterface
    {
        $form = m::mock(Form::class);
        $form->expects('setData')->with(m::on(static function ($data) use ($post): bool {
            $data = $data instanceof Parameters ? $data->toArray() : $data;

            if (!is_array($data)) {
                return false;
            }

            $given = array_intersect_key($data, $post);
            $expected = $post;
            ksort($given);
            ksort($expected);

            return $given === $expected;
        }))->andReturnNull();
        $form->allows('isValid')->andReturn($isValid);
        $form->allows('getData')->andReturn($post);
        $form->allows('getMessages')->andReturn($messages);

        return $form;
    }

    /**
     * @param array<string, mixed> $post
     */
    private function postRequest(array $post): Request
    {
        $request = new Request();
        $request->setMethod(Request::METHOD_POST);
        $request->setPost(new Parameters($post));

        return $request;
    }

    private function expectRedirectToRefresh(m\MockInterface $sut): Response
    {
        $response = new Response();
        $redirect = m::mock(Redirect::class);
        $redirect->expects('refresh')->withNoArgs()->andReturn($response);
        $sut->shouldAllowMockingMethod('redirect')->expects('redirect')->withNoArgs()->andReturn($redirect);

        return $response;
    }

    /**
     * The pass/fail/decision post handlers redirect back to this page rather than refreshing,
     * so that the ?view=passes query flag (dropped by refresh()) survives the round trip.
     *
     * @param array<string, string> $query expected query to carry, e.g. ['view' => 'passes']
     */
    private function expectRedirectBackToChangeReview(m\MockInterface $sut, array $query = []): Response
    {
        $response = new Response();
        $redirect = m::mock(Redirect::class);
        $redirect->expects('toRoute')->with(null, [], ['query' => $query], true)->andReturn($response);
        $sut->shouldAllowMockingMethod('redirect')->expects('redirect')->withNoArgs()->andReturn($redirect);

        return $response;
    }

    /** The API's response to AcceptDocumentAnalysisReview: the decided status travels in the result's flags. */
    private function commandResponse(bool $ok, ?string $assessmentStatus): CqrsResponse
    {
        $response = m::mock(CqrsResponse::class);
        $response->expects('isOk')->withNoArgs()->andReturn($ok);
        $response->allows('getResult')->andReturn([
            'id' => ['documentAnalysis' => 9],
            'messages' => [],
            'flags' => $assessmentStatus === null ? [] : ['assessmentStatus' => $assessmentStatus],
        ]);

        return $response;
    }

    private function okResponse(array $analyses): CqrsResponse
    {
        $response = m::mock(CqrsResponse::class);
        $response->expects('isOk')->withNoArgs()->andReturnTrue();
        $response->expects('getResult')->withNoArgs()->andReturn(['analyses' => $analyses]);

        return $response;
    }

    /**
     * Post an approval for analysis 9 through processDecision and return its redirect.
     */
    private function decide(FlashMessengerHelperService $flashMessenger, CqrsResponse $apiResponse): Response
    {
        $post = ['analysisId' => '9', 'decision' => 'APPROVED', 'saveDecision' => 'decide'];

        $sut = $this->createSut(ApplicationController::class, $flashMessenger);
        $sut->shouldReceive('getRequest')->withNoArgs()->twice()->andReturn($this->postRequest($post));
        $sut->shouldAllowMockingMethod('handleCommand')->expects('handleCommand')
            ->with(m::on(static fn(UpdateDocumentAnalysisAssessmentStatus $command): bool => $command instanceof UpdateDocumentAnalysisAssessmentStatus
                && (int)$command->getId() === 9 && $command->getStatus() === 'APPROVED'))
            ->andReturn($apiResponse);
        $redirectResponse = $this->expectRedirectBackToChangeReview($sut);

        $result = (new \ReflectionMethod($sut, 'processDecision'))->invoke($sut, $this->reviewForm($post, true), 9);
        $this->assertSame($redirectResponse, $result);

        return $result;
    }

    /** A refused command, with the API's messages keyed as it sends them. */
    private function refusal(array $messages): CqrsResponse
    {
        $response = m::mock(CqrsResponse::class);
        $response->expects('isOk')->withNoArgs()->andReturnFalse();
        $response->expects('getResult')->withNoArgs()->andReturn(['messages' => $messages]);

        return $response;
    }
}
