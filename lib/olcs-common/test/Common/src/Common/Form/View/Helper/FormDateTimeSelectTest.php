<?php

declare(strict_types=1);

namespace CommonTest\Form\View\Helper;

use Common\Form\View\Helper\FormDateTimeSelect;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Laminas\Form\Element\DateTimeSelect;
use Laminas\Form\Element\Text;
use Laminas\Form\View\Helper\FormInput;
use Laminas\Form\View\Helper\FormSelect;
use Laminas\I18n\Translator\Translator;
use Laminas\Mvc\Service\ViewHelperManagerFactory;
use Laminas\View\HelperPluginManager;
use Laminas\View\Renderer\PhpRenderer;
use Psr\Container\ContainerInterface;

/**
 * Form Date Select Test
 *
 * @author Rob Caiger <rob@clocal.co.uk>
 */
final class FormDateTimeSelectTest extends MockeryTestCase
{
    private $sut;

    #[\Override]
    protected function setUp(): void
    {
        $formInput = m::mock(FormInput::class)->makePartial();
        $formSelect = m::mock(FormSelect::class)->makePartial();

        $translator = m::mock(Translator::class);
        $translator->shouldReceive('translate')->andReturnUsing(
            static fn(string $key) => 'translated-' . $key
        );

        $container = m::mock(ContainerInterface::class);
        $helpers = new HelperPluginManager($container);
        $helpers->setService('forminput', $formInput);
        $helpers->setService('formselect', $formSelect);

        /** @var PhpRenderer $view */
        $view = m::mock(PhpRenderer::class)->makePartial();
        $view->setHelperPluginManager($helpers);

        $this->sut = new FormDateTimeSelect();
        $this->sut->setView($view);
        $this->sut->setTranslator($translator);
    }

    public function testRender(): void
    {
        $element = new DateTimeSelect('date');
        $element->setOption('pattern', "d MMMM y 'time' HH:mm:ss");

        $markup = $this->sut->render($element);

        $expected = '<div class="date-time-input"><div class="govuk-date-input"><div class="govuk-date-input__item"><div class="govuk-form-group">'
            . '<label class="govuk-label govuk-date-input__label" for="_day">translated-date-Day</label>'
            . '<input type="text" name="day" id="_day" maxlength="2" class="govuk-input&#x20;govuk-date-input__input&#x20;govuk-input--width-2" inputmode="numeric" value="">'
        . '</div></div> '
        . '<div class="govuk-date-input__item"><div class="govuk-form-group">'
            . '<label class="govuk-label govuk-date-input__label" for="_month">translated-date-Month</label>'
            . '<input type="text" name="month" id="_month" maxlength="2" class="govuk-input&#x20;govuk-date-input__input&#x20;govuk-input--width-2" inputmode="numeric" value="">'
        . '</div></div> '
        . '<div class="govuk-date-input__item"><div class="govuk-form-group">'
            . '<label class="govuk-label govuk-date-input__label" for="_year">translated-date-Year</label>'
            . '<input type="text" name="year" id="_year" maxlength="4" class="govuk-input&#x20;govuk-date-input__input&#x20;govuk-input--width-4" inputmode="numeric" value="">'
        . '</div></div></div>'
        . '<div class="date-time-input__time"> time <select name="hour" id="_hour">'
            . '<option value="00">00</option>'
            . '<option value="01">01</option>'
            . '<option value="02">02</option>'
            . '<option value="03">03</option>'
            . '<option value="04">04</option>'
            . '<option value="05">05</option>'
            . '<option value="06">06</option>'
            . '<option value="07">07</option>'
            . '<option value="08">08</option>'
            . '<option value="09">09</option>'
            . '<option value="10">10</option>'
            . '<option value="11">11</option>'
            . '<option value="12">12</option>'
            . '<option value="13">13</option>'
            . '<option value="14">14</option>'
            . '<option value="15">15</option>'
            . '<option value="16">16</option>'
            . '<option value="17">17</option>'
            . '<option value="18">18</option>'
            . '<option value="19">19</option>'
            . '<option value="20">20</option>'
            . '<option value="21">21</option>'
            . '<option value="22">22</option>'
            . '<option value="23">23</option>'
            . '</select>'
            . ':<select name="minute" id="_minute">'
            . '<option value="00">00</option>'
            . '<option value="15">15</option>'
            . '<option value="30">30</option>'
            . '<option value="45">45</option>'
        . '</select></div></div>';

        $this->assertSame($expected, str_replace("\n", '', $markup));
    }

