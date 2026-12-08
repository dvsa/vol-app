<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Snapshot\Service\Snapshots\ContinuationReview\Section;

use Dvsa\Olcs\Snapshot\Service\Snapshots\ContinuationReview\Section\AbstractReviewServiceServices;
use Dvsa\Olcs\Snapshot\Service\Snapshots\ContinuationReview\Section\TypeOfLicenceReviewService;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Dvsa\Olcs\Api\Entity\Licence\ContinuationDetail;
use Dvsa\Olcs\Api\Entity\Licence\Licence;
use Laminas\I18n\Translator\TranslatorInterface;
use Dvsa\Olcs\Api\Entity\System\RefData;

/**
 * Type of licence review service test
 */
final class TypeOfLicenceReviewServiceTest extends MockeryTestCase
{
    /** @var  TypeOfLicence review service */
    protected $sut;

    #[\Override]
    public function setUp(): void
    {
        $mockTranslator = m::mock(TranslatorInterface::class);

        $abstractReviewServiceServices = m::mock(AbstractReviewServiceServices::class);
        $abstractReviewServiceServices->expects('getTranslator')
            ->withNoArgs()
            ->andReturn($mockTranslator);

        $this->sut = new TypeOfLicenceReviewService($abstractReviewServiceServices);
    }

    public function testGetConfigFromDataGb(): void
    {
        $gbContinuationDetail = new ContinuationDetail();

        $mockLicenceGb = m::mock(Licence::class)
            ->shouldReceive('getNiFlag')->withNoArgs()
            ->andReturn('N')
            ->once()
            ->shouldReceive('getOperatorType')->withNoArgs()
            ->andReturn('Goods')
            ->once()
            ->shouldReceive('getOperatorLocation')->withNoArgs()
            ->andReturn('Great Britain')
            ->once()
            ->shouldReceive('getLicenceType')->withNoArgs()
            ->andReturn(
                m::mock(RefData::class)
                    ->shouldReceive('getDescription')->withNoArgs()
                    ->andReturn('foo')
                    ->once()
                    ->getMock()
            )
            ->once()
            ->getMock();

        $gbContinuationDetail->setLicence($mockLicenceGb);

        $expected = [
            [
                ['value' => 'continuation-review-operator-location'],
                ['value' => 'Great Britain', 'header' => true]
            ],
            [
                ['value' => 'continuation-review-operator-type'],
                ['value' => 'Goods', 'header' => true]
            ],
            [
                ['value' => 'continuation-review-licence-type'],
                ['value' => 'foo', 'header' => true]
            ]
        ];

        $this->assertSame($expected, $this->sut->getConfigFromData($gbContinuationDetail));
    }

    public function testGetConfigFromDataNi(): void
    {
        $niContinuationDetail = new ContinuationDetail();

        $mockLicenceNi = m::mock(Licence::class)
            ->shouldReceive('getNiFlag')->withNoArgs()
            ->andReturn('Y')
            ->once()
            ->shouldReceive('getOperatorLocation')->withNoArgs()
            ->andReturn('Northern Ireland')
            ->once()
            ->shouldReceive('getLicenceType')->withNoArgs()
            ->andReturn(
                m::mock(RefData::class)
                    ->shouldReceive('getDescription')->withNoArgs()
                    ->andReturn('foo')
                    ->once()
                    ->getMock()
            )
            ->once()
            ->getMock();

        $niContinuationDetail->setLicence($mockLicenceNi);

        $expected = [
            [
                ['value' => 'continuation-review-operator-location'],
                ['value' => 'Northern Ireland', 'header' => true]
            ],
            [
                ['value' => 'continuation-review-licence-type'],
                ['value' => 'foo', 'header' => true]
            ]
        ];

        $this->assertSame($expected, $this->sut->getConfigFromData($niContinuationDetail));
    }
}
