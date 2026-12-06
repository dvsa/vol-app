<?php

declare(strict_types=1);

namespace OlcsTest\Controller\Lva\Adapters;

use Common\RefData;
use Common\Service\Cqrs\Response;
use Common\Service\Lva\PeopleLvaService;
use Dvsa\Olcs\Transfer\Command as TransferCmd;
use Psr\Container\ContainerInterface;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Olcs\Controller\Lva\Adapters\VariationPeopleAdapter;

/**
 * @author Nick Payne <nick.payne@valtech.co.uk>
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\Olcs\Controller\Lva\Adapters\VariationPeopleAdapter::class)]
final class VariationPeopleAdapterTest extends MockeryTestCase
{
    public const int APP_ID = 999;

    /** @var  VariationPeopleAdapter | m\MockInterface */
    protected $sut;

    /** @var  \Laminas\Form\Form | m\MockInterface */
    protected $mockForm;
    /** @var  \Common\Service\Table\TableBuilder | m\MockInterface */
    protected $mockTbl;
    /** @var  PeopleLvaService | m\MockInterface */
    protected $mockPplSrv;
    /** @var  \Laminas\Http\Response | m\MockInterface */
    protected $mockResp;

    #[\Override]
    public function setUp(): void
    {
        $this->mockForm = m::mock(\Laminas\Form\Form::class);
        $this->mockTbl = m::mock(\Common\Service\Table\TableBuilder::class);

        $this->mockPplSrv = m::mock(PeopleLvaService::class);

        $mockContainer = m::mock(ContainerInterface::class);
        $mockContainer->allows('get')->with('Table')->andReturn($this->mockTbl);

        $this->sut = m::mock(VariationPeopleAdapter::class, [$mockContainer, $this->mockPplSrv])
            ->makePartial()
            ->shouldAllowMockingProtectedMethods();

        $this->mockResp = m::mock(Response::class);
        $this->mockResp->shouldReceive('isOk')->withNoArgs()->andReturn(true);
    }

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

    #[\PHPUnit\Framework\Attributes\DataProvider('dpTestGetTableConfig')]
    public function testGetTableConfig(bool $useDeltas, string $expect): void
    {
        $this->mockTbl->shouldReceive('prepareTable')
            ->once()
            ->with($expect, ['unit_TableData'])
            ->andReturnNull();

        $this->sut
            ->expects('getTableData')->withNoArgs()->andReturn(['unit_TableData'])
            ->shouldReceive('useDeltas')->withNoArgs()->once()->andReturn($useDeltas);

        $this->sut->createTable();
    }

    /**
     * @return \Iterator<(int | string), array<(bool | string)>>
     *
     * @psalm-return list{array{useDeltas: false, expect: 'lva-people'}, array{useDeltas: true, expect: 'lva-variation-people'}}
     */
    public static function dpTestGetTableConfig(): \Iterator
    {
        yield [
            'useDeltas' => false,
            'expect' => 'lva-people',
        ];
        yield [
            'useDeltas' => true,
            'expect' => 'lva-variation-people',
        ];
    }

    public function testAlterFormForOrganisationCantModify(): void
    {
        $this->sut->expects('canModify')->withNoArgs()->andReturn(false);

        $this->mockPplSrv->shouldReceive('lockOrganisationForm')
            ->once()
            ->with($this->mockForm, $this->mockTbl)
            ->andReturnNull();

        $this->mockTbl->shouldReceive('getAction')->never();

        $this->sut->alterFormForOrganisation($this->mockForm, $this->mockTbl);
    }

    public function testAlterFormForOrganisationCanModify(): void
    {
        $this->sut
            ->expects('canModify')->withNoArgs()->andReturn(true)
            ->shouldReceive('getOrganisationType')
            ->withNoArgs()->once()->andReturn(RefData::ORG_TYPE_REGISTERED_COMPANY);

        $this->mockPplSrv->shouldReceive('lockOrganisationForm')->never();

        $this->mockTbl
            ->shouldReceive('getAction')->once()->with('add')->andReturnNull()
            ->shouldReceive('removeAction')->once()->with('add')->andReturnNull()
            ->shouldReceive('addAction')->with('add', ['label' => 'lva.section.title.add_director'])->once()
            ->andReturnNull();

        $this->sut->alterFormForOrganisation($this->mockForm, $this->mockTbl);
    }

    public function testAlterAddOrEditFormForOrganisationCanNotModify(): void
    {
        $this->mockPplSrv->shouldReceive('lockPersonForm')
            ->once()
            ->with($this->mockForm, 'unit_OrgType')
            ->andReturnNull();

        $this->sut
            ->expects('canModify')->withNoArgs()->andReturn(false)
            ->shouldReceive('getOrganisationType')->withNoArgs()->once()->andReturn('unit_OrgType');

        $this->sut->alterAddOrEditFormForOrganisation($this->mockForm);
    }

    public function testAlterAddOrEditFormForOrganisationCanModify(): void
    {
        $this->mockPplSrv->shouldReceive('lockPersonForm')->never();

        $this->sut->shouldReceive('canModify')->withNoArgs()->once()->andReturn(true);
        $this->sut->alterAddOrEditFormForOrganisation($this->mockForm);
    }

    public function testGetCreateCommand(): void
    {
        $this->sut
            ->expects('getApplicationId')->withNoArgs()->andReturn(self::APP_ID)
            ->shouldReceive('handleCommand')
            ->once()
            ->andReturnUsing(
                function (TransferCmd\Application\CreatePeople $cmd) {
                    $this->assertEquals(self::APP_ID, $cmd->getId());
                    $this->assertEquals('unit_familyName', $cmd->getFamilyName());

                    return $this->mockResp;
                }
            );

        $data = [
            'familyName' => 'unit_familyName',
        ];
        $this->sut->create($data);
    }

    public function testGetUpdateCommand(): void
    {
        $this->sut
            ->expects('getApplicationId')->withNoArgs()->andReturn(self::APP_ID)
            ->shouldReceive('handleCommand')
            ->once()
            ->andReturnUsing(
                function (TransferCmd\Application\UpdatePeople $cmd) {
                    $this->assertEquals(self::APP_ID, $cmd->getId());
                    $this->assertEquals('unit_familyName', $cmd->getFamilyName());
                    $this->assertEquals(8001, $cmd->getPerson());

                    return $this->mockResp;
                }
            );

        $data = [
            'id' => 8001,
            'familyName' => 'unit_familyName',
        ];
        $this->sut->update($data);
    }

    public function testGetDeleteCommand(): void
    {
        $this->sut
            ->expects('getApplicationId')->withNoArgs()->andReturn(self::APP_ID)
            ->shouldReceive('handleCommand')
            ->once()
            ->andReturnUsing(
                function (TransferCmd\Application\DeletePeople $cmd) {
                    $this->assertEquals(['unit_personIds'], $cmd->getPersonIds());

                    return $this->mockResp;
                }
            );

        $this->sut->delete(['unit_personIds']);
    }
}
