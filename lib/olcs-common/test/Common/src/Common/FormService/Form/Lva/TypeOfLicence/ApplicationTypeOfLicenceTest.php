<?php

declare(strict_types=1);

namespace Common\FormService\Form\Lva\TypeOfLicence;

use Common\FormService\Form\Lva\Application;
use Common\FormService\FormServiceManager;
use Common\Rbac\Service\Permission;
use Common\RefData;
use Common\Service\Helper\FormHelperService;
use Laminas\Form\ElementInterface;
use Laminas\InputFilter\InputFilterInterface;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Laminas\InputFilter\InputFilter;
use Laminas\Form\Element;
use Laminas\Form\Fieldset;
use Laminas\Form\Form;
use Laminas\Form\FieldsetInterface;

final class ApplicationTypeOfLicenceTest extends MockeryTestCase
{
    public $permissionService;
    /** @var ApplicationTypeOfLicence */
    protected $sut;

    /** @var  m\MockInterface|FormServiceManager */
    protected $fsm;

    /** @var  m\MockInterface|FormHelperService */
    protected $fh;

    #[\Override]
    protected function setUp(): void
    {
        $this->fsm = m::mock(FormServiceManager::class)->makePartial();
        $this->fh = m::mock(FormHelperService::class)->makePartial();
        $this->permissionService = m::mock(Permission::class);
        $this->sut = new ApplicationTypeOfLicence($this->fh, $this->permissionService, $this->fsm);
    }

    public function testGetForm(): void
    {
        $this->permissionService->expects('isInternalReadOnly')->withNoArgs()->andReturnFalse();
        $mockForm = m::mock(Form::class);

        $this->fh->shouldReceive('createForm')
            ->once()
            ->with('Lva\TypeOfLicence')
            ->andReturn($mockForm);

        $appService = m::mock(Application::class);
        $this->fsm->setService('lva-application', $appService);

        $appService->shouldReceive('alterForm')
            ->once()
            ->with($mockForm)
            ->andReturnNull();

        $form = $this->sut->getForm([]);

        $this->assertSame($mockForm, $form);
    }

    public function testGetFormInternalReadOnly(): void
    {
        $this->permissionService->expects('isInternalReadOnly')->withNoArgs()->andReturnTrue();
        $mockForm = m::mock(Form::class);

        $this->fh->shouldReceive('createForm')
            ->once()
            ->with('Lva\TypeOfLicence')
            ->andReturn($mockForm);

        $this->fh->expects('disableElement')->with($mockForm, 'type-of-licence->licence-type->licence-type')
            ->andReturnNull();

        $appService = m::mock(Application::class);
        $this->fsm->setService('lva-application', $appService);

        $appService->shouldReceive('alterForm')
            ->once()
            ->with($mockForm)
            ->andReturnNull();

        $form = $this->sut->getForm([]);

        $this->assertSame($mockForm, $form);
    }

    /**
     * Test set and lock operator location
     *
     * @param string $message
     * @param string $locationValue
     * @param string $location
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('lockOperatorLocationProvider')]
    public function testSetAndLockOperatorLocation($message, $location, $locationValue): void
    {
        $mockOperatorLocation = m::mock(\Laminas\Form\Element::class)
            ->shouldReceive('setValue')
            ->with($locationValue)
            ->once()
            ->andReturnNull()
            ->getMock();

        $mockForm = m::mock(Form::class)
            ->shouldReceive('get')
            ->with('type-of-licence')
            ->once()
            ->andReturn(
                m::mock(FieldsetInterface::class)
                ->shouldReceive('get')
                ->with('operator-location')
                ->once()
                ->andReturn($mockOperatorLocation)
                ->getMock()
            )
            ->getMock();

        $this->fh->shouldReceive('disableElement')
            ->with($mockForm, 'type-of-licence->operator-location')
            ->once()
            ->andReturnNull()
            ->shouldReceive('lockElement')
            ->with($mockOperatorLocation, $message)
            ->once()
            ->andReturnNull()
            ->getMock();

        $this->sut->setAndLockOperatorLocation($mockForm, $location);
    }

    /**
     * Lock operator location provider
     *
     * @return \Iterator<(int | string), array<string>>
     *
     * @psalm-return list{list{'alternative-operator-location-lock-message-ni', 'NI', 'Y'}, list{'alternative-operator-location-lock-message-gb', 'GB', 'N'}}
     */
    public static function lockOperatorLocationProvider(): \Iterator
    {
        yield ['alternative-operator-location-lock-message-ni', 'NI', 'Y'];
        yield ['alternative-operator-location-lock-message-gb', 'GB', 'N'];
    }

