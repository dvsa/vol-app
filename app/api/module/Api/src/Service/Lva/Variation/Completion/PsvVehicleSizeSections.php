<?php

declare(strict_types=1);

namespace Dvsa\Olcs\Api\Service\Lva\Variation\Completion;

use Dvsa\Olcs\Api\Entity\Application\Application;

/**
 * Which of the PSV vehicle size sections a variation needs, from what the operator has told us so far.
 *
 * A decision with no side effects: it reads the variation and returns two lists. Applying them to the
 * section statuses stays with UpdateVariationCompletion.
 *
 * Moved out of UpdateVariationCompletion::updateRelatedVehiclesSizeSections() without changing behaviour;
 * UpdateVariationCompletionVehiclesSizeSnapshotTest pins it.
 */
final readonly class PsvVehicleSizeSections
{
    private const array ALL = [
        'vehicles_size',
        'psv_operate_large',
        'psv_operate_small',
        'psv_small_part_written',
        'psv_small_conditions',
        'psv_documentary_evidence_small',
        'psv_documentary_evidence_large',
        'psv_operate_novelty',
        'psv_main_occupation_undertakings',
    ];

    private const array RESTRICTED_LICENCES_ONLY = [
        'psv_main_occupation_undertakings',
        'psv_documentary_evidence_large',
    ];

    /**
     * @param list<string> $needed        sections the operator has to complete
     * @param list<string> $notApplicable sections that do not apply, whatever their status was
     */
    private function __construct(public array $needed, public array $notApplicable)
    {
    }

    public static function forVariation(Application $variation): self
    {
        // The vehicle size questions are only asked when a PSV operator changes their authority
        if (!$variation->isPsv() || !$variation->hasAuthChanged()) {
            return new self([], self::ALL);
        }

        [$needed, $notApplicable] = match (true) {
            $variation->isPsvVehicleSizeSmall() => [
                ['psv_small_conditions', 'psv_documentary_evidence_small', 'psv_operate_novelty'],
                [
                    'psv_operate_small',
                    'psv_operate_large',
                    'psv_small_part_written',
                    'psv_documentary_evidence_large',
                    'psv_main_occupation_undertakings',
                ],
            ],
            $variation->isPsvVehicleSizeMediumLarge() => [
                [
                    'psv_operate_large',
                    'psv_documentary_evidence_large',
                    'psv_operate_novelty',
                    'psv_main_occupation_undertakings',
                ],
                [
                    'psv_operate_small',
                    'psv_small_conditions',
                    'psv_documentary_evidence_small',
                    'psv_small_part_written',
                ],
            ],
            $variation->isOperatingSmallPsvAsPartOfLarge() => [
                [
                    'psv_operate_small',
                    'psv_small_conditions',
                    'psv_documentary_evidence_large',
                    'psv_operate_novelty',
                    'psv_small_part_written',
                    'psv_main_occupation_undertakings',
                ],
                ['psv_operate_large', 'psv_documentary_evidence_small'],
            ],
            $variation->isPsvBothNotOperatingSmallPsvAsPartOfLarge() => [
                [
                    'psv_operate_small',
                    'psv_small_conditions',
                    'psv_documentary_evidence_large',
                    'psv_operate_novelty',
                    'psv_documentary_evidence_small',
                    'psv_main_occupation_undertakings',
                ],
                ['psv_operate_large', 'psv_small_part_written'],
            ],
            // Both sizes, but the "small vehicles as part of a large fleet" question is not answered yet
            $variation->isPsvVehicleSizeBoth() => [
                [
                    'psv_operate_small',
                    'psv_documentary_evidence_large',
                    'psv_operate_novelty',
                    'psv_main_occupation_undertakings',
                ],
                [
                    'psv_operate_large',
                    'psv_small_part_written',
                    'psv_small_conditions',
                    'psv_documentary_evidence_small',
                ],
            ],
            // No vehicle size chosen yet: nothing is decided, so every status is left as it was
            default => [[], []],
        };

        if (!$variation->isRestricted()) {
            $notApplicable = [...$notApplicable, ...array_intersect($needed, self::RESTRICTED_LICENCES_ONLY)];
            $needed = array_values(array_diff($needed, self::RESTRICTED_LICENCES_ONLY));
        }

        return new self($needed, $notApplicable);
    }
}
