<?php

declare(strict_types=1);

/**
 * Variation Business Details Review Service Test
 *
 * @author Rob Caiger <rob@clocal.co.uk>
 */

namespace Dvsa\OlcsTest\Snapshot\Service\Snapshots\ApplicationReview\Section;

use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Dvsa\Olcs\Snapshot\Service\Snapshots\ApplicationReview\Section\AbstractReviewServiceServices;
use Dvsa\Olcs\Snapshot\Service\Snapshots\ApplicationReview\Section\VariationBusinessDetailsReviewService;
use Laminas\I18n\Translator\TranslatorInterface;

/**
 * Variation Business Details Review Service Test
 *
 * @author Rob Caiger <rob@clocal.co.uk>
 */
final class VariationBusinessDetailsReviewServiceTest extends MockeryTestCase
{
    private VariationBusinessDetailsReviewService $sut;

    private TranslatorInterface&m\MockInterface $mockTranslator;

    #[\Override]
    public function setUp(): void
    {
        $this->mockTranslator = m::mock(TranslatorInterface::class);

        $abstractReviewServiceServices = m::mock(AbstractReviewServiceServices::class);
        $abstractReviewServiceServices->expects('getTranslator')
            ->withNoArgs()
            ->andReturn($this->mockTranslator);

        $this->sut = new VariationBusinessDetailsReviewService($abstractReviewServiceServices);
    }

    public function testGetConfigFromData(): void
    {
        $data = [];

        $this->mockTranslator->expects('translate')
            ->with('variation-review-business-details-change')
            ->andReturn('variation-review-business-details-change-translated');

        $expected = [
            'freetext' => 'variation-review-business-details-change-translated'
        ];

        $this->assertSame($expected, $this->sut->getConfigFromData($data));
    }
}
