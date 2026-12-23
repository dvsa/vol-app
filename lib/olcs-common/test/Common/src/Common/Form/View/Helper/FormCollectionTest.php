<?php

declare(strict_types=1);

namespace CommonTest\Form\View\Helper;

use Common\Form\Elements\Types\FileUploadList;
use Common\Form\Elements\Types\FileUploadListItem;
use Common\Form\Elements\Types\Address;
use Common\Form\Elements\Types\CompanyNumber;
use Common\Form\Elements\Types\HoursPerWeek;
use Common\Form\Elements\Types\PostcodeSearch;
use Common\Form\Elements\Types\RadioHorizontal;
use Common\Form\Elements\Types\RadioVertical;
use Common\Form\View\Helper\FormCollection as FormCollectionViewHelper;
use Common\Form\View\Helper\FormCollection;
use Common\Form\View\Helper\FormElementErrors;
use Common\Form\Elements\Validators\Messages\FormElementMessageFormatter;
use Common\Form\View\Helper\Readonly\FormFieldset;
use Laminas\View\Helper\Doctype;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Laminas\Form\Element\Collection;
use Laminas\Form\Fieldset;
use Laminas\Form\Form;
use Laminas\Form\View\Helper;
use Laminas\I18n\Translator\Translator;
use Laminas\I18n\View\Helper\Translate;
use Laminas\Stdlib\PriorityQueue;
use Laminas\View\HelperPluginManager;
use Laminas\View\Renderer\JsonRenderer;
use Laminas\View\Renderer\PhpRenderer;
use Psr\Container\ContainerInterface;

#[\PHPUnit\Framework\Attributes\CoversClass(\Common\Form\View\Helper\FormCollection::class)]
final class FormCollectionTest extends MockeryTestCase
{
    /** @var  \Laminas\Form\FieldsetInterface | \Laminas\Form\ElementInterface */
    protected $element;

    /**
     * @psalm-param 'Fieldset'|'Text' $targetElement
     */
    private function prepareElement(string $targetElement = 'Text'): void
    {
        $this->element = new Collection('test');
        $this->element->setOptions(
            [
                'count' => 1,
                'target_element' => [
                    'type' => $targetElement
                ],
                'should_create_template' => true,
                'hint' => 'Hint',
                'label' => 'Label',
            ]
        );
        $this->element->setAttribute('class', 'class');
        $this->element->prepareElement(new Form());
    }

    /**
     * @outputBuffering disabled
     */
    public function testRenderWithNoRendererPlugin(): void
    {
        $this->prepareElement();
        $view = new JsonRenderer();

        $viewHelper = new FormCollectionViewHelper();
        $viewHelper->setView($view);
        $viewHelper($this->element, true);

        $this->expectOutputString('');
    }

    /**
     * @outputBuffering disabled
     */
    public function testRenderWithHintAtBottom(): void
    {
        $this->prepareElement();

        $viewHelper = $this->prepareViewHelper();

        $this->element->setOption('hint-position', 'below');

        echo $viewHelper($this->element, true);

        $this->expectOutputRegex(
            '/^<fieldset class="class" data-group="test" aria-describedby="test-hint"><legend>(.*)<\/legend>'
            . '<span data-template="(.*)"><\/span><p id="test-hint" class="hint govuk-hint">(.*)<\/p><\/fieldset>$/'
        );
    }

    /**
     * @outputBuffering disabled
     */
    public function testRender(): void
    {
        $this->prepareElement();

        $viewHelper = $this->prepareViewHelper();

        echo $viewHelper($this->element, true);

        $this->expectOutputRegex(
            '/^<fieldset class="class" data-group="test" aria-describedby="test-hint"><legend>(.*)<\/legend><p id="test-hint" class="hint govuk-hint">(.*)<\/p>'
            . '<span data-template="(.*)"><\/span><\/fieldset>$/'
        );
    }

    public function testRenderLegendAsPageHeading(): void
    {
        $element = new Fieldset('question');
        $element->setLabel('Question');
        $element->setLabelAttributes(['class' => 'govuk-fieldset__legend govuk-fieldset__legend--l']);
        $element->setOption('legend-as-page-heading', true);
        $element->setOption('shouldWrap', true);

        $viewHelper = $this->prepareViewHelper();
        $markup = $viewHelper($element, true);
        $markup = html_entity_decode($markup, ENT_QUOTES | ENT_HTML5, 'UTF-8');

        $this->assertStringContainsString(
            '<legend class="govuk-fieldset__legend govuk-fieldset__legend--l"><h1 class="govuk-fieldset__heading">Question</h1></legend>',
            $markup
        );
    }

    public function testRenderFieldsetLabelAsHeading(): void
    {
        $element = new Fieldset('authorisation');
        $element->setLabel('Vehicle authorisation');
        $element->setOptions(['shouldWrap' => true, 'wrapperElement' => 'div', 'label-as-heading' => true]);

        $markup = $this->prepareViewHelper()($element, true);

        $this->assertStringContainsString('<h2 class="legend">Vehicle authorisation</h2>', $markup);
        $this->assertStringNotContainsString('<legend', $markup);
        $this->assertStringStartsWith('<div ', $markup);
    }

    public function testOperatingCentresHgvHintDescribesInput(): void
    {
        $spec = \Laminas\Stdlib\ArrayUtils::iteratorToArray(
            (new \Laminas\Form\Annotation\AttributeBuilder())->getFormSpecification(
                \Common\Form\Model\Form\Lva\Fieldset\OperatingCentres::class
            )
        );
        $hgvSpec = array_values(array_filter(
            $spec['fieldsets'],
            static fn(array $item): bool => $item['spec']['name'] === 'totAuthHgvVehiclesFieldset'
        ))[0]['spec'];
        $fieldset = (new \Laminas\Form\Factory())->createFieldset($hgvSpec);
        $data = new Fieldset('data');
        $data->add($fieldset);
        $form = new Form();
        $form->add($data);
        $form->prepare();

        $helper = $this->prepareViewHelper(true);
        $view = $helper->getView();
        $view->getHelperPluginManager()->setService('forminput', (new Helper\FormInput())->setView($view));
        $helper->setElementHelper((new \Common\Form\View\Helper\FormRow())->setView($view));

        $input = $fieldset->get('totAuthHgvVehicles');
        $input->setAttribute('aria-describedby', 'existing-description');
        $hintId = $fieldset->getName() . '-hint';
        $document = new \DOMDocument();
        $document->loadHTML($helper($fieldset, true));
        $xpath = new \DOMXPath($document);

        self::assertSame(1, $xpath->query('//div[@data-group="data[totAuthHgvVehiclesFieldset]" and not(@aria-describedby)]')->length);
        self::assertSame(1, $xpath->query('//div[@id="' . $hintId . '"]')->length);
        self::assertSame(
            'existing-description ' . $hintId,
            $xpath->evaluate('string(//input[@id="totAuthHgvVehicles"]/@aria-describedby)')
        );

        $input->setOption('hint-below', 'Current authorisation');
        $input->setMessages(['Invalid number']);
        $document->loadHTML($helper($fieldset, true));
        $xpath = new \DOMXPath($document);
        $descriptions = explode(' ', $xpath->evaluate('string(//input[@id="totAuthHgvVehicles"]/@aria-describedby)'));
        self::assertContains('existing-description', $descriptions);
        self::assertSame(1, count(array_keys($descriptions, $hintId, true)));
        self::assertContains('totAuthHgvVehicles-hint-below', $descriptions);
        self::assertContains('totAuthHgvVehicles-error', $descriptions);
        self::assertSame(1, $xpath->query('//div[@id="totAuthHgvVehicles-hint-below"]/following::div[@id="' . $hintId . '"]')->length);
    }

