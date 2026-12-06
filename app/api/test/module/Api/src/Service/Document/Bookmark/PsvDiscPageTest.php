<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Service\Document\Bookmark;

use Dvsa\Olcs\Api\Domain\RepositoryServiceManager;
use Dvsa\Olcs\Api\Domain\Repository\SystemParameter as SystemParameterRepo;
use Dvsa\Olcs\Api\Entity\System\SystemParameter;
use Dvsa\Olcs\Api\Service\Document\Bookmark\PsvDiscPage;
use Dvsa\Olcs\Api\Service\Document\Parser\RtfParser;
use Mockery as m;

/**
 * Disc list test
 *
 * @author Nick Payne <nick.payne@valtech.co.uk>
 */
final class PsvDiscPageTest extends m\Adapter\Phpunit\MockeryTestCase
{
    public function testGetQuery(): void
    {
        $bookmark = new PsvDiscPage();
        $query = $bookmark->getQuery([123, 456]);

        $this->assertCount(2, $query);

        $this->assertInstanceOf(\Dvsa\Olcs\Transfer\Query\QueryInterface::class, $query[0]);
        $this->assertInstanceOf(\Dvsa\Olcs\Transfer\Query\QueryInterface::class, $query[1]);
    }

    public function testRenderWithNoData(): void
    {
        $parser = new RtfParser();
        $bookmark = new PsvDiscPage();
        $bookmark->setData([]);
        $bookmark->setParser($parser);

        $result = $bookmark->render();

        $this->assertEquals('', $result);
    }

    public function testRenderWithSixDiscsStillReturnsFullPage(): void
    {
        $data = [
            [
                'isCopy' => 'N',
                'discNo' => 1,
                'licence' => [
                    'organisation' => [
                        'name' => 'A short org name'
                    ],
                    'licNo' => 'L1234',
                    'inForceDate' => '2013-11-01',
                    'expiryDate' => '2014-10-03'
                ]
            ],
            /**
             * Data set 2: is a copy, long org name, no expiry date
             */
            [
                'isCopy' => 'Y',
                'discNo' => 2,
                'licence' => [
                    'organisation' => [
                        'name' => 'An extremely long org name which will split over multiple lines'
                    ],
                    'licNo' => 'L3143',
                    'inForceDate' => null,
                    'expiryDate' => null
                ]
            ]
        ];

        $parser = m::mock(RtfParser::class)->makePartial();

        $expectedRowOne = [
            'PSV1_TITLE' => '',
            'PSV1_DISC_NO' => 1,
            'PSV1_LINE1' => 'A short org name',
            'PSV1_LINE2' => '',
            'PSV1_LINE3' => '',
            'PSV1_LICENCE' => 'L1234',
            'PSV1_VALID_DATE' => '01-11-2013',
            'PSV1_EXPIRY_DATE' => '03-10-2014',

            'PSV2_TITLE' => 'COPY',
            'PSV2_DISC_NO' => 2,
            'PSV2_LINE1' => 'An extremely long org n',
            'PSV2_LINE2' => 'ame which will split ov',
            'PSV2_LINE3' => 'er multiple lines',
            'PSV2_LICENCE' => 'L3143',
            'PSV2_VALID_DATE' => 'N/A',
            'PSV2_EXPIRY_DATE' => 'N/A',

            'PSV3_TITLE' => 'XXXXXXXXXX',
            'PSV3_DISC_NO' => 'XXXXXX',
            'PSV3_LINE1' => 'XXXXXXXXXX',
            'PSV3_LINE2' => 'XXXXXXXXXX',
            'PSV3_LINE3' => 'XXXXXXXXXX',
            'PSV3_LICENCE' => 'XXXXXXXXXX',
            'PSV3_VALID_DATE' => 'XXXXXXXXXX',
            'PSV3_EXPIRY_DATE' => 'XXXXXXXXXX',

            'PSV4_TITLE' => 'XXXXXXXXXX',
            'PSV4_DISC_NO' => 'XXXXXX',
            'PSV4_LINE1' => 'XXXXXXXXXX',
            'PSV4_LINE2' => 'XXXXXXXXXX',
            'PSV4_LINE3' => 'XXXXXXXXXX',
            'PSV4_LICENCE' => 'XXXXXXXXXX',
            'PSV4_VALID_DATE' => 'XXXXXXXXXX',
            'PSV4_EXPIRY_DATE' => 'XXXXXXXXXX',

            'PSV5_TITLE' => 'XXXXXXXXXX',
            'PSV5_DISC_NO' => 'XXXXXX',
            'PSV5_LINE1' => 'XXXXXXXXXX',
            'PSV5_LINE2' => 'XXXXXXXXXX',
            'PSV5_LINE3' => 'XXXXXXXXXX',
            'PSV5_LICENCE' => 'XXXXXXXXXX',
            'PSV5_VALID_DATE' => 'XXXXXXXXXX',
            'PSV5_EXPIRY_DATE' => 'XXXXXXXXXX',

            'PSV6_TITLE' => 'XXXXXXXXXX',
            'PSV6_DISC_NO' => 'XXXXXX',
            'PSV6_LINE1' => 'XXXXXXXXXX',
            'PSV6_LINE2' => 'XXXXXXXXXX',
            'PSV6_LINE3' => 'XXXXXXXXXX',
            'PSV6_LICENCE' => 'XXXXXXXXXX',
            'PSV6_VALID_DATE' => 'XXXXXXXXXX',
            'PSV6_EXPIRY_DATE' => 'XXXXXXXXXX'
        ];

        $parser->expects('replace')
            ->with('snippet', $expectedRowOne)
            ->andReturn('foo');

        $bookmark = $this->createPartialMock(\Dvsa\Olcs\Api\Service\Document\Bookmark\PsvDiscPage::class, ['getSnippet']);

        $bookmark->expects($this->atLeastOnce())
            ->method('getSnippet')
            ->willReturn('snippet');

        $bookmark->setData($data);
        $bookmark->setParser($parser);

        $result = $bookmark->render();
        $this->assertEquals('foo', $result);
    }

