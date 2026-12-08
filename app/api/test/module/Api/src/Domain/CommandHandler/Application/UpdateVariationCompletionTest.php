<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Domain\CommandHandler\Application;

use Doctrine\Common\Collections\ArrayCollection;
use Laminas\ServiceManager\ServiceManager;
use Mockery as m;
use Dvsa\Olcs\Api\Domain\Repository\Application as ApplicationRepository;
use Dvsa\Olcs\Api\Domain\CommandHandler\Application\UpdateVariationCompletion;
use Dvsa\OlcsTest\Api\Domain\CommandHandler\AbstractCommandHandlerTestCase;
use Dvsa\Olcs\Api\Domain\Command\Application\UpdateVariationCompletion as Cmd;
use Dvsa\Olcs\Api\Entity\Application\Application as ApplicationEntity;
use Dvsa\Olcs\Api\Entity\Licence\Licence as LicenceEntity;
use Dvsa\Olcs\Api\Entity\Licence\LicenceVehicle;
use Dvsa\Olcs\Api\Entity\Vehicle\Vehicle;
use Dvsa\Olcs\Api\Entity\System\RefData;
use Dvsa\Olcs\Api\Entity\Application\ApplicationCompletion as ApplicationCompletionEntity;
use LmcRbacMvc\Service\AuthorizationService;
use Dvsa\Olcs\Api\Entity\User\Permission;
use Dvsa\Olcs\Transfer\Command\Application\UpdateOperatingCentres as UpdateOperatingCentresCmd;
use Dvsa\Olcs\Api\Domain\Service\VariationOperatingCentreHelper;
use Dvsa\Olcs\Api\Domain\Service\UpdateOperatingCentreHelper;
use Dvsa\Olcs\Api\Service\FinancialStandingHelperService;
use Hamcrest\Core\AllOf;
use Hamcrest\Arrays\IsArrayContainingKeyValuePair;
use Dvsa\OlcsTest\MocksServicesTrait;
use Dvsa\OlcsTest\Api\Domain\CommandHandler\MocksAbstractCommandHandlerServicesTrait;
use Dvsa\Olcs\Api\Entity\Application\Application;
use Dvsa\Olcs\Api\Entity\Application\ApplicationCompletion;
use Dvsa\Olcs\Api\Entity\Application\ApplicationOperatingCentre;
use Dvsa\Olcs\Transfer\Command\Application\UpdateOperatingCentres;
use Dvsa\OlcsTest\Api\Entity\Licence\LicenceBuilder;
use Dvsa\OlcsTest\Api\Entity\Application\ApplicationBuilder;
use Dvsa\OlcsTest\Api\Entity\Application\ApplicationOperatingCentreBuilder;
use Dvsa\OlcsTest\Api\Domain\Repository\MocksApplicationRepositoryTrait;
use Dvsa\OlcsTest\Api\Domain\Repository\MocksApplicationOperatingCentreRepositoryTrait;
use Dvsa\OlcsTest\Api\Domain\Repository\MocksLicenceOperatingCentreRepositoryTrait;
use Dvsa\OlcsTest\Api\Domain\Repository\MocksUserRepositoryTrait;
use Doctrine\Common\Collections\Collection;
use Dvsa\Olcs\Api\Entity\Organisation\Organisation;

/**
 * @see UpdateVariationCompletion
 */
final class UpdateVariationCompletionTest extends AbstractCommandHandlerTestCase
{
    use MocksServicesTrait;
    use MocksAbstractCommandHandlerServicesTrait;
    use ProvidesOperatingCentreVehicleAuthorizationConstraintsTrait;
    use MocksApplicationRepositoryTrait;
    use MocksApplicationOperatingCentreRepositoryTrait;
    use MocksLicenceOperatingCentreRepositoryTrait;
    use MocksUserRepositoryTrait;

    protected const array VALIDATION_MESSAGES = ['A VALIDATION MESSAGE KEY' => 'A VALIDATION MESSAGE VALUE'];
    protected const array NO_VALIDATION_MESSAGES = [];
    protected const int AN_ID = 1;
    protected const string ID_PROPERTY = 'id';
    protected const string SECTION_PROPERTY = 'section';
    protected const int A_NUMBER_OF_VEHICLES = 7;
    protected const null DEFAULT_TOT_AUTH_VEHICLES = null;

    /**
     * @var  UpdateOperatingCentreHelper
     * @deprecated Use new test structure where possible
     */
    private $updateHelper;

    /**
     * @var  VariationOperatingCentreHelper
     * @deprecated Use new test structure where possible
     */
    private VariationOperatingCentreHelper&m\MockInterface $vocHelper;

    /**
     * @var  FinancialStandingHelperService
     * @deprecated Use new test structure where possible
     */
    private FinancialStandingHelperService&m\MockInterface $financialStandingHelper;

    #[\PHPUnit\Framework\Attributes\Test]
    public function handleCommandIsCallable(): void
    {
        // Setup
        $this->setUpSut();

        // Assert
        $this->assertIsCallable($this->sut->handleCommand(...));
    }

    private static array $refDataCache = [];

    private static function refData(string $id): RefData
    {
        if (!isset(self::$refDataCache[$id])) {
            self::$refDataCache[$id] = m::mock(RefData::class)->makePartial()->setId($id);
        }
        return self::$refDataCache[$id];
    }

