<?php

declare(strict_types=1);

namespace OlcsTest\Controller;

use Common\Service\Cqrs\Response;
use Common\Service\Helper\FlashMessengerHelperService;
use Common\Service\Helper\FormHelperService;
use Common\Service\Script\ScriptFactory;
use Common\Service\Table\TableFactory;
use Laminas\Form\Form;
use Laminas\View\HelperPluginManager;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Laminas\InputFilter\InputFilterInterface;
use Laminas\Http\Request;
use Laminas\InputFilter\InputInterface;
use Laminas\Mvc\Controller\Plugin\Params;
use Laminas\View\Model\ViewModel;
use Olcs\Controller\DisqualifyController;

/**
 * DisqualifyController
 *
 * @author Mat Evans <mat.evans@valtech.co.uk>
 */
final class DisqualifyControllerTest extends MockeryTestCase
{
    private DisqualifyController&m\MockInterface $sut;
    private FormHelperService&m\MockInterface $mockFormHelper;
    private FlashMessengerHelperService&m\MockInterface $mockFlashMessengerHelper;

    #[\Override]
    protected function setUp(): void
    {
        $mockScriptFactory = m::mock(ScriptFactory::class);
        $this->mockFormHelper = m::mock(FormHelperService::class);
        $mockTableFactory = m::mock(TableFactory::class);
        $mockViewHelperManager = m::mock(HelperPluginManager::class);
        $this->mockFlashMessengerHelper = m::mock(FlashMessengerHelperService::class);
        $this->sut = m::mock(\Olcs\Controller\DisqualifyController::class, [
            $mockScriptFactory,
            $this->mockFormHelper,
            $mockTableFactory,
            $mockViewHelperManager,
            $this->mockFlashMessengerHelper,
        ])
            ->makePartial()
            ->shouldAllowMockingProtectedMethods();

        $this->sut->shouldReceive('canCheckCompaniesHouse')->andReturn(false)->byDefault();
        $this->mockFormHelper->shouldReceive('remove')->with(m::any(), 'checkCompaniesHouse')->byDefault();
    }

    public function testCompaniesHouseCheckIsOfferedForAPersonWhenTheToggleIsOn(): void
    {
        $data = ['id' => null];

        $params = m::mock(Params::class);
        $params->expects('fromRoute')->with('person')->andReturn(12);
        $params->expects('fromRoute')->with('organisation')->andReturn(false);
        $this->sut->shouldAllowMockingMethod('params')->shouldReceive('params')->withNoArgs()->twice()->andReturn($params);
        $this->sut->expects('getPerson')->with(12)->andReturn($data);
        $this->sut->shouldReceive('canCheckCompaniesHouse')->withNoArgs()->once()->andReturn(true);

        $mockRequest = m::mock(Request::class);
        $mockRequest->shouldReceive('isPost')->withNoArgs()->twice()->andReturn(false);
        $this->sut->expects('getRequest')->withNoArgs()->andReturn($mockRequest);

        $mockForm = m::mock(Form::class);
        $mockForm->shouldReceive('setData')->with($data)->once()->andReturnNull();

        $this->mockFormHelper->expects('createForm')->with('Disqualify')->andReturn($mockForm);
        $this->mockFormHelper->expects('setFormActionFromRequest')->andReturnNull();
        $this->mockFormHelper->expects('attachValidator')->andReturnNull();
        $this->mockFormHelper->shouldReceive('remove')->never();

        $this->sut->shouldReceive('renderView')->once()->andReturn('RENDERED');

        $this->assertSame('RENDERED', $this->sut->indexAction());
    }

    public function testCompaniesHouseCheckIsNotOfferedForAnOrganisation(): void
    {
        $data = ['id' => null];

        $params = m::mock(Params::class);
        $params->expects('fromRoute')->with('person')->andReturn(false);
        $params->expects('fromRoute')->with('organisation')->andReturn(191);
        $this->sut->shouldAllowMockingMethod('params')->shouldReceive('params')->withNoArgs()->twice()->andReturn($params);
        $this->sut->expects('getOrganisation')->with(191)->andReturn($data);
        $this->sut->shouldReceive('canCheckCompaniesHouse')->never();

        $mockRequest = m::mock(Request::class);
        $mockRequest->shouldReceive('isPost')->withNoArgs()->twice()->andReturn(false);
        $this->sut->expects('getRequest')->withNoArgs()->andReturn($mockRequest);

        $mockForm = m::mock(Form::class);
        $mockForm->expects('setData')->with(['id' => null])->andReturnNull();

        $this->mockFormHelper->expects('createForm')->with('Disqualify')->andReturn($mockForm);
        $this->mockFormHelper->expects('setFormActionFromRequest')->andReturnNull();
        $this->mockFormHelper->expects('attachValidator')->andReturnNull();
        $this->mockFormHelper->shouldReceive('remove')->with($mockForm, 'checkCompaniesHouse')->once()->andReturnNull();

        $this->sut->expects('renderView')->with(m::type(ViewModel::class), 'Disqualification')->andReturn('RENDERED');

        $this->assertSame('RENDERED', $this->sut->indexAction());
    }

