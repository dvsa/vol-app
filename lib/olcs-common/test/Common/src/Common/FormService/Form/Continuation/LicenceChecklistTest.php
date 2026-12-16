<?php

declare(strict_types=1);

namespace CommonTest\Common\FormService\Form\Lva;

use Common\FeatureToggle;
use Common\Service\Cqrs\Query\QuerySender;
use Common\Service\Helper\UrlHelperService;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Common\FormService\Form\Continuation\LicenceChecklist;
use Common\Form\Elements\Types\CheckboxAdvanced;
use Common\Form\Model\Form\Continuation\LicenceChecklist as LicenceChecklistForm;
use Common\Service\Helper\FormHelperService;
use Common\RefData;
use Common\FormService\FormServiceManager;
use Laminas\Form\Form;
use Laminas\Form\ElementInterface;
use Laminas\InputFilter\InputInterface;

/**
 * Licence checklist form service test
 */
final class LicenceChecklistTest extends MockeryTestCase
{
    /** @var LicenceChecklist */
    protected $sut;

    /** @var  m\MockInterface */
    private $formHelper;

    /** @var  m\MockInterface */
    protected $urlHelper;

    private m\MockInterface $querySender;

    #[\Override]
    protected function setUp(): void
    {
        $this->formHelper = m::mock(FormHelperService::class);
        $this->urlHelper = m::mock(UrlHelperService::class);
        $this->querySender = m::mock(QuerySender::class);
        $this->sut = new LicenceChecklist($this->formHelper, $this->urlHelper, $this->querySender);
    }

    private function smsInputFilter()
    {
        $input = m::mock(InputInterface::class)->shouldReceive('setRequired')->with(true)->once()->andReturnNull()->getMock();
        return m::mock()->expects('get')->with('smsNumber')->andReturn(
            m::mock()->expects('get')->with('smsNumber')->andReturn($input)->getMock()
        )->getMock();
    }

    private function captureOn(bool $on): void
    {
        $this->querySender->shouldReceive('featuresEnabled')
            ->with([FeatureToggle::SMS_NUMBER_CAPTURE])
            ->once()
            ->andReturn($on);
    }

    private function smsForm(): Form
    {
        $fieldset = new \Laminas\Form\Fieldset('smsNumber');
        $fieldset->add(new \Laminas\Form\Element\Text('smsNumber'));
        $form = new Form();
        $form->add($fieldset);

        return $form;
    }

    public function testSmsNumberPrefilled(): void
    {
        $form = $this->smsForm();
        $inner = new \Laminas\InputFilter\InputFilter();
        $inner->add(new \Laminas\InputFilter\Input('smsNumber'), 'smsNumber');
        $inner->get('smsNumber')->setRequired(false);
        $inputFilter = new \Laminas\InputFilter\InputFilter();
        $inputFilter->add($inner, 'smsNumber');
        $form->setInputFilter($inputFilter);

        $this->captureOn(true);
        $sut = m::mock(LicenceChecklist::class, [$this->formHelper, $this->urlHelper, $this->querySender])
            ->makePartial()
            ->shouldAllowMockingProtectedMethods();
        $sut->alterSmsNumber($form, [
            'correspondenceCd' => [
                'phoneContacts' => [
                    ['phoneContactType' => ['id' => RefData::PHONE_TYPE_PRIMARY], 'phoneNumber' => '0113 000'],
                    ['phoneContactType' => ['id' => RefData::PHONE_TYPE_SMS], 'phoneNumber' => '+447700900123'],
                ],
            ],
        ]);

        $this->assertSame('07700 900123', $form->get('smsNumber')->get('smsNumber')->getValue());
        $this->assertTrue($inputFilter->get('smsNumber')->get('smsNumber')->isRequired());
        // Always required when shown, so no "(optional)".
        $this->assertSame('contact-number-sms', $form->get('smsNumber')->get('smsNumber')->getLabel());
    }

    public function testDuplicateSmsRowsPrefillTheMostRecentlyModified(): void
    {
        $form = $this->smsForm();
        $inner = new \Laminas\InputFilter\InputFilter();
        $inner->add(new \Laminas\InputFilter\Input('smsNumber'), 'smsNumber');
        $inputFilter = new \Laminas\InputFilter\InputFilter();
        $inputFilter->add($inner, 'smsNumber');
        $form->setInputFilter($inputFilter);

        $this->captureOn(true);
        $sut = m::mock(LicenceChecklist::class, [$this->formHelper, $this->urlHelper, $this->querySender])
            ->makePartial()
            ->shouldAllowMockingProtectedMethods();
        $sms = static fn (string $id, string $number, string $modified) => [
            'phoneContactType' => ['id' => RefData::PHONE_TYPE_SMS],
            'phoneNumber' => $number,
            'id' => $id,
            'lastModifiedOn' => $modified,
        ];
        $sut->alterSmsNumber($form, [
            'correspondenceCd' => [
                'phoneContacts' => [
                    $sms('1', '+447700900001', '2026-03-01T10:00:00+0000'),
                    $sms('2', '+447700900002', '2026-05-01T10:00:00+0000'),
                    $sms('3', '+447700900003', '2026-04-01T10:00:00+0000'),
                ],
            ],
        ]);

        $this->assertSame('07700 900002', $form->get('smsNumber')->get('smsNumber')->getValue());
    }

