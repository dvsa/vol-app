<?php

declare(strict_types=1);

namespace CommonTest\Form\Elements\Types;

use Common\Form\Elements\Types\PostcodeSearch;
use DMS\PHPUnitExtensions\ArraySubset\Assert;
use Laminas\Form\Element\Text;
use Laminas\Form\Form;
use Laminas\I18n\Translator\Translator;
use Laminas\I18n\Translator\TranslatorInterface;

/**
 * PostcodeTest
 */
final class PostcodeTest extends \PHPUnit\Framework\TestCase
{
    public function testConstructorPostcodeElement(): void
    {
        $sut = new PostcodeSearch(new Translator(), 'foo');

        $postcodeElement = $sut->get('postcode');
        $this->assertInstanceOf(Text::class, $postcodeElement);

        $attributes = $postcodeElement->getAttributes();
        $this->assertArraySubsetRecursive(
            [
                'class' => 'short js-input',
                'data-container-class' => 'inline postcode-search__input',
            ],
            $attributes
        );
        $this->assertMatchesRegularExpression('/postcodeInput[0-9]/', $attributes['id']);
    }

    public function testConstructorPostcodeElementNumberIsIncremented(): void
    {
        $sut1 = new PostcodeSearch(new Translator(), 'foo');
        $sut2 = new PostcodeSearch(new Translator(), 'bar');

        $this->assertNotEquals(
            $sut1->get('postcode')->getAttributes()['id'],
            $sut2->get('postcode')->getAttributes()['id']
        );
    }

    public function testTranslatedTemplatesHandleAllTypesAndNoType(): void
    {
        $languages = [
            [
                'postcode.input' => '%s address postcode',
                'postcode.find' => 'Find %s address',
                'postcode.manual_entry' => 'Enter %s address manually',
                'postcode.type.home' => 'home',
                'postcode.type.work' => 'work',
                'postcode.type.correspondence' => 'correspondence',
                'postcode.type.establishment' => 'establishment',
                'postcode.type.consultant' => 'consultant',
            ],
            [
                'postcode.input' => 'Cod post y cyfeiriad %s',
                'postcode.find' => "Dod o hyd i'r cyfeiriad %s",
                'postcode.manual_entry' => 'Rhowch y cyfeiriad %s â llaw',
                'postcode.type.home' => 'cartref',
                'postcode.type.work' => 'gwaith',
                'postcode.type.correspondence' => 'gohebu',
                'postcode.type.establishment' => 'y sefydliad',
                'postcode.type.consultant' => 'yr ymgynghorydd',
            ],
        ];
        foreach ($languages as $messages) {
            $translator = $this->createStub(TranslatorInterface::class);
            $translator->method('translate')->willReturnCallback(static fn(string $key): string => $messages[$key] ?? $key);
            $search = new PostcodeSearch($translator, 'searchPostcode');
            foreach (['home', 'work', 'correspondence', 'establishment', 'consultant', null, ''] as $type) {
                $key = $type === null || $type === '' ? $type : 'postcode.type.' . $type;
                $search->setOption('address_type', $key);
                $search->prepareElement(new Form());
                $translatedType = $key === null || $key === '' ? '' : $messages[$key];
                $expected = static fn(string $template): string => ucfirst(trim(str_replace(
                    '  ',
                    ' ',
                    sprintf($template, $translatedType)
                )));

                self::assertSame($expected($messages['postcode.input']), $search->get('postcode')->getLabel());
                self::assertSame($expected($messages['postcode.find']), $search->get('search')->getLabel());
                self::assertSame(
                    ['postcode.error.not-available', $expected($messages['postcode.manual_entry'])],
                    $search->get('manual-link')->getTokens()
                );
            }
        }
    }

    public function testUnspecifiedTypeProducesNaturalEnglishDefaults(): void
    {
        $messages = [
            'postcode.input' => '%s address postcode',
            'postcode.find' => 'Find %s address',
            'postcode.manual_entry' => 'Enter %s address manually',
        ];
        $translator = $this->createStub(TranslatorInterface::class);
        $translator->method('translate')->willReturnCallback(static fn(string $key): string => $messages[$key]);
        $search = new PostcodeSearch($translator, 'searchPostcode');
        $search->prepareElement(new Form());

        self::assertSame('Address postcode', $search->get('postcode')->getLabel());
        self::assertSame('Find address', $search->get('search')->getLabel());
        self::assertSame(
            ['postcode.error.not-available', 'Enter address manually'],
            $search->get('manual-link')->getTokens()
        );
    }

    private function assertArraySubsetRecursive(array $subset, array $array): void
    {
        foreach ($subset as $key => $value) {
            $this->assertArrayHasKey($key, $array);
            if (is_array($value)) {
                $this->assertArraySubsetRecursive($value, $array[$key]);
            } else {
                $this->assertEquals($value, $array[$key]);
            }
        }
    }
}
