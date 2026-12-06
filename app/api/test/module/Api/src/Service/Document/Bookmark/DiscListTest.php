<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Service\Document\Bookmark;

use Dvsa\Olcs\Api\Domain\RepositoryServiceManager;
use Dvsa\Olcs\Api\Domain\Repository\SystemParameter as SystemParameterRepo;
use Dvsa\Olcs\Api\Entity\System\SystemParameter;
use Dvsa\Olcs\Api\Service\Document\Bookmark\DiscList;
use Dvsa\Olcs\Api\Service\Document\Parser\RtfParser;
use Mockery as m;

/**
 * Disc list test
 *
 * @author Nick Payne <nick.payne@valtech.co.uk>
 */
final class DiscListTest extends m\Adapter\Phpunit\MockeryTestCase
{
    public function testGetQuery(): void
    {
        $bookmark = new DiscList();
        $query = $bookmark->getQuery([123, 456]);

        $this->assertCount(2, $query);
        $this->assertInstanceOf(\Dvsa\Olcs\Transfer\Query\QueryInterface::class, $query[0]);
        $this->assertInstanceOf(\Dvsa\Olcs\Transfer\Query\QueryInterface::class, $query[1]);
    }

    public function testRenderWithNoData(): void
    {
        $parser = new RtfParser();
        $bookmark = new DiscList();
        $bookmark->setData([]);
        $bookmark->setParser($parser);

        $result = $bookmark->render();

        $this->assertEquals('', $result);
    }

