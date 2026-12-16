<?php

declare(strict_types=1);

namespace OlcsTest\FormService\Form\Lva\Addresses;

use Common\Form\Elements\Types\Address as AddressFieldset;
use Common\Service\Helper\FormHelperService;
use Common\FeatureToggle;
use Common\Service\Cqrs\Query\QuerySender;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Olcs\FormService\Form\Lva\Addresses\VariationAddresses;
use Laminas\Form\Form;
use Laminas\InputFilter\Input;
use Laminas\InputFilter\InputFilter;
use OlcsTest\FormService\Form\Lva\Traits\ButtonsAlterations;

/**
 * Variation Addresses Form Test
 *
 * @author Alex Peshkov <alex.peshkov@valtech.co.uk>
 */
final class VariationAddressesTest extends MockeryTestCase
{
    use ButtonsAlterations;

    private VariationAddresses $sut;

    private FormHelperService&m\MockInterface $fh;

    private m\MockInterface $querySender;

    #[\Override]
    public function setUp(): void
    {
        $this->fh = m::mock(FormHelperService::class)->makePartial();
        $this->querySender = m::mock(QuerySender::class);
        $this->sut = new VariationAddresses($this->fh, $this->querySender);
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpCaptureToggle')]
    public function testAlterForm(bool $captureOn): void
    {
        $mockForm = m::mock(Form::class);
        $this->mockSmsRequired($mockForm, $captureOn);
        $mockForm->expects('has')->with('establishment_address')->andReturn(false);
        $consultantAddress = m::mock(AddressFieldset::class);
        $consultantAddress->expects('useNamesAsIds')->withNoArgs()->andReturnNull();
        $mockForm->expects('get')->with('consultantAddress')->andReturn($consultantAddress);

        $this->fh->shouldReceive('createForm')
            ->once()
            ->with('Lva\Addresses')
            ->andReturn($mockForm)
            ->shouldReceive('remove')
            ->with($mockForm, 'establishment')
            ->andReturnSelf()
            ->once()
            ->shouldReceive('remove')
            ->with($mockForm, 'establishment_address')
            ->andReturnSelf()
            ->once()
            ->shouldReceive('remove')
            ->with($mockForm, 'form-actions->cancel')
            ->andReturnSelf()
            ->once()
            ->getMock();

        $form = $this->sut->getForm(['typeOfLicence' => ['licenceType' => 'foo']]);

        $this->assertSame($mockForm, $form);
    }

    public static function dpCaptureToggle(): \Iterator
    {
        yield 'capture on' => [true];
        yield 'capture off' => [false];
    }

    private function mockSmsRequired(Form $mockForm, bool $captureOn): void
    {
        $this->querySender->shouldReceive('featuresEnabled')
            ->with([FeatureToggle::SMS_NUMBER_CAPTURE])
            ->once()
            ->andReturn($captureOn);

        if (!$captureOn) {
            // not asked for until capture is on
            $this->fh->shouldReceive('removeFieldList')
                ->once()
                ->with($mockForm, 'contact', ['phone_sms', 'phone_sms_id', 'phone_sms_version'])
                ->andReturnNull();
            $mockForm->shouldReceive('getInputFilter')->never();
            return;
        }

        $smsInput = m::mock(Input::class);
        $smsInput->shouldReceive('setRequired')->once()->with(true)->andReturnSelf();
        $contact = m::mock(InputFilter::class);
        $contact->shouldReceive('get')->with('phone_sms')->once()->andReturn($smsInput);
        $inputFilter = m::mock(InputFilter::class);
        $inputFilter->shouldReceive('get')->with('contact')->once()->andReturn($contact);
        $mockForm->shouldReceive('getInputFilter')->withNoArgs()->once()->andReturn($inputFilter);

        // Required, so the label drops "(optional)".
        $smsElement = m::mock(\Laminas\Form\Element::class);
        $smsElement->shouldReceive('setLabel')->once()->with('contact-number-sms')->andReturnNull();
        $contactFieldset = m::mock(\Laminas\Form\Fieldset::class);
        $contactFieldset->shouldReceive('get')->with('phone_sms')->once()->andReturn($smsElement);
        $mockForm->shouldReceive('get')->with('contact')->once()->andReturn($contactFieldset);
    }
}
