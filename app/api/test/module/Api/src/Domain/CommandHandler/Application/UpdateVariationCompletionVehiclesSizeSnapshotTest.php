<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Domain\CommandHandler\Application;

use Dvsa\Olcs\Api\Domain\Command\Application\UpdateVariationCompletion as Cmd;
use Dvsa\Olcs\Api\Domain\CommandHandler\Application\UpdateVariationCompletion;
use Dvsa\Olcs\Api\Domain\Repository\Application as ApplicationRepository;
use Dvsa\Olcs\Api\Domain\Service\UpdateOperatingCentreHelper;
use Dvsa\Olcs\Api\Domain\Service\VariationOperatingCentreHelper;
use Dvsa\Olcs\Api\Entity\Application\Application;
use Dvsa\Olcs\Api\Entity\Licence\Licence;
use Dvsa\Olcs\Api\Entity\System\RefData;
use Dvsa\Olcs\Api\Entity\User\Permission;
use Dvsa\Olcs\Api\Service\FinancialStandingHelperService;
use Dvsa\OlcsTest\Api\Domain\CommandHandler\AbstractCommandHandlerTestCase;
use Dvsa\OlcsTest\Api\Entity\Application\ApplicationBuilder;
use Dvsa\OlcsTest\Api\Entity\Licence\LicenceBuilder;
use Dvsa\OlcsTest\Api\Framework\Support\JsonSnapshot;
use LmcRbacMvc\Service\AuthorizationService;
use Mockery as m;

/**
 * What saving the "vehicles size" section of a variation does to every section status, as committed JSON
 * (snapshots/UpdateVariationCompletion/vehicles-size.json).
 *
 * This is a characterisation test: it records what UpdateVariationCompletion does today, not what it should
 * do. The PSV vehicle size rules (updateRelatedVehiclesSizeSections) had no test before this one, so it has
 * to exist before that method is moved or reshaped.
 *
 * Every combination of the facts the rules read is run through handleCommand(), as an operator and as a
 * caseworker, and the whole set of section statuses is recorded: one line per scenario, so a change shows
 * as a one-line diff, and a change to a section nobody thought to assert on still shows.
 *
 * Regenerate with UPDATE_SNAPSHOTS=1 only for an intended change in behaviour, and review the diff.
 */
final class UpdateVariationCompletionVehiclesSizeSnapshotTest extends AbstractCommandHandlerTestCase
{
    private const string SNAPSHOT = __DIR__ . '/snapshots/UpdateVariationCompletion/vehicles-size.json';
    private const string UPDATE_COMMAND
        = 'UPDATE_SNAPSHOTS=1 vendor/bin/phpunit --filter UpdateVariationCompletionVehiclesSizeSnapshotTest';

    private const array STATUS_NAMES = [
        Application::VARIATION_STATUS_UNCHANGED => 'unchanged',
        Application::VARIATION_STATUS_REQUIRES_ATTENTION => 'requires attention',
        Application::VARIATION_STATUS_UPDATED => 'updated',
    ];

    /** The nine sections the vehicle size rules can touch */
    private const array VEHICLE_SIZE_SECTIONS = [
        'VehiclesSize',
        'PsvOperateLarge',
        'PsvOperateSmall',
        'PsvSmallPartWritten',
        'PsvSmallConditions',
        'PsvDocumentaryEvidenceSmall',
        'PsvDocumentaryEvidenceLarge',
        'PsvOperateNovelty',
        'PsvMainOccupationUndertakings',
    ];

    /**
     * The facts that handleCommand() and the vehicle size rules read. Each fact lists its possible values
     * under the words used for it in a scenario name. The keys are the parameters of
     * outcomeOfSavingVehiclesSize(), and the order here is the order of the snapshot file.
     */
    private const array FACTS = [
        'operatorType' => [
            'PSV' => Licence::LICENCE_CATEGORY_PSV,
            'goods' => Licence::LICENCE_CATEGORY_GOODS_VEHICLE,
        ],
        'authorityChanged' => ['changed' => true, 'not changed' => false],
        'size' => [
            'small' => Application::PSV_VEHICLE_SIZE_SMALL,
            'medium/large' => Application::PSV_VEHICLE_SIZE_MEDIUM_LARGE,
            'both' => Application::PSV_VEHICLE_SIZE_BOTH,
            'not answered' => null,
        ],
        'smallInLargeFleet' => ['yes' => 'Y', 'no' => 'N', 'not answered' => null],
        'licenceType' => [
            'restricted' => Licence::LICENCE_TYPE_RESTRICTED,
            'standard national' => Licence::LICENCE_TYPE_STANDARD_NATIONAL,
        ],
        'previousStatus' => [
            'unchanged' => Application::VARIATION_STATUS_UNCHANGED,
            'requires attention' => Application::VARIATION_STATUS_REQUIRES_ATTENTION,
            'updated' => Application::VARIATION_STATUS_UPDATED,
        ],
        'isCaseworker' => ['operator' => false, 'caseworker' => true],
    ];

    private bool $isCaseworker = false;