    public static function handleCommandProvider(): \Iterator
    {
        yield 'Changed Type Of Licence and Vehicle Type' => [
            'typeOfLicence',
            static fn () => self::getApplicationState1(),
            static fn () => self::getLicenceState2(),
            [
                'TypeOfLicence' => UpdateVariationCompletion::STATUS_UNCHANGED,
                'Undertakings' => UpdateVariationCompletion::STATUS_UPDATED
            ],
            [
                'TypeOfLicence' => UpdateVariationCompletion::STATUS_UPDATED,
                'Undertakings' => UpdateVariationCompletion::STATUS_REQUIRES_ATTENTION
            ],
            'N',
            []
        ];
        yield 'Change Vehicle Type only' => [
            'typeOfLicence',
            static fn () => self::getApplicationState2(RefData::APP_VEHICLE_TYPE_LGV),
            static fn () => self::getLicenceState2(),
            [
                'TypeOfLicence' => UpdateVariationCompletion::STATUS_UNCHANGED,
                'Undertakings' => UpdateVariationCompletion::STATUS_UPDATED
            ],
            [
                'TypeOfLicence' => UpdateVariationCompletion::STATUS_UPDATED,
                'Undertakings' => UpdateVariationCompletion::STATUS_REQUIRES_ATTENTION
            ],
            'N',
            []
        ];
        yield 'Change Vehicle Type to something which requires Operating Centre' => [
            'typeOfLicence',
            static fn () => self::getApplicationState2(RefData::APP_VEHICLE_TYPE_MIXED),
            static fn () => self::getLicenceState2(RefData::APP_VEHICLE_TYPE_LGV),
            [
                'TypeOfLicence' => UpdateVariationCompletion::STATUS_UNCHANGED,
                'OperatingCentres' => UpdateVariationCompletion::STATUS_UPDATED,
            ],
            [
                'TypeOfLicence' => UpdateVariationCompletion::STATUS_UPDATED,
                'OperatingCentres' => UpdateVariationCompletion::STATUS_REQUIRES_ATTENTION,
            ],
            'N',
            []
        ];
        yield 'Change Vehicle Type to something which can have Trailer' => [
            'typeOfLicence',
            static fn () => self::getApplicationState2(RefData::APP_VEHICLE_TYPE_MIXED),
            static fn () => self::getLicenceState2(RefData::APP_VEHICLE_TYPE_LGV),
            [
                'TypeOfLicence' => UpdateVariationCompletion::STATUS_UNCHANGED,
                'Safety' => UpdateVariationCompletion::STATUS_UNCHANGED,
            ],
            [
                'TypeOfLicence' => UpdateVariationCompletion::STATUS_UPDATED,
                'Safety' => UpdateVariationCompletion::STATUS_REQUIRES_ATTENTION,
            ],
            'N',
            []
        ];
        yield 'Unchanged Type Of Licence' => [
            'typeOfLicence',
            static fn () => self::getApplicationState2(),
            static fn () => self::getLicenceState2(),
            [
                'TypeOfLicence' => UpdateVariationCompletion::STATUS_UPDATED,
                'Undertakings' => UpdateVariationCompletion::STATUS_UPDATED
            ],
            [
                'TypeOfLicence' => UpdateVariationCompletion::STATUS_UNCHANGED,
                'Undertakings' => UpdateVariationCompletion::STATUS_UPDATED
            ],
            'Y',
            []
        ];
        yield 'Changed Transport Managers' => [
            'transportManagers',
            static fn () => self::getApplicationState1(),
            static fn () => self::getLicenceState2(),
            [
                'TransportManagers' => UpdateVariationCompletion::STATUS_UNCHANGED,
                'Undertakings' => UpdateVariationCompletion::STATUS_UPDATED
            ],
            [
                'TransportManagers' => UpdateVariationCompletion::STATUS_UPDATED,
                'Undertakings' => UpdateVariationCompletion::STATUS_REQUIRES_ATTENTION
            ],
            'N',
            []
        ];
        yield 'Unchanged Transport Managers' => [
            'transportManagers',
            static fn () => self::getApplicationState2(),
            static fn () => self::getLicenceState2(),
            [
                'TransportManagers' => UpdateVariationCompletion::STATUS_UPDATED,
                'Undertakings' => UpdateVariationCompletion::STATUS_UPDATED
            ],
            [
                'TransportManagers' => UpdateVariationCompletion::STATUS_UNCHANGED,
                'Undertakings' => UpdateVariationCompletion::STATUS_UPDATED
            ],
            'Y',
            []
        ];
        yield 'Changed Vehicles' => [
            'vehicles',
            static fn () => self::getApplicationState1(),
            static fn () => self::getLicenceState2(),
            [
                'Vehicles' => UpdateVariationCompletion::STATUS_UNCHANGED,
                'Undertakings' => UpdateVariationCompletion::STATUS_UPDATED
            ],
            [
                'Vehicles' => UpdateVariationCompletion::STATUS_UPDATED,
                'Undertakings' => UpdateVariationCompletion::STATUS_REQUIRES_ATTENTION
            ],
            'N',
            []
        ];
        yield 'Changed Vehicles - totAuthVehicles below activeVehicles count' => [
            'vehicles',
            static fn () => self::getApplicationState1()->updateTotAuthHgvVehicles(1),
            static fn () => self::getLicenceState2(),
            [
                'Vehicles' => UpdateVariationCompletion::STATUS_UNCHANGED,
            ],
            [
                'Vehicles' => UpdateVariationCompletion::STATUS_REQUIRES_ATTENTION,
            ],
            'N',
            []
        ];
        yield 'Changed Vehicles - application activeVehicles count below 1' => [
            'vehicles',
            static fn () => self::getApplicationState1(0),
            static fn () => self::getLicenceState2(),
            [
                'Vehicles' => UpdateVariationCompletion::STATUS_REQUIRES_ATTENTION,
            ],
            [
                'Vehicles' => UpdateVariationCompletion::STATUS_UNCHANGED,
            ],
            'N',
            []
        ];
        yield 'Unchanged Vehicles' => [
            'vehicles',
            static fn () => self::getApplicationState2(),
            static fn () => self::getLicenceState2(),
            [
                'Vehicles' => UpdateVariationCompletion::STATUS_UPDATED,
                'Undertakings' => UpdateVariationCompletion::STATUS_UPDATED
            ],
            [
                'Vehicles' => UpdateVariationCompletion::STATUS_UNCHANGED,
                'Undertakings' => UpdateVariationCompletion::STATUS_UPDATED
            ],
            'Y',
            []
        ];
        yield 'Changed Conditions Undertakings' => [
            'conditionsUndertakings',
            static fn () => self::getApplicationState1(),
            static fn () => self::getLicenceState2(),
            [
                'ConditionsUndertakings' => UpdateVariationCompletion::STATUS_UNCHANGED,
                'Undertakings' => UpdateVariationCompletion::STATUS_UPDATED
            ],
            [
                'ConditionsUndertakings' => UpdateVariationCompletion::STATUS_UPDATED,
                'Undertakings' => UpdateVariationCompletion::STATUS_REQUIRES_ATTENTION
            ],
            'N',
            []
        ];
        yield 'Unchanged Conditions Undertakings' => [
            'conditionsUndertakings',
            static fn () => self::getApplicationState2(),
            static fn () => self::getLicenceState2(),
            [
                'ConditionsUndertakings' => UpdateVariationCompletion::STATUS_UPDATED,
                'Undertakings' => UpdateVariationCompletion::STATUS_UPDATED
            ],
            [
                'ConditionsUndertakings' => UpdateVariationCompletion::STATUS_UNCHANGED,
                'Undertakings' => UpdateVariationCompletion::STATUS_UPDATED
            ],
            'Y',
            []
        ];
        yield 'Changed Undertakings' => [
            'undertakings',
            static fn () => self::getApplicationState1(),
            static fn () => self::getLicenceState2(),
            [
                'Undertakings' => UpdateVariationCompletion::STATUS_UNCHANGED
            ],
            [
                'Undertakings' => UpdateVariationCompletion::STATUS_UPDATED
            ],
            'Y',
            []
        ];
        yield 'Unchanged Undertakings' => [
            'undertakings',
            static fn () => self::getApplicationState3(),
            static fn () => self::getLicenceState2(),
            [
                'Undertakings' => UpdateVariationCompletion::STATUS_UPDATED
            ],
            [
                'Undertakings' => UpdateVariationCompletion::STATUS_UNCHANGED
            ],
            'N',
            []
        ];
        yield 'Changed Business Type' => [
            'businessType',
            static fn () => self::getApplicationState1(),
            static fn () => self::getLicenceState1(),
            [
                'BusinessType' => UpdateVariationCompletion::STATUS_UNCHANGED,
                'Undertakings' => UpdateVariationCompletion::STATUS_UPDATED
            ],
            [
                'BusinessType' => UpdateVariationCompletion::STATUS_UPDATED,
                'Undertakings' => UpdateVariationCompletion::STATUS_REQUIRES_ATTENTION
            ],
            'N',
            [
                'type' => 'foo'
            ]
        ];
        yield 'Changed Business Details' => [
            'businessDetails',
            static fn () => self::getApplicationState1(),
            static fn () => self::getLicenceState1(),
            [
                'BusinessDetails' => UpdateVariationCompletion::STATUS_UNCHANGED,
                'Undertakings' => UpdateVariationCompletion::STATUS_UPDATED
            ],
            [
                'BusinessDetails' => UpdateVariationCompletion::STATUS_UPDATED,
                'Undertakings' => UpdateVariationCompletion::STATUS_REQUIRES_ATTENTION
            ],
            'N',
            [
                'hasChanged' => true
            ]
        ];
        yield 'Changed Business Details - requires attention or updated, mark the section as updated' => [
            'businessDetails',
            static fn () => self::getApplicationState1(),
            static fn () => self::getLicenceState1(),
            [
                'BusinessDetails' => UpdateVariationCompletion::STATUS_UPDATED,
            ],
            [
                'BusinessDetails' => UpdateVariationCompletion::STATUS_UPDATED,
            ],
            'Y',
            []
        ];
        yield 'Unchanged Business Details' => [
            'businessDetails',
            static fn () => self::getApplicationState1(),
            static fn () => self::getLicenceState1(),
            [
                'BusinessDetails' => UpdateVariationCompletion::STATUS_UNCHANGED,
            ],
            [
                'BusinessDetails' => UpdateVariationCompletion::STATUS_UNCHANGED,
            ],
            'Y',
            [
                'hasChanged' => false,
            ]
        ];
        yield 'Changed Addresses' => [
            'addresses',
            static fn () => self::getApplicationState1(),
            static fn () => self::getLicenceState1(),
            [
                'Addresses' => UpdateVariationCompletion::STATUS_UNCHANGED,
                'Undertakings' => UpdateVariationCompletion::STATUS_UPDATED
            ],
            [
                'Addresses' => UpdateVariationCompletion::STATUS_UPDATED,
                'Undertakings' => UpdateVariationCompletion::STATUS_REQUIRES_ATTENTION
            ],
            'N',
            [
                'hasChanged' => true
            ]
        ];
        yield 'Changed Addresses - requires attention or updated, mark the section as updated' => [
            'addresses',
            static fn () => self::getApplicationState1(),
            static fn () => self::getLicenceState1(),
            [
                'Addresses' => UpdateVariationCompletion::STATUS_UPDATED,
            ],
            [
                'Addresses' => UpdateVariationCompletion::STATUS_UPDATED,
            ],
            'Y',
            []
        ];
        yield 'Unchanged Addresses' => [
            'addresses',
            static fn () => self::getApplicationState1(),
            static fn () => self::getLicenceState1(),
            [
                'Addresses' => UpdateVariationCompletion::STATUS_UNCHANGED,
            ],
            [
                'Addresses' => UpdateVariationCompletion::STATUS_UNCHANGED,
            ],
            'Y',
            [
                'hasChanged' => false,
            ]
        ];
        yield 'Changed People' => [
            'people',
            static fn () => self::getApplicationState6('U'),
            static fn () => self::getLicenceState1(),
            [
                'People' => UpdateVariationCompletion::STATUS_UNCHANGED,
                'Undertakings' => UpdateVariationCompletion::STATUS_UPDATED
            ],
            [
                'People' => UpdateVariationCompletion::STATUS_UPDATED,
                'Undertakings' => UpdateVariationCompletion::STATUS_REQUIRES_ATTENTION,
                'FinancialHistory' => UpdateVariationCompletion::STATUS_REQUIRES_ATTENTION,
                'ConvictionsPenalties' => UpdateVariationCompletion::STATUS_REQUIRES_ATTENTION,
            ],
            'N',
            []
        ];
        yield 'Changed People 1' => [
            'people',
            static fn () => self::getApplicationState6('D'),
            static fn () => self::getLicenceState1(),
            [
                'People' => UpdateVariationCompletion::STATUS_UNCHANGED,
                'Undertakings' => UpdateVariationCompletion::STATUS_UPDATED
            ],
            [
                'People' => UpdateVariationCompletion::STATUS_UPDATED,
                'Undertakings' => UpdateVariationCompletion::STATUS_REQUIRES_ATTENTION,
            ],
            'N',
            []
        ];
        yield 'Changed People - requires attention or updated, mark the section as updated' => [
            'people',
            static fn () => self::getApplicationState6('U'),
            static fn () => self::getLicenceState1(),
            [
                'People' => UpdateVariationCompletion::STATUS_UPDATED,
            ],
            [
                'People' => UpdateVariationCompletion::STATUS_UPDATED,
            ],
            0,
            []
        ];
        yield 'Unchanged People' => [
            'people',
            static fn () => self::getApplicationState6(),
            static fn () => self::getLicenceState1(),
            [
                'People' => UpdateVariationCompletion::STATUS_REQUIRES_ATTENTION,
            ],
            [
                'People' => UpdateVariationCompletion::STATUS_UNCHANGED,
            ],
            'N',
            []
        ];
        yield 'Changed Financial Evidence' => [
            'financialEvidence',
            static fn () => self::getApplicationState1(),
            static fn () => self::getLicenceState1(),
            [
                'FinancialEvidence' => UpdateVariationCompletion::STATUS_UNCHANGED,
                'Undertakings' => UpdateVariationCompletion::STATUS_UPDATED
            ],
            [
                'FinancialEvidence' => UpdateVariationCompletion::STATUS_UPDATED,
                'Undertakings' => UpdateVariationCompletion::STATUS_REQUIRES_ATTENTION
            ],
            'N',
            []
        ];
        yield 'Changed Discs' => [
            'discs',
            static fn () => self::getApplicationState1(),
            static fn () => self::getLicenceState1(),
            [
                'Discs' => UpdateVariationCompletion::STATUS_UNCHANGED,
                'Undertakings' => UpdateVariationCompletion::STATUS_UPDATED
            ],
            [
                'Discs' => UpdateVariationCompletion::STATUS_UPDATED,
                'Undertakings' => UpdateVariationCompletion::STATUS_REQUIRES_ATTENTION
            ],
            'N',
            []
        ];
        yield 'Changed Discs - totAuthVehicles less than psvDiscsNotCeasedCount' => [
            'discs',
            static fn () => self::getApplicationState1()->updateTotAuthHgvVehicles(1),
            static fn () => self::getLicenceState1(),
            [
                'Discs' => UpdateVariationCompletion::STATUS_UNCHANGED,
            ],
            [
                'Discs' => UpdateVariationCompletion::STATUS_REQUIRES_ATTENTION,
            ],
            'N',
            []
        ];
        yield 'Changed Community Licences' => [
            'communityLicences',
            static fn () => self::getApplicationState1(),
            static fn () => self::getLicenceState1(),
            [
                'CommunityLicences' => UpdateVariationCompletion::STATUS_UNCHANGED,
                'Undertakings' => UpdateVariationCompletion::STATUS_UPDATED
            ],
            [
                'CommunityLicences' => UpdateVariationCompletion::STATUS_UPDATED,
                'Undertakings' => UpdateVariationCompletion::STATUS_REQUIRES_ATTENTION
            ],
            'N',
            []
        ];
        yield 'Changed Community Licences - totAuthVehicles less than comLic' => [
            'communityLicences',
            static fn () => self::getApplicationState1()->updateTotAuthHgvVehicles(1),
            static fn () => self::getLicenceState1(),
            [
                'CommunityLicences' => UpdateVariationCompletion::STATUS_UNCHANGED,
            ],
            [
                'CommunityLicences' => UpdateVariationCompletion::STATUS_REQUIRES_ATTENTION,
            ],
            'N',
            []
        ];
        yield 'Changed Safety' => [
            'safety',
            static fn () => self::getApplicationState1(),
            static fn () => self::getLicenceState1(),
            [
                'Safety' => UpdateVariationCompletion::STATUS_UNCHANGED,
                'Undertakings' => UpdateVariationCompletion::STATUS_UPDATED
            ],
            [
                'Safety' => UpdateVariationCompletion::STATUS_UPDATED,
                'Undertakings' => UpdateVariationCompletion::STATUS_REQUIRES_ATTENTION
            ],
            'N',
            [
                'hasChanged' => true
            ]
        ];
        yield 'Unchanged Safety' => [
            'safety',
            static fn () => self::getApplicationState1(),
            static fn () => self::getLicenceState1(),
            [
                'Safety' => UpdateVariationCompletion::STATUS_UNCHANGED,
            ],
            [
                'Safety' => UpdateVariationCompletion::STATUS_UNCHANGED,
            ],
            'Y',
            [
                'hasChanged' => false,
            ]
        ];
        yield 'Changed Operating Centres 1' => [
            'operatingCentres',
            static fn () => self::getApplicationState1(),
            static fn () => self::getLicenceState1(),
            [
                'OperatingCentres' => UpdateVariationCompletion::STATUS_REQUIRES_ATTENTION,
                'Undertakings' => UpdateVariationCompletion::STATUS_UPDATED,
                'Vehicles' => UpdateVariationCompletion::STATUS_UNCHANGED
            ],
            [
                'OperatingCentres' => UpdateVariationCompletion::STATUS_REQUIRES_ATTENTION,
                'Undertakings' => UpdateVariationCompletion::STATUS_REQUIRES_ATTENTION,
                'Vehicles' => UpdateVariationCompletion::STATUS_UNCHANGED,
            ],
            'N',
            []
        ];
        yield 'Changed Operating Centres - removed vehicles are not counted against totAuthVehicles' => [
            'operatingCentres',
            static fn () => self::getApplicationState1()->updateTotAuthHgvVehicles(1),
            static fn () => self::getLicenceStateWithRemovedVehicle(),
            [
                'OperatingCentres' => UpdateVariationCompletion::STATUS_REQUIRES_ATTENTION,
                'Undertakings' => UpdateVariationCompletion::STATUS_UPDATED,
                'Vehicles' => UpdateVariationCompletion::STATUS_UNCHANGED
            ],
            [
                'OperatingCentres' => UpdateVariationCompletion::STATUS_REQUIRES_ATTENTION,
                'Undertakings' => UpdateVariationCompletion::STATUS_REQUIRES_ATTENTION,
                'Vehicles' => UpdateVariationCompletion::STATUS_UNCHANGED,
            ],
            'N',
            []
        ];
        yield 'Changed Operating Centres 2' => [
            'operatingCentres',
            static fn () => self::getApplicationState2(),
            static fn () => self::getLicenceState1(),
            [
                'OperatingCentres' => UpdateVariationCompletion::STATUS_REQUIRES_ATTENTION,
                'Undertakings' => UpdateVariationCompletion::STATUS_UPDATED,
                'FinancialEvidence' => UpdateVariationCompletion::STATUS_UNCHANGED
            ],
            [
                'OperatingCentres' => UpdateVariationCompletion::STATUS_REQUIRES_ATTENTION,
                'Undertakings' => UpdateVariationCompletion::STATUS_REQUIRES_ATTENTION,
                'FinancialEvidence' => UpdateVariationCompletion::STATUS_REQUIRES_ATTENTION
            ],
            'N',
            []
        ];
        yield 'Changed Operating Centres 3' => [
            'operatingCentres',
            static fn () => self::getApplicationState4(),
            static fn () => self::getLicenceState3(),
            [
                'OperatingCentres' => UpdateVariationCompletion::STATUS_REQUIRES_ATTENTION,
                'Undertakings' => UpdateVariationCompletion::STATUS_UPDATED,
                'Discs' =>  UpdateVariationCompletion::STATUS_UNCHANGED,
            ],
            [
                'OperatingCentres' => UpdateVariationCompletion::STATUS_REQUIRES_ATTENTION,
                'Undertakings' => UpdateVariationCompletion::STATUS_REQUIRES_ATTENTION,
                'Discs' =>  UpdateVariationCompletion::STATUS_REQUIRES_ATTENTION,
            ],
            'N',
            []
        ];
        yield 'Changed Operating Centres 4' => [
            'operatingCentres',
            static fn () => self::getApplicationState4(),
            static fn () => self::getLicenceState4(),
            [
                'OperatingCentres' => UpdateVariationCompletion::STATUS_REQUIRES_ATTENTION,
                'Undertakings' => UpdateVariationCompletion::STATUS_UPDATED,
            ],
            [
                'OperatingCentres' => UpdateVariationCompletion::STATUS_REQUIRES_ATTENTION,
                'Undertakings' => UpdateVariationCompletion::STATUS_REQUIRES_ATTENTION,
                'Vehicles' => UpdateVariationCompletion::STATUS_UNCHANGED,
            ],
            'N',
            []
        ];
        yield 'Unchanged Operating Centres' => [
            'operatingCentres',
            static fn () => self::getApplicationState2(),
            static fn () => self::getLicenceState2(),
            [
                'OperatingCentres' => UpdateVariationCompletion::STATUS_UPDATED,
                'Undertakings' => UpdateVariationCompletion::STATUS_UPDATED
            ],
            [
                'OperatingCentres' => UpdateVariationCompletion::STATUS_REQUIRES_ATTENTION,
                'Undertakings' => UpdateVariationCompletion::STATUS_UPDATED
            ],
            'Y',
            []
        ];
        yield 'Unchanged Operating Centres - hasActuallyUpdatedOperatingCentres' => [
            'operatingCentres',
            static fn () => self::getApplicationState2(),
            static fn () => self::getLicenceState1(),
            [
                'OperatingCentres' => UpdateVariationCompletion::STATUS_UNCHANGED,
            ],
            [
                'OperatingCentres' => UpdateVariationCompletion::STATUS_REQUIRES_ATTENTION,
            ],
            'N',
            []
        ];
        yield 'Goods - totAuthVehicles has dropped below the number of vehicles added' => [
            'operatingCentres',
            static fn () => self::getApplicationState2()->updateTotAuthHgvVehicles(0),
            static fn () => self::getLicenceState1(),
            [
                'OperatingCentres' => UpdateVariationCompletion::STATUS_UPDATED,
                'Vehicles' => UpdateVariationCompletion::STATUS_UNCHANGED,
            ],
            [
                'OperatingCentres' => UpdateVariationCompletion::STATUS_REQUIRES_ATTENTION,
                'Vehicles' => UpdateVariationCompletion::STATUS_REQUIRES_ATTENTION,
            ],
            'Y',
            []
        ];
        yield 'Changed Financial History' => [
            'financialHistory',
            static fn () => self::getApplicationState1(),
            static fn () => self::getLicenceState1(),
            [
                'FinancialHistory' => UpdateVariationCompletion::STATUS_UNCHANGED,
                'Undertakings' => UpdateVariationCompletion::STATUS_UPDATED
            ],
            [
                'FinancialHistory' => UpdateVariationCompletion::STATUS_UPDATED,
                'Undertakings' => UpdateVariationCompletion::STATUS_REQUIRES_ATTENTION
            ],
            'N',
            []
        ];
        yield 'Unchanged Financial History' => [
            'financialHistory',
            static fn () => self::getApplicationState2(),
            static fn () => self::getLicenceState2(),
            [
                'FinancialHistory' => UpdateVariationCompletion::STATUS_UPDATED,
                'Undertakings' => UpdateVariationCompletion::STATUS_UPDATED
            ],
            [
                'FinancialHistory' => UpdateVariationCompletion::STATUS_UNCHANGED,
                'Undertakings' => UpdateVariationCompletion::STATUS_UPDATED
            ],
            'Y',
            []
        ];
        yield 'Changed Convictions Penalties 1' => [
            'convictionsPenalties',
            static fn () => self::getApplicationState1(),
            static fn () => self::getLicenceState1(),
            [
                'ConvictionsPenalties' => UpdateVariationCompletion::STATUS_UNCHANGED,
                'Undertakings' => UpdateVariationCompletion::STATUS_UPDATED
            ],
            [
                'ConvictionsPenalties' => UpdateVariationCompletion::STATUS_UPDATED,
                'Undertakings' => UpdateVariationCompletion::STATUS_REQUIRES_ATTENTION
            ],
            'N',
            []
        ];
        yield 'Changed Convictions Penalties 2' => [
            'convictionsPenalties',
            static fn () => self::getApplicationState2(),
            static fn () => self::getLicenceState1(),
            [
                'ConvictionsPenalties' => UpdateVariationCompletion::STATUS_UNCHANGED,
                'Undertakings' => UpdateVariationCompletion::STATUS_UPDATED
            ],
            [
                'ConvictionsPenalties' => UpdateVariationCompletion::STATUS_UPDATED,
                'Undertakings' => UpdateVariationCompletion::STATUS_REQUIRES_ATTENTION
            ],
            'N',
            []
        ];
        yield 'Unchanged Convictions Penalties' => [
            'convictionsPenalties',
            static fn () => self::getApplicationState3(),
            static fn () => self::getLicenceState2(),
            [
                'ConvictionsPenalties' => UpdateVariationCompletion::STATUS_UPDATED,
                'Undertakings' => UpdateVariationCompletion::STATUS_UPDATED
            ],
            [
                'ConvictionsPenalties' => UpdateVariationCompletion::STATUS_UNCHANGED,
                'Undertakings' => UpdateVariationCompletion::STATUS_UPDATED
            ],
            'N',
            []
        ];
        yield 'Licence Upgrade' => [
            'typeOfLicence',
            static fn () => self::getApplicationState1(),
            static fn () => self::getLicenceState3(),
            [
                'TypeOfLicence' => UpdateVariationCompletion::STATUS_UNCHANGED,
                'Undertakings' => UpdateVariationCompletion::STATUS_UPDATED,
                'Addresses' => UpdateVariationCompletion::STATUS_UNCHANGED,
                'TransportManagers' => UpdateVariationCompletion::STATUS_UNCHANGED,
                'FinancialHistory' => UpdateVariationCompletion::STATUS_UNCHANGED,
                'FinancialEvidence' => UpdateVariationCompletion::STATUS_UNCHANGED,
                'ConvictionsPenalties' => UpdateVariationCompletion::STATUS_UNCHANGED,
            ],
            [
                'TypeOfLicence' => UpdateVariationCompletion::STATUS_UPDATED,
                'Undertakings' => UpdateVariationCompletion::STATUS_REQUIRES_ATTENTION,
                'Addresses' => UpdateVariationCompletion::STATUS_REQUIRES_ATTENTION,
                'TransportManagers' => UpdateVariationCompletion::STATUS_REQUIRES_ATTENTION,
                'FinancialHistory' => UpdateVariationCompletion::STATUS_REQUIRES_ATTENTION,
                'FinancialEvidence' => UpdateVariationCompletion::STATUS_REQUIRES_ATTENTION,
                'ConvictionsPenalties' => UpdateVariationCompletion::STATUS_REQUIRES_ATTENTION
            ],
            'N',
            []
        ];
        yield 'Declarations Internal unchanged' => [
            'declarationsInternal',
            static fn () => self::getApplicationState3(),
            static fn () => self::getLicenceState2(),
            [
                'DeclarationsInternal' => UpdateVariationCompletion::STATUS_UNCHANGED,
            ],
            [
                'DeclarationsInternal' => UpdateVariationCompletion::STATUS_UNCHANGED,
            ],
            0,
            []
        ];
        yield 'Declarations Internal authSignature set' => [
            'declarationsInternal',
            static fn () => self::getApplicationState5(),
            static fn () => self::getLicenceState2(),
            [
                'DeclarationsInternal' => UpdateVariationCompletion::STATUS_UNCHANGED,
            ],
            [
                'DeclarationsInternal' => UpdateVariationCompletion::STATUS_UPDATED,
            ],
            1,
            []
        ];
        yield 'Financial Evidence upload later is unchanged' => [
            'financialEvidence',
            static fn () => self::getApplicationState1()->setFinancialEvidenceUploaded('2'),
            static fn () => self::getLicenceState1(),
            [
                'FinancialEvidence' => UpdateVariationCompletion::STATUS_UPDATED,
                'Undertakings' => UpdateVariationCompletion::STATUS_UPDATED,
            ],
            [
                'FinancialEvidence' => UpdateVariationCompletion::STATUS_UNCHANGED,
                'Undertakings' => UpdateVariationCompletion::STATUS_UPDATED,
            ],
            'Y',
            [],
        ];
        yield 'PSV Documentary Evidence Small upload later is unchanged' => [
            'psvDocumentaryEvidenceSmall',
            static fn () => self::getApplicationState1()->setSmallVehicleEvidenceUploaded('2'),
            static fn () => self::getLicenceState1(),
            [
                'PsvDocumentaryEvidenceSmall' => UpdateVariationCompletion::STATUS_UPDATED,
            ],
            [
                'PsvDocumentaryEvidenceSmall' => UpdateVariationCompletion::STATUS_UNCHANGED,
            ],
            'Y',
            [],
        ];
        yield 'PSV Documentary Evidence Large upload later is unchanged' => [
            'psvDocumentaryEvidenceLarge',
            static fn () => self::getApplicationState1()->setOccupationEvidenceUploaded('2'),
            static fn () => self::getLicenceState1(),
            [
                'PsvDocumentaryEvidenceLarge' => UpdateVariationCompletion::STATUS_UPDATED,
            ],
            [
                'PsvDocumentaryEvidenceLarge' => UpdateVariationCompletion::STATUS_UNCHANGED,
            ],
            'Y',
            [],
        ];
    }

