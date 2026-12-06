<?php

declare(strict_types=1);

namespace CommonTest\Service\Helper;

use Common\Form\Form;
use Common\Service\Data\AddressDataService;
use Common\Service\Helper\AddressHelperService;
use Common\Service\Helper\DateHelperService;
use Common\Service\Helper\FormHelperService;
use Common\Service\Helper\TranslationHelperService;
use Common\Service\Table\TableBuilder;
use Laminas\Form\Annotation\AttributeBuilder;
use Laminas\Form\Element\DateSelect;
use Laminas\Form\Element\DateTimeSelect;
use Laminas\Form\ElementInterface;
use Laminas\Form\Fieldset;
use Laminas\Http\Request;
use Laminas\InputFilter\Input;
use Laminas\InputFilter\InputFilter;
use Laminas\Session\Container;
use Laminas\Validator\ValidatorChain;
use Laminas\Validator\ValidatorInterface;
use Laminas\View\Renderer\RendererInterface;
use LmcRbacMvc\Service\AuthorizationService;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Laminas\Form\Element\Select;
use Laminas\Form\FormInterface;
use Laminas\InputFilter\InputFilterInterface;

#[\PHPUnit\Framework\Attributes\CoversClass(\Common\Service\Helper\FormHelperService::class)]
final class FormHelperServiceTest extends MockeryTestCase
{
    /** @var FormHelperService */
    private $sut;

    /** @var AuthorizationService | m\MockInterface */
    private $mockAuthSrv;

    /** @var AttributeBuilder | m\MockInterface */
    private $mockBuilder;

    /** @var  AddressHelperService | m\MockInterface */
    private $mockHlpAddr;

    /** @var  DateHelperService | m\MockInterface */
    private $mockHlpDate;

    /** @var  RendererInterface | m\MockInterface */
    private $mockRenderer;

    /** @var  TranslationHelperService | m\MockInterface */
    private $mockTransSrv;

    /** @var  AddressDataService| m\MockInterface */
    private $mockDataAddress;

    #[\Override]
    protected function setUp(): void
    {
        $this->mockBuilder = new AttributeBuilder();
        $this->mockAuthSrv = m::mock(AuthorizationService::class);

        $this->mockTransSrv = m::mock(TranslationHelperService::class);
        $this->mockRenderer = m::mock(RendererInterface::class);
        $this->mockHlpAddr = m::mock(AddressHelperService::class);
        $this->mockHlpDate = m::mock(DateHelperService::class);

        $this->mockDataAddress = m::mock(AddressDataService::class);

        $config = [];

        $this->sut = new FormHelperService(
            $this->mockBuilder,
            $config,
            $this->mockAuthSrv,
            $this->mockRenderer,
            $this->mockDataAddress,
            $this->mockHlpAddr,
            $this->mockHlpDate,
            $this->mockTransSrv
        );
    }

    public function testAlterElementLabelWithAppend(): void
    {
        $element = m::mock(ElementInterface::class);
        $element->expects('getLabel')->andReturn('My label');
        $element->expects('setLabel')->with('My labelAppended label');

        $this->sut->alterElementLabel($element, 'Appended label', 1);
    }

    public function testAlterElementLabelWithNoType(): void
    {
        $element = m::mock(ElementInterface::class);
        $element->shouldReceive('getLabel')->andReturn('My label');
        $element->expects('setLabel')->with('Replaced label');

        $this->sut->alterElementLabel($element, 'Replaced label');
    }

    public function testAlterElementLabelWithPrepend(): void
    {
        $element = m::mock(ElementInterface::class);
        $element->expects('getLabel')->andReturn('My label');
        $element->expects('setLabel')->with('Prepended labelMy label');

        $this->sut->alterElementLabel($element, 'Prepended label', 2);
    }

    public function testCreateFormWithInvalidForm(): void
    {
        try {
            $this->sut->createForm('NotFound');
        } catch (\RuntimeException $runtimeException) {
            $this->assertSame('Form does not exist: NotFound', $runtimeException->getMessage());
            return;
        }

        $this->fail('Expected exception not raised');
    }

    public function testCreateFormWithValidForm(): void
    {
        // AnnotationBuilder is final and cannot be mocked, so a real builder is used
        // against a minimal form model and the resulting form is inspected directly.
        $formClass = \stdClass::class;

        $this->mockAuthSrv->expects('isGranted')->with('internal-user')->andReturn(false);

        $config = [
            'csrf' => [
                'timeout' => 9999,
            ]
        ];

        $sut = new FormHelperService(
            new AttributeBuilder(),
            $config,
            $this->mockAuthSrv,
            $this->mockRenderer,
            $this->mockDataAddress,
            $this->mockHlpAddr,
            $this->mockHlpDate,
            $this->mockTransSrv
        );

        $form = $sut->createForm($formClass);

        // CSRF element added with the configured timeout
        $this->assertTrue($form->has('security'));
        $csrf = $form->get('security');
        $this->assertInstanceOf(\Laminas\Form\Element\Csrf::class, $csrf);
        $this->assertSame('js-csrf-token', $csrf->getAttribute('class'));
        $this->assertSame(9999, $csrf->getCsrfValidator()->getTimeout());

        // Continue button added
        $this->assertTrue($form->has('form-actions[continue]'));
        $continue = $form->get('form-actions[continue]');
        $this->assertInstanceOf(\Laminas\Form\Element\Button::class, $continue);
        $this->assertSame('Continue', $continue->getLabel());
        $this->assertSame('hidden-continue', $continue->getAttribute('id'));
    }

    public function testCreateFormWithoutCsrfAndCntn(): void
    {
        // AnnotationBuilder is final and cannot be mocked, so a real builder is used
        // against a minimal form model and the resulting form is inspected directly.
        $formClass = \stdClass::class;

        $this->mockAuthSrv->expects('isGranted')->with('internal-user')->andReturn(false);

        $form = $this->sut->createForm($formClass, false, false);

        $this->assertFalse($form->has('security'));
        $this->assertFalse($form->has('form-actions[continue]'));
    }