    public function testRenderWithTwoDiscsStillReturnsFullPage(): void
    {
        $data = [
            [
                'isCopy' => 'N',
                'discNo' => 1,
                'licenceVehicle' => [
                    'licence' => [
                        'organisation' => [
                            'name' => 'A short org name',
                        ],
                        'tradingNames' => [
                            ['name' => 'org'],
                            ['name' => 'trading'],
                            ['name' => 'names']
                        ],
                        'licNo' => 'L1234',
                        'expiryDate' => '2014-10-03'
                    ],
                    'vehicle' => [
                        'vrm' => 'VRM123'
                    ],
                    'interimApplication' => null
                ],
            ],
            /**
             * Data set 2: is a copy, long org name, no expiry date
             */
            [
                'isCopy' => 'Y',
                'discNo' => 2,
                'licenceVehicle' => [
                    'licence' => [
                        'organisation' => [
                            'name' => 'An extremely long org name which will split over multiple lines',
                        ],
                        'tradingNames' => [],
                        'licNo' => 'L3143',
                        'expiryDate' => null
                    ],
                    'vehicle' => [
                        'vrm' => 'VRM321'
                    ],
                    'interimApplication' => null
                ],
            ],
            [
                'isCopy' => 'N',
                'discNo' => 3,
                'licenceVehicle' => [
                    'licence' => [
                        'organisation' => [
                            'name' => 'A short org name',
                        ],
                        'tradingNames' => [
                            ['name' => 'org'],
                            ['name' => 'trading'],
                            ['name' => 'names']
                        ],
                        'licNo' => 'L1234',
                        'expiryDate' => '2014-10-03'
                    ],
                    'vehicle' => [
                        'vrm' => 'VRM123'
                    ],
                    'interimApplication' => [
                        'id' => 1,
                        'interimStart' => '2014-01-01'
                    ]
                ],
            ],
        ];

        $parser = m::mock(RtfParser::class)->makePartial();

        $expectedRowOne = [
            'DISC1_TITLE' => '',
            'DISC1_DISC_NO' => 1,
            'DISC1_LINE1' => 'A short org name',
            'DISC1_LINE2' => '',
            'DISC1_LINE3' => '',
            'DISC1_LINE4' => 'org, trading, names',
            'DISC1_LINE5' => '',
            'DISC1_LICENCE_ID' => 'L1234',
            'DISC1_VEHICLE_REG' => 'VRM123',
            'DISC1_EXPIRY_DATE' => '03-10-2014',

            'DISC2_TITLE' => 'COPY',
            'DISC2_DISC_NO' => 2,
            'DISC2_LINE1' => 'An extremely long org n',
            'DISC2_LINE2' => 'ame which will split ov',
            'DISC2_LINE3' => 'er multiple lines',
            'DISC2_LINE4' => '',
            'DISC2_LINE5' => '',
            'DISC2_LICENCE_ID' => 'L3143',
            'DISC2_VEHICLE_REG' => 'VRM321',
            'DISC2_EXPIRY_DATE' => 'N/A',

            'ROW_HEIGHT' => 2526
        ];

        $expectedRowTwo = [
            'DISC1_TITLE' => 'INTERIM',
            'DISC1_DISC_NO' => 3,
            'DISC1_LINE1' => 'A short org name',
            'DISC1_LINE2' => '',
            'DISC1_LINE3' => '',
            'DISC1_LINE4' => 'org, trading, names',
            'DISC1_LINE5' => '',
            'DISC1_LICENCE_ID' => 'L1234 START 2014-01-01',
            'DISC1_VEHICLE_REG' => 'VRM123',
            'DISC1_EXPIRY_DATE' => '03-10-2014',

            'DISC2_TITLE' => 'XXXXXXXXXX',
            'DISC2_DISC_NO' => 'XXXXXXXXXX',
            'DISC2_LINE1' => 'XXXXXXXXXX',
            'DISC2_LINE2' => 'XXXXXXXXXX',
            'DISC2_LINE3' => 'XXXXXXXXXX',
            'DISC2_LINE4' => 'XXXXXXXXXX',
            'DISC2_LINE5' => 'XXXXXXXXXX',
            'DISC2_LICENCE_ID' => 'XXXXXXXXXX',
            'DISC2_VEHICLE_REG' => 'XXXXXXXXXX',
            'DISC2_EXPIRY_DATE' => 'XXXXXXXXXX',

            'ROW_HEIGHT' => 2526
        ];

        $expectedRowThree = [
            'DISC1_TITLE' => 'XXXXXXXXXX',
            'DISC1_DISC_NO' => 'XXXXXXXXXX',
            'DISC1_LINE1' => 'XXXXXXXXXX',
            'DISC1_LINE2' => 'XXXXXXXXXX',
            'DISC1_LINE3' => 'XXXXXXXXXX',
            'DISC1_LINE4' => 'XXXXXXXXXX',
            'DISC1_LINE5' => 'XXXXXXXXXX',
            'DISC1_LICENCE_ID' => 'XXXXXXXXXX',
            'DISC1_VEHICLE_REG' => 'XXXXXXXXXX',
            'DISC1_EXPIRY_DATE' => 'XXXXXXXXXX',

            'DISC2_TITLE' => 'XXXXXXXXXX',
            'DISC2_DISC_NO' => 'XXXXXXXXXX',
            'DISC2_LINE1' => 'XXXXXXXXXX',
            'DISC2_LINE2' => 'XXXXXXXXXX',
            'DISC2_LINE3' => 'XXXXXXXXXX',
            'DISC2_LINE4' => 'XXXXXXXXXX',
            'DISC2_LINE5' => 'XXXXXXXXXX',
            'DISC2_LICENCE_ID' => 'XXXXXXXXXX',
            'DISC2_VEHICLE_REG' => 'XXXXXXXXXX',
            'DISC2_EXPIRY_DATE' => 'XXXXXXXXXX',

            'ROW_HEIGHT' => 359
        ];

        $parser->expects('replace')
            ->with('snippet', $expectedRowOne)
            ->andReturn('foo');

        $parser->expects('replace')
            ->with('snippet', $expectedRowTwo)
            ->andReturn('bar');

        $parser->expects('replace')
            ->with('snippet', $expectedRowThree)
            ->andReturn('baz');

        $bookmark = $this->createPartialMock(\Dvsa\Olcs\Api\Service\Document\Bookmark\DiscList::class, ['getSnippet']);

        $bookmark->expects($this->atLeastOnce())
            ->method('getSnippet')
            ->willReturn('snippet');

        $bookmark->setData($data);
        $bookmark->setParser($parser);

        $result = $bookmark->render();
        $this->assertEquals('foobarbaz', $result);
    }

    public function testRenderWithPinnedLayoutToggleOnIncludesAlignmentTokens(): void
    {
        $data = [[
            'isCopy' => 'N',
            'discNo' => 1,
            'licenceVehicle' => [
                'licence' => [
                    'organisation' => ['name' => 'Org'],
                    'tradingNames' => [],
                    'licNo' => 'L1',
                    'expiryDate' => '2027-01-01',
                ],
                'vehicle' => ['vrm' => 'VRM1'],
                'interimApplication' => null,
            ],
        ]];

        $sysParamRepo = m::mock(SystemParameterRepo::class);
        $sysParamRepo->shouldReceive('fetchIsEnabled')
            ->with(SystemParameter::GOODS_DISC_PINNED_LAYOUT)->twice()->andReturn(true);
        $values = [
            SystemParameter::GOODS_DISC_LINE_SPACING => 260,
            SystemParameter::GOODS_DISC_LAST_ROW_HEIGHT => 400,
            SystemParameter::GOODS_DISC_ROW_HEIGHT => 2600,
        ];
        $sysParamRepo->shouldReceive('fetchNumericValue')->times(4)
            ->andReturnUsing(static fn (string $key, int $default): int => $values[$key] ?? $default);

        $repoManager = m::mock(RepositoryServiceManager::class);
        $repoManager->shouldReceive('get')->with('SystemParameter')->times(6)->andReturn($sysParamRepo);

        $parser = m::mock(RtfParser::class);
        $parser->shouldReceive('replace')
            ->with('snippet', m::on(static fn(array $tokens): bool => ($tokens['LINE_SPACING'] ?? null) === '260'
                && in_array($tokens['ROW_HEIGHT'] ?? null, [2600, 400], true)))
            ->times(3)
            ->andReturn('chunk');

        $bookmark = $this->createPartialMock(DiscList::class, ['getSnippet']);
        $bookmark->expects($this->atLeastOnce())->method('getSnippet')->willReturn('snippet');
        $bookmark->setRepoManager($repoManager);
        $bookmark->setData($data);
        $bookmark->setParser($parser);

        $this->assertSame('chunkchunkchunk', $bookmark->render());
    }