    #[\PHPUnit\Framework\Attributes\Depends('handleCommandIsCallable')]
    #[\PHPUnit\Framework\Attributes\DataProvider('handleCommandProvider')]
    public function testHandleCommand(
        mixed $section,
        \Closure $createApplication,
        \Closure $createLicence,
        array $previousStatuses = [],
        array $expectedStatuses = [],
        mixed $expectedDeclarationConfirmation = '',
        array $commandData = []
    ): void {
        /** @var ApplicationEntity $application */
        $application = $createApplication();
        /** @var LicenceEntity $licence */
        $licence = $createLicence();

        $this->setUpLegacy();
        $data = [
            'id' => 111,
            'section' => $section,
            'data' => $commandData
        ];
        $command = Cmd::create($data);

        /** @var ApplicationCompletionEntity $ac */
        $ac = $this->getConfiguredCompletion($previousStatuses);

        $application->setLicence($licence);
        $application->setApplicationCompletion($ac);

        $this->financialStandingHelper->shouldReceive('getRequiredFinance')
            ->with($application)
            ->andReturn(2000);
        $this->financialStandingHelper->shouldReceive('getRequiredFinance')
            ->with($application, false)
            ->andReturn(1950);

        $totals = AllOf::allOf(
            IsArrayContainingKeyValuePair::hasKeyValuePair('noOfOperatingCentres', 0),
            IsArrayContainingKeyValuePair::hasKeyValuePair('minTrailerAuth', 0),
            IsArrayContainingKeyValuePair::hasKeyValuePair('maxTrailerAuth', 0)
        );

        if ($section === 'operatingCentres') {
            if ($application->isPsv()) {
                $this->updateHelper
                    ->shouldReceive('validatePsv')
                    ->with($application, m::type(UpdateOperatingCentresCmd::class))
                    ->once()
                    ->andReturnNull()
                    ->getMock();

                $this->vocHelper
                    ->shouldReceive('getListDataForApplication')
                    ->with($application)
                    ->once()
                    ->andReturn([]);
            } else {
                $this->updateHelper
                    ->shouldReceive('validateTotalAuthTrailers')
                    ->with($application, m::type(UpdateOperatingCentresCmd::class), $totals)
                    ->once()
                    ->andReturnNull()
                    ->getMock();

                $this->vocHelper
                    ->shouldReceive('getListDataForApplication')
                    ->with($application)
                    ->once()
                    ->andReturn([]);
            }
            $this->updateHelper
                ->shouldReceive('validateTotalAuthHgvVehicles')
                ->with($application, m::type(UpdateOperatingCentresCmd::class), $totals)
                ->once()
                ->andReturnNull()
                ->shouldReceive('validateTotalAuthLgvVehicles')
                ->with($application, m::type(UpdateOperatingCentresCmd::class))
                ->once()
                ->andReturnNull()
                ->shouldReceive('getMessages')->withNoArgs()
                ->andReturn(['foo'])
                ->once();
        }

        $this->repoMap['Application']->shouldReceive('fetchUsingId')
            ->once()
            ->with($command)
            ->andReturn($application)
            ->shouldReceive('save')
            ->once()
            ->with($application)
            ->andReturnNull();

        $result = $this->sut->handleCommand($command);

        $expected = [
            'id' => [],
            'messages' => [
                'Updated variation completion status'
            ]
        ];

        $this->assertSame($expected, $result->toArray());
        $this->assertExpectedStatuses($expectedStatuses, $ac);
        if ($section !== 'declarationsInternal') {
            $this->assertSame($expectedDeclarationConfirmation, $application->getDeclarationConfirmation());
        } else {
            $this->assertEquals($expectedDeclarationConfirmation, $application->getAuthSignature());
        }
    }