    public function testProcessAddressLookupWithNoPostcodeOrAddressSelected(): void
    {
        $form = m::mock(\Laminas\Form\Form::class);

        $request = m::mock(\Laminas\Http\Request::class);
        $request->expects('getPost')
            ->andReturn([])
            ->shouldReceive('isPost')
            ->andReturn(false);

        $element = m::mock(ElementInterface::class);
        $element->expects('remove')
            ->with('addresses')
            ->shouldReceive('remove')
            ->with('select')->once();

        $fieldset = m::mock(\Common\Form\Elements\Types\Address::class);
        $fieldset->expects('getName')
            ->andReturn('address')
            ->shouldReceive('get')
            ->with('searchPostcode')->twice()
            ->andReturn($element);

        $form->shouldReceive('getFieldsets')
            ->once()
            ->andReturn([$fieldset]);

        $this->assertFalse(
            $this->sut->processAddressLookupForm($form, $request)
        );
    }

    public function testProcessAddressLookupWithAddressSelected(): void
    {
        $this->mockDataAddress->expects('getAddressForUprn')
            ->with(['address1'])
            ->andReturn('address_1234');

        $this->mockHlpAddr->expects('formatPostalAddress')
            ->with('address_1234')
            ->andReturn('formatted1');

        $request = m::mock(\Laminas\Http\Request::class);
        $request->expects('getPost')
            ->andReturn(
                [
                    'address' => [
                        'searchPostcode' => [
                            'select' => true,
                            'addresses' => ['address1']
                        ]
                    ]
                ]
            )
            ->shouldReceive('isPost')
            ->andReturn(true);

        $element = m::mock(ElementInterface::class);
        $element->expects('remove')
            ->with('addresses')
            ->shouldReceive('remove')
            ->with('select')->once();

        $fieldset = m::mock(\Common\Form\Elements\Types\Address::class);
        $fieldset->expects('getName')
            ->andReturn('address')
            ->shouldReceive('get')
            ->with('searchPostcode')->twice()
            ->andReturn($element);

        $form = m::mock(\Laminas\Form\Form::class);
        $form->shouldReceive('getFieldsets')
            ->once()
            ->andReturn([$fieldset])
            ->shouldReceive('setData')
            ->with(
                ['address' => 'formatted1']
            )->once();

        $this->assertTrue(
            $this->sut->processAddressLookupForm($form, $request)
        );
    }

    public function testProcessNestedAddressLookupWithAddressSelected(): void
    {
        $this->mockDataAddress->expects('getAddressForUprn')
            ->with(['address1'])
            ->andReturn('address_1234');

        $this->mockHlpAddr->expects('formatPostalAddress')
            ->with('address_1234')
            ->andReturn('formatted1');

        /** @var \Laminas\Http\Request | m\MockInterface $mockReq */
        $mockReq = m::mock(\Laminas\Http\Request::class);
        $mockReq->expects('getPost')
            ->andReturn(
                [
                    'top-level' => [
                        'address' => [
                            'searchPostcode' => [
                                'select' => true,
                                'addresses' => ['address1']
                            ]
                        ],
                        'foo' => 'bar'
                    ]
                ]
            )
            ->shouldReceive('isPost')
            ->andReturn(true);

        $element = m::mock(ElementInterface::class);
        $element->expects('remove')
            ->with('addresses')
            ->shouldReceive('remove')
            ->with('select')->once();

        $fieldset = m::mock(\Common\Form\Elements\Types\Address::class);
        $fieldset->expects('getName')
            ->andReturn('address')
            ->shouldReceive('get')
            ->with('searchPostcode')->twice()
            ->andReturn($element);

        $topFieldset = m::mock(Fieldset::class);
        $topFieldset->expects('getName')
            ->andReturn('top-level')
            ->shouldReceive('getFieldsets')->once()
            ->andReturn([$fieldset]);

        /** @var \Laminas\Form\FormInterface | m\MockInterface $mockForm */
        $mockForm = m::mock(\Laminas\Form\Form::class);
        $mockForm->shouldReceive('getFieldsets')
            ->once()
            ->andReturn([$topFieldset])
            ->shouldReceive('setData')
            ->with(
                [
                    'top-level' => [
                        'address' => 'formatted1',
                        'foo' => 'bar'
                    ]
                ]
            )->once();

        $this->assertTrue(
            $this->sut->processAddressLookupForm($mockForm, $mockReq)
        );
    }

    public function testProcessAddressLookupWithPostcodeSearch(): void
    {
        $this->mockDataAddress->expects('getAddressesForPostcode')
            ->andReturn(['address1', 'address2']);

        $this->mockHlpAddr->expects('formatAddressesForSelect')
            ->with(['address1', 'address2'])
            ->andReturn(['formatted1', 'formatted2']);

        $form = m::mock(\Laminas\Form\Form::class);

        $request = m::mock(\Laminas\Http\Request::class);
        $request->expects('getPost')
            ->andReturn(
                [
                    'address' => [
                        'searchPostcode' => [
                            'search' => true,
                            'postcode' => 'LSX XXX'
                        ]
                    ]
                ]
            )
            ->shouldReceive('isPost')
            ->andReturn(true);

        $addressElement = m::mock(ElementInterface::class);
        $addressElement->expects('setValueOptions')
            ->with(['formatted1', 'formatted2']);

        $element = m::mock(ElementInterface::class);
        $element->expects('get')
            ->with('addresses')
            ->andReturn($addressElement);

        $fieldset = m::mock(\Common\Form\Elements\Types\Address::class);
        $fieldset->expects('getName')
            ->andReturn('address')
            ->shouldReceive('get')
            ->with('searchPostcode')->once()
            ->andReturn($element);

        $form->shouldReceive('getFieldsets')
            ->once()
            ->andReturn([$fieldset]);

        $this->assertTrue(
            $this->sut->processAddressLookupForm($form, $request)
        );
    }

