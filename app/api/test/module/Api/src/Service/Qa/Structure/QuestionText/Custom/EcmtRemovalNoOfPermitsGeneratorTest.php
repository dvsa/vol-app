<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Service\Qa\Structure\QuestionText\Custom;

use Dvsa\Olcs\Api\Domain\Repository\FeeType as FeeTypeRepository;
use Dvsa\Olcs\Api\Entity\Fee\FeeType as FeeTypeEntity;
use Dvsa\Olcs\Api\Service\Qa\QaContext;
use Dvsa\Olcs\Api\Service\Qa\Structure\QuestionText\Custom\EcmtRemovalNoOfPermitsGenerator;
use Dvsa\Olcs\Api\Service\Qa\Structure\QuestionText\QuestionText;
use Dvsa\Olcs\Api\Service\Qa\Structure\QuestionText\QuestionTextGenerator;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Dvsa\Olcs\Api\Service\Qa\Structure\TranslateableTextParameter;
use Dvsa\Olcs\Api\Service\Qa\Structure\FilteredTranslateableText;

/**
 * EcmtRemovalNoOfPermitsGeneratorTest
 *
 * @author Jonathan Thomas <jonathan@opalise.co.uk>
 */
final class EcmtRemovalNoOfPermitsGeneratorTest extends MockeryTestCase
{
    public function testGenerate(): void
    {
        $feePerPermit = '18.00';

        $feeTypeEntity = m::mock(FeeTypeEntity::class);

        $translateableTextParameter = m::mock(TranslateableTextParameter::class);
        $translateableTextParameter->shouldReceive('setValue')
            ->with($feePerPermit)
            ->once()
            ->andReturnNull();

        $questionText = m::mock(QuestionText::class);
        $guidance = m::mock(FilteredTranslateableText::class);
        $questionText->expects('getGuidance')->withNoArgs()->andReturn($guidance);
        $translateableText = m::mock();
        $guidance->expects('getTranslateableText')->withNoArgs()->andReturn($translateableText);
        $translateableText->expects('getParameter')
            ->with(0)
            ->andReturn($translateableTextParameter);

        $qaContext = m::mock(QaContext::class);
        $qaEntity = m::mock();
        $qaContext->expects('getQaEntity')->withNoArgs()->andReturn($qaEntity);
        $qaEntity->expects('getFeePerPermit')
            ->with(null, $feeTypeEntity)
            ->andReturn($feePerPermit);

        $questionTextGenerator = m::mock(QuestionTextGenerator::class);
        $questionTextGenerator->expects('generate')
            ->with($qaContext)
            ->andReturn($questionText);

        $feeTypeRepo = m::mock(FeeTypeRepository::class);
        $feeTypeRepo->expects('getLatestByProductReference')
            ->with(FeeTypeEntity::FEE_TYPE_ECMT_REMOVAL_ISSUE_PRODUCT_REF)
            ->andReturn($feeTypeEntity);

        $ecmtRemovalNoOfPermitsGenerator = new EcmtRemovalNoOfPermitsGenerator(
            $questionTextGenerator,
            $feeTypeRepo
        );

        $this->assertSame(
            $questionText,
            $ecmtRemovalNoOfPermitsGenerator->generate($qaContext)
        );
    }
}
