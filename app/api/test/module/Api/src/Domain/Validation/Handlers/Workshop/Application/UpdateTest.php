<?php

declare(strict_types=1);

/**
 * Update test
 *
 * @author Alex Peshkov <alex.peshkov@valtech.co.uk>
 */

namespace Dvsa\OlcsTest\Api\Domain\Validation\Handlers\Workshop\Application;

use Dvsa\OlcsTest\Api\Domain\Validation\Handlers\AbstractHandlerTestCase;
use Mockery as m;
use Dvsa\Olcs\Api\Domain\Validation\Handlers\Workshop\Application\Update;
use Laminas\ServiceManager\ServiceManager;
use Dvsa\Olcs\Transfer\Command\Application\UpdateWorkshop as Cmd;
use Dvsa\Olcs\Api\Entity\Application\Application;
use Dvsa\Olcs\Api\Entity\Licence\Licence;
use Dvsa\Olcs\Api\Entity\Licence\Workshop;

/**
 * Update test
 *
 * @author Alex Peshkov <alex.peshkov@valtech.co.uk>
 */
final class UpdateTest extends AbstractHandlerTestCase
{
    /**
     * @var Update
     */
    protected $sut;

    public function setUp(): void
    {
        $this->sut = new Update();

        parent::setUp();
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('contextProvider')]
    public function testIsValidNoContextOrWrongContext(mixed $application, mixed $id): void
    {
        $data = [
            'application' => $application
        ];
        if ($id) {
            $data['id'] = $id;
        }

        $dto = Cmd::create($data);
        $this->setIsValid('canAccessApplication', [$application], false);

        $this->assertFalse($this->sut->isValid($dto));
    }

    public static function contextProvider(): \Iterator
    {
        yield [null, null];
        yield [1, 123];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('licenceProvider')]
    public function testIsValidWithOwnership(mixed $licenceId, mixed $expected): void
    {
        $data = [
            'id' => 111,
            'application' => 222
        ];

        $licence = $this->getLicenceFromApplication();
        $licence->expects('getId')->withNoArgs()->andReturn(123);

        $dto = Cmd::create($data);

        $this->setIsValid('canAccessApplication', [222], true);

        $workshops = $this->getWorkshops();

        $workshops[0]->shouldReceive('getLicence')->withNoArgs()
            ->andReturn(
                m::mock(Licence::class)
                ->shouldReceive('getId')->withNoArgs()
                ->andReturn($licenceId)
                ->once()
                ->getMock()
            )
            ->once()
            ->getMock();

        $this->assertSame($expected, $this->sut->isValid($dto));
    }

    public static function licenceProvider(): \Iterator
    {
        yield [123, true];
        yield [231, false];
    }

    public function getLicenceFromApplication(): mixed
    {
        $licence = m::mock(Licence::class);

        $application = m::mock(Application::class);
        $application->expects('getLicence')->withNoArgs()->andReturn($licence)->getMock();

        $mockApplicationRepo = $this->mockRepo('Application');
        $mockApplicationRepo->expects('fetchById')->with(222)->andReturn($application)->getMock();

        return $licence;
    }

    public function getWorkshops(): array
    {
        $workshop = m::mock(Workshop::class);

        $mockWorkshopRepo = $this->mockRepo('Workshop');
        $mockWorkshopRepo->expects('fetchById')->with(111)->andReturn($workshop);

        return [$workshop];
    }
}
