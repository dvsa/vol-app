<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Domain\CommandHandler\Licence;

use Doctrine\ORM\Query;
use Dvsa\Olcs\Api\Domain\Command as DomainCmd;
use Dvsa\Olcs\Api\Domain\Command\Result;
use Dvsa\Olcs\Api\Domain\CommandHandler\Licence\UpdateCompanySubsidiary;
use Dvsa\Olcs\Api\Domain\Repository;
use Dvsa\Olcs\Api\Entity;
use Dvsa\Olcs\Api\Entity\User\Permission;
use Dvsa\Olcs\Transfer\Command as TransferCmd;
use Dvsa\OlcsTest\Api\Domain\CommandHandler\AbstractCommandHandlerTestCase;
use Mockery as m;
use LmcRbacMvc\Service\AuthorizationService;

#[\PHPUnit\Framework\Attributes\CoversClass(\Dvsa\Olcs\Api\Domain\CommandHandler\Licence\UpdateCompanySubsidiary::class)]
final class UpdateCompanySubsidiaryTest extends AbstractCommandHandlerTestCase
{
    public const int LICENCE_ID = 1111;
    public const int TASK_ID = 877;
    public const int VERSION = 99;

    /** @var  UpdateCompanySubsidiary|m\MockInterface */
    protected $sut;
    private AuthorizationService&m\MockInterface $mockAuthSrv;

    public function setUp(): void
    {
        $this->sut = m::mock(UpdateCompanySubsidiary::class . '[update, createTask]')
            ->makePartial()
            ->shouldAllowMockingProtectedMethods();

        $this->mockRepo('CompanySubsidiary', Repository\CompanySubsidiary::class);

        //  mock services
        $this->mockAuthSrv = m::mock(AuthorizationService::class);
        $this->mockedSmServices[AuthorizationService::class] = $this->mockAuthSrv;

        parent::setUp();
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpTestHandleCommand')]
    public function testHandleCommand(mixed $hasChanged, mixed $isGranted, mixed $expectTask): void
    {
        $data = [
            'licence' => self::LICENCE_ID,
            'name' => 'unit_Name',
            'version' => self::VERSION,
        ];
        $command = TransferCmd\Licence\UpdateCompanySubsidiary::create($data);

        //  mock is granted
        $this->mockIsGranted(Permission::SELFSERVE_USER, $isGranted);

        //  mock update result
        $this->sut->shouldReceive('update')
            ->once()
            ->with($command)
            ->andReturn(
                new Result()
                    ->setFlag('hasChanged', $hasChanged)
                    ->addMessage('Unit Company Subsidiary Updated')
            );

        //  mock create task
        if ($expectTask === true) {
            $this->sut->shouldReceive('createTask')
                ->once()
                ->with(self::LICENCE_ID, 'Subsidiary company updated - unit_Name')
                ->andReturn(
                    new Result()
                        ->addId('task', self::TASK_ID)
                        ->addMessage('Task created')
                );
        } else {
            $this->sut->shouldReceive('createTask')->never();
        }

        //  call
        $actual = $this->sut->handleCommand($command);

        $this->assertInstanceOf(Result::class, $actual);
        $this->assertSame($hasChanged, $actual->getFlag('hasChanged'));

        if ($expectTask === true) {
            $expected = [
                'id' => [
                    'task' => self::TASK_ID,
                ],
                'messages' => [
                    'Unit Company Subsidiary Updated',
                    'Task created',
                ],
                'flags' => ['hasChanged' => 1]
            ];
            $this->assertEquals($expected, $actual->toArray());
        }
    }

    public static function dpTestHandleCommand(): \Iterator
    {
        yield [
            'hasChanged' => false,
            'isGranted' => true,
            'expectTask' => false,
        ];
        yield [
            'hasChanged' => true,
            'isGranted' => false,
            'expectTask' => false,
        ];
        yield [
            'hasChanged' => true,
            'isGranted' => true,
            'expectTask' => true,
        ];
    }

    private function mockIsGranted(mixed $permission, mixed $result): void
    {
        $this->mockAuthSrv
            ->shouldReceive('isGranted')
            ->with($permission, null)
            ->andReturn($result);
    }
}