    public function testRenderWithPinnedLayoutToggleOnIncludesAlignmentTokens(): void
    {
        $data = [[
            'isCopy' => 'N',
            'discNo' => 1,
            'licence' => [
                'organisation' => ['name' => 'Org'],
                'licNo' => 'L1',
                'inForceDate' => '2026-01-01',
                'expiryDate' => '2027-01-01',
            ],
        ]];

        $sysParamRepo = m::mock(SystemParameterRepo::class);
        $sysParamRepo->shouldReceive('fetchIsEnabled')
            ->with(SystemParameter::PSV_DISC_PINNED_LAYOUT)->twice()->andReturn(true);
        $values = [
            SystemParameter::PSV_DISC_ROW_HEIGHT_1 => 5040,
            SystemParameter::PSV_DISC_ROW_HEIGHT_2 => 5040,
            SystemParameter::PSV_DISC_ROW_HEIGHT_3 => 5040,
            SystemParameter::PSV_DISC_LINE_SPACING => 240,
        ];
        $sysParamRepo->shouldReceive('fetchNumericValue')->times(4)
            ->andReturnUsing(static fn (string $key, int $default): int => $values[$key] ?? $default);

        $repoManager = m::mock(RepositoryServiceManager::class);
        $repoManager->shouldReceive('get')->with('SystemParameter')->times(3)->andReturn($sysParamRepo);

        $parser = m::mock(RtfParser::class)->makePartial();
        $parser->expects('replace')
            ->with('snippet', m::on(static fn(array $tokens): bool => isset(
                $tokens['PSV_DISC_ROW_HEIGHT_1'],
                $tokens['PSV_DISC_ROW_HEIGHT_2'],
                $tokens['PSV_DISC_ROW_HEIGHT_3'],
                $tokens['PSV_DISC_LINE_SPACING'],
            ) && $tokens['PSV_DISC_ROW_HEIGHT_1'] === '5040'))
            ->andReturn('rendered');

        $bookmark = $this->createPartialMock(PsvDiscPage::class, ['getSnippet']);
        $bookmark->expects($this->atLeastOnce())->method('getSnippet')->willReturn('snippet');
        $bookmark->setRepoManager($repoManager);
        $bookmark->setData($data);
        $bookmark->setParser($parser);

        $this->assertSame('rendered', $bookmark->render());
    }