    public function testTradingNameInputHasItsOwnLabelWithoutFieldsetMarkup(): void
    {
        $element = new Fieldset('tradingNames[0]', ['wrapperElement' => 'div']);
        $element->setAttribute('class', 'trading-name-field');
        $name = new \Laminas\Form\Element\Text('name');
        $name->setLabel('trading-name');
        $name->setLabelAttributes(['class' => 'form-element__question']);
        $name->setLabelOption('always_wrap', true);
        $element->add($name);

        $markup = $this->prepareViewHelper(true)($element, true);

        self::assertStringContainsString('<div class="trading-name-field"', $markup);
        self::assertMatchesRegularExpression(
            '/<label class="form-element__question"><span>trading-name<\\/span><input[^>]*><\\/label>/',
            $markup
        );
        self::assertStringNotContainsString('<fieldset', $markup);
        self::assertStringNotContainsString('<legend', $markup);
    }

    public function testBusinessDetailsTradingNamesActionIsNotAHint(): void
    {
        $spec = \Laminas\Stdlib\ArrayUtils::iteratorToArray(
            (new \Laminas\Form\Annotation\AttributeBuilder())->getFormSpecification(
                \Common\Form\Model\Form\Lva\Fieldset\BusinessDetails::class
            )
        );
        $tradingNamesSpec = array_values(array_filter(
            $spec['fieldsets'],
            static fn(array $item): bool => $item['spec']['name'] === 'tradingNames'
        ))[0]['spec'];
        $element = new Fieldset('tradingNames', $tradingNamesSpec['options']);
        $element->setAttributes($tradingNamesSpec['attributes']);
        $element->add(['name' => 'name', 'type' => 'Text']);

        $actionMarkup = file_get_contents(
            __DIR__ . '/../../../../../../../Common/config/language/partials/en_GB/markup-trading-name-hint.phtml'
        );
        $translator = m::mock(Translator::class)->makePartial();
        $translator->shouldReceive('translate')
            ->with('markup-trading-name-hint', 'default', null)
            ->once()
            ->andReturn($actionMarkup);
        $helper = $this->prepareViewHelper(true);
        $helper->setTranslator($translator);
        $helper->getView()->plugin('translate')->setTranslator($translator);

        $document = new \DOMDocument();
        $document->loadHTML($helper($element, true));
        $xpath = new \DOMXPath($document);

        self::assertSame(1, $xpath->query('//div[contains(concat(" ", normalize-space(@class), " "), " add-another ") and not(@aria-describedby)]')->length);
        self::assertSame(1, $xpath->query('//div[contains(concat(" ", normalize-space(@class), " "), " add-another ")]/p[not(@id) and @class="hint"]/input[@type="submit" and @name="data[submit_add_trading_name]"]')->length);
        self::assertSame(1, $xpath->query('//div[contains(concat(" ", normalize-space(@class), " "), " add-another ")]/input[@name="name"]/following-sibling::p')->length);
    }

    public function testSafetyTableRendersTranslatedSubtitleAfterLegend(): void
    {
        $builder = new \Laminas\Form\Annotation\AttributeBuilder();
        $spec = \Laminas\Stdlib\ArrayUtils::iteratorToArray(
            $builder->getFormSpecification(\Common\Form\Model\Form\Lva\Safety::class)
        );
        $tableSpec = array_values(array_filter(
            $spec['fieldsets'],
            static fn(array $item): bool => $item['spec']['name'] === 'table'
        ))[0]['spec'];
        $element = new Fieldset('table', $tableSpec['options']);
        $element->add(['name' => 'rows', 'type' => 'Hidden']);

        $translator = m::mock(Translator::class)->makePartial();
        $translator->shouldReceive('translate')
            ->with('safety-inspection-providers.table.title', 'default')
            ->once()
            ->andReturn('Inspection providers');
        $translator->shouldReceive('translate')
            ->with('safety-inspection-providers.table.subtitle', 'default', null)
            ->once()
            ->andReturn('<p>Provider <strong>guidance</strong></p>');
        $helper = $this->prepareViewHelper(true);
        $helper->setTranslator($translator);
        $helper->getView()->plugin('translate')->setTranslator($translator);
        $helper->getView()->getHelperPluginManager()->setService(
            'formhidden',
            (new Helper\FormHidden())->setView($helper->getView())
        );

        $markup = $helper($element, false);

        self::assertStringContainsString(
            '<h2 class="legend">Inspection providers</h2><p>Provider <strong>guidance</strong></p>',
            $markup
        );
        self::assertMatchesRegularExpression('/<\/p>.*<input[^>]*name="rows"/', $markup);
        self::assertStringNotContainsString('&lt;strong&gt;', $markup);
    }

