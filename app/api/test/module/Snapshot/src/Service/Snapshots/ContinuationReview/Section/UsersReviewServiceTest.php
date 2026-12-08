<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Snapshot\Service\Snapshots\ContinuationReview\Section;

use Doctrine\Common\Collections\ArrayCollection;
use Dvsa\Olcs\Api\Entity\User\Role;
use Dvsa\Olcs\Snapshot\Service\Snapshots\ContinuationReview\Section\AbstractReviewServiceServices;
use Dvsa\Olcs\Snapshot\Service\Snapshots\ContinuationReview\Section\UsersReviewService;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Dvsa\Olcs\Api\Entity\Licence\ContinuationDetail;
use Dvsa\Olcs\Api\Entity\Licence\Licence;
use Laminas\I18n\Translator\TranslatorInterface;
use Dvsa\Olcs\Api\Entity\ContactDetails\ContactDetails;
use Dvsa\Olcs\Api\Entity\User\User;

final class UsersReviewServiceTest extends MockeryTestCase
{
    /** @var UsersReviewService review service */
    protected $sut;

    #[\Override]
    public function setUp(): void
    {
        $mockTranslator = m::mock(TranslatorInterface::class)
            ->shouldReceive('translate')
            ->andReturnUsing(
                fn($arg) => $arg . '_translated'
            )
            ->getMock();

        $abstractReviewServiceServices = m::mock(AbstractReviewServiceServices::class);
        $abstractReviewServiceServices->expects('getTranslator')
            ->withNoArgs()
            ->andReturn($mockTranslator);

        $this->sut = new UsersReviewService($abstractReviewServiceServices);
    }

    public function testGetConfigFromData(): void
    {
        $continuationDetail = new ContinuationDetail();
        $organisationUsers = new ArrayCollection();

        $organisationUsers->add($this->aMockOrganisationUser('Test1 Test1', 'test1@test.com'));
        $organisationUsers->add($this->aMockOrganisationUser('Test2 Test2', 'test2@test.com'));

        $mockOrganisation = m::mock(Licence::class)
            ->shouldAllowMockingMethod('getOrganisationUsers')->shouldReceive('getOrganisationUsers')->withNoArgs()
            ->andReturn($organisationUsers)
            ->once()
            ->getMock();

        $mockLicence = m::mock(Licence::class)
            ->shouldReceive('getOrganisation')->withNoArgs()
            ->andReturn($mockOrganisation)
            ->once()
            ->getMock();

        $continuationDetail->setLicence($mockLicence);

        $expected = [
            [
                ['value' => 'continuations.users-section.table.name', 'header' => true],
                ['value' => 'continuations.users-section.table.email', 'header' => true],
                ['value' => 'continuations.users-section.table.permission', 'header' => true]
            ],
            [
                ['value' => 'Test1 Test1'],
                ['value' => 'test1@test.com'],
                ['value' => 'role.role1_translated,role.role2_translated']
            ],
            [
                ['value' => 'Test2 Test2'],
                ['value' => 'test2@test.com'],
                ['value' => 'role.role1_translated,role.role2_translated']
            ]
        ];

        $this->assertSame($expected, $this->sut->getConfigFromData($continuationDetail));
    }

    public function testGetConfigWithEmptyData(): void
    {
        $continuationDetail = new ContinuationDetail();
        $organisationUsers = new ArrayCollection();

        $mockOrganisation = m::mock(Licence::class)
            ->shouldAllowMockingMethod('getOrganisationUsers')->shouldReceive('getOrganisationUsers')->withNoArgs()
            ->andReturn($organisationUsers)
            ->once()
            ->getMock();

        $mockLicence = m::mock(Licence::class)
            ->shouldReceive('getOrganisation')->withNoArgs()
            ->andReturn($mockOrganisation)
            ->once()
            ->getMock();

        $continuationDetail->setLicence($mockLicence);

        $expected = [
           'emptyTableMessage' => 'continuations.users-section-empty-table-message_translated'
        ];

        $this->assertSame($expected, $this->sut->getConfigFromData($continuationDetail));
    }

    /**
     * @return m\LegacyMockInterface|m\MockInterface
     */
    public function aMockOrganisationUser(mixed $name, mixed $emailAddress): m\MockInterface
    {
        $mockPerson = m::mock()
            ->shouldReceive('getFullName')->withNoArgs()
            ->andReturn($name)
            ->once()
            ->getMock();
        $mockContactDetails = m::mock(ContactDetails::class)
            ->shouldReceive('getPerson')->withNoArgs()
            ->andReturn($mockPerson)
            ->once()
            ->shouldReceive('getEmailAddress')->withNoArgs()
            ->andReturn($emailAddress)
            ->once()
            ->getMock();

        $mockUser = m::mock(User::class)
            ->shouldReceive('getContactDetails')->withNoArgs()
            ->andReturn($mockContactDetails)
            ->twice()
            ->shouldReceive('getRoles')->withNoArgs()
            ->andReturn($this->mockRoles())
            ->once()
            ->getMock();

        return m::mock()
            ->shouldReceive('getUser')->withNoArgs()
            ->andReturn($mockUser)
            ->once()
            ->getMock();
    }

    /**
     * @return ArrayCollection
     */
    public function mockRoles(): ArrayCollection
    {
        $mockRoles = new ArrayCollection();
        $mockRole1 = m::mock(Role::class)
            ->expects('getRole')->withNoArgs()
            ->andReturn('role1')
            ->getMock();
        $mockRole2 = m::mock(Role::class)
            ->expects('getRole')->withNoArgs()
            ->andReturn('role2')
            ->getMock();
        $mockRoles->add($mockRole1);
        $mockRoles->add($mockRole2);
        return $mockRoles;
    }
}
