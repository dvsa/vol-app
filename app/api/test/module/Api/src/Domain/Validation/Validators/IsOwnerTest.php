<?php

declare(strict_types=1);

/**
 * Is Owner Test
 *
 * @author Rob Caiger <rob@clocal.co.uk>
 */

namespace Dvsa\OlcsTest\Api\Domain\Validation\Validators;

use Mockery as m;
use Dvsa\Olcs\Api\Domain\Validation\Validators\IsOwner;
use Dvsa\Olcs\Api\Entity\OrganisationProviderInterface;

/**
 * Is Owner Test
 *
 * @author Rob Caiger <rob@clocal.co.uk>
 */
final class IsOwnerTest extends AbstractValidatorsTestCase
{
    /**
     * @var IsOwner
     */
    protected $sut;

    public function setUp(): void
    {
        $this->sut = new IsOwner();

        parent::setUp();
    }

    public function testIsValidTrue(): void
    {
        $organisation = m::mock();

        /** @var OrganisationProviderInterface $orgProvider */
        $orgProvider = m::mock(OrganisationProviderInterface::class);
        $orgProvider->expects('getRelatedOrganisation')->withNoArgs()->andReturn($organisation);

        $user = $this->mockUser();
        $user->expects('getRelatedOrganisation')->withNoArgs()->andReturn($organisation);

        $this->assertEquals(true, $this->sut->isValid($orgProvider));
    }

    public function testIsValidFalse(): void
    {
        $organisation1 = m::mock();
        $organisation2 = m::mock();

        /** @var OrganisationProviderInterface $orgProvider */
        $orgProvider = m::mock(OrganisationProviderInterface::class);
        $orgProvider->expects('getRelatedOrganisation')->withNoArgs()->andReturn($organisation1);

        $user = $this->mockUser();
        $user->expects('getRelatedOrganisation')->withNoArgs()->andReturn($organisation2);

        $this->assertEquals(false, $this->sut->isValid($orgProvider));
    }

    public function testIsValidUserWithoutOrganisation(): void
    {
        /** @var OrganisationProviderInterface $orgProvider */
        $orgProvider = m::mock(OrganisationProviderInterface::class);

        $user = $this->mockUser();
        $user->expects('getRelatedOrganisation')->withNoArgs()->andReturn(null);

        $this->assertEquals(false, $this->sut->isValid($orgProvider));
    }

    public function testIsValidUserWithoutEntityOrganisation(): void
    {
        $organisation = m::mock();

        /** @var OrganisationProviderInterface $orgProvider */
        $orgProvider = m::mock(OrganisationProviderInterface::class);
        $orgProvider->expects('getRelatedOrganisation')->withNoArgs()->andReturn(null);

        $user = $this->mockUser();
        $user->expects('getRelatedOrganisation')->withNoArgs()->andReturn($organisation);

        $this->assertEquals(false, $this->sut->isValid($orgProvider));
    }
}
