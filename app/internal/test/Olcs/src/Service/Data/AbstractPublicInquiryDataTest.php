<?php

declare(strict_types=1);

namespace OlcsTest\Service\Data;

use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Olcs\Service\Data\AbstractPublicInquiryData;
use Common\Service\Data\Licence;
use Common\Service\Data\Application;

#[\PHPUnit\Framework\Attributes\CoversClass(\Olcs\Service\Data\AbstractPublicInquiryData::class)]
final class AbstractPublicInquiryDataTest extends MockeryTestCase
{
    public const int LIC_ID = 9999;
    public const int APP_ID = 8888;

    /** @var  m\MockInterface | AbstractPublicInquiryData */
    private $sut;

    #[\Override]
    public function setUp(): void
    {
        $this->sut = m::mock(AbstractPublicInquiryData::class)
            ->makePartial()
            ->shouldAllowMockingProtectedMethods();
    }

    public function testFetchListOptionsLicGoodsOrPsvIsNullAndAppIdIsNull(): void
    {
        $this->sut->shouldReceive('getLicenceContext')->withNoArgs()
            ->once()
            ->andReturn(
                [
                    'unit_LicCtxKey' => 'unit_LicCtxVal',
                ]
            );

        $licData = [
            'applications' => [
                0 => [
                    'id' => self::APP_ID,
                ],
            ],
        ];

        $licenceService = m::mock(Licence::class);
        $this->sut->shouldReceive('getLicenceService')->withNoArgs()->twice()->andReturn($licenceService);
        $licenceService->shouldReceive('getId')->withNoArgs()->once()->andReturn(self::LIC_ID);
        $licenceService->shouldReceive('fetchLicenceData')
            ->once()
            ->with(self::LIC_ID)
            ->andReturn($licData);
        $applicationService = m::mock(Application::class);
        $this->sut->shouldReceive('getApplicationService')->withNoArgs()->twice()->andReturn($applicationService);
        $applicationService->shouldReceive('getId')->withNoArgs()->once()->andReturnNull();
        $applicationService->shouldReceive('setId')->once()->with(self::APP_ID)->andReturnNull();
        $this->sut->shouldReceive('getApplicationContext')->withNoArgs()
            ->once()
            ->andReturn(
                [
                    'goodsOrPsv' => 'unit_AppGoodsAndPsv',
                ]
            );
        $this->sut->shouldReceive('fetchPublicInquiryData')
            ->once()
            ->with(
                [
                    'unit_LicCtxKey' => 'unit_LicCtxVal',
                    'goodsOrPsv' => 'unit_AppGoodsAndPsv',
                ]
            )
            ->andReturn('DATA');

        //  call & check
        $actual = $this->sut->fetchListOptions(null);

        $this->assertSame([], $actual);
    }

    public function testFetchListOptionsEmptyLicenceId(): void
    {
        $expectPubInqData = ['DATA'];
        $ctx = [
            'unit_CtxKey' => 'unit_CtxValue',
        ];

        $this->sut->shouldReceive('getLicenceContext')->withNoArgs()
            ->once()
            ->andReturn(
                [
                    'unit_LicCtxKey' => 'unit_LicCtxVal',
                ]
            );
        $licenceService = m::mock(Licence::class);
        $this->sut->expects('getLicenceService')->withNoArgs()->andReturn($licenceService);
        $licenceService->shouldReceive('getId')->withNoArgs()->once()->andReturn(null);
        $this->sut->shouldReceive('fetchPublicInquiryData')
            ->once()
            ->with(
                [
                    'unit_CtxKey' => 'unit_CtxValue',
                    'unit_LicCtxKey' => 'unit_LicCtxVal',
                    'goodsOrPsv' => 'NULL',
                ]
            )
            ->andReturn($expectPubInqData);
        $this->sut->shouldReceive('formatData')->once()->with($expectPubInqData)->andReturn('EXPECT');

        //  call & check
        $actual = $this->sut->fetchListOptions($ctx);

        $this->assertSame('EXPECT', $actual);
    }

    public function testFetchListOptionsEmptyLicenceIdUseGroup(): void
    {
        $expectPubInqData = ['DATA'];

        $this->sut->shouldReceive('getLicenceContext')->withNoArgs()
            ->once()
            ->andReturn(
                [
                    'unit_LicCtxKey' => 'unit_LicCtxVal',
                ]
            );
        $licenceService = m::mock(Licence::class);
        $this->sut->expects('getLicenceService')->withNoArgs()->andReturn($licenceService);
        $licenceService->shouldReceive('getId')->withNoArgs()->once()->andReturn(null);
        $this->sut->shouldReceive('fetchPublicInquiryData')
            ->once()
            ->with(
                [
                    'unit_LicCtxKey' => 'unit_LicCtxVal',
                    'goodsOrPsv' => 'NULL',
                ]
            )
            ->andReturn($expectPubInqData);
        $this->sut->shouldReceive('formatDataForGroups')->once()->with($expectPubInqData)->andReturn('EXPECT');

        //  call & check
        $actual = $this->sut->fetchListOptions(null, true);

        $this->assertSame('EXPECT', $actual);
    }
}