    #[\PHPUnit\Framework\Attributes\Depends('handleCommandIsCallable')]
    #[\PHPUnit\Framework\Attributes\Test]
    public function handleCommandMarksOperatingCentresSectionAsRequiringAttentionIfVehicleAuthorizationsAreNotValid(): void
    {
        // Setup
        $this->overrideUpdateHelperWithMock();
        $this->setUpSut();
        $application = ApplicationBuilder::variationForLicence(LicenceBuilder::aLicence())
            ->withCompletionShowingUpdatedOperatingCentres()
            ->build();
        $this->injectEntities($application);
        $this->updateHelper()->expects('getMessages')->withNoArgs()->andReturn(static::VALIDATION_MESSAGES);
        $this->applyStandardFinancialStandingHelperExpectations($application);

        $command = Cmd::create([
            static::ID_PROPERTY => $application->getId(),
            static::SECTION_PROPERTY => 'operating_centres',
        ]);

        // Execute
        $this->sut->handleCommand($command);

        // Assert
        $this->assertSame(ApplicationCompletion::STATUS_VARIATION_REQUIRES_ATTENTION, $application->getApplicationCompletion()->getOperatingCentresStatus());
    }

    #[\PHPUnit\Framework\Attributes\Depends('handleCommandMarksOperatingCentresSectionAsRequiringAttentionIfVehicleAuthorizationsAreNotValid')]
    #[\PHPUnit\Framework\Attributes\Test]
    public function handleCommandDoesNotMarkOperatingCentresSectionAsRequiringAttentionIfVehicleAuthorizationsAreValid(): void
    {
        // Setup
        $this->overrideUpdateHelperWithMock();
        $this->setUpSut();
        $application = ApplicationBuilder::variationForLicence(LicenceBuilder::aLicence())->withCompletionShowingUpdatedOperatingCentres()->build();
        $this->injectEntities($application);
        $this->updateHelper()->expects('getMessages')->withNoArgs()->andReturn(static::NO_VALIDATION_MESSAGES);
        $this->applyStandardFinancialStandingHelperExpectations($application);

        // Execute
        $this->sut->handleCommand($this->commandToUpdateOperatingCentresSectionForApplication($application));

        // Assert
        $this->assertNotSame(Application::VARIATION_STATUS_REQUIRES_ATTENTION, $application->getApplicationCompletion()->getOperatingCentresStatus());
    }

