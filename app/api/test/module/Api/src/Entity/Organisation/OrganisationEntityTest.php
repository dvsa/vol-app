<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Entity\Organisation;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Criteria;
use Dvsa\Olcs\Api\Entity\Application\Application as ApplicationEntity;
use Dvsa\Olcs\Api\Entity\Licence\Licence as LicenceEntity;
use Dvsa\Olcs\Api\Entity\Organisation\Disqualification;
use Dvsa\Olcs\Api\Entity\Organisation\Organisation as Entity;
use Dvsa\Olcs\Api\Entity\Organisation\OrganisationUser;
use Dvsa\Olcs\Api\Entity\Organisation\TradingName;
use Dvsa\Olcs\Api\Entity\Permits\IrhpApplication;
use Dvsa\Olcs\Api\Entity\Permits\IrhpPermitStock;
use Dvsa\Olcs\Api\Entity\System\RefData;
use Dvsa\Olcs\Api\Entity\User\User as UserEntity;
use Dvsa\OlcsTest\Api\Entity\Abstracts\EntityTester;
use Mockery as m;
use Doctrine\ORM\EntityNotFoundException;

/**
 * Organisation Entity Unit Tests
 *
 * Initially auto-generated but won't be overridden
 */
final class OrganisationEntityTest extends EntityTester
{
    /**
     * Define the entity to test
     *
     * @var string
     */
    protected $entityClass = Entity::class;

    /**
     * The generic test passes strings, and setType() needs a RefData to work out the Companies House number
     */
    #[\Override]
    public function getGettersAndSetters(): mixed
    {
        return array_filter(
            parent::getGettersAndSetters(),
            static fn (array $testCase): bool => $testCase[0] !== 'Type'
        );
    }

    public function testHasInforceLicences(): void
    {
        /** @var Entity $organisation */
        $organisation = m::mock(Entity::class)->makePartial();
        $licences = m::mock();
        $organisation->expects('getLicences')->withNoArgs()->andReturn($licences);
        $licences->expects('matching')
            ->with(m::type(Criteria::class))
            ->andReturnUsing(
                function (Criteria $criteria) {

                    /** @var \Doctrine\Common\Collections\Expr\Comparison $expr */
                    $expr = $criteria->getWhereExpression();

                    $this->assertEquals('inForceDate', $expr->getField());
                    $this->assertEquals('<>', $expr->getOperator());
                    $this->assertEquals(null, $expr->getValue()->getValue());

                    $collection = m::mock();
                    $collection->expects('toArray')->withNoArgs()
                        ->andReturn(['foo']);

                    return $collection;
                }
            );

        $this->assertTrue($organisation->hasInforceLicences());
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('organisationDataProvider')]
    public function testUpdateOrganisation(mixed $isIrfo, mixed $lastName, mixed $expectedName, mixed $allowEmail): void
    {
        $organisation = new Entity();

        $organisation->updateOrganisation(
            'name',
            '12345678',
            'fname',
            $lastName,
            $isIrfo,
            'nob',
            ['cpid'],
            $allowEmail
        );

        $this->assertEquals($organisation->getCpid(), ['cpid']);
        $this->assertEquals($organisation->getName(), $expectedName);
        $this->assertEquals('12345678', $organisation->getCompanyOrLlpNo());
        $this->assertEquals($organisation->getIsIrfo(), $isIrfo);
        $this->assertEquals('nob', $organisation->getNatureOfBusiness());
        $this->assertEquals($organisation->getAllowEmail(), $allowEmail);
    }

    public static function organisationDataProvider(): \Iterator
    {
        yield ['Y', 'lname', 'fname lname', 'Y'];
        yield ['N', '', 'name','N'];
    }

    public function testGetAdminOrganisationUsers(): void
    {
        $mockOrgUser1 = m::mock(OrganisationUser::class)
            ->shouldReceive('getUser')->withNoArgs()
            ->once()
            ->andReturn(
                m::mock(UserEntity::class)
                    ->shouldReceive('getAccountDisabled')->withNoArgs()->andReturn('N')->once()
                    ->getMock()
            )
            ->getMock();

        $mockOrgUser2 = m::mock(OrganisationUser::class)
            ->shouldReceive('getUser')->withNoArgs()
            ->once()
            ->andReturn(
                m::mock(UserEntity::class)
                    ->shouldReceive('getAccountDisabled')->withNoArgs()->andReturn('Y')->once()
                    ->getMock()
            )
            ->getMock();

        //  not user entity
        $mockOrgUser3 = m::mock(OrganisationUser::class)
            ->shouldReceive('getUser')->withNoArgs()->once()->andReturn(m::mock())
            ->getMock();

        $collection = new ArrayCollection([$mockOrgUser1, $mockOrgUser2, $mockOrgUser3]);

        /** @var Entity | m\MockInterface $sut */
        $sut = m::mock(Entity::class)->makePartial();
        $organisationUsers = m::mock();
        $sut->expects('getOrganisationUsers')->withNoArgs()->andReturn($organisationUsers);
        $organisationUsers->expects('matching')
            ->with(m::type(Criteria::class))
            ->andReturn($collection);

        $expected = new ArrayCollection();
        $expected->add($mockOrgUser1);

        $this->assertEquals($expected, $sut->getAdminOrganisationUsers());
    }

