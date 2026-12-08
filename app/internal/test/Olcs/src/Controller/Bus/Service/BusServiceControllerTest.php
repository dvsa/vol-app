<?php

declare(strict_types=1);

namespace OlcsTest\Controller\Bus\Service;

use Common\Service\Helper\FlashMessengerHelperService;
use Common\Service\Helper\FormHelperService;
use Common\Service\Helper\TranslationHelperService;
use Common\Service\Table\TableBuilder;
use Common\Service\Table\TableFactory;
use Laminas\Navigation\Navigation;
use Olcs\Controller\Bus\Service\BusServiceController as Sut;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Mockery as m;
use Laminas\Form\Fieldset;
use Laminas\Mvc\Controller\Plugin\Params;
use Common\Service\Cqrs\Response;

final class BusServiceControllerTest extends MockeryTestCase
{
    private $sut;
    private TranslationHelperService&m\MockInterface $translationHelper;
    private FormHelperService&m\MockInterface $formHelper;
    private FlashMessengerHelperService&m\MockInterface $flashMessengerHelper;
    private Navigation&m\MockInterface $navigation;
    private TableFactory&m\MockInterface $tableFactory;

    #[\Override]
    public function setUp(): void
    {
        $this->translationHelper = m::mock(TranslationHelperService::class);
        $this->formHelper = m::mock(FormHelperService::class);
        $this->flashMessengerHelper =  m::mock(FlashMessengerHelperService::class);
        $this->navigation = m::mock(Navigation::class);
        $this->tableFactory = m::mock(TableFactory::class);

        $this->sut = new Sut(
            $this->translationHelper,
            $this->formHelper,
            $this->flashMessengerHelper,
            $this->navigation,
            $this->tableFactory
        );
    }

    public function testGetForm(): void
    {
        $this->sut = m::mock(Sut::class, [$this->translationHelper, $this->formHelper, $this->flashMessengerHelper, $this->navigation, $this->tableFactory])
            ->makePartial()
            ->shouldAllowMockingProtectedMethods();

        $licenceId = 110;
        $params = m::mock(Params::class)
            ->expects('fromRoute')->with('licence')->andReturn($licenceId)
            ->getMock();

        $this->sut
            ->shouldAllowMockingMethod('params')->shouldReceive('params')->withNoArgs()
            ->once()
            ->andReturn($params);

        $type = 'foo';

        $mockTableFieldset = m::mock(\Laminas\Form\Fieldset::class);

        $mockConditionsFieldset = m::mock(\Laminas\Form\Fieldset::class);
        $mockConditionsFieldset->expects('get')->with('table')->andReturn($mockTableFieldset);

        $mockForm = m::mock(\Laminas\Form\Form::class);
        $mockForm->expects('get')->with('conditions')->andReturn($mockConditionsFieldset);

        $this->formHelper->expects('createForm')->with($type)->andReturn($mockForm);
        $this->formHelper->expects('setFormActionFromRequest')->with(
            $mockForm,
            m::type('object')
        )->andReturn($mockForm);
        $this->formHelper->expects('populateFormTable')->with(
            m::type('object'),
            m::type(TableBuilder::class)
        )->andReturn($mockForm);

        $mockTable = m::mock(TableBuilder::class);

        $this->tableFactory->expects('prepareTable')->with(
            'Bus/conditions',
            ['results' => [], 'count' => 0]
        )->andReturn($mockTable);

        $response = m::mock(Response::class)
            ->expects('isServerError')->withNoArgs()
            ->andReturn(false)
            ->shouldReceive('isClientError')->withNoArgs()->once()
            ->andReturn(false)
            ->shouldReceive('isOk')->withNoArgs()->once()
            ->andReturn(true)
            ->shouldReceive('getResult')->withNoArgs()->once()
            ->andReturn(
                [
                    'results' => [],
                    'count' => 0,
                ]
            )
            ->getMock();

        $this->sut
            ->shouldAllowMockingMethod('handleQuery')->shouldReceive('handleQuery')
            ->once()
            ->andReturn($response);

        $result = $this->sut->getForm($type);

        $this->assertSame($result, $mockForm);
    }

