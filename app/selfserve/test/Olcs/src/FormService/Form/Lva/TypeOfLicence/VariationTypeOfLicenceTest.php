<?php

declare(strict_types=1);

namespace OlcsTest\FormService\Form\Lva\TypeOfLicence;

use Common\Service\Helper\FormHelperService;
use Laminas\Form\ElementInterface;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Olcs\FormService\Form\Lva\TypeOfLicence\VariationTypeOfLicence;
use Laminas\Form\Form;
use Common\FormService\FormServiceManager;
use Laminas\Form\Element;
use Laminas\Form\Fieldset;
use Common\RefData;
use Common\Form\Elements\InputFilters\Lva\BackToVariationActionLink;
use LmcRbacMvc\Service\AuthorizationService;
use Laminas\Form\FieldsetInterface;

final class VariationTypeOfLicenceTest extends MockeryTestCase
{
    private VariationTypeOfLicence $sut;

    private FormHelperService&m\MockInterface $fh;

    private FormServiceManager&m\MockInterface $fsm;

    #[\Override]
    public function setUp(): void
    {
        $this->fh = m::mock(FormHelperService::class)->makePartial();
        $this->fsm = m::mock(FormServiceManager::class)->makePartial();
        $this->sut = new VariationTypeOfLicence($this->fh, m::mock(AuthorizationService::class), $this->fsm);
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('paramsProvider')]
    public function testAlterForm(array $params, string $removeElement, int $accessToLicenceType): void
    {
        $mockForm = m::mock(Form::class);

        $this->fh->shouldReceive('createForm')
            ->once()
            ->with('Lva\TypeOfLicence')
            ->andReturn($mockForm)
            ->shouldReceive('remove')
            ->with($mockForm, $removeElement)->once()->andReturnNull()
            ->getMock();

        $this->fsm->shouldReceive('get')
            ->with('lva-variation')
            ->once()
            ->andReturn(
                m::mock(ElementInterface::class)
                ->shouldAllowMockingMethod('alterForm')->shouldReceive('alterForm')
                ->with($mockForm)
                ->once()
                ->andReturnNull()
                ->getMock()
            )
            ->getMock();

        $this->mockLockElements($mockForm, $params, $accessToLicenceType);

        $form = $this->sut->getForm($params);

        $this->assertSame($mockForm, $form);
    }

    /**
     * @return \Iterator<(int | string), array<(array<(bool | string)> | int | string)>>
     *
     * @psalm-return list{list{array{canUpdateLicenceType: true, canBecomeSpecialRestricted: true, currentLicenceType: 'foo', currentVehicleType: 'bar'}, 'form-actions->cancel', 2}, list{array{canUpdateLicenceType: true, canBecomeSpecialRestricted: false, currentLicenceType: 'foo', currentVehicleType: 'bar'}, 'form-actions->cancel', 3}, list{array{canUpdateLicenceType: false, canBecomeSpecialRestricted: true, currentLicenceType: 'foo', currentVehicleType: 'bar'}, 'form-actions', 3}}
     */
    public static function paramsProvider(): \Iterator
    {
        yield [
            [
                'canUpdateLicenceType' => true,
                'canBecomeSpecialRestricted' => true,
                'currentLicenceType' => 'foo',
                'currentVehicleType' => 'bar'
            ],
            'form-actions->cancel',
            2
        ];
        yield [
            [
                'canUpdateLicenceType' => true,
                'canBecomeSpecialRestricted' => false,
                'currentLicenceType' => 'foo',
                'currentVehicleType' => 'bar'
            ],
            'form-actions->cancel',
            3
        ];
        yield [
            [
                'canUpdateLicenceType' => false,
                'canBecomeSpecialRestricted' => true,
                'currentLicenceType' => 'foo',
                'currentVehicleType' => 'bar'
            ],
            'form-actions',
            3
        ];
    }

