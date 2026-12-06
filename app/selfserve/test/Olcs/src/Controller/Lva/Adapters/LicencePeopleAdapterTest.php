<?php

declare(strict_types=1);

/**
 * Internal / Common Licence People Adapter Test
 *
 * @author Nick Payne <nick.payne@valtech.co.uk>
 */

namespace OlcsTest\Controller\Lva\Adapters;

use Common\RefData;
use Common\Service\Cqrs\Response;
use Common\Service\Lva\PeopleLvaService;
use Common\Service\Table\TableBuilder;
use Dvsa\Olcs\Transfer\Command\Licence\DeletePeopleViaVariation;
use Psr\Container\ContainerInterface;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Olcs\Controller\Lva\Adapters\LicencePeopleAdapter;
use Laminas\Form\Form;
use Laminas\ServiceManager\ServiceManager;

/**
 * Internal / Common Licence People Adapter Test
 *
 * @author Nick Payne <nick.payne@valtech.co.uk>
 */
final class LicencePeopleAdapterTest extends MockeryTestCase
{
    /** @var  LicencePeopleAdapter|m\Mock */
    protected $sut;
    /** @var  Form|m\Mock */
    protected $mockForm;
    /** @var  TableBuilder|m\Mock */
    protected $mockTbl;
    /** @var  ContainerInterface|m\Mock */
    protected $mockPplSrv;

    #[\Override]
    public function setUp(): void
    {
        $this->mockForm = m::mock(Form::class);
        $this->mockTbl = m::mock(TableBuilder::class);

        $this->mockPplSrv = m::mock(PeopleLvaService::class);

        $mockContainer = m::mock(ContainerInterface::class);
        $mockContainer->allows('get')->with('Table')->andReturn($this->mockTbl);

        $this->sut = m::mock(LicencePeopleAdapter::class, [$mockContainer, $this->mockPplSrv])
            ->makePartial()
            ->shouldAllowMockingProtectedMethods();
    }

    public function testAlterFormForOrganisationCantModify(): void
    {
        $this->sut->expects('canModify')->withNoArgs()->andReturn(false);

        $this->mockPplSrv->shouldReceive('lockOrganisationForm')->once()->with($this->mockForm, $this->mockTbl)
            ->andReturnNull();

        $this->mockTbl->shouldReceive('getAction')->never();

        $this->sut->alterFormForOrganisation($this->mockForm, $this->mockTbl);
    }

    public function testAlterFormForOrganisationCanModify(): void
    {
        $this->sut->shouldReceive('canModify')->withNoArgs()->once()->andReturn(true);
        $this->sut->expects('getOrganisationType')->withNoArgs()->andReturn(RefData::ORG_TYPE_REGISTERED_COMPANY);

        $this->mockPplSrv->shouldReceive('lockOrganisationForm')->never();

        $this->mockTbl->shouldReceive('getAction')->once()->with('add')->andReturnNull();
        $this->mockTbl->shouldReceive('removeAction')->once()->with('add')->andReturnNull();
        $this->mockTbl->shouldReceive('addAction')->with('add', ['label' => 'lva.section.title.add_director'])->once()
            ->andReturnNull();

        $this->sut->alterFormForOrganisation($this->mockForm, $this->mockTbl);
    }

    /**
     *
     * @param $isExceptionalOrg
     * @param $expect
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('dpTestCanModify')]
    public function testCanModify(bool $isExceptionalOrg, bool $expect): void
    {
        $this->sut->expects('isExceptionalOrganisation')->withNoArgs()->andReturn($isExceptionalOrg);

        $this->assertEquals($expect, $this->sut->canModify());
    }

    /**
     * @return \Iterator<(int | string), array<bool>>
     *
     * @psalm-return list{array{isExceptionalOrg: true, expect: false}, array{isExceptionalOrg: false, expect: true}}
     */
    public static function dpTestCanModify(): \Iterator
    {
        yield [
            'isExceptionalOrg' => true,
            'expect' => false,
        ];
        yield [
            'isExceptionalOrg' => false,
            'expect' => true,
        ];
    }

    public function testGetDeleteCommand(): void
    {
        $this->sut->expects('getLicenceId')->withNoArgs()->andReturn(999);
        $this->sut->shouldReceive('handleCommand')
            ->once()
            ->andReturnUsing(
                function (DeletePeopleViaVariation $cmd) {
                    $this->assertEquals(['TEST_PERSON_ID_1', 'TEST_PERSON_ID_2'], $cmd->getPersonIds());
                    $this->assertEquals(999, $cmd->getId());
                    $result = m::mock(Response::class);
                    $result->expects('isOk')->withNoArgs()->andReturn(true);
                    return $result;
                }
            );

        $this->sut->delete(['TEST_PERSON_ID_1', 'TEST_PERSON_ID_2']);
    }
}