    /**
     *
     * @param $data
     * @param $readonly
     * @param $timetableRemoved
     * @param $opNotifiedLaPteRemoved
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('alterFormForEditDataProvider')]
    public function testAlterFormForEdit(
        mixed $data,
        mixed $readonly,
        mixed $timetableRemoved,
        mixed $opNotifiedLaPteRemoved,
        mixed $laShortNoteRemoved
    ): void {
        $this->sut = m::mock(Sut::class)
            ->makePartial()
            ->shouldAllowMockingProtectedMethods();

        $response = m::mock(Response::class);
        $response->shouldReceive('getResult')->withNoArgs()
            ->once()
            ->andReturn($data);

        $busRegId = 56;
        $params = m::mock(Params::class)
            ->expects('fromRoute')->with('busRegId')->andReturn($busRegId)
            ->getMock();

        $this->sut
            ->shouldAllowMockingMethod('handleQuery')->shouldReceive('handleQuery')
            ->once()
            ->andReturn($response);

        $this->sut
            ->shouldAllowMockingMethod('params')->shouldReceive('params')->withNoArgs()
            ->once()
            ->andReturn($params);

        $mockFieldset = m::mock(Fieldset::class);
        $mockFieldset->shouldReceive('remove')
            ->times($opNotifiedLaPteRemoved ? 1 : 0)
            ->with('opNotifiedLaPte')
            ->andReturnNull();
        $mockFieldset->shouldReceive('remove')
            ->times($laShortNoteRemoved ? 1 : 0)
            ->with('laShortNote')
            ->andReturnNull();

        $mockTimetableFieldset = m::mock(\Laminas\Form\Fieldset::class);
        $mockTimetableFieldset->shouldReceive('remove')
            ->with('timetableAcceptable')
            ->times($timetableRemoved ? 1 : 0)
            ->andReturnSelf();
        $mockTimetableFieldset->shouldReceive('remove')
            ->with('mapSupplied')
            ->times($timetableRemoved ? 1 : 0)
            ->andReturnSelf();

        $mockForm = m::mock(\Laminas\Form\Form::class);
        $mockForm->shouldReceive('get')->with('fields')->andReturn($mockFieldset);
        $mockForm->shouldReceive('get')
            ->with('timetable')
            ->times($timetableRemoved ? 1 : 0)
            ->andReturn($mockTimetableFieldset);
        $mockForm->shouldReceive('setOption')
            ->times($readonly ? 1 : 0)
            ->with('readonly', true)
            ->andReturnNull();

        $result = $this->sut->alterFormForEdit($mockForm, []);

        $this->assertSame($mockForm, $result);
    }

    public static function alterFormForEditDataProvider(): \Iterator
    {
        yield [
            [
                'isReadOnly' => true,
                'isScottishRules' => true,
                'isShortNotice' => 'Y',
                'isCancelled' => 1,
                'isCancellation' => 0,
            ],
            // $readonly
            true,
            // $timetableRemoved
            true,
            // $opNotifiedLaPteRemoved
            false,
            // $laShortNoteRemoved
            false
        ];
        yield [
            [
                'isReadOnly' => true,
                'isScottishRules' => true,
                'isShortNotice' => 'Y',
                'isCancelled' => 0,
                'isCancellation' => 1,
            ],
            // $readonly
            true,
            // $timetableRemoved
            true,
            // $opNotifiedLaPteRemoved
            false,
            // $laShortNoteRemoved
            false
        ];
        yield [
            [
                'isReadOnly' => true,
                'isScottishRules' => true,
                'isShortNotice' => 'Y',
                'isCancelled' => 0,
                'isCancellation' => 0,
            ],
            // $readonly
            true,
            // $timetableRemoved
            false,
            // $opNotifiedLaPteRemoved
            false,
            // $laShortNoteRemoved
            false
        ];
        yield [
            [
                'isReadOnly' => false,
                'isScottishRules' => false,
                'isShortNotice' => 'Y',
                'isCancelled' => 0,
                'isCancellation' => 0,
            ],
            // $readonly
            false,
            // $timetableRemoved
            false,
            // $opNotifiedLaPteRemoved
            true,
            // $laShortNoteRemoved
            false
        ];
        yield [
            [
                'isReadOnly' => false,
                'isScottishRules' => true,
                'isShortNotice' => 'N',
                'isCancelled' => 0,
                'isCancellation' => 0,
            ],
            // $readonly
            false,
            // $timetableRemoved
            false,
            // $opNotifiedLaPteRemoved
            false,
            // $laShortNoteRemoved
            true
        ];
        yield [
            [
                'isReadOnly' => false,
                'isScottishRules' => false,
                'isShortNotice' => 'N',
                'isCancelled' => 0,
                'isCancellation' => 0,
            ],
            // $readonly
            false,
            // $timetableRemoved
            false,
            // $opNotifiedLaPteRemoved
            true,
            // $laShortNoteRemoved
            true
        ];
    }
}
