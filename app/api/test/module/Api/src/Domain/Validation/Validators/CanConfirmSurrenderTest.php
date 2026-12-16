<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Domain\Validation\Validators;

use Dvsa\Olcs\Api\Domain\Validation\Validators\CanConfirmSurrender;
use Dvsa\Olcs\Api\Entity\Licence\Licence;
use Dvsa\Olcs\Api\Entity\Surrender;
use Dvsa\Olcs\Api\Entity\System\RefData;
use Dvsa\Olcs\Api\Entity\User\Permission;
use Mockery as m;

final class CanConfirmSurrenderTest extends AbstractValidatorsTestCase
{
    protected $sut;

    public function setUp(): void
    {
        $this->sut = new CanConfirmSurrender();
        parent::setUp();
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('surrenderStates')]
    public function testIsValid(mixed $status, mixed $expected): void
    {
        $entityId = 999;

        $statusEntity = m::mock(RefData::class);
        $statusEntity->expects('getId')->withNoArgs()->andReturn($status);

        $surrenderEntity = m::mock(Surrender::class);
        $LicenceEntity = m::mock(Licence::class);
        $repo = $this->mockRepo('Surrender');
        $repo2 = $this->mockRepo('Licence');

        if ($this->dataName() === 'signed surrender') {
            $this->setIsGranted(Permission::INTERNAL_USER, false);
            $this->auth->expects('getIdentity')->withNoArgs()->andReturn(null);
            $repo2->shouldReceive('fetchById')->with(999)->once()->andReturn($LicenceEntity);
            $this->setIsValid('isOwner', [$surrenderEntity], true);
            $this->setIsValid('isOwner', [$LicenceEntity], true);
        }

        $surrenderEntity->expects('getStatus')->withNoArgs()->andReturn($statusEntity);
        $repo->shouldAllowMockingMethod('fetchOneByLicenceId')->expects('fetchOneByLicenceId')->with($entityId)->andReturn($surrenderEntity);

        $this->assertSame($expected, $this->sut->isValid($entityId));
    }

    public static function surrenderStates(): \Iterator
    {
        yield 'signed surrender' => [
            Surrender::SURRENDER_STATUS_SIGNED,
            true
        ];
        yield 'submitted surrender' => [
            Surrender::SURRENDER_STATUS_SUBMITTED,
            false
        ];
        yield 'surrender incomplete' => [
            Surrender::SURRENDER_DOC_STATUS_DESTROYED,
            false
        ];
    }
}