    public function testProcessNestedAddressLookupWithPostcodeSearch(): void
    {
        $this->mockDataAddress->expects('getAddressesForPostcode')
            ->andReturn(['address1', 'address2']);

        $this->mockHlpAddr->expects('formatAddressesForSelect')
            ->with(['address1', 'address2'])
            ->andReturn(['formatted1', 'formatted2']);

        $form = m::mock(\Laminas\Form\Form::class);

        $request = m::mock(\Laminas\Http\Request::class);
        $request->expects('getPost')
            ->andReturn(
                [
                    'deeply' => [
                        'nested' => [
                            'address' => [
                                'searchPostcode' => [
                                    'search' => true,
                                    'postcode' => 'LSX XXX'
                                ]
                            ],
                            'foo' => 'bar'
                        ],
                        'baz' => true
                    ],
                    'test' => false
                ]
            )
            ->shouldReceive('isPost')
            ->andReturn(true);

        $addressElement = m::mock(ElementInterface::class);
        $addressElement->expects('setValueOptions')
            ->with(['formatted1', 'formatted2']);

        $element = m::mock(ElementInterface::class);
        $element->expects('get')
            ->with('addresses')
            ->andReturn($addressElement);

        $fieldset = m::mock(\Common\Form\Elements\Types\Address::class);
        $fieldset->expects('getName')
            ->andReturn('address')
            ->shouldReceive('get')
            ->with('searchPostcode')->once()
            ->andReturn($element);

        $topFieldset = m::mock(Fieldset::class);
        $topFieldset->expects('getName')
            ->andReturn('deeply')
            ->shouldReceive('getFieldsets')->once()
            ->andReturn(
                [
                    m::mock(Fieldset::class)
                        ->expects('getName')
                        ->andReturn('nested')
                        ->shouldReceive('getFieldsets')->once()
                        ->andReturn([$fieldset])
                        ->getMock()
                ]
            );

        $form->shouldReceive('getFieldsets')
            ->once()
            ->andReturn([$topFieldset]);

        $this->assertTrue(
            $this->sut->processAddressLookupForm($form, $request)
        );
    }

    public function testProcessAddressLookupWithEmptyAddresses(): void
    {
        $this->mockDataAddress->expects('getAddressesForPostcode')
            ->andReturn([]);

        $form = m::mock(\Laminas\Form\Form::class);

        $request = m::mock(\Laminas\Http\Request::class);
        $request->expects('getPost')
            ->andReturn(
                [
                    'address' => [
                        'searchPostcode' => [
                            'search' => true,
                            'postcode' => 'LSX XXX'
                        ]
                    ]
                ]
            )
            ->shouldReceive('isPost')
            ->andReturn(true);

        $addressElement = m::mock(ElementInterface::class);
        $addressElement->shouldReceive('setValueOptions')
            ->with(['formatted1', 'formatted2']);

        $element = m::mock(ElementInterface::class);
        $element->expects('remove')
            ->with('addresses')
            ->getMock()
            ->expects('remove')
            ->with('select')
            ->getMock()
            ->expects('setMessages')
            ->with(['postcode.error.no-addresses-found']);

        $fieldset = m::mock(\Common\Form\Elements\Types\Address::class);
        $fieldset->expects('getName')
            ->andReturn('address')
            ->shouldReceive('get')
            ->with('searchPostcode')->times(3)
            ->andReturn($element);

        $form->shouldReceive('getFieldsets')
            ->once()
            ->andReturn([$fieldset]);

        $this->assertTrue(
            $this->sut->processAddressLookupForm($form, $request)
        );
    }

    public function testProcessAddressLookupWithEmptyPostcodeSearch(): void
    {
        $form = m::mock(\Laminas\Form\Form::class);

        $request = m::mock(\Laminas\Http\Request::class);
        $request->expects('getPost')
            ->andReturn(
                [
                    'address' => [
                        'searchPostcode' => [
                            'search' => true,
                            'postcode' => ''
                        ]
                    ]
                ]
            )
            ->shouldReceive('isPost')
            ->andReturn(true);

        $element = m::mock(ElementInterface::class);
        $element->expects('remove')
            ->with('addresses')
            ->getMock()
            ->expects('remove')
            ->with('select')
            ->getMock()
            ->expects('setMessages')
            ->with(['Please enter a postcode']);

        $fieldset = m::mock(\Common\Form\Elements\Types\Address::class);
        $fieldset->expects('getName')
            ->andReturn('address')
            ->shouldReceive('get')
            ->with('searchPostcode')->times(3)
            ->andReturn($element);

        $form->shouldReceive('getFieldsets')
            ->once()
            ->andReturn([$fieldset]);

        $this->assertTrue(
            $this->sut->processAddressLookupForm($form, $request)
        );
    }

    public function testProcessAddressLookupServiceUnavailable(): void
    {
        $this->mockDataAddress->expects('getAddressesForPostcode')
            ->andThrow(new \Exception('fail'));

        $form = m::mock(\Laminas\Form\Form::class);

        $request = m::mock(\Laminas\Http\Request::class);
        $request->expects('getPost')
            ->andReturn(
                [
                    'address' => [
                        'searchPostcode' => [
                            'search' => true,
                            'postcode' => 'LSX XXX'
                        ]
                    ]
                ]
            )
            ->shouldReceive('isPost')
            ->andReturn(true);

        $element = m::mock(ElementInterface::class);
        $element->expects('remove')
            ->with('addresses')
            ->getMock()
            ->expects('remove')
            ->with('select')
            ->getMock()
            ->shouldReceive('setMessages')
            ->once()
            ->with(['postcode.error.not-available']);

        $fieldset = m::mock(\Common\Form\Elements\Types\Address::class);
        $fieldset->expects('getName')
            ->andReturn('address')
            ->shouldReceive('get')
            ->with('searchPostcode')->times(3)
            ->andReturn($element);

        $form->shouldReceive('getFieldsets')
            ->once()
            ->andReturn([$fieldset]);

        $this->assertTrue(
            $this->sut->processAddressLookupForm($form, $request)
        );
    }