    public function testRenderWithAllMinutes(): void
    {
        $element = new DateTimeSelect('date');
        $element->setOption('pattern', "d MMMM y 'time' HH:mm:ss");
        $element->setOption('display_every_minute', true);

        $markup = $this->sut->render($element);

        $expected = '<div class="date-time-input"><div class="govuk-date-input"><div class="govuk-date-input__item"><div class="govuk-form-group">'
            . '<label class="govuk-label govuk-date-input__label" for="_day">translated-date-Day</label>'
            . '<input type="text" name="day" id="_day" maxlength="2" class="govuk-input&#x20;govuk-date-input__input&#x20;govuk-input--width-2" inputmode="numeric" value="">'
            . '</div></div> '
            . '<div class="govuk-date-input__item"><div class="govuk-form-group">'
            . '<label class="govuk-label govuk-date-input__label" for="_month">translated-date-Month</label>'
            . '<input type="text" name="month" id="_month" maxlength="2" class="govuk-input&#x20;govuk-date-input__input&#x20;govuk-input--width-2" inputmode="numeric" value="">'
            . '</div></div> '
            . '<div class="govuk-date-input__item"><div class="govuk-form-group">'
            . '<label class="govuk-label govuk-date-input__label" for="_year">translated-date-Year</label>'
            . '<input type="text" name="year" id="_year" maxlength="4" class="govuk-input&#x20;govuk-date-input__input&#x20;govuk-input--width-4" inputmode="numeric" value="">'
            . '</div></div></div>'
            . '<div class="date-time-input__time"> time <select name="hour" id="_hour">'
            . '<option value="00">00</option>'
            . '<option value="01">01</option>'
            . '<option value="02">02</option>'
            . '<option value="03">03</option>'
            . '<option value="04">04</option>'
            . '<option value="05">05</option>'
            . '<option value="06">06</option>'
            . '<option value="07">07</option>'
            . '<option value="08">08</option>'
            . '<option value="09">09</option>'
            . '<option value="10">10</option>'
            . '<option value="11">11</option>'
            . '<option value="12">12</option>'
            . '<option value="13">13</option>'
            . '<option value="14">14</option>'
            . '<option value="15">15</option>'
            . '<option value="16">16</option>'
            . '<option value="17">17</option>'
            . '<option value="18">18</option>'
            . '<option value="19">19</option>'
            . '<option value="20">20</option>'
            . '<option value="21">21</option>'
            . '<option value="22">22</option>'
            . '<option value="23">23</option>'
            . '</select>'
            . ':<select name="minute" id="_minute">';

        for ($i = 0; $i <= 59; ++$i) {
            $minute = str_pad((string) $i, 2, '0', STR_PAD_LEFT);
            $expected .= '<option value="' . $minute . '">' . $minute . '</option>';
        }

        $expected .= '</select></div></div>';

        $this->assertSame($expected, str_replace("\n", '', $markup));
    }