    public function testSmsNumberNotPrefilledWhenAbsent(): void
    {
        $form = $this->smsForm();
        $inner = new \Laminas\InputFilter\InputFilter();
        $inner->add(new \Laminas\InputFilter\Input('smsNumber'), 'smsNumber');
        $inner->get('smsNumber')->setRequired(false);
        $inputFilter = new \Laminas\InputFilter\InputFilter();
        $inputFilter->add($inner, 'smsNumber');
        $form->setInputFilter($inputFilter);

        $this->captureOn(true);
        $sut = m::mock(LicenceChecklist::class, [$this->formHelper, $this->urlHelper, $this->querySender])
            ->makePartial()
            ->shouldAllowMockingProtectedMethods();
        $sut->alterSmsNumber($form, ['correspondenceCd' => ['phoneContacts' => []]]);

        $this->assertNull($form->get('smsNumber')->get('smsNumber')->getValue());
        $this->assertTrue($inputFilter->get('smsNumber')->get('smsNumber')->isRequired());
    }

    public function testSmsNumberRemovedWhenCaptureOff(): void
    {
        $form = $this->smsForm();
        $this->captureOn(false);
        $this->formHelper->shouldReceive('remove')->with($form, 'smsNumber')->once()->andReturnNull();

        $sut = m::mock(LicenceChecklist::class, [$this->formHelper, $this->urlHelper, $this->querySender])
            ->makePartial()
            ->shouldAllowMockingProtectedMethods();
        $sut->alterSmsNumber($form, [
            'correspondenceCd' => [
                'phoneContacts' => [
                    ['phoneContactType' => ['id' => RefData::PHONE_TYPE_SMS], 'phoneNumber' => '+447700900123'],
                ],
            ],
        ]);

        $this->assertNull($form->get('smsNumber')->get('smsNumber')->getValue());
    }

