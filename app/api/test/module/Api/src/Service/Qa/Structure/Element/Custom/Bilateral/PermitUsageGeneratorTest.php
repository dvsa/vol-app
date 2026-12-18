<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Service\Qa\Structure\Element\Custom\Bilateral;

use Dvsa\Olcs\Api\Entity\Generic\ApplicationStep as ApplicationStepEntity;
use Dvsa\Olcs\Api\Entity\Permits\IrhpPermitApplication;
use Dvsa\Olcs\Api\Entity\System\RefData;
use Dvsa\Olcs\Api\Service\Qa\Structure\Element\Custom\Bilateral\PermitUsageGenerator;
use Dvsa\Olcs\Api\Service\Qa\Structure\Element\ElementGeneratorContext;
use Dvsa\Olcs\Api\Service\Qa\Structure\Element\Options\OptionFactory;
use Dvsa\Olcs\Api\Service\Qa\Structure\Element\Options\OptionList;
use Dvsa\Olcs\Api\Service\Qa\Structure\Element\Options\OptionListFactory;
use Dvsa\Olcs\Api\Service\Qa\Structure\Element\Radio\Radio;
use Dvsa\Olcs\Api\Service\Qa\Structure\Element\Radio\RadioFactory;
use Dvsa\Olcs\Api\Service\Qa\Structure\TranslateableText;
use Dvsa\Olcs\Api\Service\Qa\Structure\TranslateableTextGenerator;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Dvsa\Olcs\Api\Entity\Permits\IrhpPermitWindow;
use Dvsa\Olcs\Api\Entity\Permits\IrhpPermitStock;

/**
 * PermitUsageGeneratorTest
 */
final class PermitUsageGeneratorTest extends MockeryTestCase
{
    public $answerValue;
    public array $options;
    public IrhpPermitApplication&m\MockInterface $irhpPermitApplication;
    public ElementGeneratorContext&m\MockInterface $elementGeneratorContext;
    public RadioFactory&m\MockInterface $radioFactory;
    public TranslateableTextGenerator&m\MockInterface $translateableTextGenerator;
    public OptionFactory&m\MockInterface $optionFactory;
    public OptionListFactory&m\MockInterface $optionListFactory;
    public PermitUsageGenerator $sut;
    public function setUp(): void
    {
        $this->answerValue = RefData::JOURNEY_SINGLE;

        $this->options = [
            'notSelectedMessage' => ['key' => 'notSelectedMessageKey'],
        ];

        $applicationStepEntity = m::mock(ApplicationStepEntity::class);
        $applicationStepEntity->expects('getDecodedOptionSource')->withNoArgs()
            ->andReturn($this->options);

        $this->irhpPermitApplication = m::mock(IrhpPermitApplication::class);

        $this->elementGeneratorContext = m::mock(ElementGeneratorContext::class);
        $this->elementGeneratorContext->expects('getApplicationStepEntity')->withNoArgs()
            ->andReturn($applicationStepEntity);

        $this->elementGeneratorContext->expects('getQaEntity')
            ->withNoArgs()
            ->andReturn($this->irhpPermitApplication);

        $this->elementGeneratorContext->shouldReceive('getAnswerValue')
            ->withNoArgs()
            ->andReturn($this->answerValue);

        $this->radioFactory = m::mock(RadioFactory::class);

        $this->translateableTextGenerator = m::mock(TranslateableTextGenerator::class);

        $this->optionFactory = m::mock(OptionFactory::class);

        $this->optionListFactory = m::mock(OptionListFactory::class);

        $this->sut = new PermitUsageGenerator(
            $this->radioFactory,
            $this->translateableTextGenerator,
            $this->optionFactory,
            $this->optionListFactory
        );

        parent::setUp();
    }

    public function testGenerate(): void
    {
        $returnedOptions = [
            new RefData(RefData::JOURNEY_MULTIPLE)->setDescription('Multiple'),
            new RefData(RefData::JOURNEY_SINGLE)->setDescription('Single'),
        ];

        $irhpPermitWindow = m::mock(IrhpPermitWindow::class);
        $this->irhpPermitApplication->expects('getIrhpPermitWindow')->withNoArgs()->andReturn($irhpPermitWindow);
        $irhpPermitStock = m::mock(IrhpPermitStock::class);
        $irhpPermitWindow->expects('getIrhpPermitStock')->withNoArgs()->andReturn($irhpPermitStock);
        $irhpPermitStock->shouldReceive('getPermitUsageList')
            ->withNoArgs()
            ->once()
            ->andReturn($returnedOptions);

        $optionList = m::mock(OptionList::class);
        $optionList->shouldReceive('add')
            ->with(RefData::JOURNEY_MULTIPLE, 'Multiple')
            ->once()
            ->andReturnNull();
        $optionList->shouldReceive('add')
            ->with(RefData::JOURNEY_SINGLE, 'Single')
            ->once()
            ->andReturnNull();

        $this->optionListFactory->expects('create')
            ->with($this->optionFactory)
            ->andReturn($optionList);

        $notSelectedMessageTranslateableText = m::mock(TranslateableText::class);

        $radio = m::mock(Radio::class);

        $this->radioFactory->expects('create')
            ->with($optionList, $notSelectedMessageTranslateableText, $this->answerValue)
            ->andReturn($radio);

        $this->translateableTextGenerator->expects('generate')
            ->with($this->options['notSelectedMessage'])
            ->andReturn($notSelectedMessageTranslateableText);

        $this->assertSame(
            $radio,
            $this->sut->generate($this->elementGeneratorContext)
        );
    }

    public function testGenerateWithEmptyPermitUsageList(): void
    {
        $this->expectException(\Dvsa\Olcs\Api\Domain\Exception\NotFoundException::class);
        $this->expectExceptionMessage('Permit usage not found');

        $returnedOptions = [];

        $irhpPermitWindow = m::mock(IrhpPermitWindow::class);
        $this->irhpPermitApplication->expects('getIrhpPermitWindow')->withNoArgs()->andReturn($irhpPermitWindow);
        $irhpPermitStock = m::mock(IrhpPermitStock::class);
        $irhpPermitWindow->expects('getIrhpPermitStock')->withNoArgs()->andReturn($irhpPermitStock);
        $irhpPermitStock->shouldReceive('getPermitUsageList')
            ->withNoArgs()
            ->once()
            ->andReturn($returnedOptions);

        $this->sut->generate($this->elementGeneratorContext);
    }
}
