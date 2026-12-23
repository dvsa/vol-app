<?php

declare(strict_types=1);

namespace OlcsTest\Form;

use Common\Form\Elements\Types\HtmlTranslated;
use Common\Form\Elements\Validators\Messages\FormElementMessageFormatter;
use Common\Form\View\Helper\FormCheckbox;
use Common\Form\View\Helper\FormErrors;
use Laminas\Form\Annotation\Attributes;
use Laminas\Form\Annotation\Options;
use Laminas\Form\Element\Checkbox;
use Laminas\Form\Fieldset;
use Laminas\Form\Form;
use Laminas\I18n\Translator\Translator;
use Olcs\Form\Model\Form\Surrender\CurrentDiscs\Fieldset\Header;
use Olcs\Form\Model\Form\Surrender\CurrentDiscs\Fieldset\InPossession;
use PHPUnit\Framework\TestCase;
use ReflectionProperty;

final class CurrentDiscsErrorSummaryTest extends TestCase
{
    public function testDiscCountErrorLinksToFirstAnswerInsteadOfHeader(): void
    {
        $property = new ReflectionProperty(Header::class, 'header');
        $options = $property->getAttributes(Options::class)[0]->newInstance()->getOptions();
        $header = new HtmlTranslated('header', $options);
        $headerSection = new Fieldset('headerSection');
        $headerSection->add($header);

        $property = new ReflectionProperty(InPossession::class, 'inPossession');
        $attributes = $property->getAttributes(Attributes::class)[0]->newInstance()->getAttributes();
        $checkbox = new Checkbox('inPossession');
        $checkbox->setAttributes($attributes);
        $possessionSection = new Fieldset('possessionSection');
        $possessionSection->add($checkbox);

        $form = new Form();
        $form->add($headerSection);
        $form->add($possessionSection);
        $form->setMessages(['headerSection' => ['header' => ['disc_count_mismatch' => 'Check the number of discs']]]);

        $translator = new Translator();
        $errors = new FormErrors(new FormElementMessageFormatter($translator), $translator);
        $view = new \Laminas\View\Renderer\PhpRenderer();
        $view->getHelperPluginManager()->setService('addTags', new \Common\View\Helper\AddTags());
        $errors->setView($view);
        $summaryBefore = $errors($form);
        $form->prepare();
        $helper = new FormCheckbox(new \Laminas\Form\View\Helper\FormCheckbox());
        $helper->prepareElement($checkbox);
        $markup = $helper->renderInput($checkbox);

        foreach ([$summaryBefore, $errors($form)] as $summary) {
            $document = new \DOMDocument();
            $document->loadHTML($summary . $markup);
            $xpath = new \DOMXPath($document);
            $target = substr($xpath->evaluate('string(//a/@href)'), 1);
            self::assertNotSame('', $target);
            self::assertSame($checkbox->getAttribute('id'), $target);
            self::assertSame(1, $xpath->query('//input[@type="checkbox" and @id="' . $target . '"]')->length);
        }
    }
}
