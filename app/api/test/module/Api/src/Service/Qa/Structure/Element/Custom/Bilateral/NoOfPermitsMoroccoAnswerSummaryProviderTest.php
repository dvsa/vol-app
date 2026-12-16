<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Service\Qa\Structure\Element\Custom\Bilateral;

use Dvsa\Olcs\Api\Entity\Permits\IrhpPermitApplication;
use Dvsa\Olcs\Api\Service\Qa\QaContext;
use Dvsa\Olcs\Api\Service\Qa\Structure\Element\Custom\Bilateral\NoOfPermitsMoroccoAnswerSummaryProvider;
use Dvsa\Olcs\Api\Service\Qa\Structure\Element\ElementInterface;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;

/**
 * NoOfPermitsMoroccoAnswerSummaryProviderTest
 */
final class NoOfPermitsMoroccoAnswerSummaryProviderTest extends MockeryTestCase
{
    private NoOfPermitsMoroccoAnswerSummaryProvider $sut;

    #[\Override]
    public function setUp(): void
    {
        $this->sut = new NoOfPermitsMoroccoAnswerSummaryProvider();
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
        $permitsRequired = 45;

        $bilateralRequired = [
            IrhpPermitApplication::BILATERAL_MOROCCO_REQUIRED => $permitsRequired
        ];

        $irhpPermitApplication = m::mock(IrhpPermitApplication::class);
        $irhpPermitApplication->expects('getFilteredBilateralRequired')
            ->withNoArgs()
            ->andReturn($bilateralRequired);

        $qaContext = m::mock(QaContext::class);
        $qaContext->expects('getQaEntity')
            ->withNoArgs()
            ->andReturn($irhpPermitApplication);

        $element = m::mock(ElementInterface::class);

        $templateVariables = $this->sut->getTemplateVariables($qaContext, $element, $isSnapshot);

        $this->assertSame(
            ['answer' => $permitsRequired],
            $templateVariables
        );
    }

    public static function dpGetTemplateVariables(): \Iterator
    {
        yield [true];
        yield [false];
    }
}
