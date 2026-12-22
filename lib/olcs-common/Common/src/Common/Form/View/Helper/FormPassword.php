<?php

declare(strict_types=1);

namespace Common\Form\View\Helper;

use Laminas\Form\ElementInterface;
use Laminas\Form\View\Helper\AbstractHelper;
use Laminas\Form\View\Helper\FormPassword as LaminasFormPassword;
use Laminas\View\Renderer\RendererInterface;

class FormPassword extends AbstractHelper
{
    private LaminasFormPassword $passwordInput;

    public function __construct()
    {
        $this->passwordInput = new LaminasFormPassword();
    }

    #[\Override]
    public function setView(RendererInterface $view): static
    {
        parent::setView($view);
        $this->passwordInput->setView($view);
        return $this;
    }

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

        $this->passwordInput->setTranslator($this->getTranslator(), $this->getTranslatorTextDomain());
        $this->passwordInput->setTranslatorEnabled($this->isTranslatorEnabled());

        return $view->render('partials/auth/password-input', [
            'element' => $element,
            'input' => $this->passwordInput->render($element),
            'language' => $language,
            'forgotPasswordUrl' => $options['forgotPasswordUrl'] ?? null,
        ]);
    }

    #[\Override]
    public function setDoctype(string $doctype)
    {
        parent::setDoctype($doctype);
        $this->passwordInput->setDoctype($doctype);
        return $this;
    }

    #[\Override]
    public function setEncoding(string $encoding)
    {
        parent::setEncoding($encoding);
        $this->passwordInput->setEncoding($encoding);
        return $this;
    }

    #[\Override]
    public function addValidAttribute(string $attribute)
    {
        parent::addValidAttribute($attribute);
        $this->passwordInput->addValidAttribute($attribute);
        return $this;
    }

    #[\Override]
    public function addValidAttributePrefix(string $prefix)
    {
        parent::addValidAttributePrefix($prefix);
        $this->passwordInput->addValidAttributePrefix($prefix);
        return $this;
    }

    #[\Override]
    public function addTranslatableAttribute(string $attribute)
    {
        parent::addTranslatableAttribute($attribute);
        $this->passwordInput->addTranslatableAttribute($attribute);
        return $this;
    }

    #[\Override]
    public function addTranslatableAttributePrefix(string $prefix)
    {
        parent::addTranslatableAttributePrefix($prefix);
        $this->passwordInput->addTranslatableAttributePrefix($prefix);
        return $this;
    }
}