    public function testOperatingCentreGroupsOnlyVehicleNumbers(): void
    {
        $builder = new \Laminas\Form\Annotation\AttributeBuilder();
        $spec = \Laminas\Stdlib\ArrayUtils::iteratorToArray(
            $builder->getFormSpecification(\Common\Form\Model\Form\Lva\OperatingCentre::class)
        );
        self::assertSame(
            ['address', 'data', 'advertDetails', 'advertisements', 'form-actions'],
            array_column(array_column($spec['fieldsets'], 'spec'), 'name')
        );
        $spec['fieldsets'] = array_values(array_filter(
            $spec['fieldsets'],
            static fn(array $item): bool => in_array($item['spec']['name'], ['data', 'advertDetails'], true)
        ));
        $spec['elements'] = [];
        $spec['input_filter'] = array_intersect_key($spec['input_filter'], array_flip(['data', 'advertDetails']));
        $form = (new \Laminas\Form\Factory())->createForm($spec);
        $form->get('advertDetails')->get('guidance')->setValue('<div class="newspaper-advert">Advert guidance</div>');
        $form->prepare();

        $helper = $this->prepareViewHelper(true);
        $view = $helper->getView();
        $view->setResolver(new \Laminas\View\Resolver\TemplatePathStack([
            'script_paths' => [__DIR__ . '/../../../../../../../Common/view'],
        ]));
        $view->getHelperPluginManager()->setService('forminput', (new Helper\FormInput())->setView($view));
        $view->getHelperPluginManager()->setService('formLabel', (new Helper\FormLabel())->setView($view));
        $view->getHelperPluginManager()->setService(
            'formcheckbox',
            (new \Common\Form\View\Helper\FormCheckbox(new Helper\FormCheckbox()))->setView($view)
        );
        $helper->setElementHelper((new \Common\Form\View\Helper\FormRow())->setView($view));
        $markup = $helper($form->get('data')) . $helper($form->get('advertDetails'));

        $document = new \DOMDocument();
        $document->loadHTML($markup);
        $xpath = new \DOMXPath($document);
        self::assertSame(1, $xpath->query('//fieldset[@data-group="data"]//input[@name="data[noOfVehiclesRequired]"]')->length);
        self::assertSame(1, $xpath->query('//fieldset[@data-group="data"]//input[@name="data[noOfTrailersRequired]"]')->length);
        self::assertSame(0, $xpath->query('//fieldset[@data-group="data"]//*[@class="newspaper-advert" or @id="permission"]')->length);
        self::assertSame(1, $xpath->query('//fieldset[@data-group="data"]/following-sibling::div[@data-group="advertDetails"]//*[@class="newspaper-advert"]')->length);
        self::assertSame(1, $xpath->query('//div[@data-group="advertDetails"]//input[@id="permission"]')->length);
        self::assertSame(0, $xpath->query('//div[@data-group="advertDetails"]//fieldset')->length);
        self::assertSame(0, $xpath->query('//div[@data-group="advertDetails"]//legend')->length);
        self::assertSame(1, $xpath->query('//div[@data-group="advertDetails[permission]" and @class="govuk-form-group"]')->length);
        self::assertSame(1, $xpath->query('//div[contains(@class, "govuk-checkboxes--small")]//label[@for="permission"]')->length);
        self::assertSame(1, $xpath->query('//input[@type="hidden" and @name="advertDetails[permission][permission]" and @value="N"]')->length);
        self::assertSame(1, $xpath->query('//input[@type="checkbox" and @name="advertDetails[permission][permission]" and @value="Y"]')->length);

        $form->setData([
            'data' => ['noOfVehiclesRequired' => '1', 'noOfTrailersRequired' => '0'],
            'advertDetails' => ['permission' => ['permission' => 'N']],
        ]);
        self::assertFalse($form->isValid());
        self::assertNotEmpty($form->getMessages()['advertDetails']['permission']['permission']);
        $errorMarkup = $helper($form->get('advertDetails'));
        self::assertSame(substr_count($errorMarkup, '<div'), substr_count($errorMarkup, '</div>'));
        $errorDocument = new \DOMDocument();
        $errorDocument->loadHTML($errorMarkup);
        $errorXpath = new \DOMXPath($errorDocument);
        self::assertSame(1, $errorXpath->query('//div[@data-group="advertDetails[permission]" and @class="govuk-form-group govuk-form-group--error"]')->length);
        self::assertSame(0, $errorXpath->query('//div[@data-group="advertDetails[permission]"]//div[contains(concat(" ", normalize-space(@class), " "), " validation-wrapper ")]')->length);
        self::assertSame(1, $errorXpath->query('//div[@data-group="advertDetails[permission]"]//p[@id="permission-error"]')->length);
        self::assertSame(0, $errorXpath->query('//div[@data-group="advertDetails[permission]"]//*[contains(concat(" ", normalize-space(@class), " "), " govuk-form-group ")]')->length);
        self::assertSame(1, $errorXpath->query('//p[@id="permission-error"]/following::input[@id="permission"]')->length);
        self::assertSame(1, $errorXpath->query('//input[@id="permission" and @aria-describedby="permission-error"]')->length);
        self::assertSame(1, $errorXpath->query('//div[@data-group="advertDetails[permission]"]//div[contains(@class, "govuk-checkboxes--small")]')->length);
        $summary = new \Common\Form\View\Helper\FormErrors(
            new FormElementMessageFormatter($this->translator()),
            $this->translator()
        );
        $view->getHelperPluginManager()->setService('addTags', new \Common\View\Helper\AddTags());
        $summary->setView($view);
        self::assertStringContainsString('href="#permission"', $summary($form));

        $form->setData([
            'data' => ['noOfVehiclesRequired' => '1', 'noOfTrailersRequired' => '0'],
            'advertDetails' => ['permission' => ['permission' => 'Y']],
        ]);
        self::assertTrue($form->isValid(), var_export($form->getMessages(), true));
        $checkedDocument = new \DOMDocument();
        $checkedDocument->loadHTML($helper($form->get('advertDetails')));
        $checkedXpath = new \DOMXPath($checkedDocument);
        self::assertSame(1, $checkedXpath->query('//input[@id="permission" and @checked]')->length);
    }

