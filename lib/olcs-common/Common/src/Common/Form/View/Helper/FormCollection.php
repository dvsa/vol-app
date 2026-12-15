<?php

/**
 * Form Collection wrapper
 *
 * @author Rob Caiger <rob@clocal.co.uk>
 */

namespace Common\Form\View\Helper;

use Common\Form\Elements\Types\AbstractInputSearch;
use Common\Form\Elements\Types\AttachFilesButton;
use Common\Form\Elements\Types\CheckboxAdvanced;
use Common\Form\Elements\Types\CompanyNumber;
use Common\Form\Elements\Types\FileUploadList;
use Common\Form\Elements\Types\FileUploadListItem;
use Common\Form\Elements\Types\HoursPerWeek;
use Common\Form\Elements\Types\InputSearch;
use Common\Form\Elements\Types\PostcodeSearch;
use Common\Form\Elements\Types\RadioHorizontal;
use Common\Form\Elements\Types\RadioVertical;
use Common\Form\View\Helper\Readonly\FormFieldset;
use Common\Util\AriaDescribedBy;
use Laminas\Form\Element\Collection as CollectionElement;
use Laminas\Form\ElementInterface;
use Laminas\Form\FieldsetInterface;
use Laminas\Form\LabelAwareInterface;

/**
 * Form Collection wrapper
 *
 * @author Rob Caiger <rob@clocal.co.uk>
 */
class FormCollection extends \Laminas\Form\View\Helper\FormCollection
{
    /**
     * Instance map to view helper
     *
     * @var array
     */
    protected $classMap = [
        RadioHorizontal::class => 'formRadioHorizontal',
        CheckboxAdvanced::class => 'formRow',
        RadioVertical::class => 'formRadioVertical',
        AbstractInputSearch::class => FormInputSearch::class,
    ];

    private static $htmlFileUploadCntr =
        '<div class="help__text"><h3 class="file__heading">%s</h3><ul%s>%s%s</ul></div>';

    /**
     * @var bool
     */
    protected $readOnly = false;

    /**
     * Hint format
     *
     * @var string
     */
    private static $hintFormat = '<%s id="%s" class="%s">%s</%s>';

    private static $hintClass = 'hint govuk-hint';

    /**
     * Set Is Form in Read only status
     *
     * @param boolean $readOnly Is Read Only
     *
     * @return $this
     */
    public function setReadOnly($readOnly)
    {
        $this->readOnly = $readOnly;
        return $this;
    }

    /**
     * Is Form in Read only status
     *
     * @return boolean
     */
    public function isReadOnly()
    {
        return $this->readOnly;
    }

