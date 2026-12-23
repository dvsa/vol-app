<?php

declare(strict_types=1);

namespace CommonTest\Common\Controller\Lva;

use Common\Controller\Interfaces\ToggleAwareInterface;
use Common\Controller\Lva\AbstractController;
use Common\Controller\Lva\AbstractPeopleController;
use Common\Controller\Lva\Adapters\AbstractPeopleAdapter;
use Common\Controller\Plugin\Redirect;
use Common\FormService\FormServiceManager;
use Common\Form\Elements\Types\Table;
use Common\FormService\Form\Lva\People\AbstractPeople;
use Common\RefData;
use Common\Service\Cqrs\Exception as CqrsException;
use Common\Service\Cqrs\Response;
use Common\Service\Helper\FlashMessengerHelperService;
use Common\Service\Helper\FormHelperService;
use Common\Service\Helper\GuidanceHelperService;
use Common\Service\Lva\VariationLvaService;
use Common\Service\Script\ScriptFactory;
use Common\Service\Table\TableBuilder;
use Dvsa\Olcs\Transfer\Command\Application\CreatePeople;
use Dvsa\Olcs\Transfer\Command\Application\UpdateCompletion;
use Dvsa\Olcs\Transfer\Command\Application\UpdatePeopleCompaniesHouseDetails;
use Dvsa\Olcs\Transfer\Query\Application\CompaniesHouseOfficers;
use Dvsa\Olcs\Transfer\Query\Application\CompaniesHousePeopleComparison;
use Dvsa\Olcs\Utils\Translation\NiTextTranslation;
use Laminas\Form\Element;
use Laminas\Form\Fieldset;
use Laminas\Form\Form;
use Laminas\Http\Request;
use Laminas\Mvc\Controller\Plugin\Params;
use Laminas\Mvc\Controller\Plugin\Url;
use Laminas\Stdlib\Parameters;
use LmcRbacMvc\Service\AuthorizationService;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;

#[\PHPUnit\Framework\Attributes\CoversClass(AbstractPeopleController::class)]
final class AbstractPeopleControllerTest extends MockeryTestCase
{
    private const string APPLICATION_ID = '7';
    private const string OFFICER_ID = 'aB1_cD2-e';
    private const array ORGANISATION = [
        'companyOrLlpNo' => '12345678',
        'type' => ['id' => RefData::ORG_TYPE_REGISTERED_COMPANY],
    ];
    private const array OFFICER = [
        'title' => 'title_mr',
        'forename' => 'Jordan Lee',
        'familyName' => 'SMITHSON',
        'otherName' => 'Jo SMYTH',
        'birthMonth' => 3,
        'birthYear' => 1985,
    ];
    private const array OFFICER_FORM_DATA = [
        'title' => 'title_mr',
        'forename' => 'Jordan Lee',
        'familyName' => 'SMITHSON',
        'otherName' => 'Jo SMYTH',
        'birthDate' => ['day' => null, 'month' => '03', 'year' => 1985],
    ];

    private AbstractPeopleController&m\MockInterface $sut;

    private AbstractPeopleAdapter&m\MockInterface $adapter;

    private FlashMessengerHelperService&m\MockInterface $flashMessenger;

    private FormHelperService&m\MockInterface $formHelper;

    private FormServiceManager&m\MockInterface $formServiceManager;

    private GuidanceHelperService&m\MockInterface $guidance;

    private Parameters $query;

    #[\Override]
    public function setUp(): void
    {
        $this->adapter = m::mock(AbstractPeopleAdapter::class);
        $this->flashMessenger = m::mock(FlashMessengerHelperService::class);
        $this->formHelper = m::mock(FormHelperService::class);
        $this->formServiceManager = m::mock(FormServiceManager::class);
        $this->guidance = m::mock(GuidanceHelperService::class);
        $this->query = new Parameters(['officer' => self::OFFICER_ID, 'other' => 'kept']);

        $this->sut = m::mock(
            AbstractPeopleController::class,
            [
                m::mock(NiTextTranslation::class),
                m::mock(AuthorizationService::class),
                $this->formHelper,
                $this->formServiceManager,
                m::mock(ScriptFactory::class)->shouldIgnoreMissing(),
                m::mock(VariationLvaService::class),
                $this->guidance,
                $this->adapter,
                $this->flashMessenger,
            ]
        )->makePartial()->shouldAllowMockingProtectedMethods();
        // Plugins are reached through __call(), and completeSection() comes from each LVA's trait
        foreach (['completeSection', 'handleCommand', 'handleQuery', 'params', 'redirect', 'render', 'url'] as $method) {
            $this->sut->shouldAllowMockingMethod($method);
        }

        $this->setLva('application');
        $this->sut->shouldReceive('getIdentifier')->withNoArgs()->andReturn(self::APPLICATION_ID);
    }

    /**
     * The sites cache a toggle's state for ten minutes. Gating these actions on it left the Import button
     * leading to "not found" until the cache expired, so they follow the API's answer instead
     */
    public function testImportAndCompareAreNotGatedOnTheCachedToggleState(): void
    {
        $this->assertNotInstanceOf(ToggleAwareInterface::class, $this->sut);
    }