    public function testCompaniesHouseCheckFillsTheFormWithoutSaving(): void
    {
        $postData = ['checkCompaniesHouse' => '', 'notes' => ''];
        $filled = ['isDisqualified' => 'Y', 'startDate' => '2025-10-21', 'period' => '132', 'notes' => 'FOUND'];

        $params = m::mock(Params::class);
        $params->expects('fromRoute')->with('person')->andReturn(12);
        $params->expects('fromRoute')->with('organisation')->andReturn(false);
        $this->sut->shouldAllowMockingMethod('params')->shouldReceive('params')->withNoArgs()->twice()->andReturn($params);
        $this->sut->expects('getPerson')->with(12)->andReturn(['id' => null]);
        $this->sut->expects('canCheckCompaniesHouse')->withNoArgs()->andReturn(true);
        $this->sut->shouldReceive('addCompaniesHouseDisqualification')->with(12, $postData)->once()
            ->andReturn($filled);

        $mockRequest = m::mock(Request::class);
        $mockRequest->expects('isPost')->withNoArgs()->andReturn(true);
        $mockRequest->expects('getPost')->withNoArgs()->andReturn($postData);
        $this->sut->expects('getRequest')->withNoArgs()->andReturn($mockRequest);

        $mockForm = m::mock(Form::class);
        $mockForm->shouldReceive('setData')->with($filled)->once()->andReturnNull();
        $mockForm->shouldReceive('isValid')->never();

        $this->mockFormHelper->expects('createForm')->with('Disqualify')->andReturn($mockForm);
        $this->mockFormHelper->expects('setFormActionFromRequest')->andReturnNull();
        $this->mockFormHelper->expects('attachValidator')->andReturnNull();

        $this->sut->shouldReceive('saveDisqualification')->never();
        $this->sut->shouldReceive('renderView')->once()->andReturn('RENDERED');

        $this->assertSame('RENDERED', $this->sut->indexAction());
    }