    public function testDisableElementWithNestedSelector(): void
    {
        $form = m::mock(\Laminas\Form\Form::class);

        $validator = m::mock(ElementInterface::class);
        $validator->shouldReceive('setAllowEmpty')
            ->with(true)
            ->shouldReceive('setRequired')
            ->with(false)->once();

        $filter = m::mock(InputFilter::class);
        $filter->expects('get')
            ->with('foo')
            ->andReturnSelf()
            ->getMock()
            ->expects('get')
            ->with('bar')
            ->andReturn($validator);

        $element = m::mock(ElementInterface::class);
        $element->expects('setAttribute')
            ->with('disabled', 'disabled');

        $fieldset = m::mock(Fieldset::class);
        $fieldset->shouldReceive('get')
            ->with('bar')
            ->andReturn($element);

        $form->expects('getInputFilter')
            ->andReturn($filter)
            ->getMock()
            ->expects('get')
            ->with('foo')
            ->andReturnSelf()
            ->getMock()
            ->expects('get')
            ->with('bar')
            ->andReturn($element);

        $this->sut->disableElement($form, 'foo->bar');
    }

    public function testDisableElementWithDateInput(): void
    {
        $validator = m::mock(ElementInterface::class);
        $validator->shouldReceive('setAllowEmpty')
            ->with(true)
            ->shouldReceive('setRequired')
            ->with(false)->once();

        $filter = m::mock(InputFilter::class);
        $filter->expects('get')
            ->with('bar')
            ->andReturn($validator);

        $element = m::mock(DateSelect::class);

        $subElement = m::mock(Select::class);
        $subElement->shouldReceive('setAttribute')
            ->times(3)
            ->with('disabled', 'disabled');

        $element->expects('getDayElement')
            ->andReturn($subElement)
            ->getMock()
            ->expects('getMonthElement')
            ->andReturn($subElement)
            ->getMock()
            ->expects('getYearElement')
            ->andReturn($subElement);

        $fieldset = m::mock(Fieldset::class);
        $fieldset->shouldReceive('get')
            ->with('bar')
            ->andReturn($element);

        $form = m::mock(\Laminas\Form\Form::class);
        $form->expects('getInputFilter')
            ->andReturn($filter)
            ->getMock()
            ->expects('get')
            ->with('bar')
            ->andReturn($element);

        $this->sut->disableElement($form, 'bar');
    }

    public function testDisableDateElement(): void
    {
        $element = m::mock(DateSelect::class);

        $subElement = m::mock(Select::class);
        $subElement->shouldReceive('setAttribute')
            ->times(3)
            ->with('disabled', 'disabled');

        $element->expects('getDayElement')
            ->andReturn($subElement)
            ->getMock()
            ->expects('getMonthElement')
            ->andReturn($subElement)
            ->getMock()
            ->expects('getYearElement')
            ->andReturn($subElement);

        $this->sut->disableDateElement($element);
    }

    public function testEnableDateTimeElement(): void
    {
        $element = m::mock(DateTimeSelect::class);

        $subElement = m::mock(Select::class);
        $subElement->shouldReceive('removeAttribute')
            ->times(5)
            ->with('disabled');

        $element->shouldReceive('getDayElement')
            ->andReturn($subElement)
            ->once()
            ->shouldReceive('getMonthElement')
            ->andReturn($subElement)
            ->once()
            ->shouldReceive('getYearElement')
            ->andReturn($subElement)
            ->once()
            ->shouldReceive('getHourElement')
            ->andReturn($subElement)
            ->once()
            ->shouldReceive('getMinuteElement')
            ->andReturn($subElement)
            ->once()
            ->getMock();

        $this->sut->enableDateTimeElement($element);
    }

    public function testRemove(): void
    {
        $form = m::mock(\Laminas\Form\Form::class);

        $form->expects('get')
            ->with('foo')
            ->andReturnSelf()
            ->getMock()
            ->expects('remove')
            ->with('bar');

        $filter = m::mock(InputFilter::class);
        $filter->expects('get')
            ->with('foo')
            ->andReturnSelf()
            ->getMock()
            ->expects('remove')
            ->with('bar');

        $form->expects('getInputFilter')
            ->andReturn($filter);

        $this->assertEquals(
            $this->sut,
            $this->sut->remove($form, 'foo->bar')
        );
    }

    public function testDisableElements(): void
    {
        $subElement = m::mock(Select::class);
        $subElement->shouldReceive('setAttribute')
            ->times(3)
            ->with('disabled', 'disabled');

        $dateElement = m::mock(DateSelect::class);
        $dateElement->expects('getDayElement')
            ->andReturn($subElement)
            ->getMock()
            ->expects('getMonthElement')
            ->andReturn($subElement)
            ->getMock()
            ->expects('getYearElement')
            ->andReturn($subElement);

        $element = m::mock(\Laminas\Form\Element::class);
        $element->expects('setAttribute')
            ->with('disabled', 'disabled');

        $form = m::mock(\Laminas\Form\Form::class);

        $fieldset = m::mock(Fieldset::class);
        $fieldset->expects('getElements')
            ->andReturn([$dateElement])
            ->getMock()
            ->expects('getFieldsets')
            ->andReturn([]);

        $form->expects('getElements')
            ->andReturn([$element])
            ->getMock()
            ->expects('getFieldsets')
            ->andReturn([$fieldset]);

        $this->sut->disableElements($form);
    }

    public function testDisableValidation(): void
    {
        $input = m::mock(Input::class);
        $input->shouldReceive('setAllowEmpty')
            ->with(true)
            ->getMock()
            ->expects('setRequired')
            ->with(false)
            ->getMock()
            ->expects('setValidatorChain');

        $filter = m::mock(InputFilter::class);
        $filter->expects('getInputs')
            ->andReturn([$input]);

        $this->sut->disableValidation($filter);
    }

