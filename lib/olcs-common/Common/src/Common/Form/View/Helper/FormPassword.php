<?php

declare(strict_types=1);

namespace Common\Form\View\Helper;

use Laminas\Form\ElementInterface;
use Laminas\Form\View\Helper\FormPassword as LaminasFormPassword;

class FormPassword extends LaminasFormPassword
{
    public function __invoke(?ElementInterface $element = null, array $options = [])
    {
        return $element === null ? $this : $this->render($element, $options);
    }

    public function render(ElementInterface $element, array $options = []): string
    {
        $element = clone $element;
        $id = $element->getAttribute('id') ?: $element->getName();
        $element->setAttribute('id', $id);

        $classes = preg_split('/\s+/', trim((string) $element->getAttribute('class')), -1, PREG_SPLIT_NO_EMPTY);
        $classes = array_merge($classes, [
            'govuk-input',
            'govuk-password-input__input',
            'govuk-js-password-input-input',
        ]);
        if (!empty($options['inputClass'])) {
            $classes = array_merge($classes, preg_split('/\s+/', trim($options['inputClass'])));
        }
        if ($element->getMessages() !== []) {
            $classes[] = 'govuk-input--error';
        }
        $element->setAttributes([
            'class' => implode(' ', array_unique($classes)),
            'autocomplete' => $element->getAttribute('autocomplete') ?: 'current-password',
            'spellcheck' => 'false',
            'autocapitalize' => 'none',
        ]);

        $describedBy = preg_split(
            '/\s+/',
            trim((string) $element->getAttribute('aria-describedby')),
            -1,
            PREG_SPLIT_NO_EMPTY
        );
        if ($element->getOption('hint')) {
            $describedBy[] = $id . '-hint';
        }
        if ($element->getOption('hint-below')) {
            $describedBy[] = $id . '-hint-below';
        }
        if ($element->getMessages() !== []) {
            $describedBy[] = $id . '-error';
        }
        if ($describedBy !== []) {
            $element->setAttribute('aria-describedby', implode(' ', array_unique($describedBy)));
        }

        $view = $this->getView();
        $language = $options['language'] ?? $view->plugin('languageNavigation')->currentLanguage();

        return $view->render('partials/auth/password-input', [
            'element' => $element,
            'input' => parent::render($element),
            'language' => $language,
            'forgotPasswordUrl' => $options['forgotPasswordUrl'] ?? null,
        ]);
    }
}