    public function testRenderShouldCreateEmptyWithSeconds(): void
    {
        $element = new DateTimeSelect('date');
        $element->setShouldCreateEmptyOption(true);
        $element->setShouldShowSeconds(true);
        $element->setOption('pattern', "d MMMM y 'time' HH:mm:ss");

        $markup = $this->sut->render($element);

        $expected = '<div class="date-time-input"><div class="govuk-date-input"><div class="govuk-date-input__item"><div class="govuk-form-group">'
            . '<label class="govuk-label govuk-date-input__label" for="_day">translated-date-Day</label>'
            . '<input type="text" name="day" id="_day" maxlength="2" class="govuk-input&#x20;govuk-date-input__input&#x20;govuk-input--width-2" inputmode="numeric" value="">'
            . '</div></div> '
            . '<div class="govuk-date-input__item"><div class="govuk-form-group">'
            . '<label class="govuk-label govuk-date-input__label" for="_month">translated-date-Month</label>'
            . '<input type="text" name="month" id="_month" maxlength="2" class="govuk-input&#x20;govuk-date-input__input&#x20;govuk-input--width-2" inputmode="numeric" value="">'
            . '</div></div> '
            . '<div class="govuk-date-input__item"><div class="govuk-form-group">'
            . '<label class="govuk-label govuk-date-input__label" for="_year">translated-date-Year</label>'
            . '<input type="text" name="year" id="_year" maxlength="4" class="govuk-input&#x20;govuk-date-input__input&#x20;govuk-input--width-4" inputmode="numeric" value="">'
            . '</div></div></div>'
            . '<div class="date-time-input__time"> time <select name="hour" id="_hour">'
            . '<option value=""></option>'
            . '<option value="00">00</option>'
            . '<option value="01">01</option>'
            . '<option value="02">02</option>'
            . '<option value="03">03</option>'
            . '<option value="04">04</option>'
            . '<option value="05">05</option>'
            . '<option value="06">06</option>'
            . '<option value="07">07</option>'
            . '<option value="08">08</option>'
            . '<option value="09">09</option>'
            . '<option value="10">10</option>'
            . '<option value="11">11</option>'
            . '<option value="12">12</option>'
            . '<option value="13">13</option>'
            . '<option value="14">14</option>'
            . '<option value="15">15</option>'
            . '<option value="16">16</option>'
            . '<option value="17">17</option>'
            . '<option value="18">18</option>'
            . '<option value="19">19</option>'
            . '<option value="20">20</option>'
            . '<option value="21">21</option>'
            . '<option value="22">22</option>'
            . '<option value="23">23</option>'
            . '</select>'
            . ':<select name="minute" id="_minute">'
            . '<option value=""></option>'
            . '<option value="00">00</option>'
            . '<option value="15">15</option>'
            . '<option value="30">30</option>'
            . '<option value="45">45</option>'
            . '</select>'
            . ':<select name="second" id="_second">'
            . '<option value=""></option>'
            . '<option value="00">00</option>'
            . '<option value="01">01</option>'
            . '<option value="02">02</option>'
            . '<option value="03">03</option>'
            . '<option value="04">04</option>'
            . '<option value="05">05</option>'
            . '<option value="06">06</option>'
            . '<option value="07">07</option>'
            . '<option value="08">08</option>'
            . '<option value="09">09</option>'
            . '<option value="10">10</option>'
            . '<option value="11">11</option>'
            . '<option value="12">12</option>'
            . '<option value="13">13</option>'
            . '<option value="14">14</option>'
            . '<option value="15">15</option>'
            . '<option value="16">16</option>'
            . '<option value="17">17</option>'
            . '<option value="18">18</option>'
            . '<option value="19">19</option>'
            . '<option value="20">20</option>'
            . '<option value="21">21</option>'
            . '<option value="22">22</option>'
            . '<option value="23">23</option>'
            . '<option value="24">24</option>'
            . '<option value="25">25</option>'
            . '<option value="26">26</option>'
            . '<option value="27">27</option>'
            . '<option value="28">28</option>'
            . '<option value="29">29</option>'
            . '<option value="30">30</option>'
            . '<option value="31">31</option>'
            . '<option value="32">32</option>'
            . '<option value="33">33</option>'
            . '<option value="34">34</option>'
            . '<option value="35">35</option>'
            . '<option value="36">36</option>'
            . '<option value="37">37</option>'
            . '<option value="38">38</option>'
            . '<option value="39">39</option>'
            . '<option value="40">40</option>'
            . '<option value="41">41</option>'
            . '<option value="42">42</option>'
            . '<option value="43">43</option>'
            . '<option value="44">44</option>'
            . '<option value="45">45</option>'
            . '<option value="46">46</option>'
            . '<option value="47">47</option>'
            . '<option value="48">48</option>'
            . '<option value="49">49</option>'
            . '<option value="50">50</option>'
            . '<option value="51">51</option>'
            . '<option value="52">52</option>'
            . '<option value="53">53</option>'
            . '<option value="54">54</option>'
            . '<option value="55">55</option>'
            . '<option value="56">56</option>'
            . '<option value="57">57</option>'
            . '<option value="58">58</option>'
            . '<option value="59">59</option>'
            . '</select></div></div>';

        $this->assertSame($expected, str_replace("\n", '', $markup));
    }

