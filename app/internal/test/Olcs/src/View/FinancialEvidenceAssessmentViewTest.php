<?php

declare(strict_types=1);

namespace OlcsTest\View;

use Common\Form\Elements\InputFilters\ActionButton;
use Laminas\Form\Element;
use Laminas\Form\Form;
use Laminas\Form\View\Helper\FormButton;
use Laminas\Form\View\Helper\FormElement;
use Laminas\Form\View\Helper\FormHidden;
use Laminas\I18n\Translator\Translator;
use Laminas\I18n\View\Helper\Translate;
use Laminas\View\Renderer\PhpRenderer;
use Laminas\View\Resolver\TemplatePathStack;
use Olcs\Data\Mapper\FinancialEvidenceAssessmentTab;
use PHPUnit\Framework\TestCase;

final class FinancialEvidenceAssessmentViewTest extends TestCase
{
    private const string EXPLANATION = 'Translated review explanation';
    private const array TRANSLATIONS = [
        'lva-financial-evidence-assessment-review-findings-heading' => 'Translated review heading',
        'lva-financial-evidence-assessment-review-findings-explanation' => self::EXPLANATION,
    ];

    public function testReviewExplanationAppearsAfterSummaryAndBeforeActions(): void
    {
        $html = $this->renderPage(true, true);

        $this->assertStringContainsString('Translated review heading', $html);
        $this->assertStringContainsString(self::EXPLANATION, $html);
        $this->assertStringContainsString('name="security"', $html);
        $this->assertStringContainsString('name="analysisId"', $html);
        $this->assertStringContainsString('name="review"', $html);
        $this->assertStringContainsString('value="accept"', $html);
        $this->assertLessThan(strpos($html, self::EXPLANATION), strpos($html, '</dl>'));
        $this->assertLessThan(strpos($html, 'name="review"'), strpos($html, self::EXPLANATION));
    }

    public function testReviewExplanationIsNotShownForDecidedOrUnavailableAssessments(): void
    {
        foreach ([$this->renderPage(true, false), $this->renderPage(false, false)] as $html) {
            $this->assertStringNotContainsString(self::EXPLANATION, $html);
            $this->assertStringNotContainsString('name="review"', $html);
        }
    }

    public function testSkippedFlagIsYellowWhenActiveAndGreyWhenSuperseded(): void
    {
        $renderer = $this->renderer();
        $active = $renderer->render('partials/financial-evidence/flag', [
            'original' => null,
            'current' => 'SKIPPED',
            'currentTag' => FinancialEvidenceAssessmentTab::flagTag('SKIPPED'),
        ]);
        $superseded = $renderer->render('partials/financial-evidence/flag', [
            'original' => 'SKIPPED',
            'current' => 'PASS',
            'currentTag' => FinancialEvidenceAssessmentTab::flagTag('PASS'),
        ]);

        $this->assertStringContainsString('govuk-tag--yellow', $active);
        $this->assertStringContainsString('lva-financial-evidence-assessment-flag-skipped', $active);
        $this->assertStringContainsString('govuk-tag--grey', $superseded);
        $this->assertStringContainsString('lva-financial-evidence-assessment-flag-skipped', $superseded);
    }

    private function renderer(): PhpRenderer
    {
        $renderer = new PhpRenderer();
        $renderer->setResolver(new TemplatePathStack([
            'script_paths' => [__DIR__ . '/../../../../module/Olcs/view'],
        ]));
        $translate = new Translate();
        $translator = $this->createStub(Translator::class);
        $translator->method('translate')
            ->willReturnCallback(static fn(string $message): string => self::TRANSLATIONS[$message] ?? $message);
        $translate->setTranslator($translator);
        $renderer->getHelperPluginManager()->setService('translate', $translate);
        $formElement = new FormElement();
        $formElement->setView($renderer);
        $renderer->getHelperPluginManager()->setService('formElement', $formElement);
        $renderer->getHelperPluginManager()->setService('formhidden', new FormHidden());
        $renderer->getHelperPluginManager()->setService('formbutton', new FormButton());

        return $renderer;
    }

    private function renderPage(bool $hasAssessment, bool $canReview): string
    {
        $renderer = $this->renderer();
        $form = new Form();
        $form->add(new Element\Hidden('security'));
        $form->add(new Element\Hidden('analysisId'));
        $form->add(new ActionButton('review', ['label' => 'Accept document review']));
        $form->get('review')->setAttributes(['type' => 'submit', 'value' => 'accept']);

        return $renderer->render('sections/lva/financial-evidence-assessment', [
            'hasDocuments' => true,
            'reviewForm' => $form,
            'tabs' => [[
                'id' => 'analysis-1',
                'analysisId' => 1,
                'label' => 'Analysis',
                'unselectedLabel' => null,
                'status' => 'Pending',
                'statusTag' => 'govuk-tag--grey',
                'document' => null,
                'hasAssessment' => $hasAssessment,
                'rows' => [],
                'issueCount' => 1,
                'canReview' => $canReview,
                'changeReviewUrl' => $hasAssessment ? '/change' : null,
            ]],
        ]);
    }
}
