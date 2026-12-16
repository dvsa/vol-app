<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Service\Qa\Structure\Element\Custom\CertRoadworthiness;

use Dvsa\Olcs\Api\Entity\Permits\IrhpApplication;
use Dvsa\Olcs\Api\Service\Qa\Structure\Element\Custom\CertRoadworthiness\MotExpiryDate;
use Dvsa\Olcs\Api\Service\Qa\Structure\Element\Custom\CertRoadworthiness\MotExpiryDateFactory;
use Dvsa\Olcs\Api\Service\Qa\Structure\Element\Custom\CertRoadworthiness\MotExpiryDateGenerator;
use Dvsa\Olcs\Api\Service\Qa\Structure\Element\Custom\Common\DateWithThreshold;
use Dvsa\Olcs\Api\Service\Qa\Structure\Element\Custom\Common\DateWithThresholdGenerator;
use Dvsa\Olcs\Api\Service\Qa\Structure\Element\ElementGeneratorContext;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Dvsa\Olcs\Api\Entity\Licence\Licence;

/**
 * MotExpiryDateGeneratorTest
 *
 * @author Jonathan Thomas <jonathan@opalise.co.uk>
 */
final class MotExpiryDateGeneratorTest extends MockeryTestCase
{
    #[\PHPUnit\Framework\Attributes\DataProvider('dpTestGenerate')]
    public function testGenerate(mixed $isSelfservePageContainer, mixed $isNi, mixed $expectedEnableFileUploads): void
    {
        $irhpApplication = m::mock(IrhpApplication::class);
        $licence = m::mock(Licence::class);
        $irhpApplication->shouldReceive('getLicence')->withNoArgs()->zeroOrMoreTimes()->andReturn($licence);
        $licence->shouldReceive('isNi')
            ->withNoArgs()
            ->andReturn($isNi);

        $elementGeneratorContext = m::mock(ElementGeneratorContext::class);
        $elementGeneratorContext->expects('getQaEntity')
            ->withNoArgs()
            ->andReturn($irhpApplication);
        $elementGeneratorContext->expects('isSelfservePageContainer')
            ->withNoArgs()
            ->andReturn($isSelfservePageContainer);

        $dateWithThreshold = m::mock(DateWithThreshold::class);

        $dateWithThresholdGenerator = m::mock(DateWithThresholdGenerator::class);
        $dateWithThresholdGenerator->shouldReceive('generate')
            ->with($elementGeneratorContext, 'P14M')
            ->once()
            ->andReturn($dateWithThreshold);

        $motExpiryDate = m::mock(MotExpiryDate::class);

        $motExpiryDateFactory = m::mock(MotExpiryDateFactory::class);
        $motExpiryDateFactory->shouldReceive('create')
            ->with($expectedEnableFileUploads, $dateWithThreshold)
            ->once()
            ->andReturn($motExpiryDate);

        $motExpiryDateGenerator = new MotExpiryDateGenerator($motExpiryDateFactory, $dateWithThresholdGenerator);

        $this->assertSame(
            $motExpiryDate,
            $motExpiryDateGenerator->generate($elementGeneratorContext)
        );
    }

    public static function dpTestGenerate(): \Iterator
    {
        yield [false, false, false];
        yield [false, true, false];
        yield [true, false, false];
        yield [true, true, true];
    }
}