    #[\PHPUnit\Framework\Attributes\Depends('handleCommandIsCallable')]
    #[\PHPUnit\Framework\Attributes\Test]
    public function handleCommandValidatesTotAuthHgvVehiclesForPsvLicences(): void
    {
        // Setup
        $this->overrideUpdateHelperWithMock();
        $this->setUpSut();
        $application = ApplicationBuilder::variationForLicence(LicenceBuilder::aPsvLicence())->withCompletionShowingUpdatedOperatingCentres()->build();
        $application->updateTotAuthHgvVehicles($expectedVehicles = static::A_NUMBER_OF_VEHICLES);
        $this->injectEntities($application);

        // Expect
        $this->updateHelper()->expects('validateTotalAuthHgvVehicles')->withArgs(function (ApplicationEntity $arg1, UpdateOperatingCentresCmd $arg2, array $arg3) use ($expectedVehicles) {
            $this->assertInstanceOf(UpdateOperatingCentres::class, $arg2);
            $this->assertSame($expectedVehicles, $arg2->getTotAuthHgvVehicles());
            return true;
        })->andReturnNull();

        $this->applyStandardFinancialStandingHelperExpectations($application);

        // Execute
        $this->sut->handleCommand($this->commandToUpdateOperatingCentresSectionForApplication($application));
    }