    /**
     * Regression for VOL-6996: laminas-form 3.24+ stripped the "a" from the quoted "'at'" literal, rendering " t "
     */
    public function testRenderKeepsQuotedLiteralDelimiter(): void
    {
        $element = new DateTimeSelect('date');
        // the en_GB IntlDateFormatter::LONG date/time pattern, which VOL uses when no pattern option is set
        $element->setOption('pattern', "d MMMM y 'at' HH:mm:ss");

        $markup = str_replace("\n", '', $this->sut->render($element));

        $this->assertStringContainsString(' at <select name="hour" id="_hour">', $markup);
    }

    /**
     * @return array<string, array{string, bool, array<int|string, string>}>
     */
    public static function dpParsePattern(): array
    {
        return [
            'quoted literal containing marker letters is kept' => [
                "d MMMM y 'at' HH:mm",
                true,
                ['day' => 'd', 0 => ' ', 'month' => 'MMMM', 1 => ' ', 'year' => 'y', 2 => ' at ', 'hour' => 'HH', 3 => ':', 'minute' => 'mm'],
            ],
            'quoted literal with no marker letters is kept' => [
                "d MMMM y 'time' HH:mm:ss",
                true,
                ['day' => 'd', 0 => ' ', 'month' => 'MMMM', 1 => ' ', 'year' => 'y', 2 => ' time ', 'hour' => 'HH', 3 => ':', 'minute' => 'mm', 4 => ':', 'second' => 'ss'],
            ],
            'unquoted am/pm marker is still stripped' => [
                'dd/MM/y, h:mm a',
                true,
                ['day' => 'dd', 0 => '/', 'month' => 'MM', 1 => '/', 'year' => 'y', 2 => ', ', 'hour' => 'h', 3 => ':', 'minute' => 'mm', 4 => ' '],
            ],
            'non-latin literals are kept' => [
                'y年M月d日 HH:mm',
                true,
                ['year' => 'y', 0 => '年', 'month' => 'M', 1 => '月', 'day' => 'd', 2 => '日 ', 'hour' => 'HH', 3 => ':', 'minute' => 'mm'],
            ],
            'delimiters omitted when not rendered' => [
                "d MMMM y 'at' HH:mm",
                false,
                ['day' => 'd', 'month' => 'MMMM', 'year' => 'y', 'hour' => 'HH', 'minute' => 'mm'],
            ],
            'escaped apostrophes do not hide fields' => [
                "d MMMM y ''HH:mm:ss''",
                true,
                ['day' => 'd', 0 => ' ', 'month' => 'MMMM', 1 => ' ', 'year' => 'y', 2 => " '", 'hour' => 'HH', 3 => ':', 'minute' => 'mm', 4 => ':', 'second' => 'ss', 5 => "'"],
            ],
            'escaped apostrophe inside a quoted literal is unescaped' => [
                "d MMMM y 'o''clock' HH:mm",
                true,
                ['day' => 'd', 0 => ' ', 'month' => 'MMMM', 1 => ' ', 'year' => 'y', 2 => " o'clock ", 'hour' => 'HH', 3 => ':', 'minute' => 'mm'],
            ],
            'consecutive escaped apostrophes are each kept' => [
                "d MMMM y '''' HH:mm",
                true,
                ['day' => 'd', 0 => ' ', 'month' => 'MMMM', 1 => ' ', 'year' => 'y', 2 => " '", 3 => "' ", 'hour' => 'HH', 4 => ':', 'minute' => 'mm'],
            ],
        ];
    }