    public function testDisableEmptyValidation(): void
    {
        $input = m::mock(Input::class);
        $input->shouldReceive('setAllowEmpty')
            ->with(true)
            ->andReturnSelf()
            ->getMock()
            ->expects('setRequired')
            ->with(false)
            ->andReturnSelf()
            ->getMock()
            ->expects('setValidatorChain');

        $filter = m::mock(InputFilter::class);
        $filter->expects('get')
            ->with('foo')
            ->andReturn($input)
            ->getMock()
            ->shouldReceive('has')
            ->andReturn(true)
            ->once()
            ->shouldReceive('get')
            ->with('fieldset')->once()
            ->andReturnSelf();

        $element = m::mock(ElementInterface::class);
        $element->expects('getValue')
            ->andReturn('');

        $fieldset = m::mock(Fieldset::class);
        $fieldset->shouldReceive('getName')->twice()
            ->andReturn('fieldset')
            ->getMock()
            ->expects('getFieldsets')
            ->andReturn([])
            ->getMock()
            ->expects('getElements')
            ->andReturn([]);

        $form = m::mock(\Laminas\Form\Form::class);
        $form->expects('getInputFilter')
            ->andReturn($filter)
            ->getMock()
            ->expects('getElements')
            ->andReturn(['foo' => $element])
            ->getMock()
            ->expects('getFieldsets')
            ->andReturn([$fieldset]);

        $this->sut->disableEmptyValidation($form);
    }

    public function testDisableEmptyValidationOnElement(): void
    {
        $input = m::mock(Input::class);
        $input->shouldReceive('setAllowEmpty')
            ->with(true)
            ->andReturnSelf()
            ->shouldReceive('setRequired')
            ->with(false)->once()
            ->andReturnSelf()
            ->shouldReceive('setValidatorChain');

        $filter = m::mock(InputFilter::class);
        $filter->expects('get')
            ->with('foo')
            ->andReturn($input)
            ->shouldReceive('get')
            ->with('fieldset')->once()
            ->andReturnSelf();

        $element = m::mock(ElementInterface::class);

        $fieldset = m::mock(Fieldset::class);
        $fieldset
            ->shouldReceive('get')
            ->with('foo')
            ->andReturn($element);

        $form = m::mock(\Laminas\Form\Form::class);
        $form->expects('getInputFilter')
            ->andReturn($filter)
            ->shouldReceive('get')
            ->with('fieldset')->once()
            ->andReturn($fieldset);

        $this->sut->disableEmptyValidationOnElement($form, 'fieldset->foo');
    }

    public function testPopulateFormTable(): void
    {
        $table = m::mock(TableBuilder::class);
        $table->expects('getRows')
            ->andReturn([1, 2, 3, 4]);

        $tableInput = m::mock(ElementInterface::class);
        $tableInput->expects('setTable')
            ->with($table, 'fieldset');

        $rowInput = m::mock(ElementInterface::class);
        $rowInput->expects('setValue')
            ->with(4);

        $fieldset = m::mock(Fieldset::class);
        $fieldset->expects('get')
            ->with('table')
            ->andReturn($tableInput)
            ->getMock()
            ->expects('get')
            ->with('rows')
            ->andReturn($rowInput);

        $this->sut->populateFormTable($fieldset, $table, 'fieldset');
    }

    public function testLockElement(): void
    {
        $this->mockTransSrv
            ->expects('translate')->with('message')->andReturn('translated')
            ->shouldReceive('translate')->with('label')->once()->andReturn('label');

        $this->mockRenderer->expects('render')
            ->andReturn('template');

        $element = m::mock(\Laminas\Form\Element::class);
        $element->expects('getLabel')
            ->andReturn('label')
            ->getMock()
            ->expects('setLabel')
            ->with('labeltemplate')
            ->getMock()
            ->expects('setLabelOption')
            ->with('disable_html_escape', true)
            ->getMock()
            ->expects('getLabelAttributes')
            ->andReturn(['foo' => 'bar'])
            ->getMock()
            ->expects('setLabelAttributes')
            ->with(
                [
                    'foo' => 'bar',
                    'class' => ''
                ]
            );

        $this->sut->lockElement($element, 'message');
    }

    public function testRemoveFieldList(): void
    {
        $form = m::mock(\Laminas\Form\Form::class);

        $form->expects('get')
            ->with('foo')
            ->andReturnSelf()
            ->getMock()
            ->expects('remove')
            ->with('bar');

        $filter = m::mock(InputFilter::class);
        $filter->expects('get')
            ->with('foo')
            ->andReturnSelf()
            ->getMock()
            ->expects('remove')
            ->with('bar');

        $form->expects('getInputFilter')
            ->andReturn($filter);

        $this->sut->removeFieldList($form, 'foo', ['bar']);
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('companyProfileProvider')]
    public function testProcessCompanyLookupValidData($companyProfile, $expected): void
    {
        $form = m::mock(\Laminas\Form\Form::class);

        $data = [
            'results' => [
                $companyProfile
            ]
        ];
        $nameElement = m::mock(ElementInterface::class)->expects('setValue')
            ->with($expected['name'])
            ->getMock();

        $fieldset = m::mock(ElementInterface::class)->expects('get')
            ->with('name')
            ->andReturn($nameElement)
            ->getMock();

        $form->expects('get')
            ->with('data')
            ->andReturn($fieldset);

        $addressFieldset = m::mock(ElementInterface::class);
        foreach ($expected['address'] as $key => $value) {
            $addressFieldset->expects('get')
                ->with($key)
                ->andReturn(
                    m::mock(ElementInterface::class)->expects('setValue')->with($value)->getMock()
                );
        }

        $form->shouldReceive('get')
            ->with('registeredAddress')
            ->andReturn($addressFieldset);

        $this->sut->processCompanyNumberLookupForm($form, $data, 'data', 'registeredAddress');
    }