    public function testRenderWithPinnedLayoutEmitsPageBreakBetweenPages(): void
    {
        // 12 discs = 2 pages of 6; pinned layout must emit exactly one hard
        // page break between the two page snippets (and none after the last)
        $disc = [
            'isCopy' => 'N',
            'discNo' => 1,
            'licence' => [
                'organisation' => ['name' => 'Org'],
                'licNo' => 'L1',
                'inForceDate' => '2026-01-01',
                'expiryDate' => '2027-01-01',
            ],
        ];
        $data = array_fill(0, 12, $disc);

        $sysParamRepo = m::mock(SystemParameterRepo::class);
        $sysParamRepo->shouldReceive('fetchIsEnabled')
            ->with(SystemParameter::PSV_DISC_PINNED_LAYOUT)->twice()->andReturn(true);
        $sysParamRepo->shouldReceive('fetchNumericValue')->times(4)
            ->andReturnUsing(static fn (string $key, int $default): int => $default);

        $repoManager = m::mock(RepositoryServiceManager::class);
        $repoManager->shouldReceive('get')->with('SystemParameter')->times(3)->andReturn($sysParamRepo);

        $parser = m::mock(RtfParser::class)->makePartial();
        $parser->shouldReceive('replace')->twice()->andReturn('[PAGE]');

        $bookmark = $this->createPartialMock(PsvDiscPage::class, ['getSnippet']);
        $bookmark->expects($this->atLeastOnce())->method('getSnippet')->willReturn('snippet');
        $bookmark->setRepoManager($repoManager);
        $bookmark->setData($data);
        $bookmark->setParser($parser);

        $this->assertSame(
            '[PAGE]' . '\pard\plain\sl-1\slmult0\fs1\pagebb\par ' . '[PAGE]',
            $bookmark->render()
        );
    }

    public function testRenderWithPinnedLayoutToggleOffOmitsAlignmentTokens(): void
    {
        $data = [[
            'isCopy' => 'N',
            'discNo' => 1,
            'licence' => [
                'organisation' => ['name' => 'Org'],
                'licNo' => 'L1',
                'inForceDate' => '2026-01-01',
                'expiryDate' => '2027-01-01',
            ],
        ]];

        $sysParamRepo = m::mock(SystemParameterRepo::class);
        $sysParamRepo->shouldReceive('fetchIsEnabled')
            ->with(SystemParameter::PSV_DISC_PINNED_LAYOUT)->twice()->andReturn(false);

        $repoManager = m::mock(RepositoryServiceManager::class);
        $repoManager->shouldReceive('get')->with('SystemParameter')->twice()->andReturn($sysParamRepo);

        $parser = m::mock(RtfParser::class)->makePartial();
        $parser->expects('replace')
            ->with('snippet', m::on(static fn(array $tokens): bool => !array_key_exists(
                'PSV_DISC_ROW_HEIGHT_1',
                $tokens,
            )))
            ->andReturn('rendered');

        $bookmark = $this->createPartialMock(PsvDiscPage::class, ['getSnippet']);
        $bookmark->expects($this->atLeastOnce())->method('getSnippet')->willReturn('snippet');
        $bookmark->setRepoManager($repoManager);
        $bookmark->setData($data);
        $bookmark->setParser($parser);

        $this->assertSame('rendered', $bookmark->render());
    }
}
