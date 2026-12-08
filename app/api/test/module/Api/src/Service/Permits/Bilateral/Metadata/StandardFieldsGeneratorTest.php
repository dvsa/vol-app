<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Service\Permits\Bilateral\Metadata;

use Dvsa\Olcs\Api\Entity\Generic\ApplicationPathGroup;
use Dvsa\Olcs\Api\Entity\Permits\IrhpPermitApplication;
use Dvsa\Olcs\Api\Entity\Permits\IrhpPermitStock;
use Dvsa\Olcs\Api\Entity\System\RefData;
use Dvsa\Olcs\Api\Service\Permits\Bilateral\Metadata\CurrentFieldValuesGenerator;
use Dvsa\Olcs\Api\Service\Permits\Bilateral\Metadata\StandardFieldsGenerator;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use RuntimeException;

/**
 * StandardFieldsGeneratorTest
 *
 * @author Jonathan Thomas <jonathan@opalise.co.uk>
 */
final class StandardFieldsGeneratorTest extends MockeryTestCase
{
    private IrhpPermitStock&m\MockInterface $irhpPermitStock;

    private CurrentFieldValuesGenerator&m\MockInterface $currentFieldValuesGenerator;

    private StandardFieldsGenerator $standardFieldsGenerator;

    #[\Override]
    public function setUp(): void
    {
        $this->irhpPermitStock = m::mock(IrhpPermitStock::class);

        $this->currentFieldValuesGenerator = m::mock(CurrentFieldValuesGenerator::class);

        $this->standardFieldsGenerator = new StandardFieldsGenerator($this->currentFieldValuesGenerator);
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpGenerate')]
    public function testGenerate(mixed $applicationPathGroupId, array $permitUsageIds, mixed $currentFieldValues, mixed $expected): void
    {
        $permitUsageList = array_map(
            static fn ($permitUsageId) => m::mock(RefData::class)
                ->shouldReceive('getId')
                ->withNoArgs()
                ->andReturn($permitUsageId)
                ->getMock(),
            $permitUsageIds
        );

        $applicationPathGroup = m::mock(ApplicationPathGroup::class);
        $this->irhpPermitStock->expects('getApplicationPathGroup')->withNoArgs()->andReturn($applicationPathGroup);
        $applicationPathGroup->expects('getId')
            ->withNoArgs()
            ->andReturn($applicationPathGroupId);
        $this->irhpPermitStock->expects('getPermitUsageList')
            ->withNoArgs()
            ->andReturn($permitUsageList);

        $irhpPermitApplication = m::mock(IrhpPermitApplication::class);

        $this->currentFieldValuesGenerator->expects('generate')
            ->with($this->irhpPermitStock, $irhpPermitApplication)
            ->andReturn($currentFieldValues);

        $this->assertSame(
            $expected,
            $this->standardFieldsGenerator->generate($this->irhpPermitStock, $irhpPermitApplication)
        );
    }

    public static function dpGenerate(): array
    {
        $singleOnlyPermitUsageList = [RefData::JOURNEY_SINGLE];
        $multipleOnlyPermitUsageList = [RefData::JOURNEY_MULTIPLE];
        $singleAndMultiplePermitUsageList = [RefData::JOURNEY_SINGLE, RefData::JOURNEY_MULTIPLE];

        return [
            'standard only, single only' => [
                ApplicationPathGroup::BILATERALS_STANDARD_PERMITS_ONLY_ID,
                $singleOnlyPermitUsageList,
                [
                    RefData::JOURNEY_SINGLE => [
                        IrhpPermitApplication::BILATERAL_STANDARD_REQUIRED => 5
                    ]
                ],
                [
                    [
                        'journey' => RefData::JOURNEY_SINGLE,
                        'cabotage' => IrhpPermitApplication::BILATERAL_STANDARD_REQUIRED,
                        'value' => 5
                    ]
                ]
            ],
            'standard only, multiple only' => [
                ApplicationPathGroup::BILATERALS_STANDARD_PERMITS_ONLY_ID,
                $multipleOnlyPermitUsageList,
                [
                    RefData::JOURNEY_MULTIPLE => [
                        IrhpPermitApplication::BILATERAL_STANDARD_REQUIRED => 6
                    ]
                ],
                [
                    [
                        'journey' => RefData::JOURNEY_MULTIPLE,
                        'cabotage' => IrhpPermitApplication::BILATERAL_STANDARD_REQUIRED,
                        'value' => 6
                    ]
                ]
            ],
            'cabotage only, single only' => [
                ApplicationPathGroup::BILATERALS_CABOTAGE_PERMITS_ONLY_ID,
                $singleOnlyPermitUsageList,
                [
                    RefData::JOURNEY_SINGLE => [
                        IrhpPermitApplication::BILATERAL_CABOTAGE_REQUIRED => 7
                    ]
                ],
                [
                    [
                        'journey' => RefData::JOURNEY_SINGLE,
                        'cabotage' => IrhpPermitApplication::BILATERAL_CABOTAGE_REQUIRED,
                        'value' => 7
                    ]
                ]
            ],
            'cabotage only, multiple only' => [
                ApplicationPathGroup::BILATERALS_CABOTAGE_PERMITS_ONLY_ID,
                $multipleOnlyPermitUsageList,
                [
                    RefData::JOURNEY_MULTIPLE => [
                        IrhpPermitApplication::BILATERAL_CABOTAGE_REQUIRED => 8
                    ]
                ],
                [
                    [
                        'journey' => RefData::JOURNEY_MULTIPLE,
                        'cabotage' => IrhpPermitApplication::BILATERAL_CABOTAGE_REQUIRED,
                        'value' => 8
                    ]
                ]
            ],
            'standard only, single and multiple' => [
                ApplicationPathGroup::BILATERALS_STANDARD_PERMITS_ONLY_ID,
                $singleAndMultiplePermitUsageList,
                [
                    RefData::JOURNEY_SINGLE => [
                        IrhpPermitApplication::BILATERAL_STANDARD_REQUIRED => 9
                    ],
                    RefData::JOURNEY_MULTIPLE => [
                        IrhpPermitApplication::BILATERAL_STANDARD_REQUIRED => 10
                    ]
                ],
                [
                    [
                        'journey' => RefData::JOURNEY_SINGLE,
                        'cabotage' => IrhpPermitApplication::BILATERAL_STANDARD_REQUIRED,
                        'value' => 9
                    ],
                    [
                        'journey' => RefData::JOURNEY_MULTIPLE,
                        'cabotage' => IrhpPermitApplication::BILATERAL_STANDARD_REQUIRED,
                        'value' => 10
                    ]
                ]
            ],
            'cabotage only, single and multiple' => [
                ApplicationPathGroup::BILATERALS_CABOTAGE_PERMITS_ONLY_ID,
                $singleAndMultiplePermitUsageList,
                [
                    RefData::JOURNEY_SINGLE => [
                        IrhpPermitApplication::BILATERAL_CABOTAGE_REQUIRED => 11
                    ],
                    RefData::JOURNEY_MULTIPLE => [
                        IrhpPermitApplication::BILATERAL_CABOTAGE_REQUIRED => 12
                    ]
                ],
                [
                    [
                        'journey' => RefData::JOURNEY_SINGLE,
                        'cabotage' => IrhpPermitApplication::BILATERAL_CABOTAGE_REQUIRED,
                        'value' => 11
                    ],
                    [
                        'journey' => RefData::JOURNEY_MULTIPLE,
                        'cabotage' => IrhpPermitApplication::BILATERAL_CABOTAGE_REQUIRED,
                        'value' => 12
                    ]
                ]
            ],
            'standard and cabotage, single only' => [
                ApplicationPathGroup::BILATERALS_STANDARD_AND_CABOTAGE_PERMITS_ID,
                $singleOnlyPermitUsageList,
                [
                    RefData::JOURNEY_SINGLE => [
                        IrhpPermitApplication::BILATERAL_STANDARD_REQUIRED => 13,
                        IrhpPermitApplication::BILATERAL_CABOTAGE_REQUIRED => 14
                    ]
                ],
                [
                    [
                        'journey' => RefData::JOURNEY_SINGLE,
                        'cabotage' => IrhpPermitApplication::BILATERAL_STANDARD_REQUIRED,
                        'value' => 13
                    ],
                    [
                        'journey' => RefData::JOURNEY_SINGLE,
                        'cabotage' => IrhpPermitApplication::BILATERAL_CABOTAGE_REQUIRED,
                        'value' => 14
                    ]
                ]
            ],
            'standard and cabotage, multiple only' => [
                ApplicationPathGroup::BILATERALS_STANDARD_AND_CABOTAGE_PERMITS_ID,
                $multipleOnlyPermitUsageList,
                [
                    RefData::JOURNEY_MULTIPLE => [
                        IrhpPermitApplication::BILATERAL_STANDARD_REQUIRED => 15,
                        IrhpPermitApplication::BILATERAL_CABOTAGE_REQUIRED => 16
                    ]
                ],
                [
                    [
                        'journey' => RefData::JOURNEY_MULTIPLE,
                        'cabotage' => IrhpPermitApplication::BILATERAL_STANDARD_REQUIRED,
                        'value' => 15
                    ],
                    [
                        'journey' => RefData::JOURNEY_MULTIPLE,
                        'cabotage' => IrhpPermitApplication::BILATERAL_CABOTAGE_REQUIRED,
                        'value' => 16
                    ]
                ]
            ],
            'standard and cabotage, single and multiple' => [
                ApplicationPathGroup::BILATERALS_STANDARD_AND_CABOTAGE_PERMITS_ID,
                $singleAndMultiplePermitUsageList,
                [
                    RefData::JOURNEY_SINGLE => [
                        IrhpPermitApplication::BILATERAL_STANDARD_REQUIRED => 17,
                        IrhpPermitApplication::BILATERAL_CABOTAGE_REQUIRED => 18
                    ],
                    RefData::JOURNEY_MULTIPLE => [
                        IrhpPermitApplication::BILATERAL_STANDARD_REQUIRED => 19,
                        IrhpPermitApplication::BILATERAL_CABOTAGE_REQUIRED => 20
                    ]
                ],
                [
                    [
                        'journey' => RefData::JOURNEY_SINGLE,
                        'cabotage' => IrhpPermitApplication::BILATERAL_STANDARD_REQUIRED,
                        'value' => 17
                    ],
                    [
                        'journey' => RefData::JOURNEY_MULTIPLE,
                        'cabotage' => IrhpPermitApplication::BILATERAL_STANDARD_REQUIRED,
                        'value' => 19
                    ],
                    [
                        'journey' => RefData::JOURNEY_SINGLE,
                        'cabotage' => IrhpPermitApplication::BILATERAL_CABOTAGE_REQUIRED,
                        'value' => 18
                    ],
                    [
                        'journey' => RefData::JOURNEY_MULTIPLE,
                        'cabotage' => IrhpPermitApplication::BILATERAL_CABOTAGE_REQUIRED,
                        'value' => 20
                    ]
                ]
            ],
            'turkey' => [
                ApplicationPathGroup::BILATERALS_TURKEY_ID,
                $singleOnlyPermitUsageList,
                [
                    RefData::JOURNEY_SINGLE => [
                        IrhpPermitApplication::BILATERAL_STANDARD_REQUIRED => 17
                    ]
                ],
                [
                    [
                        'journey' => RefData::JOURNEY_SINGLE,
                        'cabotage' => IrhpPermitApplication::BILATERAL_STANDARD_REQUIRED,
                        'value' => 17
                    ]
                ]
            ],
            'ukraine' => [
                ApplicationPathGroup::BILATERALS_UKRAINE_ID,
                $singleOnlyPermitUsageList,
                [
                    RefData::JOURNEY_SINGLE => [
                        IrhpPermitApplication::BILATERAL_STANDARD_REQUIRED => 17
                    ]
                ],
                [
                    [
                        'journey' => RefData::JOURNEY_SINGLE,
                        'cabotage' => IrhpPermitApplication::BILATERAL_STANDARD_REQUIRED,
                        'value' => 17
                    ]
                ]
            ],
        ];
    }

    public function testGenerateException(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Unexpected application path group');

        $unknownApplicationPathGroupId = 940;

        $applicationPathGroup = m::mock(ApplicationPathGroup::class);
        $this->irhpPermitStock->expects('getApplicationPathGroup')->withNoArgs()->andReturn($applicationPathGroup);
        $applicationPathGroup->expects('getId')
            ->withNoArgs()
            ->andReturn($unknownApplicationPathGroupId);

        $this->standardFieldsGenerator->generate($this->irhpPermitStock, m::mock(IrhpPermitApplication::class));
    }
}
