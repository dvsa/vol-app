<?php

declare(strict_types=1);

namespace Dvsa\Olcs\Api\Service\EditorJs;

/**
 * Purifies HTML rendered by the GOV.UK EditorJS library, allowing only what that
 * library's sanitise schema says it can emit
 */
final class GovukHtmlPurifier
{
    // HTMLPurifier only knows HTML 4: these are the content models it needs to keep
    // GOV.UK markup intact (a summary list wraps dt and dd in a div inside the dl)
    private const array CONTENT_MODELS = [
        'details' => ['Block', 'Flow'],
        'summary' => ['Block', 'Flow'],
        'button' => ['Inline', 'Inline'],
        'dl' => ['List', 'Optional: dt | dd | div'],
        'div' => ['Block', 'Optional: Flow | #PCDATA | dt | dd'],
    ];

    private ?\HTMLPurifier $purifier = null;

    /**
     * @param array<string, array<string, true|list<string>>> $schema element => attribute => allowed values
     */
    public function __construct(private readonly \HTMLPurifier_Config $config, private readonly array $schema)
    {
    }

    /**
     * @param string $path the sanitize-schema.json published with the library
     */
    public static function fromSchemaFile(\HTMLPurifier_Config $config, string $path): self
    {
        $published = json_decode((string) file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);

        $schema = [];
        foreach ($published['components'] as $elements) {
            foreach ($elements as $element => $attributes) {
                $schema[$element] ??= [];
                foreach ($attributes as $attribute => $rule) {
                    $existing = $schema[$element][$attribute] ?? [];
                    $schema[$element][$attribute] = $rule === true || $existing === true
                        ? true
                        : array_values(array_unique([...$existing, ...$rule]));
                }
            }
        }

        return new self($config, $schema);
    }

    public function purify(string $html): string
    {
        $this->purifier ??= new \HTMLPurifier($this->configure());

        return trim($this->purifier->purify($html));
    }

    private function configure(): \HTMLPurifier_Config
    {
        $config = $this->config;
        $classes = [];
        $allowedAttributes = [];

        foreach ($this->schema as $element => $attributes) {
            foreach ($attributes as $attribute => $rule) {
                if ($attribute === 'class') {
                    array_push($classes, ...$rule);
                }
                $allowedAttributes[] = $element . '.' . $attribute;
            }
        }

        // HTMLPurifier writes <br /> unless told the document is HTML, and the stored
        // markup has to match what the library rendered
        $config->set('HTML.Doctype', 'HTML 4.01 Transitional');
        $config->set('HTML.DefinitionID', 'govuk-editorjs');
        $config->set('HTML.DefinitionRev', 1);
        $config->set('Attr.EnableID', true);
        $config->set('Attr.AllowedClasses', array_values(array_unique($classes)));
        $config->set('URI.AllowedSchemes', ['http' => true, 'https' => true, 'mailto' => true, 'tel' => true]);
        $config->set('HTML.AllowedElements', array_keys($this->schema));
        $config->set('HTML.AllowedAttributes', $allowedAttributes);

        $definition = $config->maybeGetRawHTMLDefinition();
        if ($definition !== null) {
            $this->extend($definition);
        }

        return $config;
    }

    private function extend(\HTMLPurifier_HTMLDefinition $definition): void
    {
        foreach (self::CONTENT_MODELS as $element => [$type, $contents]) {
            if (isset($this->schema[$element])) {
                $definition->addElement($element, $type, $contents, 'Common');
            }
        }

        foreach ($this->schema as $element => $attributes) {
            foreach ($attributes as $attribute => $rule) {
                if (in_array($attribute, ['class', 'id', 'href', 'scope'], true)) {
                    continue;
                }
                $definition->addAttribute($element, $attribute, $rule === true ? 'Text' : 'Enum#' . implode(',', $rule));
            }
        }
    }
}