    /**
     * @return \Iterator<(int | string), array<array<(array<string> | string)>>>
     *
     * @psalm-return array{'full profile data': array{companyProfile: array{company_name: 'Acme Ltd', registered_office_address: array{postal_code: 'CF10 1NS', locality: 'CARDIFF', address_line_1: 'MILLENNIUM STADIUM', address_line_2: 'WESTGATE STREET', address_line_3: 'In a town', address_line_4: 'Somewhere'}}, expected: array{name: 'Acme Ltd', address: array{postcode: 'CF10 1NS', town: 'CARDIFF', addressLine1: 'MILLENNIUM STADIUM', addressLine2: 'WESTGATE STREET', addressLine3: 'In a town', addressLine4: 'Somewhere'}}}, 'missing company name': array{companyProfile: array{registered_office_address: array{postal_code: 'CF10 1NS', locality: 'CARDIFF', address_line_1: 'MILLENNIUM STADIUM', address_line_2: 'WESTGATE STREET', address_line_3: 'In a town', address_line_4: 'Somewhere'}}, expected: array{name: '', address: array{postcode: 'CF10 1NS', town: 'CARDIFF', addressLine1: 'MILLENNIUM STADIUM', addressLine2: 'WESTGATE STREET', addressLine3: 'In a town', addressLine4: 'Somewhere'}}}, 'partial address': array{companyProfile: array{company_name: 'Acme Ltd', registered_office_address: array{postal_code: 'CF10 1NS', locality: 'CARDIFF', address_line_1: 'MILLENNIUM STADIUM'}}, expected: array{name: 'Acme Ltd', address: array{postcode: 'CF10 1NS', town: 'CARDIFF', addressLine1: 'MILLENNIUM STADIUM', addressLine2: '', addressLine3: '', addressLine4: ''}}}, 'missing address': array{companyProfile: array{company_name: 'Acme Ltd'}, expected: array{name: 'Acme Ltd', address: array<never, never>}}}
     */
    public static function companyProfileProvider(): \Iterator
    {
        yield 'full profile data' => [
            'companyProfile' => [
                'company_name' => 'Acme Ltd',
                'registered_office_address' => [
                    'postal_code' => 'CF10 1NS',
                    'locality' => 'CARDIFF',
                    'address_line_1' => 'MILLENNIUM STADIUM',
                    'address_line_2' => 'WESTGATE STREET',
                    'address_line_3' => 'In a town',
                    'address_line_4' => 'Somewhere',
                ]
            ],
            'expected' => [
                'name' => 'Acme Ltd',
                'address' => [
                    'postcode' => 'CF10 1NS',
                    'town' => 'CARDIFF',
                    'addressLine1' => 'MILLENNIUM STADIUM',
                    'addressLine2' => 'WESTGATE STREET',
                    'addressLine3' => 'In a town',
                    'addressLine4' => 'Somewhere',
                ]
            ]
        ];
        yield 'missing company name' => [
            'companyProfile' => [
                'registered_office_address' => [
                    'postal_code' => 'CF10 1NS',
                    'locality' => 'CARDIFF',
                    'address_line_1' => 'MILLENNIUM STADIUM',
                    'address_line_2' => 'WESTGATE STREET',
                    'address_line_3' => 'In a town',
                    'address_line_4' => 'Somewhere',
                ]
            ],
            'expected' => [
                'name' => '',
                'address' => [
                    'postcode' => 'CF10 1NS',
                    'town' => 'CARDIFF',
                    'addressLine1' => 'MILLENNIUM STADIUM',
                    'addressLine2' => 'WESTGATE STREET',
                    'addressLine3' => 'In a town',
                    'addressLine4' => 'Somewhere',
                ]
            ]
        ];
        yield 'partial address' => [
            'companyProfile' => [
                'company_name' => 'Acme Ltd',
                'registered_office_address' => [
                    'postal_code' => 'CF10 1NS',
                    'locality' => 'CARDIFF',
                    'address_line_1' => 'MILLENNIUM STADIUM',
                ]
            ],
            'expected' => [
                'name' => 'Acme Ltd',
                'address' => [
                    'postcode' => 'CF10 1NS',
                    'town' => 'CARDIFF',
                    'addressLine1' => 'MILLENNIUM STADIUM',
                    'addressLine2' => '',
                    'addressLine3' => '',
                    'addressLine4' => '',
                ]
            ]
        ];
        yield 'missing address' => [
            'companyProfile' => [
                'company_name' => 'Acme Ltd',
            ],
            'expected' => [
                'name' => 'Acme Ltd',
                'address' => [
                ]
            ]
        ];
    }

    public function testProcessCompanyLookupInvalidData(): void
    {
        $form = $this->createMockFormForCompanyErrors('company_number.search_no_results.error', 'data');
        $this->sut->processCompanyNumberLookupForm($form, [], 'data', 'registeredAddress');
    }

    public function testSetCompanyNotFoundError(): void
    {
        $form = $this->createMockFormForCompanyErrors('company_number.search_no_results.error', 'data');
        $this->sut->setCompanyNotFoundError($form, 'data');
    }

    public function testSetInvalidCompanyNumberErrors(): void
    {
        $form = $this->createMockFormForCompanyErrors('company_number.length.validation.error', 'data');
        $this->sut->setInvalidCompanyNumberErrors($form, 'data');
    }

    protected function createMockFormForCompanyErrors(string $message, string $fieldset): \Laminas\Form\Form
    {
        $form = m::mock(\Common\Form\Form::class);
        $translated = $message . '_TRANSLATED';

        $this->mockTransSrv
            ->expects('translate')->with($message)->andReturn($translated);

        $companyNumberElement = m::mock(ElementInterface::class)->expects('setMessages')
            ->with([
                'company_number' => [
                    $translated
                ]
            ])
            ->getMock();

        $fieldset = m::mock(ElementInterface::class)->expects('get')
            ->with('companyNumber')
            ->andReturn($companyNumberElement)
            ->getMock();

        $form->expects('get')
            ->with('data')
            ->andReturn($fieldset);

        return $form;
    }

    public function testSetFormActionFromRequestWhenFormHasAction(): void
    {
        $form = m::mock(Form::class)
            ->expects('hasAttribute')
            ->with('action')
            ->andReturn(true)
            ->getMock();

        $request = m::mock(Request::class)
            ->shouldReceive('getUri')->never()
            ->getMock();

        $this->sut->setFormActionFromRequest($form, $request);
    }

    public function testSetFormActionFromRequest(): void
    {
        $form = m::mock(Form::class)
            ->expects('hasAttribute')
            ->with('action')
            ->andReturn(false)
            ->shouldReceive('setAttribute')
            ->with('action', 'URI?QUERY')->once()
            ->getMock();

        $request = m::mock(Request::class);

        $request->shouldReceive('getUri->getPath')
            ->andReturn('URI');

        $request->shouldReceive('getUri->getQuery')
            ->andReturn('QUERY');

        $this->sut->setFormActionFromRequest($form, $request);
    }