    public function testAlterForm(): void
    {
        $this->captureOn(true);
        $form = m::mock(LicenceChecklistForm::class)
            ->shouldAllowMockingMethod('get')->shouldReceive('get')
            ->with('data')
            ->andReturn(
                m::mock()
                    ->shouldReceive('get')
                    ->with('peopleCheckbox')
                    ->andReturn(
                        m::mock(ElementInterface::class)
                            ->shouldReceive('getLabel')->withNoArgs()
                            ->andReturn('label.')
                            ->once()
                            ->shouldReceive('setLabel')
                            ->with('label.' . RefData::ORG_TYPE_REGISTERED_COMPANY)
                            ->once()
                            ->andReturnNull()
                            ->shouldReceive('getOption')
                            ->with('not_checked_message')
                            ->andReturn('message.')
                            ->once()
                            ->shouldReceive('setOption')
                            ->with('not_checked_message', 'message.'  . RefData::ORG_TYPE_REGISTERED_COMPANY)
                            ->once()
                            ->andReturnNull()
                            ->getMock()
                    )
                    ->once()
                    ->getMock()
            )
            ->once()
            ->getMock()->shouldAllowMockingMethod('get')->shouldReceive('get')
            ->with('licenceChecklistConfirmation')
            ->andReturn(
                m::mock()
                    ->shouldReceive('get')
                    ->with('noContent')
                    ->andReturn(
                        m::mock()
                            ->shouldReceive('get')
                            ->with('backToLicence')
                            ->andReturn(
                                m::mock()
                                    ->shouldReceive('setValue')
                                    ->with('url')
                                    ->once()
                                    ->andReturnNull()
                                    ->getMock()
                            )
                            ->once()
                            ->getMock()
                    )
                    ->once()
                    ->shouldReceive('get')
                    ->with('yesContent')
                    ->andReturn(
                        m::mock()
                            ->shouldReceive('get')
                            ->with('submit')
                            ->andReturn(
                                m::mock()
                                    ->shouldReceive('setLabel')
                                    ->with('continuations.checklist.confirmation.yes-button-declaration')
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
            ->twice()
            ->getMock()->shouldAllowMockingMethod('get')->shouldReceive('get')
            ->with('smsNumber')->once()
            ->andReturn(m::mock()->expects('get')->with('smsNumber')->andReturn(
                m::mock()->shouldReceive('setLabel')->with('contact-number-sms')->once()->andReturnNull()->getMock()
            )->getMock())
            ->getMock()->shouldAllowMockingMethod('getInputFilter')->shouldReceive('getInputFilter')->withNoArgs()->once()
            ->andReturn($this->smsInputFilter())
            ->getMock();

        $this->urlHelper->shouldReceive('fromRoute')
            ->with(
                'lva-licence',
                ['licence' => 2]
            )
            ->andReturn('url')
            ->once()
            ->getMock();

        $this->formHelper
            ->shouldReceive('createForm')
            ->with(LicenceChecklistForm::class)
            ->andReturn($form)
            ->once()
            ->getMock();

        $data = [
            'licence' => [
                'organisation' => [
                    'type' => [
                        'id' => RefData::ORG_TYPE_REGISTERED_COMPANY
                    ],
                    'organisationPersons' => ['foo']
                ],
                'licenceVehicles' => [
                    ['vehicle' => 'foo'],
                ],
                'id' => 2,
                'licenceType' => [
                    'id' => RefData::LICENCE_TYPE_SPECIAL_RESTRICTED
                ],
                'vehicleType' => [
                    'id' => RefData::APP_VEHICLE_TYPE_PSV
                ],
                'goodsOrPsv' => [
                    'id' => RefData::LICENCE_CATEGORY_PSV
                ]
            ],
            'id' => 1,
            'sections' => [
                'typeOfLicence',
                'businessType',
                'businessDetails',
                'addresses',
                'people',
                'operatingCentres',
                'transportManagers',
                'vehiclesPsv',
                'safety',
                'users'
            ]
        ];
        $this->assertSame($form, $this->sut->getForm($data));
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpAlterOperatingCentresSection')]
    public function testAlterOperatingCentresSection($vehicleTypeId, $updatedLabel, $updatedNotCheckedMessage): void
    {
        $operatingCentresCheckbox = m::mock(CheckboxAdvanced::class)->makePartial();
        $operatingCentresCheckbox->setLabel('existing-label');
        $operatingCentresCheckbox->setOption('not_checked_message', 'existing-not-checked-message');

        $form = m::mock(Form::class);
        $form->shouldReceive('get')
            ->with('data')
            ->andReturnSelf()
            ->shouldReceive('get')
            ->with('operatingCentresCheckbox')
            ->andReturn($operatingCentresCheckbox);

        $sut = m::mock(LicenceChecklist::class)->makePartial();
        $sut->alterOperatingCentresSection($form, $vehicleTypeId);

        $this->assertSame(
            $updatedLabel,
            $operatingCentresCheckbox->getLabel()
        );

        $this->assertSame(
            $updatedNotCheckedMessage,
            $operatingCentresCheckbox->getOption('not_checked_message')
        );
    }

    /**
     * @return \Iterator<(int | string), array<string>>
     *
     * @psalm-return list{list{'app_veh_type_psv', 'existing-label', 'existing-not-checked-message'}, list{'app_veh_type_hgv', 'existing-label', 'existing-not-checked-message'}, list{'app_veh_type_mixed', 'existing-label', 'existing-not-checked-message'}, list{'app_veh_type_lgv', 'existing-label.lgv', 'existing-not-checked-message.lgv'}}
     */
    public static function dpAlterOperatingCentresSection(): \Iterator
    {
        yield [
            RefData::APP_VEHICLE_TYPE_PSV,
            'existing-label',
            'existing-not-checked-message'
        ];
        yield [
            RefData::APP_VEHICLE_TYPE_HGV,
            'existing-label',
            'existing-not-checked-message'
        ];
        yield [
            RefData::APP_VEHICLE_TYPE_MIXED,
            'existing-label',
            'existing-not-checked-message'
        ];
        yield [
            RefData::APP_VEHICLE_TYPE_LGV,
            'existing-label.lgv',
            'existing-not-checked-message.lgv'
        ];
    }

    public function testAlterContinueButton(): void
    {
        $sut = m::mock(LicenceChecklist::class)->makePartial()->shouldAllowMockingProtectedMethods();

        $form = m::mock()
            ->shouldReceive('get')
            ->with('licenceChecklistConfirmation')
            ->andReturn(
                m::mock()
                    ->shouldReceive('get')
                    ->with('yesContent')
                    ->andReturn(
                        m::mock()
                            ->shouldReceive('get')
                            ->with('submit')
                            ->andReturn(
                                m::mock()
                                    ->shouldReceive('setLabel')
                                    ->with(
                                        'continuations.checklist.confirmation.yes-button-conditions-undertakings'
                                    )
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

        $sut->alterContinueButton(
            $form,
            [
                'licence' => ['licenceType' => ['id' => RefData::LICENCE_TYPE_STANDARD_INTERNATIONAL]],
                'hasConditionsUndertakings' => true
            ]
        );
    }
}
