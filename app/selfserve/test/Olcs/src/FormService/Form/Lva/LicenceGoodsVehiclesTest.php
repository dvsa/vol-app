<?php

declare(strict_types=1);

namespace OlcsTest\FormService\Form\Lva;

use Common\Service\Helper\FormHelperService;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Olcs\FormService\Form\Lva\LicenceGoodsVehicles;
use Laminas\Form\Form;
use Laminas\Form\Fieldset;
use Common\FormService\FormServiceManager;
use Common\Service\Table\TableBuilder;
use LmcRbacMvc\Service\AuthorizationService;
use Laminas\Form\FieldsetInterface;

/**
 * Licence Goods Vehicles Form Test
 *
 * @author Alex Peshkov <alex.peshkov@valtech.co.uk>
 */
final class LicenceGoodsVehiclesTest extends MockeryTestCase
{
    private LicenceGoodsVehicles $sut;

    private FormHelperService&m\MockInterface $fh;

    private FormServiceManager&m\MockInterface $fsm;

    #[\Override]
    public function setUp(): void
    {
        $this->fh = m::mock(FormHelperService::class)->makePartial();
        $this->fsm = m::mock(FormServiceManager::class)->makePartial();
        $this->sut = new LicenceGoodsVehicles($this->fh, m::mock(AuthorizationService::class), $this->fsm);
    }

    public function testAlterForm(): void
    {
        $mockFieldset = m::mock(Fieldset::class);
        $mockTable = m::mock(TableBuilder::class);

        $mockFormActions = m::mock(FieldsetInterface::class)
            ->shouldReceive('has')
            ->with('cancel')
            ->andReturn(true)
            ->once()
            ->shouldReceive('remove')
            ->with('cancel')
            ->once()
            ->andReturnNull()
            ->getMock();

        $mockForm = m::mock(Form::class)
            ->shouldReceive('get')
            ->with('table')
            ->andReturn($mockFieldset)
            ->once()
            ->shouldReceive('has')
            ->with('form-actions')
            ->andReturn(true)
            ->once()
            ->shouldReceive('get')
            ->with('form-actions')
            ->andReturn($mockFormActions)
            ->once()
            ->getMock();

        $this->fh->shouldReceive('createForm')
            ->once()
            ->with('Lva\GoodsVehicles')
            ->andReturn($mockForm)
            ->shouldReceive('populateFormTable')
            ->with($mockFieldset, $mockTable)
            ->once()
            ->andReturnNull()

            ->getMock();

        $this->fsm->shouldReceive('get')
            ->with('lva-licence')
            ->once()
            ->andReturn(
                m::mock()
                ->shouldReceive('alterForm')
                ->with($mockForm)
                ->once()
                ->andReturnNull()
                ->getMock()
            )
            ->shouldReceive('get')
            ->with('lva-licence-variation-vehicles')
            ->once()
            ->andReturn(
                m::mock()
                    ->shouldReceive('alterForm')
                    ->with($mockForm)
                    ->once()
                    ->andReturnNull()
                    ->getMock()
            )
            ->getMock();

        $form = $this->sut->getForm($mockTable);

        $this->assertSame($mockForm, $form);
    }
}