    public function testFinancialHistoryConfirmationRendersAsSingleCheckbox(): void
    {
        $builder = new \Laminas\Form\Annotation\AttributeBuilder();
        $spec = \Laminas\Stdlib\ArrayUtils::iteratorToArray(
            $builder->getFormSpecification(\Common\Form\Model\Form\Lva\FinancialHistory::class)
        );
        $spec['fieldsets'] = array_values(array_filter(
            $spec['fieldsets'],
            static fn(array $item): bool => $item['spec']['name'] === 'data'
        ));
        $spec['elements'] = [];
        $spec['input_filter'] = array_intersect_key($spec['input_filter'], ['data' => true]);
        $dataSpec = &$spec['fieldsets'][0]['spec'];
        $dataSpec['elements'] = [];
        $dataSpec['fieldsets'] = array_values(array_filter(
            $dataSpec['fieldsets'],
            static fn(array $item): bool => $item['spec']['name'] === 'financialHistoryConfirmation'
        ));
        $form = (new \Laminas\Form\Factory())->createForm($spec);
        $form->prepare();

        $helper = $this->prepareViewHelper(true);
        $view = $helper->getView();
        $view->setResolver(new \Laminas\View\Resolver\TemplatePathStack([
            'script_paths' => [__DIR__ . '/../../../../../../../Common/view'],
        ]));
        $view->getHelperPluginManager()->setService('forminput', (new Helper\FormInput())->setView($view));
        $view->getHelperPluginManager()->setService('formLabel', (new Helper\FormLabel())->setView($view));
        $view->getHelperPluginManager()->setService(
            'formcheckbox',
            (new \Common\Form\View\Helper\FormCheckbox(new Helper\FormCheckbox()))->setView($view)
        );
        $helper->setElementHelper((new \Common\Form\View\Helper\FormRow())->setView($view));
        $markup = $helper($form->get('data'));

        $document = new \DOMDocument();
        $document->loadHTML($markup);
        $xpath = new \DOMXPath($document);
        self::assertSame(
            1,
            $xpath->query('//div[@data-group="data[financialHistoryConfirmation]" and @class="govuk-form-group"]')->length
        );
        self::assertSame(0, $xpath->query('//div[@data-group="data[financialHistoryConfirmation]"]//fieldset')->length);
        self::assertSame(0, $xpath->query('//div[@data-group="data[financialHistoryConfirmation]"]//legend')->length);
        self::assertSame(
            1,
            $xpath->query('//div[@data-group="data[financialHistoryConfirmation]"]//input[@type="checkbox"]')->length
        );
        self::assertSame(
            1,
            $xpath->query('//div[@data-group="data[financialHistoryConfirmation]"]//label[contains(@class, "govuk-checkboxes__label") and normalize-space(.) != ""]')->length
        );
        self::assertSame(
            1,
            $xpath->query('//div[@data-group="data[financialHistoryConfirmation]"]//div[contains(@class, "govuk-checkboxes--small")]')->length
        );
        self::assertSame(
            0,
            $xpath->query('//div[@data-group="data[financialHistoryConfirmation]"]//div[contains(@class, "govuk-form-group")]')->length
        );
    }

    /**
     * @outputBuffering disabled
     */
    public function testRenderWithFieldsetAsTargetElement(): void
    {
        $this->prepareElement('Fieldset');

        $viewHelper = $this->prepareViewHelper();

        echo $viewHelper($this->element, true);

        $this->expectOutputRegex(
            '/^<fieldset class="class" data-group="test" aria-describedby="test-hint"><legend>(.*)<\/legend><p id="test-hint" class="hint govuk-hint">(.*)<\/p>'
            . '<fieldset data-group="(.*)"><\/fieldset><span data-template="(.*)"><\/span><\/fieldset>/'
        );
    }

    /**
     * @outputBuffering disabled
     */
    public function testRenderForPostCodeElement(): void
    {
        $this->element = $this->postcodeSearch('postcode', ['wrapperElement' => 'div']);
        $this->element->prepareElement(new Form());

        $viewHelper = $this->prepareViewHelper();

        echo $viewHelper($this->element, true);

        $this->expectOutputRegex(
            '/^<div class="postcode-search" data-group="postcode">'
            . '<label for=\"postcodeInput([0-9]+)\">Address postcode<\/label>'
            . '<label for=\"selectAddress([0-9]+)\">postcode.select_address.label<\/label>'
            . '<\/div>$/'
        );
    }

    public function testRenderForPostCodeElementWithMessages(): void
    {
        $this->element = $this->postcodeSearch('postcode');
        $this->element->setMessages(['Message']);

        $viewHelper = $this->prepareViewHelper(true);

        $markup = $viewHelper($this->element, true);

        $this->assertStringStartsWith('<div class="validation-wrapper">', $markup);
        $this->assertStringContainsString('id="postcode-error"', $markup);
        $this->assertStringContainsString('aria-describedby="postcode-error"', $markup);
    }

    public function testCompanyNumberInputDescribesItsHint(): void
    {
        $spec = \Laminas\Stdlib\ArrayUtils::iteratorToArray(
            (new \Laminas\Form\Annotation\AttributeBuilder())->getFormSpecification(
                \Common\Form\Model\Form\Lva\Fieldset\BusinessDetails::class
            )
        );
        $element = (new \Laminas\Form\Factory())->createFieldset($spec['fieldsets'][0]['spec']);
        $form = new Form();
        $data = new Fieldset('data');
        $data->add($element);
        $form->add($data);
        $form->prepare();

        $viewHelper = $this->prepareViewHelper(true);
        $view = $viewHelper->getView();
        $view->getHelperPluginManager()->setService(
            'form_plain_text',
            (new \Common\Form\View\Helper\FormPlainText())->setView($view)
        );
        $view->getHelperPluginManager()->setService('forminput', (new Helper\FormInput())->setView($view));
        $viewHelper->setElementHelper((new \Common\Form\View\Helper\FormRow())->setView($view));

        $document = new \DOMDocument();
        $markup = $viewHelper($element, true);
        $document->loadHTML($markup);
        $xpath = new \DOMXPath($document);

        self::assertSame(
            'company-number-hint',
            $xpath->evaluate('string(//input[@id="company_number"]/@aria-describedby)')
        );
        self::assertSame(1, $xpath->query('//div[@id="company-number-hint" and @class="field hint"]')->length);
        self::assertSame(0, $xpath->query('//*[@id="company-number-hint"]/*')->length);
        self::assertSame(
            'selfserve-business-registered-company-description',
            $xpath->evaluate('string(//*[@id="company-number-hint"])')
        );
        self::assertSame(1, $xpath->query('//div[@data-group="data[companyNumber]"]')->length);
        self::assertSame(1, $xpath->query('//div[@data-company-number-lookup="true"]')->length);
        self::assertSame(0, $xpath->query('//fieldset | //legend')->length);
        self::assertSame(1, $xpath->query('//label[@for="company_number" and @class="legend"]')->length, $markup);

        $element->setMessages([['Invalid company number']]);
        $document->loadHTML($viewHelper($element, true));
        $xpath = new \DOMXPath($document);
        self::assertSame(1, $xpath->query('//div[@class="validation-wrapper"]//div[@data-company-number-lookup="true"]')->length);
    }

