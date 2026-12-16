<?php

/**
 * Constrained countries list test
 *
 * @author Jonathan Thomas <jonathan@opalise.co.uk>
 */

declare(strict_types=1);

namespace CommonTest\Service\Table\Formatter;

use Common\Service\Table\Formatter\ConstrainedCountriesList;
use Dvsa\Olcs\Utils\Translation\TranslatorDelegator;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;

final class ConstrainedCountriesListTest extends MockeryTestCase
{
    public $sut;
    protected $translator;

    #[\Override]
    protected function setUp(): void
    {
        $this->translator = m::mock(TranslatorDelegator::class);
        $this->sut = new ConstrainedCountriesList($this->translator);
    }

    public function testFormat(): void
    {
        $data = [
            'constrainedCountries' => [
                [
                    'countryDesc' => 'United Kingdom'
                ],
                [
                    'countryDesc' => 'Trinidad & Tobago'
                ],
                [
                    'countryDesc' => '"Third" country'
                ],
            ]
        ];

        $this->translator->shouldReceive('translate')->times(3)->andReturnUsing(
            static fn(string $key) => '_TRNSLT_' . $key
        );
        $this->assertSame(
            '_TRNSLT_United Kingdom, _TRNSLT_Trinidad &amp; Tobago, _TRNSLT_&quot;Third&quot; country',
            $this->sut->format($data, [])
        );
    }

    public function testFormatWithColumnName(): void
    {
        $columnName = 'anyName';

        $data = [
            $columnName => [
                [
                    'countryDesc' => 'United Kingdom'
                ],
                [
                    'countryDesc' => 'Trinidad & Tobago'
                ],
                [
                    'countryDesc' => '"Third" country'
                ],
            ]
        ];
        $this->translator->shouldReceive('translate')->times(3)->andReturnUsing(
            static fn(string $key) => '_TRNSLT_' . $key
        );
        $this->assertSame(
            '_TRNSLT_United Kingdom, _TRNSLT_Trinidad &amp; Tobago, _TRNSLT_&quot;Third&quot; country',
            $this->sut->format($data, ['name' => $columnName])
        );
    }

    public function testFormatEmptyData(): void
    {
        $data = [
            'constrainedCountries' => []
        ];
        $this->translator->expects('translate')->with('no.constrained.countries')->andReturnUsing(
            static fn(string $key) => '_TRNSLT_' . $key
        );
        $this->assertSame(
            '_TRNSLT_no.constrained.countries',
            $this->sut->format($data, [])
        );
    }
}
