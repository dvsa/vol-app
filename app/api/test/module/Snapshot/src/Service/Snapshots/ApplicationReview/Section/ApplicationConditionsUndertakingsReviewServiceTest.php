<?php

declare(strict_types=1);

/**
 * Application Conditions Undertakings Review Service Test
 *
 * @author Rob Caiger <rob@clocal.co.uk>
 */

namespace Dvsa\OlcsTest\Snapshot\Service\Snapshots\ApplicationReview\Section;

use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Dvsa\Olcs\Snapshot\Service\Snapshots\ApplicationReview\Section\AbstractReviewServiceServices;
use Dvsa\Olcs\Snapshot\Service\Snapshots\ApplicationReview\Section\ApplicationConditionsUndertakingsReviewService;
use Dvsa\Olcs\Snapshot\Service\Snapshots\ApplicationReview\Section\ConditionsUndertakingsReviewService;
use Laminas\I18n\Translator\TranslatorInterface;

/**
 * Application Conditions Undertakings Review Service Test
 *
 * @author Rob Caiger <rob@clocal.co.uk>
 */
final class ApplicationConditionsUndertakingsReviewServiceTest extends MockeryTestCase
{
    protected $sut;

    /** @var TranslatorInterface */
    protected $mockTranslator;

    /** @var ConditionsUndertakingsReviewService */
    protected $mockConditionsUndertakings;

    #[\Override]
    public function setUp(): void
    {
        $this->mockTranslator = m::mock(TranslatorInterface::class);

        $abstractReviewServiceServices = m::mock(AbstractReviewServiceServices::class);
        $abstractReviewServiceServices->expects('getTranslator')
            ->withNoArgs()
            ->andReturn($this->mockTranslator);

        $this->mockConditionsUndertakings = m::mock(ConditionsUndertakingsReviewService::class);

        $this->sut = new ApplicationConditionsUndertakingsReviewService(
            $abstractReviewServiceServices,
            $this->mockConditionsUndertakings
        );
    }

    public function testGetConfigFromDataWithNoneAdded(): void
    {
        // Params
        $data = [
            [],
            [],
            [],
            []
        ];
        $inputData = ['foo' => 'bar']; // Doesn't matter what this is
        $expected = [
            'freetext' => 'review-none-added-translated'
        ];

        // Expectations
        $this->mockConditionsUndertakings->expects('splitUpConditionsAndUndertakings')
            ->with($inputData)
            ->andReturn($data);

        $this->mockTranslator->expects('translate')
            ->andReturnUsing(
                fn($string) => $string . '-translated'
            );

        $this->assertEquals($expected, $this->sut->getConfigFromData($inputData));
    }

    public function testGetConfigFromData(): void
    {
        // Params
        $data = [
            [
                'A' => [
                    'foo' => 'bar1'
                ]
            ],
            [
                'A' => [
                    'foo' => 'bar2'
                ]
            ],
            [
                'A' => [
                    'foo' => 'bar3'
                ]
            ],
            [
                'A' => [
                    'foo' => 'bar4'
                ]
            ]
        ];
        $inputData = ['foo' => 'bar']; // Doesn't matter what this is
        $expected = [
            'subSections' => [
                'BAR1',
                'BAR2',
                'BAR3',
                'BAR4'
            ]
        ];

        // Expectations
        $this->mockConditionsUndertakings->expects('splitUpConditionsAndUndertakings')
            ->with($inputData)
            ->andReturn($data)
            ->shouldReceive('formatLicenceSubSection')
            ->with(['foo' => 'bar1'], 'application', 'conditions', 'added')->once()
            ->andReturn('BAR1')
            ->shouldReceive('formatLicenceSubSection')
            ->with(['foo' => 'bar2'], 'application', 'undertakings', 'added')->once()
            ->andReturn('BAR2')
            ->shouldReceive('formatOcSubSection')
            ->with(['foo' => 'bar3'], 'application', 'conditions', 'added')->once()
            ->andReturn('BAR3')
            ->shouldReceive('formatOcSubSection')
            ->with(['foo' => 'bar4'], 'application', 'undertakings', 'added')->once()
            ->andReturn('BAR4');

        $this->mockTranslator->shouldReceive('translate')
            ->andReturnUsing(
                fn($string) => $string . '-translated'
            );

        $this->assertEquals($expected, $this->sut->getConfigFromData($inputData));
    }
}