    public function testCollectionCanLabelAChildInput(): void
    {
        $element = new Fieldset('search');
        $element->setLabel('Search');
        $element->setOption('wrapperElement', 'div');
        $element->setLabelAttributes(['for' => 'query', 'class' => 'question', 'title' => 'Search "here"']);
        $input = new \Laminas\Form\Element\Text('query');
        $input->setAttribute('id', 'query');
        $element->add($input);

        $helper = $this->prepareViewHelper(true);
        $view = $helper->getView();
        $view->getHelperPluginManager()->setService('forminput', (new Helper\FormInput())->setView($view));
        $helper->setElementHelper((new \Common\Form\View\Helper\FormRow())->setView($view));

        $document = new \DOMDocument();
        $document->loadHTML($helper($element, true));
        $xpath = new \DOMXPath($document);

        self::assertSame(1, $xpath->query('//div[@data-group="search"]/label[@for="query" and text()="Search"]')->length);
        self::assertSame(1, $xpath->query('//input[@id="query"]')->length);
        $label = $xpath->query('//label[@for="query"]')->item(0);
        self::assertSame('question', $label->getAttribute('class'));
        self::assertSame('Search "here"', $label->getAttribute('title'));
    }

    public function testContextualPostcodeSearchHasVisibleLabelAndNoFieldset(): void
    {
        $element = $this->postcodeSearch('searchPostcode', ['wrapperElement' => 'div']);
        $element->setOption('address_type', 'postcode.type.home');
        $element->prepareElement(new Form());
        $element->setMessages(['Please enter a postcode']);
        $viewHelper = $this->prepareViewHelper(true);
        $viewHelper->setElementHelper((new \Common\Form\View\Helper\FormRow())->setView($viewHelper->getView()));

        $markup = $viewHelper($element, true);
        $document = new \DOMDocument();
        $document->loadHTML($markup);
        $xpath = new \DOMXPath($document);
        $id = $element->get('postcode')->getAttribute('id');

        self::assertSame(0, $xpath->query('//fieldset | //legend')->length);
        self::assertSame(1, $xpath->query('//div[contains(concat(" ", normalize-space(@class), " "), " postcode-search ")]')->length);
        self::assertSame(1, $xpath->query('//label[@for="' . $id . '" and text()="Home address postcode"]')->length);
        self::assertSame(1, $xpath->query('//input[@id="' . $id . '" and @aria-describedby="searchPostcode-error"]')->length);
        self::assertSame(1, $xpath->query('//button[text()="Find home address"]')->length);
        self::assertSame(1, $xpath->query('//div[contains(@class, "postcode-search__input")]/input[@id="' . $id . '"]')->length);
        self::assertSame(1, $xpath->query('//div[contains(@class, "postcode-search__button")]/button')->length);
        self::assertSame(1, $xpath->query('//a[text()="Enter home address manually"]')->length);
    }

    public function testUntypedAddressRendersGenericPostcodeSearchLabels(): void
    {
        $form = new Form('test');
        $address = new Address('address');
        $search = $this->postcodeSearch('searchPostcode', ['wrapperElement' => 'div']);
        $address->add($search);
        $form->add($address);
        $form->prepare();
        $helper = $this->prepareViewHelper(true);
        $helper->setElementHelper((new \Common\Form\View\Helper\FormRow())->setView($helper->getView()));

        $document = new \DOMDocument();
        $document->loadHTML($helper($address));
        $xpath = new \DOMXPath($document);
        $id = $search->get('postcode')->getAttribute('id');

        self::assertSame(1, $xpath->query('//label[@for="' . $id . '" and text()="Address postcode"]')->length);
        self::assertSame(1, $xpath->query('//button[text()="Find address"]')->length);
        self::assertSame(1, $xpath->query('//a[text()="Enter address manually"]')->length);
    }

    public function testAdvertContentUsesContainersAndKeepsDateFieldset(): void
    {
        $spec = \Laminas\Stdlib\ArrayUtils::iteratorToArray(
            (new \Laminas\Form\Annotation\AttributeBuilder())->getFormSpecification(
                \Common\Form\Model\Form\Lva\OperatingCentre::class
            )
        );
        $spec['fieldsets'] = array_values(array_filter(
            $spec['fieldsets'],
            static fn(array $item): bool => $item['spec']['name'] === 'advertisements'
        ));
        $spec['elements'] = [];
        unset($spec['input_filter']);
        $elements = new \Laminas\Form\FormElementManager(new \Laminas\ServiceManager\ServiceManager());
        $elements->setAlias('DateSelect', \Common\Form\Elements\Custom\DateSelect::class);
        $elements->setInvokableClass(
            \Common\Form\Elements\Custom\DateSelect::class,
            \Common\Form\Elements\Custom\DateSelect::class
        );
        $form = (new \Laminas\Form\Factory($elements))->createForm($spec);
        $form->prepare();
        $content = $form->get('advertisements')->get('adPlacedContent');

        $helper = $this->prepareViewHelper(true);
        $view = $helper->getView();
        $plugins = $view->getHelperPluginManager();
        $plugins->setService('formfile', new Helper\FormFile());
        $plugins->setService('formhidden', new Helper\FormHidden());
        $plugins->setService('forminput', new Helper\FormInput());
        $plugins->setService('form', new Helper\Form());
        $dateHelper = new \Common\Form\View\Helper\FormDateSelect();
        $dateHelper->setView($view);
        $dateHelper->setTranslator($this->translator());
        $plugins->setService('formdateselect', $dateHelper);
        $row = new \Common\Form\View\Helper\FormRow();
        $row->setView($view);
        $row->setTranslator($this->translator());
        $helper->setElementHelper($row);

        $document = new \DOMDocument();
        $document->loadHTML($helper($content, true));
        $xpath = new \DOMXPath($document);
        self::assertSame(1, $xpath->query('//div[@data-group="advertisements[adPlacedContent]"]')->length);
        self::assertSame(1, $xpath->query('//div[@class="file-uploader"]')->length);
        self::assertSame(0, $xpath->query('//fieldset[contains(@class, "file-uploader")] | //div/legend')->length);
        self::assertSame(1, $xpath->query('//div[@class="file-uploader"]/label[@for]')->length);
        self::assertSame(1, $xpath->query('//fieldset[.//input[@id="adPlacedDate_day"]]')->length);
        self::assertSame(1, $xpath->query('//div[@class="file-uploader"]//input[@type="file"]')->length);
        self::assertSame(1, $xpath->query('//fieldset[@class="date adPlacedDate"]/legend')->length);

        $content->get('adPlacedDate')->setMessages(['dateMissing' => 'Enter a date']);
        $document->loadHTML($helper($content, true));
        $xpath = new \DOMXPath($document);
        self::assertSame(1, $xpath->query('//div[@class="validation-wrapper"]//fieldset[@class="date adPlacedDate"]/legend')->length);
    }