    public function testSetFormActionFromRequestWithNoQuery(): void
    {
        $form = m::mock(Form::class)
            ->expects('getAttribute')
            ->with('method')
            ->andReturn('POST')
            ->shouldReceive('hasAttribute')
            ->with('action')->once()
            ->andReturn(false)
            ->shouldReceive('setAttribute')
            ->with('action', 'URI/ ')->once()
            ->getMock();

        $request = m::mock(Request::class);

        $request->shouldReceive('getUri->getPath')
            ->andReturn('URI/');

        $request->shouldReceive('getUri->getQuery')
            ->andReturn('');

        $this->sut->setFormActionFromRequest($form, $request);
    }

    public function testRemoveOptionWithoutOption(): void
    {
        $index = 'blap';

        $options = [
            'foo' => 'bar',
            'bar' => 'baz'
        ];

        /** @var Select|\Mockery\MockInterface $element */
        $element = m::mock(Select::class);
        $element->expects('getValueOptions')
            ->andReturn($options);

        $this->sut->removeOption($element, $index);
    }

    public function testRemoveOptionWithOption(): void
    {
        $index = 'foo';

        $options = [
            'foo' => 'bar',
            'bar' => 'baz'
        ];

        /** @var Select|\Mockery\MockInterface $element */
        $element = m::mock(Select::class);
        $element->expects('getValueOptions')
            ->andReturn($options)
            ->shouldReceive('setValueOptions')
            ->with(['bar' => 'baz'])->once();

        $this->sut->removeOption($element, $index);
    }

    public function testSetCurrentOptionWithoutCurrentOption(): void
    {
        $index = 'blap';

        $options = [
            'foo' => 'bar',
            'bar' => 'baz'
        ];

        /** @var Select|\Mockery\MockInterface $element */
        $element = m::mock(Select::class);
        $element->expects('getValueOptions')
            ->andReturn($options);

        $this->sut->setCurrentOption($element, $index);
    }

    public function testSetCurrentOptionWithCurrentOption(): void
    {
        $this->mockTransSrv
            ->expects('translate')->with('current.option.suffix')->andReturn('(current)')
            ->shouldReceive('translate')->with('baz')->once()->andReturn('baz-translated');

        $index = 'bar';

        $options = [
            'foo' => 'bar',
            'bar' => 'baz'
        ];

        /** @var Select|\Mockery\MockInterface $element */
        $element = m::mock(Select::class);
        $element->expects('getValueOptions')
            ->andReturn($options)
            ->shouldReceive('setValueOptions')
            ->with(['foo' => 'bar', 'bar' => 'baz-translated (current)'])->once();

        $this->sut->setCurrentOption($element, $index);
    }

    public function testSetCurrentOptionWithArrayOption(): void
    {
        $this->mockTransSrv
            ->expects('translate')->with('current.option.suffix')->andReturn('(current)')
            ->shouldReceive('translate')->with('foo')->once()->andReturn('foo-translated');

        $index = 'index_a';

        $options = [
            'index_a' => ['label' => 'foo'],
            'index_b' => 'bar',
        ];

        /** @var Select|\Mockery\MockInterface $element */
        $element = m::mock(Select::class);
        $element->expects('getValueOptions')
            ->andReturn($options)
            ->shouldReceive('setValueOptions')
            ->with([
                'index_a' => [
                    'label' => 'foo-translated (current)'
                ],
                'index_b' => 'bar'
            ])->once();

        $this->sut->setCurrentOption($element, $index);
    }

    public function testCreateFormWithRequest(): void
    {
        $sut = m::mock(FormHelperService::class)->makePartial();

        $form = m::mock(Form::class);

        $sut->expects('createForm')
            ->with('MyForm')
            ->andReturn($form)
            ->shouldReceive('setFormActionFromRequest')
            ->with($form, 'request')->once();

        $this->assertEquals(
            $form,
            $sut->createFormWithRequest('MyForm', 'request')
        );
    }

    public function testGetValidator(): void
    {
        $validatorName = \Laminas\Validator\GreaterThan::class;

        $form = m::mock(\Laminas\Form\Form::class);
        $validator = m::mock($validatorName);
        $element = m::mock(ElementInterface::class);
        $filter = m::mock(InputFilter::class);

        $form->expects('getInputFilter')->andReturn($filter);

        $filter->expects('get')->with('myelement')->andReturn($element);

        $element->expects('getValidatorChain')->andReturn(
            m::mock(ValidatorChain::class)
                ->expects('getValidators')
                ->andReturn(
                    [
                        ['instance' => $validator],
                        ['instance' => m::mock()],
                    ]
                )
                ->getMock()
        );

        $result = $this->sut->getValidator($form, 'myelement', $validatorName);

        $this->assertSame($validator, $result);
    }

    public function testGetValidatorNotFoundReturnsNull(): void
    {
        $form = m::mock(\Laminas\Form\Form::class);
        $element = m::mock(ElementInterface::class);
        $filter = m::mock(InputFilter::class);

        $form->expects('getInputFilter')->andReturn($filter);

        $filter->expects('get')->with('myelement')->andReturn($element);

        $element->expects('getValidatorChain')->andReturn(
            m::mock(ValidatorChain::class)
                ->expects('getValidators')
                ->andReturn([])
                ->getMock()
        );

        $this->assertNull($this->sut->getValidator($form, 'myelement', 'MyValidator'));
    }

