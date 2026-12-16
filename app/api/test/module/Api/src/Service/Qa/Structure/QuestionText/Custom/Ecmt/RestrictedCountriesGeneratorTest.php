<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Service\Qa\Structure\QuestionText\Custom\Ecmt;

use Dvsa\Olcs\Api\Entity\ContactDetails\Country as CountryEntity;
use Dvsa\Olcs\Api\Entity\Generic\ApplicationPathGroup as ApplicationPathGroupEntity;
use Dvsa\Olcs\Api\Entity\Permits\IrhpApplication as IrhpApplicationEntity;
use Dvsa\Olcs\Api\Entity\Permits\IrhpPermitStock as IrhpPermitStockEntity;
use Dvsa\Olcs\Api\Entity\Permits\IrhpPermitType as IrhpPermitTypeEntity;
use Dvsa\Olcs\Api\Service\Qa\QaContext;
use Dvsa\Olcs\Api\Service\Qa\Structure\QuestionText\Custom\Ecmt\RestrictedCountriesGenerator;
use Dvsa\Olcs\Api\Service\Qa\Structure\QuestionText\QuestionText;
use Dvsa\Olcs\Api\Service\Qa\Structure\QuestionText\QuestionTextGenerator;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use RuntimeException;
use Dvsa\Olcs\Api\Service\Qa\Structure\TranslateableText;
use Dvsa\Olcs\Api\Service\Qa\Structure\FilteredTranslateableText;

/**
 * RestrictedCountriesGeneratorTest
 *
 * @author Jonathan Thomas <jonathan@opalise.co.uk>
 */
final class RestrictedCountriesGeneratorTest extends MockeryTestCase
{
    public const int ECMT_ANNUAL_APP_PATH_GROUP_ID = 8;

    private IrhpApplicationEntity&m\MockInterface $irhpApplicationEntity;

    private QaContext&m\MockInterface $qaContext;

    private IrhpPermitStockEntity&m\MockInterface $irhpPermitStockEntity;

    private QuestionTextGenerator&m\MockInterface $questionTextGenerator;

    private RestrictedCountriesGenerator $restrictedCountriesGenerator;