    #[\Override]
    public function setUp(): void
    {
        $this->sut = new UpdateVariationCompletion();

        $this->mockRepo('Application', ApplicationRepository::class);

        // Asked only when the declaration is reset, so there is no call count to expect.
        // One handler runs every scenario, so the answer is read from the scenario being run.
        $authorisation = m::mock(AuthorizationService::class);
        $authorisation->shouldReceive('isGranted')
            ->with(Permission::INTERNAL_USER, null)
            ->andReturnUsing(fn(): bool => $this->isCaseworker);

        // Saving vehicles size must not reach these helpers; a strict mock fails the test if it does
        $this->mockedSmServices = [
            AuthorizationService::class => $authorisation,
            'UpdateOperatingCentreHelper' => m::mock(UpdateOperatingCentreHelper::class),
            'VariationOperatingCentreHelper' => m::mock(VariationOperatingCentreHelper::class),
            'FinancialStandingHelperService' => m::mock(FinancialStandingHelperService::class),
        ];

        parent::setUp();
    }

    public function testSavingVehiclesSizeMatchesTheSnapshot(): void
    {
        $outcomes = [];

        foreach (self::scenarios() as $name => $facts) {
            $outcomes[$name] = $this->outcomeOfSavingVehiclesSize(...$facts);
        }

        $this->assertCount(576, $outcomes);

        JsonSnapshot::assertMatches(
            self::SNAPSHOT,
            $outcomes,
            'Variation completion after saving vehicles size',
            self::UPDATE_COMMAND
        );
    }

    /**
     * Every combination of the facts, named in words
     *
     * @return iterable<string, array<string, mixed>> scenario name => arguments of outcomeOfSavingVehiclesSize()
     */
    private static function scenarios(): iterable
    {
        foreach (self::combinationsOf(self::FACTS) as $words) {
            $name = sprintf(
                '%s, %s, authority %s, size: %s, small vehicles in a large fleet: %s, '
                . 'size sections were %s, saved by %s',
                $words['operatorType'],
                $words['licenceType'],
                $words['authorityChanged'],
                $words['size'],
                $words['smallInLargeFleet'],
                $words['previousStatus'],
                $words['isCaseworker']
            );

            $facts = [];

            foreach ($words as $fact => $word) {
                $facts[$fact] = self::FACTS[$fact][$word];
            }

            yield $name => $facts;
        }
    }

    /**
     * One choice from each list, in every possible combination. The first list changes slowest.
     *
     * @param array<string, array<string, mixed>> $lists
     *
     * @return list<array<string, string>> for each combination: list name => the key chosen from that list
     */
    private static function combinationsOf(array $lists): array
    {
        $combinations = [[]];

        foreach ($lists as $name => $list) {
            $longer = [];

            foreach ($combinations as $combination) {
                foreach (array_keys($list) as $choice) {
                    $longer[] = $combination + [$name => $choice];
                }
            }

            $combinations = $longer;
        }

        return $combinations;
    }

    /**
     * Builds a variation from real entities, saves vehicles size, and describes every section that is not
     * left "unchanged", as the frontends, submission and grant read it (Application::getVariationCompletion)
     */
    private function outcomeOfSavingVehiclesSize(
        string $operatorType,
        bool $authorityChanged,
        ?string $size,
        ?string $smallInLargeFleet,
        string $licenceType,
        int $previousStatus,
        bool $isCaseworker
    ): string {
        $licence = LicenceBuilder::aLicence()->build();
        $licence->setGoodsOrPsv(new RefData($operatorType));
        $licence->setLicenceType(new RefData(Licence::LICENCE_TYPE_STANDARD_NATIONAL));
        $licence->updateTotAuthHgvVehicles(5);

        $application = ApplicationBuilder::variationForLicence($licence)->withApplicationCompletion()->build();
        $application->setLicenceType(new RefData($licenceType));
        $application->updateTotAuthHgvVehicles($authorityChanged ? 7 : 5);
        $application->setPsvWhichVehicleSizes($size === null ? null : new RefData($size));
        $application->setPsvOperateSmallVhl($smallInLargeFleet);

        // The operator has already signed the declaration, so that a reset shows
        $application->setDeclarationConfirmation('Y');
        $completion = $application->getApplicationCompletion();
        $completion->setUndertakingsStatus(Application::VARIATION_STATUS_UPDATED);

        foreach (self::VEHICLE_SIZE_SECTIONS as $section) {
            $completion->{'set' . $section . 'Status'}($previousStatus);
        }

        $this->isCaseworker = $isCaseworker;

        $command = Cmd::create(['id' => $application->getId(), 'section' => 'vehiclesSize']);

        // Each scenario fetches its own variation once and saves it once
        $this->repoMap['Application']->expects('fetchUsingId')->with($command)->andReturn($application);
        $this->repoMap['Application']->expects('save')->with($application);

        $this->sut->handleCommand($command);

        $outcome = [];

        foreach ($application->getVariationCompletion() as $section => $status) {
            if ($status !== Application::VARIATION_STATUS_UNCHANGED) {
                $outcome[] = $section . ': ' . self::STATUS_NAMES[$status];
            }
        }

        $outcome[] = 'declaration signed: ' . $application->getDeclarationConfirmation();

        return implode(' | ', $outcome);
    }
}
