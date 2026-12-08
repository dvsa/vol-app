<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Domain\Validation\Handlers\Messaging;

use Dvsa\Olcs\Api\Domain\Validation\Handlers\Messaging\CanCreateConversationForOrganisation;
use Dvsa\Olcs\Api\Entity\User\Permission;
use Dvsa\Olcs\Transfer\Command\CommandInterface;
use Dvsa\OlcsTest\Api\Domain\Validation\Handlers\AbstractHandlerTestCase;
use Mockery as m;

final class CanCreateConversationForOrganisationTest extends AbstractHandlerTestCase
{
    /**
     * @var CanCreateConversationForOrganisation
     */
    protected $sut;

    public function setUp(): void
    {
        $this->sut = new CanCreateConversationForOrganisation();

        parent::setUp();
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpTestIsValid')]
    public function testIsValid(mixed $canAccess, mixed $hasPermission, mixed $expected): void
    {
        /** @var CommandInterface $dto */
        $orgId = 1;
        $permission = Permission::CAN_CREATE_CONVERSATION;
        $dto = m::mock(CommandInterface::class);

        $this->setIsGranted($permission, $hasPermission);

        if ($hasPermission === false) {
            $this->assertSame($expected, $this->sut->isValid($dto));
        } else {
            $this->setIsValid('canAccessLicence', [$orgId], $canAccess);
            $dto->shouldAllowMockingMethod('getLicence')->shouldReceive('getLicence')->withNoArgs()->twice()->andReturn($orgId);

            $this->assertSame($expected, $this->sut->isValid($dto));
        }
    }

    public static function dpTestIsValid(): \Iterator
    {
        yield [true, true, true];
        yield [true, false, false];
        yield [false, true, false];
        yield [false, false, false];
    }
}