    public function mockLockElements(m\LegacyMockInterface $mockForm, array $params, int $accessToLicenceType): void
    {
        $mockOperatorLocation = m::mock(Element::class)
            ->shouldReceive('setLabel')
            ->with('operator-location')
            ->once()
            ->andReturnNull()
            ->getMock();

        $mockOperatorType = m::mock(Element::class)
            ->shouldReceive('setLabel')
            ->with('operator-type')
            ->once()
            ->andReturnNull()
            ->getMock();

        $mockVehicleType = m::mock(Element::class);

        $mockLtypSiContentFieldset = m::mock(Fieldset::class);
        $mockLtypSiContentFieldset->expects('get')
            ->with('vehicle-type')
            ->andReturn($mockVehicleType);

        $mockLicenceType = m::mock(Element::class);

        $ltFieldset = m::mock(Fieldset::class);
        $ltFieldset->shouldReceive('get')
            ->with('licence-type')
            ->andReturn($mockLicenceType);
        $ltFieldset->expects('get')
            ->with('ltyp_siContent')
            ->andReturn($mockLtypSiContentFieldset);
        $ltFieldset->shouldReceive('setLabel')
            ->with('licence-type')
            ->once()
            ->andReturnNull();

        $mockTolFieldset = m::mock(FieldsetInterface::class)
            ->shouldReceive('get')
            ->with('operator-location')
            ->andReturn($mockOperatorLocation)
            ->twice()
            ->shouldReceive('get')
            ->with('operator-type')
            ->andReturn($mockOperatorType)
            ->twice()
            ->shouldReceive('get')
            ->with('licence-type')
            ->andReturn($ltFieldset)
            ->times($accessToLicenceType)
            ->getMock();

        $mockForm->shouldReceive('get')
            ->with('type-of-licence')
            ->twice()
            ->andReturn($mockTolFieldset)
            ->getMock();

        $this->fh->shouldReceive('lockElement')
            ->with($mockOperatorLocation, 'operator-location-lock-message')
            ->once()
            ->andReturnNull()
            ->shouldReceive('lockElement')
            ->with($mockOperatorType, 'operator-type-lock-message')
            ->once()
            ->andReturnNull()
            ->shouldReceive('disableElement')
            ->with($mockForm, 'type-of-licence->operator-location')
            ->once()
            ->andReturnNull()
            ->shouldReceive('disableElement')
            ->with($mockForm, 'type-of-licence->operator-type')
            ->once()
            ->andReturnNull()
            ->shouldReceive('setCurrentOption')
            ->with($mockLicenceType, $params['currentLicenceType'])
            ->once()
            ->andReturnNull()
            ->shouldReceive('setCurrentOption')
            ->with($mockVehicleType, $params['currentVehicleType'])
            ->once()
            ->andReturnNull()
            ->getMock();

        if (!$params['canBecomeSpecialRestricted']) {
            $this->fh->shouldReceive('removeOption')
                ->with($mockLicenceType, RefData::LICENCE_TYPE_SPECIAL_RESTRICTED)
                ->once()
                ->andReturnNull()
                ->getMock();
        }

        if (!$params['canUpdateLicenceType']) {
            $this->fh->shouldReceive('disableElement')
                ->with($mockForm, 'type-of-licence->licence-type->licence-type')
                ->once()
                ->andReturnNull()
                ->shouldReceive('disableElement')
                ->with($mockForm, 'type-of-licence->licence-type->ltyp_siContent->vehicle-type')
                ->once()
                ->andReturnNull()
                ->shouldReceive('disableElement')
                ->with(
                    $mockForm,
                    'type-of-licence->licence-type->ltyp_siContent->lgv-declaration->lgv-declaration-confirmation'
                )
                ->once()
                ->andReturnNull()
                ->shouldReceive('lockElement')
                ->with($ltFieldset, 'licence-type-lock-message')
                ->once()
                ->andReturnNull()
                ->getMock();

            $mockForm->shouldReceive('has')
                ->with('form-actions')
                ->andReturn(true)
                ->times(3)
                ->shouldReceive('get')
                ->with('form-actions')
                ->andReturn(
                    m::mock(FieldsetInterface::class)
                    ->shouldReceive('has')
                    ->with('save')
                    ->once()
                    ->andReturn(true)
                    ->shouldReceive('has')
                    ->with('saveAndContinue')
                    ->once()
                    ->andReturn(true)
                    ->shouldReceive('has')
                    ->with('cancel')
                    ->once()
                    ->andReturn(true)
                    ->shouldReceive('remove')
                    ->with('save')
                    ->once()
                    ->andReturnNull()
                    ->shouldReceive('remove')
                    ->with('saveAndContinue')
                    ->once()
                    ->andReturnNull()
                    ->shouldReceive('remove')
                    ->with('cancel')
                    ->once()
                    ->andReturnNull()
                    ->getMock()
                )
                ->times(3)
                ->getMock();

            $mockForm->shouldReceive('get')
                ->with('form-actions')
                ->andReturn(
                    m::mock(FieldsetInterface::class)
                    ->shouldReceive('add')
                    ->with(m::type(BackToVariationActionLink::class))
                    ->once()
                    ->andReturnNull()
                    ->getMock()
                )
                ->once()
                ->getMock();
        }
    }
}