    #[\PHPUnit\Framework\Attributes\Depends('handleCommandValidatesTotAuthHgvVehiclesForPsvLicences')]
    #[\PHPUnit\Framework\Attributes\DataProvider('operatingCentreVehicleAuthorisationConstraintsDataProvider')]
    #[\PHPUnit\Framework\Attributes\Test]
    public function handleCommandValidatesTotAuthHgvVehiclesForPsvLicencesAgainstCorrectOperatingCentreConstraints(array $operatingCentresVehicleCapacities, array $expectedVehicleConstraints): void
    {
        // Setup
        $this->overrideUpdateHelperWithMock();
        $this->setUpSut();
        $application = ApplicationBuilder::variationForLicence(LicenceBuilder::aPsvLicence(), static::AN_ID)
            ->withCompletionShowingUpdatedOperatingCentres()
            ->withOperatingCentresWithCapacitiesFor($operatingCentresVehicleCapacities)
            ->build();

        $deletedOperatingCentre = ApplicationOperatingCentreBuilder::forApplication($application, 100)
            ->withAction(ApplicationOperatingCentre::ACTION_DELETE)
            ->withVehicleCapacity(100)
            ->build();
        $application->addOperatingCentres($deletedOperatingCentre);

        $this->injectEntities($application, ...$application->getOperatingCentres());

        // Expect
        $this->updateHelper()->expects('validateTotalAuthHgvVehicles')->withArgs(function (ApplicationEntity $arg1, UpdateOperatingCentresCmd $arg2, array $arg3) use ($expectedVehicleConstraints) {
            $this->assertIsArray($arg3);
            foreach ($expectedVehicleConstraints as $key => $expectedTotal) {
                $this->assertSame(
                    $expectedTotal,
                    $actualTotal = $arg3[$key] ?? null,
                    sprintf('Failed to assert the value for "%s" total (%s) matched the expected value (%s)', $key, $actualTotal, $expectedTotal)
                );
            }
            return true;
        })->andReturnNull();

        $this->applyStandardFinancialStandingHelperExpectations($application);

        // Execute
        $this->sut->handleCommand($this->commandToUpdateOperatingCentresSectionForApplication($application));
    }

    #[\PHPUnit\Framework\Attributes\Depends('handleCommandIsCallable')]
    #[\PHPUnit\Framework\Attributes\Test]
    public function handleCommandValidatesHgvsForGoodsVehicleLicences(): void
    {
        // Setup
        $this->overrideUpdateHelperWithMock();
        $this->setUpSut();
        $application = ApplicationBuilder::variationForLicence(LicenceBuilder::aGoodsLicence())->withCompletionShowingUpdatedOperatingCentres()->build();
        $application->updateTotAuthHgvVehicles($expectedVehicles = static::A_NUMBER_OF_VEHICLES);
        $this->injectEntities($application);

        // Expect
        $this->updateHelper()->expects('validateTotalAuthHgvVehicles')->withArgs(function (ApplicationEntity $arg1, UpdateOperatingCentresCmd $arg2, array $arg3) use ($expectedVehicles) {
            $this->assertInstanceOf(UpdateOperatingCentres::class, $arg2);
            $this->assertSame($expectedVehicles, $arg2->getTotAuthHgvVehicles());
            return true;
        })->andReturnNull();

        $this->applyStandardFinancialStandingHelperExpectations($application);

        // Execute
        $this->sut->handleCommand($this->commandToUpdateOperatingCentresSectionForApplication($application));
    }

    #[\PHPUnit\Framework\Attributes\Depends('handleCommandValidatesHgvsForGoodsVehicleLicences')]
    #[\PHPUnit\Framework\Attributes\DataProvider('operatingCentreVehicleAuthorisationConstraintsDataProvider')]
    #[\PHPUnit\Framework\Attributes\Test]
    public function handleCommandValidatesTotAuthHgvVehiclesForGoodsVehicleLicencesAgainstCorrectOperatingCentreConstraints(array $operatingCentresVehicleCapacities, array $expectedVehicleConstraints): void
    {
        // Setup
        $this->overrideUpdateHelperWithMock();
        $this->setUpSut();
        $application = ApplicationBuilder::variationForLicence(LicenceBuilder::aGoodsLicence(), static::AN_ID)
            ->withCompletionShowingUpdatedOperatingCentres()
            ->withOperatingCentresWithCapacitiesFor($operatingCentresVehicleCapacities)
            ->build();

        $deletedOperatingCentre = ApplicationOperatingCentreBuilder::forApplication($application, 100)
            ->withAction(ApplicationOperatingCentre::ACTION_DELETE)
            ->withVehicleCapacity(100)
            ->build();
        $application->addOperatingCentres($deletedOperatingCentre);

        $this->injectEntities($application, ...$application->getOperatingCentres());

        // Expect
        $this->updateHelper()->expects('validateTotalAuthHgvVehicles')->withArgs(function (ApplicationEntity $arg1, UpdateOperatingCentresCmd $arg2, array $arg3) use ($expectedVehicleConstraints) {
            $this->assertIsArray($arg3);
            foreach ($expectedVehicleConstraints as $key => $expectedTotal) {
                $this->assertSame(
                    $expectedTotal,
                    $actualTotal = $arg3[$key] ?? null,
                    sprintf('Failed to assert the value for "%s" total (%s) matched the expected value (%s)', $key, $actualTotal, $expectedTotal)
                );
            }
            return true;
        })->andReturnNull();

        $this->applyStandardFinancialStandingHelperExpectations($application);

        // Execute
        $this->sut->handleCommand($this->commandToUpdateOperatingCentresSectionForApplication($application));
    }

    private function applyStandardFinancialStandingHelperExpectations(mixed $application): void
    {
        $this->financialStandingHelperService()->expects('getRequiredFinance')
            ->with($application)
            ->andReturn(2000);
        $this->financialStandingHelperService()->expects('getRequiredFinance')
            ->with($application, false)
            ->andReturn(2000);
    }

    #[\PHPUnit\Framework\Attributes\Depends('handleCommandIsCallable')]
    public function testMarksFinancialEvidenceSectionAsRequiringAttentionIfApplicationAmountExceedsLicenceAmount(): void
    {
        // Setup
        $this->overrideUpdateHelperWithMock();
        $this->setUpSut();
        $application = ApplicationBuilder::variationForLicence(LicenceBuilder::aLicence())
            ->withCompletionShowingUpdatedOperatingCentres()
            ->build();
        $this->injectEntities($application);
        $this->updateHelper()->expects('getMessages')->withNoArgs()->andReturn(static::VALIDATION_MESSAGES);
        $this->financialStandingHelperService()->expects('getRequiredFinance')
            ->with($application)
            ->andReturn(2001);
        $this->financialStandingHelperService()->expects('getRequiredFinance')
            ->with($application, false)
            ->andReturn(2000);
        $command = Cmd::create([
            static::ID_PROPERTY => $application->getId(),
            static::SECTION_PROPERTY => 'operating_centres',
        ]);

        // Execute
        $this->sut->handleCommand($command);

        // Assert
        $this->assertSame(
            ApplicationCompletion::STATUS_VARIATION_REQUIRES_ATTENTION,
            $application->getApplicationCompletion()->getFinancialEvidenceStatus()
        );
    }