    public function testImportActionListsOfficers(): void
    {
        $this->expectApplication();
        $this->adapter->expects('loadPeopleData')->with('application', self::APPLICATION_ID)->andReturn(false);

        $withId = ['officerId' => self::OFFICER_ID, 'name' => 'SMITHSON, Jordan', 'isCorporate' => false];
        $withoutId = ['officerId' => null, 'name' => 'SMITH, John', 'isCorporate' => false];
        $corporate = ['name' => 'HOLDINGS LIMITED', 'role' => 'corporate-director', 'isCorporate' => true];

        $this->sut->expects('handleQuery')->with(m::on($this->isOfficersQuery(null)))
            ->andReturn($this->response(['result' => [$withId, $withoutId, $corporate]]));

        $url = m::mock(Url::class);
        $url->expects('fromRoute')
            ->with(
                'lva-application/people/action',
                ['action' => 'add'],
                ['query' => ['officer' => self::OFFICER_ID]],
                true
            )
            ->andReturn('/add-url');
        $url->expects('fromRoute')->with('lva-application/people', [], [], true)->andReturn('/people-url');
        $this->sut->expects('url')->withNoArgs()->twice()->andReturn($url);

        $table = m::mock(TableBuilder::class);
        $this->adapter->expects('createImportTable')
            ->with(
                [
                    $withId + ['addUrl' => '/add-url'],
                    $withoutId + ['addUrl' => null],
                    $corporate + ['addUrl' => null],
                ]
            )
            ->andReturn($table);

        $this->sut->expects('render')
            ->with(
                'import_people',
                null,
                ['sectionText' => 'lva-people-import.intro', 'table' => $table, 'returnUrl' => '/people-url']
            )
            ->andReturn('RENDERED');

        $this->assertSame('RENDERED', $this->sut->importAction());
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpQueryFailures')]
    public function testImportActionFallsBackToThePeoplePageWhenTheListCannotBeRead(mixed $outcome): void
    {
        $this->expectApplication();
        $this->adapter->expects('loadPeopleData')->with('application', '7')->andReturn(false);
        $this->expectQueryOutcome($this->isOfficersQuery(null), $outcome);

        $this->flashMessenger->expects('addErrorMessage')->with('lva-people-import.unavailable')->andReturnNull();
        $redirect = m::mock(Redirect::class);
        $redirect->expects('toRoute')->with('lva-application/people', [], [], true)
            ->andReturn('REDIRECT');
        $this->sut->expects('redirect')->withNoArgs()->andReturn($redirect);

        $this->assertSame('REDIRECT', $this->sut->importAction());
    }

    public static function dpQueryFailures(): array
    {
        return [
            'the api answers with an error' => [new CqrsException('500')],
            'the api refuses the query' => [false],
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpImportNotAllowed')]
    public function testImportActionIsRefusedWhenNotAllowed(string $lva, bool $apiAllows, bool $canModify): void
    {
        $this->setLva($lva);
        $this->expectApplication(['canImportFromCompaniesHouse' => $apiAllows], $canModify);
        $this->adapter->expects('loadPeopleData')->andReturn(false);
        $this->sut->shouldReceive('handleQuery')->never();

        $this->sut->shouldReceive('addErrorMessage')->once()->with('cannot-perform-action')->andReturnNull();
        $redirect = m::mock(Redirect::class);
        $redirect->expects('toRouteAjax')->with('lva-' . $lva . '/people', ['application' => self::APPLICATION_ID])
            ->andReturn('REDIRECT');
        $this->sut->expects('getIdentifierIndex')->withNoArgs()->andReturn('application');
        $this->sut->expects('redirect')->withNoArgs()->andReturn($redirect);

        $this->assertSame('REDIRECT', $this->sut->importAction());
    }

    public static function dpImportNotAllowed(): array
    {
        return [
            'variation' => ['variation', true, true],
            'licence' => ['licence', true, true],
            'the api says no' => ['application', false, true],
            'cannot modify' => ['application', true, false],
        ];
    }

    public function testAddActionIsPrefilledAndLockedFromTheChosenOfficer(): void
    {
        $this->expectApplication();
        $this->expectPersonRequest(isPost: false, officer: self::OFFICER_ID);
        $this->expectOfficerLookup(self::OFFICER);

        [$form, $actions] = $this->personForm();
        $this->formHelper->expects('lockPersonFromCompaniesHouse')->with($form, true, true)->andReturnNull();
        $actions->expects('remove')->with('addAnother')->andReturnNull();
        $this->guidance->expects('append')->with('lva-people-import.locked.add')->andReturnNull();
        $form->expects('setData')->with(['data' => self::OFFICER_FORM_DATA])->andReturnNull();
        $this->sut->expects('render')->with('add_people', $form)->andReturn('RENDERED');

        $this->assertSame('RENDERED', $this->sut->addAction());
    }

    public function testAddActionLeavesFreeWhatCompaniesHouseDoesNotHold(): void
    {
        $this->expectApplication();
        $this->expectPersonRequest(isPost: false, officer: self::OFFICER_ID);
        $this->expectOfficerLookup(['title' => null, 'birthMonth' => null, 'birthYear' => null] + self::OFFICER);

        [$form, $actions] = $this->personForm();
        $this->formHelper->expects('lockPersonFromCompaniesHouse')->with($form, false, false)->andReturnNull();
        $actions->expects('remove')->with('addAnother')->andReturnNull();
        $this->guidance->expects('append')->with('lva-people-import.locked.add')->andReturnNull();
        $form->expects('setData')->with(
            [
                'data' => [
                    'title' => null,
                    'birthDate' => ['day' => null, 'month' => null, 'year' => null],
                ] + self::OFFICER_FORM_DATA,
            ]
        )->andReturnNull();
        $this->sut->expects('render')->andReturn('RENDERED');

        $this->assertSame('RENDERED', $this->sut->addAction());
    }

    public function testAddFromCompaniesHouseKeepsOnlyTheDayOfBirthFromTheRequest(): void
    {
        $this->expectApplication();
        $this->expectPersonRequest(
            isPost: true,
            officer: self::OFFICER_ID,
            post: [
                'data' => [
                    'title' => 'title_dr',
                    'forename' => 'Changed',
                    'familyName' => 'Name',
                    'otherName' => '',
                    'birthDate' => ['day' => '14', 'month' => '12', 'year' => '1999'],
                ],
            ]
        );
        $this->expectOfficerLookup(self::OFFICER);

        $locked = ['birthDate' => ['day' => '14', 'month' => '03', 'year' => 1985]] + self::OFFICER_FORM_DATA;
        $saved = ['birthDate' => '1985-03-14'] + self::OFFICER_FORM_DATA;

        [$form, $actions] = $this->personForm();
        $actions->expects('remove')->with('addAnother')->andReturnNull();
        $this->formHelper->expects('lockPersonFromCompaniesHouse')->with($form, true, true)->andReturnNull();
        $this->guidance->expects('append')->with('lva-people-import.locked.add')->andReturnNull();
        $form->expects('setData')->with(['data' => $locked])->andReturnNull();
        $form->expects('isValid')->withNoArgs()->andReturnTrue();
        $form->expects('getData')->withNoArgs()->andReturn(['data' => $saved]);

        $this->adapter->shouldReceive('create')->never();
        $this->sut->expects('handleCommand')
            ->with(
                m::on(
                    static fn($command) => $command instanceof CreatePeople
                        && $command->getId() === self::APPLICATION_ID
                        && $command->getCompaniesHouseOfficer() === self::OFFICER_ID
                        && $command->getBirthDate() === '1985-03-14'
                        && $command->getFamilyName() === 'SMITHSON'
                )
            )
            ->andReturn($this->response(['id' => ['person' => 102]]));
        $this->sut->expects('postSaveCommands')->withNoArgs()->andReturnNull();
        $this->flashMessenger->expects('addSuccessMessage')->with('section.add.people')->andReturnNull();
        $redirect = m::mock(Redirect::class);
        $redirect->expects('toRoute')
            ->with('lva-application/people/action', ['action' => 'import'], [], true)->andReturn('REDIRECT');
        $this->sut->expects('redirect')->withNoArgs()->andReturn($redirect);

        $this->assertSame('REDIRECT', $this->sut->addAction());
    }

    public function testAddFromCompaniesHouseGoesBackToTheListWhenTheApiRefuses(): void
    {
        $this->expectApplication();
        $this->expectPersonRequest(isPost: true, officer: self::OFFICER_ID, post: ['data' => []]);
        $this->expectOfficerLookup(self::OFFICER);

        [$form, $actions] = $this->personForm();
        $actions->expects('remove')->with('addAnother')->andReturnNull();
        $this->formHelper->expects('lockPersonFromCompaniesHouse')->andReturnNull();
        $this->guidance->expects('append')->with('lva-people-import.locked.add')->andReturnNull();
        $form->expects('setData')->andReturnNull();
        $form->expects('isValid')->withNoArgs()->andReturnTrue();
        $form->expects('getData')->withNoArgs()->andReturn(['data' => ['birthDate' => '1985-03-14']]);

        $this->sut->expects('handleCommand')->with(m::type(CreatePeople::class))->andReturn($this->response([], false));
        $this->sut->shouldReceive('postSaveCommands')->never();
        $this->flashMessenger->expects('addErrorMessage')->with('lva-people-import.save-failed')->andReturnNull();
        $redirect = m::mock(Redirect::class);
        $redirect->expects('toRoute')
            ->with('lva-application/people/action', ['action' => 'import'], [], true)->andReturn('REDIRECT');
        $this->sut->expects('redirect')->withNoArgs()->andReturn($redirect);

        $this->assertSame('REDIRECT', $this->sut->addAction());
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpOfficerCannotBeRead')]
    public function testAddGoesBackToTheListWhenTheOfficerCannotBeRead(bool $isPost, mixed $outcome): void
    {
        $this->expectApplication();
        $this->adapter->expects('loadPeopleData')->with('application', '7')->andReturn(false);
        $request = m::mock(Request::class);
        $this->sut->expects('getRequest')->withNoArgs()->andReturn($request);
        $this->expectOfficerInQuery(self::OFFICER_ID);
        $this->expectQueryOutcome($this->isOfficersQuery(self::OFFICER_ID), $outcome);

        $this->formHelper->shouldReceive('createFormWithRequest')->never();
        $this->adapter->shouldReceive('create')->never();
        $this->sut->shouldReceive('handleCommand')->never();
        $this->flashMessenger->expects('addErrorMessage')->with('lva-people-import.save-failed')->andReturnNull();
        $redirect = m::mock(Redirect::class);
        $redirect->expects('toRoute')
            ->with('lva-application/people/action', ['action' => 'import'], [], true)->andReturn('REDIRECT');
        $this->sut->expects('redirect')->withNoArgs()->andReturn($redirect);

        $this->assertSame('REDIRECT', $this->sut->addAction());
    }

    public static function dpOfficerCannotBeRead(): array
    {
        return [
            'opening the form, api error' => [false, new CqrsException('500')],
            'opening the form, officer no longer listed' => [false, ['result' => []]],
            'saving the form, api error' => [true, new CqrsException('500')],
            'saving the form, query refused' => [true, false],
            'saving the form, officer no longer listed' => [true, ['result' => []]],
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpNoOfficer')]
    public function testAnOrdinaryAddMakesNoLookup(mixed $officer): void
    {
        $this->expectApplication();
        $this->expectPersonRequest(isPost: false, officer: $officer);
        $this->sut->shouldReceive('handleQuery')->never();

        [$form] = $this->personForm();
        $this->formHelper->shouldReceive('lockPersonFromCompaniesHouse')->never();
        $form->expects('setData')->with([])->andReturnNull();
        $this->sut->expects('render')->with('add_people', $form)->andReturn('RENDERED');

        $this->assertSame('RENDERED', $this->sut->addAction());
    }

    public static function dpNoOfficer(): array
    {
        return [
            'none' => [null],
            'path characters' => ['../officers/x'],
            'array' => [['x']],
        ];
    }

    public function testAnOfficerInTheAddressIsIgnoredWhenTheImportIsNotAllowed(): void
    {
        $this->expectApplication(['canImportFromCompaniesHouse' => false]);
        $this->expectPersonRequest(isPost: false, officer: self::OFFICER_ID);
        $this->sut->shouldReceive('handleQuery')->never();

        [$form] = $this->personForm();
        $form->expects('setData')->with([])->andReturnNull();
        $this->sut->expects('render')->andReturn('RENDERED');

        $this->assertSame('RENDERED', $this->sut->addAction());
    }

    public function testAnOrdinaryAddStillSavesThroughTheAdapter(): void
    {
        $post = ['data' => ['forename' => 'Sian', 'familyName' => 'Jones']];

        $this->expectApplication();
        $this->expectPersonRequest(isPost: true, officer: null, post: $post);

        [$form] = $this->personForm();
        $form->expects('setData')->with($post)->andReturnNull();
        $form->expects('isValid')->withNoArgs()->andReturnTrue();
        $form->expects('getData')->withNoArgs()->andReturn($post);

        $this->adapter->expects('create')->with(['forename' => 'Sian', 'familyName' => 'Jones'])->andReturnNull();
        $this->sut->expects('postSaveCommands')->withNoArgs()->andReturnNull();
        $this->sut->expects('handlePostSave')->with(null, false)->andReturn('SAVED');

        $this->assertSame('SAVED', $this->sut->addAction());
    }

    public function testEditingACompaniesHousePersonLocksEverythingButTheDay(): void
    {
        $person = $this->companiesHousePerson(['title' => null]);

        $this->expectPersonRequest(isPost: false, officer: null, editing: $person);

        [$form, $actions] = $this->personForm();
        $actions->expects('remove')->with('addAnother')->andReturnNull();
        $this->formHelper->expects('lockPersonFromCompaniesHouse')->with($form, true, true)->andReturnNull();
        $this->guidance->expects('append')->with('lva-people-import.locked.edit')->andReturnNull();
        $form->expects('setData')->with(['data' => ['position' => null] + $person])->andReturnNull();
        $this->sut->expects('render')->with('edit_people', $form)->andReturn('RENDERED');

        $this->assertSame('RENDERED', $this->sut->editAction());
    }

    public function testEditingACompaniesHousePersonKeepsOnlyTheDayOfBirthFromTheRequest(): void
    {
        $this->expectPersonRequest(
            isPost: true,
            officer: null,
            post: [
                'data' => [
                    'id' => '102',
                    'version' => '1',
                    'forename' => 'Changed',
                    'familyName' => 'Name',
                    'birthDate' => ['day' => '20', 'month' => '11', 'year' => '2001'],
                ],
            ],
            editing: $this->companiesHousePerson()
        );

        $locked = [
            'id' => '102',
            'version' => '1',
            'forename' => 'Jordan Lee',
            'familyName' => 'SMITHSON',
            'birthDate' => ['day' => '20', 'month' => '03', 'year' => '1985'],
            'title' => 'title_mr',
            'otherName' => 'Jo SMYTH',
        ];
        $saved = ['birthDate' => '1985-03-20'] + $locked;

        [$form, $actions] = $this->personForm();
        $actions->expects('remove')->with('addAnother')->andReturnNull();
        $this->formHelper->expects('lockPersonFromCompaniesHouse')->with($form, true, true)->andReturnNull();
        $this->guidance->expects('append')->with('lva-people-import.locked.edit')->andReturnNull();
        $form->expects('setData')->with(['data' => $locked])->andReturnNull();
        $form->expects('isValid')->withNoArgs()->andReturnTrue();
        $form->expects('getData')->withNoArgs()->andReturn(['data' => $saved]);

        $this->adapter->expects('update')->with($saved)->andReturnNull();
        $this->sut->expects('postSaveCommands')->withNoArgs()->andReturnNull();
        $this->sut->expects('handlePostSave')->with(null, false)->andReturn('SAVED');

        $this->assertSame('SAVED', $this->sut->editAction());
    }

    public function testEditingAnOrdinaryPersonIsNotLocked(): void
    {
        $person = ['id' => 5, 'forename' => 'Sian', 'familyName' => 'Jones', 'companiesHouseOfficerId' => null];

        $this->expectPersonRequest(isPost: false, officer: null, editing: $person);

        [$form, $actions] = $this->personForm();
        $actions->expects('remove')->with('addAnother')->andReturnNull();
        $this->formHelper->shouldReceive('lockPersonFromCompaniesHouse')->never();
        $form->expects('setData')->with(['data' => ['position' => null] + $person])->andReturnNull();
        $this->sut->expects('render')->andReturn('RENDERED');

        $this->assertSame('RENDERED', $this->sut->editAction());
    }

    public function testIndexOffersTheImportAndShowsTheSavedExplanation(): void
    {
        $this->expectApplication(['peopleCompaniesHouseDetails' => 'One director has resigned']);
        [$form, $table, $details] = $this->expectPeopleIndex(isPost: false);

        $table->expects('removeColumn')->with('companiesHouse')->andReturnNull();
        $table->expects('addAction')->with(
            'import',
            ['label' => 'lva-people-import.action', 'class' => 'govuk-button govuk-button--secondary']
        )->andReturnNull();
        $table->expects('setSetting')->with('collapseAt', 2)->andReturnNull();
        $details->expects('setValue')->with('One director has resigned')->andReturnNull();
        $this->formHelper->shouldReceive('remove')->never();

        $this->sut->expects('render')
            ->with('people', $form, ['title' => 'selfserve-app-subSection-your-business-people-tableHeaderDirectors'])
            ->andReturn('RENDERED');

        $this->assertSame('RENDERED', $this->sut->indexAction());
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpNothingFromCompaniesHouse')]
    public function testIndexIsAsBeforeWhenTheImportIsNotAvailable(string $lva, bool $apiAllows, bool $canModify): void
    {
        $this->setLva($lva);
        $this->expectApplication(['canImportFromCompaniesHouse' => $apiAllows], $canModify);
        [$form, $table] = $this->expectPeopleIndex(isPost: false, canModify: $canModify);

        $table->expects('removeColumn')->with('companiesHouse')->andReturnNull();
        $table->shouldReceive('addAction', 'setSetting', 'getSetting')->never();
        $this->formHelper->expects('remove')->with($form, 'companiesHouse')->andReturnNull();
        $this->sut->shouldReceive('handleQuery')->never();

        $this->sut->expects('render')->andReturn('RENDERED');

        $this->assertSame('RENDERED', $this->sut->indexAction());
    }

    public static function dpNothingFromCompaniesHouse(): array
    {
        return [
            'the api says no (toggle off, not a company, variation)' => ['application', false, true],
            'variation' => ['variation', true, true],
            'licence' => ['licence', true, true],
            'cannot modify' => ['application', true, false],
        ];
    }

    public function testIndexSavesAChangedExplanationBeforeHandlingATableAction(): void
    {
        $this->expectApplication(['peopleCompaniesHouseDetails' => 'One director has resigned']);
        [$form, $table, $details] = $this->expectPeopleIndex(
            isPost: true,
            post: ['table' => ['action' => 'import'], 'companiesHouse' => ['details' => 'Two directors have resigned']]
        );
        $table->shouldReceive('addAction', 'setSetting', 'removeColumn');
        $details->expects('setValue')->with('One director has resigned')->andReturnNull();
        $form->expects('isValid')->withNoArgs()->andReturnTrue();
        $form->expects('getData')
            ->withNoArgs()->andReturn(['companiesHouse' => ['details' => 'Two directors have resigned']]);

        $this->sut->expects('handleCommand')
            ->with(
                m::on(
                    static fn($command) => $command instanceof UpdatePeopleCompaniesHouseDetails
                        && $command->getId() === self::APPLICATION_ID
                        && $command->getDetails() === 'Two directors have resigned'
                )
            )
            ->andReturn($this->response([]))
            ->globally()->ordered();
        $this->sut->expects('getCrudAction')->with([['action' => 'import']])->andReturn(['action' => 'import']);
        $this->sut->expects('handleCrudAction')->with(['action' => 'import'], ['add', 'import'])
            ->andReturn('CRUD')
            ->globally()->ordered();

        $this->assertSame('CRUD', $this->sut->indexAction());
        $this->assertSame(['other' => 'kept'], $this->query->toArray());
    }

    public function testIndexStaysOnThePageWhenTheExplanationCannotBeSaved(): void
    {
        $this->expectApplication();
        [$form, $table, $details] = $this->expectPeopleIndex(
            isPost: true,
            post: ['table' => ['action' => 'add'], 'companiesHouse' => ['details' => 'One director has resigned']]
        );
        $table->shouldReceive('addAction', 'setSetting', 'removeColumn');
        $details->expects('setValue')->with(null)->andReturnNull();
        $form->expects('isValid')->withNoArgs()->andReturnTrue();
        $form->expects('getData')
            ->withNoArgs()->andReturn(['companiesHouse' => ['details' => 'One director has resigned']]);

        $this->sut->expects('handleCommand')->with(m::type(UpdatePeopleCompaniesHouseDetails::class))
            ->andReturn($this->response([], false));
        $this->flashMessenger->expects('addCurrentUnknownError')->withNoArgs()->andReturnNull();
        $this->sut->shouldReceive('getCrudAction', 'handleCrudAction', 'completeSection')->never();
        $this->sut->expects('render')->andReturn('RENDERED');

        $this->assertSame('RENDERED', $this->sut->indexAction());
    }

    public function testIndexDoesNotSaveAnUnchangedExplanation(): void
    {
        $this->expectApplication(['peopleCompaniesHouseDetails' => 'One director has resigned']);
        [$form, $table, $details] = $this->expectPeopleIndex(
            isPost: true,
            post: ['table' => [], 'companiesHouse' => ['details' => 'One director has resigned']]
        );
        $table->shouldReceive('addAction', 'setSetting', 'removeColumn');
        $details->expects('setValue')->with('One director has resigned')->andReturnNull();
        $form->expects('isValid')->withNoArgs()->andReturnTrue();
        $form->expects('getData')
            ->withNoArgs()->andReturn(['companiesHouse' => ['details' => 'One director has resigned']]);

        $this->sut->shouldReceive('handleCommand')->with(m::type(UpdatePeopleCompaniesHouseDetails::class))->never();
        $this->sut->expects('getCrudAction')->with([[]])->andReturnNull();
        $this->sut->expects('handleCommand')->with(m::type(UpdateCompletion::class))->andReturnNull();
        $this->sut->expects('completeSection')->with('people')->andReturn('COMPLETE');

        $this->assertSame('COMPLETE', $this->sut->indexAction());
    }

    public function testIndexRequiresAnExplanationWhenTheApiSaysOneIsNeeded(): void
    {
        $this->expectApplication(['companiesHouseExplanationRequired' => true]);
        [$form, $table, $details] = $this->expectPeopleIndex(
            isPost: true,
            post: ['table' => [], 'companiesHouse' => ['details' => '']]
        );
        $table->shouldReceive('addAction', 'setSetting', 'removeColumn');
        $details->expects('setValue')->with(null)->andReturnNull();
        $form->expects('isValid')->withNoArgs()->andReturnTrue();
        $form->expects('getData')->withNoArgs()->andReturn(['companiesHouse' => ['details' => '']]);
        $this->sut->expects('getCrudAction')->with([[]])->andReturnNull();

        $this->sut->expects('handleCommand')->with(m::type(UpdateCompletion::class))->globally()->ordered()
            ->andReturnNull();
        $details->expects('setMessages')->with(['lva-people-companies-house.details.required'])
            ->globally()->ordered()->andReturnNull();
        $this->sut->shouldReceive('completeSection')->never();
        $this->sut->expects('render')->andReturn('RENDERED');

        $this->assertSame('RENDERED', $this->sut->indexAction());
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpNoExplanationNeeded')]
    public function testIndexContinuesWhenNoExplanationIsNeeded(bool $required, string $details): void
    {
        $this->expectApplication(['companiesHouseExplanationRequired' => $required]);
        [$form, $table, $element] = $this->expectPeopleIndex(
            isPost: true,
            post: ['table' => [], 'companiesHouse' => ['details' => $details]]
        );
        $table->shouldReceive('addAction', 'setSetting', 'removeColumn');
        $element->expects('setValue')->with(null)->andReturnNull();
        $form->expects('isValid')->withNoArgs()->andReturnTrue();
        $form->expects('getData')->withNoArgs()->andReturn(['companiesHouse' => ['details' => $details]]);
        $this->sut->shouldReceive('handleCommand')->andReturn($this->response([]));
        $this->sut->expects('getCrudAction')->with([[]])->andReturnNull();
        $element->shouldReceive('setMessages')->never();
        $this->sut->expects('completeSection')->with('people')->andReturn('COMPLETE');

        $this->assertSame('COMPLETE', $this->sut->indexAction());
    }

    public static function dpNoExplanationNeeded(): array
    {
        return [
            'everyone was imported' => [false, ''],
            'an explanation was given' => [true, 'Appointed last week'],
        ];
    }

    public function testInternalIndexLinksToTheComparison(): void
    {
        $this->setLocation('internal');
        $this->expectApplication();
        [, $table, $details] = $this->expectPeopleIndex(isPost: false);

        $table->shouldReceive('removeColumn')->with('companiesHouse')->never();
        $table->expects('getSetting')->with('crud', [])->andReturn(['actions' => ['add' => []]]);
        $table->expects('setSetting')->with(
            'crud',
            [
                'actions' => ['add' => []],
                'links' => [
                    'compare' => [
                        'label' => 'lva-people-compare.action',
                        'class' => 'govuk-button govuk-button--secondary',
                        'route' => [
                            'route' => 'lva-application/people/action',
                            'params' => ['action' => 'compare'],
                            'reuse' => true,
                        ],
                        'keepForReadOnly' => true,
                    ],
                ],
            ]
        )->andReturnNull();
        $table->expects('addAction')->andReturnNull();
        $table->expects('setSetting')->with('collapseAt', 2)->andReturnNull();
        $details->expects('setValue')->with(null)->andReturnNull();
        $this->sut->expects('render')->andReturn('RENDERED');

        $this->assertSame('RENDERED', $this->sut->indexAction());
    }

    public function testInternalComparisonIsOfferedToSomeoneWhoCannotModify(): void
    {
        $this->setLocation('internal');
        $this->expectApplication([], false);
        [$form, $table] = $this->expectPeopleIndex(isPost: false, canModify: false);

        $table->expects('getSetting')->with('crud', [])->andReturn([]);
        $table->expects('setSetting')->with('crud', m::hasKey('links'))->andReturnNull();
        $table->shouldReceive('addAction')->never();
        $this->formHelper->expects('remove')->with($form, 'companiesHouse')->andReturnNull();
        $this->sut->expects('render')->andReturn('RENDERED');

        $this->assertSame('RENDERED', $this->sut->indexAction());
    }

    public function testCompareActionPassesTheRowsAndTheExplanationToTheView(): void
    {
        $this->setLocation('internal');
        $this->expectApplication(['peopleCompaniesHouseDetails' => 'markup-<b>{x}</b>'], false);
        $this->adapter->expects('loadPeopleData')->with('application', self::APPLICATION_ID)->andReturn(false);

        $rows = [['name' => 'SMITHSON, Jordan Lee', 'result' => 'match']];

        $this->sut->expects('handleQuery')
            ->with(
                m::on(
                    static fn($query) => $query instanceof CompaniesHousePeopleComparison
                        && $query->getId() === self::APPLICATION_ID
                )
            )
            ->andReturn($this->response(['result' => $rows]));

        $table = m::mock(TableBuilder::class);
        $this->adapter->expects('createCompareTable')->with($rows)->andReturn($table);
        $this->guidance->shouldReceive('append')->never();

        $this->sut->expects('render')
            ->with(
                'compare_people',
                null,
                [
                    'sectionText' => 'lva-people-compare.intro',
                    'quotedTextLabel' => 'lva-people-compare.explanation',
                    'quotedText' => 'markup-<b>{x}</b>',
                    'table' => $table,
                ]
            )
            ->andReturn('RENDERED');

        $this->assertSame('RENDERED', $this->sut->compareAction());
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpQueryFailures')]
    public function testCompareActionFallsBackToThePeoplePageWhenItCannotBeRead(mixed $outcome): void
    {
        $this->setLocation('internal');
        $this->expectApplication();
        $this->adapter->expects('loadPeopleData')->with('application', '7')->andReturn(false);
        $this->expectQueryOutcome(static fn($query) => $query instanceof CompaniesHousePeopleComparison, $outcome);

        $this->flashMessenger->expects('addErrorMessage')->with('lva-people-compare.unavailable')->andReturnNull();
        $redirect = m::mock(Redirect::class);
        $redirect->expects('toRoute')->with('lva-application/people', [], [], true)
            ->andReturn('REDIRECT');
        $this->sut->expects('redirect')->withNoArgs()->andReturn($redirect);

        $this->assertSame('REDIRECT', $this->sut->compareAction());
    }

    public function testCompareActionIsInternalOnly(): void
    {
        $this->expectApplication();
        $this->adapter->expects('loadPeopleData')->with('application', '7')->andReturn(false);
        $this->sut->shouldReceive('addErrorMessage')->once()->with('cannot-perform-action')->andReturnNull();
        $redirect = m::mock(Redirect::class);
        $redirect->expects('toRouteAjax')->with('lva-application/people', ['application' => '7'])->andReturn('REFUSED');
        $this->sut->expects('redirect')->withNoArgs()->andReturn($redirect);
        $this->sut->shouldReceive('handleQuery')->never();

        $this->assertSame('REFUSED', $this->sut->compareAction());
    }

    private function expectPeopleIndex(bool $isPost, array $post = [], bool $canModify = true): array
    {
        $this->adapter->expects('loadPeopleData')->with($this->lva(), self::APPLICATION_ID)->andReturn(false);
        $this->adapter->expects('isSoleTrader')->withNoArgs()->andReturnFalse();
        $this->adapter->expects('isPartnership')->withNoArgs()->andReturnFalse();
        $this->adapter->shouldReceive('getOrganisationType')
            ->withNoArgs()->andReturn(RefData::ORG_TYPE_REGISTERED_COMPANY);
        $this->adapter->shouldReceive('hasMoreThanOneValidCurtailedOrSuspendedLicences')
            ->withNoArgs()->andReturnFalse();
        $this->guidance->shouldReceive('append')->andReturnNull();

        $table = m::mock(TableBuilder::class);
        $table->expects('getRows')->withNoArgs()->andReturn([]);
        $table->shouldReceive('removeColumn')->with('disqual')->andReturnNull();
        $table->expects('removeColumn')->with('position')->andReturnNull();
        $this->adapter->expects('createTable')->withNoArgs()->andReturn($table);

        $details = m::mock(Element::class);
        $tableElement = m::mock(Table::class);
        $tableElement->expects('setTable')->with($table)->andReturnNull();
        $tableElement->expects('setValue')->with(0)->andReturnNull();
        $tableFieldset = m::mock(Fieldset::class);
        $tableFieldset->expects('get')->with('table')->andReturn($tableElement);
        $tableFieldset->expects('get')->with('rows')->andReturn($tableElement);
        $companiesHouseFieldset = m::mock(Fieldset::class);
        $companiesHouseFieldset->shouldReceive('get')->with('details')->andReturn($details);
        $form = m::mock(Form::class);
        $form->shouldReceive('get')->with('table')->twice()->andReturn($tableFieldset);
        $form->shouldReceive('get')->with('companiesHouse')->andReturn($companiesHouseFieldset);
        $this->adapter->expects('alterFormForOrganisation')->with($form, $table)->andReturnNull();
        $this->sut->expects('alterFormForLva')->with($form)->andReturnNull();

        $formService = m::mock(AbstractPeople::class);
        $formService->expects('getForm')->with(['canModify' => $canModify, 'isPartnership' => false])
            ->andReturn($form);
        $this->formServiceManager->expects('get')->with('lva-' . $this->lva() . '-people')->andReturn($formService);

        $request = m::mock(Request::class);
        $request->expects('isPost')->withNoArgs()->andReturn($isPost);
        $request->shouldReceive('getPost')->withNoArgs()->andReturn($post);
        $request->expects('getQuery')->withNoArgs()->andReturn($this->query);
        $this->sut->expects('getRequest')->withNoArgs()->andReturn($request);

        if ($isPost) {
            $form->expects('setData')->with($post)->andReturnNull();
        }

        return [$form, $table, $details];
    }

    private function expectPersonRequest(bool $isPost, mixed $officer, array $post = [], ?array $editing = null): void
    {
        $this->adapter->expects('loadPeopleData')->with('application', '7')->andReturn(false);
        $this->adapter->expects('getOrganisation')->withNoArgs()->andReturn(self::ORGANISATION);
        $this->adapter->expects('alterAddOrEditFormForOrganisation')->andReturnNull();
        $this->adapter->shouldReceive('canModify')->andReturnTrue()->byDefault();

        $request = m::mock(Request::class);
        $request->shouldReceive('isPost')->withNoArgs()->twice()->andReturn($isPost);
        $request->shouldReceive('getPost')->withNoArgs()->andReturn($post);
        $this->sut->expects('getRequest')->withNoArgs()->andReturn($request);

        if ($editing === null) {
            $this->expectOfficerInQuery($officer);

            return;
        }

        $this->sut->expects('params')->with('child_id')->andReturn((string) $editing['id']);
        $this->adapter->expects('getPersonData')->with($editing['id'])
            ->andReturn(['position' => null, 'person' => $editing]);
    }

    private function companiesHousePerson(array $overrides = []): array
    {
        return $overrides + [
            'id' => 102,
            'companiesHouseOfficerId' => self::OFFICER_ID,
            'title' => ['id' => 'title_mr'],
            'forename' => 'Jordan Lee',
            'familyName' => 'SMITHSON',
            'otherName' => 'Jo SMYTH',
            'birthDate' => '1985-03-14',
        ];
    }

    private function setLva(string $lva): void
    {
        (new \ReflectionProperty(AbstractController::class, 'lva'))->setValue($this->sut, $lva);
        $this->setLocation('external');
    }

    private function lva(): string
    {
        return (new \ReflectionProperty(AbstractController::class, 'lva'))->getValue($this->sut);
    }

    private function setLocation(string $location): void
    {
        (new \ReflectionProperty(AbstractController::class, 'location'))->setValue($this->sut, $location);
    }

    private function expectApplication(array $application = [], bool $canModify = true): void
    {
        $this->adapter->shouldReceive('getApplication')->withNoArgs()->andReturn(
            $application + [
                'canImportFromCompaniesHouse' => true,
                'companiesHouseExplanationRequired' => false,
                'peopleCompaniesHouseDetails' => null,
            ]
        );
        $this->adapter->shouldReceive('canModify')->withNoArgs()->andReturn($canModify);
    }

    private function expectOfficerInQuery(mixed $officer): void
    {
        $params = m::mock(Params::class);
        $params->expects('fromQuery')->with('officer')->andReturn($officer);
        $this->sut->expects('params')->withNoArgs()->andReturn($params);
    }

    private function expectOfficerLookup(array $officer): void
    {
        $this->sut->expects('handleQuery')->with(m::on($this->isOfficersQuery(self::OFFICER_ID)))
            ->andReturn($this->response(['result' => [$officer]]));
    }

    /**
     * @param \Throwable|false|array $outcome An exception, false for a response that is not OK, or a result
     */
    private function expectQueryOutcome(\Closure $isQuery, mixed $outcome): void
    {
        $expectation = $this->sut->expects('handleQuery')->with(m::on($isQuery));

        if ($outcome instanceof \Throwable) {
            $expectation->andThrow($outcome);

            return;
        }

        $expectation->andReturn($outcome === false ? $this->response([], false) : $this->response($outcome));
    }

    /**
     * @return array{0: Form|m\MockInterface, 1: Fieldset|m\MockInterface} The form and its form-actions fieldset
     */
    private function personForm(): array
    {
        $element = m::mock(Fieldset::class);
        $element->shouldIgnoreMissing($element);
        $actions = m::mock(Fieldset::class);

        $form = m::mock(Form::class);
        $form->shouldReceive('get')->with('form-actions')->andReturn($actions);
        $form->shouldReceive('get')->with('data')->andReturn($element);
        $this->formHelper->expects('createFormWithRequest')->with('Lva\Person', m::type(Request::class))
            ->andReturn($form);
        $this->formHelper->shouldReceive('remove')->twice()->andReturnNull();
        $this->adapter->expects('getFirstPersonData')->withNoArgs()->andReturnNull();

        return [$form, $actions];
    }

    private function isOfficersQuery(?string $officer): \Closure
    {
        return static fn($query) => $query instanceof CompaniesHouseOfficers
            && $query->getId() === self::APPLICATION_ID
            && $query->getOfficer() === $officer;
    }

    private function response(array $result, bool $isOk = true): m\MockInterface
    {
        return m::mock(Response::class)
            ->shouldReceive('isOk')->withNoArgs()->andReturn($isOk)
            ->shouldReceive('getResult')->withNoArgs()->andReturn($result)
            ->getMock();
    }
}