    /**
     * @param array<int|string, string> $expected
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('dpParsePattern')]
    public function testParsePattern(string $pattern, bool $renderDelimiters, array $expected): void
    {
        $this->assertSame($expected, $this->parsePattern($pattern, $renderDelimiters));
    }

    public function testParsePatternThrowsWhenPartMissing(): void
    {
        $this->expectException(\Laminas\Form\Exception\IntlException::class);
        $this->expectExceptionMessage("missing 'hour', 'minute'");

        $this->parsePattern('d MMMM y', true);
    }

    /**
     * parsePattern() is protected and reads the pattern from state, so drive it through a thin subclass
     *
     * @return array<int|string, string>
     */
    private function parsePattern(string $pattern, bool $renderDelimiters): array
    {
        $helper = new class extends FormDateTimeSelect {
            /** @return array<int|string, string> */
            public function parse(string $pattern, bool $renderDelimiters): array
            {
                $this->pattern = $pattern;
                return $this->parsePattern($renderDelimiters);
            }
        };
        $helper->setLocale('en_GB');

        return $helper->parse($pattern, $renderDelimiters);
    }

    public function testRenderWrongElement(): void
    {
        $this->expectException(\Laminas\Form\Exception\InvalidArgumentException::class);

        $element = new Text('date');

        $this->sut->render($element);
    }

    public function testRenderTimeBeforeDatePreservesSeparators(): void
    {
        $element = new DateTimeSelect('date');
        $element->setOption('pattern', "HH:mm:ss 'on' d/M/y");
        $element->setShouldShowSeconds(true);
        $element->setAttribute('id', 'hearingDate');

        $markup = $this->sut->render($element);
        $document = new \DOMDocument();
        $document->loadHTML($markup);
        $xpath = new \DOMXPath($document);

        $this->assertSame(1, $xpath->query('//div[@class="govuk-date-input"]')->length);
        $this->assertSame(3, $xpath->query('//div[@class="govuk-date-input"]/div[@class="govuk-date-input__item"]')->length);
        $this->assertSame(2, $xpath->query('//div[@class="govuk-date-input"]/span[@class="govuk-body"][text()="/"]')->length);
        $this->assertSame(0, $xpath->query('//div[@class="govuk-date-input"]//select')->length);
        $this->assertSame(1, $xpath->query('//select[@id="hearingDate_hour"]')->length);
        $this->assertSame(1, $xpath->query('//select[@id="hearingDate_minute"]')->length);
        $this->assertLessThan(strpos($markup, 'class="govuk-date-input"'), strpos($markup, 'id="hearingDate_minute"'));
        $this->assertStringContainsString(' on </div><div class="govuk-date-input">', $markup);
        $this->assertSame(1, $xpath->query('//div[@class="date-time-input__time"]/select[@id="hearingDate_hour"]')->length);
        $this->assertSame(1, $xpath->query('//div[@class="date-time-input__time"]/select[@id="hearingDate_minute"]')->length);
    }

    public function testRenderHighlightsOnlyMissingDatePart(): void
    {
        $element = new DateTimeSelect('startDate');
        $element->setOption('pattern', "d MMMM y 'time' HH:mm:ss");
        $element->setAttribute('id', 'startDate');
        $element->setValue(['day' => '1', 'month' => '', 'year' => '2025', 'hour' => '12', 'minute' => '00', 'second' => '00']);
        $element->setMessages(['dateIncomplete' => '{{fieldLabel}} must include a month']);

        $document = new \DOMDocument();
        $document->loadHTML($this->sut->render($element));
        $xpath = new \DOMXPath($document);

        foreach (['day', 'month', 'year'] as $part) {
            $class = $xpath->evaluate('string(//input[@id="startDate_' . $part . '"]/@class)');
            self::assertSame($part === 'month', str_contains($class, 'govuk-input--error'));
        }
        self::assertSame(1, $xpath->query('//div[@class="date-time-input__time"]/select[@id="startDate_hour"]')->length);
        self::assertSame(1, $xpath->query('//div[@class="date-time-input__time"]/select[@id="startDate_minute"]')->length);
    }

    public function testRenderElementWithNoName(): void
    {
        $this->expectException(\Laminas\Form\Exception\DomainException::class);

        $element = new DateTimeSelect(null);

        $this->sut->render($element);
    }
}
