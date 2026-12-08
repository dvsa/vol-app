<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Service\Qa\Structure\QuestionText\Custom\Bilateral;

use Dvsa\Olcs\Api\Entity\Permits\IrhpPermitApplication;
use Dvsa\Olcs\Api\Entity\System\RefData;
use Dvsa\Olcs\Api\Service\Qa\QaContext;
use Dvsa\Olcs\Api\Service\Qa\Structure\QuestionText\Custom\Bilateral\PermitUsageGenerator;
use Dvsa\Olcs\Api\Service\Qa\Structure\QuestionText\QuestionText;
use Dvsa\Olcs\Api\Service\Qa\Structure\QuestionText\QuestionTextGenerator;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Dvsa\Olcs\Api\Entity\Permits\IrhpPermitWindow;
use Dvsa\Olcs\Api\Entity\Permits\IrhpPermitStock;
use Dvsa\Olcs\Api\Service\Qa\Structure\FilteredTranslateableText;

/**
 * PermitUsageGeneratorTest
 *
 * @author Jonathan Thomas <jonathan@opalise.co.uk>
 */
final class PermitUsageGeneratorTest extends MockeryTestCase
{
    private IrhpPermitApplication&m\MockInterface $irhpPermitApplication;

    private QaContext&m\MockInterface $qaContext;

    private QuestionText&m\MockInterface $questionText;

    private PermitUsageGenerator $permitUsageGenerator;

    #[\Override]
    public function setUp(): void
    {
        $this->irhpPermitApplication = m::mock(IrhpPermitApplication::class);

        $this->qaContext = m::mock(QaContext::class);
        $this->qaContext->expects('getQaEntity')
            ->withNoArgs()
            ->andReturn($this->irhpPermitApplication);

        $this->questionText = m::mock(QuestionText::class);

        $questionTextGenerator = m::mock(QuestionTextGenerator::class);
        $questionTextGenerator->expects('generate')
            ->with($this->qaContext)
            ->andReturn($this->questionText);

        $this->permitUsageGenerator = new PermitUsageGenerator($questionTextGenerator);
    }

    public function testGenerateOnePermitUsageAvailable(): void
    {
        $journeys = [
            1 => m::mock(RefData::class),
        ];

        $irhpPermitWindow = m::mock(IrhpPermitWindow::class);
        $this->irhpPermitApplication->expects('getIrhpPermitWindow')->withNoArgs()->andReturn($irhpPermitWindow);
        $irhpPermitStock = m::mock(IrhpPermitStock::class);
        $irhpPermitWindow->expects('getIrhpPermitStock')->withNoArgs()->andReturn($irhpPermitStock);
        $irhpPermitStock->expects('getPermitUsageList')
            ->withNoArgs()
            ->andReturn($journeys);

        $question = m::mock(FilteredTranslateableText::class);
        $this->questionText->expects('getQuestion')->withNoArgs()->andReturn($question);
        $translateableText = m::mock();
        $question->expects('getTranslateableText')->withNoArgs()->andReturn($translateableText);
        $translateableText->shouldReceive('setKey')
            ->with('qanda.bilaterals.permit-usage.question.single-option')
            ->once()
            ->andReturnNull();

        $this->assertSame(
            $this->questionText,
            $this->permitUsageGenerator->generate($this->qaContext)
        );
    }

    public function testGenerateTwoPermitUsagesAvalable(): void
    {
        $journeys = [
            1 => m::mock(RefData::class),
            2 => m::mock(RefData::class),
        ];

        $irhpPermitWindow = m::mock(IrhpPermitWindow::class);
        $this->irhpPermitApplication->expects('getIrhpPermitWindow')->withNoArgs()->andReturn($irhpPermitWindow);
        $irhpPermitStock = m::mock(IrhpPermitStock::class);
        $irhpPermitWindow->expects('getIrhpPermitStock')->withNoArgs()->andReturn($irhpPermitStock);
        $irhpPermitStock->expects('getPermitUsageList')
            ->withNoArgs()
            ->andReturn($journeys);

        $this->assertSame(
            $this->questionText,
            $this->permitUsageGenerator->generate($this->qaContext)
        );
    }
}
