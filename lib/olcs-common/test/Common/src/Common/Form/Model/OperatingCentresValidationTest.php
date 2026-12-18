<?php

declare(strict_types=1);

namespace CommonTest\Form\Model;

use Common\Form\Model\Form\Lva\Fieldset\OperatingCentresTotAuthHgvVehicles;
use Common\Form\Model\Form\Lva\Fieldset\OperatingCentresTotAuthLgvVehicles;
use Common\Form\Model\Form\Lva\Fieldset\OperatingCentresTotAuthTrailers;
use Common\Form\Model\Form\Lva\Fieldset\OperatingCentresTotCommunityLicences;
use Common\Form\Model\Form\Lva\OperatingCentres;
use Common\Service\FormAnnotationBuilderFactory;
use Laminas\Filter\FilterPluginManager;
use Laminas\Form\FormElementManager;
use Laminas\ServiceManager\ServiceManager;
use Laminas\Validator\ValidatorPluginManager;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class OperatingCentresValidationTest extends TestCase
{
    #[DataProvider('numberFields')]
    public function testInvalidNumbersProduceOneMessage(string $model, string $field, int $min, int $max): void
    {
        $form = $this->createForm($model);

        $form->setData([$field => 'not a number']);
        self::assertFalse($form->isValid());
        self::assertCount(1, $form->getMessages()[$field]);
        self::assertArrayHasKey('notDigits', $form->getMessages()[$field]);

        $form->setData([$field => (string) ($max + 1)]);
        self::assertFalse($form->isValid());
        self::assertArrayHasKey('notBetween', $form->getMessages()[$field]);

        foreach ([$min, $max] as $validNumber) {
            $form->setData([$field => (string) $validNumber]);
            self::assertTrue($form->isValid(), var_export($form->getMessages(), true));
        }
    }

    public function testEmptyTableIsLeftForApiValidation(): void
    {
        $form = $this->createForm(OperatingCentres::class);
        $form->remove('dataTrafficArea');
        $form->getInputFilter()->remove('dataTrafficArea');
        $form->setData([
            'table' => ['rows' => '0'],
            'data' => [
                'totAuthHgvVehiclesFieldset' => ['totAuthHgvVehicles' => '1'],
                'totAuthLgvVehiclesFieldset' => ['totAuthLgvVehicles' => '0'],
                'totAuthTrailersFieldset' => ['totAuthTrailers' => '0'],
                'totCommunityLicencesFieldset' => ['totCommunityLicences' => '0'],
            ],
        ]);

        self::assertTrue($form->isValid(), var_export($form->getMessages(), true));
        self::assertSame('add', $form->get('table')->getOption('error-anchor'));
    }

    private function createForm(string $model): \Laminas\Form\FormInterface
    {
        $container = new ServiceManager();
        $container->setService('FormElementManager', new FormElementManager(new ServiceManager()));
        $container->setService('ValidatorManager', new ValidatorPluginManager(new ServiceManager()));
        $container->setService('FilterManager', new FilterPluginManager(new ServiceManager()));
        $builder = (new FormAnnotationBuilderFactory())($container, 'FormAnnotationBuilder');
        return $builder->createForm($model);
    }

    public static function numberFields(): array
    {
        return [
            [OperatingCentresTotAuthHgvVehicles::class, 'totAuthHgvVehicles', 1, 5000],
            [OperatingCentresTotAuthLgvVehicles::class, 'totAuthLgvVehicles', 0, 5000],
            [OperatingCentresTotAuthTrailers::class, 'totAuthTrailers', 0, 5000],
            [OperatingCentresTotCommunityLicences::class, 'totCommunityLicences', 0, 10000],
        ];
    }
}