    public function testGetAdminOrganisationUsersWithException(): void
    {
        $mockOrgUser1 = m::mock(OrganisationUser::class)
            ->shouldReceive('getUser')->withNoArgs()
            ->once()
            ->andReturn(
                m::mock(UserEntity::class)
                    ->shouldReceive('getAccountDisabled')
                    ->withNoArgs()->andThrow(EntityNotFoundException::class)->once()
                    ->getMock()
            )
            ->getMock();

        $mockOrgUser2 = m::mock(OrganisationUser::class)
            ->shouldReceive('getUser')->withNoArgs()
            ->once()
            ->andReturn(
                m::mock(UserEntity::class)
                    ->shouldReceive('getAccountDisabled')->withNoArgs()->andReturn('Y')->once()
                    ->getMock()
            )
            ->getMock();

        //  not user entity
        $mockOrgUser3 = m::mock(OrganisationUser::class)
            ->shouldReceive('getUser')->withNoArgs()->once()->andReturn(m::mock())
            ->getMock();

        $collection = new ArrayCollection([$mockOrgUser1, $mockOrgUser2, $mockOrgUser3]);

        /** @var Entity | m\MockInterface $sut */
        $sut = m::mock(Entity::class)->makePartial();
        $organisationUsers = m::mock();
        $sut->expects('getOrganisationUsers')->withNoArgs()->andReturn($organisationUsers);
        $organisationUsers->expects('matching')
            ->with(m::type(Criteria::class))
            ->andReturn($collection);

        $this->assertEquals(new ArrayCollection(), $sut->getAdminOrganisationUsers());
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpTestHasAdminEmailAddresses')]
    public function testHasAdminEmailAddresses(array $emailsMap, mixed $expect): void
    {
        /** @var Entity | m\MockInterface $sut */
        $sut = m::mock(Entity::class)->makePartial();

        $orgUsers = [];
        foreach ($emailsMap as $email) {
            /** @var OrganisationUser | m\MockInterface $mockOrgUser */
            $mockOrgUser = m::mock(OrganisationUser::class)->makePartial();
            $mockOrgUser->setIsAdministrator(true);
            $user = m::mock();
            $mockOrgUser->expects('getUser')->withNoArgs()->andReturn($user);
            $contactDetails = m::mock();
            $user->expects('getContactDetails')->withNoArgs()->andReturn($contactDetails);
            $contactDetails->expects('getEmailAddress')->withNoArgs()->andReturn($email);

            $orgUsers[] = $mockOrgUser;
        }

        $sut->expects('getAdminOrganisationUsers')->withNoArgs()->andReturn($orgUsers);

        $this->assertEquals($expect, $sut->hasAdminEmailAddresses());
    }

    public static function dpTestHasAdminEmailAddresses(): \Iterator
    {
        yield [
            'emailsMap' => [
                null,
                '',
                'unit_broken_emailaddress',
            ],
            'expect' => false,
        ];
        yield [
            'emailsMap' => [
                null,
                'aaa.bbb@domain.com',
            ],
            'expect' => true,
        ];
    }

    public static function dpOrgTypes(): \Iterator
    {
        yield [Entity::ORG_TYPE_SOLE_TRADER];
        yield [Entity::ORG_TYPE_IRFO];
        yield [Entity::ORG_TYPE_LLP];
        yield [Entity::ORG_TYPE_OTHER];
        yield [Entity::ORG_TYPE_PARTNERSHIP];
        yield [Entity::ORG_TYPE_REGISTERED_COMPANY];
    }

    /**
     * @param string $typeId
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('dpOrgTypes')]
    public function testIsSoleTrader(mixed $typeId): void
    {
        $type = new \Dvsa\Olcs\Api\Entity\System\RefData();
        $type->setId($typeId);
        $organisation = new Entity();
        $organisation->setType($type);

        $this->assertSame($typeId === Entity::ORG_TYPE_SOLE_TRADER, $organisation->isSoleTrader());
    }

    /**
     * @param string $typeId
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('dpOrgTypes')]
    public function testIsPartnership(mixed $typeId): void
    {
        $type = new \Dvsa\Olcs\Api\Entity\System\RefData();
        $type->setId($typeId);
        $organisation = new Entity();
        $organisation->setType($type);

        $this->assertSame($typeId === Entity::ORG_TYPE_PARTNERSHIP, $organisation->isPartnership());
    }

    public function testIsUnlicensed(): void
    {
        /** @var Entity $organisation */
        $organisation = $this->instantiate($this->entityClass);

        $this->assertFalse($organisation->isUnlicensed());

        $organisation->setIsUnlicensed(true);

        $this->assertTrue($organisation->isUnlicensed());
    }

