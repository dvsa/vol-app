<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Entity\Application;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Criteria;
use Doctrine\Common\Collections\Order;
use Dvsa\Olcs\Api\Domain\Exception\ValidationException;
use Dvsa\Olcs\Api\Domain\Util\DateTime\DateTime;
use Dvsa\Olcs\Api\Entity as Entities;
use Dvsa\Olcs\Api\Entity\Application\Application as Entity;
use Dvsa\Olcs\Api\Entity\Application\ApplicationCompletion;
use Dvsa\Olcs\Api\Entity\Application\ApplicationOperatingCentre;
use Dvsa\Olcs\Api\Entity\Application\S4;
use Dvsa\Olcs\Api\Entity\ContactDetails\Address;
use Dvsa\Olcs\Api\Entity\Licence\Licence;
use Dvsa\Olcs\Api\Entity\Licence\LicenceVehicle;
use Dvsa\Olcs\Api\Entity\Fee\Fee as FeeEntity;
use Dvsa\Olcs\Api\Entity\OperatingCentre\OperatingCentre;
use Dvsa\Olcs\Api\Entity\Organisation\Organisation;
use Dvsa\Olcs\Api\Entity\System\RefData;
use Dvsa\Olcs\Api\Entity\Tm\TransportManagerApplication;
use Dvsa\Olcs\Api\Entity\TrafficArea\TrafficArea;
use Dvsa\OlcsTest\Api\Entity\Abstracts\EntityTester;
use Dvsa\Olcs\Api\Entity\Publication\PublicationSection as PublicationSectionEntity;
use Dvsa\Olcs\Api\Entity\Application\ApplicationOrganisationPerson;
use Mockery as m;
use Dvsa\OlcsTest\Api\Entity\Traits\TotAuthVehiclesTraitTestCase;
use RuntimeException;

#[\PHPUnit\Framework\Attributes\CoversClass(\Dvsa\Olcs\Api\Entity\Application\Application::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\Dvsa\Olcs\Api\Entity\Application\AbstractApplication::class)]
final class ApplicationEntityTest extends EntityTester
{
    use TotAuthVehiclesTraitTestCase;

    protected const int A_NUMBER_OF_VEHICLES = 2;

    /**
     * @var Entity|null
     */
    protected $sut;

    /**
     * Define the entity to test
     *
     * @var string
     */
    protected $entityClass = Entity::class;

    /**
     * @var Entity
     */
    protected $entity;

    public function testSetGet(): void
    {
        /** @var Entity $sut */
        $sut = $this->instantiate(Entity::class);

        $sut->setPublicationNo('unit_PubNo');
        $this->assertEquals('unit_PubNo', $sut->getPublicationNo());

        $sut->setOooDate('unit_OooDate');
        $this->assertEquals('unit_OooDate', $sut->getOooDate());

        $sut->setOorDate('unit_OorDate');
        $this->assertEquals('unit_OorDate', $sut->getOorDate());

        $sut->setIsOpposed('unit_IsOpposed');
        $this->assertEquals('unit_IsOpposed', $sut->getIsOpposed());

        $sut->setPublishedDate('unit_PublDate');
        $this->assertEquals('unit_PublDate', $sut->getPublishedDate());
    }

    public function testUpdateDigitalSignature(): void
    {
        $signatureType = m::mock(RefData::class);
        $signature = m::mock(Entities\DigitalSignature::class);

        $sut = m::mock(Entity::class)->makePartial();
        $sut->updateDigitalSignature($signatureType, $signature);
        $this->assertEquals($signatureType, $sut->getSignatureType());
        $this->assertEquals($signature, $sut->getDigitalSignature());
    }

    public function testUpdateTypeOfLicenceTrue(): void
    {
        $niFlag = 'unit_niFlag';
        $gop = 'unit_goodsOrPsv';
        $licType = 'unit_licType';
        $vehType = 'unit_vehType';
        $lgvDecCon = 'unit_lgvDec';

        /** @var Entity $sut */
        $sut = m::mock(Entity::class)->makePartial();
        $sut->shouldReceive('validateTol')
            ->once()
            ->with($niFlag, $gop, $licType, $vehType, $lgvDecCon)
            ->andReturnTrue();

        $this->assertTrue($sut->updateTypeOfLicence($niFlag, $gop, $licType, $vehType, $lgvDecCon));

        $this->assertEquals($niFlag, $sut->getNiFlag());
        $this->assertEquals($gop, $sut->getGoodsOrPsv());
        $this->assertEquals($licType, $sut->getLicenceType());
        $this->assertEquals($vehType, $sut->getVehicleType());
        $this->assertEquals($lgvDecCon, $sut->getLgvDeclarationConfirmation());
    }