    public function testCertificateUploadLabelsInputAndDescribesHintsAndErrors(): void
    {
        $spec = \Laminas\Stdlib\ArrayUtils::iteratorToArray(
            (new \Laminas\Form\Annotation\AttributeBuilder())->getFormSpecification(
                \Common\Form\Model\Form\Lva\Fieldset\TransportManager\Details::class
            )
        );
        $spec['fieldsets'] = array_values(array_filter(
            $spec['fieldsets'],
            static fn(array $item): bool => $item['spec']['name'] === 'certificate'
        ));
        $spec['elements'] = [];
        unset($spec['input_filter']);
        $details = (new \Laminas\Form\Factory())->createFieldset($spec);
        $details->setName('details');
        $form = new Form();
        $form->add($details);
        $form->prepare();
        $upload = $form->get('details')->get('certificate');
        $file = $upload->get('file');
        $file->setAttribute('aria-describedby', 'existing-description');
        $file->setMessages(['invalid' => 'Invalid file']);
        $upload->get('fileCount')->setMessages(['missing' => 'Upload a certificate']);
        $upload->get('__messages__')->setMessages(['upload' => 'Upload failed']);

        $helper = $this->prepareViewHelper(true);
        $view = $helper->getView();
        $plugins = $view->getHelperPluginManager();
        $plugins->setService('formfile', new Helper\FormFile());
        $plugins->setService('formhidden', new Helper\FormHidden());
        $plugins->setService('forminput', new Helper\FormInput());
        $plugins->setService('form', new Helper\Form());
        $row = new \Common\Form\View\Helper\FormRow();
        $row->setView($view);
        $row->setTranslator($this->translator());
        $helper->setElementHelper($row);

        $document = new \DOMDocument();
        $document->loadHTML($helper($upload, true));
        $xpath = new \DOMXPath($document);
        $input = $xpath->query('//input[@type="file"]')->item(0);
        self::assertNotNull($input);
        $id = $input->getAttribute('id');
        self::assertSame(1, $xpath->query('//div[contains(@class, "file-uploader")]/label[@for="' . $id . '"]')->length);
        self::assertSame(0, $xpath->query('//fieldset | //legend')->length);
        self::assertSame('details[certificate]', $xpath->evaluate('string(//div[contains(@class, "file-uploader")]/@data-group)'));
        $descriptions = explode(' ', $input->getAttribute('aria-describedby'));
        self::assertContains('existing-description', $descriptions);
        foreach (['details[certificate]-hint', $id . '-hint', $id . '-error', 'details[certificate][fileCount]-error', 'details[certificate][__messages__]-error'] as $description) {
            self::assertContains($description, $descriptions);
            self::assertSame(1, $xpath->query('//*[@id="' . $description . '"]')->length);
        }
    }

    public function testUnlabelledUploadKeepsBrowseLabelWithoutEmptyDescriptions(): void
    {
        $upload = new Fieldset('upload');
        $upload->setAttribute('class', 'file-uploader');
        $file = new \Common\Form\Elements\Types\AttachFilesButton('file');
        $file->setOptions(['value' => 'Choose file']);
        $upload->add($file);
        $form = new Form();
        $form->add($upload);
        $form->prepare();

        $helper = $this->prepareViewHelper(true);
        $view = $helper->getView();
        $view->getHelperPluginManager()->setService('formfile', new Helper\FormFile());
        $row = new \Common\Form\View\Helper\FormRow();
        $row->setView($view);
        $row->setTranslator($this->translator());
        $helper->setElementHelper($row);

        $document = new \DOMDocument();
        $document->loadHTML($helper($upload, true));
        $xpath = new \DOMXPath($document);
        self::assertSame(0, $xpath->query('//fieldset | //legend | //div[@class="file-uploader"]/label')->length);
        self::assertSame(1, $xpath->query('//label[contains(text(), "Choose file")]/input[@type="file"]')->length);
        self::assertSame(0, $xpath->query('//input[@type="file"]/@aria-describedby')->length);
    }

    public function testPostcodeSearchRendersTranslatedLabels(): void
    {
        $translations = [
            [
                'postcode.input' => '%s address postcode',
                'postcode.find' => 'Find %s address',
                'postcode.manual_entry' => 'Enter %s address manually',
                'postcode.type.home' => 'home',
            ],
            [
                'postcode.input' => 'Cod post y cyfeiriad %s',
                'postcode.find' => "Dod o hyd i'r cyfeiriad %s",
                'postcode.manual_entry' => 'Rhowch y cyfeiriad %s â llaw',
                'postcode.type.home' => 'cartref',
            ],
        ];

        foreach ($translations as $messages) {
            $translator = m::mock(\Laminas\I18n\Translator\TranslatorInterface::class);
            foreach ($messages as $key => $translation) {
                $translator->shouldReceive('translate')->with($key)->once()->andReturn($translation);
            }
            foreach (['postcode.input' => 2, 'postcode.find' => 3] as $key => $count) {
                $label = ucfirst(sprintf($messages[$key], $messages['postcode.type.home']));
                $translator->shouldReceive('translate')->with($label, 'default')->times($count)->andReturn($label);
            }
            $translator->shouldReceive('translate')
                ->with('postcode.select_address.label', 'default')
                ->twice()
                ->andReturn('postcode.select_address.label');
            $translator->shouldReceive('translate')->with('Select', 'default')->times(3)->andReturn('Select');
            $translator->shouldReceive('translate')
                ->with('postcode.error.not-available', 'default', null)
                ->once()
                ->andReturn('postcode.error.not-available');
            $manualEntry = ucfirst(sprintf($messages['postcode.manual_entry'], $messages['postcode.type.home']));
            $translator->shouldReceive('translate')->with($manualEntry, 'default', null)->once()->andReturn($manualEntry);
            $manualLink = '<p class="govuk-visually-hidden hint govuk-hint postcode-connectionLost">%s</p>'
                . '<p class="hint govuk-hint"><a class="govuk-link" href=#>%s</a></p>';
            $translator->shouldReceive('translate')->with($manualLink, 'default', null)->once()->andReturn($manualLink);
            $helper = $this->prepareViewHelper(true);
            $view = $helper->getView();
            $view->plugin('translate')->setTranslator($translator);
            $view->plugin('formbutton')->setTranslator($translator);
            $row = (new \Common\Form\View\Helper\FormRow())->setView($view);
            $row->setTranslator($translator);
            $helper->setElementHelper($row);

            $search = new PostcodeSearch($translator, 'searchPostcode', ['wrapperElement' => 'div']);
            $search->setOption('address_type', 'postcode.type.home');
            $search->prepareElement(new Form());
            $markup = $helper($search, true);

            $markup = html_entity_decode($markup, ENT_QUOTES | ENT_HTML5, 'UTF-8');
            foreach (['postcode.input', 'postcode.find', 'postcode.manual_entry'] as $key) {
                self::assertStringContainsString(
                    ucfirst(sprintf($messages[$key], $messages['postcode.type.home'])),
                    $markup
                );
            }
        }
    }

