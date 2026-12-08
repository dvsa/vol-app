<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Service\Permits\AnswersSummary;

use Dvsa\Olcs\Api\Entity\Licence\Licence as LicenceEntity;
use Dvsa\Olcs\Api\Entity\Permits\IrhpApplication as IrhpApplicationEntity;
use Dvsa\Olcs\Api\Service\Permits\AnswersSummary\AnswersSummary;
use Dvsa\Olcs\Api\Service\Permits\AnswersSummary\AnswersSummaryRow;
use Dvsa\Olcs\Api\Service\Permits\AnswersSummary\AnswersSummaryRowFactory;
use Dvsa\Olcs\Api\Service\Permits\AnswersSummary\HeaderAnswersSummaryRowsAdder;
use Laminas\View\Renderer\RendererInterface;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Dvsa\Olcs\Api\Entity\TrafficArea\TrafficArea;
use Dvsa\Olcs\Api\Entity\Permits\IrhpPermitType;

/**
 * HeaderAnswersSummaryRowsAdderTest
 *
 * @author Jonathan Thomas <jonathan@opalise.co.uk>
 */
final class HeaderAnswersSummaryRowsAdderTest extends MockeryTestCase
{
    public const string LIC_NO = 'AB1234567';

    public const string TRAFFIC_AREA_NAME = 'Wales';

    private IrhpApplicationEntity&m\MockInterface $irhpApplication;

    private AnswersSummaryRowFactory&m\MockInterface $answersSummaryRowFactory;

    private RendererInterface&m\MockInterface $viewRenderer;

    private HeaderAnswersSummaryRowsAdder $headerAnswersSummaryRowsAdder;

    #[\Override]
    public function setUp(): void
    {
        $licence = m::mock(LicenceEntity::class);
        $licence->expects('getLicNo')
            ->withNoArgs()
            ->andReturn(self::LIC_NO);
        $trafficArea = m::mock(TrafficArea::class);
        $licence->expects('getTrafficArea')->withNoArgs()->andReturn($trafficArea);
        $trafficArea->expects('getName')
            ->withNoArgs()
            ->andReturn(self::TRAFFIC_AREA_NAME);

        $this->irhpApplication = m::mock(IrhpApplicationEntity::class);
        $this->irhpApplication->expects('getLicence')->withNoArgs()
            ->andReturn($licence);

        $this->answersSummaryRowFactory = m::mock(AnswersSummaryRowFactory::class);

        $this->viewRenderer = m::mock(RendererInterface::class);

        $this->headerAnswersSummaryRowsAdder = new HeaderAnswersSummaryRowsAdder(
            $this->answersSummaryRowFactory,
            $this->viewRenderer
        );
    }

    public function testAddRowsIsSnapshot(): void
    {
        $formattedAnswer = 'licenceNo<br>trafficAreaNo';

        $expectedTemplateVariables = [
            'licenceNo' => self::LIC_NO,
            'trafficAreaName' => self::TRAFFIC_AREA_NAME
        ];

        $this->viewRenderer->shouldReceive('render')
            ->with('answers-summary/licence', $expectedTemplateVariables)
            ->once()
            ->andReturn($formattedAnswer);

        $answersSummaryRow = m::mock(AnswersSummaryRow::class);

        $this->answersSummaryRowFactory->shouldReceive('create')
            ->with('permits.check-answers.page.question.licence', $formattedAnswer)
            ->once()
            ->andReturn($answersSummaryRow);

        $answersSummary = m::mock(AnswersSummary::class);
        $answersSummary->shouldReceive('addRow')
            ->once()
            ->with($answersSummaryRow)
            ->andReturnNull();

        $this->headerAnswersSummaryRowsAdder->addRows($answersSummary, $this->irhpApplication, true);
    }

    public function testAddRowsIsNotSnapshot(): void
    {
        $permitTypeDescription = 'Bilateral Permit';

        $permitTypeFormattedAnswer = '<strong>Bilateral Permit</strong>';
        $licenceFormattedAnswer = 'licenceNo<br>trafficAreaNo';

        $expectedPermitTypeTemplateVariables = [
            'answer' => $permitTypeDescription
        ];

        $expectedLicenceTemplateVariables = [
            'licenceNo' => self::LIC_NO,
            'trafficAreaName' => self::TRAFFIC_AREA_NAME
        ];

        $irhpPermitType = m::mock(IrhpPermitType::class);
        $this->irhpApplication->expects('getIrhpPermitType')->withNoArgs()->andReturn($irhpPermitType);
        $name = m::mock();
        $irhpPermitType->expects('getName')->withNoArgs()->andReturn($name);
        $name->expects('getDescription')
            ->withNoArgs()
            ->andReturn($permitTypeDescription);

        $this->viewRenderer->shouldReceive('render')
            ->with('answers-summary/generic', $expectedPermitTypeTemplateVariables)
            ->once()
            ->andReturn($permitTypeFormattedAnswer);
        $this->viewRenderer->shouldReceive('render')
            ->with('answers-summary/licence', $expectedLicenceTemplateVariables)
            ->once()
            ->andReturn($licenceFormattedAnswer);

        $permitTypeAnswersSummaryRow = m::mock(AnswersSummaryRow::class);
        $licenceAnswersSummaryRow = m::mock(AnswersSummaryRow::class);

        $this->answersSummaryRowFactory->shouldReceive('create')
            ->with('permits.page.fee.permit.type', $permitTypeFormattedAnswer)
            ->once()
            ->andReturn($permitTypeAnswersSummaryRow);
        $this->answersSummaryRowFactory->shouldReceive('create')
            ->with('permits.check-answers.page.question.licence', $licenceFormattedAnswer)
            ->once()
            ->andReturn($licenceAnswersSummaryRow);

        $answersSummary = m::mock(AnswersSummary::class);
        $answersSummary->shouldReceive('addRow')
            ->once()
            ->with($permitTypeAnswersSummaryRow)
            ->ordered()
            ->andReturnNull();
        $answersSummary->shouldReceive('addRow')
            ->once()
            ->with($licenceAnswersSummaryRow)
            ->ordered()
            ->andReturnNull();

        $this->headerAnswersSummaryRowsAdder->addRows($answersSummary, $this->irhpApplication, false);
    }
}
