<?php

declare(strict_types=1);

namespace OlcsTest\FormService\Form\Lva;

use Common\Service\Helper\FormHelperService;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Olcs\FormService\Form\Lva\ApplicationGoodsVehicles;
use Laminas\Form\Form;
use Laminas\Form\Fieldset;
use OlcsTest\FormService\Form\Lva\Traits\ButtonsAlterations;
use Common\FormService\FormServiceManager;
use Common\Service\Table\TableBuilder;
use LmcRbacMvc\Service\AuthorizationService;

/**
 * Application Goods Vehicles Form Test
 *
 * @author Alex Peshkov <alex.peshkov@valtech.co.uk>
 */
final class ApplicationGoodsVehiclesTest extends MockeryTestCase
{
    use ButtonsAlterations;

    private ApplicationGoodsVehicles $sut;

    private FormHelperService&m\MockInterface $fh;

    private FormServiceManager&m\MockInterface $fsm;

    #[\Override]
    public function setUp(): void
    {
        $this->fh = m::mock(FormHelperService::class)->makePartial();
        $this->fsm = m::mock(FormServiceManager::class)->makePartial();
        $this->sut = new ApplicationGoodsVehicles($this->fh, m::mock(AuthorizationService::class), $this->fsm);
    }

    public function testAlterForm(): void
    {
        $mockFieldset = m::mock(Fieldset::class);
        $mockTable = m::mock(TableBuilder::class);

        $mockForm = m::mock(\Common\Form\Form::class)
            ->shouldReceive('get')
            ->with('table')
            ->andReturn($mockFieldset)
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
            ->shouldReceive('remove')
            ->with($mockForm, 'shareInfo')
            ->once()
            ->andReturnNull()
            ->getMock();

        $this->mockAlterButtons($mockForm, $this->fh);

        $this->fsm->shouldReceive('get')
            ->with('lva-application')
            ->once()
            ->andReturn(
                m::mock(\Common\Form\Form::class)
                ->shouldAllowMockingMethod('alterForm')->shouldReceive('alterForm')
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
