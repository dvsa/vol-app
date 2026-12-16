<?php

declare(strict_types=1);

/**
 * Update Trailers Test
 *
 * @author Rob Caiger <rob@clocal.co.uk>
 */

namespace Dvsa\OlcsTest\Api\Domain\CommandHandler\Licence;

use Dvsa\Olcs\Api\Domain\CommandHandler\Licence\UpdateTrailers;
use Dvsa\Olcs\Api\Domain\Repository;
use Dvsa\Olcs\Api\Entity\Licence\Licence;
use Dvsa\Olcs\Transfer\Command\Licence\UpdateTrailers as Cmd;
use Dvsa\OlcsTest\Api\Domain\CommandHandler\AbstractCommandHandlerTestCase;
use Mockery as m;
use Dvsa\Olcs\Api\Entity\Organisation\Organisation;

/**
 * Update Trailers Test
 *
 * @author Rob Caiger <rob@clocal.co.uk>
 */
final class UpdateTrailersTest extends AbstractCommandHandlerTestCase
{
    public function setUp(): void
    {
        $this->sut = new UpdateTrailers();
        $this->mockRepo('Licence', Repository\Licence::class);

        parent::setUp();
    }

    public function testHandleCommand(): void
    {
        $data = [
            'id' => 111,
            'shareInfo' => 'Y'
        ];

        $command = Cmd::create($data);

        $licence = m::mock(Licence::class);
        $organisation = m::mock(Organisation::class);
        $licence->expects('getOrganisation')->withNoArgs()->andReturn($organisation);
        $organisation->shouldReceive('setConfirmShareTrailerInfo')
            ->once()
            ->with('Y')
            ->andReturnNull();

        $this->repoMap['Licence']->expects('fetchUsingId')
            ->with($command)
            ->andReturn($licence)
            ->shouldReceive('save')
            ->once()
            ->with($licence)
            ->andReturnNull();

        $result = $this->sut->handleCommand($command);

        $expected = [
            'id' => [],
            'messages' => [
                'Licence updated'
            ]
        ];

        $this->assertSame($expected, $result->toArray());
    }
}
