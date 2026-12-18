<?php

declare(strict_types=1);

namespace CommonTest\Controller\Lva;

use Common\Controller\Lva\AbstractSafetyController;
use Common\Form\Elements\Validators\Messages\FormElementMessageFormatter;
use Common\Form\Elements\Validators\TableRequiredValidator;
use Common\Form\View\Helper\FormErrors;
use Common\FormService\Form\Lva\Safety;
use Common\FormService\FormServiceManager;
use Common\Service\Cqrs\Response;
use Common\Service\Helper\FormHelperService;
use Common\Service\Table\TableBuilder;
use Common\Service\Table\TableFactory;
use CommonTest\Common\Util\DummyTranslator;
use Laminas\Form\Element\Hidden;
use Laminas\Form\Fieldset;
use Laminas\Form\Form;
use Laminas\Http\Request;
use Laminas\Mvc\MvcEvent;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class SafetyErrorAnchorTest extends MockeryTestCase
{
    #[DataProvider('safetyForms')]
    public function testEmptyTableErrorLinksToAddButton(string $lva, string $location): void
    {
        $form = new Form();
        $fieldset = new Fieldset('table');
        $fieldset->add(new Hidden('rows'));
        $form->add($fieldset);

        $table = m::mock(TableBuilder::class);
        if ($location === 'external') {
            $table->shouldReceive('removeColumn')->once()->with('isExternal')->andReturnNull();
        }
        $tableFactory = m::mock(TableFactory::class);
        $tableFactory->shouldReceive('prepareTable')->once()->with('lva-safety', [], [])->andReturn($table);
        $formHelper = m::mock(FormHelperService::class);
        $formHelper->shouldReceive('populateFormTable')->once()->with($fieldset, $table)->andReturnNull();
        $service = m::mock(Safety::class);
        $service->shouldReceive('getForm')->once()->withNoArgs()->andReturn($form);
        $services = m::mock(FormServiceManager::class);
        $services->shouldReceive('get')->once()->with('lva-' . $lva . '-safety')->andReturn($service);

        $controller = new class (
            $tableFactory,
            $formHelper,
            $services,
            $lva,
            $location
        ) extends AbstractSafetyController {
            public function __construct($tableFactory, $formHelper, $services, $lva, $location)
            {
                $this->tableFactory = $tableFactory;
                $this->formHelper = $formHelper;
                $this->formServiceManager = $services;
                $this->lva = $lva;
                $this->location = $location;
                $this->workshops = [];
            }

            public function createSafetyForm()
            {
                return $this->getSafetyForm();
            }

            #[\Override]
            protected function deleteWorkshops($ids)
            {
                return new Response(\Laminas\Http\Response::fromString('HTTP/1.1 200 OK'));
            }

            #[\Override]
            protected function save($data, $partial)
            {
                return new Response(\Laminas\Http\Response::fromString('HTTP/1.1 200 OK'));
            }

            #[\Override]
            protected function getSafetyData($noCache = false)
            {
                return [];
            }
        };
        $event = new MvcEvent();
        $event->setRequest(new Request());
        $controller->setEvent($event);
        self::assertSame($form, $controller->createSafetyForm());

        $validator = new TableRequiredValidator(['label' => 'record']);
        self::assertFalse($validator->isValid('0', ['rows' => '0', 'action' => '']));
        $form->setMessages(['table' => ['rows' => $validator->getMessages()]]);

        $translator = new DummyTranslator();
        $summary = new FormErrors(new FormElementMessageFormatter($translator), $translator);
        $view = new \Laminas\View\Renderer\PhpRenderer();
        $view->getHelperPluginManager()->setService('addTags', new \Common\View\Helper\AddTags());
        $summary->setView($view);
        foreach ([false, true] as $prepareFirst) {
            if ($prepareFirst) {
                $form->prepare();
            }
            $markup = $summary($form);
            self::assertStringContainsString('<a href="#add">Please add a record</a>', $markup);
            self::assertStringNotContainsString('href="#table[rows]"', $markup);
        }
    }

    public static function safetyForms(): array
    {
        return [
            'internal application' => ['application', 'internal'],
            'internal variation' => ['variation', 'internal'],
            'internal licence' => ['licence', 'internal'],
            'external application' => ['application', 'external'],
            'external variation' => ['variation', 'external'],
            'external licence' => ['licence', 'external'],
        ];
    }
}