    public function testCheckButtonIsIgnoredWhenTheToggleIsOff(): void
    {
        $postData = ['checkCompaniesHouse' => '', 'isDisqualified' => 'Y'];

        $params = m::mock(Params::class);
        $params->expects('fromRoute')->with('person')->andReturn(12);
        $params->expects('fromRoute')->with('organisation')->andReturn(false);
        $this->sut->shouldAllowMockingMethod('params')->shouldReceive('params')->withNoArgs()->twice()->andReturn($params);
        $this->sut->expects('getPerson')->with(12)->andReturn(['id' => 120, 'isDisqualified' => 'Y']);
        $this->sut->shouldReceive('addCompaniesHouseDisqualification')->never();

        $mockRequest = m::mock(Request::class);
        $mockRequest->shouldReceive('isPost')->withNoArgs()->twice()->andReturn(true);
        $mockRequest->expects('getPost')->withNoArgs()->andReturn($postData);
        $this->sut->expects('getRequest')->withNoArgs()->andReturn($mockRequest);

        $mockForm = m::mock(Form::class);
        $mockForm->shouldReceive('setData')->with($postData)->once()->andReturnNull();
        $mockForm->shouldReceive('isValid')->withNoArgs()->once()->andReturn(false);

        $this->mockFormHelper->expects('createForm')->with('Disqualify')->andReturn($mockForm);
        $this->mockFormHelper->expects('setFormActionFromRequest')->andReturnNull();

        $this->sut->shouldReceive('renderView')->once()->andReturn('RENDERED');

        $this->assertSame('RENDERED', $this->sut->indexAction());
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpToggle')]
    public function testCanCheckCompaniesHouseFollowsTheToggle(bool $isOk, array $result, bool $expected): void
    {
        $response = m::mock(Response::class);
        $response->expects('isOk')->withNoArgs()->andReturn($isOk);
        $response->shouldReceive('getResult')->withNoArgs()->andReturn($result);

        $this->sut->shouldAllowMockingMethod('handleQuery')->shouldReceive('handleQuery')
            ->with(m::type(\Dvsa\Olcs\Transfer\Query\FeatureToggle\IsEnabled::class))->once()->andReturn($response);
        $this->sut->expects('canCheckCompaniesHouse')->withNoArgs()->passthru();

        $this->assertSame($expected, $this->sut->canCheckCompaniesHouse());
    }

    public static function dpToggle(): array
    {
        return [
            'on' => [true, ['isEnabled' => true], true],
            'off' => [true, ['isEnabled' => false], false],
            'failed' => [false, [], false],
        ];
    }

    public function testCompaniesHouseMatchFillsTheForm(): void
    {
        $match = [
            'name' => 'Mr Jordan Lee SMITHSON',
            'birthDate' => '1985-03-14',
            'birthDateMatches' => true,
            'detailsAvailable' => true,
            'disqualifications' => [['startDate' => '2025-10-21', 'endDate' => '2036-10-20', 'periodMonths' => 132]],
        ];

        $this->expectCompaniesHouseResult(true, ['result' => [$match], 'more' => false]);
        $this->mockFlashMessengerHelper->shouldReceive('addCurrentWarningMessage')
            ->with('form.disqualify.companies-house.found')->once()->andReturnNull();

        $data = $this->sut->addCompaniesHouseDisqualification(12, ['notes' => "Existing\nnote", 'id' => '7']);

        $this->assertSame('7', $data['id']);
        $this->assertSame('Y', $data['isDisqualified']);
        $this->assertSame('2025-10-21', $data['startDate']);
        $this->assertSame('132', $data['period']);
        $this->assertSame(
            "Existing\r\nnote\r\n\r\n"
            . 'Companies House disqualified officers register, checked ' . date('d/m/Y') . ".\r\n"
            . "Mr Jordan Lee SMITHSON, born 14/03/1985 (full date of birth matches).\r\n"
            . 'Disqualified 21/10/2025 to 20/10/2036.',
            $data['notes']
        );
    }

    public function testCheckingAgainDoesNotRepeatTheNotes(): void
    {
        $match = [
            'name' => 'Mr Jordan Lee SMITHSON',
            'birthDate' => '1985-03-14',
            'birthDateMatches' => true,
            'detailsAvailable' => true,
            'disqualifications' => [['startDate' => '2025-10-21', 'endDate' => '2036-10-20', 'periodMonths' => 132]],
        ];

        $this->expectCompaniesHouseResult(true, ['result' => [$match], 'more' => false], 2);
        $this->mockFlashMessengerHelper->shouldReceive('addCurrentWarningMessage')
            ->with('form.disqualify.companies-house.found')->twice()->andReturnNull();

        $first = $this->sut->addCompaniesHouseDisqualification(12, ['notes' => '']);
        $second = $this->sut->addCompaniesHouseDisqualification(12, ['notes' => $first['notes']]);

        $this->assertSame($first['notes'], $second['notes']);
    }

    public function testAMatchWithoutDetailsIsNotedAndLeavesTheDatesAlone(): void
    {
        $match = [
            'name' => 'Jordan Lee SMITHSON',
            'birthDate' => '1985-03-14',
            'birthDateMatches' => true,
            'detailsAvailable' => false,
            'disqualifications' => [],
        ];

        $this->expectCompaniesHouseResult(true, ['result' => [$match], 'more' => false]);
        $this->mockFlashMessengerHelper->shouldReceive('addCurrentWarningMessage')
            ->with('form.disqualify.companies-house.found-no-details')->once()->andReturnNull();

        $data = $this->sut->addCompaniesHouseDisqualification(12, ['notes' => '', 'isDisqualified' => 'N']);

        $this->assertSame('N', $data['isDisqualified']);
        $this->assertArrayNotHasKey('startDate', $data);
        $this->assertStringContainsString(
            'Companies House did not return the details of this disqualification.',
            $data['notes']
        );
    }

    public function testNotesAreCutToTheFieldLength(): void
    {
        $match = [
            'name' => 'Mr Jordan Lee SMITHSON',
            'birthDate' => '1985-03-14',
            'birthDateMatches' => true,
            'detailsAvailable' => true,
            'disqualifications' => [['startDate' => '2025-10-21', 'endDate' => '2036-10-20', 'periodMonths' => 132]],
        ];

        $this->expectCompaniesHouseResult(true, ['result' => [$match], 'more' => false]);
        $this->mockFlashMessengerHelper->expects('addCurrentWarningMessage')
            ->with('form.disqualify.companies-house.found')
            ->andReturnNull();

        $data = $this->sut->addCompaniesHouseDisqualification(12, ['notes' => str_repeat('a', 3990)]);

        $this->assertSame(4000, mb_strlen($data['notes']));
    }

    public function testCompaniesHouseNoMatchLeavesTheFormAlone(): void
    {
        $this->expectCompaniesHouseResult(true, ['result' => [], 'more' => false]);
        $this->mockFlashMessengerHelper->shouldReceive('addCurrentInfoMessage')
            ->with('form.disqualify.companies-house.none')->once()->andReturnNull();

        $this->assertSame(['notes' => 'x'], $this->sut->addCompaniesHouseDisqualification(12, ['notes' => 'x']));
    }

    public function testCompaniesHouseFailureLeavesTheFormAlone(): void
    {
        $this->expectCompaniesHouseResult(false, []);
        $this->mockFlashMessengerHelper->shouldReceive('addCurrentErrorMessage')
            ->with('form.disqualify.companies-house.unavailable')->once()->andReturnNull();

        $this->assertSame(['notes' => 'x'], $this->sut->addCompaniesHouseDisqualification(12, ['notes' => 'x']));
    }

    public function testCompaniesHouseExceptionLeavesTheFormAlone(): void
    {
        $this->sut->shouldAllowMockingMethod('handleQuery')->shouldReceive('handleQuery')->once()->andThrow(new \Common\Service\Cqrs\Exception('down'));
        $this->mockFlashMessengerHelper->shouldReceive('addCurrentErrorMessage')
            ->with('form.disqualify.companies-house.unavailable')->once()->andReturnNull();

        $this->assertSame(['notes' => 'x'], $this->sut->addCompaniesHouseDisqualification(12, ['notes' => 'x']));
    }

    private function expectCompaniesHouseResult(bool $isOk, array $result, int $times = 1): void
    {
        $response = m::mock(Response::class);
        $response->shouldReceive('isOk')->withNoArgs()->andReturn($isOk);
        $response->shouldReceive('getResult')->withNoArgs()->andReturn($result);

        $this->sut->shouldAllowMockingMethod('handleQuery')->shouldReceive('handleQuery')
            ->with(m::on(
                fn($query) => $query instanceof \Dvsa\Olcs\Transfer\Query\Person\CompaniesHouseDisqualifications
                    && $query->getId() === 12
            ))
            ->times($times)->andReturn($response);
    }

    public function testIndexActionNoParam(): void
    {
        $params = m::mock();
        $this->sut->shouldAllowMockingMethod('params')->shouldReceive('params')->withNoArgs()->twice()->andReturn($params);
        $params->shouldReceive('fromRoute')->with('person')->once()->andReturn(false);
        $params->shouldReceive('fromRoute')->with('organisation')->once()->andReturn(false);

        $this->expectException(\RuntimeException::class);

        $this->sut->indexAction();
    }

    public function testIndexActionPerson(): void
    {
        $data = [
            'personCdId' => 91,
            'id' => null,
        ];

        $params = m::mock();
        $this->sut->shouldAllowMockingMethod('params')->shouldReceive('params')->withNoArgs()->twice()->andReturn($params);
        $params->shouldReceive('fromRoute')->with('person')->once()->andReturn(12);
        $params->shouldReceive('fromRoute')->with('organisation')->once()->andReturn(false);

        $this->sut->shouldReceive('getPerson')->with(12)->once()->andReturn($data);

        $mockRequest = m::mock(Request::class);
        $mockRequest->shouldReceive('isPost')->with()->twice()->andReturn(false);

        $this->sut->shouldReceive('getRequest')->with()->once()->andReturn($mockRequest);

        $mockForm = m::mock(Form::class);
        $mockForm->shouldReceive('setData')->with($data)->once()->andReturnNull();

        $this->mockFormHelper->shouldReceive('createForm')->with('Disqualify')->once()->andReturn($mockForm);
        $this->mockFormHelper->shouldReceive('setFormActionFromRequest')->with($mockForm, $mockRequest)->once()
            ->andReturnNull();
        $this->mockFormHelper->shouldReceive('attachValidator')
            ->with($mockForm, 'isDisqualified', m::type(\Laminas\Validator\Identical::class))->once()->andReturnNull();

        $this->sut->shouldReceive('renderView')->once()->andReturn('RENDERED');

        $this->assertSame('RENDERED', $this->sut->indexAction());
    }

    public function testIndexActionPersonPost(): void
    {
        $data = [
            'id' => 120,
            'isDisqualified' => 'N',
        ];

        $postData = [
            'isDisqualified' => 'N',
        ];

        $params = m::mock();
        $this->sut->shouldAllowMockingMethod('params')->shouldReceive('params')->withNoArgs()->twice()->andReturn($params);
        $params->shouldReceive('fromRoute')->with('person')->once()->andReturn(12);
        $params->shouldReceive('fromRoute')->with('organisation')->once()->andReturn(false);

        $this->sut->shouldReceive('getPerson')->with(12)->once()->andReturn($data);

        $mockRequest = m::mock(Request::class);
        $mockRequest->shouldReceive('isPost')->with()->twice()->andReturn(true);
        $mockRequest->shouldReceive('getPost')->with()->once()->andReturn($postData);

        $this->sut->shouldReceive('getRequest')->with()->once()->andReturn($mockRequest);

        $mockForm = m::mock(Form::class);
        $mockForm->shouldReceive('setData')->with($postData)->once()->andReturnNull();
        $inputFilter = m::mock(InputFilterInterface::class);
        $mockForm->expects('getInputFilter')->withNoArgs()->andReturn($inputFilter);
        $get = m::mock(InputInterface::class);
        $inputFilter->expects('get')->with('startDate')->andReturn($get);
        $get->shouldReceive('setRequired')->with(false)->once()->andReturnNull();
        $mockForm->shouldReceive('isValid')->with()->once()->andReturn(true);
        $mockForm->shouldReceive('getData')->with()->once()->andReturn(['FORM_DATA']);

        $this->mockFormHelper->shouldReceive('createForm')->with('Disqualify')->once()->andReturn($mockForm);
        $this->mockFormHelper->shouldReceive('setFormActionFromRequest')->with($mockForm, $mockRequest)->once()
            ->andReturnNull();

        $this->sut->shouldReceive('saveDisqualification')->once()->with(
            ['FORM_DATA'],
            120,
            12,
            0
        )->andReturn(true);

        $this->sut->shouldReceive('closeAjax')->withNoArgs()->once()->andReturn('RESPONSE');

        $this->assertSame('RESPONSE', $this->sut->indexAction());
    }

    public function testIndexActionPersonPostValidationError(): void
    {
        $data = [
            'personCdId' => 91,
            'id' => 12,
            'isDisqualified' => 'N',
        ];

        $postData = [
            'isDisqualified' => 'N',
        ];

        $params = m::mock();
        $this->sut->shouldAllowMockingMethod('params')->shouldReceive('params')->withNoArgs()->twice()->andReturn($params);
        $params->shouldReceive('fromRoute')->with('person')->once()->andReturn(12);
        $params->shouldReceive('fromRoute')->with('organisation')->once()->andReturn(false);

        $this->sut->shouldReceive('getPerson')->with(12)->once()->andReturn($data);

        $mockRequest = m::mock(Request::class);
        $mockRequest->shouldReceive('isPost')->with()->twice()->andReturn(true);
        $mockRequest->shouldReceive('getPost')->with()->once()->andReturn($postData);

        $this->sut->shouldReceive('getRequest')->with()->once()->andReturn($mockRequest);

        $mockForm = m::mock(Form::class);
        $mockForm->shouldReceive('setData')->with($postData)->once()->andReturnNull();
        $inputFilter = m::mock(InputFilterInterface::class);
        $mockForm->expects('getInputFilter')->withNoArgs()->andReturn($inputFilter);
        $get = m::mock(InputInterface::class);
        $inputFilter->expects('get')->with('startDate')->andReturn($get);
        $get->shouldReceive('setRequired')->with(false)->once()->andReturnNull();
        $mockForm->shouldReceive('isValid')->with()->once()->andReturn(false);

        $this->mockFormHelper->shouldReceive('createForm')->with('Disqualify')->once()->andReturn($mockForm);
        $this->mockFormHelper->shouldReceive('setFormActionFromRequest')->with($mockForm, $mockRequest)->once()
            ->andReturnNull();

        $this->sut->shouldReceive('renderView')->once()->andReturn('RESPONSE');

        $this->assertSame('RESPONSE', $this->sut->indexAction());
    }

    public function testIndexActionOrganisation(): void
    {
        $data = [
            'id' => null,
        ];

        $params = m::mock();
        $this->sut->shouldAllowMockingMethod('params')->shouldReceive('params')->withNoArgs()->twice()->andReturn($params);
        $params->shouldReceive('fromRoute')->with('person')->once()->andReturn(false);
        $params->shouldReceive('fromRoute')->with('organisation')->once()->andReturn(191);

        $this->sut->shouldReceive('getOrganisation')->with(191)->once()->andReturn($data);

        $mockRequest = m::mock(Request::class);
        $mockRequest->shouldReceive('isPost')->with()->twice()->andReturn(false);

        $this->sut->shouldReceive('getRequest')->with()->once()->andReturn($mockRequest);

        $mockForm = m::mock(Form::class);
        $mockForm->shouldReceive('setData')->with($data)->once()->andReturnNull();

        $this->mockFormHelper->shouldReceive('createForm')->with('Disqualify')->once()->andReturn($mockForm);
        $this->mockFormHelper->shouldReceive('setFormActionFromRequest')->with($mockForm, $mockRequest)->once()
            ->andReturnNull();
        $this->mockFormHelper->shouldReceive('attachValidator')
            ->with($mockForm, 'isDisqualified', m::type(\Laminas\Validator\Identical::class))->once()->andReturnNull();

        $this->sut->shouldReceive('renderView')->once()->andReturn('RENDERED');

        $this->assertSame('RENDERED', $this->sut->indexAction());
    }

    public function testGetOrganisationWithDisqualification(): void
    {
        $organisation = [
            'name' => 'ACME Ltd',
            'disqualifications' => [
                [
                    'isDisqualified' => 'X',
                    'startDate' => '2015-08-12',
                    'period' => 134,
                    'notes' => 'NOTES',
                    'id' => 234,
                    'version' => 334,
                ]
            ]
        ];

        $mockResponse = m::mock(\Common\Service\Cqrs\Response::class);

        $this->sut->shouldAllowMockingMethod('handleQuery')->shouldReceive('handleQuery')->once()->andReturnUsing(
            function ($dto) use ($mockResponse) {
                $this->assertInstanceOf(\Dvsa\Olcs\Transfer\Query\Organisation\Organisation::class, $dto);
                $this->assertSame(512, $dto->getId());
                return $mockResponse;
            }
        );

        $mockResponse->shouldReceive('isOk')->with()->once()->andReturn(true);
        $mockResponse->shouldReceive('getResult')->with()->once()->andReturn($organisation);

        $this->assertSame(
            [
                'name' => 'ACME Ltd',
                'id' => 234,
                'isDisqualified' => 'X',
                'startDate' => '2015-08-12',
                'period' => 134,
                'notes' => 'NOTES',
                'version' => 334,
            ],
            $this->sut->getOrganisation(512)
        );
    }

    public function testGetOrganisationWithOutDisqualification(): void
    {
        $organisation = [
            'name' => 'ACME Ltd',
            'disqualifications' => [
            ]
        ];

        $mockResponse = m::mock(\Common\Service\Cqrs\Response::class);

        $this->sut->shouldAllowMockingMethod('handleQuery')->shouldReceive('handleQuery')->once()->andReturnUsing(
            function ($dto) use ($mockResponse) {
                $this->assertInstanceOf(\Dvsa\Olcs\Transfer\Query\Organisation\Organisation::class, $dto);
                $this->assertSame(512, $dto->getId());
                return $mockResponse;
            }
        );

        $mockResponse->shouldReceive('isOk')->with()->once()->andReturn(true);
        $mockResponse->shouldReceive('getResult')->with()->once()->andReturn($organisation);

        $this->assertSame(
            [
                'name' => 'ACME Ltd',
                'id' => null,
            ],
            $this->sut->getOrganisation(512)
        );
    }

    public function testGetOrganisationError(): void
    {
        $mockResponse = m::mock(\Common\Service\Cqrs\Response::class);

        $this->sut->shouldAllowMockingMethod('handleQuery')->shouldReceive('handleQuery')->once()->andReturnUsing(
            function ($dto) use ($mockResponse) {
                $this->assertInstanceOf(\Dvsa\Olcs\Transfer\Query\Organisation\Organisation::class, $dto);
                $this->assertSame(512, $dto->getId());
                return $mockResponse;
            }
        );

        $mockResponse->shouldReceive('isOk')->with()->once()->andReturn(false);

        $this->expectException(\RuntimeException::class);
        $this->sut->getOrganisation(512);
    }

    public function testGetPersonError(): void
    {
        $mockResponse = m::mock(\Common\Service\Cqrs\Response::class);

        $this->sut->shouldAllowMockingMethod('handleQuery')->shouldReceive('handleQuery')->once()->andReturnUsing(
            function ($dto) use ($mockResponse) {
                $this->assertSame(512, $dto->getId());
                return $mockResponse;
            }
        );

        $mockResponse->shouldReceive('isOk')->with()->once()->andReturn(false);

        $this->expectException(\RuntimeException::class);
        $this->sut->getPerson(512);
    }

    public function testGetPersonWithDisqualification(): void
    {
        $person = [
            'forename' => 'Bob',
            'familyName' => 'Smith',
            'disqualifications' => [
                [
                    'isDisqualified' => 'X',
                    'startDate' => '2015-08-12',
                    'period' => 134,
                    'notes' => 'NOTES',
                    'id' => 234,
                    'version' => 334,
                ]
            ]
        ];

        $mockResponse = m::mock(\Common\Service\Cqrs\Response::class);

        $this->sut->shouldAllowMockingMethod('handleQuery')->shouldReceive('handleQuery')->once()->andReturnUsing(
            function ($dto) use ($mockResponse) {
                $this->assertInstanceOf(\Dvsa\Olcs\Transfer\Query\Person\Person::class, $dto);
                $this->assertSame(512, $dto->getId());
                return $mockResponse;
            }
        );

        $mockResponse->shouldReceive('isOk')->with()->once()->andReturn(true);
        $mockResponse->shouldReceive('getResult')->with()->once()->andReturn($person);

        $this->assertSame(
            [
                'name' => 'Bob Smith',
                'id' => 234,
                'isDisqualified' => 'X',
                'startDate' => '2015-08-12',
                'period' => 134,
                'notes' => 'NOTES',
                'version' => 334,
            ],
            $this->sut->getPerson(512)
        );
    }

    public function testGetPersonWithOutDisqualification(): void
    {
        $person = [
            'forename' => 'Bob',
            'familyName' => 'Smith',
            'contactDetails' => [
                [
                    'id' => 34,
                    'disqualifications' => [
                    ]
                ]
            ]
        ];

        $mockResponse = m::mock(\Common\Service\Cqrs\Response::class);

        $this->sut->shouldAllowMockingMethod('handleQuery')->shouldReceive('handleQuery')->once()->andReturnUsing(
            function ($dto) use ($mockResponse) {
                $this->assertInstanceOf(\Dvsa\Olcs\Transfer\Query\Person\Person::class, $dto);
                $this->assertSame(512, $dto->getId());
                return $mockResponse;
            }
        );

        $mockResponse->shouldReceive('isOk')->with()->once()->andReturn(true);
        $mockResponse->shouldReceive('getResult')->with()->once()->andReturn($person);

        $this->assertSame(
            [
                'name' => 'Bob Smith',
                'id' => null,
            ],
            $this->sut->getPerson(512)
        );
    }

    public function testSaveDisqualificationCreateForPerson(): void
    {
        $formData = [
            'isDisqualified' => 'X',
            'period' => 23,
            'startDate' => '2015-08-12',
            'notes' => 'NOTES',
        ];

        $mockResponse = m::mock(\Common\Service\Cqrs\Response::class);

        $this->sut->shouldAllowMockingMethod('handleCommand')->shouldReceive('handleCommand')->once()->andReturnUsing(
            function ($dto) use ($mockResponse) {
                $this->assertInstanceOf(\Dvsa\Olcs\Transfer\Command\Disqualification\Create::class, $dto);
                $this->assertSame(
                    [
                        'organisation' => null,
                        'person' => 642,
                        'isDisqualified' => 'X',
                        'startDate' => '2015-08-12',
                        'period' => 23,
                        'notes' => 'NOTES',
                    ],
                    $dto->getArrayCopy()
                );
                return $mockResponse;
            }
        );

        $mockResponse->shouldReceive('isOk')->with()->once()->andReturn(true);

        $this->mockFlashMessengerHelper->shouldReceive('addSuccessMessage')
            ->with('The disqualification details have been changed')->once()->andReturnNull();

        $this->sut->saveDisqualification($formData, null, 642, null);
    }

    public function testSaveDisqualificationCreateForOrganisation(): void
    {
        $formData = [
            'isDisqualified' => 'X',
            'period' => 23,
            'startDate' => '2015-08-12',
            'notes' => 'NOTES',
        ];

        $mockResponse = m::mock(\Common\Service\Cqrs\Response::class);

        $this->sut->shouldAllowMockingMethod('handleCommand')->shouldReceive('handleCommand')->once()->andReturnUsing(
            function ($dto) use ($mockResponse) {
                $this->assertInstanceOf(\Dvsa\Olcs\Transfer\Command\Disqualification\Create::class, $dto);
                $this->assertSame(
                    [
                        'organisation' => 634,
                        'person' => null,
                        'isDisqualified' => 'X',
                        'startDate' => '2015-08-12',
                        'period' => 23,
                        'notes' => 'NOTES',
                    ],
                    $dto->getArrayCopy()
                );
                return $mockResponse;
            }
        );

        $mockResponse->shouldReceive('isOk')->with()->once()->andReturn(true);

        $this->mockFlashMessengerHelper->shouldReceive('addSuccessMessage')
            ->with('The disqualification details have been changed')->once()->andReturnNull();

        $this->sut->saveDisqualification($formData, null, null, 634);
    }

    public function testSaveDisqualificationUpdate(): void
    {
        $formData = [
            'isDisqualified' => 'X',
            'period' => 23,
            'startDate' => '2015-08-12',
            'notes' => 'NOTES',
            'version' => 435,
        ];

        $mockResponse = m::mock(\Common\Service\Cqrs\Response::class);

        $this->sut->shouldAllowMockingMethod('handleCommand')->shouldReceive('handleCommand')->once()->andReturnUsing(
            function ($dto) use ($mockResponse) {
                $this->assertInstanceOf(\Dvsa\Olcs\Transfer\Command\Disqualification\Update::class, $dto);
                $this->assertSame(
                    [
                        'id' => 12,
                        'version' => 435,
                        'isDisqualified' => 'X',
                        'startDate' => '2015-08-12',
                        'period' => 23,
                        'notes' => 'NOTES',
                    ],
                    $dto->getArrayCopy()
                );
                return $mockResponse;
            }
        );

        $mockResponse->shouldReceive('isOk')->with()->once()->andReturn(true);

        $this->mockFlashMessengerHelper->shouldReceive('addSuccessMessage')
            ->with('The disqualification details have been changed')->once()->andReturnNull();

        $this->sut->saveDisqualification($formData, 12, 642, null);
    }

    public function testSaveDisqualificationError(): void
    {
        $formData = [
            'isDisqualified' => 'X',
            'period' => 23,
            'startDate' => '2015-08-12',
            'notes' => 'NOTES',
            'version' => 435,
        ];

        $mockResponse = m::mock(\Common\Service\Cqrs\Response::class);

        $this->sut->shouldAllowMockingMethod('handleCommand')->shouldReceive('handleCommand')->once()->andReturn($mockResponse);

        $mockResponse->shouldReceive('isOk')->with()->once()->andReturn(false);

        $this->mockFlashMessengerHelper->shouldReceive('addErrorMessage')->with('unknown-error')->once()
            ->andReturnNull();

        $this->sut->saveDisqualification($formData, 12, 642, null);
    }

    public function testCloseAjaxOperator(): void
    {
        $params = m::mock();
        $this->sut->shouldAllowMockingMethod('params')->expects('params')->withNoArgs()->andReturn($params);
        $params->shouldReceive('fromRoute')->with('person')->once()->andReturn(null);

        $redirect = m::mock();
        $this->sut->shouldAllowMockingMethod('redirect')->expects('redirect')->withNoArgs()->andReturn($redirect);
        $redirect->shouldReceive('toRouteAjax')->with('operator', [], [], true)->once()
            ->andReturn('RESPONSE');

        $this->assertSame('RESPONSE', $this->sut->closeAjax());
    }

    public function testCloseAjaxPersonOperator(): void
    {
        $params = m::mock();
        $this->sut->shouldAllowMockingMethod('params')->shouldReceive('params')->withNoArgs()->twice()->andReturn($params);
        $params->shouldReceive('fromRoute')->with('person')->once()->andReturn(12);
        $params->shouldReceive('fromRoute')->with('organisation')->once()->andReturn(912);

        $redirect = m::mock();
        $this->sut->shouldAllowMockingMethod('redirect')->expects('redirect')->withNoArgs()->andReturn($redirect);
        $redirect->shouldReceive('toRouteAjax')->with('operator/people', [], [], true)->once()
            ->andReturn('RESPONSE');

        $this->assertSame('RESPONSE', $this->sut->closeAjax());
    }

    public function testCloseAjaxPersonLicence(): void
    {
        $params = m::mock();
        $this->sut->shouldAllowMockingMethod('params')->shouldReceive('params')->withNoArgs()->times(3)->andReturn($params);
        $params->shouldReceive('fromRoute')->with('person')->once()->andReturn(12);
        $params->shouldReceive('fromRoute')->with('organisation')->once()->andReturn(false);
        $params->shouldReceive('fromRoute')->with('licence')->once()->andReturn(912);

        $redirect = m::mock();
        $this->sut->shouldAllowMockingMethod('redirect')->expects('redirect')->withNoArgs()->andReturn($redirect);
        $redirect->shouldReceive('toRouteAjax')->with('lva-licence/people', [], [], true)->once()
            ->andReturn('RESPONSE');

        $this->assertSame('RESPONSE', $this->sut->closeAjax());
    }

    public function testCloseAjaxPersonApplication(): void
    {
        $params = m::mock();
        $this->sut->shouldAllowMockingMethod('params')->shouldReceive('params')->withNoArgs()->times(4)->andReturn($params);
        $params->shouldReceive('fromRoute')->with('person')->once()->andReturn(12);
        $params->shouldReceive('fromRoute')->with('organisation')->once()->andReturn(false);
        $params->shouldReceive('fromRoute')->with('licence')->once()->andReturn(false);
        $params->shouldReceive('fromRoute')->with('application')->once()->andReturn(912);

        $redirect = m::mock();
        $this->sut->shouldAllowMockingMethod('redirect')->expects('redirect')->withNoArgs()->andReturn($redirect);
        $redirect->shouldReceive('toRouteAjax')->with('lva-application/people', [], [], true)->once()
            ->andReturn('RESPONSE');

        $this->assertSame('RESPONSE', $this->sut->closeAjax());
    }

    public function testCloseAjaxPersonVariation(): void
    {
        $params = m::mock();
        $this->sut->shouldAllowMockingMethod('params')->shouldReceive('params')->withNoArgs()->times(6)->andReturn($params);
        $params->shouldReceive('fromRoute')->with('person')->once()->andReturn(12);
        $params->shouldReceive('fromRoute')->with('organisation')->once()->andReturn(false);
        $params->shouldReceive('fromRoute')->with('licence')->once()->andReturn(false);
        $params->shouldReceive('fromRoute')->with('application')->once()->andReturn(false);
        $params->shouldReceive('fromRoute')->with('variation')->twice()->andReturn(912);

        $redirect = m::mock();
        $this->sut->shouldAllowMockingMethod('redirect')->expects('redirect')->withNoArgs()->andReturn($redirect);
        $redirect->shouldReceive('toRouteAjax')->with('lva-variation/people', ['application' => 912])->once()
            ->andReturn('RESPONSE');

        $this->assertSame('RESPONSE', $this->sut->closeAjax());
    }

    public function testCloseAjaxError(): void
    {
        $params = m::mock();
        $this->sut->shouldAllowMockingMethod('params')->shouldReceive('params')->withNoArgs()->times(5)->andReturn($params);
        $params->shouldReceive('fromRoute')->with('person')->once()->andReturn(12);
        $params->shouldReceive('fromRoute')->with('organisation')->once()->andReturn(false);
        $params->shouldReceive('fromRoute')->with('licence')->once()->andReturn(false);
        $params->shouldReceive('fromRoute')->with('application')->once()->andReturn(false);
        $params->shouldReceive('fromRoute')->with('variation')->once()->andReturn(false);

        $this->expectException(\RuntimeException::class);

        $this->sut->closeAjax();
    }
}
