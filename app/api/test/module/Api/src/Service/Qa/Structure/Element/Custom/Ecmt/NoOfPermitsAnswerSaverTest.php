<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Service\Qa\Structure\Element\Custom\Ecmt;

use Dvsa\Olcs\Api\Domain\Repository\IrhpPermitApplication as IrhpPermitApplicationRepository;
use Dvsa\Olcs\Api\Entity\Generic\ApplicationStep as ApplicationStepEntity;
use Dvsa\Olcs\Api\Entity\Permits\IrhpApplication as IrhpApplicationEntity;
use Dvsa\Olcs\Api\Entity\Permits\IrhpPermitApplication as IrhpPermitApplicationEntity;
use Dvsa\Olcs\Api\Service\Qa\QaContext;
use Dvsa\Olcs\Api\Service\Qa\Structure\Element\Custom\Ecmt\ConditionalFeeUpdater;
use Dvsa\Olcs\Api\Service\Qa\Structure\Element\Custom\Ecmt\FieldNames;
use Dvsa\Olcs\Api\Service\Qa\Structure\Element\Custom\Ecmt\NoOfPermitsAnswerFetcher;
use Dvsa\Olcs\Api\Service\Qa\Structure\Element\Custom\Ecmt\NoOfPermitsAnswerSaver;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;

/**
 * NoOfPermitsAnswerSaverTest
 *
 * @author Jonathan Thomas <jonathan@opalise.co.uk>
 */
final class NoOfPermitsAnswerSaverTest extends MockeryTestCase
{
    public function testSave(): void
    {
        $euro5Answer = '5';
        $euro6Answer = '27';
        $oldTotal = 13;

        $postData = [
            'fieldset68' => [
                'requiredEuro5' => '5',
                'requiredEuro6' => '27'
            ]
        ];

        $applicationStep = m::mock(ApplicationStepEntity::class);

        $irhpPermitApplication = m::mock(IrhpPermitApplicationEntity::class);
        $irhpPermitApplication->shouldReceive('getTotalEmissionsCategoryPermitsRequired')->withNoArgs()
            ->once()
            ->andReturn($oldTotal)
            ->globally()
            ->ordered();
        $irhpPermitApplication->shouldReceive('updateEmissionsCategoryPermitsRequired')
            ->with($euro5Answer, $euro6Answer)
            ->once()
            ->globally()
            ->ordered()
            ->andReturnNull();

        $irhpApplication = m::mock(IrhpApplicationEntity::class);
        $irhpApplication->expects('getFirstIrhpPermitApplication')->withNoArgs()
            ->andReturn($irhpPermitApplication);

        $qaContext = m::mock(QaContext::class);
        $qaContext->expects('getApplicationStepEntity')
            ->withNoArgs()
            ->andReturn($applicationStep);
        $qaContext->expects('getQaEntity')
            ->withNoArgs()
            ->andReturn($irhpApplication);

        $conditionalFeeUpdater = m::mock(ConditionalFeeUpdater::class);
        $conditionalFeeUpdater->shouldReceive('updateFees')
            ->with($irhpApplication, $oldTotal)
            ->once()
            ->andReturnNull();

        $irhpPermitApplicationRepo = m::mock(IrhpPermitApplicationRepository::class);
        $irhpPermitApplicationRepo->shouldReceive('save')
            ->with($irhpPermitApplication)
            ->once()
            ->globally()
            ->ordered()
            ->andReturnNull();

        $noOfPermitsAnswerFetcher = m::mock(NoOfPermitsAnswerFetcher::class);
        $noOfPermitsAnswerFetcher->expects('fetch')
            ->with($applicationStep, $postData, FieldNames::REQUIRED_EURO5)
            ->andReturn($euro5Answer);
        $noOfPermitsAnswerFetcher->expects('fetch')
            ->with($applicationStep, $postData, FieldNames::REQUIRED_EURO6)
            ->andReturn($euro6Answer);

        $noOfPermitsAnswerSaver = new NoOfPermitsAnswerSaver(
            $irhpPermitApplicationRepo,
            $noOfPermitsAnswerFetcher,
            $conditionalFeeUpdater
        );

        $noOfPermitsAnswerSaver->save($qaContext, $postData);
    }
}