    public function testAddressFieldsetsRenderDistinctPostcodeSearchControls(): void
    {
        $form = new Form('test');
        $types = ['home', 'work', 'correspondence', 'establishment', 'consultant'];
        foreach ($types as $name) {
            $address = new Address($name, [
                'label' => ucfirst($name) . ' address',
                'address_type' => 'postcode.type.' . $name,
            ]);
            $address->add($this->postcodeSearch('searchPostcode', ['wrapperElement' => 'div']));
            $form->add($address);
        }
        $form->prepare();
        $helper = $this->prepareViewHelper(true);
        $markup = '';
        foreach ($types as $name) {
            $markup .= $helper($form->get($name));
        }

        $document = new \DOMDocument();
        $document->loadHTML($markup);
        $xpath = new \DOMXPath($document);

        self::assertSame(count($types), $xpath->query('//fieldset')->length);
        foreach ($types as $type) {
            $name = ucfirst($type);
            $fieldset = $xpath->query('//fieldset[legend="' . $name . ' address"]')->item(0);
            self::assertNotNull($fieldset);
            self::assertSame(1, $xpath->query('.//label[text()="' . $name . ' address postcode"]', $fieldset)->length);
            self::assertSame(1, $xpath->query('.//button[text()="Find ' . $type . ' address"]', $fieldset)->length);
            self::assertSame(1, $xpath->query('.//a[text()="Enter ' . $type . ' address manually"]', $fieldset)->length);
        }
    }

    public function testPostcodeInputDescribesFieldsetErrors(): void
    {
        $element = $this->postcodeSearch('lookup');
        $element->setAttribute('id', 'address-lookup');
        $element->setMessages(['First error', 'Second error']);
        $postcode = $element->get('postcode');
        $postcode->setAttribute('type', 'text');
        $postcode->setAttribute('aria-describedby', 'existing-hint');
        $viewHelper = $this->prepareViewHelper(true);

        $viewHelper($element, true);
        $markup = $viewHelper($element, true);

        $this->assertSame('existing-hint address-lookup-error', $postcode->getAttribute('aria-describedby'));
        $this->assertStringContainsString(
            'aria-describedby="existing-hint address-lookup-error"',
            html_entity_decode($markup, ENT_QUOTES, 'UTF-8')
        );
        $this->assertStringContainsString('<div id="address-lookup-error">', $markup);
        $this->assertSame(1, substr_count($markup, 'id="address-lookup-error"'));
    }

    public function testPostcodeInputWithoutErrorsPreservesDescriptions(): void
    {
        $element = $this->postcodeSearch('lookup');
        $postcode = $element->get('postcode');
        $postcode->setAttribute('type', 'text');
        $postcode->setAttribute('aria-describedby', 'existing-hint');
        $viewHelper = $this->prepareViewHelper(true);

        $markup = $viewHelper($element, true);

        $this->assertSame('existing-hint', $postcode->getAttribute('aria-describedby'));
        $this->assertStringContainsString('aria-describedby="existing-hint"', $markup);
        $this->assertStringNotContainsString('lookup-error', $markup);
    }

    /**
     * Prepare View Helper
     *
     * @return FormCollectionViewHelper
     */
    private function postcodeSearch(string $name, array $options = []): PostcodeSearch
    {
        return new PostcodeSearch($this->translator(), $name, $options);
    }

    private function translator(): Translator
    {
        $messages = [
            'postcode.input' => '%s address postcode',
            'postcode.find' => 'Find %s address',
            'postcode.manual_entry' => 'Enter %s address manually',
            'postcode.type.home' => 'home',
            'postcode.type.work' => 'work',
            'postcode.type.correspondence' => 'correspondence',
            'postcode.type.establishment' => 'establishment',
            'postcode.type.consultant' => 'consultant',
        ];
        $loader = new class ($messages) implements \Laminas\I18n\Translator\Loader\RemoteLoaderInterface {
            public function __construct(private readonly array $messages)
            {
            }
            #[\Override]
            public function load($locale, $textDomain): \Laminas\I18n\Translator\TextDomain
            {
                return new \Laminas\I18n\Translator\TextDomain($this->messages);
            }
        };
        $translator = new Translator();
        $translator->getPluginManager()->setService('test-messages', $loader);
        $translator->addRemoteTranslations('test-messages');
        return $translator;
    }

    private function prepareViewHelper(bool $useCommonErrors = false)
    {
        $translator = $this->translator();
        $translateHelper = new Translate();
        $translateHelper->setTranslator($translator);

        $doctype = $useCommonErrors ? new Doctype() : m::mock(Doctype::class);

        $container = m::mock(ContainerInterface::class);
        $helpers = new HelperPluginManager($container);
        $helpers->setService('formrow', new Helper\FormRow());
        $helpers->setService(
            'form_element_errors',
            $useCommonErrors
                ? new FormElementErrors(new FormElementMessageFormatter($translator), $translator)
                : new Helper\FormElementErrors()
        );
        $helpers->setService('translate', $translateHelper);
        $helpers->setService('doctype', $doctype);
        $view = new PhpRenderer();
        $view->setHelperPluginManager($helpers);

        if ($useCommonErrors) {
            $helpers->setService('form_element', (new \Common\Form\View\Helper\FormElement())->setView($view));
            $helpers->setService('formtext', (new Helper\FormText())->setView($view));
            $helpers->setService('form_label', (new Helper\FormLabel())->setView($view));
            $helpers->setService('formbutton', (new Helper\FormButton())->setView($view));
            $helpers->setService('formselect', (new Helper\FormSelect())->setView($view));
            $helpers->get('formrow')->setView($view);
        }

        $viewHelper = new FormCollectionViewHelper();
        $viewHelper->setView($view);
        $viewHelper->setTranslator($translator);

        return $viewHelper;
    }