    /**
     * Tests fetching a licence from the organisation using the licNo
     */
    public function testGetLicenceByLicNo(): void
    {
        $licNo = 'PD8538936';

        /** @var Entity | m\MockInterface $organisation */
        $organisation = m::mock(Entity::class)->makePartial();
        $licences = m::mock();
        $organisation->expects('getLicences')->withNoArgs()->andReturn($licences);
        $licences->expects('matching')
            ->with(m::type(Criteria::class))
            ->andReturnUsing(
                function (Criteria $criteria) {
                    $licNo = 'PD8538936';

                    /** @var \Doctrine\Common\Collections\Expr\Comparison $expr */
                    $expr = $criteria->getWhereExpression();

                    $this->assertEquals('licNo', $expr->getField());
                    $this->assertEquals('=', $expr->getOperator());
                    $this->assertEquals($licNo, $expr->getValue()->getValue());

                    $collection = m::mock();
                    $collection->expects('toArray')->withNoArgs()
                        ->andReturn(['licence']);

                    return $collection;
                }
            );

        $this->assertEquals(
            ['licence'],
            $organisation->getLicenceByLicNo($licNo)->toArray()
        );
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpActiveLicences')]
    public function testGetActiveLicences(mixed $goodsOrPsv, mixed $status, mixed $expectedAny, mixed $expectedGoods, mixed $expectedPsv): void
    {
        $licence = m::mock(LicenceEntity::class)->makePartial();
        $licence->setStatus(new RefData($status));
        $licence->setGoodsOrPsv(new RefData($goodsOrPsv));

        $collection = new ArrayCollection([$licence]);

        /** @var Entity | m\MockInterface $organisation */
        $organisation = m::mock(Entity::class)->makePartial();
        $organisation->setLicences($collection);

        $this->assertEquals(
            $expectedAny,
            $organisation->getActiveLicences()->contains($licence)
        );

        $this->assertEquals(
            $expectedGoods,
            $organisation->getActiveLicences(LicenceEntity::LICENCE_CATEGORY_GOODS_VEHICLE)->contains($licence)
        );

        $this->assertEquals(
            $expectedPsv,
            $organisation->getActiveLicences(LicenceEntity::LICENCE_CATEGORY_PSV)->contains($licence)
        );
    }

    public static function dpActiveLicences(): \Iterator
    {
        yield [null, LicenceEntity::LICENCE_STATUS_VALID, true, false, false];
        yield [null, LicenceEntity::LICENCE_STATUS_SUSPENDED, true, false, false];
        yield [null, LicenceEntity::LICENCE_STATUS_CURTAILED, true, false, false];
        yield [null, LicenceEntity::LICENCE_STATUS_SURRENDER_UNDER_CONSIDERATION, true, false, false];
        yield [null, LicenceEntity::LICENCE_STATUS_NOT_SUBMITTED, false, false, false];
        yield [null, LicenceEntity::LICENCE_STATUS_UNDER_CONSIDERATION, false, false, false];
        yield [LicenceEntity::LICENCE_CATEGORY_GOODS_VEHICLE, LicenceEntity::LICENCE_STATUS_VALID, true, true, false];
        yield [LicenceEntity::LICENCE_CATEGORY_GOODS_VEHICLE, LicenceEntity::LICENCE_STATUS_SUSPENDED, true, true, false];
        yield [LicenceEntity::LICENCE_CATEGORY_GOODS_VEHICLE, LicenceEntity::LICENCE_STATUS_CURTAILED, true, true, false];
        yield [LicenceEntity::LICENCE_CATEGORY_GOODS_VEHICLE, LicenceEntity::LICENCE_STATUS_SURRENDER_UNDER_CONSIDERATION, true, true, false];
        yield [LicenceEntity::LICENCE_CATEGORY_GOODS_VEHICLE, LicenceEntity::LICENCE_STATUS_NOT_SUBMITTED, false, false, false];
        yield [LicenceEntity::LICENCE_CATEGORY_GOODS_VEHICLE, LicenceEntity::LICENCE_STATUS_UNDER_CONSIDERATION, false, false, false];
        yield [LicenceEntity::LICENCE_CATEGORY_PSV, LicenceEntity::LICENCE_STATUS_VALID, true, false, true];
        yield [LicenceEntity::LICENCE_CATEGORY_PSV, LicenceEntity::LICENCE_STATUS_SUSPENDED, true, false, true];
        yield [LicenceEntity::LICENCE_CATEGORY_PSV, LicenceEntity::LICENCE_STATUS_CURTAILED, true, false, true];
        yield [LicenceEntity::LICENCE_CATEGORY_PSV, LicenceEntity::LICENCE_STATUS_SURRENDER_UNDER_CONSIDERATION, true, false, true];
        yield [LicenceEntity::LICENCE_CATEGORY_PSV, LicenceEntity::LICENCE_STATUS_NOT_SUBMITTED, false, false, false];
        yield [LicenceEntity::LICENCE_CATEGORY_PSV, LicenceEntity::LICENCE_STATUS_UNDER_CONSIDERATION, false, false, false];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpActiveLicences')]
    public function testHasActiveLicences(mixed $goodsOrPsv, mixed $status, mixed $expectedAny, mixed $expectedGoods, mixed $expectedPsv): void
    {
        $licence = m::mock(LicenceEntity::class)->makePartial();
        $licence->setStatus(new RefData($status));
        $licence->setGoodsOrPsv(new RefData($goodsOrPsv));

        $collection = new ArrayCollection([$licence]);

        /** @var Entity | m\MockInterface $organisation */
        $organisation = m::mock(Entity::class)->makePartial();
        $organisation->setLicences($collection);

        $this->assertEquals(
            $expectedAny,
            $organisation->hasActiveLicences()
        );

        $this->assertEquals(
            $expectedGoods,
            $organisation->hasActiveLicences(LicenceEntity::LICENCE_CATEGORY_GOODS_VEHICLE)
        );

        $this->assertEquals(
            $expectedPsv,
            $organisation->hasActiveLicences(LicenceEntity::LICENCE_CATEGORY_PSV)
        );
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpEligibleIrhpLicences')]
    public function testGetEligibleIrhpLicences(mixed $goodsOrPsv, mixed $status, mixed $licenceType, mixed $expected): void
    {
        $licence = m::mock(LicenceEntity::class)->makePartial();
        $licence->setStatus(new RefData($status));
        $licence->setGoodsOrPsv(new RefData($goodsOrPsv));
        $licence->setLicenceType(new RefData($licenceType));

        $collection = new ArrayCollection([$licence]);

        /** @var Entity | m\MockInterface $organisation */
        $organisation = m::mock(Entity::class)->makePartial();
        $organisation->setLicences($collection);

        $this->assertEquals(
            $expected,
            $organisation->getEligibleIrhpLicences()->contains($licence)
        );
    }

    public static function dpEligibleIrhpLicences(): \Iterator
    {
        yield [LicenceEntity::LICENCE_CATEGORY_GOODS_VEHICLE, LicenceEntity::LICENCE_STATUS_VALID, LicenceEntity::LICENCE_TYPE_STANDARD_INTERNATIONAL, true];
        yield [LicenceEntity::LICENCE_CATEGORY_GOODS_VEHICLE, LicenceEntity::LICENCE_STATUS_VALID, LicenceEntity::LICENCE_TYPE_STANDARD_NATIONAL, true];
        yield [LicenceEntity::LICENCE_CATEGORY_GOODS_VEHICLE, LicenceEntity::LICENCE_STATUS_VALID, LicenceEntity::LICENCE_TYPE_RESTRICTED, true];
        yield [LicenceEntity::LICENCE_CATEGORY_GOODS_VEHICLE, LicenceEntity::LICENCE_STATUS_VALID, LicenceEntity::LICENCE_TYPE_SPECIAL_RESTRICTED, false];
        yield [LicenceEntity::LICENCE_CATEGORY_GOODS_VEHICLE, LicenceEntity::LICENCE_STATUS_SUSPENDED, LicenceEntity::LICENCE_TYPE_STANDARD_INTERNATIONAL, true];
        yield [LicenceEntity::LICENCE_CATEGORY_GOODS_VEHICLE, LicenceEntity::LICENCE_STATUS_CURTAILED, LicenceEntity::LICENCE_TYPE_STANDARD_INTERNATIONAL, true];
        yield [LicenceEntity::LICENCE_CATEGORY_GOODS_VEHICLE, LicenceEntity::LICENCE_STATUS_UNDER_CONSIDERATION, LicenceEntity::LICENCE_TYPE_STANDARD_INTERNATIONAL, false];
        yield [LicenceEntity::LICENCE_CATEGORY_PSV, LicenceEntity::LICENCE_STATUS_VALID, LicenceEntity::LICENCE_TYPE_STANDARD_INTERNATIONAL, false];
        yield [null, LicenceEntity::LICENCE_STATUS_VALID, LicenceEntity::LICENCE_TYPE_STANDARD_INTERNATIONAL, false];
    }

    public function testGetEligibleIrhpLicencesForStock(): void
    {
        $permitAppId = 333;
        $activePermitApp = m::mock(IrhpApplication::class);
        $activePermitApp->shouldReceive('getId')->once()->withNoArgs()->andReturn($permitAppId);
        $stock = m::mock(IrhpPermitStock::class);

        $id1 = 111;
        $licNo1 = 'OB1234567';
        $trafficArea1 = 'traffic area 1';
        $isRestricted1 = true;
        $typeDesc1 = 'type description 1';

        $licence1 = m::mock(LicenceEntity::class);
        $licence1->shouldReceive('getId')->once()->withNoArgs()->andReturn($id1);
        $licence1->expects('getActiveIrhpApplication')->with($stock)->andReturn($activePermitApp);
        $licence1->shouldReceive('getLicNo')->once()->withNoArgs()->andReturn($licNo1);
        $trafficArea = m::mock();
        $licence1->expects('getTrafficArea')->withNoArgs()->andReturn($trafficArea);
        $trafficArea->shouldReceive('getName')->once()->withNoArgs()->andReturn($trafficArea1);
        $licence1->shouldReceive('isRestricted')->once()->withNoArgs()->andReturn($isRestricted1);
        $licenceType = m::mock();
        $licence1->expects('getLicenceType')->withNoArgs()->andReturn($licenceType);
        $licenceType->shouldReceive('getDescription')->once()->withNoArgs()->andReturn($typeDesc1);

        $id2 = 222;
        $licNo2 = 'OB7654321';
        $trafficArea2 = 'traffic area 2';
        $isRestricted2 = false;
        $typeDesc2 = 'type description 2';

        $licence2 = m::mock(LicenceEntity::class);
        $licence2->shouldReceive('getId')->once()->withNoArgs()->andReturn($id2);
        $licence2->expects('getActiveIrhpApplication')->with($stock)->andReturnNull();
        $licence2->shouldReceive('getLicNo')->once()->withNoArgs()->andReturn($licNo2);
        $trafficAreaMock = m::mock();
        $licence2->expects('getTrafficArea')->withNoArgs()->andReturn($trafficAreaMock);
        $trafficAreaMock->shouldReceive('getName')->once()->withNoArgs()->andReturn($trafficArea2);
        $licence2->shouldReceive('isRestricted')->once()->withNoArgs()->andReturn($isRestricted2);
        $licenceTypeMock = m::mock();
        $licence2->expects('getLicenceType')->withNoArgs()->andReturn($licenceTypeMock);
        $licenceTypeMock->shouldReceive('getDescription')->once()->withNoArgs()->andReturn($typeDesc2);

        $licenceCollection = new ArrayCollection([$licence1, $licence2]);

        $expectedData = [
            $id1 => [
                'id' => $id1,
                'licNo' => $licNo1,
                'trafficArea' => $trafficArea1,
                'isRestricted' => $isRestricted1,
                'licenceTypeDesc' => $typeDesc1,
                'canMakeApplication' => false,
                'activeApplicationId' => $permitAppId,
            ],
            $id2 => [
                'id' => $id2,
                'licNo' => $licNo2,
                'trafficArea' => $trafficArea2,
                'isRestricted' => $isRestricted2,
                'licenceTypeDesc' => $typeDesc2,
                'canMakeApplication' => true,
                'activeApplicationId' => null,
            ]
        ];

        /** @var Entity | m\MockInterface $organisation */
        $organisation = m::mock(Entity::class)->makePartial();
        $organisation->shouldReceive('getEligibleIrhpLicences')
            ->withNoArgs()
            ->once()
            ->andReturn($licenceCollection);

        $this->assertEquals($expectedData, $organisation->getEligibleIrhpLicencesForStock($stock));
    }

    public function testGetDisqualificationNull(): void
    {
        /* @var $organisation Entity */
        $organisation = $this->instantiate($this->entityClass);
        $organisation->setDisqualifications(new ArrayCollection());

        $this->assertNull($organisation->getDisqualification());
    }

    public function testGetDisqualification(): void
    {
        $disqualification = new Disqualification(m::mock(Entity::class));

        /* @var $organisation Entity */
        $organisation = $this->instantiate($this->entityClass);
        $organisation->setDisqualifications(new ArrayCollection([$disqualification]));

        $this->assertSame($disqualification, $organisation->getDisqualification());
    }

    public function testGetDisqualificationStatusNone(): void
    {
        /* @var $organisation Entity */
        $organisation = $this->instantiate($this->entityClass);
        $organisation->setDisqualifications(new ArrayCollection());

        $this->assertSame(Disqualification::STATUS_NONE, $organisation->getDisqualificationStatus());
    }

    public function testGetDisqualificationStatusActive(): void
    {
        $disqualification = new Disqualification(m::mock(Entity::class));
        $disqualification->setIsDisqualified('Y');
        $disqualification->setStartDate('2015-01-01');

        /* @var $organisation Entity */
        $organisation = $this->instantiate($this->entityClass);
        $organisation->setDisqualifications(new ArrayCollection([$disqualification]));

        $this->assertSame(Disqualification::STATUS_ACTIVE, $organisation->getDisqualificationStatus());
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpGetLinkedLicences')]
    public function testGetLinkedLicences(mixed $status, mixed $expected): void
    {
        $licence = m::mock(LicenceEntity::class)->makePartial();
        $licence->setStatus(new RefData($status));

        $licences = new ArrayCollection();
        $licences->add($licence);

        /** @var Entity | m\MockInterface $organisation */
        $organisation = m::mock(Entity::class)->makePartial();
        $organisation->setLicences($licences);

        $this->assertEquals($expected, $organisation->getLinkedLicences()->contains($licence));
    }

    public static function dpGetLinkedLicences(): \Iterator
    {
        yield [LicenceEntity::LICENCE_STATUS_UNDER_CONSIDERATION, false];
        yield [LicenceEntity::LICENCE_STATUS_NOT_SUBMITTED, false];
        yield [LicenceEntity::LICENCE_STATUS_SUSPENDED, true];
        yield [LicenceEntity::LICENCE_STATUS_VALID, true];
        yield [LicenceEntity::LICENCE_STATUS_CURTAILED, true];
        yield [LicenceEntity::LICENCE_STATUS_GRANTED, false];
        yield [LicenceEntity::LICENCE_STATUS_SURRENDER_UNDER_CONSIDERATION, true];
        yield [LicenceEntity::LICENCE_STATUS_SURRENDERED, true];
        yield [LicenceEntity::LICENCE_STATUS_WITHDRAWN, false];
        yield [LicenceEntity::LICENCE_STATUS_REFUSED, false];
        yield [LicenceEntity::LICENCE_STATUS_REVOKED, true];
        yield [LicenceEntity::LICENCE_STATUS_NOT_TAKEN_UP, true];
        yield [LicenceEntity::LICENCE_STATUS_TERMINATED, true];
        yield [LicenceEntity::LICENCE_STATUS_CONTINUATION_NOT_SOUGHT, true];
        yield [LicenceEntity::LICENCE_STATUS_UNLICENSED, true];
        yield [LicenceEntity::LICENCE_STATUS_CANCELLED, true];
    }

    public function testGetContextValue(): void
    {
        $entity = new Entity();
        $entity->setId(111);

        $this->assertEquals(111, $entity->getContextValue());
    }

    /**
     * Tests we're retrieving admin email addresses correctly
     */
    public function testGetAdminEmailAddresses(): void
    {
        $entity = new Entity();

        $email1 = 'foo@bar.com';
        $email2 = 'bar@foo.com';

        $expectedEmails = [
            0 => $email1,
            1 => $email2
        ];

        $disabledOrgUser = $this->getDisabledOrgUser();
        $deletedOrgUser = $this->getDeletedOrgUser();
        $nonAdminOrgUser = $this->getNonAdminOrgUser();
        $orgUser1 = $this->getAdminOrgUserWithEmail($email1);
        $orgUser2 = $this->getAdminOrgUserWithEmail($email2);

        $entity->setOrganisationUsers(new ArrayCollection([$disabledOrgUser, $deletedOrgUser, $nonAdminOrgUser, $orgUser1, $orgUser2]));

        $this->assertEquals($expectedEmails, $entity->getAdminEmailAddresses());
    }

    /**
     * two operator admins are found, so the final one can be deleted
     */
    public function testCanDeleteOperatorAdminTrue(): void
    {
        $entity = new Entity();

        $disabledOrgUser = $this->getDisabledOrgUser();
        $deletedOrgUser = $this->getDeletedOrgUser();
        $nonAdminOrgUser = $this->getNonAdminOrgUser();
        $orgUser1 = $this->getOperatorAdminOrgUser();
        $orgUser2 = $this->getAdminOrgUserNotOperatorAdminRole();
        $orgUser3 = $this->getOperatorAdminOrgUser();
        $orgUser4 = $this->getAdminOrgUserRoleNotChecked();

        $entity->setOrganisationUsers(new ArrayCollection([$disabledOrgUser, $deletedOrgUser, $nonAdminOrgUser, $orgUser1, $orgUser2, $orgUser3, $orgUser4]));

        $this->assertTrue($entity->canDeleteOperatorAdmin());
    }

    /**
     * only one operator admin is found, so the final operator admin can't be deleted
     */
    public function testCanDeleteOperatorAdminFalse(): void
    {
        $entity = new Entity();

        $disabledOrgUser = $this->getDisabledOrgUser();
        $deletedOrgUser = $this->getDeletedOrgUser();
        $nonAdminOrgUser = $this->getNonAdminOrgUser();
        $orgUser1 = $this->getAdminOrgUserNotOperatorAdminRole();
        $orgUser2 = $this->getOperatorAdminOrgUser();

        $entity->setOrganisationUsers(new ArrayCollection([$disabledOrgUser, $deletedOrgUser, $nonAdminOrgUser, $orgUser1, $orgUser2]));

        $this->assertFalse($entity->canDeleteOperatorAdmin());
    }

    /**
     * disabled user ignored
     * first user not op admin, 2nd user is op admin, 3rd user doesn't need to be checked
     */
    public function testHasOperatorAdminTrue(): void
    {
        $entity = new Entity();

        $disabledOrgUser = $this->getDisabledOrgUser();
        $deletedOrgUser = $this->getDeletedOrgUser();
        $nonAdminOrgUser = $this->getNonAdminOrgUser();
        $orgUser1 = $this->getOperatorAdminOrgUser();
        $orgUser2 = $this->getAdminOrgUserRoleNotChecked();

        $entity->setOrganisationUsers(new ArrayCollection([$disabledOrgUser, $deletedOrgUser, $nonAdminOrgUser, $orgUser1, $orgUser2]));

        $this->assertTrue($entity->hasOperatorAdmin());
    }

    /**
     * no operator admins are found
     */
    public function testHasOperatorAdminFalse(): void
    {
        $entity = new Entity();

        $disabledOrgUser = $this->getDisabledOrgUser();
        $deletedOrgUser = $this->getDeletedOrgUser();
        $nonAdminOrgUser = $this->getNonAdminOrgUser();
        $orgUser1 = $this->getAdminOrgUserNotOperatorAdminRole();
        $orgUser2 = $this->getAdminOrgUserNotOperatorAdminRole();

        $entity->setOrganisationUsers(new ArrayCollection([$disabledOrgUser, $deletedOrgUser, $nonAdminOrgUser, $orgUser1, $orgUser2]));

        $this->assertFalse($entity->hasOperatorAdmin());
    }

    /**
     * Test get allowed operator location from applications
     *
     * @param int $niFlag
     * @param string $allowedOperatorLocation
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('allowedOperatorLocationProviderApplications')]
    public function testGetAllowedOperatorLocationFromApplications(mixed $niFlag, mixed $allowedOperatorLocation): void
    {
        $mockOutstandingApplications = new ArrayCollection();
        $mockOutstandingApplications->add(
            m::mock()
            ->shouldReceive('getNiFlag')->withNoArgs()
            ->andReturn($niFlag)
            ->twice()
            ->getMock()
        );
        /** @var Entity | m\MockInterface $organisation */
        $organisation = m::mock(Entity::class)->makePartial();
        $organisation->shouldReceive('getOutstandingApplications')
            ->with(true)
            ->andReturn($mockOutstandingApplications)
            ->once()
            ->getMock();

        $this->assertEquals($allowedOperatorLocation, $organisation->getAllowedOperatorLocation());
    }

    /**
     * Allowed operator location provider (applications)
     */
    public static function allowedOperatorLocationProviderApplications(): \Iterator
    {
        yield ['N', 'GB'];
        yield ['Y', 'NI'];
    }

    /**
     * Test get allowed operator location from licences
     *
     * @param string $trafficArea
     * @param string $allowedOperatorLocation
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('allowedOperatorLocationProviderLicences')]
    public function testGetAllowedOperatorLocationFromLicences(mixed $trafficArea, mixed $allowedOperatorLocation, mixed $licenceStatus): void
    {
        $mockTrafficArea = m::mock()
            ->shouldReceive('getId')->withNoArgs()
            ->andReturn($trafficArea)
            ->getMock();

        $mockStatus = m::mock()
            ->shouldReceive('getId')->withNoArgs()->twice()
            ->andReturn($licenceStatus)
            ->getMock();

        $mockOutstandingApplications = new ArrayCollection();
        $mockLicences = new ArrayCollection();
        $mockLicences->add(
            m::mock()
            ->shouldReceive('getTrafficArea')->withNoArgs()
            ->andReturn($mockTrafficArea)
            ->shouldReceive('getStatus')->withNoArgs()->times(3)
            ->andReturn($mockStatus)
            ->getMock()
        );

        /** @var Entity | m\MockInterface  $organisation */
        $organisation = m::mock(Entity::class)->makePartial();
        $organisation->shouldReceive('getOutstandingApplications')
            ->with(true)
            ->andReturn($mockOutstandingApplications)
            ->once()
            ->shouldReceive('getLicences')->withNoArgs()
            ->andReturn($mockLicences)
            ->once()
            ->getMock();

        $this->assertEquals($allowedOperatorLocation, $organisation->getAllowedOperatorLocation());
    }

    /**
     * Allowed operator location provider (licences)
     */
    public static function allowedOperatorLocationProviderLicences(): \Iterator
    {
        yield ['N', 'NI', LicenceEntity::LICENCE_STATUS_GRANTED];
        yield ['B', 'GB', LicenceEntity::LICENCE_STATUS_GRANTED];
        yield ['B', null, LicenceEntity::LICENCE_STATUS_WITHDRAWN];
    }

    /**
     * Test get allowed operator location with no licences and no outstanding applications
     */
    public function testGetAllowedOperatorLocationDefault(): void
    {
        $mockOutstandingApplications = new ArrayCollection();
        $mockLicences = new ArrayCollection();

        /** @var Entity | m\MockInterface  $organisation */
        $organisation = m::mock(Entity::class)->makePartial();
        $organisation->shouldReceive('getOutstandingApplications')
            ->with(true)
            ->andReturn($mockOutstandingApplications)
            ->once()
            ->shouldReceive('getLicences')->withNoArgs()
            ->andReturn($mockLicences)
            ->once()
            ->getMock();

        $this->assertNull($organisation->getAllowedOperatorLocation());
    }

    /**
     * When there is one valid licence and no new apps, we can exit early, this is not MLH
     */
    public function testIsMlhOneValidAndNoNewLicences(): void
    {
        $organisation = new Entity();
        $mockLicence1 = m::mock(LicenceEntity::class);
        $mockLicence1->expects('getStatus')->withNoArgs()->times(2)->andReturn(LicenceEntity::LICENCE_STATUS_VALID);
        $mockLicence1->expects('getGoodsOrPsv')->withNoArgs()->andReturn(LicenceEntity::LICENCE_CATEGORY_GOODS_VEHICLE);
        $mockLicence2 = m::mock(LicenceEntity::class);
        $mockLicence2->expects('getStatus')->withNoArgs()->times(2)->andReturn(LicenceEntity::LICENCE_STATUS_CURTAILED);
        $mockLicence2->expects('getGoodsOrPsv')->withNoArgs()->andReturn(LicenceEntity::LICENCE_CATEGORY_PSV);

        $organisation->setLicences(new ArrayCollection([$mockLicence1, $mockLicence2]));

        $this->assertFalse($organisation->isMlh());
    }

    /**
     * When there are no valid licences and one new app, we can exit early, this is not MLH
     */
    public function testIsMlhNoValidAndOneNewLicence(): void
    {
        $organisation = new Entity();
        $mockLicence1 = m::mock(LicenceEntity::class);
        $mockLicence1->expects('getStatus')->withNoArgs()->times(2)->andReturn(LicenceEntity::LICENCE_STATUS_GRANTED);
        $mockLicence2 = m::mock(LicenceEntity::class);
        $mockLicence2->expects('getStatus')->withNoArgs()->times(2)->andReturn(LicenceEntity::LICENCE_STATUS_CURTAILED);
        $mockLicence2->expects('getGoodsOrPsv')->withNoArgs()->andReturn(LicenceEntity::LICENCE_CATEGORY_PSV);

        $organisation->setLicences(new ArrayCollection([$mockLicence1, $mockLicence2]));

        $this->assertFalse($organisation->isMlh());
    }

    /**
     * There are no new apps and no existing valid licences, this is not MLH
     */
    public function testIsMlhNoValidNoNewLicences(): void
    {
        $organisation = new Entity();
        $organisation->setLicences(new ArrayCollection());
        $this->assertFalse($organisation->isMlh());
    }

    /**
     * When there are two valid licences, we can exit early, this is MLH without needing additional checks
     */
    public function testIsMlhTwoValidLicences(): void
    {
        $organisation = new Entity();
        $mockValidLicence1 = m::mock(LicenceEntity::class);
        $mockValidLicence1->expects('getStatus')->withNoArgs()->andReturn(LicenceEntity::LICENCE_STATUS_VALID);
        $mockValidLicence1->expects('getGoodsOrPsv')
            ->withNoArgs()
            ->andReturn(LicenceEntity::LICENCE_CATEGORY_GOODS_VEHICLE);
        $mockValidLicence2 = m::mock(LicenceEntity::class);
        $mockValidLicence2->expects('getStatus')->withNoArgs()->andReturn(LicenceEntity::LICENCE_STATUS_CURTAILED);
        $mockValidLicence2->expects('getGoodsOrPsv')
            ->withNoArgs()
            ->andReturn(LicenceEntity::LICENCE_CATEGORY_GOODS_VEHICLE);

        $organisation->setLicences(new ArrayCollection([$mockValidLicence1, $mockValidLicence2]));

        $this->assertTrue($organisation->isMlh());
    }

    /**
     * When there are no valid licences and three new apps, the last two are goods, this is MLH
     */
    public function testIsMlhNoValidOneNewInvalidLicenceTwoNewValidLicences(): void
    {
        $organisation = new Entity();

        $psvApp = m::mock(ApplicationEntity::class);
        $psvApp->expects('isGoods')->withNoArgs()->andReturn(false);
        $goodsApp1 = m::mock(ApplicationEntity::class);
        $goodsApp1->expects('isGoods')->withNoArgs()->andReturn(true);
        $goodsApp2 = m::mock(ApplicationEntity::class);
        $goodsApp2->expects('isGoods')->withNoArgs()->andReturn(true);

        $mockLicence1 = m::mock(LicenceEntity::class);
        $mockLicence1->expects('getStatus')->withNoArgs()->times(2)->andReturn(LicenceEntity::LICENCE_STATUS_GRANTED);
        $mockLicence1->expects('getApplications')->withNoArgs()->andReturn(new ArrayCollection([$psvApp]));

        $mockLicence2 = m::mock(LicenceEntity::class);
        $mockLicence2->expects('getStatus')->withNoArgs()->times(2)->andReturn(LicenceEntity::LICENCE_STATUS_GRANTED);
        $mockLicence2->expects('getApplications')->withNoArgs()->andReturn(new ArrayCollection());

        $mockLicence3 = m::mock(LicenceEntity::class);
        $mockLicence3->expects('getStatus')->withNoArgs()->times(2)->andReturn(LicenceEntity::LICENCE_STATUS_GRANTED);
        $mockLicence3->expects('getApplications')->withNoArgs()->andReturn(new ArrayCollection([$goodsApp1]));

        $mockLicence4 = m::mock(LicenceEntity::class);
        $mockLicence4->expects('getStatus')
            ->withNoArgs()
            ->times(2)
            ->andReturn(LicenceEntity::LICENCE_STATUS_UNDER_CONSIDERATION);
        $mockLicence4->expects('getApplications')->withNoArgs()->andReturn(new ArrayCollection([$goodsApp2]));

        $organisation->setLicences(new ArrayCollection([$mockLicence1, $mockLicence2, $mockLicence3, $mockLicence4]));

        $this->assertTrue($organisation->isMlh());
    }

    public function testHasUnlicencedLicences(): void
    {
        $organisation = m::mock(Entity::class)->makePartial();
        $organisation->setLicences(new ArrayCollection([
            $this->licenceWithLicNo('OB1234567'),
            $this->licenceWithLicNo('UB1234567'),
        ]));

        $this->assertTrue($organisation->hasUnlicencedLicences());
    }

    public function testHasUnlicencedLicencesFalseWhenNoLicNoContainsU(): void
    {
        $organisation = m::mock(Entity::class)->makePartial();
        $organisation->setLicences(new ArrayCollection([
            $this->licenceWithLicNo('OB1234567'),
            $this->licenceWithLicNo('PD8538936'),
        ]));

        $this->assertFalse($organisation->hasUnlicencedLicences());
    }

    private function licenceWithLicNo(string $licNo): LicenceEntity
    {
        $licence = m::mock(LicenceEntity::class)->makePartial();
        $licence->setLicNo($licNo);

        return $licence;
    }

    public function testHasInforceLicencesTrueForLicenceWithInForceDate(): void
    {
        $withDate = m::mock(LicenceEntity::class)->makePartial();
        $withDate->setInForceDate('2020-01-02');
        $withoutDate = m::mock(LicenceEntity::class)->makePartial();
        $withoutDate->setInForceDate(null);

        $organisation = m::mock(Entity::class)->makePartial();
        $organisation->setLicences(new ArrayCollection([$withoutDate, $withDate]));

        $this->assertTrue($organisation->hasInforceLicences());
    }

    public function testHasInforceLicencesFalseWhenNoLicenceHasInForceDate(): void
    {
        $withoutDate = m::mock(LicenceEntity::class)->makePartial();
        $withoutDate->setInForceDate(null);

        $organisation = m::mock(Entity::class)->makePartial();
        $organisation->setLicences(new ArrayCollection([$withoutDate]));

        $this->assertFalse($organisation->hasInforceLicences());
    }

    public function testGetLicenceByLicNoReturnsOnlyTheMatchingLicence(): void
    {
        $wanted = $this->licenceWithLicNo('PD8538936');
        $other = $this->licenceWithLicNo('PD1111111');

        $organisation = m::mock(Entity::class)->makePartial();
        $organisation->setLicences(new ArrayCollection([$other, $wanted]));

        $this->assertSame([$wanted], $organisation->getLicenceByLicNo('PD8538936')->getValues());
    }

    private function tradingName(string $name, string $createdOn, ?string $deletedDate = null): TradingName
    {
        $tradingName = new TradingName($name);
        $tradingName->setCreatedOn($createdOn);
        $tradingName->setDeletedDate($deletedDate);

        return $tradingName;
    }

    public function testGetTradingAsReturnsNewestUndeletedWhenItIsFirstInTheList(): void
    {
        $organisation = m::mock(Entity::class)->makePartial();
        $organisation->setTradingNames(new ArrayCollection([
            $this->tradingName('New', '2026-03-02T03:04:05+0000'),
            $this->tradingName('Old', '2026-01-02T03:04:05+0000'),
            $this->tradingName('Deleted', '2026-05-02T03:04:05+0000', '2026-05-03T03:04:05+0000'),
        ]));

        $this->assertSame('New', $organisation->getTradingAs());
    }

    #[\PHPUnit\Framework\Attributes\Group('pins-current-behaviour')]
    public function testGetTradingAsThrowsWhenTheNewestUndeletedIsNotFirstInTheList(): void
    {
        $this->expectException(\Error::class);
        $this->expectExceptionMessage('Call to a member function getName() on null');

        $organisation = m::mock(Entity::class)->makePartial();
        $organisation->setTradingNames(new ArrayCollection([
            $this->tradingName('Old', '2026-01-02T03:04:05+0000'),
            $this->tradingName('New', '2026-03-02T03:04:05+0000'),
            $this->tradingName('Deleted', '2026-05-02T03:04:05+0000', '2026-05-03T03:04:05+0000'),
        ]));

        $organisation->getTradingAs();
    }

    /**
     * Test whether the organisation is eligible for permits.
     * Use 3 mock licences
     * The first one will not meet the criteria and be skipped
     * The second one will meet the criteria
     * The third licence won't need to be checked at all
     */
    public function testIsEligibleForPermitsWhenTrue(): void
    {
        $mockLicence1 = m::mock(LicenceEntity::class);
        $mockLicence1->shouldReceive('isEligibleForPermits')->withNoArgs()->once()->andReturn(false);
        $mockLicence2 = m::mock(LicenceEntity::class);
        $mockLicence2->shouldReceive('isEligibleForPermits')->withNoArgs()->once()->andReturn(true);
        $mockLicence3 = m::mock(LicenceEntity::class);
        $mockLicence3->shouldReceive('isEligibleForPermits')->never();

        $licences = new ArrayCollection([$mockLicence1, $mockLicence2, $mockLicence3]);

        $entity = $this->instantiate(Entity::class);
        $entity->setLicences($licences);
        $this->assertEquals(true, $entity->isEligibleForPermits());
    }

    /**
     * Test whether the organisation is eligible for permits.
     * Use 3 mock licences, all 3 won't meet the criteria hence we return false
     */
    public function testIsEligibleForPermitsWhenFalse(): void
    {
        $mockLicence1 = m::mock(LicenceEntity::class);
        $mockLicence1->shouldReceive('isEligibleForPermits')->withNoArgs()->once()->andReturn(false);
        $mockLicence2 = m::mock(LicenceEntity::class);
        $mockLicence2->shouldReceive('isEligibleForPermits')->withNoArgs()->once()->andReturn(false);
        $mockLicence3 = m::mock(LicenceEntity::class);
        $mockLicence3->shouldReceive('isEligibleForPermits')->withNoArgs()->once()->andReturn(false);

        $licences = new ArrayCollection([$mockLicence1, $mockLicence2, $mockLicence3]);

        $entity = $this->instantiate(Entity::class);
        $entity->setLicences($licences);
        $this->assertEquals(false, $entity->isEligibleForPermits());
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpHasSubmittedLicenceApplication')]
    public function testHasSubmittedLicenceApplication(mixed $status, mixed $expected): void
    {
        if (!is_null($status)) {
            $licence = m::mock(LicenceEntity::class)->makePartial();
            $licence->setStatus(new RefData($status));
            $collection = new ArrayCollection([$licence]);
        } else {
            $collection = new ArrayCollection([]);
        }

        /** @var Entity | m\MockInterface $organisation */
        $organisation = m::mock(Entity::class)->makePartial();
        $organisation->setLicences($collection);

        $this->assertEquals(
            $expected,
            $organisation->hasSubmittedLicenceApplication()
        );
    }

    public static function dpHasSubmittedLicenceApplication(): \Iterator
    {
        yield [null, false];
        yield [LicenceEntity::LICENCE_STATUS_UNDER_CONSIDERATION, true];
        yield [LicenceEntity::LICENCE_STATUS_NOT_SUBMITTED, false];
        yield [LicenceEntity::LICENCE_STATUS_SUSPENDED, true];
        yield [LicenceEntity::LICENCE_STATUS_VALID, true];
        yield [LicenceEntity::LICENCE_STATUS_CURTAILED, true];
        yield [LicenceEntity::LICENCE_STATUS_SURRENDER_UNDER_CONSIDERATION, true];
        yield [LicenceEntity::LICENCE_STATUS_SURRENDERED, true];
        yield [LicenceEntity::LICENCE_STATUS_WITHDRAWN, true];
        yield [LicenceEntity::LICENCE_STATUS_REFUSED, true];
        yield [LicenceEntity::LICENCE_STATUS_REVOKED, true];
        yield [LicenceEntity::LICENCE_STATUS_NOT_TAKEN_UP, true];
        yield [LicenceEntity::LICENCE_STATUS_TERMINATED, true];
        yield [LicenceEntity::LICENCE_STATUS_CONTINUATION_NOT_SOUGHT, true];
        yield [LicenceEntity::LICENCE_STATUS_UNLICENSED, true];
        yield [LicenceEntity::LICENCE_STATUS_CANCELLED, false];
    }

    private function getDisabledOrgUser(): m\LegacyMockInterface
    {
        $disabledUser = m::mock(UserEntity::class);
        $disabledUser->expects('getAccountDisabled')->withNoArgs()->andReturn('Y');
        $disabledUser->expects('isOperatorAdministrator')->never();

        $disabledOrgUser = m::mock(OrganisationUser::class)->makePartial();
        $disabledOrgUser->setIsAdministrator('Y');
        $disabledOrgUser->expects('getUser')->withNoArgs()->andReturn($disabledUser);

        return $disabledOrgUser;
    }

    private function getDeletedOrgUser(): m\LegacyMockInterface
    {
        $deletedOrgUser = m::mock(OrganisationUser::class)->makePartial();
        $deletedOrgUser->setIsAdministrator('Y');
        $deletedOrgUser->expects('getUser')->withNoArgs()->andThrow(EntityNotFoundException::class);

        return $deletedOrgUser;
    }

    private function getNonAdminOrgUser(): m\LegacyMockInterface
    {
        $nonAdminOrgUser = m::mock(OrganisationUser::class)->makePartial();
        $nonAdminOrgUser->setIsAdministrator('N');
        $nonAdminOrgUser->expects('getUser')->never();

        return $nonAdminOrgUser;
    }

    private function getAdminOrgUserRoleNotChecked(): m\LegacyMockInterface
    {
        $user = m::mock(UserEntity::class);
        $user->expects('getAccountDisabled')->withNoArgs()->andReturn('N');
        $user->expects('isOperatorAdministrator')->never();

        $adminOrgUserRoleNotChecked = m::mock(OrganisationUser::class)->makePartial();
        $adminOrgUserRoleNotChecked->setIsAdministrator('Y');
        $adminOrgUserRoleNotChecked->expects('getUser')->withNoArgs()->andReturn($user);

        return $adminOrgUserRoleNotChecked;
    }

    private function getOperatorAdminOrgUser(): m\LegacyMockInterface
    {
        $user = m::mock(UserEntity::class);
        $user->expects('getAccountDisabled')->withNoArgs()->andReturn('N');
        $user->expects('isOperatorAdministrator')->withNoArgs()->andReturnTrue();

        $operatorAdminOrgUser = m::mock(OrganisationUser::class)->makePartial();
        $operatorAdminOrgUser->setIsAdministrator('Y');
        $operatorAdminOrgUser->expects('getUser')->twice()->withNoArgs()->andReturn($user);

        return $operatorAdminOrgUser;
    }

    private function getAdminOrgUserNotOperatorAdminRole(): m\LegacyMockInterface
    {
        $user = m::mock(UserEntity::class);
        $user->expects('getAccountDisabled')->withNoArgs()->andReturn('N');
        $user->expects('isOperatorAdministrator')->withNoArgs()->andReturnFalse();

        $operatorAdminOrgUser = m::mock(OrganisationUser::class)->makePartial();
        $operatorAdminOrgUser->setIsAdministrator('Y');
        $operatorAdminOrgUser->expects('getUser')->twice()->withNoArgs()->andReturn($user);

        return $operatorAdminOrgUser;
    }

    private function getAdminOrgUserWithEmail(string $email): m\LegacyMockInterface
    {
        $user = m::mock(UserEntity::class);
        $user->expects('getAccountDisabled')->withNoArgs()->andReturn('N');
        $contactDetails = m::mock();
        $user->expects('getContactDetails')->withNoArgs()->andReturn($contactDetails);
        $contactDetails->expects('getEmailAddress')->withNoArgs()->andReturn($email);

        $operatorAdminOrgUser = m::mock(OrganisationUser::class)->makePartial();
        $operatorAdminOrgUser->setIsAdministrator('Y');
        $operatorAdminOrgUser->expects('getUser')->twice()->withNoArgs()->andReturn($user);

        return $operatorAdminOrgUser;
    }
    #[\PHPUnit\Framework\Attributes\DataProvider('dpCompaniesHouseNumber')]
    public function testGetCompaniesHouseNumber(string $type, ?string $companyNumber, ?string $expected): void
    {
        $organisation = new Entity();
        $organisation->setType(new \Dvsa\Olcs\Api\Entity\System\RefData($type));
        $organisation->setCompanyOrLlpNo($companyNumber);

        $this->assertSame($expected, $organisation->getCompaniesHouseNumber());
    }

    public static function dpCompaniesHouseNumber(): array
    {
        return [
            'limited company' => [Entity::ORG_TYPE_REGISTERED_COMPANY, ' 12345678 ', '12345678'],
            'short number is padded' => [Entity::ORG_TYPE_REGISTERED_COMPANY, '3127414', '03127414'],
            'llp' => [Entity::ORG_TYPE_LLP, 'OC123456', 'OC123456'],
            'no number' => [Entity::ORG_TYPE_REGISTERED_COMPANY, null, null],
            'blank number' => [Entity::ORG_TYPE_LLP, '  ', null],
            'sole trader' => [Entity::ORG_TYPE_SOLE_TRADER, '12345678', null],
            'partnership' => [Entity::ORG_TYPE_PARTNERSHIP, '12345678', null],
            'lower case' => [Entity::ORG_TYPE_LLP, 'oc123456', 'OC123456'],
            'not a company number' => [Entity::ORG_TYPE_REGISTERED_COMPANY, '12/45?78', null],
            'too long' => [Entity::ORG_TYPE_REGISTERED_COMPANY, '123456789', null],
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpCompaniesHouseNumberChanges')]
    public function testPeopleAreUnlinkedWhenTheCompaniesHouseNumberChanges(\Closure $change, bool $stillLinked): void
    {
        $organisationPerson = new \Dvsa\Olcs\Api\Entity\Person\Person();
        $organisationPerson->setCompaniesHouseOfficerId('aB1_cD2-e');
        $applicationPerson = new \Dvsa\Olcs\Api\Entity\Person\Person();
        $applicationPerson->setCompaniesHouseOfficerId('Zy9_xW8-v');

        $organisation = new Entity();
        $organisation->setType(new RefData(Entity::ORG_TYPE_REGISTERED_COMPANY));
        $organisation->setCompanyOrLlpNo('1234567');

        $link = new \Dvsa\Olcs\Api\Entity\Organisation\OrganisationPerson();
        $link->setPerson($organisationPerson);
        $organisation->setOrganisationPersons(new ArrayCollection([$link]));

        $licence = new LicenceEntity($organisation, new RefData());
        $application = new ApplicationEntity($licence, new RefData(), 1);
        $application->setApplicationOrganisationPersons(
            new ArrayCollection(
                [
                    new \Dvsa\Olcs\Api\Entity\Application\ApplicationOrganisationPerson(
                        $application,
                        $organisation,
                        $applicationPerson
                    ),
                ]
            )
        );
        $licence->setApplications(new ArrayCollection([$application]));
        $organisation->setLicences(new ArrayCollection([$licence]));

        $change($organisation);

        $this->assertSame($stillLinked, $organisationPerson->isFromCompaniesHouse());
        $this->assertSame($stillLinked, $applicationPerson->isFromCompaniesHouse());
    }

    public static function dpCompaniesHouseNumberChanges(): \Iterator
    {
        yield 'different company number' => [
            static fn (Entity $organisation) => $organisation->setCompanyOrLlpNo('87654321'),
            false,
        ];
        yield 'company number removed' => [
            static fn (Entity $organisation) => $organisation->setCompanyOrLlpNo(null),
            false,
        ];
        yield 'same company number, reformatted' => [
            static fn (Entity $organisation) => $organisation->setCompanyOrLlpNo(' 01234567 '),
            true,
        ];
        yield 'no longer a company' => [
            static fn (Entity $organisation) => $organisation->setType(new RefData(Entity::ORG_TYPE_SOLE_TRADER)),
            false,
        ];
        yield 'company to LLP, same number' => [
            static fn (Entity $organisation) => $organisation->setType(new RefData(Entity::ORG_TYPE_LLP)),
            true,
        ];
        yield 'different company number via updateOrganisation' => [
            static fn (Entity $organisation) => $organisation->updateOrganisation(
                'name',
                '87654321',
                null,
                null,
                'N',
                'nob',
                null,
                'Y'
            ),
            false,
        ];
        yield 'same company number via updateOrganisation' => [
            static fn (Entity $organisation) => $organisation->updateOrganisation(
                'name',
                '1234567',
                null,
                null,
                'N',
                'nob',
                null,
                'Y'
            ),
            true,
        ];
    }
}