    public function testAttachValidator(): void
    {
        /** @var FormInterface|\Mockery\MockInterface $mockForm */
        $mockForm = m::mock(FormInterface::class);
        $mockInputFilter = m::mock(InputFilterInterface::class);
        $mockValidator = m::mock(ValidatorInterface::class);
        $mockValidatorChain = m::mock(ValidatorChain::class);

        $mockForm->shouldReceive('getInputFilter')
            ->once()
            ->andReturn($mockInputFilter)
            ->shouldReceive('get')
            ->once()
            ->with('data')
            ->andReturnSelf();

        $mockInputFilter->shouldReceive('get')
            ->once()
            ->with('data')
            ->andReturnSelf()
            ->shouldReceive('get')
            ->once()
            ->with('foo')
            ->andReturnSelf()
            ->shouldReceive('getValidatorChain')->once()
            ->andReturn($mockValidatorChain);

        $mockValidatorChain->shouldReceive('attach')
            ->once()
            ->with($mockValidator);

        $this->sut->attachValidator($mockForm, 'data->foo', $mockValidator);
    }

    public function testSetDefaultDate(): void
    {
        // mocks
        $field = m::mock(ElementInterface::class);
        $today = m::mock('\DateTime');

        // expectations
        $field->expects('getValue')->andReturn('--');
        $this->mockHlpDate->expects('getDateObject')->andReturn($today);
        $field->expects('setValue')->with($today);

        $this->assertEquals($field, $this->sut->setDefaultDate($field));
    }

    public function testSetDefaultDateFieldAlreadyHasValue(): void
    {
        // mocks
        $field = m::mock(ElementInterface::class);

        // expectations
        $field->expects('getValue')->andReturn('2015-04-09');
        $field->shouldReceive('setValue')->never();

        $this->assertEquals($field, $this->sut->setDefaultDate($field));
    }

    public function testSaveFormState(): void
    {
        $mockForm = m::mock(\Laminas\Form\Form::class);
        $mockForm->shouldReceive('getName')->with()->once()->andReturn('FORM_NAME');

        $this->sut->saveFormState($mockForm, ['foo' => 'bar']);

        $sessionContainer = new Container('form_state');
        $this->assertEquals(['foo' => 'bar'], $sessionContainer->offsetGet('FORM_NAME'));
    }

    public function testRestoreFormState(): void
    {
        $mockForm = m::mock(\Laminas\Form\Form::class);
        $mockForm->shouldReceive('getName')->with()->twice()->andReturn('FORM_NAME');

        $sessionContainer = new Container('form_state');
        $sessionContainer->offsetSet('FORM_NAME', ['an' => 'array']);
        $mockForm->shouldReceive('setData')->with(['an' => 'array'])->once();

        $this->sut->restoreFormState($mockForm);
    }

    public function testRemoveValueOption(): void
    {
        $options = [
            'a' => 'A',
            'b' => 'B',
            'c' => 'C'
        ];

        /** @var Select $select */
        $select = m::mock(Select::class)->makePartial();
        $select->setValueOptions($options);

        $this->sut->removeValueOption($select, 'a');

        $this->assertEquals(['b' => 'B', 'c' => 'C'], $select->getValueOptions());
    }
    #[\PHPUnit\Framework\Attributes\DataProvider('dpLockPersonFromCompaniesHouse')]
    public function testLockPersonFromCompaniesHouse(bool $lockTitle, bool $lockBirthMonth): void
    {
        $this->mockTransSrv->shouldReceive('translate')->andReturnUsing(static fn($key) => $key);
        $this->mockRenderer->shouldReceive('render')->andReturn('[locked]');

        $fieldset = new Fieldset('data');
        foreach (['forename', 'familyName', 'otherName'] as $name) {
            $fieldset->add((new \Laminas\Form\Element\Text($name))->setLabel($name));
        }
        $fieldset->add((new Select('title'))->setLabel('title'));
        $fieldset->add((new DateSelect('birthDate'))->setLabel('dob'));

        $form = new \Laminas\Form\Form();
        $form->add($fieldset);

        $dataFilter = new InputFilter();
        foreach (['title', 'forename', 'familyName', 'otherName', 'birthDate'] as $name) {
            $dataFilter->add((new Input($name))->setRequired(true));
        }
        // As the real form declares it: a NotEmpty that only treats empty arrays as empty
        $dataFilter->get('birthDate')->getValidatorChain()
            ->attach(new \Laminas\Validator\NotEmpty(\Laminas\Validator\NotEmpty::EMPTY_ARRAY));
        $dataFilter->get('birthDate')->setRequired(false);
        $form->setInputFilter((new InputFilter())->add($dataFilter, 'data'));

        $this->sut->lockPersonFromCompaniesHouse($form, $lockTitle, $lockBirthMonth);

        foreach (['forename', 'familyName', 'otherName'] as $name) {
            $this->assertSame('readonly', $fieldset->get($name)->getAttribute('readonly'));
            $this->assertNull($fieldset->get($name)->getAttribute('disabled'));
            $this->assertSame($name . '[locked]', $fieldset->get($name)->getLabel());
            $this->assertFalse($dataFilter->get($name)->isRequired());
        }

        $this->assertSame($lockTitle ? 'disabled' : null, $fieldset->get('title')->getAttribute('disabled'));
        $this->assertSame(!$lockTitle, $dataFilter->get('title')->isRequired());

        /** @var DateSelect $birthDate */
        $birthDate = $fieldset->get('birthDate');
        $expected = $lockBirthMonth ? 'readonly' : null;
        $this->assertSame($expected, $birthDate->getMonthElement()->getAttribute('readonly'));
        $this->assertSame($expected, $birthDate->getYearElement()->getAttribute('readonly'));
        $this->assertNull($birthDate->getDayElement()->getAttribute('readonly'));
        $this->assertNull($birthDate->getDayElement()->getAttribute('disabled'));
        $birthDateInput = $dataFilter->get('birthDate');
        $this->assertTrue($birthDateInput->isRequired());
        $this->assertFalse($birthDateInput->allowEmpty());

        $birthDateInput->setValue(null);
        $this->assertFalse($birthDateInput->isValid());
        $birthDateInput->setValue('1985-03-14');
        $this->assertTrue($birthDateInput->isValid());
    }

    public static function dpLockPersonFromCompaniesHouse(): array
    {
        return [
            'everything Companies House gave' => [true, true],
            'no title at Companies House' => [false, true],
            'no date of birth at Companies House' => [true, false],
        ];
    }
}
