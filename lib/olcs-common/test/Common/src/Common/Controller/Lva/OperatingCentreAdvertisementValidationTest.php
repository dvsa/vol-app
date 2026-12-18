<?php

declare(strict_types=1);

namespace CommonTest\Controller\Lva;

use Common\Controller\Lva\AbstractOperatingCentresController;
use Common\Filter\DateSelectNullifier;
use Common\Form\Elements\Custom\DateSelect;
use Common\Form\Model\Form\Lva\Fieldset\AdvertisementsAdPlacedNow;
use Common\Form\Model\Form\Lva\OperatingCentre;
use Common\InputFilter\ContinueIfEmptyInput;
use Common\Validator\FileUploadCount;
use Common\Validator\ValidateIf;
use Laminas\Filter\FilterPluginManager;
use Laminas\Form\Annotation\AttributeBuilder;
use Laminas\Form\Factory;
use Laminas\Form\FormElementManager;
use Laminas\ServiceManager\ServiceManager;
use Laminas\Stdlib\ArrayUtils;
use Laminas\InputFilter\Input;
use Laminas\InputFilter\InputFilter;
use Laminas\Validator\ValidatorPluginManager;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class OperatingCentreAdvertisementValidationTest extends TestCase
{
    #[DataProvider('advertisementCases')]
    public function testConditionalRequirements(
        string $choice,
        string $newspaper,
        array $date,
        array $expectedErrors
    ): void {
        $content = ArrayUtils::iteratorToArray(
            (new AttributeBuilder())->getFormSpecification(AdvertisementsAdPlacedNow::class)
        );
        $content['name'] = 'adPlacedContent';
        $content['fieldsets'] = [];
        unset($content['input_filter']['file']);
        $spec = [
            'type' => \Common\Form\Form::class,
            'fieldsets' => [[
                'spec' => [
                    'name' => 'advertisements',
                    'fieldsets' => [['spec' => $content]],
                ],
            ]],
        ];
        $elements = new FormElementManager(new ServiceManager());
        $elements->setAlias('DateSelect', DateSelect::class);
        $elements->setInvokableClass(DateSelect::class, DateSelect::class);
        $factory = new Factory($elements);
        $filters = new FilterPluginManager(new ServiceManager());
        $filters->setAlias('DateSelectNullifier', DateSelectNullifier::class);
        $filters->setInvokableClass(DateSelectNullifier::class, DateSelectNullifier::class);
        $factory->getInputFilterFactory()->getDefaultFilterChain()->setPluginManager($filters);
        $form = $factory->createForm($spec);

        $controller = new class extends AbstractOperatingCentresController {
            public function __construct()
            {
            }
        };
        $method = new \ReflectionMethod(AbstractOperatingCentresController::class, 'configureAdvertisementValidation');
        $method->invoke($controller, $form, ['advertisements' => ['radio' => $choice]]);
        $form->setData(['advertisements' => ['adPlacedContent' => [
            'adPlacedIn' => $newspaper,
            'adPlacedDate' => $date,
        ]]]);

        self::assertSame($expectedErrors === [], $form->isValid(), var_export($form->getMessages(), true));
        $messages = $form->getMessages()['advertisements']['adPlacedContent'] ?? [];
        self::assertSame($expectedErrors, array_keys($messages));
        if ($choice === 'adPlaced' && $date === ['day' => '', 'month' => '', 'year' => '']) {
            self::assertArrayHasKey('dateMissing', $messages['adPlacedDate']);
        }
    }

    public static function advertisementCases(): array
    {
        $empty = ['day' => '', 'month' => '', 'year' => ''];
        $partial = ['day' => '01', 'month' => '', 'year' => '2025'];
        $valid = ['day' => '01', 'month' => '02', 'year' => '2025'];
        return [
            'now requires both fields' => ['adPlaced', '', $empty, ['adPlacedIn', 'adPlacedDate']],
            'now requires newspaper' => ['adPlaced', '', $valid, ['adPlacedIn']],
            'now requires date' => ['adPlaced', 'The News', $empty, ['adPlacedDate']],
            'now rejects partial date' => ['adPlaced', 'The News', $partial, ['adPlacedDate']],
            'now rejects invalid date' => [
                'adPlaced', 'The News', ['day' => '31', 'month' => '02', 'year' => '2025'], ['adPlacedDate'],
            ],
            'now accepts both fields' => ['adPlaced', 'The News', $valid, []],
            'later permits empty fields' => ['adPlacedLater', '', $empty, []],
            'later permits partial date' => ['adPlacedLater', '', $partial, []],
        ];
    }

    public function testFormWithoutAdvertisementsIsUnchanged(): void
    {
        $controller = new class extends AbstractOperatingCentresController {
            public function __construct()
            {
            }
        };
        $form = new \Common\Form\Form();
        $method = new \ReflectionMethod(AbstractOperatingCentresController::class, 'configureAdvertisementValidation');
        $method->invoke($controller, $form, []);
        self::assertFalse($form->has('advertisements'));
    }

    #[DataProvider('uploadCases')]
    public function testUploadValidationErrorIsAttachedToFileInput(string $choice, int $count, bool $valid): void
    {
        $spec = ArrayUtils::iteratorToArray((new AttributeBuilder())->getFormSpecification(OperatingCentre::class));
        $spec['fieldsets'] = array_values(array_filter(
            $spec['fieldsets'],
            static fn(array $item): bool => $item['spec']['name'] === 'advertisements'
        ));
        $spec['elements'] = [];
        unset($spec['input_filter']);
        $elements = new FormElementManager(new ServiceManager());
        $elements->setAlias('DateSelect', DateSelect::class);
        $elements->setInvokableClass(DateSelect::class, DateSelect::class);
        $form = (new Factory($elements))->createForm($spec);

        $validators = new ValidatorPluginManager(new ServiceManager());
        $validators->setInvokableClass(FileUploadCount::class, FileUploadCount::class);
        $validator = new ValidateIf([
            'context_field' => 'radio',
            'context_values' => ['adPlaced'],
            'validators' => [['name' => FileUploadCount::class, 'options' => ['min' => 1, 'message' => 'ERR_OC_AD_FI_1']]],
        ]);
        $validator->setValidatorPluginManager($validators);
        $countInput = new ContinueIfEmptyInput('uploadedFileCount');
        $countInput->setAllowEmpty(true);
        $countInput->getValidatorChain()->attach($validator);
        $advertisementFilter = new InputFilter();
        $advertisementFilter->add(new Input('radio'));
        $advertisementFilter->add($countInput);
        $filter = new InputFilter();
        $filter->add($advertisementFilter, 'advertisements');
        $form->setInputFilter($filter);
        $form->setData(['advertisements' => ['radio' => $choice, 'uploadedFileCount' => $count]]);

        self::assertSame($valid, $form->isValid());
        $controller = new class extends AbstractOperatingCentresController {
            public function __construct()
            {
            }
        };
        $method = new \ReflectionMethod(AbstractOperatingCentresController::class, 'moveAdvertisementUploadErrors');
        $method->invoke($controller, $form);

        $advertisements = $form->get('advertisements');
        $file = $advertisements->get('adPlacedContent')->get('file')->get('file');
        self::assertSame([], $advertisements->get('uploadedFileCount')->getMessages());
        self::assertSame($valid ? [] : ['fileCountTooFew' => 'ERR_OC_AD_FI_1'], $file->getMessages());
        if (!$valid) {
            $translator = new \CommonTest\Common\Util\DummyTranslator();
            $summary = new \Common\Form\View\Helper\FormErrors(
                new \Common\Form\Elements\Validators\Messages\FormElementMessageFormatter($translator),
                $translator
            );
            $view = new \Laminas\View\Renderer\PhpRenderer();
            $view->getHelperPluginManager()->setService('addTags', new \Common\View\Helper\AddTags());
            $summary->setView($view);
            $markup = $summary($form);
            $form->prepare();
            self::assertStringContainsString('href="#' . $file->getName() . '"', $markup);
            self::assertStringNotContainsString('href="#advertisements[file][file]"', $markup);
        }
    }

    public static function uploadCases(): array
    {
        return [
            'missing upload' => ['adPlaced', 0, false],
            'upload provided' => ['adPlaced', 1, true],
            'upload later' => ['adPlacedLater', 0, true],
        ];
    }
}
