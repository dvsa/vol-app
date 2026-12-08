<?php

declare(strict_types=1);

namespace OlcsTest\Form\Element;

use Psr\Container\ContainerInterface;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Olcs\Form\Element\SubmissionSections;
use Olcs\Form\Element\SubmissionSectionsFactory;
use Mockery as m;
use Dvsa\OlcsTest\Controller\ControllerPluginManagerHelper;

final class SubmissionSectionsFactoryTest extends MockeryTestCase
{
    public function testInvoke(): void
    {
        $caseId = 84;
        $transportManagerId = 3;
        $pluginManagerHelper = new ControllerPluginManagerHelper();

        $mockPluginManager = $pluginManagerHelper->getMockPluginManager(['params' => 'Params']);
        $mockParamsPlugin = $mockPluginManager->get('params');
        $mockParamsPlugin->expects('fromRoute')->with('case')
            ->andReturn($caseId);

        $caseData = [
            'id' => 24,
            'transportManager' => [
                'id' => $transportManagerId
            ]
        ];

        $mockCaseService = m::mock(\Olcs\Service\Data\Cases::class);
        $mockCaseService->expects('fetchData')->with($caseId)
            ->andReturn($caseData);

        $mockFormElementManager = m::mock(\Laminas\Form\FormElementManager::class);

        $mockServiceLocator = m::mock(ContainerInterface::class);

        $mockServiceLocator->expects('get')->with('FormElementManager')
            ->andReturn($mockFormElementManager);
        $mockServiceLocator->expects('get')->with('ControllerPluginManager')
            ->andReturnSelf();
        $mockServiceLocator->expects('get')->with('DataServiceManager')
            ->andReturnSelf();
        $mockServiceLocator->expects('get')->with(\Olcs\Service\Data\Cases::class)
            ->andReturn($mockCaseService);
        $mockServiceLocator->expects('get')->with('params')
            ->andReturn($mockParamsPlugin);

        $mockHiddenElement = m::mock(\Laminas\Form\Element\Hidden::class);
        $mockHiddenElement->expects('setValue')->with($transportManagerId)->andReturnNull();
        $mockDynamicSelectElement = m::mock(\Common\Form\Element\DynamicSelect::class);
        $mockDynamicSelectElement->expects('setOptions')->with(m::type('array'))->andReturnSelf();
        $mockSubmitElement = m::mock(\Laminas\Form\Element\Submit::class);
        $mockSubmitElement->expects('setOptions')->with(['label' => 'Select type', 'label_attributes' => ['type' => 'submit'], 'column-size' => 'sm-10'])->andReturnNull();
        $mockDynamicMultiCheckboxElement = m::mock(\Common\Form\Element\DynamicMultiCheckbox::class);
        $mockDynamicMultiCheckboxElement->expects('setOptions')->with(m::type('array'))->andReturnSelf();

        $mockFormElementManager->expects('get')->with('Hidden')->andReturn($mockHiddenElement);
        $mockFormElementManager->expects('get')->with('DynamicSelect')->andReturn($mockDynamicSelectElement);
        $mockFormElementManager->expects('get')->with('Submit')->andReturn($mockSubmitElement);
        $mockFormElementManager->expects('get')
            ->with('DynamicMultiCheckbox')
            ->andReturn($mockDynamicMultiCheckboxElement);

        $sut = new SubmissionSectionsFactory();
        $sut->__invoke($mockServiceLocator, SubmissionSections::class);
    }
}