    public function testMaybeAlterFormForNi(): void
    {
        $mockOperatorLocation = m::mock(\Laminas\Form\Element::class)
            ->shouldReceive('getValue')->withNoArgs()
            ->andReturn('Y')
            ->once()
            ->getMock();

        $mockForm = m::mock(Form::class)
            ->shouldReceive('get')
            ->with('type-of-licence')
            ->once()
            ->andReturn(
                m::mock(FieldsetInterface::class)
                    ->shouldReceive('get')
                    ->with('operator-location')
                    ->once()
                    ->andReturn($mockOperatorLocation)
                    ->getMock()
            )
            ->shouldReceive('getInputFilter')->withNoArgs()
            ->andReturn(
                m::mock(InputFilterInterface::class)
                ->shouldReceive('get')
                ->with('type-of-licence')
                ->andReturn(
                    m::mock(FieldsetInterface::class)
                    ->shouldReceive('get')
                    ->with('operator-type')
                    ->andReturn(
                        m::mock(ElementInterface::class)
                        ->shouldAllowMockingMethod('setRequired')->shouldReceive('setRequired')
                        ->with(false)
                        ->once()
                        ->andReturnNull()
                        ->getMock()
                    )
                    ->once()
                    ->getMock()
                )
                ->once()
                ->getMock()
            )
            ->once()
            ->getMock();

        $this->sut->maybeAlterFormForNi($mockForm);
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpMaybeAlterFormForGoodsStandardInternationalNoChange')]
    public function testMaybeAlterFormForGoodsStandardInternationalNoChange(
        $operatorLocationValue,
        $operatorTypeValue,
        $licenceTypeValue,
        $vehicleTypeValue
    ): void {
        $licenceType = m::mock(Element::class);
        $licenceType->expects('getValue')
            ->withNoArgs()
            ->andReturn($licenceTypeValue);

        $operatorLocation = m::mock(Element::class);
        $operatorLocation->expects('getValue')
            ->withNoArgs()
            ->andReturn($operatorLocationValue);

        $operatorType = m::mock(Element::class);
        $operatorType->expects('getValue')
            ->withNoArgs()
            ->andReturn($operatorTypeValue);

        $vehicleType = m::mock(Element::class);
        $vehicleType->expects('getValue')
            ->withNoArgs()
            ->andReturn($vehicleTypeValue);

        $ltypSiContentFieldset = m::mock(Fieldset::class);
        $ltypSiContentFieldset->expects('get')
            ->with('vehicle-type')
            ->andReturn($vehicleType);

        $licenceTypeFieldset = m::mock(Fieldset::class);
        $licenceTypeFieldset->expects('get')
            ->with('licence-type')
            ->andReturn($licenceType);
        $licenceTypeFieldset->expects('get')
            ->with('ltyp_siContent')
            ->andReturn($ltypSiContentFieldset);

        $typeOfLicenceFieldset = m::mock(Fieldset::class);
        $typeOfLicenceFieldset->expects('get')
            ->with('licence-type')
            ->andReturn($licenceTypeFieldset);
        $typeOfLicenceFieldset->expects('get')
            ->with('operator-location')
            ->andReturn($operatorLocation);
        $typeOfLicenceFieldset->expects('get')
            ->with('operator-type')
            ->andReturn($operatorType);

        $form = m::mock(Form::class);
        $form->expects('get')
            ->with('type-of-licence')
            ->andReturn($typeOfLicenceFieldset);

        $this->sut->maybeAlterFormForGoodsStandardInternational($form);
    }

    /**
     * @return \Iterator<(int | string), array<string>>
     *
     * @psalm-return array{'ni, psv, standard international, lgv': list{'Y', 'lcat_psv', 'ltyp_si', 'app_veh_type_lgv'}, 'ni, goods, standard international, lgv': list{'Y', 'lcat_gv', 'ltyp_si', 'app_veh_type_lgv'}, 'gb, goods, standard international, lgv': list{'N', 'lcat_gv', 'ltyp_si', 'app_veh_type_lgv'}}
     */
    public static function dpMaybeAlterFormForGoodsStandardInternationalNoChange(): \Iterator
    {
        yield 'ni, psv, standard international, lgv' => [
            'Y',
            RefData::LICENCE_CATEGORY_PSV,
            RefData::LICENCE_TYPE_STANDARD_INTERNATIONAL,
            RefData::APP_VEHICLE_TYPE_LGV,
        ];
        yield 'ni, goods, standard international, lgv' => [
            'Y',
            RefData::LICENCE_CATEGORY_GOODS_VEHICLE,
            RefData::LICENCE_TYPE_STANDARD_INTERNATIONAL,
            RefData::APP_VEHICLE_TYPE_LGV,
        ];
        yield 'gb, goods, standard international, lgv' => [
            'N',
            RefData::LICENCE_CATEGORY_GOODS_VEHICLE,
            RefData::LICENCE_TYPE_STANDARD_INTERNATIONAL,
            RefData::APP_VEHICLE_TYPE_LGV,
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpMaybeAlterFormForGoodsStandardInternationalRemoveDeclarationRequirement')]
    public function testMaybeAlterFormForGoodsStandardInternationalRemoveDeclarationRequirement(
        $operatorLocationValue,
        $operatorTypeValue,
        $licenceTypeValue,
        $vehicleTypeValue
    ): void {
        $licenceType = m::mock(Element::class);
        $licenceType->expects('getValue')
            ->withNoArgs()
            ->andReturn($licenceTypeValue);

        $operatorLocation = m::mock(Element::class);
        $operatorLocation->expects('getValue')
            ->withNoArgs()
            ->andReturn($operatorLocationValue);

        $operatorType = m::mock(Element::class);
        $operatorType->expects('getValue')
            ->withNoArgs()
            ->andReturn($operatorTypeValue);

        $vehicleType = m::mock(Element::class);
        $vehicleType->expects('getValue')
            ->withNoArgs()
            ->andReturn($vehicleTypeValue);

        $ltypSiContentFieldset = m::mock(Fieldset::class);
        $ltypSiContentFieldset->expects('get')
            ->with('vehicle-type')
            ->andReturn($vehicleType);

        $licenceTypeFieldset = m::mock(Fieldset::class);
        $licenceTypeFieldset->expects('get')
            ->with('licence-type')
            ->andReturn($licenceType);
        $licenceTypeFieldset->expects('get')
            ->with('ltyp_siContent')
            ->andReturn($ltypSiContentFieldset);

        $typeOfLicenceFieldset = m::mock(Fieldset::class);
        $typeOfLicenceFieldset->expects('get')
            ->with('licence-type')
            ->andReturn($licenceTypeFieldset);
        $typeOfLicenceFieldset->expects('get')
            ->with('operator-location')
            ->andReturn($operatorLocation);
        $typeOfLicenceFieldset->expects('get')
            ->with('operator-type')
            ->andReturn($operatorType);

        $ltypSiContentInputFilter = m::mock(InputFilter::class);
        $ltypSiContentInputFilter->shouldReceive('remove')
            ->with('lgv-declaration')
            ->once()
            ->andReturnNull();

        $licenceTypeInputFilter = m::mock(InputFilter::class);
        $licenceTypeInputFilter->expects('get')
            ->with('ltyp_siContent')
            ->andReturn($ltypSiContentInputFilter);

        $typeOfLicenceInputFilter = m::mock(InputFilter::class);
        $typeOfLicenceInputFilter->expects('get')
            ->with('licence-type')
            ->andReturn($licenceTypeInputFilter);

        $formInputFilter = m::mock(InputFilter::class);
        $formInputFilter->expects('get')
            ->with('type-of-licence')
            ->andReturn($typeOfLicenceInputFilter);

        $form = m::mock(Form::class);
        $form->expects('get')
            ->with('type-of-licence')
            ->andReturn($typeOfLicenceFieldset);
        $form->expects('getInputFilter')
            ->withNoArgs()
            ->andReturn($formInputFilter);

        $this->sut->maybeAlterFormForGoodsStandardInternational($form);
    }

    /**
     * @return \Iterator<(int | string), array<string>>
     *
     * @psalm-return array{'ni, psv, standard international, mixed': list{'Y', 'lcat_psv', 'ltyp_si', 'app_veh_type_mixed'}, 'ni, goods, standard international, mixed': list{'Y', 'lcat_gv', 'ltyp_si', 'app_veh_type_mixed'}, 'gb, goods, standard international, mixed': list{'N', 'lcat_gv', 'ltyp_si', 'app_veh_type_mixed'}}
     */
    public static function dpMaybeAlterFormForGoodsStandardInternationalRemoveDeclarationRequirement(): \Iterator
    {
        yield 'ni, psv, standard international, mixed' => [
            'Y',
            RefData::LICENCE_CATEGORY_PSV,
            RefData::LICENCE_TYPE_STANDARD_INTERNATIONAL,
            RefData::APP_VEHICLE_TYPE_MIXED,
        ];
        yield 'ni, goods, standard international, mixed' => [
            'Y',
            RefData::LICENCE_CATEGORY_GOODS_VEHICLE,
            RefData::LICENCE_TYPE_STANDARD_INTERNATIONAL,
            RefData::APP_VEHICLE_TYPE_MIXED,
        ];
        yield 'gb, goods, standard international, mixed' => [
            'N',
            RefData::LICENCE_CATEGORY_GOODS_VEHICLE,
            RefData::LICENCE_TYPE_STANDARD_INTERNATIONAL,
            RefData::APP_VEHICLE_TYPE_MIXED,
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpMaybeAlterFormForGoodsStandardInternationalRemoveVehicleTypeAndDeclarationRequirement')]
    public function testMaybeAlterFormForGoodsStandardInternationalRemoveVehicleTypeAndDeclarationRequirement(
        $operatorLocationValue,
        $operatorTypeValue,
        $licenceTypeValue
    ): void {
        $vehicleTypeValue = '';

        $licenceType = m::mock(Element::class);
        $licenceType->expects('getValue')
            ->withNoArgs()
            ->andReturn($licenceTypeValue);

        $operatorLocation = m::mock(Element::class);
        $operatorLocation->expects('getValue')
            ->withNoArgs()
            ->andReturn($operatorLocationValue);

        $operatorType = m::mock(Element::class);
        $operatorType->expects('getValue')
            ->withNoArgs()
            ->andReturn($operatorTypeValue);

        $vehicleType = m::mock(Element::class);
        $vehicleType->expects('getValue')
            ->withNoArgs()
            ->andReturn($vehicleTypeValue);

        $ltypSiContentFieldset = m::mock(Fieldset::class);
        $ltypSiContentFieldset->expects('get')
            ->with('vehicle-type')
            ->andReturn($vehicleType);

        $licenceTypeFieldset = m::mock(Fieldset::class);
        $licenceTypeFieldset->expects('get')
            ->with('licence-type')
            ->andReturn($licenceType);
        $licenceTypeFieldset->expects('get')
            ->with('ltyp_siContent')
            ->andReturn($ltypSiContentFieldset);

        $typeOfLicenceFieldset = m::mock(Fieldset::class);
        $typeOfLicenceFieldset->expects('get')
            ->with('licence-type')
            ->andReturn($licenceTypeFieldset);
        $typeOfLicenceFieldset->expects('get')
            ->with('operator-location')
            ->andReturn($operatorLocation);
        $typeOfLicenceFieldset->expects('get')
            ->with('operator-type')
            ->andReturn($operatorType);

        $licenceTypeInputFilter = m::mock(InputFilter::class);
        $licenceTypeInputFilter->shouldReceive('remove')
            ->with('ltyp_siContent')
            ->once()
            ->andReturnNull();

        $typeOfLicenceInputFilter = m::mock(InputFilter::class);
        $typeOfLicenceInputFilter->expects('get')
            ->with('licence-type')
            ->andReturn($licenceTypeInputFilter);

        $formInputFilter = m::mock(InputFilter::class);
        $formInputFilter->expects('get')
            ->with('type-of-licence')
            ->andReturn($typeOfLicenceInputFilter);

        $form = m::mock(Form::class);
        $form->expects('get')
            ->with('type-of-licence')
            ->andReturn($typeOfLicenceFieldset);
        $form->expects('getInputFilter')
            ->withNoArgs()
            ->andReturn($formInputFilter);

        $this->sut->maybeAlterFormForGoodsStandardInternational($form);
    }

    /**
     * @return \Iterator<(int | string), array<string>>
     *
     * @psalm-return array{'gb, goods, restricted': list{'N', 'lcat_gv', 'ltyp_r'}, 'gb, goods, standard national': list{'N', 'lcat_gv', 'ltyp_sn'}, 'gb, goods, special restricted': list{'N', 'lcat_gv', 'ltyp_sr'}, 'gb, psv, restricted': list{'N', 'lcat_psv', 'ltyp_r'}, 'gb, psv, standard national': list{'N', 'lcat_psv', 'ltyp_sn'}, 'gb, psv, special restricted': list{'N', 'lcat_psv', 'ltyp_sr'}, 'ni, goods, restricted': list{'Y', 'lcat_gv', 'ltyp_r'}, 'ni, goods, standard national': list{'Y', 'lcat_gv', 'ltyp_sn'}, 'ni, goods, special restricted': list{'Y', 'lcat_gv', 'ltyp_sr'}, 'ni, psv, restricted': list{'Y', 'lcat_psv', 'ltyp_r'}, 'ni, psv, standard national': list{'Y', 'lcat_psv', 'ltyp_sn'}, 'ni, psv, special restricted': list{'Y', 'lcat_psv', 'ltyp_sr'}}
     */
    public static function dpMaybeAlterFormForGoodsStandardInternationalRemoveVehicleTypeAndDeclarationRequirement(): \Iterator
    {
        yield 'gb, goods, restricted' => [
            'N',
            RefData::LICENCE_CATEGORY_GOODS_VEHICLE,
            RefData::LICENCE_TYPE_RESTRICTED,
        ];
        yield 'gb, goods, standard national' => [
            'N',
            RefData::LICENCE_CATEGORY_GOODS_VEHICLE,
            RefData::LICENCE_TYPE_STANDARD_NATIONAL,
        ];
        yield 'gb, goods, special restricted' => [
            'N',
            RefData::LICENCE_CATEGORY_GOODS_VEHICLE,
            RefData::LICENCE_TYPE_SPECIAL_RESTRICTED,
        ];
        yield 'gb, psv, restricted' => [
            'N',
            RefData::LICENCE_CATEGORY_PSV,
            RefData::LICENCE_TYPE_RESTRICTED,
        ];
        yield 'gb, psv, standard national' => [
            'N',
            RefData::LICENCE_CATEGORY_PSV,
            RefData::LICENCE_TYPE_STANDARD_NATIONAL,
        ];
        yield 'gb, psv, special restricted' => [
            'N',
            RefData::LICENCE_CATEGORY_PSV,
            RefData::LICENCE_TYPE_SPECIAL_RESTRICTED,
        ];
        yield 'ni, goods, restricted' => [
            'Y',
            RefData::LICENCE_CATEGORY_GOODS_VEHICLE,
            RefData::LICENCE_TYPE_RESTRICTED,
        ];
        yield 'ni, goods, standard national' => [
            'Y',
            RefData::LICENCE_CATEGORY_GOODS_VEHICLE,
            RefData::LICENCE_TYPE_STANDARD_NATIONAL,
        ];
        yield 'ni, goods, special restricted' => [
            'Y',
            RefData::LICENCE_CATEGORY_GOODS_VEHICLE,
            RefData::LICENCE_TYPE_SPECIAL_RESTRICTED,
        ];
        yield 'ni, psv, restricted' => [
            'Y',
            RefData::LICENCE_CATEGORY_PSV,
            RefData::LICENCE_TYPE_RESTRICTED,
        ];
        yield 'ni, psv, standard national' => [
            'Y',
            RefData::LICENCE_CATEGORY_PSV,
            RefData::LICENCE_TYPE_STANDARD_NATIONAL,
        ];
        yield 'ni, psv, special restricted' => [
            'Y',
            RefData::LICENCE_CATEGORY_PSV,
            RefData::LICENCE_TYPE_SPECIAL_RESTRICTED,
        ];
    }
}
