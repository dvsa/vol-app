<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Snapshot\Service\Snapshots\ContinuationReview\Section;

use Doctrine\Common\Collections\ArrayCollection;
use Dvsa\Olcs\Snapshot\Service\Snapshots\ContinuationReview\Section\AbstractReviewServiceServices;
use Dvsa\Olcs\Snapshot\Service\Snapshots\ContinuationReview\Section\BusinessDetailsReviewService;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Dvsa\Olcs\Api\Entity\Licence\ContinuationDetail;
use Dvsa\Olcs\Api\Entity\Licence\Licence;
use Dvsa\Olcs\Api\Entity\Organisation\Organisation;
use Laminas\I18n\Translator\TranslatorInterface;

/**
 * Business details review service test
 */
final class BusinessDetailsReviewServiceTest extends MockeryTestCase
{
    /** @var BusinessDetailsReviewService review service */
    protected $sut;

    #[\Override]
    public function setUp(): void
    {
        $mockTranslator = m::mock(TranslatorInterface::class);

        $abstractReviewServiceServices = m::mock(AbstractReviewServiceServices::class);
        $abstractReviewServiceServices->expects('getTranslator')
            ->withNoArgs()
            ->andReturn($mockTranslator);

        $this->sut = new BusinessDetailsReviewService($abstractReviewServiceServices);
    }

    public function testGetConfigFromData(): void
    {
        $continuationDetail = new ContinuationDetail();

        $tradingNames = new ArrayCollection();

        $tradingName1 = m::mock()
            ->shouldReceive('getName')->withNoArgs()
            ->andReturn('bar1')
            ->once()
            ->getMock();

        $tradingName2 = m::mock()
            ->shouldReceive('getName')->withNoArgs()
            ->andReturn('bar2')
            ->once()
            ->getMock();

        $tradingNames->add($tradingName1);
        $tradingNames->add($tradingName2);

        $mockLicence = m::mock(Licence::class)
            ->shouldReceive('getOrganisation')->withNoArgs()
            ->andReturn(
                m::mock(Organisation::class)
                    ->shouldReceive('getType')->withNoArgs()
                    ->andReturn(
                        m::mock()
                        ->shouldReceive('getId')->withNoArgs()
                        ->andReturn(Organisation::ORG_TYPE_REGISTERED_COMPANY)
                        ->once()
                        ->getMock()
                    )
                    ->once()
                    ->shouldReceive('getCompanyOrLlpNo')->withNoArgs()
                    ->andReturn('12345678')
                    ->once()
                    ->shouldReceive('getName')->withNoArgs()
                    ->andReturn('Foo Ltd')
                    ->once()
                    ->getMock()
            )
            ->once()
            ->shouldReceive('getTradingNames')->withNoArgs()
            ->andReturn($tradingNames)
            ->once()
            ->getMock();

        $continuationDetail->setLicence($mockLicence);

        $expected = [
            [
                ['value' => 'continuation-review-business-details-company_number'],
                ['value' => '12345678', 'header' => true]
            ],
            [
                ['value' => 'continuation-review-business-details-company_name'],
                ['value' => 'Foo Ltd', 'header' => true]
            ],
            [
                ['value' => 'continuation-review-business-details-trading_names'],
                ['value' => 'bar1, bar2', 'header' => true]
            ]
        ];

        $this->assertSame($expected, $this->sut->getConfigFromData($continuationDetail));
    }
}
