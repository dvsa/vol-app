<?php

declare(strict_types=1);

namespace CommonTest\Controller\Lva;

use Common\Controller\Lva\AbstractOperatingCentresController;
use Common\Filter\DateSelectNullifier;
use Common\Form\Elements\Custom\DateSelect;
use Common\Form\Model\Form\Lva\Fieldset\AdvertisementsAdPlacedNow;
use Laminas\Filter\FilterPluginManager;
use Laminas\Form\Annotation\AttributeBuilder;
use Laminas\Form\Factory;
use Laminas\Form\FormElementManager;
use Laminas\ServiceManager\ServiceManager;
use Laminas\Stdlib\ArrayUtils;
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
}