    /**
     * Render a collection by iterating through all fieldsets and elements
     *
     * @param ElementInterface $element Element
     */
    #[\Override]
    public function render(ElementInterface $element): string
    {
        foreach ($this->classMap as $class => $helperName) {
            if ($element instanceof $class) {
                $helper = $this->view->plugin($helperName);
                return $helper($element);
            }
        }

        $messages = $element->getMessages();

        if ($element instanceof HoursPerWeek && isset($messages['hoursPerWeekContent'])) {
            $tmpMessages = [];
            foreach ($messages['hoursPerWeekContent'] as $fieldMessages) {
                foreach ($fieldMessages as $fieldMessage) {
                    $tmpMessages[] = $fieldMessage;
                }
            }

            unset($messages['hoursPerWeekContent']);
            $messages = array_merge($messages, $tmpMessages);
        }

        $renderer = $this->getView();
        if (!method_exists($renderer, 'plugin')) {
            // Bail early if renderer is not pluggable
            return '';
        }

        $hint = $element->getOption('hint');
        $hintClass = $element->getOption('hintClass') ?: self::$hintClass;
        $hintId = ($element->getAttribute('id') ?? $element->getName()) . '-hint';
        if (!empty($hint)) {
            $view = $this->getView();
            $wrapperElement = $element->getOption('hint-wrapper-element') ?? 'p';
            $hint = sprintf(self::$hintFormat, $wrapperElement, $hintId, $hintClass, $view->translate($hint), $wrapperElement);
        }

        $attributes       = $element->getAttributes();

        unset($attributes['name']);

        $markup           = '';
        $templateMarkup   = '';
        $readOnly = $this->isReadOnly() || $element->getOption('readonly');

        /** @var callable $elementHelper */
        $elementHelper    = (
            $readOnly ?
            $this->getView()->plugin('readonlyformrow') :
            $this->getElementHelper()
        );

        // hide readonly elements with additional option remove_if_readonly
        // e.g. HtmlTranslatable elements where we don't know whether to hide or not
        if ($readOnly && $element->getOption('remove_if_readonly')) {
            return '';
        }

        /** @var callable $fieldsetHelper */
        $fieldsetHelper = (
            $readOnly
            ? $this->view->plugin(FormFieldset::class)
            : $this->getFieldsetHelper()
        );

        if ($element instanceof CollectionElement && $element->shouldCreateTemplate()) {
            $templateMarkup = $this->renderTemplate($element);
        }

        if ($element instanceof CompanyNumber && $messages !== []) {
            $attributes['class'] = '';
        }

        if ($element instanceof PostcodeSearch && $messages !== [] && !$readOnly) {
            $errorsHelper = $this->view->plugin('form_element_errors');
            assert($errorsHelper instanceof FormElementErrors, 'Expected instance of ' . FormElementErrors::class);
            $postcode = $element->get('postcode');
            $postcode->setAttribute('aria-describedby', AriaDescribedBy::merge(
                $postcode->getAttribute('aria-describedby'),
                $errorsHelper->getErrorId($element)
            ));
        }

        $uploadInput = null;
        if (!$readOnly && $element instanceof FieldsetInterface && $element->has('file')) {
            $file = $element->get('file');
            if ($file instanceof AttachFilesButton) {
                $uploadInput = $file;
                if (!$file->getAttribute('id')) {
                    $file->setAttribute('id', $file->getName());
                }

                $describedBy = $file->getAttribute('aria-describedby');
                if (!empty($hint)) {
                    $describedBy = AriaDescribedBy::merge($describedBy, $hintId);
                }
                foreach (['fileCount', '__messages__'] as $errorFieldName) {
                    if ($element->has($errorFieldName)) {
                        $errorField = $element->get($errorFieldName);
                        if ($errorField->getMessages() !== []) {
                            $errorsHelper = $this->view->plugin('form_element_errors');
                            assert($errorsHelper instanceof FormElementErrors);
                            $describedBy = AriaDescribedBy::merge($describedBy, $errorsHelper->getErrorId($errorField));
                        }
                    }
                }
                if ($describedBy) {
                    $file->setAttribute('aria-describedby', $describedBy);
                }
            }
        }

        $hintTarget = null;
        if (
            !$readOnly && !empty($hint)
            && ($element->getOption('shouldWrap') || $this->shouldWrap)
            && $element instanceof FieldsetInterface
            && ($hintTargetName = $element->getOption('hint-for'))
        ) {
            $hintTarget = $element->get($hintTargetName);
            $hintTarget->setAttribute('aria-describedby', AriaDescribedBy::merge(
                $hintTarget->getAttribute('aria-describedby'),
                $hintId
            ));
        }

        foreach ($element->getIterator() as $elementOrFieldset) {
            // Check if this element class has a bespoke view helper
            foreach ($this->classMap as $class => $helperName) {
                if ($elementOrFieldset instanceof $class) {
                    $helper = $this->view->plugin($helperName);
                    $markup .= $helper($elementOrFieldset);
                    continue 2;
                }
            }

            if ($elementOrFieldset instanceof FieldsetInterface) {
                $markup .= $fieldsetHelper($elementOrFieldset);
            } elseif ($elementOrFieldset instanceof ElementInterface) {
                $markup .= $elementHelper($elementOrFieldset);
            }
        }

        if ($readOnly) {
            if ($markup === '') {
                return '';
            }

            return '<ul class="definition-list readonly">' . $markup . '</ul>';
        }

        // If $templateMarkup is not empty, use it for simplify adding new element in JavaScript
        if ($templateMarkup !== '' && $templateMarkup !== '0') {
            $markup .= $templateMarkup;
        }

        $fieldsetWrapper = $uploadInput ? 'div' : ($element->getOption('wrapperElement') ?: 'fieldset');

        if (
            $fieldsetWrapper === 'div'
            && $messages !== []
            && in_array('govuk-form-group', preg_split('/\s+/', trim((string) ($attributes['class'] ?? ''))), true)
        ) {
            $attributes['class'] .= ' govuk-form-group--error';
        }

        // Every collection is wrapped by a fieldset if needed
        if ($element->getOption('shouldWrap') || $this->shouldWrap) {
            $label = $element->getLabel();
            $legend = '';

            if ($label !== null && $label !== '' && $label !== '0') {
                if (null !== ($translator = $this->getTranslator())) {
                    $label = $translator->translate(
                        $label,
                        $this->getTranslatorTextDomain()
                    );
                }

                if (! $element instanceof LabelAwareInterface || ! $element->getLabelOption('disable_html_escape')) {
                    $escapeHtmlHelper = $this->getEscapeHtmlHelper();
                    $label = $escapeHtmlHelper($label);
                }

                if ($element->getOption('legend-as-page-heading') === true) {
                    $label = sprintf('<h1 class="govuk-fieldset__heading">%s</h1>', $label);
                }

                $labelAttributes = $element->getLabelAttributes();
                if ($uploadInput) {
                    $labelAttributes['for'] = $uploadInput->getAttribute('id');
                }

                if (!empty($labelAttributes['for'])) {
                    $labelHelper = $this->view->plugin('form_label');
                    $legend = $labelHelper->openTag($labelAttributes) . $label . $labelHelper->closeTag();
                } else {
                    $legendAttributesString = $this->createAttributesString($labelAttributes);
                    if ($legendAttributesString !== '' && $legendAttributesString !== '0') {
                        $legendAttributesString = ' ' . $legendAttributesString;
                    }
                    $legend = $element->getOption('label-as-heading') === true
                        ? sprintf('<h2 class="legend">%s</h2>', $label)
                        : sprintf('<legend%s>%s</legend>', $legendAttributesString, $label);
                }
            }

            $subtitle = $element->getOption('subtitle');
            if ($subtitle !== null && $subtitle !== '') {
                $legend .= $this->view->translate($subtitle);
            }

            // it's helpful from a JS perspective to give our containers
            // (usually fieldsets) an attribute so we can latch on to them
            // explicitally rather than sniffing around in the DOM
            if (($fieldsetName = $element->getName()) !== null) {
                $attributes['data-group'] = $fieldsetName;
            }

            $actionAfter = $element->getOption('action-after');
            if ($actionAfter) {
                $markup .=  $this->view->translate($actionAfter);
            }

            if (!empty($hint) && !$uploadInput && !$hintTarget) {
                $attributes['aria-describedby'] = $hintId;
            }

            $attributesString = $this->createAttributesString($attributes);
            if ($attributesString !== '' && $attributesString !== '0') {
                $attributesString = ' ' . $attributesString;
            }

            if ($element instanceof FileUploadList) {
                if ($markup !== '' && $markup !== '0') {
                    $markup = sprintf(
                        self::$htmlFileUploadCntr,
                        $this->view->translate('common.file-upload.table.col.FileName'),
                        $attributesString,
                        $hint,
                        $markup
                    );
                } else {
                    $markup = '';
                }
            } elseif ($element instanceof FileUploadListItem) {
                $markup = sprintf('<li%s>%s%s</li>', $attributesString, $hint, $markup);
            } elseif ($element->getOption('hint-position') === 'below') {
                $markup = sprintf('<%s%s>%s%s%s</%s>', $fieldsetWrapper, $attributesString, $legend, $markup, $hint, $fieldsetWrapper);
            } else {
                $markup = sprintf('<%s%s>%s%s%s</%s>', $fieldsetWrapper, $attributesString, $legend, $hint, $markup, $fieldsetWrapper);
            }
        }

        if ($messages === []) {
            return $markup;
        }

        if (
            !($element instanceof PostcodeSearch)
            && !($element instanceof CompanyNumber)
            && !($element instanceof HoursPerWeek)
            && !$element->getOption('showErrors')
        ) {
            return $markup;
        }

        $elementErrors = $this->view->plugin('form_element_errors')->render($element);

        return sprintf('<div class="validation-wrapper">%s%s</div>', $elementErrors, $markup);
    }
}
