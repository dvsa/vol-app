<?php

declare(strict_types=1);

/**
 * Variation Addresses Review Service Test
 *
 * @author Rob Caiger <rob@clocal.co.uk>
 */

namespace Dvsa\OlcsTest\Snapshot\Service\Snapshots\ApplicationReview\Section;

use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Dvsa\Olcs\Snapshot\Service\Snapshots\ApplicationReview\Section\AbstractReviewServiceServices;
use Dvsa\Olcs\Snapshot\Service\Snapshots\ApplicationReview\Section\VariationAddressesReviewService;
use Laminas\I18n\Translator\TranslatorInterface;

/**
 * Variation Addresses Review Service Test
 *
 * @author Rob Caiger <rob@clocal.co.uk>
 */
final class VariationAddressesReviewServiceTest extends MockeryTestCase
{
    private VariationAddressesReviewService $sut;

    private TranslatorInterface&m\MockInterface $mockTranslator;

    #[\Override]
    public function setUp(): void
    {
        $this->mockTranslator = m::mock(TranslatorInterface::class);

        $abstractReviewServiceServices = m::mock(AbstractReviewServiceServices::class);
        $abstractReviewServiceServices->expects('getTranslator')
            ->withNoArgs()
            ->andReturn($this->mockTranslator);

        $this->sut = new VariationAddressesReviewService($abstractReviewServiceServices);
    }

    public function testGetConfigFromData(): void
    {
        $data = [];

        $this->mockTranslator->expects('translate')
            ->with('variation-review-addresses-change')
            ->andReturn('variation-review-addresses-change-translated');

        $expected = [
            'freetext' => 'variation-review-addresses-change-translated'
        ];

        $this->assertSame($expected, $this->sut->getConfigFromData($data));
    }
}
