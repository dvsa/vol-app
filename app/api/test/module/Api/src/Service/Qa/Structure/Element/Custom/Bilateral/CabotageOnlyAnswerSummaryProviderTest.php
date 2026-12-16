<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Service\Qa\Structure\Element\Custom\Bilateral;

use Dvsa\Olcs\Api\Service\Qa\QaContext;
use Dvsa\Olcs\Api\Service\Qa\Structure\Element\Custom\Bilateral\CabotageOnlyAnswerSummaryProvider;
use Dvsa\Olcs\Api\Service\Qa\Structure\Element\ElementInterface;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;

/**
 * CabotageOnlyAnswerSummaryProviderTest
 */
final class CabotageOnlyAnswerSummaryProviderTest extends MockeryTestCase
{
    private CabotageOnlyAnswerSummaryProvider $sut;

    #[\Override]
    public function setUp(): void
    {
        $this->sut = new CabotageOnlyAnswerSummaryProvider();
    }

    public function testGetTemplateName(): void
    {
        $this->assertSame(
            'generic',
            $this->sut->getTemplateName()
        );
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpGetTemplateVariables')]
    public function testGetTemplateVariables(mixed $isSnapshot): void
    {
        $qaContext = m::mock(QaContext::class);
        $element = m::mock(ElementInterface::class);

        $templateVariables = $this->sut->getTemplateVariables($qaContext, $element, $isSnapshot);

        $this->assertSame(
            ['answer' => 'qanda.bilaterals.cabotage.yes-answer'],
            $templateVariables
        );
    }

    public static function dpGetTemplateVariables(): \Iterator
    {
        yield [true];
        yield [false];
    }
}