    public function testRenderWithPinnedLayoutEmitsPageBreakBetweenPages(): void
    {
        // 12 discs = 6 row chunks = 2 pages of 3 chunks; pinned layout must
        // emit exactly one hard page break between the two page groups
        $disc = [
            'isCopy' => 'N',
            'discNo' => 1,
            'licenceVehicle' => [
                'licence' => [
                    'organisation' => ['name' => 'Org'],
                    'tradingNames' => [],
                    'licNo' => 'L1',
                    'expiryDate' => '2027-01-01',
                ],
                'vehicle' => ['vrm' => 'VRM1'],
                'interimApplication' => null,
            ],
        ];
        $data = array_fill(0, 12, $disc);

        $sysParamRepo = m::mock(SystemParameterRepo::class);
        $sysParamRepo->shouldReceive('fetchIsEnabled')
            ->with(SystemParameter::GOODS_DISC_PINNED_LAYOUT)->twice()->andReturn(true);
        $sysParamRepo->shouldReceive('fetchNumericValue')->times(7)
            ->andReturnUsing(static fn (string $key, int $default): int => $default);

        $repoManager = m::mock(RepositoryServiceManager::class);
        $repoManager->shouldReceive('get')->with('SystemParameter')->times(9)->andReturn($sysParamRepo);

        $parser = m::mock(RtfParser::class);
        $parser->shouldReceive('replace')->times(6)->andReturn('[ROW]');

        $bookmark = $this->createPartialMock(DiscList::class, ['getSnippet']);
        $bookmark->expects($this->atLeastOnce())->method('getSnippet')->willReturn('snippet');
        $bookmark->setRepoManager($repoManager);
        $bookmark->setData($data);
        $bookmark->setParser($parser);

        $this->assertSame(
            str_repeat('[ROW]', 3) . '\pard\plain\sl-1\slmult0\fs1\pagebb\par ' . str_repeat('[ROW]', 3),
            $bookmark->render()
        );
    }

    public function testRenderWithPinnedLayoutToggleOffOmitsAlignmentTokens(): void
    {
        $data = [[
            'isCopy' => 'N',
            'discNo' => 1,
            'licenceVehicle' => [
                'licence' => [
                    'organisation' => ['name' => 'Org'],
                    'tradingNames' => [],
                    'licNo' => 'L1',
                    'expiryDate' => '2027-01-01',
                ],
                'vehicle' => ['vrm' => 'VRM1'],
                'interimApplication' => null,
            ],
        ]];

        $sysParamRepo = m::mock(SystemParameterRepo::class);
        $sysParamRepo->shouldReceive('fetchIsEnabled')
            ->with(SystemParameter::GOODS_DISC_PINNED_LAYOUT)->twice()->andReturn(false);

        $repoManager = m::mock(RepositoryServiceManager::class);
        $repoManager->shouldReceive('get')->with('SystemParameter')->twice()->andReturn($sysParamRepo);

        // Render with 1 real disc gets padded to 6 placeholders, so the
        // parser is invoked once per (PER_ROW = 2) chunk i.e. 3 times. Each
        // chunk should carry ROW_HEIGHT (legacy constant) and no
        // LINE_SPACING when the toggle is off.
        $parser = m::mock(RtfParser::class);
        $parser->shouldReceive('replace')
            ->with('snippet', m::on(static function (array $tokens): bool {
                if (array_key_exists('LINE_SPACING', $tokens)) {
                    return false;
                }
                return in_array($tokens['ROW_HEIGHT'] ?? null, [DiscList::ROW_HEIGHT, DiscList::LAST_ROW_HEIGHT], true);
            }))
            ->times(3)
            ->andReturn('chunk');

        $bookmark = $this->createPartialMock(DiscList::class, ['getSnippet']);
        $bookmark->expects($this->atLeastOnce())->method('getSnippet')->willReturn('snippet');
        $bookmark->setRepoManager($repoManager);
        $bookmark->setData($data);
        $bookmark->setParser($parser);

        $this->assertSame('chunkchunkchunk', $bookmark->render());
    }
}