    #[\PHPUnit\Framework\Attributes\Depends('handleCommandIsCallable')]
    #[\PHPUnit\Framework\Attributes\DataProvider('dpMarksFinancialEvidenceSectionAsRequiringAttentionIfApplicationAmountDoesntExceedLicenceAmount')]
    public function testMarksFinancialEvidenceSectionAsRequiringAttentionIfApplicationAmountDoesntExceedLicenceAmount(
        mixed $applicationRequiredFinance
    ): void {
        // Setup
        $this->overrideUpdateHelperWithMock();
        $this->setUpSut();
        $application = ApplicationBuilder::variationForLicence(LicenceBuilder::aLicence())
            ->withCompletionShowingUpdatedOperatingCentres()
            ->build();
        $this->injectEntities($application);
        $this->updateHelper()->expects('getMessages')->withNoArgs()->andReturn(static::VALIDATION_MESSAGES);
        $this->financialStandingHelperService()->expects('getRequiredFinance')
            ->with($application)
            ->andReturn($applicationRequiredFinance);
        $this->financialStandingHelperService()->expects('getRequiredFinance')
            ->with($application, false)
            ->andReturn(2000);
        $command = Cmd::create([
            static::ID_PROPERTY => $application->getId(),
            static::SECTION_PROPERTY => 'operating_centres',
        ]);

        // Execute
        $this->sut->handleCommand($command);

        // Assert
        $this->assertSame(
            ApplicationCompletion::STATUS_NOT_STARTED,
            $application->getApplicationCompletion()->getFinancialEvidenceStatus()
        );
    }

    public static function dpMarksFinancialEvidenceSectionAsRequiringAttentionIfApplicationAmountDoesntExceedLicenceAmount(): \Iterator
    {
        yield [2000];
        yield [1999];
    }

    #[\Override]
    public function setUp(): void
    {
        $this->setUpServiceManager();
    }

    protected function setUpDefaultServices(ServiceManager $serviceManager): void
    {
        $this->setUpAbstractCommandHandlerServices();
        $this->authService();
        $this->applicationOperatingCentreRepository();
        $this->licenceOperatingCentreRepository();
        $this->userRepository();
        $this->updateHelper();
        $this->applicationRepository();
        $this->variationOperatingCentreHelper();
        $this->financialStandingHelperService();
    }

    private function setUpSut(): void
    {
        $this->sut = new UpdateVariationCompletion();

        if ($this->serviceManager()) {
            $this->sut->__invoke($this->serviceManager(), UpdateVariationCompletion::class);
        }
    }

    /**
     * @return m\MockInterface|UpdateOperatingCentreHelper
     */
    private function updateHelper(): mixed
    {
        $sm = $this->serviceManager();
        if (! $sm->has('UpdateOperatingCentreHelper')) {
            $instance = new UpdateOperatingCentreHelper();
            $instance->__invoke($sm, null);
            $sm->setService('UpdateOperatingCentreHelper', $instance);
        }
        return $sm->get('UpdateOperatingCentreHelper');
    }

    private function overrideUpdateHelperWithMock(): void
    {
        $instance = $this->setUpMockService(UpdateOperatingCentreHelper::class);
        $instance->expects('getMessages')->andReturn([])->byDefault();
        $this->serviceManager()->setService('UpdateOperatingCentreHelper', $instance);
    }

    /**
     * @return FinancialStandingHelperService
     */
    private function financialStandingHelperService(): FinancialStandingHelperService
    {
        $sm = $this->serviceManager();
        if (!$sm->has('FinancialStandingHelperService')) {
            $instance = m::mock(FinancialStandingHelperService::class);
            $sm->setService('FinancialStandingHelperService', $instance);
        }
        return $sm->get('FinancialStandingHelperService');
    }

    /**
     * @return VariationOperatingCentreHelper
     */
    private function variationOperatingCentreHelper(): VariationOperatingCentreHelper
    {
        $sm = $this->serviceManager();
        if (! $sm->has('VariationOperatingCentreHelper')) {
            $instance = new VariationOperatingCentreHelper();
            $instance->__invoke($sm, null);
            $sm->setService('VariationOperatingCentreHelper', $instance);
        }
        return $sm->get('VariationOperatingCentreHelper');
    }

    /**
     * @return m\MockInterface|AuthorizationService
     */
    private function authService(): m\MockInterface
    {
        $sm = $this->serviceManager();
        if (! $sm->has(AuthorizationService::class)) {
            $instance = $this->setUpMockService(AuthorizationService::class);
            $sm->setService(AuthorizationService::class, $instance);
        }
        return $sm->get(AuthorizationService::class);
    }

    /**
     * @return Cmd
     */
    private function commandToUpdateOperatingCentresSectionForApplication(Application $application): Cmd
    {
        return Cmd::create([
            static::ID_PROPERTY => $application->getId(),
            static::SECTION_PROPERTY => 'operating_centres',
        ]);
    }

    public function setUpLegacy(): void
    {
        $this->updateHelper = $this->setUpMockService(UpdateOperatingCentreHelper::class);
        $this->vocHelper = m::mock(VariationOperatingCentreHelper::class);
        $this->financialStandingHelper = m::mock(FinancialStandingHelperService::class);

        $this->mockedSmServices = [
            AuthorizationService::class => m::mock(AuthorizationService::class),
            'UpdateOperatingCentreHelper' => $this->updateHelper,
            'VariationOperatingCentreHelper' => $this->vocHelper,
            'FinancialStandingHelperService' => $this->financialStandingHelper,
        ];

        $this->setUpSut();
        $this->mockRepo('Application', ApplicationRepository::class);
        $this->mockedSmServices[AuthorizationService::class]
            ->shouldReceive('isGranted')
            ->with(Permission::INTERNAL_USER, null)
            ->andReturn(false);

        parent::setUp();
    }

    #[\Override]
    protected function initReferences(): void
    {
        $this->refData = [
            LicenceEntity::LICENCE_CATEGORY_PSV,
            LicenceEntity::LICENCE_CATEGORY_GOODS_VEHICLE,
            LicenceEntity::LICENCE_TYPE_STANDARD_NATIONAL,
            LicenceEntity::LICENCE_TYPE_STANDARD_INTERNATIONAL,
            LicenceEntity::LICENCE_TYPE_RESTRICTED,
            RefData::APP_VEHICLE_TYPE_HGV,
            RefData::APP_VEHICLE_TYPE_MIXED,
            RefData::APP_VEHICLE_TYPE_LGV
        ];

        parent::initReferences();
    }

    private function assertExpectedStatuses(array $expectedStatuses, ApplicationCompletionEntity $ac): void
    {
        foreach ($expectedStatuses as $property => $status) {
            $this->assertSame($status, $ac->{'get' . $property . 'Status'}());
        }
    }

    private function getConfiguredCompletion(array $statuses = []): mixed
    {
        /** @var ApplicationCompletionEntity $ac */
        $ac = m::mock(ApplicationCompletionEntity::class)->makePartial();

        foreach ($statuses as $property => $status) {
            $ac->{'set' . $property . 'Status'}($status);
        }

        return $ac;
    }

    /**
     * @return LicenceEntity
     */
    private static function newLicence(): m\MockInterface
    {
        return m::mock(LicenceEntity::class)->makePartial();
    }

    /**
     * @return ApplicationEntity
     */
    private static function newApplication(): mixed
    {
        /** @var ApplicationEntity $application */
        $application = m::mock(ApplicationEntity::class)->makePartial();
        $application->setIsVariation(true);

        return $application;
    }