    #[\Override]
    public function setUp(): void
    {
        $this->irhpApplicationEntity = m::mock(IrhpApplicationEntity::class);

        $this->qaContext = m::mock(QaContext::class);
        $this->qaContext->expects('getQaEntity')
            ->withNoArgs()
            ->andReturn($this->irhpApplicationEntity);

        $this->irhpPermitStockEntity = m::mock(IrhpPermitStockEntity::class);
        $this->irhpApplicationEntity->shouldReceive('getAssociatedStock')
            ->withNoArgs()
            ->andReturn($this->irhpPermitStockEntity);

        $this->questionTextGenerator = m::mock(QuestionTextGenerator::class);

        $this->restrictedCountriesGenerator = new RestrictedCountriesGenerator($this->questionTextGenerator);
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpGenerate')]
    public function testGenerate(
        mixed $irhpPermitTypeId,
        mixed $applicationPathGroupId,
        mixed $excludedRestrictedCountryIds,
        mixed $expectedQuestionKey,
        mixed $expectedQuestionSummaryKey,
        mixed $expectedGuidanceKey
    ): void {
        $irhpPermitType = m::mock(IrhpPermitTypeEntity::class);
        $this->irhpApplicationEntity->expects('getIrhpPermitType')->withNoArgs()->andReturn($irhpPermitType);
        $irhpPermitType->expects('getId')
            ->withNoArgs()
            ->andReturn($irhpPermitTypeId);

        $applicationPathGroup = m::mock(ApplicationPathGroupEntity::class);
        $this->irhpPermitStockEntity
            ->expects('getApplicationPathGroup')
            ->withNoArgs()
            ->andReturn($applicationPathGroup);
        $applicationPathGroup->expects('getId')
            ->withNoArgs()
            ->andReturn($applicationPathGroupId);
        $this->irhpPermitStockEntity->expects('getExcludedRestrictedCountryIds')
            ->withNoArgs()
            ->andReturn($excludedRestrictedCountryIds);

        $questionTranslateableText = m::mock(TranslateableText::class);
        $questionTranslateableText->shouldReceive('setKey')
            ->with($expectedQuestionKey)
            ->once()
            ->andReturnNull();

        $questionSummaryTranslateableText = m::mock(TranslateableText::class);
        $questionSummaryTranslateableText->shouldReceive('setKey')
            ->with($expectedQuestionSummaryKey)
            ->once()
            ->andReturnNull();

        $guidanceTranslateableText = m::mock(TranslateableText::class);
        $guidanceTranslateableText->shouldReceive('setKey')
            ->with($expectedGuidanceKey)
            ->once()
            ->andReturnNull();

        $questionText = m::mock(QuestionText::class);
        $question = m::mock(FilteredTranslateableText::class);
        $questionText->expects('getQuestion')->withNoArgs()->andReturn($question);
        $question->expects('getTranslateableText')
            ->withNoArgs()
            ->andReturn($questionTranslateableText);
        $questionSummary = m::mock(FilteredTranslateableText::class);
        $questionText->expects('getQuestionSummary')->withNoArgs()->andReturn($questionSummary);
        $questionSummary->expects('getTranslateableText')
            ->withNoArgs()
            ->andReturn($questionSummaryTranslateableText);
        $guidance = m::mock(FilteredTranslateableText::class);
        $questionText->expects('getGuidance')->withNoArgs()->andReturn($guidance);
        $guidance->expects('getTranslateableText')
            ->withNoArgs()
            ->andReturn($guidanceTranslateableText);

        $this->questionTextGenerator->expects('generate')
            ->with($this->qaContext)
            ->andReturn($questionText);

        $this->assertSame(
            $questionText,
            $this->restrictedCountriesGenerator->generate($this->qaContext)
        );
    }

    public static function dpGenerate(): \Iterator
    {
        yield [
            IrhpPermitTypeEntity::IRHP_PERMIT_TYPE_ID_ECMT,
            self::ECMT_ANNUAL_APP_PATH_GROUP_ID,
            [],
            'qanda.ecmt-annual.restricted-countries.question',
            'qanda.ecmt-annual.restricted-countries.question-summary',
            'qanda.ecmt-annual.restricted-countries.guidance',
        ];
        yield [
            IrhpPermitTypeEntity::IRHP_PERMIT_TYPE_ID_ECMT,
            self::ECMT_ANNUAL_APP_PATH_GROUP_ID,
            [CountryEntity::ID_AUSTRIA],
            'qanda.ecmt-annual.restricted-countries.question.without.AT',
            'qanda.ecmt-annual.restricted-countries.question-summary.without.AT',
            'qanda.ecmt-annual.restricted-countries.guidance',
        ];
        yield [
            IrhpPermitTypeEntity::IRHP_PERMIT_TYPE_ID_ECMT,
            self::ECMT_ANNUAL_APP_PATH_GROUP_ID,
            [CountryEntity::ID_AUSTRIA, CountryEntity::ID_GERMANY],
            'qanda.ecmt-annual.restricted-countries.question.without.AT.DE',
            'qanda.ecmt-annual.restricted-countries.question-summary.without.AT.DE',
            'qanda.ecmt-annual.restricted-countries.guidance',
        ];
        yield [
            IrhpPermitTypeEntity::IRHP_PERMIT_TYPE_ID_ECMT_SHORT_TERM,
            ApplicationPathGroupEntity::ECMT_SHORT_TERM_2020_APSG_WITHOUT_SECTORS_ID,
            [],
            'qanda.ecmt-short-term.restricted-countries.question.ecmt-short-term-2020-apsg-without-sectors',
            'qanda.ecmt-short-term.restricted-countries.question-summary.ecmt-short-term-2020-apsg-without-sectors',
            'qanda.ecmt-short-term.restricted-countries.guidance',
        ];
        yield [
            IrhpPermitTypeEntity::IRHP_PERMIT_TYPE_ID_ECMT_SHORT_TERM,
            ApplicationPathGroupEntity::ECMT_SHORT_TERM_2020_APSG_WITH_SECTORS_ID,
            [],
            'qanda.ecmt-short-term.restricted-countries.question',
            'qanda.ecmt-short-term.restricted-countries.question-summary',
            'qanda.ecmt-short-term.restricted-countries.guidance',
        ];
        yield [
            IrhpPermitTypeEntity::IRHP_PERMIT_TYPE_ID_ECMT_SHORT_TERM,
            ApplicationPathGroupEntity::ECMT_SHORT_TERM_2020_APGG,
            [],
            'qanda.ecmt-short-term.restricted-countries.question',
            'qanda.ecmt-short-term.restricted-countries.question-summary',
            'qanda.ecmt-short-term.restricted-countries.guidance',
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpGenerateExceptionOnUnsupportedType')]
    public function testGenerateExceptionOnUnsupportedType(mixed $irhpPermitTypeId): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('This question does not support permit type ' . $irhpPermitTypeId);

        $irhpPermitType = m::mock(IrhpPermitTypeEntity::class);
        $this->irhpApplicationEntity->expects('getIrhpPermitType')->withNoArgs()->andReturn($irhpPermitType);
        $irhpPermitType->expects('getId')
            ->withNoArgs()
            ->andReturn($irhpPermitTypeId);

        $this->restrictedCountriesGenerator->generate($this->qaContext);
    }

    public static function dpGenerateExceptionOnUnsupportedType(): \Iterator
    {
        yield [IrhpPermitTypeEntity::IRHP_PERMIT_TYPE_ID_ECMT_REMOVAL];
        yield [IrhpPermitTypeEntity::IRHP_PERMIT_TYPE_ID_BILATERAL];
        yield [IrhpPermitTypeEntity::IRHP_PERMIT_TYPE_ID_MULTILATERAL];
        yield [IrhpPermitTypeEntity::IRHP_PERMIT_TYPE_ID_CERT_ROADWORTHINESS_VEHICLE];
        yield [IrhpPermitTypeEntity::IRHP_PERMIT_TYPE_ID_CERT_ROADWORTHINESS_TRAILER];
    }
}
