<?php

declare(strict_types=1);

namespace CommonTest\Form\View\Helper;

use Common\Form\Elements\Types\DvlaVrmSearch;
use Common\Form\Elements\Types\VehicleTableSearch;
use Common\Form\View\Helper\FormInputSearch;
use DOMDocument;
use DOMXPath;
use Laminas\Form\Form;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase as TestCase;
use Laminas\Form\ElementInterface;
use Laminas\View\Renderer\PhpRenderer;

final class FormInputSearchTest extends TestCase
{
    /**
     * @var FormInputSearch
     */
    protected $sut;

    #[\Override]
    protected function setUp(): void
    {
        $this->sut = new FormInputSearch();
    }

    public function testInvoke(): void
    {
        $returnedValue = 'string';

        $mockElement = m::mock(ElementInterface::class);
        $mockView = m::mock(PhpRenderer::class);
        $vars = m::mock();
        $mockView->expects('vars')->withNoArgs()->andReturn($vars);
        $vars->expects('getArrayCopy')->withNoArgs()->andReturn(['VAR' => 'FOO']);
        $mockView->expects('render')
            ->with('partials/form/input-search', ['VAR' => 'FOO', 'fieldsetElement' => $mockElement])
            ->andReturn($returnedValue);

        $this->sut->setView($mockView);

        $this->assertSame($returnedValue, $this->sut->__invoke($mockElement));
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('searchMarkupProvider')]
    public function testSearchWrapperAndInputMarkup(
        string $searchClass,
        ?string $legend,
        bool $hasError
    ): void {
        $search = new $searchClass('vehicle-search');
        $search->setOption('label', 'Vehicle registration');
        if ($legend !== null) {
            $search->setOption('legend', $legend);
        }
        $form = new Form();
        $form->add($search);
        if ($hasError) {
            $search->setMessages(['search-value' => ['isEmpty' => 'Enter a registration']]);
        }
        $form->prepare();

        $view = new \Laminas\View\Renderer\PhpRenderer();
        $view->setResolver(new \Laminas\View\Resolver\TemplateMapResolver([
            'input-search' => __DIR__ . '/../../../../../../../Common/view/partials/form/input-search.phtml',
        ]));
        $translate = new \Laminas\I18n\View\Helper\Translate();
        $translate->setTranslator(new \CommonTest\Common\Util\DummyTranslator());
        $view->getHelperPluginManager()->setService('translate', $translate);
        $html = $view->render('input-search', ['fieldsetElement' => $search]);

        $document = new DOMDocument();
        self::assertTrue($document->loadHTML($html));
        $xpath = new DOMXPath($document);
        $wrapper = $legend === null ? 'div' : 'fieldset';
        $class = $legend === null ? 'lookup govuk-form-group' : 'lookup';
        self::assertCount(1, $xpath->query('//' . $wrapper . '[@class="' . $class . '" and @data-group="vehicle-search"]'));
        self::assertCount($legend === null ? 0 : 1, $xpath->query('//fieldset/legend/h2'));
        self::assertCount(1, $xpath->query('//label[@for="vehicle-search[search-value]"]'));
        self::assertCount(1, $xpath->query('//input[@id="vehicle-search[search-value]"]'));
        $input = $xpath->query('//input[@id="vehicle-search[search-value]"]')->item(0);
        self::assertSame(
            'vehicle-search[search-value]-hint' . ($hasError ? ' vehicle-search[search-value]-error' : ''),
            $input->getAttribute('aria-describedby')
        );
        self::assertCount($hasError ? 1 : 0, $xpath->query('//p[@id="vehicle-search[search-value]-error"]'));
    }

    public static function searchMarkupProvider(): array
    {
        return [
            'add vehicle' => [DvlaVrmSearch::class, null, false],
            'add vehicle with error' => [DvlaVrmSearch::class, null, true],
            'vehicle list with legend' => [VehicleTableSearch::class, 'Search vehicles', false],
            'vehicle list with legend and error' => [VehicleTableSearch::class, 'Search vehicles', true],
        ];
    }
}