    private static function getApplicationState1(int $activeVehiclesCount = 3): mixed
    {
        $application = self::newApplication();

        $application->setGoodsOrPsv(self::refData(LicenceEntity::LICENCE_CATEGORY_GOODS_VEHICLE));
        $application->setLicenceType(self::refData(LicenceEntity::LICENCE_TYPE_STANDARD_NATIONAL));
        $application->setVehicleType(self::refData(RefData::APP_VEHICLE_TYPE_HGV));
        $application->setDeclarationConfirmation('Y');

        $tmCollection = new ArrayCollection();
        $tmCollection->add(['foo' => 'bar']);
        $application->setTransportManagers($tmCollection);

        $vehicleCollection = new ArrayCollection();
        $vehicleCollection->add(['foo' => 'bar']);
        $application->setLicenceVehicles($vehicleCollection);

        $conditionsCollection = new ArrayCollection();
        $conditionsCollection->add(['foo' => 'bar']);
        $application->setConditionUndertakings($conditionsCollection);

        $ocCollection = new ArrayCollection();
        $ocCollection->add(['foo' => 'bar']);
        $application->setOperatingCentres($ocCollection);

        $application->setPsvOperateSmallVhl('Y');

        $application->setBankrupt('Y');

        $application->setConvictionsConfirmation('Y');

        $aop = new ArrayCollection();
        $aop->add('foo');
        $application->setApplicationOrganisationPersons($aop);

        $activeVehicles = m::mock(ArrayCollection::class);
        $application->shouldReceive('getActiveVehicles')->withNoArgs()->zeroOrMoreTimes()->andReturn($activeVehicles);
        $activeVehicles->shouldReceive('count')->withNoArgs()->andReturn($activeVehiclesCount);
        $application->updateTotAuthHgvVehicles(10);

        return $application;
    }

    private static function getApplicationState2(mixed $vehicleType = RefData::APP_VEHICLE_TYPE_MIXED): mixed
    {
        $application = self::newApplication();

        $application->setGoodsOrPsv(self::refData(LicenceEntity::LICENCE_CATEGORY_GOODS_VEHICLE));
        $application->setLicenceType(self::refData(LicenceEntity::LICENCE_TYPE_STANDARD_INTERNATIONAL));
        $application->setVehicleType(self::refData($vehicleType));
        $application->setDeclarationConfirmation('Y');

        $tmCollection = new ArrayCollection();
        $application->setTransportManagers($tmCollection);

        $vehicleCollection = new ArrayCollection();
        $application->setLicenceVehicles($vehicleCollection);

        $conditionsCollection = new ArrayCollection();
        $application->setConditionUndertakings($conditionsCollection);

        $ocCollection = new ArrayCollection();
        $application->setOperatingCentres($ocCollection);

        $application->updateTotAuthHgvVehicles(10);

        $application->setConvictionsConfirmation(0);
        $application->setPrevConviction('Y');

        return $application;
    }

    private static function getApplicationState3(): mixed
    {
        $application = self::newApplication();

        $application->setDeclarationConfirmation('N');

        $application->setConvictionsConfirmation(0);

        return $application;
    }

    private static function getApplicationState4(): mixed
    {
        $application = self::newApplication();

        $application->setGoodsOrPsv(self::refData(LicenceEntity::LICENCE_CATEGORY_PSV));
        $application->setLicenceType(self::refData(LicenceEntity::LICENCE_TYPE_STANDARD_INTERNATIONAL));
        $application->setDeclarationConfirmation('Y');

        $vehicleCollection = new ArrayCollection();
        $application->setLicenceVehicles($vehicleCollection);

        $ocCollection = new ArrayCollection();
        $application->setOperatingCentres($ocCollection);

        $application->updateTotAuthHgvVehicles(2);

        return $application;
    }
    private static function getApplicationState5(): mixed
    {
        $application = self::newApplication();

        $application->setAuthSignature(true);

        return $application;
    }

    private static function getApplicationState6(mixed $action = null): mixed
    {
        $application = self::newApplication();

        $application->setGoodsOrPsv(self::refData(LicenceEntity::LICENCE_CATEGORY_GOODS_VEHICLE));
        $application->setLicenceType(self::refData(LicenceEntity::LICENCE_TYPE_STANDARD_NATIONAL));

        $aop = new ArrayCollection();

        if (isset($action)) {
            $aop1 = m::mock()
                ->expects('getAction')->withNoArgs()
                ->andReturn($action)
                ->getMock();
            $aop->add($aop1);
        }

        $application->setApplicationOrganisationPersons($aop);

        return $application;
    }

    private static function getLicenceState1(): mixed
    {
        $licence = self::newLicence();

        $licence->setLicenceType(self::refData(LicenceEntity::LICENCE_TYPE_STANDARD_NATIONAL));

        $vehicleCollection = new ArrayCollection();
        $vehicleCollection->add(['removalDate' => null]);
        $licence->setLicenceVehicles($vehicleCollection);

        $licence->updateTotAuthHgvVehicles(5);

        $licence->shouldReceive('getPsvDiscsNotCeasedCount')->withNoArgs()->andReturn(6);
        $activeCommunityLicences = m::mock(Collection::class);
        $licence
            ->shouldReceive('getActiveCommunityLicences')
            ->withNoArgs()
            ->zeroOrMoreTimes()
            ->andReturn($activeCommunityLicences);
        $activeCommunityLicences->shouldReceive('count')->withNoArgs()->andReturn(6);

        $organisation = m::mock(Organisation::class);
        $licence->shouldReceive('getOrganisation')->withNoArgs()->zeroOrMoreTimes()->andReturn($organisation);
        $type = m::mock();
        $organisation->shouldReceive('getType')->withNoArgs()->zeroOrMoreTimes()->andReturn($type);
        $type->shouldReceive('getId')->withNoArgs()->andReturn('bar');

        return $licence;
    }

    private static function getLicenceStateWithRemovedVehicle(): mixed
    {
        $licence = self::getLicenceState1();

        $activeVehicle = new LicenceVehicle($licence, new Vehicle());
        $removedVehicle = new LicenceVehicle($licence, new Vehicle());
        $removedVehicle->setRemovalDate('2026-01-02T03:04:05+0000');

        $licence->setLicenceVehicles(new ArrayCollection([$removedVehicle, $activeVehicle]));
        $licence->updateTotAuthHgvVehicles(1);

        return $licence;
    }

    private static function getLicenceState2(mixed $vehicleType = RefData::APP_VEHICLE_TYPE_MIXED): mixed
    {
        $licence = self::newLicence();

        $licence->setLicenceType(self::refData(LicenceEntity::LICENCE_TYPE_STANDARD_INTERNATIONAL));
        $licence->setVehicleType(self::refData($vehicleType));

        $vehicleCollection = new ArrayCollection();
        $licence->setLicenceVehicles($vehicleCollection);

        $licence->updateTotAuthHgvVehicles(10);

        return $licence;
    }

    private static function getLicenceState3(): mixed
    {
        $licence = self::newLicence();

        $licence->setLicenceType(self::refData(LicenceEntity::LICENCE_TYPE_RESTRICTED));

        $vehicleCollection = new ArrayCollection();
        $licence->setLicenceVehicles($vehicleCollection);

        $psvDiscsCollection = new ArrayCollection();
        $psvDiscsCollection->add(['foo' => 'bar', 'ceasedDate' => null]);
        $psvDiscsCollection->add(['foo' => 'bar', 'ceasedDate' => null]);
        $psvDiscsCollection->add(['foo' => 'bar', 'ceasedDate' => null]);
        $licence->setPsvDiscs($psvDiscsCollection);

        $activeCommunityLicences = m::mock(Collection::class);
        $licence
            ->shouldReceive('getActiveCommunityLicences')
            ->withNoArgs()
            ->zeroOrMoreTimes()
            ->andReturn($activeCommunityLicences);
        $activeCommunityLicences->shouldReceive('count')->withNoArgs()->andReturn(6);

        return $licence;
    }

    private static function getLicenceState4(): mixed
    {
        $licence = self::newLicence();

        $licence->setLicenceType(self::refData(LicenceEntity::LICENCE_TYPE_RESTRICTED));

        $vehicleCollection = new ArrayCollection();
        $licence->setLicenceVehicles($vehicleCollection);

        $psvDiscsCollection = new ArrayCollection();
        $psvDiscsCollection->add(['foo' => 'bar', 'ceasedDate' => null]);
        $licence->setPsvDiscs($psvDiscsCollection);

        $licence->updateTotAuthHgvVehicles(3);

        $activeCommunityLicences = m::mock(Collection::class);
        $licence->expects('getActiveCommunityLicences')->withNoArgs()->andReturn($activeCommunityLicences);
        $activeCommunityLicences->expects('count')->withNoArgs()->andReturn(6);

        return $licence;
    }
}
