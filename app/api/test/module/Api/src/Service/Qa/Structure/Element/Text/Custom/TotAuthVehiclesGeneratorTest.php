<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Service\Qa\Structure\Element\Text\Custom;

use Dvsa\Olcs\Api\Service\Qa\Structure\Element\ElementGeneratorContext;
use Dvsa\Olcs\Api\Service\Qa\Structure\Element\Text\Custom\TotAuthVehiclesGenerator;
use Dvsa\Olcs\Api\Service\Qa\Structure\Element\Text\Text;
use Dvsa\Olcs\Api\Service\Qa\Structure\Element\Text\TextGenerator;
use Dvsa\Olcs\Api\Service\Qa\Structure\TranslateableText;
use Dvsa\Olcs\Api\Service\Qa\Structure\TranslateableTextParameter;
use Dvsa\Olcs\Api\Service\Qa\Structure\ValidatorList;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Dvsa\Olcs\Api\Service\Qa\Structure\Validator;

/**
 * TotAuthVehiclesGeneratorTest
 *
 * @author Jonathan Thomas <jonathan@opalise.co.uk>
 */
final class TotAuthVehiclesGeneratorTest extends MockeryTestCase
{
    public function testGenerate(): void
    {
        $totAuthVehicles = 14;

        $validator = m::mock(Validator::class);
        $validator->shouldReceive('setParameter')
            ->with('max', $totAuthVehicles)
            ->once()
            ->andReturnNull();

        $validatorList = m::mock(ValidatorList::class);
        $validatorList->expects('getValidatorByRule')
            ->with('LessThan')
            ->andReturn($validator);

        $elementGeneratorContext = m::mock(ElementGeneratorContext::class);
        $qaEntity = m::mock();
        $elementGeneratorContext->expects('getQaEntity')->withNoArgs()->andReturn($qaEntity);
        $licence = m::mock();
        $qaEntity->expects('getLicence')->withNoArgs()->andReturn($licence);
        $licence->expects('getTotAuthVehicles')->withNoArgs()
            ->andReturn($totAuthVehicles);
        $elementGeneratorContext->expects('getValidatorList')->withNoArgs()
            ->andReturn($validatorList);

        $hintTranslateableTextParameter = m::mock(TranslateableTextParameter::class);
        $hintTranslateableTextParameter->shouldReceive('setValue')
            ->with($totAuthVehicles)
            ->once()
            ->andReturnNull();

        $hintTranslateableText = m::mock(TranslateableText::class);
        $hintTranslateableText->expects('getParameter')
            ->with(0)
            ->andReturn($hintTranslateableTextParameter);

        $text = m::mock(Text::class);
        $text->expects('getHint')->withNoArgs()
            ->andReturn($hintTranslateableText);

        $textGenerator = m::mock(TextGenerator::class);
        $textGenerator->expects('generate')
            ->with($elementGeneratorContext)
            ->andReturn($text);

        $totAuthVehiclesGenerator = new TotAuthVehiclesGenerator($textGenerator);

        $this->assertSame(
            $text,
            $totAuthVehiclesGenerator->generate($elementGeneratorContext)
        );
    }
}