    public function testUpdateTypeOfLicenceNull(): void
    {
        $niFlag = 'unit_niFlag';
        $gop = 'unit_goodsOrPsv';
        $licType = 'unit_licType';
        $vehType = 'unit_vehType';
        $lgvDecCon = 'unit_lgvDec';

        /** @var Entity $sut */
        $sut = m::mock(Entity::class)->makePartial();
        $sut->shouldReceive('validateTol')
            ->once()
            ->with($niFlag, $gop, $licType, $vehType, $lgvDecCon)
            ->andReturnFalse();

        $this->assertNull($sut->updateTypeOfLicence($niFlag, $gop, $licType, $vehType, $lgvDecCon));

        $this->assertNull($sut->getNiFlag());
        $this->assertNull($sut->getGoodsOrPsv());
        $this->assertNull($sut->getLicenceType());
        $this->assertNull($sut->getVehicleType());
        $this->assertEquals(0, $sut->getLgvDeclarationConfirmation());
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpUpdateTypeOfLicenceFromMixed')]
    public function testUpdateTypeOfLicenceFromMixed(mixed $vehType, mixed $expectTotAuthLgvVehicles, mixed $expectTotAuthHgvVehicles, mixed $expectTotAuthTrailers): void
    {
        $niFlag = 'unit_niFlag';
        $gop = 'unit_goodsOrPsv';
        $licType = 'unit_licType';
        $lgvDecCon = 'unit_lgvDec';

        /** @var Entity $sut */
        $sut = m::mock(Entity::class)->makePartial();
        $sut->shouldReceive('validateTol')
            ->once()
            ->with($niFlag, $gop, $licType, $vehType, $lgvDecCon)
            ->andReturnTrue();
        $sut->setVehicleType(RefData::APP_VEHICLE_TYPE_MIXED);
        $sut->updateTotAuthLgvVehicles(3);
        $sut->updateTotAuthHgvVehicles(10);
        $sut->setTotAuthTrailers(5);

        $this->assertTrue($sut->updateTypeOfLicence($niFlag, $gop, $licType, $vehType, $lgvDecCon));

        $this->assertEquals($vehType, $sut->getVehicleType());
        $this->assertEquals($expectTotAuthLgvVehicles, $sut->getTotAuthLgvVehicles());
        $this->assertEquals($expectTotAuthHgvVehicles, $sut->getTotAuthHgvVehicles());
        $this->assertEquals($expectTotAuthTrailers, $sut->getTotAuthTrailers());
    }

    public static function dpUpdateTypeOfLicenceFromMixed(): \Iterator
    {
        yield [
            'vehType' => RefData::APP_VEHICLE_TYPE_HGV,
            'expectTotAuthLgvVehicles' => null,
            'expectTotAuthHgvVehicles' => 10,
            'expectTotAuthTrailers' => 5,
        ];
        yield [
            'vehType' => RefData::APP_VEHICLE_TYPE_PSV,
            'expectTotAuthLgvVehicles' => null,
            'expectTotAuthHgvVehicles' => 10,
            'expectTotAuthTrailers' => null,
        ];
        yield [
            'vehType' => RefData::APP_VEHICLE_TYPE_LGV,
            'expectTotAuthLgvVehicles' => 3,
            'expectTotAuthHgvVehicles' => null,
            'expectTotAuthTrailers' => null,
        ];
        yield [
            'vehType' => RefData::APP_VEHICLE_TYPE_MIXED,
            'expectTotAuthLgvVehicles' => 3,
            'expectTotAuthHgvVehicles' => 10,
            'expectTotAuthTrailers' => 5,
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpUpdateTypeOfLicenceFromLgvOnly')]
    public function testUpdateTypeOfLicenceFromLgvOnly(mixed $vehType, mixed $expectTotAuthLgvVehicles): void
    {
        $niFlag = 'unit_niFlag';
        $gop = 'unit_goodsOrPsv';
        $licType = 'unit_licType';
        $lgvDecCon = 'unit_lgvDec';

        /** @var Entity $sut */
        $sut = m::mock(Entity::class)->makePartial();
        $sut->shouldReceive('validateTol')
            ->once()
            ->with($niFlag, $gop, $licType, $vehType, $lgvDecCon)
            ->andReturnTrue();
        $sut->setVehicleType(RefData::APP_VEHICLE_TYPE_LGV);
        $sut->updateTotAuthLgvVehicles(10);

        $this->assertTrue($sut->updateTypeOfLicence($niFlag, $gop, $licType, $vehType, $lgvDecCon));

        $this->assertEquals($vehType, $sut->getVehicleType());
        $this->assertEquals($expectTotAuthLgvVehicles, $sut->getTotAuthLgvVehicles());
    }

    public static function dpUpdateTypeOfLicenceFromLgvOnly(): \Iterator
    {
        yield [
            'vehType' => RefData::APP_VEHICLE_TYPE_HGV,
            'expectTotAuthLgvVehicles' => null,
        ];
        yield [
            'vehType' => RefData::APP_VEHICLE_TYPE_PSV,
            'expectTotAuthLgvVehicles' => null,
        ];
        yield [
            'vehType' => RefData::APP_VEHICLE_TYPE_LGV,
            'expectTotAuthLgvVehicles' => 10,
        ];
        yield [
            'vehType' => RefData::APP_VEHICLE_TYPE_MIXED,
            'expectTotAuthLgvVehicles' => 10,
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpUpdateTypeOfLicenceFromHgvOnly')]
    public function testUpdateTypeOfLicenceFromHgvOnly(mixed $vehType, mixed $expectTotAuthHgvVehicles, mixed $expectTotAuthTrailers): void
    {
        $niFlag = 'unit_niFlag';
        $gop = 'unit_goodsOrPsv';
        $licType = 'unit_licType';
        $lgvDecCon = 'unit_lgvDec';

        /** @var Entity $sut */
        $sut = m::mock(Entity::class)->makePartial();
        $sut->shouldReceive('validateTol')
            ->once()
            ->with($niFlag, $gop, $licType, $vehType, $lgvDecCon)
            ->andReturnTrue();
        $sut->setVehicleType(RefData::APP_VEHICLE_TYPE_HGV);
        $sut->updateTotAuthHgvVehicles(10);
        $sut->setTotAuthTrailers(5);

        $this->assertTrue($sut->updateTypeOfLicence($niFlag, $gop, $licType, $vehType, $lgvDecCon));

        $this->assertEquals($vehType, $sut->getVehicleType());
        $this->assertEquals($expectTotAuthHgvVehicles, $sut->getTotAuthHgvVehicles());
        $this->assertEquals($expectTotAuthTrailers, $sut->getTotAuthTrailers());
    }

    public static function dpUpdateTypeOfLicenceFromHgvOnly(): \Iterator
    {
        yield [
            'vehType' => RefData::APP_VEHICLE_TYPE_HGV,
            'expectTotAuthHgvVehicles' => 10,
            'expectTotAuthTrailers' => 5,
        ];
        yield [
            'vehType' => RefData::APP_VEHICLE_TYPE_PSV,
            'expectTotAuthHgvVehicles' => 10,
            'expectTotAuthTrailers' => null,
        ];
        yield [
            'vehType' => RefData::APP_VEHICLE_TYPE_LGV,
            'expectTotAuthHgvVehicles' => null,
            'expectTotAuthTrailers' => null,
        ];
        yield [
            'vehType' => RefData::APP_VEHICLE_TYPE_MIXED,
            'expectTotAuthHgvVehicles' => 10,
            'expectTotAuthTrailers' => 5,
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpUpdateTypeOfLicenceFromPsv')]
    public function testUpdateTypeOfLicenceFromPsv(mixed $vehType, mixed $expectTotAuthHgvVehicles): void
    {
        $niFlag = 'unit_niFlag';
        $gop = 'unit_goodsOrPsv';
        $licType = 'unit_licType';
        $lgvDecCon = 'unit_lgvDec';

        /** @var Entity $sut */
        $sut = m::mock(Entity::class)->makePartial();
        $sut->shouldReceive('validateTol')
            ->once()
            ->with($niFlag, $gop, $licType, $vehType, $lgvDecCon)
            ->andReturnTrue();
        $sut->setVehicleType(RefData::APP_VEHICLE_TYPE_PSV);
        $sut->updateTotAuthHgvVehicles(10);

        $this->assertTrue($sut->updateTypeOfLicence($niFlag, $gop, $licType, $vehType, $lgvDecCon));

        $this->assertEquals($vehType, $sut->getVehicleType());
        $this->assertEquals($expectTotAuthHgvVehicles, $sut->getTotAuthHgvVehicles());
    }

    public static function dpUpdateTypeOfLicenceFromPsv(): \Iterator
    {
        yield [
            'vehType' => RefData::APP_VEHICLE_TYPE_HGV,
            'expectTotAuthHgvVehicles' => 10,
        ];
        yield [
            'vehType' => RefData::APP_VEHICLE_TYPE_PSV,
            'expectTotAuthHgvVehicles' => 10,
        ];
        yield [
            'vehType' => RefData::APP_VEHICLE_TYPE_LGV,
            'expectTotAuthHgvVehicles' => null,
        ];
        yield [
            'vehType' => RefData::APP_VEHICLE_TYPE_MIXED,
            'expectTotAuthHgvVehicles' => 10,
        ];
    }

    public function testIsValidTolReturnValue(): void
    {
        $niFlag = 'unit_niFlag';
        $gop = 'unit_goodsOrPsv';
        $licType = 'unit_licType';
        $vehType = 'unit_vehType';
        $lgvDecCon = 'unit_lgvDec';

        /** @var Entity $sut */
        $sut = m::mock(Entity::class)->makePartial()
            ->shouldReceive('validateTol')
            ->once()
            ->with($niFlag, $gop, $licType, $vehType, $lgvDecCon)
            ->andReturn('EXPECTED')
            ->getMock();

        $this->assertEquals('EXPECTED', $sut->isValidTol($niFlag, $gop, $licType, $vehType, $lgvDecCon));
    }

    public function testIsValidTolReturnNull(): void
    {
        /** @var Entity $sut */
        $sut = m::mock(Entity::class)->makePartial()
            ->expects('validateTol')->with('A', 'B', 'C', 'D', 'E')
            ->andThrowExceptions([new ValidationException([])])
            ->getMock();

        $this->assertFalse($sut->isValidTol('A', 'B', 'C', 'D', 'E'));
    }

    public static function dataProviderTestHasUpgrade(): \Iterator
    {
        yield [false, null, null];
        yield [false, Licence::LICENCE_TYPE_RESTRICTED, null];
        yield [false, null, Licence::LICENCE_TYPE_RESTRICTED];
        yield [false, Licence::LICENCE_TYPE_RESTRICTED, Licence::LICENCE_TYPE_RESTRICTED];
        yield [false, Licence::LICENCE_TYPE_STANDARD_NATIONAL, Licence::LICENCE_TYPE_STANDARD_INTERNATIONAL];
        yield [false, Licence::LICENCE_TYPE_STANDARD_NATIONAL, Licence::LICENCE_TYPE_SPECIAL_RESTRICTED];
        yield [false, Licence::LICENCE_TYPE_STANDARD_INTERNATIONAL, Licence::LICENCE_TYPE_SPECIAL_RESTRICTED];
        yield [true, Licence::LICENCE_TYPE_STANDARD_NATIONAL, Licence::LICENCE_TYPE_RESTRICTED];
        yield [true, Licence::LICENCE_TYPE_STANDARD_INTERNATIONAL, Licence::LICENCE_TYPE_RESTRICTED];
        yield [true, Licence::LICENCE_TYPE_STANDARD_INTERNATIONAL, Licence::LICENCE_TYPE_STANDARD_NATIONAL];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dataProviderTestHasUpgrade')]
    public function testHasUpgrade(mixed $expected, mixed $applicationLicenceTypeId, mixed $licenceTypeId): void
    {
        $sut = m::mock(Entity::class)->makePartial();

        $mockApplicationLicenceType = m::mock();
        $sut->shouldReceive('getLicenceType')->with()->twice()->andReturn($mockApplicationLicenceType);
        $mockApplicationLicenceType->shouldReceive('getId')->with()->once()->andReturn($applicationLicenceTypeId);

        $mockLicence = m::mock();
        $sut->shouldReceive('getLicence')->with()->twice()->andReturn($mockLicence);
        $mockLicenceType = m::mock();
        $mockLicence->shouldReceive('getLicenceType')->with()->twice()->andReturn($mockLicenceType);
        $mockLicenceType->shouldReceive('getId')->with()->once()->andReturn($licenceTypeId);

        $this->assertSame($expected, $sut->hasUpgrade());
    }

    public function testHasUpgradeWithoutLicenceType(): void
    {
        $sut = m::mock(Entity::class)->makePartial();

        $sut->expects('getLicenceType')->with()->andReturn(null);

        $mockLicence = m::mock();
        $sut->expects('getLicence')->with()->andReturn($mockLicence);
        $mockLicence->expects('getLicenceType')->with()->andReturn(null);

        $this->assertFalse($sut->hasUpgrade());
    }

    public static function dpHasAuthTrailersIncrease(): \Iterator
    {
        yield [false, null, null];
        yield [false, null, 23];
        yield [true, 1, null];
        yield [false, 12, 22];
        yield [false, 4, 4];
        yield [true, 12, 11];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpHasAuthTrailersIncrease')]
    public function testHasAuthTrailersIncrease(mixed $expected, mixed $applicationCount, mixed $licenceCount): void
    {
        $sut = m::mock(Entity::class)->makePartial();

        $sut->expects('getTotAuthTrailers')->with()->andReturn($applicationCount);

        $mockLicence = m::mock();
        $sut->expects('getLicence')->with()->andReturn($mockLicence);
        $mockLicence->expects('getTotAuthTrailers')->with()->andReturn($licenceCount);

        $this->assertSame($expected, $sut->hasAuthTrailersIncrease());
    }

    public static function dataProviderTestHasNewOperatingCentre(): \Iterator
    {
        yield [false, ['D', 'D', 'D']];
        yield [false, ['D', 'U', 'D']];
        yield [false, ['U', 'U', 'U']];
        yield [true, ['D', 'A', 'D']];
        yield [true, ['A', 'U', 'U']];
        yield [true, ['A', 'A', 'A']];
    }

    #[\PHPUnit\Framework\Attributes\Group('applicationEntity')]
    public function testGetApplicationDocuments(): void
    {
        $category = new Entities\System\Category();
        $subCategory = new Entities\System\SubCategory();
        $otherSubCategory = new Entities\System\SubCategory();
        $operatingCentre = new OperatingCentre();

        $keptDocument = new Entities\Doc\Document('kept');
        $keptDocument->setCategory($category);
        $keptDocument->setSubCategory($subCategory);
        $keptDocument->setOperatingCentre($operatingCentre);

        $otherSubCategoryDocument = new Entities\Doc\Document('other-sub-category');
        $otherSubCategoryDocument->setCategory($category);
        $otherSubCategoryDocument->setSubCategory($otherSubCategory);
        $otherSubCategoryDocument->setOperatingCentre($operatingCentre);

        $otherCategoryDocument = new Entities\Doc\Document('other-category');
        $otherCategoryDocument->setCategory(new Entities\System\Category());
        $otherCategoryDocument->setSubCategory($subCategory);
        $otherCategoryDocument->setOperatingCentre($operatingCentre);

        $otherOperatingCentreDocument = new Entities\Doc\Document('other-operating-centre');
        $otherOperatingCentreDocument->setCategory($category);
        $otherOperatingCentreDocument->setSubCategory($subCategory);
        $otherOperatingCentreDocument->setOperatingCentre(new OperatingCentre());

        $this->entity->setDocuments(
            new ArrayCollection([$otherCategoryDocument, $keptDocument, $otherSubCategoryDocument, $otherOperatingCentreDocument])
        );

        $this->assertSame(
            [$keptDocument],
            $this->entity->getApplicationDocuments($category, $subCategory, $operatingCentre)->getValues()
        );
    }

    public function testGetApplicationOperatingCentreById(): void
    {
        $aoc1 = new ApplicationOperatingCentre($this->entity, new OperatingCentre());
        $aoc1->setId(7);

        $aoc2 = new ApplicationOperatingCentre($this->entity, new OperatingCentre());
        $aoc2->setId(8);

        $this->entity->setOperatingCentres(new ArrayCollection([$aoc2, $aoc1]));

        $this->assertSame($aoc1, $this->entity->getApplicationOperatingCentreById(7));
    }

    #[\PHPUnit\Framework\Attributes\Group('pins-current-behaviour')]
    public function testGetApplicationOperatingCentreByIdFindsNothingForNumericStringId(): void
    {
        $aoc1 = new ApplicationOperatingCentre($this->entity, new OperatingCentre());
        $aoc1->setId(7);

        $aoc2 = new ApplicationOperatingCentre($this->entity, new OperatingCentre());
        $aoc2->setId(8);

        $this->entity->setOperatingCentres(new ArrayCollection([$aoc2, $aoc1]));

        $this->assertFalse($this->entity->getApplicationOperatingCentreById('7'));
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpTestUpdateFinancialHistory')]
    public function testUpdateFinancialHistory(
        mixed $bankrupt,
        mixed $liquidation,
        mixed $receivership,
        mixed $administration,
        mixed $disqualified,
        mixed $insolvencyDetails,
        mixed $insolvencyConfirmation,
        mixed $expect
    ): void {
        $this->entity->updateFinancialHistory(
            $bankrupt,
            $liquidation,
            $receivership,
            $administration,
            $disqualified,
            $insolvencyDetails,
            $insolvencyConfirmation
        );

        $this->assertEquals($this->entity->getBankrupt(), $bankrupt);
        $this->assertEquals($this->entity->getLiquidation(), $liquidation);
        $this->assertEquals($this->entity->getReceivership(), $receivership);
        $this->assertEquals($this->entity->getAdministration(), $administration);
        $this->assertEquals($this->entity->getDisqualified(), $disqualified);
        $this->assertEquals($this->entity->getInsolvencyDetails(), $insolvencyDetails);
        $this->assertEquals($this->entity->getInsolvencyConfirmation(), $expect['insolvencyConfirmation']);
    }

    public static function dpTestUpdateFinancialHistory(): \Iterator
    {
        yield [
            'bankrupt' => 'N',
            'liquidation' => 'N',
            'receivership' => 'N',
            'administration' => 'N',
            'disqualified' => 'N',
            'insolvencyDetails' => '',
            'insolvencyConfirmation' => false,
            'expect' => [
                'insolvencyConfirmation' => null,
            ],
        ];
        yield [
            'bankrupt' => 'Y',
            'liquidation' => 'N',
            'receivership' => 'N',
            'administration' => 'N',
            'disqualified' => 'N',
            'insolvencyDetails' => str_repeat('X', 200),
            'insolvencyConfirmation' => 1,
            'expect' => [
                'insolvencyConfirmation' => 'Y',
            ],
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpTestUpdatePsvVehicleSize')]
    public function testUpdatePsvVehicleSizeWhenPreviouslyNull(string $size, ?string $psvOperateSmallVhl, bool $isVariation): void
    {
        $newVehicleSize = m::mock(RefData::class);
        $newVehicleSize->expects('getId')->withNoArgs()->andReturn($size);

        $applicationCompletion = m::mock(ApplicationCompletion::class);
        $applicationCompletion->expects('clearVehiclesSizeSectionsForApplication')->never();
        $this->entity->setApplicationCompletion($applicationCompletion);
        $this->entity->setIsVariation($isVariation);

        $this->entity->updatePsvVehicleSize($newVehicleSize);

        $this->assertEquals($newVehicleSize, $this->entity->getPsvWhichVehicleSizes());
        $this->assertEquals($psvOperateSmallVhl, $this->entity->getPsvOperateSmallVhl());
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpTestUpdatePsvVehicleSize')]
    public function testUpdatePsvVehicleSizeWithNoChange(string $size, ?string $psvOperateSmallVhl, bool $isVariation): void
    {
        $oldVehicleSize = m::mock(RefData::class);
        $oldVehicleSize->expects('getId')->withNoArgs()->andReturn($size);

        $applicationCompletion = m::mock(ApplicationCompletion::class);
        $applicationCompletion->expects('clearVehiclesSizeSectionsForApplication')->never();
        $this->entity->setApplicationCompletion($applicationCompletion);
        $this->entity->setIsVariation($isVariation);

        //set the fields that we later will modify
        $this->entity->setPsvWhichVehicleSizes($oldVehicleSize);
        $this->entity->setPsvOperateSmallVhl(null);

        $newVehicleSize = m::mock(RefData::class);
        $newVehicleSize->expects('getId')->withNoArgs()->andReturn($size);

        $this->entity->updatePsvVehicleSize($newVehicleSize);

        $this->assertEquals($newVehicleSize, $this->entity->getPsvWhichVehicleSizes());
        $this->assertEquals($psvOperateSmallVhl, $this->entity->getPsvOperateSmallVhl());
    }

    /**
     * Tests fields are cleared when the vehicle size is changed
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('dpTestUpdatePsvVehicleSize')]
    public function testUpdatePsvVehicleSizeWithChange(string $size, ?string $psvOperateSmallVhl, bool $isVariation): void
    {
        $oldVehicleSize = m::mock(RefData::class);
        $oldVehicleSize->expects('getId')->withNoArgs()->andReturn('id to be changed');

        $applicationCompletion = m::mock(ApplicationCompletion::class);
        $applicationCompletion->expects('clearVehiclesSizeSectionsForApplication')->times($isVariation ? 0 : 1)->withNoArgs()->andReturnSelf();
        $this->entity->setApplicationCompletion($applicationCompletion);
        $this->entity->setIsVariation($isVariation);

        //set the fields that we later will modify
        $this->entity->setPsvWhichVehicleSizes($oldVehicleSize);
        $this->entity->setPsvOperateSmallVhl(null);
        $this->entity->setPsvOccupationRecordsConfirmation('Y');
        $this->entity->setPsvIncomeRecordsConfirmation('Y');
        $this->entity->setPsvSmallVhlNotes('notes');
        $this->entity->setPsvTotalVehicleSmall(10);
        $this->entity->setPsvTotalVehicleLarge(11);
        $this->entity->setPsvNoSmallVhlConfirmation('Y');
        $this->entity->setPsvSmallVhlConfirmation('Y');
        $this->entity->setPsvOnlyLimousinesConfirmation('Y');
        $this->entity->setPsvNoLimousineConfirmation('Y');
        $this->entity->setPsvLimousines('Y');
        $this->entity->setSmallVehicleEvidenceUploaded(Entity::FINANCIAL_EVIDENCE_UPLOADED);
        $this->entity->setOccupationEvidenceUploaded(Entity::FINANCIAL_EVIDENCE_UPLOAD_LATER);

        $newVehicleSize = m::mock(RefData::class);
        $newVehicleSize->expects('getId')->withNoArgs()->andReturn($size);

        $this->entity->updatePsvVehicleSize($newVehicleSize);

        $this->assertEquals($newVehicleSize, $this->entity->getPsvWhichVehicleSizes());
        $this->assertEquals($psvOperateSmallVhl, $this->entity->getPsvOperateSmallVhl());
        $this->assertNull($this->entity->getPsvOccupationRecordsConfirmation());
        $this->assertNull($this->entity->getPsvIncomeRecordsConfirmation());
        $this->assertNull($this->entity->getPsvSmallVhlNotes());
        $this->assertNull($this->entity->getPsvTotalVehicleSmall());
        $this->assertNull($this->entity->getPsvTotalVehicleLarge());
        $this->assertNull($this->entity->getPsvNoSmallVhlConfirmation());
        $this->assertNull($this->entity->getPsvSmallVhlConfirmation());
        $this->assertNull($this->entity->getPsvOnlyLimousinesConfirmation());
        $this->assertNull($this->entity->getPsvNoLimousineConfirmation());
        $this->assertNull($this->entity->getPsvLimousines());
        $this->assertNull($this->entity->getSmallVehicleEvidenceUploaded());
        $this->assertNull($this->entity->getOccupationEvidenceUploaded());
    }

    public static function dpTestUpdatePsvVehicleSize(): \Iterator
    {
        yield 'small variation' => [
            Entity::PSV_VEHICLE_SIZE_SMALL,
            'Y',
            true,
        ];
        yield 'large variation' => [
            Entity::PSV_VEHICLE_SIZE_MEDIUM_LARGE,
            'N',
            true,
        ];
        yield 'both variation' => [
            Entity::PSV_VEHICLE_SIZE_BOTH,
            null,
            true,
        ];
        yield 'small new app' => [
            Entity::PSV_VEHICLE_SIZE_SMALL,
            'Y',
            false,
        ];
        yield 'large new app' => [
            Entity::PSV_VEHICLE_SIZE_MEDIUM_LARGE,
            'N',
            false,
        ];
        yield 'both new app' => [
            Entity::PSV_VEHICLE_SIZE_BOTH,
            null,
            false,
        ];
    }

    public function testUpdatePsvNoveltyVehicles(): void
    {
        $usingLimousines = 'Y';
        $psvNoLimousineConfirmation = 'N';
        $psvOnlyLimousineConfirmation = 'Y';

        $this->entity->updatePsvNoveltyVehicles(
            $usingLimousines,
            $psvNoLimousineConfirmation,
            $psvOnlyLimousineConfirmation
        );

        $this->assertEquals($usingLimousines, $this->entity->getPsvLimousines());
        $this->assertEquals($psvNoLimousineConfirmation, $this->entity->getPsvNoLimousineConfirmation());
        $this->assertEquals($psvOnlyLimousineConfirmation, $this->entity->getPsvOnlyLimousinesConfirmation());
    }

    public function testUpdateWrittenEvidence(): void
    {
        $psvSmallVhlNotes = 'notes';
        $psvTotalVehicleSmall = 10;
        $psvTotalVehicleLarge = 11;

        $this->entity->updateWrittenEvidence(
            $psvSmallVhlNotes,
            $psvTotalVehicleSmall,
            $psvTotalVehicleLarge
        );

        $this->assertEquals($psvSmallVhlNotes, $this->entity->getPsvSmallVhlNotes());
        $this->assertEquals($psvTotalVehicleSmall, $this->entity->getPsvTotalVehicleSmall());
        $this->assertEquals($psvTotalVehicleLarge, $this->entity->getPsvTotalVehicleLarge());
    }

    public function testUpdateMainOccupationUndertakings(): void
    {
        $psvOccupationRecordsConfirmation = 'Y';
        $psvIncomeRecordsConfirmation = 'N'; //wouldn't happen in reality but allows differentiation for this test

        $this->entity->updateMainOccupationUndertakings(
            $psvOccupationRecordsConfirmation,
            $psvIncomeRecordsConfirmation
        );

        $this->assertEquals($psvOccupationRecordsConfirmation, $this->entity->getPsvOccupationRecordsConfirmation());
        $this->assertEquals($psvIncomeRecordsConfirmation, $this->entity->getPsvIncomeRecordsConfirmation());
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpTestIsMainOccupationUndertakingsSectionCompleted')]
    public function testIsMainOccupationUndertakingsSectionCompleted(
        bool $isCompleted,
        ?string $psvOccupationRecordsConfirmation,
        ?string $psvIncomeRecordsConfirmation
    ): void {
        $this->entity->setPsvOccupationRecordsConfirmation($psvOccupationRecordsConfirmation);
        $this->entity->setPsvIncomeRecordsConfirmation($psvIncomeRecordsConfirmation);
        $this->assertEquals($isCompleted, $this->entity->isSectionCompleted('PsvMainOccupationUndertakings'));
    }

    public static function dpTestIsMainOccupationUndertakingsSectionCompleted(): \Iterator
    {
        yield 'both fields null' => [
            false,
            null,
            null,
        ];
        yield 'missing occupation record' => [
            false,
            null,
            'Y',
        ];
        yield 'missing income record' => [
            false,
            'Y',
            null,
        ];
        yield 'both fields present' => [
            true,
            'Y',
            'Y',
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpTestIsWrittenEvidenceSectionCompleted')]
    public function testIsWrittenEvidenceSectionCompleted(
        bool $isCompleted,
        ?string $psvSmallVhlNotes,
        ?int $psvTotalVehicleSmall,
        ?int $psvTotalVehicleLarge
    ): void {
        $this->entity->setPsvSmallVhlNotes($psvSmallVhlNotes);
        $this->entity->setPsvTotalVehicleSmall($psvTotalVehicleSmall);
        $this->entity->setPsvTotalVehicleLarge($psvTotalVehicleLarge);
        $this->assertEquals($isCompleted, $this->entity->isSectionCompleted('PsvSmallPartWritten'));
    }

    public static function dpTestIsWrittenEvidenceSectionCompleted(): \Iterator
    {
        yield 'all fields null' => [
            false,
            null,
            null,
            null,
        ];
        yield 'notes field missing' => [
            false,
            null,
            10,
            20,
        ];
        yield 'small vehicles missing' => [
            false,
            'notes',
            null,
            20,
        ];
        yield 'large vehicles missing' => [
            false,
            'notes',
            10,
            null,
        ];
        yield 'all fields present' => [
            true,
            'notes',
            10,
            20,
        ];
    }

    public function testIsNoveltyVehiclesSectionCompletedWithEmptyLimoField(): void
    {
        $this->entity->setPsvLimousines(null);
        $this->assertFalse($this->entity->isSectionCompleted('PsvOperateNovelty'));
    }

    public function testIsNoveltyVehiclesSectionCompletedUsingLimosSmallVehicles(): void
    {
        $vehicleSize = m::mock(RefData::class);
        $vehicleSize->expects('getId')->withNoArgs()->andReturn(Entity::PSV_VEHICLE_SIZE_SMALL);

        $this->entity->setPsvWhichVehicleSizes($vehicleSize);
        $this->entity->setPsvLimousines('Y');

        $this->assertTrue($this->entity->isSectionCompleted('PsvOperateNovelty'));
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpTestIsNoveltyVehiclesSectionCompletedUsingLimosNotSmallVehicles')]
    public function testIsNoveltyVehiclesSectionCompletedUsingLimosNotSmallVehicles(
        bool $isCompleted,
        string $size,
        ?string $psvNoLimousineConfirmation,
        ?string $psvOnlyLimousineConfirmation
    ): void {
        $vehicleSize = m::mock(RefData::class);
        $vehicleSize->expects('getId')->withNoArgs()->andReturn($size);

        $this->entity->setPsvWhichVehicleSizes($vehicleSize);
        $this->entity->setPsvLimousines('Y');
        $this->entity->setPsvNoLimousineConfirmation($psvNoLimousineConfirmation);
        $this->entity->setPsvOnlyLimousinesConfirmation($psvOnlyLimousineConfirmation);

        $this->assertEquals($isCompleted, $this->entity->isSectionCompleted('PsvOperateNovelty'));
    }

    public static function dpTestIsNoveltyVehiclesSectionCompletedUsingLimosNotSmallVehicles(): \Iterator
    {
        yield 'both with no confirmation' => [
            false,
            Entity::PSV_VEHICLE_SIZE_BOTH,
            null,
            null,
        ];
        yield 'large with no confirmation' => [
            false,
            Entity::PSV_VEHICLE_SIZE_MEDIUM_LARGE,
            null,
            null,
        ];
        yield 'both with incorrect confirmation' => [
            false,
            Entity::PSV_VEHICLE_SIZE_BOTH,
            'Y',
            null,
        ];
        yield 'large with incorrect confirmation' => [
            false,
            Entity::PSV_VEHICLE_SIZE_MEDIUM_LARGE,
            'Y',
            null,
        ];
        yield 'both with correct confirmation' => [
            true,
            Entity::PSV_VEHICLE_SIZE_BOTH,
            null,
            'Y',
        ];
        yield 'large with correct confirmation' => [
            true,
            Entity::PSV_VEHICLE_SIZE_MEDIUM_LARGE,
            null,
            'Y',
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpTestIsNoveltyVehiclesSectionCompletedNotUsingLimos')]
    public function testIsNoveltyVehiclesSectionCompletedNotUsingLimos(
        bool $isCompleted,
        ?string $psvNoLimousineConfirmation,
        ?string $psvOnlyLimousineConfirmation
    ): void {
        $this->entity->setPsvLimousines('N');
        $this->entity->setPsvNoLimousineConfirmation($psvNoLimousineConfirmation);
        $this->entity->setPsvOnlyLimousinesConfirmation($psvOnlyLimousineConfirmation);
        $this->assertEquals($isCompleted, $this->entity->isSectionCompleted('PsvOperateNovelty'));
    }

    public static function dpTestIsNoveltyVehiclesSectionCompletedNotUsingLimos(): \Iterator
    {
        yield 'no confirmation' => [
            false,
            null,
            null,
        ];
        yield 'with wrong confirmation' => [
            false,
            null,
            'Y',
        ];
        yield 'with correct confirmation' => [
            true,
            'Y',
            null,
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpTestPsvEvidenceSectionsCompleted')]
    public function testPsvEvidenceSectionsCompleted(mixed $isCompleted, mixed $value): void
    {
        $this->entity->setSmallVehicleEvidenceUploaded($value);
        $this->entity->setOccupationEvidenceUploaded($value);
        $this->assertEquals($isCompleted, $this->entity->isSectionCompleted('PsvDocumentaryEvidenceSmall'));
        $this->assertEquals($isCompleted, $this->entity->isSectionCompleted('PsvDocumentaryEvidenceLarge'));
    }

    public static function dpTestPsvEvidenceSectionsCompleted(): \Iterator
    {
        yield 'field is null' => [
            false,
            null,
        ];
        yield 'uploaded' => [
            true,
            Entity::FINANCIAL_EVIDENCE_UPLOADED,
        ];
        yield 'upload later' => [
            false,
            Entity::FINANCIAL_EVIDENCE_UPLOAD_LATER,
        ];
        yield 'upload later as string' => [
            false,
            '2',
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpTestKnowledgeExperienceSectionCompleted')]
    public function testKnowledgeExperienceSectionCompleted(
        bool $isCompleted,
        mixed $evidenceUploaded,
        ?string $olat
    ): void {
        $this->entity->setKnowledgeExperienceEvidenceUploaded($evidenceUploaded);
        $this->entity->setKnowledgeExperienceOlat($olat);

        $this->assertEquals(
            $isCompleted,
            $this->entity->isSectionCompleted('KnowledgeExperience')
        );
    }

    public static function dpTestKnowledgeExperienceSectionCompleted(): \Iterator
    {
        yield 'nothing selected' => [
            false,
            null,
            null,
        ];

        yield 'upload now' => [
            true,
            Entity::FINANCIAL_EVIDENCE_UPLOADED,
            'N',
        ];

        yield 'upload later' => [
            false,
            Entity::FINANCIAL_EVIDENCE_UPLOAD_LATER,
            'N',
        ];

        yield 'olat selected' => [
            true,
            null,
            'Y',
        ];

        yield 'olat selected even when upload later' => [
            true,
            Entity::FINANCIAL_EVIDENCE_UPLOAD_LATER,
            'Y',
        ];
    }

    public function testOperateLargeVehiclesSectionCompleted(): void
    {
        $this->assertFalse($this->entity->isSectionCompleted('PsvOperateLarge'));

        $this->entity->setPsvNoSmallVhlConfirmation('Y');
        $this->assertTrue($this->entity->isSectionCompleted('PsvOperateLarge'));
    }

    public function testOperateSmallVehiclesSectionCompleted(): void
    {
        $this->assertFalse($this->entity->isSectionCompleted('PsvOperateSmall'));

        $this->entity->setPsvOperateSmallVhl('Y');
        $this->assertTrue($this->entity->isSectionCompleted('PsvOperateSmall'));
    }

    public function testSmallVehicleConditionsSectionCompleted(): void
    {
        $this->assertFalse($this->entity->isSectionCompleted('PsvSmallConditions'));

        $this->entity->setPsvSmallVhlConfirmation('Y');
        $this->assertTrue($this->entity->isSectionCompleted('PsvSmallConditions'));
    }

    public function testVehiclesSizeSectionCompleted(): void
    {
        $this->assertFalse($this->entity->isSectionCompleted('VehiclesSize'));

        $this->entity->setPsvOperateSmallVhl(Entity::PSV_VEHICLE_SIZE_SMALL);
        $this->assertTrue($this->entity->isSectionCompleted('PsvOperateSmall'));
    }

    public function testIsSectionCompletedNoValidation(): void
    {
        $applicationSection = 'made up section';
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('There is no validation for this section: ' . $applicationSection);

        $this->entity->isSectionCompleted($applicationSection);
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpTestValidateFinancialHistory')]
    public function testValidateFinancialHistory(mixed $flags, mixed $text): void
    {
        /** @var Entity $sut */
        $sut = m::mock($this->entity)->makePartial();

        try {
            $this->assertTrue($sut->validateFinancialHistory($flags, $text));
        } catch (ValidationException $e) {
            $this->assertEquals([
                'insolvencyDetails' => [
                    Entity::ERROR_FINANCIAL_HISTORY_DETAILS_REQUIRED => 'FhAdditionalInfo.api.validation.too_short',
                ],
            ], $e->getMessages());
        }
    }

    public static function dpTestValidateFinancialHistory(): \Iterator
    {
        $a50 = str_repeat('a', 50);
        $b50 = str_repeat('b', 50);
        $c45 = str_repeat('c', 45);
        yield [
            'flags' => ['N'],
            'text' => '',
        ];
        yield [
            'flags' => ['Y', 'N'],
            'text' => 'to short',
        ];
        yield [
            'flags' => ['Y'],
            'text' => $a50 . PHP_EOL . ' ' . $b50 . PHP_EOL . ' ' . PHP_EOL . $c45,
        ];
        yield [
            'flags' => ['Y'],
            'text' => $a50 . PHP_EOL . ' ' . $b50 . PHP_EOL . ' ' . PHP_EOL . $a50,
        ];
    }


    /**
     *
     * @param bool  $expected
     * @param array $operatingCenterActions
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('dataProviderTestHasNewOperatingCentre')]
    public function testHasNewOperatingCentre(mixed $expected, mixed $operatingCenterActions): void
    {
        $sut = m::mock(Entity::class)->makePartial();

        $application = m::mock(Entity::class)->makePartial();
        $oc = m::mock(OperatingCentre::class)->makePartial();

        foreach ($operatingCenterActions as $action) {
            $applicationOperatingCentre = new ApplicationOperatingCentre($application, $oc);
            $applicationOperatingCentre->setAction($action);
            $centres[] = $applicationOperatingCentre;
        }

        $sut->expects('getOperatingCentres')->with()->andReturn($centres);

        $this->assertSame($expected, $sut->hasNewOperatingCentre());
    }

    public function setupOperatingCentres(): mixed
    {
        $operatingCentreValues = [
            [2, 6, 9],
            [3, 4, 4],
            [433, 5, 2],
        ];

        foreach ($operatingCentreValues as $values) {
            [$id, $noOfTrailersRequired, $noOfVehiclesRequired] = $values;
            $oc = new \Dvsa\Olcs\Api\Entity\OperatingCentre\OperatingCentre();
            $oc->setId($id);
            $aoc = new ApplicationOperatingCentre(m::mock(Entity::class)->makePartial(), $oc);
            $aoc->setOperatingCentre($oc);
            $aoc->setNoOfTrailersRequired($noOfTrailersRequired);
            $aoc->setNoOfVehiclesRequired($noOfVehiclesRequired);
            $centres[] = $aoc;
        }

        return $centres;
    }

    public function testHasIncreaseInOperatingCentreNoChanges(): void
    {
        $sut = m::mock(Entity::class)->makePartial();

        $applicationCentres = $this->setupOperatingCentres();
        $sut->expects('getOperatingCentres')->with()->andReturn($applicationCentres);
        $licenceCentres = $this->setupOperatingCentres();
        $licence = m::mock();
        $sut->expects('getLicence')->withNoArgs()->andReturn($licence);
        $licence->expects('getOperatingCentres')->with()->andReturn($licenceCentres);

        $this->assertFalse($sut->hasIncreaseInOperatingCentre());
    }

    public function testHasIncreaseInOperatingCentreVehiclesIncreased(): void
    {
        $sut = m::mock(Entity::class)->makePartial();

        $applicationCentres = $this->setupOperatingCentres();
        $applicationCentres[1]->setNoOfVehiclesRequired(123);
        $sut->expects('getOperatingCentres')->with()->andReturn($applicationCentres);
        $licenceCentres = $this->setupOperatingCentres();
        $licence = m::mock();
        $sut->expects('getLicence')->withNoArgs()->andReturn($licence);
        $licence->expects('getOperatingCentres')->with()->andReturn($licenceCentres);

        $this->assertTrue($sut->hasIncreaseInOperatingCentre());
    }

    public function testHasIncreaseInOperatingCentreTrailersIncreased(): void
    {
        $sut = m::mock(Entity::class)->makePartial();

        $applicationCentres = $this->setupOperatingCentres();
        $applicationCentres[1]->setNoOfTrailersRequired(123);
        $sut->expects('getOperatingCentres')->with()->andReturn($applicationCentres);
        $licenceCentres = $this->setupOperatingCentres();
        $licence = m::mock();
        $sut->expects('getLicence')->withNoArgs()->andReturn($licence);
        $licence->expects('getOperatingCentres')->with()->andReturn($licenceCentres);

        $this->assertTrue($sut->hasIncreaseInOperatingCentre());
    }

    public function testHasIncreaseInOperatingCentreCentreDeleted(): void
    {
        $sut = m::mock(Entity::class)->makePartial();

        $applicationCentres = $this->setupOperatingCentres();
        $applicationCentres[1]->setAction('D');
        $applicationCentres[1]->setNoOfTrailersRequired(12121);
        $sut->expects('getOperatingCentres')->with()->andReturn($applicationCentres);
        $licenceCentres = $this->setupOperatingCentres();
        $licence = m::mock();
        $sut->expects('getLicence')->withNoArgs()->andReturn($licence);
        $licence->expects('getOperatingCentres')->with()->andReturn($licenceCentres);

        $this->assertFalse($sut->hasIncreaseInOperatingCentre());
    }

    public function testHasIncreaseInOperatingCentreNoOperatingCentreChanges(): void
    {
        $sut = m::mock(Entity::class)->makePartial();

        $applicationCentres = [];
        $sut->expects('getOperatingCentres')->with()->andReturn($applicationCentres);
        $licenceCentres = $this->setupOperatingCentres();
        $licence = m::mock();
        $sut->expects('getLicence')->withNoArgs()->andReturn($licence);
        $licence->expects('getOperatingCentres')->with()->andReturn($licenceCentres);

        $this->assertFalse($sut->hasIncreaseInOperatingCentre());
    }

    public function testCanHaveInterimLicencePsv(): void
    {
        $sut = m::mock(Entity::class)->makePartial();

        $goodsOrPsv = m::mock();
        $sut->expects('getGoodsOrPsv')->withNoArgs()->andReturn($goodsOrPsv);
        $goodsOrPsv->shouldReceive('getId')->with()->once()->andReturn(Licence::LICENCE_CATEGORY_PSV);

        $this->assertFalse($sut->canHaveInterimLicence());
    }

    public function testCanHaveInterimLicenceApplication(): void
    {
        $sut = m::mock(Entity::class)->makePartial();

        $goodsOrPsv = m::mock();
        $sut->expects('getGoodsOrPsv')->withNoArgs()->andReturn($goodsOrPsv);
        $goodsOrPsv->shouldReceive('getId')->with()->once()->andReturn(Licence::LICENCE_CATEGORY_GOODS_VEHICLE);
        $sut->shouldReceive('getIsVariation')->with()->once()->andReturn(false);

        $this->assertTrue($sut->canHaveInterimLicence());
    }

    public function testCanHaveInterimLicenceWithHgvAuthorisationIncreased(): void
    {
        $sut = m::mock(Entity::class)->makePartial()->shouldAllowMockingProtectedMethods();

        $goodsOrPsv = m::mock();
        $sut->expects('getGoodsOrPsv')->withNoArgs()->andReturn($goodsOrPsv);
        $goodsOrPsv->shouldReceive('getId')->with()->once()->andReturn(Licence::LICENCE_CATEGORY_GOODS_VEHICLE);
        $sut->shouldReceive('getIsVariation')->with()->once()->andReturn(true);

        $sut->shouldReceive('hasHgvAuthorisationIncreased')->withNoArgs()->once()->andReturn(true);

        $this->assertTrue($sut->canHaveInterimLicence());
    }

    public function testCanHaveInterimLicenceWithLgvAuthorisationIncreased(): void
    {
        $sut = m::mock(Entity::class)->makePartial()->shouldAllowMockingProtectedMethods();

        $goodsOrPsv = m::mock();
        $sut->expects('getGoodsOrPsv')->withNoArgs()->andReturn($goodsOrPsv);
        $goodsOrPsv->shouldReceive('getId')->with()->once()->andReturn(Licence::LICENCE_CATEGORY_GOODS_VEHICLE);
        $sut->shouldReceive('getIsVariation')->with()->once()->andReturn(true);

        $sut->shouldReceive('hasHgvAuthorisationIncreased')->withNoArgs()->once()->andReturn(false);
        $sut->shouldReceive('hasLgvAuthorisationIncreased')->withNoArgs()->once()->andReturn(true);

        $this->assertTrue($sut->canHaveInterimLicence());
    }

    public function testCanHaveInterimLicenceWithAuthTrailersIncreased(): void
    {
        $sut = m::mock(Entity::class)->makePartial()->shouldAllowMockingProtectedMethods();

        $goodsOrPsv = m::mock();
        $sut->expects('getGoodsOrPsv')->withNoArgs()->andReturn($goodsOrPsv);
        $goodsOrPsv->shouldReceive('getId')->with()->once()->andReturn(Licence::LICENCE_CATEGORY_GOODS_VEHICLE);
        $sut->shouldReceive('getIsVariation')->with()->once()->andReturn(true);

        $sut->shouldReceive('hasHgvAuthorisationIncreased')->withNoArgs()->once()->andReturn(false);
        $sut->shouldReceive('hasLgvAuthorisationIncreased')->withNoArgs()->once()->andReturn(false);
        $sut->shouldReceive('hasAuthTrailersIncrease')->with()->once()->andReturn(true);

        $this->assertTrue($sut->canHaveInterimLicence());
    }

    public function testCanHaveInterimLicenceWithUpgrade(): void
    {
        $sut = m::mock(Entity::class)->makePartial()->shouldAllowMockingProtectedMethods();

        $goodsOrPsv = m::mock();
        $sut->expects('getGoodsOrPsv')->withNoArgs()->andReturn($goodsOrPsv);
        $goodsOrPsv->shouldReceive('getId')->with()->once()->andReturn(Licence::LICENCE_CATEGORY_GOODS_VEHICLE);
        $sut->shouldReceive('getIsVariation')->with()->once()->andReturn(true);

        $sut->shouldReceive('hasHgvAuthorisationIncreased')->withNoArgs()->once()->andReturn(false);
        $sut->shouldReceive('hasLgvAuthorisationIncreased')->withNoArgs()->once()->andReturn(false);
        $sut->shouldReceive('hasAuthTrailersIncrease')->with()->once()->andReturn(false);
        $sut->shouldReceive('hasUpgrade')->with()->once()->andReturn(true);

        $this->assertTrue($sut->canHaveInterimLicence());
    }

    public function testCanHaveInterimLicenceWithNewOperatingCentre(): void
    {
        $sut = m::mock(Entity::class)->makePartial()->shouldAllowMockingProtectedMethods();

        $goodsOrPsv = m::mock();
        $sut->expects('getGoodsOrPsv')->withNoArgs()->andReturn($goodsOrPsv);
        $goodsOrPsv->shouldReceive('getId')->with()->once()->andReturn(Licence::LICENCE_CATEGORY_GOODS_VEHICLE);
        $sut->shouldReceive('getIsVariation')->with()->once()->andReturn(true);

        $sut->shouldReceive('hasHgvAuthorisationIncreased')->withNoArgs()->once()->andReturn(false);
        $sut->shouldReceive('hasLgvAuthorisationIncreased')->withNoArgs()->once()->andReturn(false);
        $sut->shouldReceive('hasAuthTrailersIncrease')->with()->once()->andReturn(false);
        $sut->shouldReceive('hasUpgrade')->with()->once()->andReturn(false);
        $sut->shouldReceive('hasNewOperatingCentre')->with()->once()->andReturn(true);

        $this->assertTrue($sut->canHaveInterimLicence());
    }

    public function testCanHaveInterimLicenceWithIncreaseInOperatingCentre(): void
    {
        $sut = m::mock(Entity::class)->makePartial()->shouldAllowMockingProtectedMethods();

        $goodsOrPsv = m::mock();
        $sut->expects('getGoodsOrPsv')->withNoArgs()->andReturn($goodsOrPsv);
        $goodsOrPsv->shouldReceive('getId')->with()->once()->andReturn(Licence::LICENCE_CATEGORY_GOODS_VEHICLE);
        $sut->shouldReceive('getIsVariation')->with()->once()->andReturn(true);

        $sut->shouldReceive('hasHgvAuthorisationIncreased')->withNoArgs()->once()->andReturn(false);
        $sut->shouldReceive('hasLgvAuthorisationIncreased')->withNoArgs()->once()->andReturn(false);
        $sut->shouldReceive('hasAuthTrailersIncrease')->with()->once()->andReturn(false);
        $sut->shouldReceive('hasUpgrade')->with()->once()->andReturn(false);
        $sut->shouldReceive('hasNewOperatingCentre')->with()->once()->andReturn(false);
        $sut->shouldReceive('hasIncreaseInOperatingCentre')->with()->once()->andReturn(true);

        $this->assertTrue($sut->canHaveInterimLicence());
    }

    public function testCanHaveInterimLicenceWhenItCannot(): void
    {
        $sut = m::mock(Entity::class)->makePartial()->shouldAllowMockingProtectedMethods();

        $goodsOrPsv = m::mock();
        $sut->expects('getGoodsOrPsv')->withNoArgs()->andReturn($goodsOrPsv);
        $goodsOrPsv->shouldReceive('getId')->with()->once()->andReturn(Licence::LICENCE_CATEGORY_GOODS_VEHICLE);
        $sut->shouldReceive('getIsVariation')->with()->once()->andReturn(true);

        $sut->shouldReceive('hasHgvAuthorisationIncreased')->withNoArgs()->once()->andReturn(false);
        $sut->shouldReceive('hasLgvAuthorisationIncreased')->withNoArgs()->once()->andReturn(false);
        $sut->shouldReceive('hasAuthTrailersIncrease')->with()->once()->andReturn(false);
        $sut->shouldReceive('hasUpgrade')->with()->once()->andReturn(false);
        $sut->shouldReceive('hasNewOperatingCentre')->with()->once()->andReturn(false);
        $sut->shouldReceive('hasIncreaseInOperatingCentre')->with()->once()->andReturn(false);

        $this->assertFalse($sut->canHaveInterimLicence());
    }

    public function testIsLicenceUpgradeApplication(): void
    {
        $sut = m::mock(Entity::class)->makePartial()->shouldAllowMockingProtectedMethods();

        $sut->shouldReceive('getIsVariation')->with()->once()->andReturn(false);

        $this->assertFalse($sut->isLicenceUpgrade());
    }

    public static function dataProviderTestIsLicenceUpgrade(): \Iterator
    {
        yield [false, Licence::LICENCE_TYPE_RESTRICTED, Licence::LICENCE_TYPE_RESTRICTED];
        yield [false, Licence::LICENCE_TYPE_RESTRICTED, Licence::LICENCE_TYPE_SPECIAL_RESTRICTED];
        yield [true, Licence::LICENCE_TYPE_RESTRICTED, Licence::LICENCE_TYPE_STANDARD_INTERNATIONAL];
        yield [true, Licence::LICENCE_TYPE_RESTRICTED, Licence::LICENCE_TYPE_STANDARD_NATIONAL];
    }

    /**
     *
     * @param bool   $expected
     * @param string $licenceType
     * @param string $applicationLicenceType
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('dataProviderTestIsLicenceUpgrade')]
    public function testIsLicenceUpgrade(mixed $expected, mixed $licenceType, mixed $applicationLicenceType): void
    {
        $sut = m::mock(Entity::class)->makePartial()->shouldAllowMockingProtectedMethods();

        $sut->shouldReceive('getIsVariation')->with()->once()->andReturn(true);

        $licence = m::mock();
        $sut->expects('getLicence')->withNoArgs()->andReturn($licence);
        $licenceTypeMock = m::mock();
        $licence->expects('getLicenceType')->withNoArgs()->andReturn($licenceTypeMock);
        $licenceTypeMock->shouldReceive('getId')->with()->once()->andReturn($licenceType);
        $licenceTypeMock2 = m::mock();
        $sut->expects('getLicenceType')->withNoArgs()->andReturn($licenceTypeMock2);
        $licenceTypeMock2->shouldReceive('getId')->with()->once()->andReturn($applicationLicenceType);

        $this->assertSame($expected, $sut->isLicenceUpgrade());
    }

    #[\PHPUnit\Framework\Attributes\Group('applicationEntity')]
    public function testGetOtherLicencesByType(): void
    {
        $type = new RefData('type');

        $keptOtherLicence = new Entities\OtherLicence\OtherLicence();
        $keptOtherLicence->setPreviousLicenceType($type);

        $droppedOtherLicence = new Entities\OtherLicence\OtherLicence();
        $droppedOtherLicence->setPreviousLicenceType(new RefData('type1'));

        $this->entity->setOtherLicences(new ArrayCollection([$droppedOtherLicence, $keptOtherLicence]));

        $this->assertSame([$keptOtherLicence], $this->entity->getOtherLicencesByType($type)->getValues());
    }

    public function testUpdateLicenceHistory(): void
    {
        $this->entity->updateLicenceHistory('Y', 'Y', 'Y', 'Y', 'Y', 'Y', 'Y');
        $this->assertEquals('Y', $this->entity->getPrevHasLicence());
        $this->assertEquals('Y', $this->entity->getPrevHadLicence());
        $this->assertEquals('Y', $this->entity->getPrevBeenRefused());
        $this->assertEquals('Y', $this->entity->getPrevBeenRevoked());
        $this->assertEquals('Y', $this->entity->getPrevBeenAtPi());
        $this->assertEquals('Y', $this->entity->getPrevBeenDisqualifiedTc());
        $this->assertEquals('Y', $this->entity->getPrevPurchasedAssets());
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('codeProvider')]
    public function testGetCode(mixed $isVariation, mixed $isUpgrade, mixed $goodsOrPsv, mixed $licenceType, mixed $expected): void
    {
        $sut = m::mock(Entity::class)->makePartial();

        $sut->expects('getIsVariation')->withNoArgs()->andReturn($isVariation);
        $goodsOrPsvMock = m::mock();
        $sut->shouldReceive('getGoodsOrPsv')->withNoArgs()->twice()->andReturn($goodsOrPsvMock);
        $goodsOrPsvMock->expects('getId')->withNoArgs()->andReturn($goodsOrPsv);
        $licenceTypeMock = m::mock();
        $sut->shouldReceive('getLicenceType')->withNoArgs()->zeroOrMoreTimes()->andReturn($licenceTypeMock);
        $licenceTypeMock->shouldReceive('getId')->withNoArgs()->andReturn($licenceType);
        $sut->shouldReceive('isRealUpgrade')->withNoArgs()->andReturn($isUpgrade);

        $this->assertEquals($expected, $sut->getCode());
    }

    public static function codeProvider(): \Iterator
    {
        yield 'gv new app' => [
            false,
            null,
            Licence::LICENCE_CATEGORY_GOODS_VEHICLE,
            Licence::LICENCE_TYPE_STANDARD_NATIONAL,
            'GV79'
        ];
        yield 'psv new app' => [
            false,
            null,
            Licence::LICENCE_CATEGORY_PSV,
            Licence::LICENCE_TYPE_STANDARD_NATIONAL,
            'PSV421'
        ];
        yield 'psv sr new app' => [
            false,
            null,
            Licence::LICENCE_CATEGORY_PSV,
            Licence::LICENCE_TYPE_SPECIAL_RESTRICTED,
            'PSV356'
        ];
        yield 'gv variation upgrade' => [
            true,
            true,
            Licence::LICENCE_CATEGORY_GOODS_VEHICLE,
            Licence::LICENCE_TYPE_STANDARD_NATIONAL,
            'GV80A'
        ];
        yield 'gv variation no upgrade' => [
            true,
            false,
            Licence::LICENCE_CATEGORY_GOODS_VEHICLE,
            Licence::LICENCE_TYPE_STANDARD_NATIONAL,
            'GV81'
        ];
        yield 'psv variation upgrade' => [
            true,
            true,
            Licence::LICENCE_CATEGORY_PSV,
            Licence::LICENCE_TYPE_STANDARD_NATIONAL,
            'PSV431A'
        ];
        yield 'psv variation no upgrade' => [
            true,
            false,
            Licence::LICENCE_CATEGORY_PSV,
            Licence::LICENCE_TYPE_STANDARD_NATIONAL,
            'PSV431'
        ];
    }

    public function testGetApplicationType(): void
    {
        $sut = m::mock(Entity::class)->makePartial();

        $sut->setIsVariation(true);
        $this->assertEquals(Entity::APPLICATION_TYPE_VARIATION, $sut->getApplicationType());

        $sut->setIsVariation(false);
        $this->assertEquals(Entity::APPLICATION_TYPE_NEW, $sut->getApplicationType());
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpTestGetApplicationTypeDescription')]
    public function testGetApplicationTypeDescription(mixed $appType, mixed $expect): void
    {
        /** @var Entity $sut */
        $sut = m::mock(Entity::class)->makePartial()
            ->shouldReceive('getApplicationType')->withNoArgs()
            ->once()
            ->andReturn($appType)
            ->getMock();

        $this->assertEquals($expect, $sut->getApplicationTypeDescription());
    }

    public static function dpTestGetApplicationTypeDescription(): \Iterator
    {
        yield [
            'appType' => Entity::APPLICATION_TYPE_VARIATION,
            'expect' => Entity::APPLICATION_TYPE_VARIATION_DESCRIPTION,
        ];
        yield [
            'appType' => Entity::APPLICATION_TYPE_NEW,
            'expect' => Entity::APPLICATION_TYPE_NEW_DESCRIPTION,
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('canSubmitProvider')]
    public function testCanSubmit(mixed $status, mixed $expected): void
    {
        $sut = m::mock(Entity::class)->makePartial();

        $statusMock = m::mock();
        $sut->expects('getStatus')->withNoArgs()->andReturn($statusMock);
        $statusMock->shouldReceive('getId')->withNoArgs()->once()->andReturn($status);
        $this->assertEquals($expected, $sut->canSubmit());
    }

    public static function canSubmitProvider(): \Iterator
    {
        yield [Entity::APPLICATION_STATUS_NOT_SUBMITTED, true];
        yield [Entity::APPLICATION_STATUS_GRANTED, false];
        yield [Entity::APPLICATION_STATUS_UNDER_CONSIDERATION, false];
        yield [Entity::APPLICATION_STATUS_VALID, false];
        yield [Entity::APPLICATION_STATUS_WITHDRAWN, false];
        yield [Entity::APPLICATION_STATUS_REFUSED, false];
        yield [Entity::APPLICATION_STATUS_NOT_TAKEN_UP, false];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('canCreateCaseProvider')]
    public function testCanCreateCase(mixed $status, mixed $licNo, mixed $expected): void
    {
        $sut = m::mock(Entity::class)->makePartial();

        $statusMock = m::mock();
        $sut->expects('getStatus')->withNoArgs()->andReturn($statusMock);
        $statusMock->shouldReceive('getId')->withNoArgs()->once()->andReturn($status);
        $licence = m::mock();
        $sut->shouldReceive('getLicence')->withNoArgs()->zeroOrMoreTimes()->andReturn($licence);
        $licence->shouldReceive('getLicNo')->withNoArgs()->andReturn($licNo);
        $this->assertEquals($expected, $sut->canCreateCase());
    }

    public static function canCreateCaseProvider(): \Iterator
    {
        $licNo = 12345;
        yield [Entity::APPLICATION_STATUS_NOT_SUBMITTED, null, false];
        yield [Entity::APPLICATION_STATUS_GRANTED, null, false];
        yield [Entity::APPLICATION_STATUS_UNDER_CONSIDERATION, null, false];
        yield [Entity::APPLICATION_STATUS_VALID, null, false];
        yield [Entity::APPLICATION_STATUS_WITHDRAWN, null, false];
        yield [Entity::APPLICATION_STATUS_REFUSED, null, false];
        yield [Entity::APPLICATION_STATUS_NOT_TAKEN_UP, null, false];
        yield [Entity::APPLICATION_STATUS_NOT_SUBMITTED, $licNo, false];
        yield [Entity::APPLICATION_STATUS_GRANTED, $licNo, true];
        yield [Entity::APPLICATION_STATUS_UNDER_CONSIDERATION, $licNo, true];
        yield [Entity::APPLICATION_STATUS_VALID, $licNo, true];
        yield [Entity::APPLICATION_STATUS_WITHDRAWN, $licNo, true];
        yield [Entity::APPLICATION_STATUS_REFUSED, $licNo, true];
        yield [Entity::APPLICATION_STATUS_NOT_TAKEN_UP, $licNo, true];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('goodsOrPsvHelperProvider')]
    public function testIsGoodsAndIsPsvHelperMethods(mixed $goodsOrPsv, mixed $isGoods, mixed $isPsv): void
    {
        $sut = m::mock(Entity::class)->makePartial();

        $goodsOrPsvMock = m::mock();
        $sut->shouldReceive('getGoodsOrPsv')->withNoArgs()->times(4)->andReturn($goodsOrPsvMock);
        $goodsOrPsvMock->shouldReceive('getId')->withNoArgs()->twice()->andReturn($goodsOrPsv);

        $this->assertEquals($isGoods, $sut->isGoods());
        $this->assertEquals($isPsv, $sut->isPsv());
    }

    public static function goodsOrPsvHelperProvider(): \Iterator
    {
        yield [Licence::LICENCE_CATEGORY_PSV, false, true];
        yield [Licence::LICENCE_CATEGORY_GOODS_VEHICLE, true, false];
    }

    public function testIsGoodsAndIsPsvHelperNull(): void
    {
        $sut = m::mock(Entity::class)->makePartial();
        $this->assertNull($sut->isGoods());
        $this->assertNull($sut->isPsv());
    }

    public function testIsSpecialRestrictedLicenceTypeNull(): void
    {
        $sut = m::mock(Entity::class)->makePartial();
        $this->assertNull($sut->isSpecialRestricted());
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('applicationDateProvider')]
    public function testGetApplicationDate(mixed $createdOn, mixed $receivedDate, mixed $expected): void
    {
        $sut = m::mock(Entity::class)->makePartial();

        $sut->shouldReceive('getCreatedOn')->withNoArgs()->andReturn($createdOn);
        $sut->shouldReceive('getReceivedDate')->withNoArgs()->andReturn($receivedDate);

        $this->assertEquals($expected, $sut->getApplicationDate());
    }

    public static function applicationDateProvider(): \Iterator
    {
        yield ['2015-06-19', '2015-06-22', '2015-06-22'];
        yield ['2015-06-19', null, '2015-06-19'];
        yield [null, '2015-06-22', '2015-06-22'];
        yield [null, null, null];
    }

    public function testGetRemainingSpaces(): void
    {
        $lvCollection = m::mock(ArrayCollection::class);
        $activeCollection = m::mock(ArrayCollection::class);

        $lvCollection->shouldReceive('matching')
                     ->once()
                     ->with(m::type(Criteria::class))
                     ->andReturn($activeCollection);

        $lv = m::mock(LicenceVehicle::class);
        $lv->shouldReceive('getRemovalDate')->with(false)
           ->times(6)
           ->andReturnNull();

        $lv->shouldReceive('getSpecifiedDate')->with(false)
           ->times(6)
           ->andReturn(new DateTime());

        $activeCollection->shouldReceive('toArray')->withNoArgs()
                         ->once()
                         ->andReturn([$lv, $lv, $lv, $lv, $lv, $lv]);

        $licence = m::mock(Licence::class)->makePartial();
        $licence->setLicenceVehicles($lvCollection);

        $application = $this->instantiate(Entity::class);
        $application->setTotAuthVehicles(10);
        $application->setLicence($licence);

        $this->assertEquals(4, $application->getRemainingSpaces());
    }

    public function testIsRealUpgradeNewApp(): void
    {
        /** @var Entity $application */
        $application = $this->instantiate(Entity::class);

        $application->setIsVariation(false);

        $this->assertFalse($application->isRealUpgrade());
    }

    public function testIsRealUpgradeIsLicenceUpgrade(): void
    {
        /** @var RefData $licenceType */
        $licenceType = m::mock(RefData::class)->makePartial();
        $licenceType->setId(Licence::LICENCE_TYPE_STANDARD_NATIONAL);

        /** @var Licence $licence */
        $licence = m::mock(Licence::class);
        $licenceTypeMock = m::mock();
        $licence->expects('getLicenceType')->withNoArgs()->andReturn($licenceTypeMock);
        $licenceTypeMock->expects('getId')->withNoArgs()
            ->andReturn(Licence::LICENCE_TYPE_RESTRICTED);

        /** @var Entity $application */
        $application = $this->instantiate(Entity::class);
        $application->setIsVariation(true);
        $application->setLicence($licence);
        $application->setLicenceType($licenceType);

        $this->assertTrue($application->isRealUpgrade());
    }

    public function testIsRealUpgrade(): void
    {
        /** @var RefData $licenceType */
        $licenceType = m::mock(RefData::class)->makePartial();
        $licenceType->setId(Licence::LICENCE_TYPE_STANDARD_INTERNATIONAL);

        /** @var Licence $licence */
        $licence = m::mock(Licence::class);
        $licenceTypeMock = m::mock();
        $licence->shouldReceive('getLicenceType')->withNoArgs()->twice()->andReturn($licenceTypeMock);
        $licenceTypeMock->shouldReceive('getId')->withNoArgs()->twice()
            ->andReturn(Licence::LICENCE_TYPE_STANDARD_NATIONAL);

        /** @var Entity $application */
        $application = $this->instantiate(Entity::class);
        $application->setIsVariation(true);
        $application->setLicence($licence);
        $application->setLicenceType($licenceType);

        $this->assertTrue($application->isRealUpgrade());
    }

    public function testIsRealUpgradeFalse(): void
    {
        /** @var RefData $licenceType */
        $licenceType = m::mock(RefData::class)->makePartial();
        $licenceType->setId(Licence::LICENCE_TYPE_STANDARD_NATIONAL);

        /** @var Licence $licence */
        $licence = m::mock(Licence::class);
        $licenceTypeMock = m::mock();
        $licence->shouldReceive('getLicenceType')->withNoArgs()->twice()->andReturn($licenceTypeMock);
        $licenceTypeMock->shouldReceive('getId')->withNoArgs()->twice()
            ->andReturn(Licence::LICENCE_TYPE_STANDARD_INTERNATIONAL);

        /** @var Entity $application */
        $application = $this->instantiate(Entity::class);
        $application->setIsVariation(true);
        $application->setLicence($licence);
        $application->setLicenceType($licenceType);

        $this->assertFalse($application->isRealUpgrade());
    }

    public function testGetOcForInspectionRequest(): void
    {
        $oc1 = m::mock()
            ->shouldReceive('getAction')->withNoArgs()
            ->once()
            ->andReturn('A')
            ->shouldReceive('getOperatingCentre')->withNoArgs()->twice()
            ->andReturn(
                m::mock()
                ->shouldReceive('getId')->withNoArgs()
                ->andReturn(1)
                ->twice()
                ->getMock()
            )
            ->getMock();

        $oc2 = m::mock()
            ->expects('getOperatingCentre')->withNoArgs()
            ->andReturn(
                m::mock()
                ->shouldReceive('getId')->withNoArgs()
                ->andReturn(2)
                ->once()
                ->getMock()
            )
            ->shouldReceive('getAction')->withNoArgs()
            ->andReturn('D')
            ->once()
            ->getMock();

        $mockApplicationOperatingCentres = [$oc1, $oc2];

        $oc3 = m::mock()
            ->shouldReceive('getOperatingCentre')->withNoArgs()->twice()
            ->andReturn(
                m::mock()
                ->shouldReceive('getId')->withNoArgs()
                ->andReturn(3)
                ->twice()
                ->getMock()
            )
            ->getMock();

        $mockLicenceOperatingCentres = [$oc3];

        $sut = m::mock(Entity::class)->makePartial();
        $sut->shouldReceive('getOperatingCentres')->withNoArgs()
            ->andReturn($mockApplicationOperatingCentres)
            ->once()
            ->shouldReceive('getLicence')->withNoArgs()
            ->andReturn(
                m::mock()
                ->shouldReceive('getOperatingCentres')->withNoArgs()
                ->andReturn($mockLicenceOperatingCentres)
                ->once()
                ->getMock()
            )
            ->once()
            ->getMock();

        $result = $sut->getOcForInspectionRequest();
        $this->assertCount(2, $result);
        $this->assertEquals(1, $result[0]->getId());
        $this->assertEquals(3, $result[1]->getId());
    }

    public function testGetVariationCompletionNotVariation(): void
    {
        $this->entity->setIsVariation(false);
        $this->assertNull($this->entity->getVariationCompletion());
    }

    public function testGetVariationCompletion(): void
    {
        $completion = m::mock(ApplicationCompletion::class)->makePartial();
        $completion
            ->setAddressesStatus(2)
            ->setOperatingCentresStatus(1);

        $this->entity
            ->setApplicationCompletion($completion)
            ->setIsVariation(true);

        $result = $this->entity->getVariationCompletion();

        $this->assertIsArray($result);

        $this->assertEquals(1, $result['operating_centres']);
        $this->assertEquals(2, $result['addresses']);
    }

    /**
     * @SuppressWarnings(PHPMD.UnusedFormalParameter)
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('niFlagProvider')]
    public function testGetFeeTrafficAreaIdWithLicence(mixed $niFlag, mixed $unused): void
    {
        $trafficArea = m::mock(TrafficArea::class)
            ->makePartial()
            ->setId('Foo');
        $licence = m::mock(Licence::class)
            ->makePartial()
            ->setTrafficArea($trafficArea);

        $this->entity->setLicence($licence);

        $this->entity->setNiFlag($niFlag);

        $this->assertEquals('Foo', $this->entity->getFeeTrafficAreaId());
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('niFlagProvider')]
    public function testGetFeeTrafficAreaIdNoLicence(mixed $niFlag, mixed $expected): void
    {
        $licence = m::mock(Licence::class)->makePartial();

        $this->entity->setLicence($licence);

        $this->entity->setNiFlag($niFlag);

        $this->assertEquals($expected, $this->entity->getFeeTrafficAreaId());
    }

    public static function niFlagProvider(): \Iterator
    {
        yield ['Y', 'N'];
        yield ['N', null];
    }

    public function testGetActiveVehicles(): void
    {
        /** @var Entity $application */
        $application = m::mock(Entity::class)->makePartial();

        $licenceVehicles = m::mock();
        $application->expects('getLicenceVehicles')->withNoArgs()->andReturn($licenceVehicles);
        $licenceVehicles->expects('matching')
            ->andReturn('foo');

        $this->assertEquals('foo', $application->getActiveVehicles());
    }

    public function testGetActiveVehiclesKeepsOnlyVehiclesWithoutARemovalDate(): void
    {
        $active = m::mock(LicenceVehicle::class)->makePartial();
        $removed = m::mock(LicenceVehicle::class)->makePartial();
        $removed->setRemovalDate('2026-01-02T03:04:05+0000');

        $application = m::mock(Entity::class)->makePartial();
        $application->expects('getLicenceVehicles')->withNoArgs()
            ->andReturn(new ArrayCollection([$removed, $active]));

        $this->assertSame([$active], $application->getActiveVehicles()->getValues());
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpTestGetSectionsRequiringAttention')]
    public function testGetSectionsRequiringAttention(Entity $entity, array $statuses, array $expect): void
    {
        /** @var ApplicationCompletion | m\MockInterface $ac */
        $ac = m::mock(ApplicationCompletion::class)->makePartial();
        $ac->shouldReceive('serialize')->once()->withNoArgs()->andReturn($statuses);

        $entity->setApplicationCompletion($ac);

        $this->assertEquals($expect, $entity->getSectionsRequiringAttention());
    }

    public static function dpTestGetSectionsRequiringAttention(): \Iterator
    {
        yield [
            'entity' =>  static::instantiate(Entity::class)
                ->setStatus(new RefData(Entity::APPLICATION_STATUS_NOT_SUBMITTED))
                ->setAuthSignature(true),
            'statuses' => [
                'businessTypeStatus' => Entity::VARIATION_STATUS_REQUIRES_ATTENTION,
                'businessDetailsStatus' => Entity::VARIATION_STATUS_UNCHANGED,
                'undertakingsStatus' => Entity::VARIATION_STATUS_REQUIRES_ATTENTION,
            ],
            'expect' => [
                'business_type',
                'undertakings',
            ],
        ];
        yield [
            'entity' =>  static::instantiate(Entity::class)
                ->setStatus(new RefData(Entity::APPLICATION_STATUS_UNDER_CONSIDERATION))
                ->setAuthSignature(false),
            'statuses' => [
                'businessTypeStatus' => Entity::VARIATION_STATUS_UPDATED,
                'undertakingsStatus' => Entity::VARIATION_STATUS_REQUIRES_ATTENTION,
            ],
            'expect' => [
                'undertakings',
            ],
        ];
        yield [
            'entity' =>  static::instantiate(Entity::class)
                ->setStatus(new RefData('OTHER THAN APPLICATION_STATUS_NOT_SUBMITTED STATUS'))
                ->setAuthSignature(true),
            'statuses' => [
                'undertakingsStatus' => Entity::VARIATION_STATUS_REQUIRES_ATTENTION,
            ],
            'expect' => [],
        ];
    }

    public function testHasVariationChanges(): void
    {
        /** @var Entity $application */
        $application = $this->instantiate(Entity::class);

        $statuses = [
            'businessTypeStatus' => Entity::VARIATION_STATUS_REQUIRES_ATTENTION,
            'businessDetailsStatus' => Entity::VARIATION_STATUS_UNCHANGED
        ];

        /** @var ApplicationCompletion $ac */
        $ac = m::mock(ApplicationCompletion::class)->makePartial();
        $ac->expects('serialize')
            ->with([])
            ->andReturn($statuses);

        $application->setApplicationCompletion($ac);

        $this->assertTrue($application->hasVariationChanges());
    }

    public function testHasVariationChangesFalse(): void
    {
        /** @var Entity $application */
        $application = $this->instantiate(Entity::class);

        $statuses = [
            'businessTypeStatus' => Entity::VARIATION_STATUS_UNCHANGED,
            'businessDetailsStatus' => Entity::VARIATION_STATUS_UNCHANGED
        ];

        /** @var ApplicationCompletion $ac */
        $ac = m::mock(ApplicationCompletion::class)->makePartial();
        $ac->expects('serialize')
            ->with([])
            ->andReturn($statuses);

        $application->setApplicationCompletion($ac);

        $this->assertFalse($application->hasVariationChanges());
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function copyInformationFromLicenceIsCallable(): void
    {
        // Setup
        $this->setUpSut();

        // Assert
        $this->assertIsCallable([$this->sut, 'copyInformationFromLicence']);
    }

    #[\PHPUnit\Framework\Attributes\Depends('copyInformationFromLicenceIsCallable')]
    public function testCopyInformationFromLicence(): void
    {
        /** @var Licence $licence */
        $licence = m::mock(Licence::class)->makePartial();

        /** @var RefData $licenceType */
        $licenceType = m::mock(RefData::class);
        /** @var RefData $goodsOrPsv */
        $goodsOrPsv = m::mock(RefData::class);
        /** @var RefData $vehicleType */
        $vehicleType = m::mock(RefData::class);
        /** @var TrafficArea $trafficArea */
        $trafficArea = m::mock(TrafficArea::class)
            ->expects('getIsNi')->withNoArgs()
            ->andReturn(true)
            ->getMock();

        $licence->setLicenceType($licenceType);
        $licence->setGoodsOrPsv($goodsOrPsv);
        $licence->setVehicleType($vehicleType);
        $licence->setLgvDeclarationConfirmation(true);
        $licence->setTotAuthTrailers(5);
        $licence->updateTotAuthHgvVehicles(6);
        $licence->setTrafficArea($trafficArea);

        $this->entity->copyInformationFromLicence($licence);

        $this->assertSame($licenceType, $this->entity->getLicenceType());
        $this->assertSame($goodsOrPsv, $this->entity->getGoodsOrPsv());
        $this->assertSame($vehicleType, $this->entity->getVehicleType());
        $this->assertTrue($this->entity->getLgvDeclarationConfirmation());
        $this->assertEquals(5, $this->entity->getTotAuthTrailers());
        $this->assertEquals(6, $this->entity->getTotAuthVehicles());
        $this->assertEquals('Y', $this->entity->getNiFlag());
    }

    #[\PHPUnit\Framework\Attributes\Depends('copyInformationFromLicenceIsCallable')]
    #[\PHPUnit\Framework\Attributes\Test]
    public function copyInformationFromLicenceSetsTotAuthHgvVehicles(): void
    {
        // Setup
        $this->setUpSut();
        $licence = $this->licence();
        $licence->setTotAuthHgvVehicles($expectedNumber = static::A_NUMBER_OF_VEHICLES);

        // Execute
        $this->sut->copyInformationFromLicence($licence);

        // Assert
        $this->assertSame($expectedNumber, $this->sut->getTotAuthHgvVehicles());
    }

    #[\PHPUnit\Framework\Attributes\Depends('copyInformationFromLicenceIsCallable')]
    #[\PHPUnit\Framework\Attributes\Test]
    public function copyInformationFromLicenceSetsTotAuthLgvVehicles(): void
    {
        // Setup
        $this->setUpSut();
        $licence = $this->licence();
        $licence->setTotAuthLgvVehicles($expectedNumber = static::A_NUMBER_OF_VEHICLES);

        // Execute
        $this->sut->copyInformationFromLicence($licence);

        // Assert
        $this->assertSame($expectedNumber, $this->sut->getTotAuthLgvVehicles());
    }

    public function testUseDeltasInPeopleSectionSole(): void
    {
        $type = new RefData();
        $type->setId('org_t_st');
        $organisation = new \Dvsa\Olcs\Api\Entity\Organisation\Organisation();
        $organisation->setType($type);
        $licence = new Licence($organisation, new RefData());
        $application = new Entity($licence, new RefData(), 1);

        $this->assertFalse($application->useDeltasInPeopleSection());
    }

    public function testUseDeltasInPeopleSectionPartnership(): void
    {
        $type = new RefData();
        $type->setId('org_t_p');
        $organisation = new \Dvsa\Olcs\Api\Entity\Organisation\Organisation();
        $organisation->setType($type);
        $licence = new Licence($organisation, new RefData());
        $application = new Entity($licence, new RefData(), 1);

        $this->assertFalse($application->useDeltasInPeopleSection());
    }

    public function testUseDeltasInPeopleSectionVariationLlp(): void
    {
        $type = new RefData();
        $type->setId('org_t_llp');
        $organisation = new \Dvsa\Olcs\Api\Entity\Organisation\Organisation();
        $organisation->setType($type);
        $licence = new Licence($organisation, new RefData());
        $application = new Entity($licence, new RefData(), 1);

        $this->assertTrue($application->useDeltasInPeopleSection());
    }

    public function testUseDeltasInPeopleSectionApplicationRc(): void
    {
        $type = new RefData();
        $type->setId('org_t_rc');
        $organisation = new \Dvsa\Olcs\Api\Entity\Organisation\Organisation();
        $organisation->setType($type);
        $licence = new Licence($organisation, new RefData());
        $application = new Entity($licence, new RefData(), 0);

        $this->assertFalse($application->useDeltasInPeopleSection());
    }

    public function testGetCurrentInterimStatusNull(): void
    {
        /** @var Entity $application */
        $application = $this->instantiate(Entity::class);

        $this->assertNull($application->getCurrentInterimStatus());
    }

    public function testGetCurrentInterimStatus(): void
    {
        /** @var RefData $status */
        $status = m::mock(RefData::class)->makePartial();
        $status->setId(123);

        /** @var Entity $application */
        $application = $this->instantiate(Entity::class);
        $application->setInterimStatus($status);

        $this->assertEquals(123, $application->getCurrentInterimStatus());
    }

    /**
     * A new goods application with all dates provided
     * @see https://jira.i-env.net/browse/OLCS-8520
     */
    public function testGetOutOfRepresentationDateScenario1(): void
    {
        $this->entity->setVehicleType(new RefData(RefData::APP_VEHICLE_TYPE_HGV));

        $aoc1 = new ApplicationOperatingCentre($this->entity, new OperatingCentre());
        $aoc1->setAction('A')
            ->setAdPlaced(ApplicationOperatingCentre::AD_UPLOAD_NOW)
            ->setAdPlacedDate('2015-04-21')
            ->setNoOfVehiclesRequired(4);
        $this->entity->addOperatingCentres($aoc1);

        $aoc2 = new ApplicationOperatingCentre($this->entity, new OperatingCentre());
        $aoc2->setAction('A')
            ->setAdPlaced(ApplicationOperatingCentre::AD_UPLOAD_NOW)
            ->setAdPlacedDate('2015-04-23')
            ->setNoOfVehiclesRequired(4);
        $this->entity->addOperatingCentres($aoc2);

        $oorDate = $this->entity->getOutOfRepresentationDate();

        $this->assertEquals(new DateTime('2015-05-14'), $oorDate);
    }

    /**
     * A new goods application with a date missing
     * @see https://jira.i-env.net/browse/OLCS-8520
     */
    public function testGetOutOfRepresentationDateScenario2(): void
    {
        $this->entity->setVehicleType(new RefData(RefData::APP_VEHICLE_TYPE_HGV));

        $aoc1 = new ApplicationOperatingCentre($this->entity, new OperatingCentre());
        $aoc1->setAction('A')
            ->setAdPlaced('Y')
            ->setAdPlacedDate('2015-04-21')
            ->setNoOfVehiclesRequired(4);
        $this->entity->addOperatingCentres($aoc1);

        $aoc2 = new ApplicationOperatingCentre($this->entity, new OperatingCentre());
        $aoc2->setAction('A')
            ->setAdPlaced('N')
            ->setAdPlacedDate('2015-04-21')
            ->setNoOfVehiclesRequired(4);
        $this->entity->addOperatingCentres($aoc2);

        $oorDate = $this->entity->getOutOfRepresentationDate();

        $this->assertEquals('Unknown', $oorDate);
    }

    /**
     * A new goods application with two schedule 4 operating centres
     * @see https://jira.i-env.net/browse/OLCS-8520
     */
    public function testGetOutOfRepresentationDateScenario3(): void
    {
        $this->entity->setVehicleType(new RefData(RefData::APP_VEHICLE_TYPE_HGV));

        /* @var $licence Licence */
        $licence = $this->instantiate(Licence::class);
        $oc1 = new OperatingCentre();
        $oc2 = new OperatingCentre();

        $loc1 = new \Dvsa\Olcs\Api\Entity\Licence\LicenceOperatingCentre($licence, $oc1);
        $loc1->setNoOfVehiclesRequired(4);
        $loc2 = new \Dvsa\Olcs\Api\Entity\Licence\LicenceOperatingCentre($licence, $oc2);
        $loc2->setNoOfVehiclesRequired(4);

        $licence->addOperatingCentres($loc1)
            ->addOperatingCentres($loc2);

        $s4 = new \Dvsa\Olcs\Api\Entity\Application\S4($this->entity, $licence);

        $aoc1 = new ApplicationOperatingCentre($this->entity, $oc1);
        $aoc1->setAction('A')
            ->setS4($s4)
            ->setNoOfVehiclesRequired(4);
        $this->entity->addOperatingCentres($aoc1);

        $aoc2 = new ApplicationOperatingCentre($this->entity, $oc2);
        $aoc2->setAction('A')
            ->setS4($s4)
            ->setNoOfVehiclesRequired(4);
        $this->entity->addOperatingCentres($aoc2);

        $oorDate = $this->entity->getOutOfRepresentationDate();

        $this->assertEquals('Not applicable', $oorDate);
    }

    /**
     * A new goods application with two schedule 4 operating centres
     * @see https://jira.i-env.net/browse/OLCS-8520
     */
    public function testGetOutOfRepresentationDateScenario3WithDates(): void
    {
        $this->entity->setVehicleType(new RefData(RefData::APP_VEHICLE_TYPE_HGV));

        /* @var $licence Licence */
        $licence = $this->instantiate(Licence::class);
        $oc1 = new OperatingCentre();
        $oc2 = new OperatingCentre();

        $loc1 = new \Dvsa\Olcs\Api\Entity\Licence\LicenceOperatingCentre($licence, $oc1);
        $loc1->setNoOfVehiclesRequired(4);
        $loc2 = new \Dvsa\Olcs\Api\Entity\Licence\LicenceOperatingCentre($licence, $oc2);
        $loc2->setNoOfVehiclesRequired(4);

        $licence->addOperatingCentres($loc1)
            ->addOperatingCentres($loc2);

        $s4 = new \Dvsa\Olcs\Api\Entity\Application\S4($this->entity, $licence);

        $aoc1 = new ApplicationOperatingCentre($this->entity, $oc1);
        $aoc1->setAction('A')
            ->setS4($s4)
            ->setAdPlaced('Y')
            ->setAdPlacedDate('2015-04-20')
            ->setNoOfVehiclesRequired(4);
        $this->entity->addOperatingCentres($aoc1);

        $aoc2 = new ApplicationOperatingCentre($this->entity, $oc2);
        $aoc2->setAction('A')
            ->setS4($s4)
            ->setAdPlaced('Y')
            ->setAdPlacedDate('2015-04-20')
            ->setNoOfVehiclesRequired(4);
        $this->entity->addOperatingCentres($aoc2);

        $oorDate = $this->entity->getOutOfRepresentationDate();

        $this->assertEquals('Not applicable', $oorDate);
    }

    /**
     * A new goods application with two schedule 4 operating centres
     * @see https://jira.i-env.net/browse/OLCS-8520
     */
    public function testGetOutOfRepresentationDateScenario3WithDatesAndIncrease(): void
    {
        $this->entity->setVehicleType(new RefData(RefData::APP_VEHICLE_TYPE_HGV));

        /* @var $licence Licence */
        $licence = $this->instantiate(Licence::class);
        $oc1 = new OperatingCentre();
        $oc2 = new OperatingCentre();

        $loc1 = new \Dvsa\Olcs\Api\Entity\Licence\LicenceOperatingCentre($licence, $oc1);
        $loc1->setNoOfVehiclesRequired(4);
        $loc2 = new \Dvsa\Olcs\Api\Entity\Licence\LicenceOperatingCentre($licence, $oc2);
        $loc2->setNoOfVehiclesRequired(4);

        $licence->addOperatingCentres($loc1)
            ->addOperatingCentres($loc2);

        $s4 = new \Dvsa\Olcs\Api\Entity\Application\S4($this->entity, $licence);

        $aoc1 = new ApplicationOperatingCentre($this->entity, $oc1);
        $aoc1->setAction('A')
            ->setS4($s4)
            ->setAdPlaced(ApplicationOperatingCentre::AD_UPLOAD_NOW)
            ->setAdPlacedDate('2015-04-20')
            ->setNoOfVehiclesRequired(5);
        $this->entity->addOperatingCentres($aoc1);

        $aoc2 = new ApplicationOperatingCentre($this->entity, $oc2);
        $aoc2->setAction('A')
            ->setS4($s4)
            ->setAdPlaced(ApplicationOperatingCentre::AD_UPLOAD_NOW)
            ->setAdPlacedDate('2015-04-22')
            ->setNoOfVehiclesRequired(4);
        $this->entity->addOperatingCentres($aoc2);

        $oorDate = $this->entity->getOutOfRepresentationDate();

        $this->assertEquals(new DateTime('2015-05-11'), $oorDate);
    }

    /**
     * A new goods application with one S4 operating centre and two other operating centres
     * @see https://jira.i-env.net/browse/OLCS-8520
     */
    public function testGetOutOfRepresentationDateScenario4(): void
    {
        $this->entity->setVehicleType(new RefData(RefData::APP_VEHICLE_TYPE_HGV));

        /* @var $licence Licence */
        $licence = $this->instantiate(Licence::class);
        $oc1 = new OperatingCentre();
        $oc2 = new OperatingCentre();

        $loc1 = new \Dvsa\Olcs\Api\Entity\Licence\LicenceOperatingCentre($licence, $oc1);
        $loc1->setNoOfVehiclesRequired(4);
        $loc2 = new \Dvsa\Olcs\Api\Entity\Licence\LicenceOperatingCentre($licence, $oc2);
        $loc2->setNoOfVehiclesRequired(4);

        $licence->addOperatingCentres($loc1)
            ->addOperatingCentres($loc2);

        $s4 = new \Dvsa\Olcs\Api\Entity\Application\S4($this->entity, $licence);

        $aoc1 = new ApplicationOperatingCentre($this->entity, $oc1);
        $aoc1->setAction('A')
            ->setS4($s4)
            ->setNoOfVehiclesRequired(4);
        $this->entity->addOperatingCentres($aoc1);

        $aoc2 = new ApplicationOperatingCentre($this->entity, $oc2);
        $aoc2->setAction('A')
            ->setAdPlaced(ApplicationOperatingCentre::AD_UPLOAD_NOW)
            ->setAdPlacedDate('2015-04-21')
            ->setNoOfVehiclesRequired(4);
        $this->entity->addOperatingCentres($aoc2);

        $aoc3 = new ApplicationOperatingCentre($this->entity, $oc2);
        $aoc3->setAction('A')
            ->setAdPlaced(ApplicationOperatingCentre::AD_UPLOAD_NOW)
            ->setAdPlacedDate('2015-04-20')
            ->setNoOfVehiclesRequired(4);
        $this->entity->addOperatingCentres($aoc3);

        $oorDate = $this->entity->getOutOfRepresentationDate();

        $this->assertEquals(new DateTime('2015-05-12'), $oorDate);
    }

    /**
     * A new goods application with one S4 operating centre and two other operating centres; one with a missing date
     * @see https://jira.i-env.net/browse/OLCS-8520
     */
    public function testGetOutOfRepresentationDateScenario5(): void
    {
        $this->entity->setVehicleType(new RefData(RefData::APP_VEHICLE_TYPE_HGV));

        /* @var $licence Licence */
        $licence = $this->instantiate(Licence::class);
        $oc1 = new OperatingCentre();
        $oc2 = new OperatingCentre();

        $loc1 = new \Dvsa\Olcs\Api\Entity\Licence\LicenceOperatingCentre($licence, $oc1);
        $loc1->setNoOfVehiclesRequired(4);
        $loc2 = new \Dvsa\Olcs\Api\Entity\Licence\LicenceOperatingCentre($licence, $oc2);
        $loc2->setNoOfVehiclesRequired(4);

        $licence->addOperatingCentres($loc1)
            ->addOperatingCentres($loc2);

        $s4 = new \Dvsa\Olcs\Api\Entity\Application\S4($this->entity, $licence);

        $aoc1 = new ApplicationOperatingCentre($this->entity, $oc1);
        $aoc1->setAction('A')
            ->setS4($s4)
            ->setNoOfVehiclesRequired(4);
        $this->entity->addOperatingCentres($aoc1);

        $aoc2 = new ApplicationOperatingCentre($this->entity, $oc2);
        $aoc2->setAction('A')
            ->setAdPlacedDate('2015-04-21')
            ->setNoOfVehiclesRequired(4);
        $this->entity->addOperatingCentres($aoc2);

        $aoc3 = new ApplicationOperatingCentre($this->entity, $oc2);
        $aoc3->setAction('A')
            ->setNoOfVehiclesRequired(4);
        $this->entity->addOperatingCentres($aoc3);

        $oorDate = $this->entity->getOutOfRepresentationDate();

        $this->assertEquals('Unknown', $oorDate);
    }

    /**
     * A goods variation application with one S4 operating centre and one other operating centre with no increase
     * @see https://jira.i-env.net/browse/OLCS-8520
     */
    public function testGetOutOfRepresentationDateScenario6(): void
    {
        $this->entity->setVehicleType(new RefData(RefData::APP_VEHICLE_TYPE_HGV));

        /* @var $s4DonorLicence Licence */
        $s4DonorLicence = $this->instantiate(Licence::class);
        $oc1 = new OperatingCentre();
        $oc2 = new OperatingCentre();
        $loc1 = new \Dvsa\Olcs\Api\Entity\Licence\LicenceOperatingCentre($s4DonorLicence, $oc1);
        $loc1->setNoOfVehiclesRequired(4);
        $loc2 = new \Dvsa\Olcs\Api\Entity\Licence\LicenceOperatingCentre($s4DonorLicence, $oc2);
        $loc2->setNoOfVehiclesRequired(4);

        $s4DonorLicence->addOperatingCentres($loc1)
            ->addOperatingCentres($loc2);

        $s4 = new \Dvsa\Olcs\Api\Entity\Application\S4($this->entity, $s4DonorLicence);

        $appLicence = $this->instantiate(Licence::class);
        $oc11 = new OperatingCentre();
        $oc12 = new OperatingCentre();
        $loc11 = new \Dvsa\Olcs\Api\Entity\Licence\LicenceOperatingCentre($s4DonorLicence, $oc11);
        $loc11->setNoOfVehiclesRequired(4);
        $loc12 = new \Dvsa\Olcs\Api\Entity\Licence\LicenceOperatingCentre($s4DonorLicence, $oc12);
        $loc12->setNoOfVehiclesRequired(4);

        $appLicence->addOperatingCentres($loc11)
            ->addOperatingCentres($loc12);

        $this->entity->setLicence($appLicence);

        $aoc1 = new ApplicationOperatingCentre($this->entity, $oc1);
        $aoc1->setAction('A')
            ->setS4($s4)
            ->setNoOfVehiclesRequired(4);
        $this->entity->addOperatingCentres($aoc1);

        $aoc2 = new ApplicationOperatingCentre($this->entity, $oc12);
        $aoc2->setAction('U')
            ->setNoOfVehiclesRequired(2);
        $this->entity->addOperatingCentres($aoc2);

        $oorDate = $this->entity->getOutOfRepresentationDate();

        $this->assertEquals('Not applicable', $oorDate);
    }

    /**
     * A goods variation application with one S4 operating centre and two other operating centres; one
     * with vehicle increase
     * @see https://jira.i-env.net/browse/OLCS-8520
     */
    public function testGetOutOfRepresentationDateScenario7(): void
    {
        $this->entity->setVehicleType(new RefData(RefData::APP_VEHICLE_TYPE_HGV));

        /* @var $s4DonorLicence Licence */
        $s4DonorLicence = $this->instantiate(Licence::class);
        $oc1 = new OperatingCentre();
        $oc2 = new OperatingCentre();
        $loc1 = new \Dvsa\Olcs\Api\Entity\Licence\LicenceOperatingCentre($s4DonorLicence, $oc1);
        $loc1->setNoOfVehiclesRequired(4);
        $loc2 = new \Dvsa\Olcs\Api\Entity\Licence\LicenceOperatingCentre($s4DonorLicence, $oc2);
        $loc2->setNoOfVehiclesRequired(4);

        $s4DonorLicence->addOperatingCentres($loc1)
            ->addOperatingCentres($loc2);

        $s4 = new \Dvsa\Olcs\Api\Entity\Application\S4($this->entity, $s4DonorLicence);

        $appLicence = $this->instantiate(Licence::class);
        $oc11 = new OperatingCentre();
        $oc12 = new OperatingCentre();
        $loc11 = new \Dvsa\Olcs\Api\Entity\Licence\LicenceOperatingCentre($s4DonorLicence, $oc11);
        $loc11->setNoOfVehiclesRequired(4);
        $loc12 = new \Dvsa\Olcs\Api\Entity\Licence\LicenceOperatingCentre($s4DonorLicence, $oc12);
        $loc12->setNoOfVehiclesRequired(3);

        $appLicence->addOperatingCentres($loc11)
            ->addOperatingCentres($loc12);

        $this->entity->setLicence($appLicence);

        $aoc1 = new ApplicationOperatingCentre($this->entity, $oc1);
        $aoc1->setAction('A')
            ->setS4($s4)
            ->setNoOfVehiclesRequired(4);
        $this->entity->addOperatingCentres($aoc1);

        $aoc2 = new ApplicationOperatingCentre($this->entity, $oc11);
        $aoc2->setAction('U')
            ->setAdPlaced(ApplicationOperatingCentre::AD_UPLOAD_NOW)
            ->setAdPlacedDate('2015-04-21')
            ->setNoOfVehiclesRequired(6);
        $this->entity->addOperatingCentres($aoc2);

        $aoc3 = new ApplicationOperatingCentre($this->entity, $oc12);
        $aoc3->setAction('U')
            ->setNoOfVehiclesRequired(1);
        $this->entity->addOperatingCentres($aoc3);

        $oorDate = $this->entity->getOutOfRepresentationDate();

        $this->assertEquals(new DateTime('2015-05-12'), $oorDate);
    }

    /**
     * A goods variation application with one S4 operating centre and two other operating centres with vehicle
     * increases but with a missing advertisement date
     * @see https://jira.i-env.net/browse/OLCS-8520
     */
    public function testGetOutOfRepresentationDateScenario8(): void
    {
        $this->entity->setVehicleType(new RefData(RefData::APP_VEHICLE_TYPE_HGV));

        /* @var $s4DonorLicence Licence */
        $s4DonorLicence = $this->instantiate(Licence::class);
        $oc1 = new OperatingCentre();
        $oc2 = new OperatingCentre();
        $loc1 = new \Dvsa\Olcs\Api\Entity\Licence\LicenceOperatingCentre($s4DonorLicence, $oc1);
        $loc1->setNoOfVehiclesRequired(4);
        $loc2 = new \Dvsa\Olcs\Api\Entity\Licence\LicenceOperatingCentre($s4DonorLicence, $oc2);
        $loc2->setNoOfVehiclesRequired(4);

        $s4DonorLicence->addOperatingCentres($loc1)
            ->addOperatingCentres($loc2);

        $s4 = new \Dvsa\Olcs\Api\Entity\Application\S4($this->entity, $s4DonorLicence);

        $appLicence = $this->instantiate(Licence::class);
        $oc11 = new OperatingCentre();
        $oc12 = new OperatingCentre();
        $loc11 = new \Dvsa\Olcs\Api\Entity\Licence\LicenceOperatingCentre($s4DonorLicence, $oc11);
        $loc11->setNoOfVehiclesRequired(4);
        $loc12 = new \Dvsa\Olcs\Api\Entity\Licence\LicenceOperatingCentre($s4DonorLicence, $oc12);
        $loc12->setNoOfVehiclesRequired(1);

        $appLicence->addOperatingCentres($loc11)
            ->addOperatingCentres($loc12);

        $this->entity->setLicence($appLicence);

        $aoc1 = new ApplicationOperatingCentre($this->entity, $oc1);
        $aoc1->setAction('A')
            ->setS4($s4)
            ->setNoOfVehiclesRequired(4);
        $this->entity->addOperatingCentres($aoc1);

        $aoc2 = new ApplicationOperatingCentre($this->entity, $oc11);
        $aoc2->setAction('U')
            ->setNoOfVehiclesRequired(6);
        $this->entity->addOperatingCentres($aoc2);

        $aoc3 = new ApplicationOperatingCentre($this->entity, $oc12);
        $aoc3->setAction('U')
            ->setAdPlacedDate('2015-04-20')
            ->setNoOfVehiclesRequired(3);
        $this->entity->addOperatingCentres($aoc3);

        $oorDate = $this->entity->getOutOfRepresentationDate();

        $this->assertEquals('Unknown', $oorDate);
    }

    /**
     * A goods variation application with one S4 operating centre and two other operating centres with
     * vehicle increases including the S4 but with missing advertisement date
     * @see https://jira.i-env.net/browse/OLCS-8520
     */
    public function testGetOutOfRepresentationDateScenario9(): void
    {
        $this->entity->setVehicleType(new RefData(RefData::APP_VEHICLE_TYPE_HGV));

        /* @var $s4DonorLicence Licence */
        $s4DonorLicence = $this->instantiate(Licence::class);
        $oc1 = new OperatingCentre();
        $loc1 = new \Dvsa\Olcs\Api\Entity\Licence\LicenceOperatingCentre($s4DonorLicence, $oc1);
        $loc1->setNoOfVehiclesRequired(2);

        $s4DonorLicence->addOperatingCentres($loc1);

        $s4 = new \Dvsa\Olcs\Api\Entity\Application\S4($this->entity, $s4DonorLicence);

        $appLicence = $this->instantiate(Licence::class);
        $oc11 = new OperatingCentre();
        $oc12 = new OperatingCentre();
        $loc11 = new \Dvsa\Olcs\Api\Entity\Licence\LicenceOperatingCentre($s4DonorLicence, $oc11);
        $loc11->setNoOfVehiclesRequired(4);
        $loc12 = new \Dvsa\Olcs\Api\Entity\Licence\LicenceOperatingCentre($s4DonorLicence, $oc12);
        $loc12->setNoOfVehiclesRequired(1);

        $appLicence->addOperatingCentres($loc11)
            ->addOperatingCentres($loc12);

        $this->entity->setLicence($appLicence);

        $aoc1 = new ApplicationOperatingCentre($this->entity, $oc1);
        $aoc1->setAction('A')
            ->setS4($s4)
            ->setNoOfVehiclesRequired(6);
        $this->entity->addOperatingCentres($aoc1);

        $aoc2 = new ApplicationOperatingCentre($this->entity, $oc11);
        $aoc2->setAction('U')
            ->setAdPlacedDate('2015-04-21')
            ->setNoOfVehiclesRequired(6);
        $this->entity->addOperatingCentres($aoc2);

        $aoc3 = new ApplicationOperatingCentre($this->entity, $oc12);
        $aoc3->setAction('U')
            ->setAdPlacedDate('2015-04-20')
            ->setNoOfVehiclesRequired(3);
        $this->entity->addOperatingCentres($aoc3);

        $oorDate = $this->entity->getOutOfRepresentationDate();

        $this->assertEquals('Unknown', $oorDate);
    }

    /**
     * A goods variation application with one S4 operating centre and two other operating centres with advertising dates
     * @see https://jira.i-env.net/browse/OLCS-8520
     */
    public function testGetOutOfRepresentationDateScenario10(): void
    {
        $this->entity->setVehicleType(new RefData(RefData::APP_VEHICLE_TYPE_HGV));

        /* @var $s4DonorLicence Licence */
        $s4DonorLicence = $this->instantiate(Licence::class);
        $oc1 = new OperatingCentre();
        $loc1 = new \Dvsa\Olcs\Api\Entity\Licence\LicenceOperatingCentre($s4DonorLicence, $oc1);
        $loc1->setNoOfVehiclesRequired(2);

        $s4DonorLicence->addOperatingCentres($loc1);

        $s4 = new \Dvsa\Olcs\Api\Entity\Application\S4($this->entity, $s4DonorLicence);

        $appLicence = $this->instantiate(Licence::class);
        $oc11 = new OperatingCentre();
        $oc12 = new OperatingCentre();
        $loc11 = new \Dvsa\Olcs\Api\Entity\Licence\LicenceOperatingCentre($s4DonorLicence, $oc11);
        $loc11->setNoOfVehiclesRequired(4);
        $loc12 = new \Dvsa\Olcs\Api\Entity\Licence\LicenceOperatingCentre($s4DonorLicence, $oc12);
        $loc12->setNoOfVehiclesRequired(1);

        $appLicence->addOperatingCentres($loc11)
            ->addOperatingCentres($loc12);

        $this->entity->setLicence($appLicence);

        $aoc1 = new ApplicationOperatingCentre($this->entity, $oc1);
        $aoc1->setAction('A')
            ->setS4($s4)
            ->setAdPlaced(ApplicationOperatingCentre::AD_UPLOAD_NOW)
            ->setAdPlacedDate('2015-04-21')
            ->setNoOfVehiclesRequired(6);
        $this->entity->addOperatingCentres($aoc1);

        $aoc2 = new ApplicationOperatingCentre($this->entity, $oc11);
        $aoc2->setAction('U')
            ->setAdPlaced(ApplicationOperatingCentre::AD_UPLOAD_NOW)
            ->setAdPlacedDate('2015-04-19')
            ->setNoOfVehiclesRequired(6);
        $this->entity->addOperatingCentres($aoc2);

        $aoc3 = new ApplicationOperatingCentre($this->entity, $oc12);
        $aoc3->setAction('U')
            ->setAdPlaced(ApplicationOperatingCentre::AD_UPLOAD_NOW)
            ->setAdPlacedDate('2015-04-20')
            ->setNoOfVehiclesRequired(3);
        $this->entity->addOperatingCentres($aoc3);

        $oorDate = $this->entity->getOutOfRepresentationDate();

        $this->assertEquals(new DateTime('2015-05-12'), $oorDate);
    }

    public function testGetOutOfRepresentationDatePsv(): void
    {
        $this->entity->setVehicleType(new RefData(RefData::APP_VEHICLE_TYPE_PSV));

        $oorDate = $this->entity->getOutOfRepresentationDate();

        $this->assertEquals(Entity::NOT_APPLICABLE, $oorDate);
    }

    public function testGetOutOfRepresentationDateLgOnly(): void
    {
        $this->entity->setVehicleType(new RefData(RefData::APP_VEHICLE_TYPE_LGV));

        $oorDate = $this->entity->getOutOfRepresentationDate();

        $this->assertEquals(Entity::NOT_APPLICABLE, $oorDate);
    }

    public function testGetOutOfRepresentationDateApplicationNoOcs(): void
    {
        $this->entity->setVehicleType(new RefData(RefData::APP_VEHICLE_TYPE_HGV));

        $aoc = m::mock(ApplicationOperatingCentre::class)->makePartial();
        $aoc->setAction('D');
        $this->entity->addOperatingCentres($aoc);

        $oorDate = $this->entity->getOutOfRepresentationDate();

        $this->assertEquals('Unknown', $oorDate);
    }

    public function testGetOutOfRepresentationDateVariationNoOcs(): void
    {
        $this->entity->setVehicleType(new RefData(RefData::APP_VEHICLE_TYPE_HGV));
        $this->entity->setIsVariation(1);

        $aoc = m::mock(ApplicationOperatingCentre::class)->makePartial();
        $aoc->setAction('D');
        $this->entity->addOperatingCentres($aoc);

        $this->assertEquals(Entity::NOT_APPLICABLE, $this->entity->getOutOfRepresentationDate());
    }

    /**
     * https://jira.i-env.net/browse/OLCS-10588 Scenario 1
     */
    public function testGetOutOfOppositionDateOlcs10588Scenario1(): void
    {
        $this->entity->setIsVariation(false);
        $this->entity->setGoodsOrPsv(new RefData(Licence::LICENCE_CATEGORY_GOODS_VEHICLE));

        $this->assertEquals(Entity::UNKNOWN, $this->entity->getOutOfOppositionDate());
    }

    /**
     * https://jira.i-env.net/browse/OLCS-10588 Scenario 2
     */
    public function testGetOutOfOppositionDateOlcs10588Scenario2(): void
    {
        $this->entity->setIsVariation(false);
        $this->entity->setGoodsOrPsv(new RefData(Licence::LICENCE_CATEGORY_PSV));

        $this->assertEquals(Entity::UNKNOWN, $this->entity->getOutOfOppositionDate());
    }

    /**
     * https://jira.i-env.net/browse/OLCS-10588 Scenario 3
     */
    public function testGetOutOfOppositionDateOlcs10588Scenario3(): void
    {
        $this->entity->setIsVariation(false);
        $this->entity->setGoodsOrPsv(new RefData(Licence::LICENCE_CATEGORY_GOODS_VEHICLE));

        $publicationSection1 = new \Dvsa\Olcs\Api\Entity\Publication\PublicationSection();
        $publicationSection1->setId(1);

        /** @var Entities\Publication\Publication $publication1 */
        $publication1 = m::mock(Entities\Publication\Publication::class)->makePartial();
        $publication1->setPubDate('2015-10-05');

        /** @var Entities\Publication\PublicationLink $publicationLink1 */
        $publicationLink1 = new Entities\Publication\PublicationLink();
        $publicationLink1->setPublicationSection($publicationSection1)
            ->setPublication($publication1);

        $this->entity->addPublicationLinks($publicationLink1);

        $this->assertEquals(new \DateTime('2015-10-27'), $this->entity->getOutOfOppositionDate());
    }

    /**
     * https://jira.i-env.net/browse/OLCS-10588 Scenario 4
     */
    public function testGetOutOfOppositionDateOlcs10588Scenario4(): void
    {
        $this->entity->setIsVariation(false);
        $this->entity->setGoodsOrPsv(new RefData(Licence::LICENCE_CATEGORY_GOODS_VEHICLE));

        $s4 = new S4($this->entity, $this->entity->getLicence());
        $s4->setOutcome(new RefData(S4::STATUS_APPROVED));
        $this->entity->addS4s($s4);

        $publicationSection1 = new \Dvsa\Olcs\Api\Entity\Publication\PublicationSection();
        $publicationSection1->setId(16);

        /** @var Entities\Publication\Publication $publication1 */
        $publication1 = m::mock(Entities\Publication\Publication::class)->makePartial();
        $publication1->setPubDate('2015-10-05');

        $publicationLink1 = new Entities\Publication\PublicationLink();
        $publicationLink1->setPublicationSection($publicationSection1)
            ->setPublication($publication1);

        $this->entity->addPublicationLinks($publicationLink1);

        $this->assertEquals(new \DateTime('2015-10-27'), $this->entity->getOutOfOppositionDate());
    }

    /**
     * https://jira.i-env.net/browse/OLCS-10588 Scenario 5
     */
    public function testGetOutOfOppositionDateOlcs10588Scenario5(): void
    {
        $this->entity->setIsVariation(true);
        $this->entity->setGoodsOrPsv(new RefData(Licence::LICENCE_CATEGORY_PSV));

        $this->assertEquals(Entity::NOT_APPLICABLE, $this->entity->getOutOfOppositionDate());
    }

    /**
     * https://jira.i-env.net/browse/OLCS-10588 Scenario 6
     */
    public function testGetOutOfOppositionDateOlcs10588Scenario6(): void
    {
        $this->entity->setIsVariation(true);
        $this->entity->setGoodsOrPsv(new RefData(Licence::LICENCE_CATEGORY_GOODS_VEHICLE));

        $tma = new \Dvsa\Olcs\Api\Entity\Tm\TransportManagerApplication();
        $tma->setAction('A');

        $this->entity->addTransportManagers($tma);

        $this->assertEquals(Entity::NOT_APPLICABLE, $this->entity->getOutOfOppositionDate());
    }

    /**
     * https://jira.i-env.net/browse/OLCS-10588 Scenario 7
     */
    public function testGetOutOfOppositionDateOlcs10588Scenario7(): void
    {
        $this->entity->setIsVariation(true);
        $this->entity->setGoodsOrPsv(new RefData(Licence::LICENCE_CATEGORY_GOODS_VEHICLE));

        $aoc = new ApplicationOperatingCentre($this->entity, new OperatingCentre());
        $aoc->setAction('A');
        $aoc->setNoOfVehiclesRequired(2);
        $this->entity->addOperatingCentres($aoc);

        $publicationSection1 = new \Dvsa\Olcs\Api\Entity\Publication\PublicationSection();
        $publicationSection1->setId(3);

        /** @var  Entities\Publication\Publication $publication1 */
        $publication1 = m::mock(Entities\Publication\Publication::class)->makePartial();
        $publication1->setPubDate('2015-10-05');

        $publicationLink1 = new Entities\Publication\PublicationLink();
        $publicationLink1->setPublicationSection($publicationSection1)
            ->setPublication($publication1);

        $this->entity->addPublicationLinks($publicationLink1);

        $this->assertEquals(new \DateTime('2015-10-27'), $this->entity->getOutOfOppositionDate());
    }

    /**
     * https://jira.i-env.net/browse/OLCS-10588 Scenario 8
     */
    public function testGetOutOfOppositionDateOlcs10588Scenario8(): void
    {
        $this->entity->setIsVariation(true);
        $this->entity->setGoodsOrPsv(new RefData(Licence::LICENCE_CATEGORY_GOODS_VEHICLE));

        $oc = new OperatingCentre();
        $oc->setId(610);

        $loc = new \Dvsa\Olcs\Api\Entity\Licence\LicenceOperatingCentre($this->entity->getLicence(), $oc);
        $loc->setNoOfVehiclesRequired(1);
        $this->entity->getLicence()->addOperatingCentres($loc);

        $aoc = new ApplicationOperatingCentre($this->entity, $oc);
        $aoc->setAction('U');
        $aoc->setNoOfVehiclesRequired(2);
        $this->entity->addOperatingCentres($aoc);

        $this->assertEquals(Entity::UNKNOWN, $this->entity->getOutOfOppositionDate());
    }

    /**
     * https://jira.i-env.net/browse/OLCS-10588 Scenario 9
     */
    public function testGetOutOfOppositionDateOlcs10588Scenario9(): void
    {
        $this->entity->setIsVariation(true);
        $this->entity->setGoodsOrPsv(new RefData(Licence::LICENCE_CATEGORY_GOODS_VEHICLE));

        $s4 = new S4($this->entity, $this->entity->getLicence());
        $s4->setOutcome(new RefData(S4::STATUS_APPROVED));
        $s4->setIsTrueS4('N');
        $this->entity->addS4s($s4);

        $oc = new OperatingCentre();
        $oc->setId(610);

        $aoc = new ApplicationOperatingCentre($this->entity, $oc);
        $aoc->setAction('A');
        $aoc->setS4($s4);
        $aoc->setNoOfVehiclesRequired(2);
        $this->entity->addOperatingCentres($aoc);

        $publicationSection1 = new \Dvsa\Olcs\Api\Entity\Publication\PublicationSection();
        $publicationSection1->setId(17);

        /** @var Entities\Publication\Publication $publication1 */
        $publication1 = m::mock(Entities\Publication\Publication::class)->makePartial();
        $publication1->setPubDate('2015-10-05');

        $publicationLink1 = new Entities\Publication\PublicationLink();
        $publicationLink1->setPublicationSection($publicationSection1)
            ->setPublication($publication1);

        $this->entity->addPublicationLinks($publicationLink1);

        $this->assertEquals(new \DateTime('2015-10-27'), $this->entity->getOutOfOppositionDate());
    }

    /**
     * https://jira.i-env.net/browse/OLCS-10588 Scenario 10
     */
    public function testGetOutOfOppositionDateOlcs10588Scenario10(): void
    {
        $this->entity->setIsVariation(true);
        $this->entity->setGoodsOrPsv(new RefData(Licence::LICENCE_CATEGORY_GOODS_VEHICLE));

        $s4 = new S4($this->entity, $this->entity->getLicence());
        $s4->setIsTrueS4('Y');
        $s4->setOutcome(new RefData(S4::STATUS_APPROVED));
        $this->entity->addS4s($s4);

        $oc = new OperatingCentre();
        $oc->setId(610);

        $aoc = new ApplicationOperatingCentre($this->entity, $oc);
        $aoc->setAction('A');
        $aoc->setS4($s4);
        $aoc->setNoOfVehiclesRequired(2);
        $this->entity->addOperatingCentres($aoc);

        $this->assertEquals(Entity::NOT_APPLICABLE, $this->entity->getOutOfOppositionDate());
    }

    /**
     * HGV authorisation increased
     */
    public function testGetOutOfOppositionDateWhenHgvAuthorisationIncreased(): void
    {
        $this->entity->setIsVariation(true);
        $this->entity->setGoodsOrPsv(new RefData(Licence::LICENCE_CATEGORY_GOODS_VEHICLE));
        $this->entity->updateTotAuthHgvVehicles(10);

        $publicationSection1 = new \Dvsa\Olcs\Api\Entity\Publication\PublicationSection();
        $publicationSection1->setId(17);

        /** @var Entities\Publication\Publication $publication1 */
        $publication1 = m::mock(Entities\Publication\Publication::class)->makePartial();
        $publication1->setPubDate('2015-10-05');

        $publicationLink1 = new Entities\Publication\PublicationLink();
        $publicationLink1->setPublicationSection($publicationSection1)
            ->setPublication($publication1);

        $this->entity->addPublicationLinks($publicationLink1);

        $this->assertEquals(new \DateTime('2015-10-27'), $this->entity->getOutOfOppositionDate());
    }

    /**
     * LGV authorisation increased
     */
    public function testGetOutOfOppositionDateWhenLgvAuthorisationIncreased(): void
    {
        $this->entity->setIsVariation(true);
        $this->entity->setGoodsOrPsv(new RefData(Licence::LICENCE_CATEGORY_GOODS_VEHICLE));
        $this->entity->updateTotAuthLgvVehicles(10);

        $publicationSection1 = new \Dvsa\Olcs\Api\Entity\Publication\PublicationSection();
        $publicationSection1->setId(17);

        /** @var Entities\Publication\Publication $publication1 */
        $publication1 = m::mock(Entities\Publication\Publication::class)->makePartial();
        $publication1->setPubDate('2015-10-05');

        $publicationLink1 = new Entities\Publication\PublicationLink();
        $publicationLink1->setPublicationSection($publicationSection1)
            ->setPublication($publication1);

        $this->entity->addPublicationLinks($publicationLink1);

        $this->assertEquals(new \DateTime('2015-10-27'), $this->entity->getOutOfOppositionDate());
    }

    /**
     * Trailers authorisation increased
     */
    public function testGetOutOfOppositionDateWhenTrailersAuthorisationIncreased(): void
    {
        $this->entity->setIsVariation(true);
        $this->entity->setGoodsOrPsv(new RefData(Licence::LICENCE_CATEGORY_GOODS_VEHICLE));
        $this->entity->setTotAuthTrailers(10);

        $publicationSection1 = new \Dvsa\Olcs\Api\Entity\Publication\PublicationSection();
        $publicationSection1->setId(17);

        /** @var Entities\Publication\Publication $publication1 */
        $publication1 = m::mock(Entities\Publication\Publication::class)->makePartial();
        $publication1->setPubDate('2015-10-05');

        $publicationLink1 = new Entities\Publication\PublicationLink();
        $publicationLink1->setPublicationSection($publicationSection1)
            ->setPublication($publication1);

        $this->entity->addPublicationLinks($publicationLink1);

        $this->assertEquals(new \DateTime('2015-10-27'), $this->entity->getOutOfOppositionDate());
    }

    /**
     * It test NOT REACHABLE condition, added for coverage
     */
    public function testGetOutOfOppositionDateGoodsVarNotAppl(): void
    {
        /** @var Entity $sut */
        $sut = m::mock(Entity::class)->makePartial()
            ->shouldAllowMockingProtectedMethods()
            ->shouldReceive('isGoods')->withNoArgs()->once()->andReturn(true)
            ->shouldReceive('isVariation')->withNoArgs()->once()->andReturn(true)
            ->shouldReceive('isPublishable')->withNoArgs()->once()->andReturn(true)
            ->shouldReceive('hasApprovedTrueS4')->withNoArgs()->once()->andReturn(false)
            ->shouldReceive('hasIncreaseInOperatingCentre')->withNoArgs()->once()->andReturn(false)
            ->shouldReceive('isRealUpgrade')->withNoArgs()->once()->andReturn(false)
            ->shouldReceive('hasHgvAuthorisationIncreased')->withNoArgs()->once()->andReturn(false)
            ->shouldReceive('hasLgvAuthorisationIncreased')->withNoArgs()->once()->andReturn(false)
            ->shouldReceive('hasAuthTrailersIncrease')->withNoArgs()->once()->andReturn(false)
            ->getMock();
        $operatingCentresAdded = m::mock();
        $sut->expects('getOperatingCentresAdded')->withNoArgs()->andReturn($operatingCentresAdded);
        $operatingCentresAdded->expects('count')->withNoArgs()->andReturn(0);

        $this->assertEquals(Entity::NOT_APPLICABLE, $sut->getOutOfOppositionDate());
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('providerDatesAsString')]
    public function testGetOutOfOppositionDateAsString(mixed $input, mixed $expected): void
    {
        /** @var Entity $application */
        $application = m::mock(Entity::class)->makePartial();

        $application->expects('getOutOfOppositionDate')->withNoArgs()
            ->andReturn($input);

        $oooDate = $application->getOutOfOppositionDateAsString();
        $this->assertEquals($expected, $oooDate);
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('providerDatesAsString')]
    public function testGetOutOfRepresentationDateAsString(mixed $input, mixed $expected): void
    {
        /** @var Entity $application */
        $application = m::mock(Entity::class)->makePartial();

        $application->expects('getOutOfRepresentationDate')->withNoArgs()
            ->andReturn($input);

        $oorDate = $application->getOutOfRepresentationDateAsString();
        $this->assertEquals($expected, $oorDate);
    }

    public static function providerDatesAsString(): \Iterator
    {
        yield [Entity::NOT_APPLICABLE, Entity::NOT_APPLICABLE];
        yield [new DateTime('2015-01-01'), '01 Jan 2015'];
        yield [Entity::UNKNOWN, Entity::UNKNOWN];
        yield ['', ''];
        yield [null, ''];
    }

    public function testHasActiveS4(): void
    {
        $mockS4 = m::mock(Entities\Application\S4::class);

        /** @var Entity $sut */
        $sut = m::mock(Entity::class)->makePartial()
            ->shouldReceive('getActiveS4s')->withNoArgs()->once()->andReturn([$mockS4, clone $mockS4])
            ->getMock();

        $this->assertTrue($sut->hasActiveS4());
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('canHaveCommunityLicencesProvider')]
    public function testCanHaveCommunityLicences(mixed $isStandardInternational, mixed $isPsv, mixed $isRestricted, mixed $expected): void
    {
        /** @var Entity $application */
        $application = m::mock(Entity::class)->makePartial();
        $application->shouldReceive('isPsv')->withNoArgs()
            ->andReturn($isPsv)
            ->shouldReceive('isStandardInternational')->withNoArgs()->once()
            ->andReturn($isStandardInternational)
            ->shouldReceive('isRestricted')->withNoArgs()
            ->andReturn($isRestricted);

        $this->assertEquals($expected, $application->canHaveCommunityLicences());
    }

    public function testGetDeltaAocByOc(): void
    {
        /** @var OperatingCentre $oc */
        $oc = m::mock(OperatingCentre::class)->makePartial();
        /** @var OperatingCentre $oc2 */
        $oc2 = m::mock(OperatingCentre::class)->makePartial();

        /** @var ApplicationOperatingCentre $aoc */
        $aoc = m::mock(ApplicationOperatingCentre::class)->makePartial();
        $aoc->setOperatingCentre($oc);

        /** @var ApplicationOperatingCentre $aoc2 */
        $aoc2 = m::mock(ApplicationOperatingCentre::class)->makePartial();
        $aoc2->setOperatingCentre($oc2);

        $ocs = new ArrayCollection();
        $ocs->add($aoc);
        $ocs->add($aoc2);

        /** @var Entity $application */
        $application = $this->instantiate(Entity::class);
        $application->setOperatingCentres($ocs);

        /** @var ArrayCollection $collection */
        $collection = $application->getDeltaAocByOc($oc);

        $this->assertCount(1, $collection);
        $this->assertSame($aoc, $collection->first());
    }

    public function testGetActiveS4s(): void
    {
        /** @var RefData $approved */
        $approved = m::mock(RefData::class)->makePartial();
        $approved->setId(S4::STATUS_APPROVED);

        $refused = m::mock(RefData::class)->makePartial();
        $refused->setId(S4::STATUS_REFUSED);

        /** @var S4 $s41 */
        $s41 = m::mock(S4::class)->makePartial();
        $s41->setOutcome(null);
        /** @var S4 $s42 */
        $s42 = m::mock(S4::class)->makePartial();
        $s41->setOutcome($approved);
        /** @var S4 $s43 */
        $s43 = m::mock(S4::class)->makePartial();
        $s43->setOutcome($refused);

        $s4s = new ArrayCollection();
        $s4s->add($s41);
        $s4s->add($s42);
        $s4s->add($s43);

        /** @var Entity $application */
        $application = $this->instantiate(Entity::class);

        $application->setS4s($s4s);

        $active = $application->getActiveS4s();

        $this->assertCount(2, $active);
        $this->assertContains($s42, $active);
        $this->assertNotContains($s43, $active);
        $this->assertContains($s41, $active);
    }

    public function testIsNew(): void
    {
        /** @var Entity $application */
        $application = $this->instantiate(Entity::class);

        $application->setIsVariation(true);
        $this->assertFalse($application->isNew());

        $application->setIsVariation(false);
        $this->assertTrue($application->isNew());
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpIsNi')]
    public function testIsNi(mixed $niFlag, mixed $expected): void
    {
        $sut = m::mock(Entity::class)->makePartial();

        $sut->setNiFlag($niFlag);

        $this->assertEquals($expected, $sut->isNi());
    }

    public static function dpIsNi(): \Iterator
    {
        yield ['Y', true];
        yield ['N', false];
        yield [null, false];
    }

    public function testIsRestricted(): void
    {
        /** @var RefData $sr */
        $sr = m::mock(RefData::class)->makePartial();
        $sr->setId(Licence::LICENCE_TYPE_SPECIAL_RESTRICTED);

        /** @var RefData $r */
        $r = m::mock(RefData::class)->makePartial();
        $r->setId(Licence::LICENCE_TYPE_RESTRICTED);

        /** @var Entity $application */
        $application = $this->instantiate(Entity::class);

        $this->assertFalse($application->isRestricted());

        $application->setLicenceType($sr);
        $this->assertFalse($application->isRestricted());

        $application->setLicenceType($r);
        $this->assertTrue($application->isRestricted());
    }

    public function testIsStandardNational(): void
    {
        /** @var RefData $sn */
        $sn = m::mock(RefData::class)->makePartial();
        $sn->setId(Licence::LICENCE_TYPE_STANDARD_NATIONAL);

        /** @var Entity $application */
        $application = $this->instantiate(Entity::class);

        $this->assertFalse($application->isStandardNational());

        $application->setLicenceType($sn);
        $this->assertTrue($application->isStandardNational());
    }

    public function testIsStandardInternational(): void
    {
        /** @var RefData $sn */
        $sn = m::mock(RefData::class)->makePartial();
        $sn->setId(Licence::LICENCE_TYPE_STANDARD_NATIONAL);

        /** @var RefData $si */
        $si = m::mock(RefData::class)->makePartial();
        $si->setId(Licence::LICENCE_TYPE_STANDARD_INTERNATIONAL);

        /** @var Entity $application */
        $application = $this->instantiate(Entity::class);

        $this->assertFalse($application->isStandardInternational());

        $application->setLicenceType($sn);
        $this->assertFalse($application->isStandardInternational());

        $application->setLicenceType($si);
        $this->assertTrue($application->isStandardInternational());
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpZeroCoalesced')]
    public function testGetTotAuthHgvVehiclesZeroCoalesced(mixed $totAuthHgvVehicles, mixed $expected): void
    {
        $application = m::mock(Entity::class)->makePartial();
        $application->expects('getTotAuthHgvVehicles')
            ->withNoArgs()
            ->andReturn($totAuthHgvVehicles);

        $this->assertEquals(
            $expected,
            $application->getTotAuthHgvVehiclesZeroCoalesced()
        );
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpZeroCoalesced')]
    public function testGetTotAuthLgvVehiclesZeroCoalesced(mixed $totAuthLgvVehicles, mixed $expected): void
    {
        $application = m::mock(Entity::class)->makePartial();
        $application->expects('getTotAuthLgvVehicles')
            ->withNoArgs()
            ->andReturn($totAuthLgvVehicles);

        $this->assertEquals(
            $expected,
            $application->getTotAuthLgvVehiclesZeroCoalesced()
        );
    }

    public static function dpZeroCoalesced(): \Iterator
    {
        yield [9, 9];
        yield [null, 0];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpCanHaveLgv')]
    public function testCanHaveLgv(mixed $vehicleType, mixed $expected): void
    {
        $application = m::mock(Entity::class)->makePartial();
        $application->setVehicleType(new RefData($vehicleType));

        $this->assertEquals(
            $expected,
            $application->canHaveLgv()
        );
    }

    public static function dpCanHaveLgv(): \Iterator
    {
        yield [RefData::APP_VEHICLE_TYPE_HGV, false];
        yield [RefData::APP_VEHICLE_TYPE_LGV, true];
        yield [RefData::APP_VEHICLE_TYPE_MIXED, true];
        yield [RefData::APP_VEHICLE_TYPE_PSV, false];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpMustHaveLgv')]
    public function testMustHaveLgv(mixed $vehicleType, mixed $expected): void
    {
        $application = m::mock(Entity::class)->makePartial();
        $application->setVehicleType(new RefData($vehicleType));

        $this->assertEquals(
            $expected,
            $application->mustHaveLgv()
        );
    }

    public static function dpMustHaveLgv(): \Iterator
    {
        yield [RefData::APP_VEHICLE_TYPE_HGV, false];
        yield [RefData::APP_VEHICLE_TYPE_LGV, true];
        yield [RefData::APP_VEHICLE_TYPE_MIXED, false];
        yield [RefData::APP_VEHICLE_TYPE_PSV, false];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpIsLgv')]
    public function testIsLgv(mixed $vehicleType, mixed $expected): void
    {
        $application = m::mock(Entity::class)->makePartial();
        $application->setVehicleType(new RefData($vehicleType));

        $this->assertEquals(
            $expected,
            $application->isLgv()
        );
    }

    public static function dpIsLgv(): \Iterator
    {
        yield [RefData::APP_VEHICLE_TYPE_HGV, false];
        yield [RefData::APP_VEHICLE_TYPE_LGV, true];
        yield [RefData::APP_VEHICLE_TYPE_MIXED, false];
        yield [RefData::APP_VEHICLE_TYPE_PSV, false];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpCanHaveHgv')]
    public function testCanHaveHgv(mixed $vehicleType, mixed $expected): void
    {
        $application = m::mock(Entity::class)->makePartial();
        $application->setVehicleType(new RefData($vehicleType));

        $this->assertEquals(
            $expected,
            $application->canHaveHgv()
        );
    }

    public static function dpCanHaveHgv(): \Iterator
    {
        yield [RefData::APP_VEHICLE_TYPE_HGV, true];
        yield [RefData::APP_VEHICLE_TYPE_LGV, false];
        yield [RefData::APP_VEHICLE_TYPE_MIXED, true];
        yield [RefData::APP_VEHICLE_TYPE_PSV, true];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpCanHaveOperatingCentre')]
    public function testCanHaveOperatingCentre(mixed $vehicleType, mixed $expected): void
    {
        $application = m::mock(Entity::class)->makePartial();
        $application->setVehicleType(new RefData($vehicleType));

        $this->assertEquals(
            $expected,
            $application->canHaveOperatingCentre()
        );
    }

    public static function dpCanHaveOperatingCentre(): \Iterator
    {
        yield [RefData::APP_VEHICLE_TYPE_HGV, true];
        yield [RefData::APP_VEHICLE_TYPE_LGV, false];
        yield [RefData::APP_VEHICLE_TYPE_MIXED, true];
        yield [RefData::APP_VEHICLE_TYPE_PSV, true];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpMustHaveOperatingCentre')]
    public function testMustHaveOperatingCentre(mixed $vehicleType, mixed $expected): void
    {
        $application = m::mock(Entity::class)->makePartial();
        $application->setVehicleType(new RefData($vehicleType));

        $this->assertEquals(
            $expected,
            $application->mustHaveOperatingCentre()
        );
    }

    public static function dpMustHaveOperatingCentre(): \Iterator
    {
        yield [RefData::APP_VEHICLE_TYPE_HGV, true];
        yield [RefData::APP_VEHICLE_TYPE_LGV, false];
        yield [RefData::APP_VEHICLE_TYPE_MIXED, true];
        yield [RefData::APP_VEHICLE_TYPE_PSV, true];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpCanHaveTrailer')]
    public function testCanHaveTrailer(mixed $vehicleType, mixed $expected): void
    {
        $application = m::mock(Entity::class)->makePartial();
        $application->setVehicleType(new RefData($vehicleType));

        $this->assertEquals(
            $expected,
            $application->canHaveTrailer()
        );
    }

    public static function dpCanHaveTrailer(): \Iterator
    {
        yield [RefData::APP_VEHICLE_TYPE_HGV, true];
        yield [RefData::APP_VEHICLE_TYPE_LGV, false];
        yield [RefData::APP_VEHICLE_TYPE_MIXED, true];
        yield [RefData::APP_VEHICLE_TYPE_PSV, false];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpHasHgvLgvAuthorisationIncreased')]
    public function testHasHgvAuthorisationIncreased(
        mixed $isVariation,
        mixed $variationAuthorisation,
        mixed $licenceAuthorisation,
        mixed $expected
    ): void {
        $application = m::mock(Entity::class)->makePartial();
        $application->expects('isVariation')
            ->withNoArgs()
            ->andReturn($isVariation);
        $application->shouldReceive('getTotAuthHgvVehiclesZeroCoalesced')
            ->withNoArgs()
            ->andReturn($variationAuthorisation);
        $licence = m::mock();
        $application->shouldReceive('getLicence')->withNoArgs()->zeroOrMoreTimes()->andReturn($licence);
        $licence->shouldReceive('getTotAuthHgvVehiclesZeroCoalesced')
            ->withNoArgs()
            ->andReturn($licenceAuthorisation);

        $this->assertEquals(
            $expected,
            $application->hasHgvAuthorisationIncreased()
        );
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpHasHgvLgvAuthorisationIncreased')]
    public function testHasLgvAuthorisationIncreased(
        mixed $isVariation,
        mixed $variationAuthorisation,
        mixed $licenceAuthorisation,
        mixed $expected
    ): void {
        $application = m::mock(Entity::class)->makePartial();
        $application->expects('isVariation')
            ->withNoArgs()
            ->andReturn($isVariation);
        $application->shouldReceive('getTotAuthLgvVehiclesZeroCoalesced')
            ->withNoArgs()
            ->andReturn($variationAuthorisation);
        $licence = m::mock();
        $application->shouldReceive('getLicence')->withNoArgs()->zeroOrMoreTimes()->andReturn($licence);
        $licence->shouldReceive('getTotAuthLgvVehiclesZeroCoalesced')
            ->withNoArgs()
            ->andReturn($licenceAuthorisation);

        $this->assertEquals(
            $expected,
            $application->hasLgvAuthorisationIncreased()
        );
    }

    public static function dpHasHgvLgvAuthorisationIncreased(): \Iterator
    {
        yield [true, 4, 6, false];
        yield [true, 5, 6, false];
        yield [true, 8, 8, false];
        yield [true, 9, 8, true];
        yield [true, 11, 9, true];
        yield [false, 4, 6, false];
        yield [false, 5, 6, false];
        yield [false, 8, 8, false];
        yield [false, 9, 8, false];
        yield [false, 11, 9, false];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpHasLgvAuthorisationChangedFromNullToNumeric')]
    public function testHasLgvAuthorisationChangedFromNullToNumeric(mixed $licenceLgvAuth, mixed $variationLgvAuth, mixed $expected): void
    {
        $licence = m::mock(Licence::class)->makePartial();
        $licence->setTotAuthLgvVehicles($licenceLgvAuth);

        $application = m::mock(Entity::class)->makePartial();
        $application->expects('isVariation')
            ->withNoArgs()
            ->andReturnTrue();
        $application->setLicence($licence);
        $application->setTotAuthLgvVehicles($variationLgvAuth);

        $this->assertEquals(
            $expected,
            $application->hasLgvAuthorisationChangedFromNullToNumeric()
        );
    }

    public static function dpHasLgvAuthorisationChangedFromNullToNumeric(): \Iterator
    {
        yield [null, null, false];
        yield [0, 0, false];
        yield [0, 1, false];
        yield [null, 0, true];
        yield [null, 1, true];
    }

    public function testHasLgvAuthorisationChangedFromNullToNumericException(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage(
            'hasLgvAuthorisationChangedFromNullToNumeric is only applicable in a variation context'
        );

        $application = m::mock(Entity::class)->makePartial();
        $application->expects('isVariation')
            ->withNoArgs()
            ->andReturnFalse();

        $application->hasLgvAuthorisationChangedFromNullToNumeric();
    }

    public function testGetLatestPublication(): void
    {
        $publDate1 = '2010-11-12';
        $publDate2 = '2011-12-13';

        //  publication with invalid section
        /** @var Entities\Publication\Publication $mockPub */
        $mockPub = m::mock(Entities\Publication\Publication::class);
        $pubLinkInvalicSection = new Entities\Publication\PublicationLink()
            ->setPublicationSection(
                new Entities\Publication\PublicationSection()
                    ->setId('INVALID_SECTION')
            )
            ->setPublication($mockPub);

        //  publication with lower date
        /** @var Entities\Publication\Publication $mockPub1 */
        $mockPub1 = m::mock(Entities\Publication\Publication::class)
            ->shouldReceive('getPubDate')->withNoArgs()->once()->andReturn($publDate1)
            ->getMock();

        $pubLinkLose = new Entities\Publication\PublicationLink();
        $pubLinkLose
            ->setPublicationSection(
                new Entities\Publication\PublicationSection()
                    ->setId(Entities\Publication\PublicationSection::APP_NEW_SECTION)
            )
            ->setPublication($mockPub1);

        //  publication with higher date
        /** @var Entities\Publication\Publication $mockWin */
        $mockWin = m::mock(Entities\Publication\Publication::class)
            ->shouldReceive('getPubDate')->withNoArgs()->times(2)->andReturn($publDate2)
            ->getMock();

        $pubLinkWin = new Entities\Publication\PublicationLink()
            ->setPublicationSection(
                new Entities\Publication\PublicationSection()
                    ->setId(Entities\Publication\PublicationSection::APP_NEW_SECTION)
            )
            ->setPublication($mockWin);

        //  check return value
        /** @var Entity $sut */
        $sut = $this->instantiate(Entity::class);
        $sut->setPublicationLinks(new ArrayCollection([$pubLinkInvalicSection, $pubLinkLose, $pubLinkWin]));

        $this->assertEquals($publDate2, $sut->determinePublishedDate());
    }

    public function testGetActiveVehiclesCount(): void
    {
        /** @var Entity $application */
        $application = m::mock(Entity::class)->makePartial();

        $activeLicenceVehicles = m::mock();
        $application->expects('getActiveLicenceVehicles')->withNoArgs()->andReturn($activeLicenceVehicles);
        $activeLicenceVehicles->expects('count')->withNoArgs()
            ->andReturn(10);

        $this->assertEquals(10, $application->getActiveLicenceVehiclesCount());
    }

    public static function canHaveCommunityLicencesProvider(): \Iterator
    {
        yield 'Goods SI' => [
            true,
            false,
            false,
            true
        ];
        yield 'PSV SI' => [
            true,
            true,
            false,
            true
        ];
        yield 'PSV R' => [
            false,
            true,
            true,
            true
        ];
        yield 'PSV Non R' => [
            false,
            true,
            false,
            false
        ];
    }

    /**
     * @param string $categoryId 'lcat_psv'|'lcat_gv'
     * @param string $expected 'O'|'P'
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('categoryPrefixDp')]
    public function testGetCategoryPrefix(mixed $categoryId, mixed $expected): void
    {
        $category = new RefData($categoryId);

        $application = $this->instantiate(Entity::class);
        $application->setGoodsOrPsv($category);

        $this->assertEquals($expected, $application->getCategoryPrefix());
    }

    public static function categoryPrefixDp(): \Iterator
    {
        yield [Licence::LICENCE_CATEGORY_PSV, 'P'];
        yield [Licence::LICENCE_CATEGORY_GOODS_VEHICLE, 'O'];
    }

    public function testDeterminePublicationNrDateOk(): void
    {
        $publNo = 8888;
        $publDate = '2010-11-12';

        /** @var Entities\Publication\Publication $mockPub */
        $mockPub = m::mock(Entities\Publication\Publication::class)
            ->shouldReceive('getPublicationNo')->withNoArgs()->once()->andReturn($publNo)
            ->shouldReceive('getPubDate')->withNoArgs()->once()->andReturn($publDate)
            ->getMock();

        $pubLink = new Entities\Publication\PublicationLink();
        $pubLink
            ->setPublicationSection(
                new Entities\Publication\PublicationSection()
                    ->setId(Entities\Publication\PublicationSection::APP_NEW_SECTION)
            )
            ->setPublication($mockPub);

        //  check return value
        /** @var Entity $sut */
        $sut = $this->instantiate(Entity::class);
        $sut->setPublicationLinks(new ArrayCollection([$pubLink]));

        $this->assertEquals($publNo, $sut->determinePublicationNo());
        $this->assertEquals($publDate, $sut->determinePublishedDate());

        //  check return null
        $sut->setPublicationLinks(new ArrayCollection([]));

        $this->assertNull($sut->determinePublicationNo());
        $this->assertNull($sut->determinePublishedDate());
    }

    public function testHasOpposition(): void
    {
        $mockCase = m::mock(Entities\Cases\Cases::class)
            ->shouldReceive('getOppositions')->withNoArgs()->once()->andReturn([1, 2])
            ->getMock();

        //  check true
        /** @var Entity $sut */
        $sut = $this->instantiate(Entity::class);
        $sut->setCases(new ArrayCollection([$mockCase]));

        $this->assertTrue($sut->hasOpposition());

        //  check False
        $mockCase = m::mock(Entities\Cases\Cases::class)
            ->shouldReceive('getOppositions')->withNoArgs()->once()->andReturn([])
            ->getMock();

        $sut->setCases(new ArrayCollection([$mockCase]));

        $this->assertFalse($sut->hasOpposition());

        //  check False
        $sut->setCases(new ArrayCollection([]));

        $this->assertFalse($sut->hasOpposition());
    }

    public function testGetOtherActiveLicencesForOrganisation(): void
    {
        $licence1 = m::mock(Licence::class)->makePartial()->setId(7);
        $licence2 = m::mock(Licence::class)->makePartial()->setId(8);
        $organisationLicences = m::mock(ArrayCollection::class)
            ->shouldReceive('toArray')->withNoArgs()
            ->once()
            ->andReturn([$licence1, $licence2])
            ->getMock();
        $organisation = m::mock();
        $licence1->shouldReceive('getOrganisation')->withNoArgs()->twice()->andReturn($organisation);
        $organisation->shouldReceive('getActiveLicences')->withNoArgs()
            ->once()
            ->andReturn($organisationLicences);

        /** @var Entity $application */
        $application = $this->instantiate(Entity::class);
        $application->setLicence($licence1);

        $this->assertEquals([$licence2], $application->getOtherActiveLicencesForOrganisation());
    }

    public function testGetOtherActiveLicencesForOrganisationNoActiveLics(): void
    {
        /** @var Entities\Licence\Licence $licence */
        $licence = m::mock(Entities\Licence\Licence::class);
        $organisation = m::mock();
        $licence->shouldReceive('getOrganisation')->withNoArgs()->twice()->andReturn($organisation);
        $organisation->shouldReceive('getActiveLicences')->withNoArgs()->once()->andReturn([]);

        /** @var Entity $application */
        $application = $this->instantiate(Entity::class);
        $application->setLicence($licence);

        $this->assertEquals([], $application->getOtherActiveLicencesForOrganisation());
    }

    public function testGetOtherActiveLicencesForOrganisationNull(): void
    {
        /** @var Entity $sut */
        $sut = $this->instantiate(Entity::class);
        $sut->setLicence(null);

        $this->assertNull($sut->getOtherActiveLicencesForOrganisation());
    }

    public function testGetActiveLicencesForOrganisation(): void
    {
        $activeLicences = m::mock(ArrayCollection::class);

        $sut = m::mock(Entity::class)->makePartial();
        $licence = m::mock();
        $sut->expects('getLicence')->withNoArgs()->andReturn($licence);
        $organisation = m::mock();
        $licence->expects('getOrganisation')->withNoArgs()->andReturn($organisation);
        $organisation->expects('getActiveLicences')
            ->withNoArgs()
            ->andReturn($activeLicences);

        $this->assertSame(
            $activeLicences,
            $sut->getActiveLicencesForOrganisation()
        );
    }

    public function testGetTrafficArea(): void
    {
        /** @var Entities\Licence\Licence $mockLic */
        $mockLic = m::mock(Entities\Licence\Licence::class)
            ->shouldReceive('getTrafficArea')->withNoArgs()->once()->andReturn('EXPECTED')
            ->getMock();

        $sut = new Entity($mockLic, new RefData(), false);

        $this->assertEquals('EXPECTED', $sut->getTrafficArea());
    }

    public function testGetOperatingCentresNetDelta(): void
    {
        /** @var Entity $application */
        $application = $this->instantiate(Entity::class);

        $aocs = new ArrayCollection();
        $application->setOperatingCentres($aocs);

        $this->assertEquals(0, $application->getOperatingCentresNetDelta());

        $application->getOperatingCentres()->add(
            m::mock(ApplicationOperatingCentre::class)->makePartial()->setAction('A')
        );
        $this->assertEquals(1, $application->getOperatingCentresNetDelta());

        $application->getOperatingCentres()->add(
            m::mock(ApplicationOperatingCentre::class)->makePartial()->setAction('A')
        );
        $this->assertEquals(2, $application->getOperatingCentresNetDelta());

        $application->getOperatingCentres()->add(
            m::mock(ApplicationOperatingCentre::class)->makePartial()->setAction('D')
        );
        $this->assertEquals(1, $application->getOperatingCentresNetDelta());
    }

    public function testSetTargetCompletionDateFromReceivedDate(): void
    {
        /** @var Entity $sut */
        $sut = $this->instantiate(Entity::class);

        $date = new \DateTime('2001-02-03T04:05:06');
        $sut->setReceivedDate($date);

        $sut->setTargetCompletionDateFromReceivedDate();

        $this->assertSame($date->modify('+8 week')->getTimestamp(), $sut->getTargetCompletionDate()->getTimestamp());
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('allowFeePaymentsProvider')]
    public function testAllowFeePayments(mixed $statusId, mixed $licenceStatusId, mixed $expected): void
    {
        /** @var Entity $application */
        $application = $this->instantiate(Entity::class);

        /** @var Organisation $organisation */
        $organisation = m::mock(Organisation::class);

        /** @var RefData $status */
        $status = m::mock(RefData::class)
            ->expects('getId')->withNoArgs()
            ->andReturn($statusId)
            ->getMock();
        /** @var RefData $licenceStatus */
        $licenceStatus = m::mock(RefData::class)
            ->shouldReceive('getId')->withNoArgs()
            ->andReturn($licenceStatusId)
            ->getMock();

        $licence = new Licence($organisation, $licenceStatus);

        $application->setStatus($status);
        $application->setLicence($licence);

        $this->assertEquals($expected, $application->allowFeePayments());
    }

    public static function dpIsLicenceChangeWhichRequiresOperatingCentre(): \Iterator
    {
        yield 'application' => [
            'isVariation' => false,
            'licenceVehicleType' => RefData::APP_VEHICLE_TYPE_LGV,
            'applicationVehicleType' => RefData::APP_VEHICLE_TYPE_HGV,
            'expected' => false,
        ];
        yield 'lgv to hgv' => [
            'isVariation' => true,
            'licenceVehicleType' => RefData::APP_VEHICLE_TYPE_LGV,
            'applicationVehicleType' => RefData::APP_VEHICLE_TYPE_HGV,
            'expected' => true,
        ];
        yield 'lgv to mixed' => [
            'isVariation' => true,
            'licenceVehicleType' => RefData::APP_VEHICLE_TYPE_LGV,
            'applicationVehicleType' => RefData::APP_VEHICLE_TYPE_MIXED,
            'expected' => true,
        ];
        yield 'lgv to psv' => [
            'isVariation' => true,
            'licenceVehicleType' => RefData::APP_VEHICLE_TYPE_LGV,
            'applicationVehicleType' => RefData::APP_VEHICLE_TYPE_PSV,
            'expected' => true,
        ];
        yield 'hgv to lgv' => [
            'isVariation' => true,
            'licenceVehicleType' => RefData::APP_VEHICLE_TYPE_HGV,
            'applicationVehicleType' => RefData::APP_VEHICLE_TYPE_LGV,
            'expected' => false,
        ];
        yield 'hgv to mixed' => [
            'isVariation' => true,
            'licenceVehicleType' => RefData::APP_VEHICLE_TYPE_HGV,
            'applicationVehicleType' => RefData::APP_VEHICLE_TYPE_MIXED,
            'expected' => false,
        ];
        yield 'hgv to psv' => [
            'isVariation' => true,
            'licenceVehicleType' => RefData::APP_VEHICLE_TYPE_HGV,
            'applicationVehicleType' => RefData::APP_VEHICLE_TYPE_PSV,
            'expected' => false,
        ];
        yield 'mixed to lgv' => [
            'isVariation' => true,
            'licenceVehicleType' => RefData::APP_VEHICLE_TYPE_MIXED,
            'applicationVehicleType' => RefData::APP_VEHICLE_TYPE_LGV,
            'expected' => false,
        ];
        yield 'mixed to hgv' => [
            'isVariation' => true,
            'licenceVehicleType' => RefData::APP_VEHICLE_TYPE_MIXED,
            'applicationVehicleType' => RefData::APP_VEHICLE_TYPE_HGV,
            'expected' => false,
        ];
        yield 'mixed to psv' => [
            'isVariation' => true,
            'licenceVehicleType' => RefData::APP_VEHICLE_TYPE_MIXED,
            'applicationVehicleType' => RefData::APP_VEHICLE_TYPE_PSV,
            'expected' => false,
        ];
        yield 'psv to lgv' => [
            'isVariation' => true,
            'licenceVehicleType' => RefData::APP_VEHICLE_TYPE_PSV,
            'applicationVehicleType' => RefData::APP_VEHICLE_TYPE_LGV,
            'expected' => false,
        ];
        yield 'psv to hgv' => [
            'isVariation' => true,
            'licenceVehicleType' => RefData::APP_VEHICLE_TYPE_PSV,
            'applicationVehicleType' => RefData::APP_VEHICLE_TYPE_HGV,
            'expected' => false,
        ];
        yield 'psv to mixed' => [
            'isVariation' => true,
            'licenceVehicleType' => RefData::APP_VEHICLE_TYPE_PSV,
            'applicationVehicleType' => RefData::APP_VEHICLE_TYPE_MIXED,
            'expected' => false,
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpIsLicenceChangeWhichRequiresOperatingCentre')]
    public function testIsLicenceChangeWhichRequiresOperatingCentre(mixed $isVariation, mixed $licenceVehicleType, mixed $applicationVehicleType, mixed $expected): void
    {
        /** @var Licence $licence */
        $licence = m::mock(Licence::class)->makePartial();
        $licence->setVehicleType(new RefData($licenceVehicleType));

        /** @var Entity $application */
        $application = m::mock(Entity::class)->makePartial();
        $application->setIsVariation($isVariation);
        $application->setVehicleType(new RefData($applicationVehicleType));
        $application->setLicence($licence);

        $this->assertEquals($expected, $application->isLicenceChangeWhichRequiresOperatingCentre());
    }

    public function testIsPsvDowngradeGoods(): void
    {
        /** @var Entity $application */
        $application = m::mock(Entity::class)->makePartial();
        $application->expects('isGoods')->withNoArgs()
            ->andReturn(true);

        $this->assertFalse($application->isPsvDowngrade());
    }

    public function testIsPsvDowngradeNotRestricted(): void
    {
        /** @var Entity $application */
        $application = m::mock(Entity::class)->makePartial();
        $application->expects('isGoods')->withNoArgs()->andReturn(false);
        $application->expects('isRestricted')->withNoArgs()->andReturn(false);

        $this->assertFalse($application->isPsvDowngrade());
    }

    public function testIsPsvDowngrade(): void
    {
        /** @var Entity $application */
        $application = m::mock(Entity::class)->makePartial();
        $application->expects('isGoods')->withNoArgs()->andReturn(false);
        $application->expects('isRestricted')->withNoArgs()->andReturn(true);
        $licence = m::mock();
        $application->expects('getLicence')->withNoArgs()->andReturn($licence);
        $licence->expects('isRestricted')->withNoArgs()->andReturn(false);

        $this->assertTrue($application->isPsvDowngrade());
    }

    public function testHasAuthChangedNew(): void
    {
        /** @var Entity $application */
        $application = m::mock(Entity::class)->makePartial();
        $application->expects('isNew')->withNoArgs()->andReturn(true);

        $this->assertFalse($application->hasAuthChanged());
    }

    public function testHasAuthChanged(): void
    {
        /** @var Licence $licence */
        $licence = m::mock(Licence::class)->makePartial();
        $licence->updateTotAuthHgvVehicles(10);
        $licence->updateTotAuthLgvVehicles(10);

        /** @var Entity $application */
        $application = m::mock(Entity::class)->makePartial();
        $application->expects('isNew')->withNoArgs()->andReturn(false);
        $application->updateTotAuthHgvVehicles(9);
        $application->updateTotAuthLgvVehicles(11);
        $application->setLicence($licence);

        $this->assertTrue($application->hasAuthChanged());
    }

    public function testHasAuthChangedWithoutChange(): void
    {
        /** @var Licence $licence */
        $licence = m::mock(Licence::class)->makePartial();
        $licence->updateTotAuthHgvVehicles(10);

        /** @var Entity $application */
        $application = m::mock(Entity::class)->makePartial();
        $application->expects('isNew')->withNoArgs()->andReturn(false);
        $application->updateTotAuthHgvVehicles(10);
        $application->setLicence($licence);

        $this->assertFalse($application->hasAuthChanged());
    }

    public static function allowFeePaymentsProvider(): \Iterator
    {
        yield 'refused' => [
            Entity::APPLICATION_STATUS_REFUSED,
            Licence::LICENCE_STATUS_REFUSED,
            false,
        ];
        yield 'withdrawn' => [
            Entity::APPLICATION_STATUS_WITHDRAWN,
            Licence::LICENCE_STATUS_WITHDRAWN,
            false,
        ];
        yield 'ntu' => [
            Entity::APPLICATION_STATUS_NOT_TAKEN_UP,
            Licence::LICENCE_STATUS_NOT_TAKEN_UP,
            false,
        ];
        yield 'licence surrendered' => [
            Entity::APPLICATION_STATUS_UNDER_CONSIDERATION,
            Licence::LICENCE_STATUS_SURRENDERED,
            false,
        ];
        yield 'licence terminated' => [
            Entity::APPLICATION_STATUS_UNDER_CONSIDERATION,
            Licence::LICENCE_STATUS_TERMINATED,
            false,
        ];
        yield 'licence revoked' => [
            Entity::APPLICATION_STATUS_UNDER_CONSIDERATION,
            Licence::LICENCE_STATUS_REVOKED,
            false,
        ];
        yield 'licence cns' => [
            Entity::APPLICATION_STATUS_UNDER_CONSIDERATION,
            Licence::LICENCE_STATUS_CONTINUATION_NOT_SOUGHT,
            false,
        ];
        yield 'under consideration' => [
            Entity::APPLICATION_STATUS_UNDER_CONSIDERATION,
            Licence::LICENCE_STATUS_UNDER_CONSIDERATION,
            true,
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('isUnderConsiderationProvider')]
    public function testIsUnderConsideration(mixed $status, mixed $expected): void
    {
        $sut = m::mock(Entity::class)->makePartial();

        $statusMock = m::mock();
        $sut->shouldReceive('getStatus')->withNoArgs()->twice()->andReturn($statusMock);
        $statusMock->shouldReceive('getId')->withNoArgs()->once()->andReturn($status);
        $this->assertEquals($expected, $sut->isUnderConsideration());
    }

    public static function isUnderConsiderationProvider(): \Iterator
    {
        yield [Entity::APPLICATION_STATUS_NOT_SUBMITTED, false];
        yield [Entity::APPLICATION_STATUS_GRANTED, false];
        yield [Entity::APPLICATION_STATUS_UNDER_CONSIDERATION, true];
        yield [Entity::APPLICATION_STATUS_VALID, false];
        yield [Entity::APPLICATION_STATUS_WITHDRAWN, false];
        yield [Entity::APPLICATION_STATUS_REFUSED, false];
        yield [Entity::APPLICATION_STATUS_NOT_TAKEN_UP, false];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpTestIsNotSubmitted')]
    public function testIsNotSubmitted(mixed $status, mixed $expected): void
    {
        $sut = m::mock(Entity::class)->makePartial();
        $sut->shouldReceive('getStatus')->withNoArgs()->once()->andReturn(new RefData($status));
        $this->assertEquals($expected, $sut->isNotSubmitted());
    }

    public static function dpTestIsNotSubmitted(): \Iterator
    {
        yield [Entity::APPLICATION_STATUS_NOT_SUBMITTED, true];
        yield [Entity::APPLICATION_STATUS_GRANTED, false];
        yield [Entity::APPLICATION_STATUS_UNDER_CONSIDERATION, false];
        yield [Entity::APPLICATION_STATUS_VALID, false];
        yield [Entity::APPLICATION_STATUS_WITHDRAWN, false];
        yield [Entity::APPLICATION_STATUS_REFUSED, false];
        yield [Entity::APPLICATION_STATUS_NOT_TAKEN_UP, false];
    }

    /**
     * @param string $licenceType
     * @param string $shortCode
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('dpTestGetLicenceTypeShortCode')]
    public function testGetLicenceTypeShortCode(mixed $licenceType, mixed $shortCode): void
    {
        $licence = new Licence(new Organisation(), new RefData());
        $application = new Entity($licence, new RefData(), false);
        $application->setLicenceType(new RefData()->setId($licenceType));

        $this->assertSame($shortCode, $application->getLicenceTypeShortCode());
    }

    public static function dpTestGetLicenceTypeShortCode(): \Iterator
    {
        yield ['ltyp_r', 'R'];
        yield ['ltyp_si', 'SI'];
        yield ['ltyp_sn', 'SN'];
        yield ['ltyp_sr', 'SR'];
        yield ['XXXX', null];
    }

    public function testGetContextValue(): void
    {
        /** @var Licence $licence */
        $licence = m::mock(Licence::class)->makePartial();
        $licence->setLicNo(111);

        $entity = $this->instantiate(Entity::class);

        $entity->setLicence($licence);

        $this->assertEquals(111, $entity->getContextValue());
    }

    public function testGetOpenTasksForCategory(): void
    {
        $catId = 9999;
        $subCatId = 8888;

        /** @var Entities\Task\Task $mockTaskNoCat */
        $mockTaskNoCat = m::mock(Entities\Task\Task::class)->makePartial();
        $mockTaskNoCat->setIsClosed('N');
        $category = m::mock();
        $mockTaskNoCat->expects('getCategory')->withNoArgs()->andReturn($category);
        $category->shouldReceive('getId')->withNoArgs()->once()->andReturn('INVALID_CAT');

        /** @var Entities\Task\Task $mockTaskNoSubCat */
        $mockTaskNoSubCat = m::mock(Entities\Task\Task::class)->makePartial();
        $mockTaskNoSubCat->setIsClosed('N');
        $categoryMock = m::mock();
        $mockTaskNoSubCat->expects('getCategory')->withNoArgs()->andReturn($categoryMock);
        $categoryMock->shouldReceive('getId')->withNoArgs()->once()->andReturn($catId);
        $subCategory = m::mock();
        $mockTaskNoSubCat->expects('getSubCategory')->withNoArgs()->andReturn($subCategory);
        $subCategory->shouldReceive('getId')->withNoArgs()->once()->andReturn('INVALID_SUB_CAT');

        /** @var Entities\Task\Task $mockTask */
        $mockTask = m::mock(Entities\Task\Task::class)->makePartial();
        $mockTask->setIsClosed('N');
        $categoryMock2 = m::mock();
        $mockTask->expects('getCategory')->withNoArgs()->andReturn($categoryMock2);
        $categoryMock2->shouldReceive('getId')->withNoArgs()->once()->andReturn($catId);
        $subCategoryMock = m::mock();
        $mockTask->expects('getSubCategory')->withNoArgs()->andReturn($subCategoryMock);
        $subCategoryMock->shouldReceive('getId')->withNoArgs()->once()->andReturn($subCatId);

        $mockTasks = new ArrayCollection([$mockTaskNoCat, $mockTaskNoSubCat, $mockTask]);

        /** @var Entity $sut */
        $sut = m::mock(Entity::class)->makePartial()
            ->shouldReceive('getTasks')->withNoArgs()->once()->andReturn($mockTasks)
            ->getMock();

        $this->assertEquals([$mockTask], $sut->getOpenTasksForCategory($catId, $subCatId)->toArray());
    }

    public function testGetOpenTasksForCategoryDropsAClosedTask(): void
    {
        $catId = 9999;
        $subCatId = 8888;

        $closedTask = m::mock(Entities\Task\Task::class)->makePartial();
        $closedTask->setIsClosed('Y');

        $openTask = m::mock(Entities\Task\Task::class)->makePartial();
        $openTask->setIsClosed('N');
        $category = m::mock();
        $openTask->expects('getCategory')->withNoArgs()->andReturn($category);
        $category->shouldReceive('getId')->withNoArgs()->once()->andReturn($catId);
        $subCategory = m::mock();
        $openTask->expects('getSubCategory')->withNoArgs()->andReturn($subCategory);
        $subCategory->shouldReceive('getId')->withNoArgs()->once()->andReturn($subCatId);

        $sut = m::mock(Entity::class)->makePartial()
            ->shouldReceive('getTasks')->withNoArgs()->once()->andReturn(new ArrayCollection([$closedTask, $openTask]))
            ->getMock();

        $this->assertSame([$openTask], $sut->getOpenTasksForCategory($catId, $subCatId)->getValues());
    }

    public function testIsPublishableNewApplication(): void
    {
        $licence = new Licence(new Organisation(), new RefData());
        $application = new Entity($licence, new RefData(), false);
        /* @var $application Entity */

        $this->assertTrue($application->isPublishable());
    }

    public function testIsPublishableFalse(): void
    {
        $licence = new Licence(new Organisation(), new RefData());
        $licence->setLicenceType(new RefData('Foo'));
        $application = new Entity($licence, new RefData(), true);
        /* @var $application Entity */
        $application->setLicenceType(new RefData('Bar'));

        $this->assertFalse($application->isPublishable());
    }

    public function testIsPublishableNewOc(): void
    {
        $licence = new Licence(new Organisation(), new RefData());
        $application = new Entity($licence, new RefData(), true);
        /* @var $application Entity */

        $aoc = $this->instantiate(ApplicationOperatingCentre::class);
        /* @var $aoc ApplicationOperatingCentre */
        $aoc->setAction('A');

        $application->addOperatingCentres($aoc);

        $this->assertTrue($application->isPublishable());
    }

    public function testIsPublishableOcIncrease(): void
    {
        $licence = new Licence(new Organisation(), new RefData());
        $application = new Entity($licence, new RefData(), true);
        /* @var $application Entity */

        $oc = new OperatingCentre();
        $oc->setId(1066);

        $loc = $this->instantiate(\Dvsa\Olcs\Api\Entity\Licence\LicenceOperatingCentre::class);
        $loc->setNoOfVehiclesRequired(9);
        $loc->setOperatingCentre($oc);
        $licence->addOperatingCentres($loc);

        $aoc = $this->instantiate(ApplicationOperatingCentre::class);
        /* @var $aoc ApplicationOperatingCentre */
        $aoc->setAction('U');
        $aoc->setOperatingCentre($oc);
        $aoc->setNoOfVehiclesRequired(10);
        $application->addOperatingCentres($aoc);

        $this->assertTrue($application->isPublishable());
    }

    public function testIsPublishableUpgrade(): void
    {
        $licence = new Licence(new Organisation(), new RefData());
        $licence->setLicenceType(new RefData(Licence::LICENCE_TYPE_STANDARD_NATIONAL));
        $application = new Entity($licence, new RefData(), true);
        /* @var $application Entity */
        $application->setLicenceType(new RefData(Licence::LICENCE_TYPE_STANDARD_INTERNATIONAL));

        $this->assertTrue($application->isPublishable());
    }

    public function testIsPublishableIsNewPsvSpecRestrict(): void
    {
        /** @var Entity $sut */
        $sut = m::mock(Entity::class)->makePartial()
            ->shouldReceive('isNew')->withNoArgs()->once()->andReturn(true)
            ->shouldReceive('isPsv')->withNoArgs()->once()->andReturn(true)
            ->shouldReceive('isSpecialRestricted')->withNoArgs()->once()->andReturn(true)
            ->getMock();

        $this->assertFalse($sut->isPublishable());
    }

    public function testIsPublishableVariationFalse(): void
    {
        /** @var Entity $sut */
        $sut = m::mock(Entity::class)->makePartial()->shouldAllowMockingProtectedMethods()
            ->shouldReceive('isNew')->with()->once()->andReturn(false)
            ->shouldReceive('hasLgvAuthorisationIncreased')->with()->once()->andReturn(false)
            ->shouldReceive('hasHgvAuthorisationIncreased')->with()->once()->andReturn(false)
            ->shouldReceive('hasAuthTrailersIncrease')->with()->once()->andReturn(false)
            ->shouldReceive('hasNewOperatingCentre')->with()->once()->andReturn(false)
            ->shouldReceive('hasIncreaseInOperatingCentre')->withNoArgs()->once()->andReturn(false)
            ->shouldReceive('isRealUpgrade')->withNoArgs()->once()->andReturn(false)
            ->shouldReceive('getConditionUndertakings')->withNoArgs()->once()->andReturn(new ArrayCollection())
            ->getMock();

        $this->assertFalse($sut->isPublishable());
    }

    public function testIsPublishableVariationConditionUndertakingChanged(): void
    {
        /** @var Entity $sut */
        $sut = m::mock(Entity::class)->makePartial()->shouldAllowMockingProtectedMethods()
            ->shouldReceive('isNew')->with()->once()->andReturn(false)
            ->shouldReceive('hasLgvAuthorisationIncreased')->with()->once()->andReturn(false)
            ->shouldReceive('hasHgvAuthorisationIncreased')->with()->once()->andReturn(false)
            ->shouldReceive('hasAuthTrailersIncrease')->with()->once()->andReturn(false)
            ->shouldReceive('hasNewOperatingCentre')->with()->once()->andReturn(false)
            ->shouldReceive('hasIncreaseInOperatingCentre')->withNoArgs()->once()->andReturn(false)
            ->shouldReceive('isRealUpgrade')->withNoArgs()->once()->andReturn(false)
            ->shouldReceive('getConditionUndertakings')->withNoArgs()->once()->andReturn(new ArrayCollection(['FOO']))
            ->getMock();

        $this->assertTrue($sut->isPublishable());
    }

    public function testIsPublishableLgvAuthorisationIncreased(): void
    {
        /** @var Entity $sut */
        $sut = m::mock(Entity::class)->makePartial()->shouldAllowMockingProtectedMethods()
            ->shouldReceive('isNew')->with()->once()->andReturn(false)
            ->shouldReceive('hasLgvAuthorisationIncreased')->with()->once()->andReturn(true)
            ->getMock();

        $this->assertTrue($sut->isPublishable());
    }

    public function testIsPublishableGoodsHgvAuthorisationIncreased(): void
    {
        /** @var Entity $sut */
        $sut = m::mock(Entity::class)->makePartial()->shouldAllowMockingProtectedMethods()
            ->shouldReceive('isNew')->with()->once()->andReturn(false)
            ->shouldReceive('hasLgvAuthorisationIncreased')->with()->once()->andReturn(false)
            ->shouldReceive('hasHgvAuthorisationIncreased')->with()->once()->andReturn(true)
            ->shouldReceive('isGoods')->with()->once()->andReturn(true)
            ->getMock();

        $this->assertTrue($sut->isPublishable());
    }

    public function testIsPublishablePsvHgvAuthorisationIncreased(): void
    {
        /** @var Entity $sut */
        $sut = m::mock(Entity::class)->makePartial()->shouldAllowMockingProtectedMethods()
            ->shouldReceive('isNew')->with()->once()->andReturn(false)
            ->shouldReceive('hasLgvAuthorisationIncreased')->with()->once()->andReturn(false)
            ->shouldReceive('hasHgvAuthorisationIncreased')->with()->once()->andReturn(true)
            ->shouldReceive('isGoods')->with()->once()->andReturn(false)
            ->shouldReceive('hasAuthTrailersIncrease')->with()->once()->andReturn(false)
            ->shouldReceive('hasNewOperatingCentre')->with()->once()->andReturn(false)
            ->shouldReceive('hasIncreaseInOperatingCentre')->withNoArgs()->once()->andReturn(false)
            ->shouldReceive('isRealUpgrade')->withNoArgs()->once()->andReturn(false)
            ->shouldReceive('getConditionUndertakings')->withNoArgs()->once()->andReturn(new ArrayCollection())
            ->getMock();

        $this->assertFalse($sut->isPublishable());
    }

    public function testIsPublishableTrailerAuthorisationIncreased(): void
    {
        /** @var Entity $sut */
        $sut = m::mock(Entity::class)->makePartial()->shouldAllowMockingProtectedMethods()
            ->shouldReceive('isNew')->with()->once()->andReturn(false)
            ->shouldReceive('hasLgvAuthorisationIncreased')->with()->once()->andReturn(false)
            ->shouldReceive('hasHgvAuthorisationIncreased')->with()->once()->andReturn(false)
            ->shouldReceive('hasAuthTrailersIncrease')->with()->once()->andReturn(true)
            ->getMock();

        $this->assertTrue($sut->isPublishable());
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpTestIsPsvVehicleSizeSmall')]
    public function testIsPsvVehicleSizeSmall(mixed $type, mixed $expect): void
    {
        $mockRefData = new RefData()->setId($type);

        /** @var Entity $sut */
        $sut = m::mock(Entity::class)->makePartial()
            ->shouldReceive('getPsvWhichVehicleSizes')->withNoArgs()->times(2)->andReturn($mockRefData)
            ->getMock();

        $this->assertEquals($expect, $sut->isPsvVehicleSizeSmall());
    }

    public static function dpTestIsPsvVehicleSizeSmall(): \Iterator
    {
        yield [
            'type' => Entity::PSV_VEHICLE_SIZE_SMALL,
            'expect' => true,
        ];
        yield [
            'type' => 'INVALID_TYPE',
            'expect' => false,
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpTestIsPsvVehicleSizeMediumLarge')]
    public function testIsPsvVehicleSizeMediumLarge(mixed $type, mixed $expect): void
    {
        $mockRefData = new RefData()->setId($type);

        /** @var Entity $sut */
        $sut = m::mock(Entity::class)->makePartial()
            ->shouldReceive('getPsvWhichVehicleSizes')->withNoArgs()->times(2)->andReturn($mockRefData)
            ->getMock();

        $this->assertEquals($expect, $sut->isPsvVehicleSizeMediumLarge());
    }

    public static function dpTestIsPsvVehicleSizeMediumLarge(): \Iterator
    {
        yield [
            'type' => Entity::PSV_VEHICLE_SIZE_MEDIUM_LARGE,
            'expect' => true,
        ];
        yield [
            'type' => 'INVALID_TYPE',
            'expect' => false,
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpTestIsPsvVehicleSizeBoth')]
    public function testIsPsvVehicleSizeBoth(mixed $type, mixed $expect): void
    {
        $refData = new RefData()->setId($type);

        /** @var Entity $sut */
        $sut = m::mock(Entity::class)->makePartial()
            ->shouldReceive('getPsvWhichVehicleSizes')->withNoArgs()->times(2)->andReturn($refData)
            ->getMock();

        $this->assertEquals($expect, $sut->isPsvVehicleSizeBoth());
    }

    public static function dpTestIsPsvVehicleSizeBoth(): \Iterator
    {
        yield [
            'type' => Entity::PSV_VEHICLE_SIZE_BOTH,
            'expect' => true,
        ];
        yield [
            'type' => 'INVALID_TYPE',
            'expect' => false,
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpTestGetLatestOutstandingApplicationFeeOk')]
    public function testGetLatestOutstandingApplicationFeeOk(mixed $isOutstanding, mixed $isVariation, mixed $expectFeeType, mixed $expect): void
    {
        $mockFee = m::mock(Entities\Fee\Fee::class);
        $mockFee
            ->shouldReceive('isOutstanding')->withNoArgs()->once()->andReturn($isOutstanding);
        $feeType = m::mock();
        $mockFee->shouldReceive('getFeeType')->withNoArgs()->zeroOrMoreTimes()->andReturn($feeType);
        $feeTypeMock = m::mock();
        $feeType->shouldReceive('getFeeType')->withNoArgs()->zeroOrMoreTimes()->andReturn($feeTypeMock);
        $feeTypeMock->shouldReceive('getId')->withNoArgs()
            ->times($isOutstanding ? 1 : 0)
            ->andReturn($expectFeeType);

        $mockFees = m::mock(ArrayCollection::class)
            ->shouldReceive('matching')->once()->andReturnUsing(
                function (Criteria $item) use ($mockFee) {
                    $this->assertEquals(['invoicedDate' => Order::Descending], $item->orderings());

                    return new ArrayCollection([$mockFee]);
                }
            )
            ->getMock();

        /** @var Entity $sut */
        $sut = m::mock(Entity::class)->makePartial()
            ->shouldReceive('isVariation')->withNoArgs()->once()->andReturn($isVariation)
            ->shouldReceive('getFees')->withNoArgs()->once()->andReturn($mockFees)
            ->getMock();

        $this->assertEquals(($expect === null ? null : $mockFee), $sut->getLatestOutstandingApplicationFee());
    }

    public static function dpTestGetLatestOutstandingApplicationFeeOk(): \Iterator
    {
        yield [
            'isOutstanding' => true,
            'isVariation' => true,
            'expectFeeType' => Entities\Fee\FeeType::FEE_TYPE_VAR,
            'expect' => 'MOCK',
        ];
        yield [
            'isOutstanding' => true,
            'isVariation' => false,
            'expectFeeType' => Entities\Fee\FeeType::FEE_TYPE_APP,
            'expect' => 'MOCK',
        ];
        yield [
            'isOutstanding' => false,
            'isVariation' => false,
            'expectFeeType' => Entities\Fee\FeeType::FEE_TYPE_APP,
            'expect' => null,
        ];
        yield [
            'isOutstanding' => true,
            'isVariation' => false,
            'expectFeeType' => 'INVALID_TYPE',
            'expect' => null,
        ];
    }

    public function testGetLatestOutstandingInterimFeeOk(): void
    {
        $mockFee = m::mock(Entities\Fee\Fee::class);
        $mockFee
            ->shouldReceive('isOutstanding')->withNoArgs()->once()->andReturn(true);
        $feeType = m::mock();
        $mockFee->expects('getFeeType')->withNoArgs()->andReturn($feeType);
        $feeTypeMock = m::mock();
        $feeType->expects('getFeeType')->withNoArgs()->andReturn($feeTypeMock);
        $feeTypeMock->shouldReceive('getId')->withNoArgs()
            ->once()
            ->andReturn(Entities\Fee\FeeType::FEE_TYPE_GRANTINT);

        $mockFees = m::mock(ArrayCollection::class)
            ->shouldReceive('matching')->once()->andReturnUsing(
                function (Criteria $item) use ($mockFee) {
                    $this->assertEquals(['invoicedDate' => Order::Descending], $item->orderings());

                    return new ArrayCollection([$mockFee]);
                }
            )
            ->getMock();

        /** @var Entity $sut */
        $sut = m::mock(Entity::class)->makePartial()
            ->shouldReceive('getFees')->withNoArgs()->once()->andReturn($mockFees)
            ->getMock();

        $this->assertEquals($mockFee, $sut->getLatestOutstandingInterimFee());
    }

    public function testGetLatestOutstandingInterimFeeNull(): void
    {
        /** @var Entity $sut */
        $sut = m::mock(Entity::class)->makePartial();
        $fees = m::mock();
        $sut->expects('getFees')->withNoArgs()->andReturn($fees);
        $fees->shouldReceive('matching')->once()->andReturn([]);

        $this->assertNotInstanceOf(\Dvsa\Olcs\Api\Entity\Fee\Fee::class, $sut->getLatestOutstandingInterimFee());
    }

    private function buildOutstandingFee(string $feeTypeId, mixed $invoicedDate): Entities\Fee\Fee
    {
        $type = new RefData($feeTypeId);
        $feeType = new Entities\Fee\FeeType();
        $feeType->setFeeType($type);

        $fee = new Entities\Fee\Fee($feeType, 100, new RefData(Entities\Fee\Fee::STATUS_OUTSTANDING));
        $fee->setInvoicedDate($invoicedDate);

        return $fee;
    }

    public function testGetLatestOutstandingApplicationFeeReturnsTheNewestOfLoadedDateStrings(): void
    {
        $january = $this->buildOutstandingFee(Entities\Fee\FeeType::FEE_TYPE_APP, '2026-01-02T03:04:05+0000');
        $march = $this->buildOutstandingFee(Entities\Fee\FeeType::FEE_TYPE_APP, '2026-03-02T03:04:05+0000');

        $sut = m::mock(Entity::class)->makePartial();
        $sut->expects('isVariation')->withNoArgs()->andReturn(false);
        $sut->expects('getFees')->withNoArgs()->andReturn(new ArrayCollection([$january, $march]));

        $this->assertSame($march, $sut->getLatestOutstandingApplicationFee());
    }

    #[\PHPUnit\Framework\Attributes\Group('pins-current-behaviour')]
    public function testGetLatestOutstandingApplicationFeePrefersAnEarlierDateTimeOverALaterLoadedDateString(): void
    {
        $string = $this->buildOutstandingFee(Entities\Fee\FeeType::FEE_TYPE_APP, '2026-03-02T03:04:05+0000');
        $dateTime = $this->buildOutstandingFee(Entities\Fee\FeeType::FEE_TYPE_APP, new \DateTime('2026-01-02T03:04:05+0000'));

        $sut = m::mock(Entity::class)->makePartial();
        $sut->expects('isVariation')->withNoArgs()->andReturn(false);
        $sut->expects('getFees')->withNoArgs()->andReturn(new ArrayCollection([$string, $dateTime]));

        $this->assertSame($dateTime, $sut->getLatestOutstandingApplicationFee());
    }

    public function testGetLatestOutstandingInterimFeeReturnsTheNewestOfLoadedDateStrings(): void
    {
        $january = $this->buildOutstandingFee(Entities\Fee\FeeType::FEE_TYPE_GRANTINT, '2026-01-02T03:04:05+0000');
        $march = $this->buildOutstandingFee(Entities\Fee\FeeType::FEE_TYPE_GRANTINT, '2026-03-02T03:04:05+0000');

        $sut = m::mock(Entity::class)->makePartial();
        $sut->expects('getFees')->withNoArgs()->andReturn(new ArrayCollection([$january, $march]));

        $this->assertSame($march, $sut->getLatestOutstandingInterimFee());
    }

    public function testHasOutstandingGrantFee(): void
    {
        $application = $this->instantiate(Entity::class);

        $this->assertFalse($application->hasOutstandingGrantFee());

        $fee = m::mock()
            ->expects('isGrantFee')->withNoArgs()
            ->andReturn(true)
            ->shouldReceive('isOutstanding')->withNoArgs()->once()
            ->andReturn(true)
            ->shouldReceive('getId')->withNoArgs()->once()
            ->andReturn(99)
            ->getMock();

        $application->setFees(new ArrayCollection([$fee]));

        $this->assertTrue($application->hasOutstandingGrantFee());
    }

    /**
     * @param RefData $appliedVia
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('createdInternallyProvider')]
    public function testCreatedInternally(mixed $appliedVia, mixed $expected): void
    {
        $application = $this->instantiate(Entity::class);

        $application->setAppliedVia($appliedVia);

        $this->assertSame($expected, $application->createdInternally());
    }

    public static function createdInternallyProvider(): \Iterator
    {
        yield [
            null,
            null,
        ];
        yield [
            new RefData(Entity::APPLIED_VIA_POST),
            true,
        ];
        yield [
            new RefData(Entity::APPLIED_VIA_PHONE),
            true,
        ];
        yield [
            new RefData(Entity::APPLIED_VIA_SELFSERVE),
            false,
        ];
    }

    /**
     * @param FeeEntity $fee
     * @param bool $expected
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('hasApplicationFeeProvider')]
    public function testHasApplicationFee(\Closure $createFee, mixed $expected): void
    {
        $fee = $createFee();
        $application = $this->instantiate(Entity::class);

        $this->assertFalse($application->hasApplicationFee());

        if ($fee) {
            $application->setFees(new ArrayCollection([$fee]));
        }

        $this->assertSame($expected, $application->hasApplicationFee());
    }

    public static function hasApplicationFeeProvider(): \Iterator
    {
        yield 'no fee' => [
            static fn () => null,
            false,
        ];
        yield 'cancelled fee' => [
            static fn () => m::mock()
                ->expects('isNewApplicationFee')->withNoArgs()
                ->andReturn(true)
                ->shouldReceive('isCancelled')->withNoArgs()->once()
                ->andReturn(true)
                ->getMock(),
            false,
        ];
        yield 'new app fee' => [
            static fn () => m::mock()
                ->expects('isNewApplicationFee')->withNoArgs()
                ->andReturn(true)
                ->shouldReceive('isCancelled')->withNoArgs()->once()
                ->andReturn(false)
                ->getMock(),
            true,
        ];
        yield 'variation fee' => [
            static fn () => m::mock()
                ->expects('isNewApplicationFee')->withNoArgs()
                ->andReturn(false)
                ->shouldReceive('isVariationFee')->withNoArgs()->once()
                ->andReturn(true)
                ->shouldReceive('isCancelled')->withNoArgs()->once()
                ->andReturn(false)
                ->getMock(),
            true,
        ];
    }

    public function testGetApplicationReferenceNoLicence(): void
    {
        $this->entity->setLicence(null);
        $this->entity->setId(34);

        $this->assertSame(34, $this->entity->getApplicationReference());
    }

    public function testGetApplicationReferenceNoLicNo(): void
    {
        $this->entity->setId(34);

        $this->assertSame(34, $this->entity->getApplicationReference());
    }

    public function testGetApplicationReference(): void
    {
        $this->entity->setId(34);
        $this->entity->getLicence()->setLicNo('AB12345');

        $this->assertSame('AB12345/34', $this->entity->getApplicationReference());
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dataProviderValidateTol')]
    public function testValidateTolNotValid(
        mixed $niFlag,
        mixed $goodsOrPsv,
        mixed $licenceType,
        mixed $vehicleType,
        mixed $lgvDeclarationConfirmation,
        mixed $isVariation,
        mixed $currentGoodsOrPsv,
        mixed $currentNiFlag,
        mixed $expectedErrors
    ): void {
        $this->expectException(\Dvsa\Olcs\Api\Domain\Exception\ValidationException::class);
        $this->expectExceptionMessage(var_export($expectedErrors, true));

        /** @var Entity $sut */
        $sut = m::mock(Entity::class)->makePartial();
        $sut->setIsVariation($isVariation)
            ->setGoodsOrPsv($currentGoodsOrPsv)
            ->setNiFlag($currentNiFlag);

        $mockGoodsOrPsv = $goodsOrPsv ? m::mock()->shouldReceive('getId')
            ->withNoArgs()->andReturn($goodsOrPsv)->getMock() : null;
        $mockLicenceType = $licenceType ? m::mock()->shouldReceive('getId')
            ->withNoArgs()->andReturn($licenceType)->getMock() : null;
        $mockVehicleType = $vehicleType ? m::mock()->expects('getId')
            ->withNoArgs()->andReturn($vehicleType)->getMock() : null;

        $sut->validateTol($niFlag, $mockGoodsOrPsv, $mockLicenceType, $mockVehicleType, $lgvDeclarationConfirmation);
    }

    public static function dataProviderValidateTol(): \Iterator
    {
        yield [
            'niFlag' => 'Y',
            'goodsOrPsv' => null,
            'licenceType' => null,
            'vehicleType' => null,
            'lgvDeclarationConfirmation' => null,
            'isVariation' => false,
            'currentGoodsOrPsv' => null,
            'currentNiFlag' => null,
            'expectedErrors' => [
                'goodsOrPsv' => [
                    [Entity::ERROR_OT_REQUIRED => 'Operator type is required'],
                ],
            ],
        ];
        yield [
            'niFlag' => 'Y',
            'goodsOrPsv' => Licence::LICENCE_CATEGORY_PSV,
            'licenceType' => Licence::LICENCE_TYPE_STANDARD_NATIONAL,
            'vehicleType' => null,
            'lgvDeclarationConfirmation' => null,
            'isVariation' => false,
            'currentGoodsOrPsv' => null,
            'currentNiFlag' => null,
            'expectedErrors' => [
                'goodsOrPsv' => [
                    [Entity::ERROR_NI_NON_GOODS => 'NI can only apply for goods licences'],
                ],
                'licenceType' => [
                    ['Vehicle type must be specified for all licences'],
                ],
            ],
        ];
        yield [
            'niFlag' => 'N',
            'goodsOrPsv' => Licence::LICENCE_CATEGORY_GOODS_VEHICLE,
            'licenceType' => Licence::LICENCE_TYPE_SPECIAL_RESTRICTED,
            'vehicleType' => null,
            'lgvDeclarationConfirmation' => null,
            'isVariation' => false,
            'currentGoodsOrPsv' => null,
            'currentNiFlag' => null,
            'expectedErrors' => [
                'licenceType' => [
                    [Entity::ERROR_GV_NON_SR => 'GV operators cannot apply for special restricted licences'],
                    ['Vehicle type must be specified for all licences'],
                ],
            ],
        ];
        yield [
            'niFlag' => 'Y',
            'goodsOrPsv' => Licence::LICENCE_CATEGORY_GOODS_VEHICLE,
            'licenceType' => Licence::LICENCE_TYPE_SPECIAL_RESTRICTED,
            'vehicleType' => null,
            'lgvDeclarationConfirmation' => null,
            'isVariation' => true,
            'currentGoodsOrPsv' => Licence::LICENCE_TYPE_STANDARD_NATIONAL,
            'currentNiFlag' => null,
            'expectedErrors' => [
                'licenceType' => [
                    [Entity::ERROR_GV_NON_SR => 'GV operators cannot apply for special restricted licences'],
                    ['Vehicle type must be specified for all licences'],
                ],
                'goodsOrPsv' => [
                    [Entity::ERROR_GV_NON_SR => 'GV operators cannot apply for special restricted licences'],
                ],
                'niFlag' => [
                    [Entity::ERROR_GV_NON_SR => 'GV operators cannot apply for special restricted licences'],
                ],
            ],
        ];
        yield [
            'niFlag' => 'Y',
            'goodsOrPsv' => Licence::LICENCE_CATEGORY_GOODS_VEHICLE,
            'licenceType' => Licence::LICENCE_TYPE_STANDARD_NATIONAL,
            'vehicleType' => null,
            'lgvDeclarationConfirmation' => null,
            'isVariation' => true,
            'currentGoodsOrPsv' => Licence::LICENCE_TYPE_STANDARD_NATIONAL,
            'currentNiFlag' => 'N',
            'expectedErrors' => [
                'goodsOrPsv' => [
                    [Entity::ERROR_GV_NON_SR => 'GV operators cannot apply for special restricted licences'],
                ],
                'niFlag' => [
                    [Entity::ERROR_GV_NON_SR => 'GV operators cannot apply for special restricted licences'],
                ],
                'licenceType' => [
                    ['Vehicle type must be specified for all licences'],
                ],
            ],
        ];
        yield [
            'niFlag' => 'N',
            'goodsOrPsv' => Licence::LICENCE_CATEGORY_GOODS_VEHICLE,
            'licenceType' => Licence::LICENCE_TYPE_STANDARD_INTERNATIONAL,
            'vehicleType' => RefData::APP_VEHICLE_TYPE_HGV,
            'lgvDeclarationConfirmation' => null,
            'isVariation' => false,
            'currentGoodsOrPsv' => Licence::LICENCE_TYPE_STANDARD_INTERNATIONAL,
            'currentNiFlag' => 'N',
            'expectedErrors' => [
                'licenceType' => [
                    ['Vehicle type must be either HGV or LGV when application is for Goods/Standard International'],
                ],
            ],
        ];
        yield [
            'niFlag' => 'N',
            'goodsOrPsv' => Licence::LICENCE_CATEGORY_GOODS_VEHICLE,
            'licenceType' => Licence::LICENCE_TYPE_STANDARD_INTERNATIONAL,
            'vehicleType' => RefData::APP_VEHICLE_TYPE_LGV,
            'lgvDeclarationConfirmation' => null,
            'isVariation' => false,
            'currentGoodsOrPsv' => Licence::LICENCE_TYPE_STANDARD_INTERNATIONAL,
            'currentNiFlag' => 'N',
            'expectedErrors' => [
                'licenceType' => [
                    ['LGV declaration confirmation must be ticked for Goods/Standard International/LGV'],
                ],
            ],
        ];
        yield [
            'niFlag' => 'N',
            'goodsOrPsv' => Licence::LICENCE_CATEGORY_GOODS_VEHICLE,
            'licenceType' => Licence::LICENCE_TYPE_STANDARD_NATIONAL,
            'vehicleType' => RefData::APP_VEHICLE_TYPE_LGV,
            'lgvDeclarationConfirmation' => 1,
            'isVariation' => false,
            'currentGoodsOrPsv' => Licence::LICENCE_TYPE_STANDARD_INTERNATIONAL,
            'currentNiFlag' => 'N',
            'expectedErrors' => [
                'licenceType' => [
                    ['Provided vehicle type must match the corresponding licence category value'],
                    ['LGV declaration confirmation must only be specified for Goods/Standard International licences'],
                ],
            ],
        ];
        yield [
            'niFlag' => 'N',
            'goodsOrPsv' => Licence::LICENCE_CATEGORY_PSV,
            'licenceType' => Licence::LICENCE_TYPE_STANDARD_NATIONAL,
            'vehicleType' => RefData::APP_VEHICLE_TYPE_HGV,
            'lgvDeclarationConfirmation' => null,
            'isVariation' => false,
            'currentGoodsOrPsv' => Licence::LICENCE_TYPE_STANDARD_INTERNATIONAL,
            'currentNiFlag' => 'N',
            'expectedErrors' => [
                'licenceType' => [
                    ['Provided vehicle type must match the corresponding licence category value'],
                ],
            ],
        ];
    }

    public function testValidateTolValid(): void
    {
        /** @var Entity $sut */
        $sut = m::mock(Entity::class)->makePartial();

        $mockGoodsOrPsv = m::mock()
            ->shouldReceive('getId')->withNoArgs()->times(5)
            ->andReturn(Licence::LICENCE_CATEGORY_GOODS_VEHICLE)
            ->getMock();
        $mockLicenceType = m::mock()
            ->shouldReceive('getId')->withNoArgs()->twice()
            ->andReturn(Licence::LICENCE_TYPE_STANDARD_NATIONAL)
            ->getMock();
        $mockVehicleType = m::mock()
            ->expects('getId')->withNoArgs()
            ->andReturn(RefData::APP_VEHICLE_TYPE_HGV)
            ->getMock();

        $this->assertTrue($sut->validateTol('Y', $mockGoodsOrPsv, $mockLicenceType, $mockVehicleType, 0));
    }

    public function testGetCalculatedBundleValues(): void
    {
        /** @var Entity $sut */
        $sut = m::mock(Entity::class)->makePartial()
            ->shouldReceive('getApplicationReference')->withNoArgs()->once()->andReturn('EXPECTED')
            ->shouldReceive('getOutstandingGrantFees')->withNoArgs()->once()->andReturn([])
            ->getMock();

        $this->assertEquals([
            'applicationReference' => 'EXPECTED',
            'awaitingGrantFeeId' => null
        ], $sut->getCalculatedBundleValues());
    }

    public function testGetRelatedOrganisation(): void
    {
        /** @var Entity $sut */
        $sut = m::mock(Entity::class)->makePartial();
        $licence = m::mock();
        $sut->expects('getLicence')->withNoArgs()->andReturn($licence);
        $licence->shouldReceive('getOrganisation')->withNoArgs()->once()->andReturn('EXPECTED');

        $this->assertEquals('EXPECTED', $sut->getRelatedOrganisation());
    }

    public function testGetOutOfRepresentationDateWithDeletedOc(): void
    {
        $this->entity->setVehicleType(new RefData(RefData::APP_VEHICLE_TYPE_HGV));

        $aoc1 = new ApplicationOperatingCentre($this->entity, new OperatingCentre());
        $aoc1->setAction('D')
            ->setAdPlaced(ApplicationOperatingCentre::AD_UPLOAD_NOW)
            ->setAdPlacedDate('2015-04-21')
            ->setNoOfVehiclesRequired(4);
        $this->entity->addOperatingCentres($aoc1);

        $aoc2 = new ApplicationOperatingCentre($this->entity, new OperatingCentre());
        $aoc2->setAction('A')
            ->setAdPlaced(ApplicationOperatingCentre::AD_UPLOAD_NOW)
            ->setAdPlacedDate('2015-04-23')
            ->setNoOfVehiclesRequired(4);
        $this->entity->addOperatingCentres($aoc2);

        $oorDate = $this->entity->getOutOfRepresentationDate();

        $this->assertEquals(new DateTime('2015-05-14'), $oorDate);
    }

    /**
     *
     * @param $expected         Expected true or false
     * @param $signatureType    Eg Application::SIG_PHYSICAL_SIGNATURE
     * @param $digitalSignature DigitalSignature entity
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('dpTestIsDigitallySigned')]
    public function testIsDigitallySigned(mixed $expected, mixed $signatureType, mixed $digitalSignature): void
    {
        /** @var Entity $sut */
        $sut = m::mock(Entity::class)->makePartial();
        $sut->setSignatureType(new RefData($signatureType));
        $sut->setDigitalSignature($digitalSignature);
        $this->assertSame($expected, $sut->isDigitallySigned());
    }

    public static function dpTestIsDigitallySigned(): \Iterator
    {
        yield [false, null, null];
        yield [false, Entity::SIG_PHYSICAL_SIGNATURE, null];
        yield [false, Entity::SIG_DIGITAL_SIGNATURE, null];
        yield [false, Entity::SIG_SIGNATURE_NOT_REQUIRED, null];
        yield [false, Entity::SIG_PHYSICAL_SIGNATURE, new Entities\DigitalSignature()];
        yield [false, Entity::SIG_SIGNATURE_NOT_REQUIRED, new Entities\DigitalSignature()];
        yield [false, '', new Entities\DigitalSignature()];
        yield [true, Entity::SIG_DIGITAL_SIGNATURE, new Entities\DigitalSignature()];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpIsPreviouslyPublished')]
    public function testIsPreviouslyPublished(mixed $publicationSectionId, mixed $expected): void
    {
        $application = $this->instantiate(Entity::class);

        $this->assertFalse($application->isPreviouslyPublished());

        $publicationSection = new PublicationSectionEntity();
        $publicationSection->setId($publicationSectionId);

        $publicationLink = new Entities\Publication\PublicationLink();
        $publicationLink->setPublicationSection($publicationSection);

        $publicationLinks = new ArrayCollection();
        $publicationLinks->add($publicationLink);
        $application->setPublicationLinks($publicationLinks);

        $this->assertSame($expected, $application->isPreviouslyPublished());
    }

    public static function dpIsPreviouslyPublished(): \Iterator
    {
        yield [PublicationSectionEntity::APP_NEW_SECTION, true];
        yield [PublicationSectionEntity::APP_GRANTED_SECTION, true];
        yield [PublicationSectionEntity::APP_REFUSED_SECTION, false];
        yield [PublicationSectionEntity::APP_WITHDRAWN_SECTION, false];
        yield [PublicationSectionEntity::APP_GRANT_NOT_TAKEN_SECTION, false];
        yield [PublicationSectionEntity::VAR_NEW_SECTION, true];
        yield [PublicationSectionEntity::VAR_GRANTED_SECTION, true];
        yield [PublicationSectionEntity::VAR_REFUSED_SECTION, false];
        yield [PublicationSectionEntity::SCHEDULE_1_NI_NEW, true];
        yield [PublicationSectionEntity::SCHEDULE_4_NEW, true];
        yield [PublicationSectionEntity::SCHEDULE_1_NI_UNTRUE, true];
        yield [PublicationSectionEntity::SCHEDULE_4_UNTRUE, true];
        yield [PublicationSectionEntity::SCHEDULE_1_NI_TRUE, true];
        yield [PublicationSectionEntity::SCHEDULE_4_TRUE, true];
        yield [PublicationSectionEntity::LIC_SURRENDERED_SECTION, false];
        yield [PublicationSectionEntity::LIC_TERMINATED_SECTION, false];
        yield [PublicationSectionEntity::LIC_REVOKED_SECTION, false];
        yield [PublicationSectionEntity::LIC_CNS_SECTION, false];
        yield [PublicationSectionEntity::HEARING_SECTION, false];
        yield [PublicationSectionEntity::DECISION_SECTION, false];
        yield [PublicationSectionEntity::TM_HEARING_SECTION, false];
        yield [PublicationSectionEntity::TM_DECISION_SECTION, false];
        yield [PublicationSectionEntity::BUS_NEW_SECTION, false];
        yield [PublicationSectionEntity::BUS_NEW_SHORT_SECTION, false];
        yield [PublicationSectionEntity::BUS_VAR_SECTION, false];
        yield [PublicationSectionEntity::BUS_VAR_SHORT_SECTION, false];
        yield [PublicationSectionEntity::BUS_CANCEL_SECTION, false];
        yield [PublicationSectionEntity::BUS_CANCEL_SHORT_SECTION, false];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dataProviderTestCanAddFinancialEvidence')]
    public function testCanAddFinancialEvidence(
        mixed $expected,
        mixed $isVariation,
        mixed $trackingStatus,
        mixed $financialEvidenceUploaded,
        mixed $licenceType,
        mixed $completionStatus
    ): void {
        /** @var Entity $sut */
        $sut = $this->instantiate(Entity::class);
        $sut->setIsVariation($isVariation);

        $tracking = new Entities\Application\ApplicationTracking($sut);
        $tracking->setFinancialEvidenceStatus($trackingStatus);
        $sut->setApplicationTracking($tracking);
        $sut->setFinancialEvidenceUploaded($financialEvidenceUploaded);
        $sut->setLicenceType($licenceType);
        $completion = new ApplicationCompletion($sut);
        $completion->setFinancialEvidenceStatus($completionStatus);
        $sut->setApplicationCompletion($completion);

        $this->assertSame($expected, $sut->canAddFinancialEvidence());
    }

    public static function dataProviderTestCanAddFinancialEvidence(): \Iterator
    {
        yield [
            true,
            true,
            Entities\Application\ApplicationTracking::STATUS_NOT_SET,
            Entity::FINANCIAL_EVIDENCE_SEND_IN_POST,
            Licence::LICENCE_TYPE_RESTRICTED,
            ApplicationCompletion::STATUS_VARIATION_UPDATED
        ];
        yield [
            true,
            true,
            Entities\Application\ApplicationTracking::STATUS_NOT_ACCEPTED,
            Entity::FINANCIAL_EVIDENCE_SEND_IN_POST,
            Licence::LICENCE_TYPE_RESTRICTED,
            ApplicationCompletion::STATUS_VARIATION_UPDATED
        ];
        yield [
            true,
            true,
            Entities\Application\ApplicationTracking::STATUS_NOT_ACCEPTED,
            Entity::FINANCIAL_EVIDENCE_UPLOAD_LATER,
            Licence::LICENCE_TYPE_STANDARD_NATIONAL,
            ApplicationCompletion::STATUS_VARIATION_UPDATED
        ];
        yield [
            true,
            true,
            Entities\Application\ApplicationTracking::STATUS_NOT_ACCEPTED,
            Entity::FINANCIAL_EVIDENCE_UPLOAD_LATER,
            Licence::LICENCE_TYPE_STANDARD_INTERNATIONAL,
            ApplicationCompletion::STATUS_VARIATION_UPDATED
        ];
        yield [
            true,
            false,
            Entities\Application\ApplicationTracking::STATUS_NOT_ACCEPTED,
            Entity::FINANCIAL_EVIDENCE_UPLOAD_LATER,
            Licence::LICENCE_TYPE_STANDARD_INTERNATIONAL,
            ApplicationCompletion::STATUS_NOT_STARTED
        ];
        yield [
            true,
            false,
            Entities\Application\ApplicationTracking::STATUS_NOT_ACCEPTED,
            Entity::FINANCIAL_EVIDENCE_UPLOAD_LATER,
            Licence::LICENCE_TYPE_STANDARD_INTERNATIONAL,
            ApplicationCompletion::STATUS_INCOMPLETE
        ];
        yield [
            false,
            false,
            Entities\Application\ApplicationTracking::STATUS_ACCEPTED,
            Entity::FINANCIAL_EVIDENCE_SEND_IN_POST,
            Licence::LICENCE_TYPE_RESTRICTED,
            ApplicationCompletion::STATUS_VARIATION_UPDATED
        ];
        yield [
            false,
            false,
            Entities\Application\ApplicationTracking::STATUS_NOT_APPLICABLE,
            Entity::FINANCIAL_EVIDENCE_SEND_IN_POST,
            Licence::LICENCE_TYPE_RESTRICTED,
            ApplicationCompletion::STATUS_VARIATION_UPDATED
        ];
        yield [
            false,
            false,
            Entities\Application\ApplicationTracking::STATUS_NOT_SET,
            Entity::FINANCIAL_EVIDENCE_UPLOADED,
            Licence::LICENCE_TYPE_RESTRICTED,
            ApplicationCompletion::STATUS_VARIATION_UPDATED
        ];
        yield [
            false,
            false,
            Entities\Application\ApplicationTracking::STATUS_NOT_SET,
            Entity::FINANCIAL_EVIDENCE_UPLOAD_LATER,
            Licence::LICENCE_TYPE_SPECIAL_RESTRICTED,
            ApplicationCompletion::STATUS_VARIATION_UPDATED
        ];
        yield [
            false,
            true,
            Entities\Application\ApplicationTracking::STATUS_NOT_SET,
            Entity::FINANCIAL_EVIDENCE_UPLOAD_LATER,
            Licence::LICENCE_TYPE_SPECIAL_RESTRICTED,
            ApplicationCompletion::STATUS_VARIATION_REQUIRES_ATTENTION
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dataProviderTestGetApplicationOrganisationPersonsAdded')]
    public function testGetApplicationOrganisationPersonsAdded(
        mixed $applicationOrganisationPersonsActions,
        mixed $expectedApplicationOrganisationPersonsActions
    ): void {

        $applicationOrganisationPersons = $this->createMockApplicationOrganisationPersons(
            $applicationOrganisationPersonsActions
        );

        $expectedApplicationOrganisationPersons = $this->createMockApplicationOrganisationPersons(
            $expectedApplicationOrganisationPersonsActions
        );

        /* @var Entity $sut */
        $sut = m::mock(Entity::class)->makePartial();
        $sut->setApplicationOrganisationPersons($applicationOrganisationPersons);

        $applicationOrganisationPersonsAdded = $sut->getApplicationOrganisationPersonsAdded();

        $this->assertCount(
            count($expectedApplicationOrganisationPersons),
            $applicationOrganisationPersonsAdded
        );

        /* @var \Dvsa\Olcs\Api\Entity\Application\ApplicationOrganisationPerson $applicationOrganisationPersonAdded */
        foreach ($applicationOrganisationPersonsAdded as $applicationOrganisationPersonAdded) {
            $this->assertEquals(
                'A',
                $applicationOrganisationPersonAdded->getAction()
            );
        }
    }

    public static function dataProviderTestGetApplicationOrganisationPersonsAdded(): array
    {
        $dataProvider = [
            [
                ['A','A'],
                ['A','A']
            ],
            [
                ['A','D','U'],
                ['A']
            ],
            [
                ['D','U'],
                []
            ]
        ];

        return $dataProvider;
    }

    #[\PHPUnit\Framework\Attributes\Group('applicationEntity')]
    public function testGetPostSubmissionApplicationDocuments(): void
    {
        $category = new Entities\System\Category();
        $subCategory = new Entities\System\SubCategory();
        $operatingCentre = new OperatingCentre();

        $keptDocument = new Entities\Doc\Document('kept');
        $keptDocument->setCategory($category);
        $keptDocument->setSubCategory($subCategory);
        $keptDocument->setOperatingCentre($operatingCentre);
        $keptDocument->setIsPostSubmissionUpload(true);

        $notPostSubmissionDocument = new Entities\Doc\Document('not-post-submission');
        $notPostSubmissionDocument->setCategory($category);
        $notPostSubmissionDocument->setSubCategory($subCategory);
        $notPostSubmissionDocument->setOperatingCentre($operatingCentre);
        $notPostSubmissionDocument->setIsPostSubmissionUpload(false);

        $otherSubCategoryDocument = new Entities\Doc\Document('other-sub-category');
        $otherSubCategoryDocument->setCategory($category);
        $otherSubCategoryDocument->setSubCategory(new Entities\System\SubCategory());
        $otherSubCategoryDocument->setOperatingCentre($operatingCentre);
        $otherSubCategoryDocument->setIsPostSubmissionUpload(true);

        $otherCategoryDocument = new Entities\Doc\Document('other-category');
        $otherCategoryDocument->setCategory(new Entities\System\Category());
        $otherCategoryDocument->setSubCategory($subCategory);
        $otherCategoryDocument->setOperatingCentre($operatingCentre);
        $otherCategoryDocument->setIsPostSubmissionUpload(true);

        $otherOperatingCentreDocument = new Entities\Doc\Document('other-operating-centre');
        $otherOperatingCentreDocument->setCategory($category);
        $otherOperatingCentreDocument->setSubCategory($subCategory);
        $otherOperatingCentreDocument->setOperatingCentre(new OperatingCentre());
        $otherOperatingCentreDocument->setIsPostSubmissionUpload(true);

        $this->entity->setDocuments(
            new ArrayCollection(
                [
                    $otherCategoryDocument,
                    $notPostSubmissionDocument,
                    $otherSubCategoryDocument,
                    $keptDocument,
                    $otherOperatingCentreDocument,
                ]
            )
        );

        $this->assertSame(
            [$keptDocument],
            $this->entity->getPostSubmissionApplicationDocuments($category, $subCategory, $operatingCentre)->getValues()
        );
    }

    #[\Override]
    public function setUp(): void
    {
        $organisation = new Organisation();

        $licence = new Licence($organisation, new RefData(Licence::LICENCE_STATUS_NOT_SUBMITTED));
        $licence->setLicenceType(new RefData(Licence::LICENCE_TYPE_STANDARD_NATIONAL));

        $this->entity = $this->instantiate($this->entityClass);
        $this->entity->setLicence($licence);
        $this->entity->setLicenceType($licence->getLicenceType());
    }

    protected function setUpSut(): void
    {
        $this->sut = new Entity($this->licence(), new RefData(Entity::APPLICATION_STATUS_GRANTED), false);
    }

    /**
     * @return Licence
     */
    protected function licence(): Licence
    {
        return new Licence($this->organisation(), new RefData(Licence::LICENCE_STATUS_VALID));
    }

    /**
     * @return Organisation
     */
    protected function organisation(): Organisation
    {
        return new Organisation();
    }

    private function createMockApplicationOrganisationPersons(array $actions = []): ArrayCollection
    {
        $applicationOrganisationPersons = [];

        foreach ($actions as $action) {
            /* @var ApplicationOrganisationPerson $aop */
            $aop = m::mock(ApplicationOrganisationPerson::class)->makePartial();
            $aop->setAction($action);
            $applicationOrganisationPersons[] = $aop;
        }

        return new ArrayCollection($applicationOrganisationPersons);
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpUpdateInterimAuthVehicles')]
    public function testUpdateInterimAuthVehicles(mixed $interimAuthHgvVehicles, mixed $interimAuthLgvVehicles, mixed $expected): void
    {
        /** @var Entity $application */
        $application = $this->instantiate(Entity::class);
        $application->updateInterimAuthHgvVehicles($interimAuthHgvVehicles);
        $application->updateInterimAuthLgvVehicles($interimAuthLgvVehicles);

        $this->assertEquals($interimAuthHgvVehicles, $application->getInterimAuthHgvVehicles());
        $this->assertEquals($interimAuthLgvVehicles, $application->getInterimAuthLgvVehicles());
        $this->assertEquals($expected, $application->getInterimAuthVehicles());
    }

    public static function dpUpdateInterimAuthVehicles(): \Iterator
    {
        yield [null, null, 0];
        yield [0, 0, 0];
        yield [1, 0, 1];
        yield [0, 1, 1];
        yield [1, 1, 2];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpGetApplicableAuthProperties')]
    public function testGetApplicableAuthProperties(
        mixed $vehicleTypeId,
        mixed $licenceTypeId,
        mixed $totAuthLgvVehicles,
        mixed $expectedAuthProperties
    ): void {
        $application = m::mock(Entity::class)->makePartial();

        $vehicleTypeRefdata = new RefData($vehicleTypeId);
        $application->setVehicleType($vehicleTypeRefdata);

        $licenceTypeRefdata = new RefData($licenceTypeId);
        $application->setLicenceType($licenceTypeRefdata);

        $application->setTotAuthLgvVehicles($totAuthLgvVehicles);

        $this->assertEquals(
            $expectedAuthProperties,
            $application->getApplicableAuthProperties()
        );
    }

    public static function dpGetApplicableAuthProperties(): \Iterator
    {
        yield 'goods/standard international/lgv/null lgv count' => [
            RefData::APP_VEHICLE_TYPE_LGV,
            Licence::LICENCE_TYPE_STANDARD_INTERNATIONAL,
            null,
            [
                'totAuthLgvVehicles',
            ],
        ];
        yield 'goods/standard international/lgv/nonzero lgv count' => [
            RefData::APP_VEHICLE_TYPE_LGV,
            Licence::LICENCE_TYPE_STANDARD_INTERNATIONAL,
            5,
            [
                'totAuthLgvVehicles',
            ],
        ];
        yield 'goods/standard international/mixed/null lgv count' => [
            RefData::APP_VEHICLE_TYPE_MIXED,
            Licence::LICENCE_TYPE_STANDARD_INTERNATIONAL,
            null,
            [
                'totAuthVehicles',
                'totAuthTrailers',
            ],
        ];
        yield 'goods/standard international/mixed/zero lgv count' => [
            RefData::APP_VEHICLE_TYPE_MIXED,
            Licence::LICENCE_TYPE_STANDARD_INTERNATIONAL,
            0,
            [
                'totAuthHgvVehicles',
                'totAuthLgvVehicles',
                'totAuthTrailers',
            ],
        ];
        yield 'goods/standard international/mixed/nonzero lgv count' => [
            RefData::APP_VEHICLE_TYPE_MIXED,
            Licence::LICENCE_TYPE_STANDARD_INTERNATIONAL,
            4,
            [
                'totAuthHgvVehicles',
                'totAuthLgvVehicles',
                'totAuthTrailers',
            ],
        ];
        yield 'goods/other' => [
            RefData::APP_VEHICLE_TYPE_HGV,
            Licence::LICENCE_TYPE_STANDARD_NATIONAL,
            null,
            [
                'totAuthVehicles',
                'totAuthTrailers',
            ],
        ];
        yield 'psv/special restricted' => [
            RefData::APP_VEHICLE_TYPE_PSV,
            Licence::LICENCE_TYPE_SPECIAL_RESTRICTED,
            null,
            [],
        ];
        yield 'psv/other' => [
            RefData::APP_VEHICLE_TYPE_PSV,
            Licence::LICENCE_TYPE_STANDARD_NATIONAL,
            null,
            [
                'totAuthVehicles',
            ],
        ];
    }

    public function testGetApplicableAuthPropertiesException(): void
    {
        $this->expectException(RuntimeException::class);

        $application = m::mock(Entity::class)->makePartial();

        $vehicleTypeRefdata = new RefData('foo');
        $application->setVehicleType($vehicleTypeRefdata);

        $application->getApplicableAuthProperties();
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpIsVehicleTypeMixedWithLgv')]
    public function testIsVehicleTypeMixedWithLgv(mixed $vehicleTypeId, mixed $totAuthLgvVehicles, mixed $expected): void
    {
        $application = $this->instantiate(Entity::class);

        $application->setVehicleType(
            new RefData($vehicleTypeId)
        );

        $application->setTotAuthLgvVehicles($totAuthLgvVehicles);

        $this->assertEquals(
            $expected,
            $application->isVehicleTypeMixedWithLgv()
        );
    }

    public static function dpIsVehicleTypeMixedWithLgv(): \Iterator
    {
        yield [RefData::APP_VEHICLE_TYPE_PSV, null, false];
        yield [RefData::APP_VEHICLE_TYPE_HGV, null, false];
        yield [RefData::APP_VEHICLE_TYPE_MIXED, null, false];
        yield [RefData::APP_VEHICLE_TYPE_LGV, null, false];
        yield [RefData::APP_VEHICLE_TYPE_PSV, 0, false];
        yield [RefData::APP_VEHICLE_TYPE_HGV, 0, false];
        yield [RefData::APP_VEHICLE_TYPE_MIXED, 0, true];
        yield [RefData::APP_VEHICLE_TYPE_LGV, 0, false];
        yield [RefData::APP_VEHICLE_TYPE_PSV, 1, false];
        yield [RefData::APP_VEHICLE_TYPE_HGV, 1, false];
        yield [RefData::APP_VEHICLE_TYPE_MIXED, 1, true];
        yield [RefData::APP_VEHICLE_TYPE_LGV, 1, false];
    }

    public function testGetOutstandingGrantFees(): void
    {
        $application = $this->instantiate(Entity::class);

        $this->assertEmpty($application->getOutstandingGrantFees());

        /** @var FeeEntity $fee */
        $fee = m::mock(FeeEntity::class)
            ->expects('isGrantFee')->withNoArgs()
            ->andReturn(true)
            ->shouldReceive('isOutstanding')->withNoArgs()->once()
            ->andReturn(true)
            ->shouldReceive('getId')->withNoArgs()->once()
            ->andReturn(99)
            ->getMock();

        $application->setFees(new ArrayCollection([$fee]));

        $expected = [99 => $fee];

        $this->assertEquals($expected, $application->getOutstandingGrantFees());
    }

    public function testCanAutoGrantReturnsFalseForNonVariation(): void
    {
        $sut = $this->instantiate(Entity::class);
        $sut->setIsVariation(false);

        $this->assertFalse($sut->canAutoGrant());
    }

    public function testCanAutoGrantReturnsFalseWhenNoOCChanges(): void
    {
        $sut = m::mock(Entity::class)->makePartial();
        $sut->setIsVariation(true);

        $variationCompletion = [
            'operating_centres' => ApplicationCompletion::STATUS_NOT_STARTED,
            'type_of_licence' => ApplicationCompletion::STATUS_NOT_STARTED,
        ];

        $sut->shouldReceive('getVariationCompletion')->withNoArgs()->once()->andReturn($variationCompletion);

        $this->assertFalse($sut->canAutoGrant());
    }

    public function testCanAutoGrantReturnsFalseWhenOtherSectionsChanged(): void
    {
        $sut = m::mock(Entity::class)->makePartial();
        $sut->setIsVariation(true);

        $variationCompletion = [
            'operating_centres' => ApplicationCompletion::STATUS_VARIATION_UPDATED,
            'addresses' => ApplicationCompletion::STATUS_VARIATION_UPDATED,  // Other section changed
            'undertakings' => ApplicationCompletion::STATUS_VARIATION_UPDATED,
        ];

        $sut->shouldReceive('getVariationCompletion')->withNoArgs()->once()->andReturn($variationCompletion);

        $this->assertFalse($sut->canAutoGrant());
    }

    public function testCanAutoGrantReturnsFalseWhenHasAdditions(): void
    {
        $sut = m::mock(Entity::class)->makePartial();
        $sut->setIsVariation(true);

        $variationCompletion = [
            'operating_centres' => ApplicationCompletion::STATUS_VARIATION_UPDATED,
        ];

        $sut->shouldReceive('getVariationCompletion')->withNoArgs()->once()->andReturn($variationCompletion);

        $licence = m::mock(Licence::class);
        $licence->shouldReceive('getOperatingCentres')->withNoArgs()->once()->andReturn(new ArrayCollection([
            m::mock(), // 2 existing OCs
            m::mock(),
        ]));
        $sut->shouldReceive('getLicence')->withNoArgs()->once()->andReturn($licence);

        $aocAdd = m::mock(ApplicationOperatingCentre::class);
        $aocAdd->shouldReceive('getAction')->withNoArgs()->once()->andReturn(ApplicationOperatingCentre::ACTION_ADD);

        $sut->shouldReceive('getOperatingCentres')->withNoArgs()->once()->andReturn(new ArrayCollection([$aocAdd]));

        $this->assertFalse($sut->canAutoGrant());
    }

    public function testCanAutoGrantReturnsFalseWhenHasModifications(): void
    {
        $sut = m::mock(Entity::class)->makePartial();
        $sut->setIsVariation(true);

        $variationCompletion = [
            'operating_centres' => ApplicationCompletion::STATUS_VARIATION_UPDATED,
        ];

        $sut->shouldReceive('getVariationCompletion')->withNoArgs()->once()->andReturn($variationCompletion);

        $licence = m::mock(Licence::class);
        $licence->shouldReceive('getOperatingCentres')->withNoArgs()->once()->andReturn(new ArrayCollection([
            m::mock(), // 2 existing OCs
            m::mock(),
        ]));
        $sut->shouldReceive('getLicence')->withNoArgs()->once()->andReturn($licence);

        $aocUpdate = m::mock(ApplicationOperatingCentre::class);
        $aocUpdate->shouldReceive('getAction')
            ->withNoArgs()->once()->andReturn(ApplicationOperatingCentre::ACTION_UPDATE);

        $sut->shouldReceive('getOperatingCentres')->withNoArgs()->once()->andReturn(new ArrayCollection([$aocUpdate]));

        $this->assertFalse($sut->canAutoGrant());
    }

    public function testCanAutoGrantReturnsFalseWhenNoRemainingOCs(): void
    {
        $sut = m::mock(Entity::class)->makePartial();
        $sut->setIsVariation(true);

        $variationCompletion = [
            'operating_centres' => ApplicationCompletion::STATUS_VARIATION_UPDATED,
        ];

        $sut->shouldReceive('getVariationCompletion')->withNoArgs()->once()->andReturn($variationCompletion);

        // Only 1 OC on licence
        $licence = m::mock(Licence::class);
        $licence->shouldReceive('getOperatingCentres')->withNoArgs()->once()->andReturn(new ArrayCollection([
            m::mock(),
        ]));
        $sut->shouldReceive('getLicence')->withNoArgs()->once()->andReturn($licence);

        // Deleting the only OC
        $aocDelete = m::mock(ApplicationOperatingCentre::class);
        $aocDelete->shouldReceive('getAction')
            ->withNoArgs()->once()->andReturn(ApplicationOperatingCentre::ACTION_DELETE);

        $sut->shouldReceive('getOperatingCentres')->withNoArgs()->once()->andReturn(new ArrayCollection([$aocDelete]));

        $this->assertFalse($sut->canAutoGrant());
    }

    public function testCanAutoGrantReturnsFalseWhenNoRemovals(): void
    {
        $sut = m::mock(Entity::class)->makePartial();
        $sut->setIsVariation(true);

        $variationCompletion = [
            'operating_centres' => ApplicationCompletion::STATUS_VARIATION_UPDATED,
        ];

        $sut->shouldReceive('getVariationCompletion')->withNoArgs()->once()->andReturn($variationCompletion);

        $licence = m::mock(Licence::class);
        $licence->shouldReceive('getOperatingCentres')->withNoArgs()->once()->andReturn(new ArrayCollection([
            m::mock(),
            m::mock(),
        ]));
        $sut->shouldReceive('getLicence')->withNoArgs()->once()->andReturn($licence);

        // No deletions
        $sut->shouldReceive('getOperatingCentres')->withNoArgs()->once()->andReturn(new ArrayCollection());

        $this->assertFalse($sut->canAutoGrant());
    }

    public function testCanAutoGrantReturnsTrueForValidScenario(): void
    {
        $sut = m::mock(Entity::class)->makePartial();
        $sut->setIsVariation(true);

        $variationCompletion = [
            'operating_centres' => ApplicationCompletion::STATUS_VARIATION_UPDATED,
            'undertakings' => ApplicationCompletion::STATUS_VARIATION_UPDATED, // This is ignored
        ];

        $sut->shouldReceive('getVariationCompletion')->withNoArgs()->once()->andReturn($variationCompletion);

        // 2 OCs on licence
        $licence = m::mock(Licence::class);
        $licence->shouldReceive('getOperatingCentres')->withNoArgs()->once()->andReturn(new ArrayCollection([
            m::mock(),
            m::mock(),
        ]));
        $sut->shouldReceive('getLicence')->withNoArgs()->once()->andReturn($licence);

        // Deleting 1 OC
        $aocDelete = m::mock(ApplicationOperatingCentre::class);
        $aocDelete->shouldReceive('getAction')
            ->withNoArgs()->once()->andReturn(ApplicationOperatingCentre::ACTION_DELETE);

        $sut->shouldReceive('getOperatingCentres')->withNoArgs()->once()->andReturn(new ArrayCollection([$aocDelete]));

        $this->assertTrue($sut->canAutoGrant());
    }

    public function testGetAutoGrantChangeSummaryReturnsEmptyWhenNotAutoGranted(): void
    {
        $sut = $this->instantiate(Entity::class);
        $sut->setWasAutoGranted(false);

        $result = $sut->getAutoGrantChangeSummary();

        $this->assertIsArray($result);
        $this->assertEmpty($result);
    }

    public function testGetAutoGrantChangeSummaryReturnsAddressAndVehicleReduction(): void
    {
        $totAuthVehicles = 10;
        $totAuthTrailers = 5;
        $sut = m::mock(Entity::class)->makePartial();
        $sut->setWasAutoGranted(true);
        $sut->setTotAuthVehicles($totAuthVehicles);
        $sut->setTotAuthTrailers($totAuthTrailers);

        $address = m::mock(Address::class);
        $address->shouldReceive('getAddressLine1')->withNoArgs()->once()->andReturn('123 Test Street');
        $address->shouldReceive('getAddressLine2')->withNoArgs()->once()->andReturn('Test District');
        $address->shouldReceive('getAddressLine3')->withNoArgs()->once()->andReturn(null);
        $address->shouldReceive('getTown')->withNoArgs()->once()->andReturn('Testville');
        $address->shouldReceive('getPostcode')->withNoArgs()->once()->andReturn('TE1 1ST');

        $oc = m::mock(OperatingCentre::class);
        $oc->shouldReceive('getAddress')->withNoArgs()->once()->andReturn($address);

        $aoc = m::mock(ApplicationOperatingCentre::class);
        $aoc->shouldReceive('getAction')->withNoArgs()->once()->andReturn(ApplicationOperatingCentre::ACTION_DELETE);
        $aoc->shouldReceive('getOperatingCentre')->withNoArgs()->once()->andReturn($oc);

        $sut->shouldReceive('getOperatingCentres')->withNoArgs()->once()->andReturn(new ArrayCollection([$aoc]));

        $result = $sut->getAutoGrantChangeSummary();

        $this->assertEquals($totAuthVehicles, $result['newTotal']);
        $this->assertEquals($totAuthTrailers, $result['newTotalTrailers']);

        $messages = $result['messages'];
        $this->assertCount(2, $messages);
        $this->assertStringContainsString('123 TEST STREET TEST DISTRICT TESTVILLE TE1 1ST', (string) $messages[0]);
        $this->assertStringContainsString('Your updated vehicle authority is now 10 vehicles and 5 trailers.', (string) $messages[1]);
    }

    public function testGetAutoGrantChangeSummaryHandlesMultipleOCRemovals(): void
    {
        $totAuthVehicles = 20;
        $totAuthTrailers = 10;
        $sut = m::mock(Entity::class)->makePartial();
        $sut->setWasAutoGranted(true);
        $sut->setTotAuthVehicles($totAuthVehicles);
        $sut->setTotAuthTrailers($totAuthTrailers);

        $address1 = m::mock(Address::class);
        $address1->shouldReceive('getAddressLine1')->withNoArgs()->once()->andReturn('1 First Street');
        $address1->shouldReceive('getAddressLine2')->withNoArgs()->once()->andReturn(null);
        $address1->shouldReceive('getAddressLine3')->withNoArgs()->once()->andReturn(null);
        $address1->shouldReceive('getTown')->withNoArgs()->once()->andReturn('Town1');
        $address1->shouldReceive('getPostcode')->withNoArgs()->once()->andReturn('T1 1AA');

        $oc1 = m::mock(OperatingCentre::class);
        $oc1->shouldReceive('getAddress')->withNoArgs()->once()->andReturn($address1);

        $aoc1 = m::mock(ApplicationOperatingCentre::class);
        $aoc1->shouldReceive('getAction')->withNoArgs()->once()->andReturn(ApplicationOperatingCentre::ACTION_DELETE);
        $aoc1->shouldReceive('getOperatingCentre')->withNoArgs()->once()->andReturn($oc1);

        $address2 = m::mock(Address::class);
        $address2->shouldReceive('getAddressLine1')->withNoArgs()->once()->andReturn('2 Second Avenue');
        $address2->shouldReceive('getAddressLine2')->withNoArgs()->once()->andReturn(null);
        $address2->shouldReceive('getAddressLine3')->withNoArgs()->once()->andReturn(null);
        $address2->shouldReceive('getTown')->withNoArgs()->once()->andReturn('Town2');
        $address2->shouldReceive('getPostcode')->withNoArgs()->once()->andReturn('T2 2BB');

        $oc2 = m::mock(OperatingCentre::class);
        $oc2->shouldReceive('getAddress')->withNoArgs()->once()->andReturn($address2);

        $aoc2 = m::mock(ApplicationOperatingCentre::class);
        $aoc2->shouldReceive('getAction')->withNoArgs()->once()->andReturn(ApplicationOperatingCentre::ACTION_DELETE);
        $aoc2->shouldReceive('getOperatingCentre')->withNoArgs()->once()->andReturn($oc2);

        $sut->shouldReceive('getOperatingCentres')
            ->withNoArgs()->once()->andReturn(new ArrayCollection([$aoc1, $aoc2]));

        $result = $sut->getAutoGrantChangeSummary();

        $this->assertEquals($totAuthVehicles, $result['newTotal']);
        $this->assertEquals($totAuthTrailers, $result['newTotalTrailers']);

        $messages = $result['messages'];
        $this->assertCount(3, $messages); // 2 OC removals + 1 vehicle reduction message
        $this->assertStringContainsString('1 FIRST STREET TOWN1 T1 1AA', (string) $messages[0]);
        $this->assertStringContainsString('2 SECOND AVENUE TOWN2 T2 2BB', (string) $messages[1]);
        $this->assertStringContainsString('Your updated vehicle authority is now 20 vehicles and 10 trailers.', (string) $messages[2]);
    }

    public function testShowPeriodOfGraceQuestionNotVariation(): void
    {
        $application = self::instantiate(Entity::class);
        $application->setIsVariation(false);

        $licence = m::mock(Licence::class);
        $licence->expects('isRestricted')->never();
        $licence->expects('isSpecialRestricted')->never();
        $licence->expects('hasTransportManager')->never();
        $application->setLicence($licence);

        $this->assertFalse($application->showPeriodOfGraceQuestion());
    }

    public function testShowPeriodOfGraceQuestionRestrictedLicence(): void
    {
        $application = self::instantiate(Entity::class);
        $application->setIsVariation(true);

        $licence = m::mock(Licence::class);
        $licence->expects('isRestricted')->withNoArgs()->andReturnTrue();
        $licence->expects('isSpecialRestricted')->never();
        $licence->expects('hasTransportManager')->never();
        $application->setLicence($licence);

        $this->assertFalse($application->showPeriodOfGraceQuestion());
    }

    public function testShowPeriodOfGraceQuestionSpecialRestrictedLicence(): void
    {
        $application = self::instantiate(Entity::class);
        $application->setIsVariation(true);

        $licence = m::mock(Licence::class);
        $licence->expects('isRestricted')->withNoArgs()->andReturnFalse();
        $licence->expects('isSpecialRestricted')->withNoArgs()->andReturnTrue();
        $licence->expects('hasTransportManager')->never();
        $application->setLicence($licence);

        $this->assertFalse($application->showPeriodOfGraceQuestion());
    }

    public function testShowPeriodOfGraceQuestionLicenceHasTm(): void
    {
        $application = self::instantiate(Entity::class);
        $application->setIsVariation(true);

        $licence = m::mock(Licence::class);
        $licence->expects('isRestricted')->withNoArgs()->andReturnFalse();
        $licence->expects('isSpecialRestricted')->withNoArgs()->andReturnFalse();
        $licence->expects('hasTransportManager')->withNoArgs()->andReturnTrue();
        $application->setLicence($licence);

        $this->assertFalse($application->showPeriodOfGraceQuestion());
    }

    /**
     * tests the method both with a TM on the application (false), and with a TM present (true)
     */
    public function testShowPeriodOfGraceQuestionCriteriaMet(): void
    {
        $application = self::instantiate(Entity::class);
        $application->setIsVariation(true);

        $licence = m::mock(Licence::class);
        $licence->expects('isRestricted')->withNoArgs()->andReturnFalse()->twice();
        $licence->expects('isSpecialRestricted')->withNoArgs()->andReturnFalse()->twice();
        $licence->expects('hasTransportManager')->withNoArgs()->andReturnFalse()->twice();
        $application->setLicence($licence);

        $application->setTransportManagers(new ArrayCollection());
        $this->assertFalse($application->showPeriodOfGraceQuestion());

        $tmApplication = m::mock(TransportManagerApplication::class);
        $tmApplications = new ArrayCollection([$tmApplication]);
        $application->setTransportManagers($tmApplications);
        $this->assertTrue($application->showPeriodOfGraceQuestion());
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpRequiresKnowledgeExperience')]
    public function testRequiresKnowledgeExperience(
        bool $isVariation,
        string $niFlag,
        string $goodsOrPsv,
        string $licenceType,
        ?string $prevHasLicence,
        ?string $prevHadLicence,
        bool $expected
    ): void {
        /** @var RefData $goodsOrPsvRefData */
        $goodsOrPsvRefData = m::mock(RefData::class)->makePartial();
        $goodsOrPsvRefData->setId($goodsOrPsv);

        /** @var RefData $licenceTypeRefData */
        $licenceTypeRefData = m::mock(RefData::class)->makePartial();
        $licenceTypeRefData->setId($licenceType);

        /** @var Entity $application */
        $application = $this->instantiate(Entity::class);

        $application->setIsVariation($isVariation);
        $application->setNiFlag($niFlag);
        $application->setGoodsOrPsv($goodsOrPsvRefData);
        $application->setLicenceType($licenceTypeRefData);
        $application->setPrevHasLicence($prevHasLicence);
        $application->setPrevHadLicence($prevHadLicence);

        $this->assertEquals(
            $expected,
            $application->requiresKnowledgeExperience()
        );
    }

    public static function dpRequiresKnowledgeExperience(): \Iterator
    {
        yield 'yes yes' => [
            false,
            'N',
            Licence::LICENCE_CATEGORY_GOODS_VEHICLE,
            Licence::LICENCE_TYPE_STANDARD_NATIONAL,
            'Y',
            'Y',
            false,
        ];

        yield 'yes no' => [
            false,
            'N',
            Licence::LICENCE_CATEGORY_GOODS_VEHICLE,
            Licence::LICENCE_TYPE_STANDARD_NATIONAL,
            'Y',
            'N',
            false,
        ];

        yield 'no yes' => [
            false,
            'N',
            Licence::LICENCE_CATEGORY_GOODS_VEHICLE,
            Licence::LICENCE_TYPE_STANDARD_NATIONAL,
            'N',
            'Y',
            false,
        ];

        yield 'no no' => [
            false,
            'N',
            Licence::LICENCE_CATEGORY_GOODS_VEHICLE,
            Licence::LICENCE_TYPE_STANDARD_NATIONAL,
            'N',
            'N',
            true,
        ];

        yield 'NI application' => [
            false,
            'Y',
            Licence::LICENCE_CATEGORY_GOODS_VEHICLE,
            Licence::LICENCE_TYPE_STANDARD_NATIONAL,
            'N',
            'N',
            false,
        ];

        yield 'restricted PSV' => [
            false,
            'N',
            Licence::LICENCE_CATEGORY_PSV,
            Licence::LICENCE_TYPE_RESTRICTED,
            'N',
            'N',
            true,
        ];

        yield 'restricted PSV with a previous licence' => [
            false,
            'N',
            Licence::LICENCE_CATEGORY_PSV,
            Licence::LICENCE_TYPE_RESTRICTED,
            'Y',
            'N',
            false,
        ];

        yield 'standard national PSV' => [
            false,
            'N',
            Licence::LICENCE_CATEGORY_PSV,
            Licence::LICENCE_TYPE_STANDARD_NATIONAL,
            'N',
            'N',
            true,
        ];

        yield 'restricted goods' => [
            false,
            'N',
            Licence::LICENCE_CATEGORY_GOODS_VEHICLE,
            Licence::LICENCE_TYPE_RESTRICTED,
            'N',
            'N',
            true,
        ];

        yield 'no, answer not given' => [
            false,
            'N',
            Licence::LICENCE_CATEGORY_GOODS_VEHICLE,
            Licence::LICENCE_TYPE_STANDARD_NATIONAL,
            'N',
            null,
            false,
        ];

        yield 'answer not given, no' => [
            false,
            'N',
            Licence::LICENCE_CATEGORY_GOODS_VEHICLE,
            Licence::LICENCE_TYPE_STANDARD_NATIONAL,
            null,
            'N',
            false,
        ];

        yield 'variation' => [
            true,
            'N',
            Licence::LICENCE_CATEGORY_GOODS_VEHICLE,
            Licence::LICENCE_TYPE_STANDARD_NATIONAL,
            'N',
            'N',
            false,
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpRequiresKnowledgeExperienceBySubmission')]
    public function testRequiresKnowledgeExperienceBySubmission(
        string $status,
        string $appliedVia,
        ?int $knowledgeExperienceStatus,
        bool $expected
    ): void {
        /** @var Entity $application */
        $application = $this->instantiate(Entity::class);

        $application->setIsVariation(false);
        $application->setNiFlag('N');
        $application->setGoodsOrPsv(new RefData(Licence::LICENCE_CATEGORY_GOODS_VEHICLE));
        $application->setLicenceType(new RefData(Licence::LICENCE_TYPE_STANDARD_NATIONAL));
        $application->setPrevHasLicence('N');
        $application->setPrevHadLicence('N');
        $application->setStatus(new RefData($status));
        $application->setAppliedVia(new RefData($appliedVia));

        $completion = new ApplicationCompletion($application);
        $completion->setKnowledgeExperienceStatus($knowledgeExperienceStatus);
        $application->setApplicationCompletion($completion);

        $this->assertSame($expected, $application->requiresKnowledgeExperience());
    }

    public static function dpRequiresKnowledgeExperienceBySubmission(): \Iterator
    {
        yield 'not submitted, section not started' => [
            Entity::APPLICATION_STATUS_NOT_SUBMITTED,
            Entity::APPLIED_VIA_SELFSERVE,
            null,
            true,
        ];

        yield 'selfserve submitted before the section existed' => [
            Entity::APPLICATION_STATUS_UNDER_CONSIDERATION,
            Entity::APPLIED_VIA_SELFSERVE,
            null,
            false,
        ];

        yield 'selfserve submitted with the section completed' => [
            Entity::APPLICATION_STATUS_UNDER_CONSIDERATION,
            Entity::APPLIED_VIA_SELFSERVE,
            ApplicationCompletion::STATUS_COMPLETE,
            true,
        ];

        yield 'selfserve granted before the section existed' => [
            Entity::APPLICATION_STATUS_VALID,
            Entity::APPLIED_VIA_SELFSERVE,
            null,
            false,
        ];

        yield 'internally created, section not started' => [
            Entity::APPLICATION_STATUS_UNDER_CONSIDERATION,
            Entity::APPLIED_VIA_POST,
            null,
            true,
        ];
    }
}
