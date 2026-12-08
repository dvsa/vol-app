<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Service\Qa\Structure\Element\Custom\Bilateral;

use Dvsa\Olcs\Api\Entity\Permits\IrhpPermitApplication as IrhpPermitApplicationEntity;
use Dvsa\Olcs\Api\Entity\System\RefData;
use Dvsa\Olcs\Api\Service\Qa\QaContext;
use Dvsa\Olcs\Api\Service\Qa\QaEntityInterface;
use Dvsa\Olcs\Api\Service\Qa\Structure\Element\Custom\Bilateral\NoOfPermitsAnswerSummaryProvider;
use Dvsa\Olcs\Api\Service\Qa\Structure\Element\ElementInterface;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;

/**
 * NoOfPermitsAnswerSummaryProviderTest
 */
final class NoOfPermitsAnswerSummaryProviderTest extends MockeryTestCase
{
    private NoOfPermitsAnswerSummaryProvider $noOfPermitsAnswerSummaryProvider;

    #[\Override]
    public function setUp(): void
    {
        $this->noOfPermitsAnswerSummaryProvider = new NoOfPermitsAnswerSummaryProvider();
    }

    public function testGetTemplateName(): void
    {
        $this->assertSame(
            'bilateral-permits-required',
            $this->noOfPermitsAnswerSummaryProvider->getTemplateName()
        );
    }

    public function testShouldIncludeSlug(): void
    {
        $qaEntity = m::mock(QaEntityInterface::class);

        $this->assertTrue(
            $this->noOfPermitsAnswerSummaryProvider->shouldIncludeSlug($qaEntity)
        );
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpGetTemplateVariables')]
    public function testGetTemplateVariables(mixed $bilateralPermitUsageSelection, mixed $bilateralRequired, mixed $expectedTemplateVariables): void
    {
        $isSnapshot = false;

        $irhpPermitApplicationEntity = m::mock(IrhpPermitApplicationEntity::class);
        $irhpPermitApplicationEntity->expects('getFilteredBilateralRequired')
            ->withNoArgs()
            ->andReturn($bilateralRequired)
            ->shouldReceive('getBilateralPermitUsageSelection')
            ->withNoArgs()->once()
            ->andReturn($bilateralPermitUsageSelection);

        $qaContext = m::mock(QaContext::class);
        $qaContext->expects('getQaEntity')
            ->withNoArgs()
            ->andReturn($irhpPermitApplicationEntity);

        $element = m::mock(ElementInterface::class);

        $templateVariables = $this->noOfPermitsAnswerSummaryProvider->getTemplateVariables(
            $qaContext,
            $element,
            $isSnapshot
        );

        $this->assertSame($expectedTemplateVariables, $templateVariables);
    }

    public static function dpGetTemplateVariables(): \Iterator
    {
        $requiredStandard = 5;
        $requiredCabotage = 7;
        yield [
            RefData::JOURNEY_MULTIPLE,
            [
                IrhpPermitApplicationEntity::BILATERAL_STANDARD_REQUIRED => $requiredStandard,
                IrhpPermitApplicationEntity::BILATERAL_CABOTAGE_REQUIRED => $requiredCabotage,
            ],
            [
                'rows' => [
                    [
                        'key' => 'qanda.bilateral.no-of-permits.journey_multiple.standard',
                        'count' => $requiredStandard,
                    ],
                    [
                        'key' => 'qanda.bilateral.no-of-permits.journey_multiple.cabotage',
                        'count' => $requiredCabotage,
                    ],
                ],
            ],
        ];
        yield [
            RefData::JOURNEY_MULTIPLE,
            [
                IrhpPermitApplicationEntity::BILATERAL_CABOTAGE_REQUIRED => $requiredCabotage,
            ],
            [
                'rows' => [
                    [
                        'key' => 'qanda.bilateral.no-of-permits.journey_multiple.cabotage',
                        'count' => $requiredCabotage,
                    ],
                ],
            ],
        ];
        yield [
            RefData::JOURNEY_MULTIPLE,
            [
                IrhpPermitApplicationEntity::BILATERAL_STANDARD_REQUIRED => $requiredStandard,
            ],
            [
                'rows' => [
                    [
                        'key' => 'qanda.bilateral.no-of-permits.journey_multiple.standard',
                        'count' => $requiredStandard,
                    ],
                ],
            ],
        ];
        yield [
            RefData::JOURNEY_SINGLE,
            [
                IrhpPermitApplicationEntity::BILATERAL_STANDARD_REQUIRED => $requiredStandard,
                IrhpPermitApplicationEntity::BILATERAL_CABOTAGE_REQUIRED => $requiredCabotage,
            ],
            [
                'rows' => [
                    [
                        'key' => 'qanda.bilateral.no-of-permits.journey_single.standard',
                        'count' => $requiredStandard,
                    ],
                    [
                        'key' => 'qanda.bilateral.no-of-permits.journey_single.cabotage',
                        'count' => $requiredCabotage,
                    ],
                ],
            ],
        ];
        yield [
            RefData::JOURNEY_SINGLE,
            [
                IrhpPermitApplicationEntity::BILATERAL_CABOTAGE_REQUIRED => $requiredCabotage,
            ],
            [
                'rows' => [
                    [
                        'key' => 'qanda.bilateral.no-of-permits.journey_single.cabotage',
                        'count' => $requiredCabotage,
                    ],
                ],
            ],
        ];
        yield [
            RefData::JOURNEY_SINGLE,
            [
                IrhpPermitApplicationEntity::BILATERAL_STANDARD_REQUIRED => $requiredStandard,
            ],
            [
                'rows' => [
                    [
                        'key' => 'qanda.bilateral.no-of-permits.journey_single.standard',
                        'count' => $requiredStandard,
                    ],
                ],
            ],
        ];
    }
}