    public function testReadOnly(): void
    {
        $mockElement = m::mock(\Laminas\Form\ElementInterface::class);

        $mockHelper = m::mock(\Common\Form\View\Helper\Readonly\FormRow::class);
        $mockHelper->expects('__invoke')->with($mockElement)->andReturn('element');

        $mockFieldsetHlpr = m::mock(\Common\Form\View\Helper\Readonly\FormFieldset::class)->makePartial();

        $iterator = new PriorityQueue();
        $iterator->insert($mockElement);

        $mockFieldset = m::mock(\Laminas\Form\FieldsetInterface::class);
        $mockFieldset->expects('getMessages')->withNoArgs()->andReturn([]);
        $mockFieldset->shouldReceive('getAttribute')->once()->with('id')->andReturn('unit-test');
        $mockFieldset->expects('getAttributes')->withNoArgs()->andReturn([]);
        $mockFieldset->expects('getIterator')->withNoArgs()->andReturn($iterator);
        $mockFieldset->expects('getOption')->with('readonly')->andReturn(true);
        $mockFieldset->expects('getOption')->with('hint')->andReturnNull();
        $mockFieldset->shouldReceive('getOption')->with('hintClass')->andReturnNull()->once();
        $mockFieldset->expects('getOption')->with('remove_if_readonly')->andReturnNull();

        /** @var \Laminas\View\Renderer\PhpRenderer | m\MockInterface $mockView */
        $mockView = m::mock(\Laminas\View\Renderer\PhpRenderer::class);
        $mockView->expects('plugin')->with('readonlyformrow')->andReturn($mockHelper);
        $mockView->expects('plugin')->with(FormFieldset::class)->andReturn($mockFieldsetHlpr);

        $sut = new FormCollectionViewHelper();
        $sut->setView($mockView);

        $markup = $sut($mockFieldset);  //  invoke
        $this->assertSame('<ul class="definition-list readonly">element</ul>', $markup);
    }

    public function testRenderForFileUploadListElementNotItems(): void
    {
        $viewHelper = $this->prepareViewHelper();

        $this->assertSame('', $viewHelper(new FileUploadList('files'), true));
    }

    public function testRenderForFileUploadListElement(): void
    {
        $this->element = new FileUploadList('files');
        $this->element
            ->setAttributes(
                [
                    'title' => 'unit_attr1',
                ]
            )
            ->setOptions(
                [
                    'hint' => '@unit_hint@',
                ]
            );

        $this->element->add(new FileUploadListItem('file1'));

        $viewHelper = $this->prepareViewHelper();

        /** @var \Laminas\View\Renderer\PhpRenderer | m\MockInterface $mockView */
        $mockView = m::mock($viewHelper->getView())->makePartial();
        $mockView
            ->shouldAllowMockingMethod('translate')
            ->shouldReceive('translate')
            ->with('common.file-upload.table.col.FileName')
            ->once()
            ->andReturn('_TRANSL_common.file-upload.table.col.FileName');
        $mockView
            ->shouldReceive('translate')
            ->with('@unit_hint@')
            ->once()
            ->andReturn('_TRANSL_@unit_hint@');
        $viewHelper->setView($mockView);

        $actual = $viewHelper($this->element, true);

        $this->assertSame('<div class="help__text">' .
        '<h3 class="file__heading">_TRANSL_common.file-upload.table.col.FileName</h3>' .
        '<ul title="unit_attr1" data-group="files" aria-describedby="files-hint">' .
        '<p id="files-hint" class="hint govuk-hint">_TRANSL_@unit_hint@</p>' .
        '<li data-group="file1"></li>' .
        '</ul>' .
        '</div>', $actual);
    }

    /**
     * @outputBuffering disabled
     */
    public function testRenderForFileUploadListItemElement(): void
    {
        $this->element = new FileUploadListItem('files');

        $viewHelper = $this->prepareViewHelper();

        echo $viewHelper($this->element, true);

        $this->expectOutputRegex('/^<li data-group="files"><\/li>$/');
    }

    /**
     * @outputBuffering disabled
     */
    public function testRenderForHoursWithMessages(): void
    {
        $this->element = new HoursPerWeek('hpw');
        $this->element->setMessages(
            [
                'hoursPerWeekContent' => [
                    'field' => [
                        'MESSAGE'
                    ]
                ]
            ]
        );

        $viewHelper = $this->prepareViewHelper();

        echo $viewHelper($this->element, true);

        $this->expectOutputRegex(
            '/^<div class="validation-wrapper"><ul><li>(.*)<\/li><\/ul>'
            . '<fieldset data-group="hpw"><\/fieldset><\/div>$/'
        );
    }

    public function testRenderRadioHorizontal(): void
    {
        $mockView = m::mock(PhpRenderer::class);
        $mockView->shouldReceive('plugin')->with('formrow')->once()->andReturn(
            m::mock(Helper\AbstractHelper::class)
        );
        $mockView->shouldReceive('plugin')->with('escapehtml')->once()->andReturn(
            m::mock(Helper\AbstractHelper::class)
        );
        $mockView->shouldReceive('plugin')->with('escapehtmlattr')->once()->andReturn(
            m::mock(Helper\AbstractHelper::class)
        );
        $mockView->shouldReceive('plugin')->with('formRadioHorizontal')->once()->andReturn(
            static fn() => "formRadioHorizontal MARKUP"
        );
        $mockView->expects('plugin')->with('doctype')->andReturn(
            m::mock(Doctype::class)
        );
        $sut = new FormCollection();
        $sut->setView($mockView);

        $element = new Fieldset();
        $element->add(new RadioHorizontal('test'));

        $output = $sut->render($element);

        $this->assertSame('<fieldset>formRadioHorizontal MARKUP</fieldset>', $output);
    }

    public function testRenderRadioVertical(): void
    {
        $mockView = m::mock(PhpRenderer::class);
        $mockView->shouldReceive('plugin')->with('formRadioVertical')->once()->andReturn(
            static fn() => "formRadioVertical MARKUP"
        );

        $sut = new FormCollection();
        $sut->setView($mockView);

        $element = new RadioVertical('test');

        $output = $sut->render($element);

        $this->assertSame('formRadioVertical MARKUP', $output);
    }

    /**
     *
     * @outputBuffering disabled
     */
    public function testRenderWithHintAndClass(): void
    {
        $this->prepareElement();

        $viewHelper = $this->prepareViewHelper();

        $this->element->setOption('hint-position', 'below');
        $this->element->setOption('hintClass', 'form-hint');

        echo $viewHelper($this->element, true);

        $this->expectOutputRegex(
            '/^<fieldset class="class" data-group="test" aria-describedby="test-hint"><legend>(.*)<\/legend>'
            . '<span data-template="(.*)"><\/span><p id="test-hint" class="form-hint">(.*)<\/p><\/fieldset>$/'
        );
    }
}
