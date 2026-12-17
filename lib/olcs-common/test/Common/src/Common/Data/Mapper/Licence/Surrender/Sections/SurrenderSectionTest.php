<?php

declare(strict_types=1);

namespace CommonTest\Common\Data\Mapper\Licence\Surrender\Sections;

use Common\Data\Mapper\Licence\Surrender\Sections\SurrenderSection;
use Common\RefData;
use Common\Service\Helper\TranslationHelperService;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Mockery as m;
use Laminas\Mvc\Controller\Plugin\Url;

final class SurrenderSectionTest extends MockeryTestCase
{
    private TranslationHelperService&m\MockInterface $mockTranslator;

    private Url&m\MockInterface $mockUrlHelper;


    #[\Override]
    protected function setUp(): void
    {
        $this->mockTranslator = m::mock(TranslationHelperService::class);
        $this->mockUrlHelper = m::mock(Url::class);
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('surrenderDiscs')]
    public function testDiscsSurrenderSection($data, $expected): void
    {
        $mockSurrender = ['surrender' => $data];
        $this->mockTranslator->expects('translate')->with('DISCHEADING')->andReturn('DISCHEADING');
        $this->mockTranslator->expects('translate')->with('licence.surrender.review.label.discs.possession')->andReturn($expected[0]['label']);
        $this->mockTranslator->expects('translate')->with('licence.surrender.review.label.discs.lost')->andReturn($expected[1]['label']);
        $this->mockTranslator->expects('translate')->with('licence.surrender.review.label.discs.stolen')->andReturn($expected[2]['label']);
        $this->mockUrlHelper->shouldReceive('fromRoute')->with('licence/surrender/current-discs/review/GET', [], [], true)->times(4)->andReturn('discBackLInk');

        $sut = new SurrenderSection(
            $mockSurrender,
            $this->mockUrlHelper,
            $this->mockTranslator,
            SurrenderSection::DISC_SECTION
        );
        $sut->setHeading('DISCHEADING');
        $sut->setDisplayChangeLinkInHeading(true);

        $expected = [
            'sectionHeading' => 'DISCHEADING',
            'changeLinkInHeading' => true,
            'change' => ['sectionLink' => 'discBackLInk'],
            'questions' => $expected
        ];
        $this->assertSame($expected, $sut->makeSection());
    }

    /**
     * @return \Iterator<(int | string), array<array<(array<(array<(string | null)> | string | true)> | int | string | null)>>>
     *
     * @psalm-return array{DestroyedDiscs: list{array{discDestroyed: '10', version: 1, possessionSection: array{inPossession: 'Y', info: array{number: '10'}}, lostSection: array{lost: 'N', info: array{number: null, details: null}}, stolenSection: array{stolen: 'N', info: array{number: null, details: null}}}, list{array{label: 'Number destroyed', answer: '10', changeLinkInHeading: true, change: array{sectionLink: 'discBackLInk'}}, array{label: 'Number lost', answer: '0', changeLinkInHeading: true, change: array{sectionLink: 'discBackLInk'}}, array{label: 'Number stolen', answer: '0', changeLinkInHeading: true, change: array{sectionLink: 'discBackLInk'}}}}, LostDiscs: list{array{discLost: '10', discLostInfo: 'dog ate them', version: 1, possessionSection: array{inPossession: 'N', info: array{number: null}}, lostSection: array{lost: 'Y', info: array{number: '10', details: 'dog ate them'}}, stolenSection: array{stolen: 'N', info: array{number: null, details: null}}}, list{array{label: 'Number destroyed', answer: '0', changeLinkInHeading: true, change: array{sectionLink: 'discBackLInk'}}, array{label: 'Number lost', answer: '10', changeLinkInHeading: true, change: array{sectionLink: 'discBackLInk'}}, array{label: 'Number stolen', answer: '0', changeLinkInHeading: true, change: array{sectionLink: 'discBackLInk'}}}}, StolenDiscs: list{array{discStolen: '9', discLost: null, discStolenInfo: 'Crime ref #1 - it was a fair cop', version: 1, possessionSection: array{inPossession: 'N', info: array{number: null}}, lostSection: array{lost: 'Y', info: array{number: '0', details: 'dog ate them'}}, stolenSection: array{stolen: 'Y', info: array{number: '9', details: 'Crime ref #1 - it was a fair cop'}}}, list{array{label: 'Number destroyed', answer: '0', changeLinkInHeading: true, change: array{sectionLink: 'discBackLInk'}}, array{label: 'Number lost', answer: '0', changeLinkInHeading: true, change: array{sectionLink: 'discBackLInk'}}, array{label: 'Number stolen', answer: '9', changeLinkInHeading: true, change: array{sectionLink: 'discBackLInk'}}}}, AllTypesDiscs: list{array{discStolen: '10', discLost: '10', discLostInfo: 'dog ate them', discStolenInfo: 'Crime ref #1 - it was a fair cop', discDestroyed: '10', version: 1, possessionSection: array{inPossession: 'N', info: array{number: '10'}}, lostSection: array{lost: 'Y', info: array{number: '10', details: 'dog ate them'}}, stolenSection: array{stolen: 'Y', info: array{number: '10', details: 'Crime ref #1 - it was a fair cop'}}}, list{array{label: 'Number destroyed', answer: '10', changeLinkInHeading: true, change: array{sectionLink: 'discBackLInk'}}, array{label: 'Number lost', answer: '10', changeLinkInHeading: true, change: array{sectionLink: 'discBackLInk'}}, array{label: 'Number stolen', answer: '10', changeLinkInHeading: true, change: array{sectionLink: 'discBackLInk'}}}}}
     */
    public static function surrenderDiscs(): \Iterator
    {
        $changeLinkInHeading = true;
        yield 'DestroyedDiscs' => [
            [
                'discDestroyed' => '10',
                'version' => 1,
                'possessionSection' => [
                    'inPossession' => 'Y',
                    'info' => [
                        'number' => '10'
                    ]
                ],
                'lostSection' => [
                    'lost' => 'N',
                    'info' => [
                        'number' => null,
                        'details' => null
                    ]
                ],
                'stolenSection' => [
                    'stolen' => 'N',
                    'info' => [
                        'number' => null,
                        'details' => null
                    ]
                ]
            ],

            [
                [
                    'label' => 'Number destroyed',
                    'answer' => '10',
                    'changeLinkInHeading' => $changeLinkInHeading,
                    'change' => ['sectionLink' => 'discBackLInk']
                ],
                [
                    'label' => 'Number lost',
                    'answer' => '0',
                    'changeLinkInHeading' => $changeLinkInHeading,
                    'change' => ['sectionLink' => 'discBackLInk']
                ],
                [
                    'label' => 'Number stolen',
                    'answer' => '0',
                    'changeLinkInHeading' => $changeLinkInHeading,
                    'change' => ['sectionLink' => 'discBackLInk' ]
                ]
            ]

        ];
        yield 'LostDiscs' => [
            [
                'discLost' => '10',
                'discLostInfo' => 'dog ate them',
                'version' => 1,
                'possessionSection' => [
                    'inPossession' => 'N',
                    'info' => [
                        'number' => null
                    ]
                ],
                'lostSection' => [
                    'lost' => 'Y',
                    'info' => [
                        'number' => '10',
                        'details' => 'dog ate them'
                    ]
                ],
                'stolenSection' => [
                    'stolen' => 'N',
                    'info' => [
                        'number' => null,
                        'details' => null
                    ]
                ]
            ],

            [
                [
                    'label' => 'Number destroyed',
                    'answer' => '0',
                    'changeLinkInHeading' => $changeLinkInHeading,
                    'change' => ['sectionLink' => 'discBackLInk']
                ],
                [
                    'label' => 'Number lost',
                    'answer' => '10',
                    'changeLinkInHeading' => $changeLinkInHeading,
                    'change' => ['sectionLink' => 'discBackLInk']
                ],
                [
                    'label' => 'Number stolen',
                    'answer' => '0',
                    'changeLinkInHeading' => $changeLinkInHeading,
                    'change' => ['sectionLink' => 'discBackLInk' ]
                ]
            ]

        ];
        yield 'StolenDiscs' => [
            [
                'discStolen' => '9',
                'discLost' => null,
                'discStolenInfo' => 'Crime ref #1 - it was a fair cop',
                'version' => 1,
                'possessionSection' => [
                    'inPossession' => 'N',
                    'info' => [
                        'number' => null
                    ]
                ],
                'lostSection' => [
                    'lost' => 'Y',
                    'info' => [
                        'number' => '0',
                        'details' => 'dog ate them'
                    ]
                ],
                'stolenSection' => [
                    'stolen' => 'Y',
                    'info' => [
                        'number' => '9',
                        'details' => 'Crime ref #1 - it was a fair cop'
                    ]
                ]
            ],

            [
                [
                    'label' => 'Number destroyed',
                    'answer' => '0',
                    'changeLinkInHeading' => $changeLinkInHeading,
                    'change' => ['sectionLink' => 'discBackLInk']
                ],
                [
                    'label' => 'Number lost',
                    'answer' => '0',
                    'changeLinkInHeading' => $changeLinkInHeading,
                    'change' => ['sectionLink' => 'discBackLInk']
                ],
                [
                    'label' => 'Number stolen',
                    'answer' => '9',
                    'changeLinkInHeading' => $changeLinkInHeading,
                    'change' => ['sectionLink' => 'discBackLInk' ]
                ]
            ]

        ];
        yield 'AllTypesDiscs' => [
            [
                'discStolen' => '10',
                'discLost' => '10',
                'discLostInfo' => 'dog ate them',
                'discStolenInfo' => 'Crime ref #1 - it was a fair cop',
                'discDestroyed' => '10',
                'version' => 1,
                'possessionSection' => [
                    'inPossession' => 'N',
                    'info' => [
                        'number' => '10'
                    ]
                ],
                'lostSection' => [
                    'lost' => 'Y',
                    'info' => [
                        'number' => '10',
                        'details' => 'dog ate them'
                    ]
                ],
                'stolenSection' => [
                    'stolen' => 'Y',
                    'info' => [
                        'number' => '10',
                        'details' => 'Crime ref #1 - it was a fair cop'
                    ]
                ]
            ],

            [
                [
                    'label' => 'Number destroyed',
                    'answer' => '10',
                    'changeLinkInHeading' => $changeLinkInHeading,
                    'change' => ['sectionLink' => 'discBackLInk']
                ],
                [
                    'label' => 'Number lost',
                    'answer' => '10',
                    'changeLinkInHeading' => $changeLinkInHeading,
                    'change' => ['sectionLink' => 'discBackLInk']
                ],
                [
                    'label' => 'Number stolen',
                    'answer' => '10',
                    'changeLinkInHeading' => $changeLinkInHeading,
                    'change' => ['sectionLink' => 'discBackLInk' ]
                ]
            ]

        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('operatorLicenceSection')]
    public function testOperatorLicence($data, $expected): void
    {
        $mockSurrender = ['surrender' => $data];
        $this->mockTranslator->expects('translate')->with('DOCUMENTHEADING')->andReturn('DOCUMENTHEADING');
        $this->mockTranslator->expects('translate')->with('surrender.review.label.documents.operatorLicenceDocument')->andReturn($expected[0]['label']);

        // use this to get the appropriate translation key
        $translationString = $this->getTranslationStrings($this->dataName());

        $this->mockTranslator->expects('translate')->with($translationString)->andReturn($expected[0]['answer']);

        $this->mockUrlHelper->shouldReceive('fromRoute')->with('licence/surrender/operator-licence/review/GET', [], [], true)->twice()->andReturn($expected[0]['change']['sectionLink']);

        $sut = new SurrenderSection(
            $mockSurrender,
            $this->mockUrlHelper,
            $this->mockTranslator,
            SurrenderSection::OPERATORLICENCE_SECTION
        );

        $sut->setHeading('DOCUMENTHEADING');
        $sut->setDisplayChangeLinkInHeading(true);

        $expected = [
            'sectionHeading' => 'DOCUMENTHEADING',
            'changeLinkInHeading' => true,
            'change' => ['sectionLink' => $expected[0]['change']['sectionLink']],
            'questions' => $expected
        ];
        $this->assertSame($expected, $sut->makeSection());
    }

    /**
     * @return \Iterator<(int | string), array<array<(array<(array<string> | string | true)> | string | null)>>>
     *
     * @psalm-return array{OperatorLicenceDestroyed: list{array{licenceDocumentStatus: array{id: 'doc_sts_destroyed'}, licenceDocumentInfo: null}, list{array{label: 'Operator licence', answer: 'to be destroyed', changeLinkInHeading: true, change: array{sectionLink: 'operator-licence'}}}}, OperatorLicenceLost: list{array{licenceDocumentStatus: array{id: 'doc_sts_lost'}, licenceDocumentInfo: 'lost content'}, list{array{label: 'Operator licence', answer: 'lost', changeLinkInHeading: true, change: array{sectionLink: 'operator-licence'}}}}, OperatorLicenceStolen: list{array{licenceDocumentStatus: array{id: 'doc_sts_stolen'}, licenceDocumentInfo: 'stolen content'}, list{array{label: 'Operator licence', answer: 'stolen', changeLinkInHeading: true, change: array{sectionLink: 'operator-licence'}}}}}
     */
    public static function operatorLicenceSection(): \Iterator
    {
        $changeLinkInHeading = true;
        yield 'OperatorLicenceDestroyed' => [
            [

                'licenceDocumentStatus' =>
                    [
                        'id' => RefData::SURRENDER_DOC_STATUS_DESTROYED,
                    ],
                'licenceDocumentInfo' => null

            ],

            [
                [
                    'label' => 'Operator licence',
                    'answer' => 'to be destroyed',
                    'changeLinkInHeading' => $changeLinkInHeading,
                    'change' => ['sectionLink' => 'operator-licence']
                ]
            ]

        ];
        yield 'OperatorLicenceLost' => [
            [

                'licenceDocumentStatus' =>
                    [
                        'id' => RefData::SURRENDER_DOC_STATUS_LOST,
                    ],
                'licenceDocumentInfo' => 'lost content'

            ],

            [
                [
                    'label' => 'Operator licence',
                    'answer' => 'lost',
                    'changeLinkInHeading' => $changeLinkInHeading,
                    'change' => ['sectionLink' => 'operator-licence']
                ]
            ]

        ];
        yield 'OperatorLicenceStolen' => [
            [

                'licenceDocumentStatus' =>
                    [
                        'id' => RefData::SURRENDER_DOC_STATUS_STOLEN,
                    ],
                'licenceDocumentInfo' => 'stolen content'

            ],

            [
                [
                    'label' => 'Operator licence',
                    'answer' => 'stolen',
                    'changeLinkInHeading' => $changeLinkInHeading,
                    'change' => ['sectionLink' => 'operator-licence']
                ]
            ]

        ];
    }

    private function getTranslationStrings(string $dataDescription): string
    {
        $translations = [
            'OperatorLicenceLost' => 'licence.surrender.review.label.documents.answerlost',
            'OperatorLicenceDestroyed' => 'licence.surrender.review.label.documents.answerpossession',
            'OperatorLicenceStolen' => 'licence.surrender.review.label.documents.answerstolen',
            'communityLicenceDestroyed' => 'licence.surrender.review.label.documents.answerpossession',
            'communityLicenceStolen' => 'licence.surrender.review.label.documents.answerstolen',
            'communityLicenceLost' => 'licence.surrender.review.label.documents.answerlost',

        ];
        return $translations[$dataDescription];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('communityLicenceSection')]
    public function testCommunityLicence($data, $expected): void
    {
        $mockSurrender = ['surrender' => $data];
        $this->mockTranslator->expects('translate')->with('DOCUMENTHEADING')->andReturn('DOCUMENTHEADING');
        $this->mockTranslator->expects('translate')->with('surrender.review.label.documents.communityLicenceDocument')->andReturn($expected[0]['label']);

        // use this to get the appropriate translation key
        $translationString = $this->getTranslationStrings($this->dataName());

        $this->mockTranslator->expects('translate')->with($translationString)->andReturn($expected[0]['answer']);

        $this->mockUrlHelper->shouldReceive('fromRoute')->with('licence/surrender/community-licence/review/GET', [], [], true)->twice()->andReturn($expected[0]['change']['sectionLink']);

        $sut = new SurrenderSection(
            $mockSurrender,
            $this->mockUrlHelper,
            $this->mockTranslator,
            SurrenderSection::COMMUNITYLICENCE_SECTION
        );

        $sut->setHeading('DOCUMENTHEADING');
        $sut->setDisplayChangeLinkInHeading(true);

        $expected = [
            'sectionHeading' => 'DOCUMENTHEADING',
            'changeLinkInHeading' => true,
            'change' => ['sectionLink' => $expected[0]['change']['sectionLink']],
            'questions' => $expected
        ];
        $this->assertSame($expected, $sut->makeSection());
    }

    /**
     * @return \Iterator<(int | string), array<array<(array<(array<string> | string | true)> | string | null)>>>
     *
     * @psalm-return array{communityLicenceDestroyed: list{array{communityLicenceDocumentStatus: array{id: 'doc_sts_destroyed'}, communityLicenceDocumentInfo: null}, list{array{label: 'Community licence', answer: 'to be destroyed', changeLinkInHeading: true, change: array{sectionLink: 'community-licence'}}}}, communityLicenceLost: list{array{communityLicenceDocumentStatus: array{id: 'doc_sts_lost'}, communityLicenceDocumentInfo: 'lost content'}, list{array{label: 'Community licence', answer: 'lost', changeLinkInHeading: true, change: array{sectionLink: 'community-licence'}}}}, communityLicenceStolen: list{array{communityLicenceDocumentStatus: array{id: 'doc_sts_stolen'}, communityLicenceDocumentInfo: 'stolen content'}, list{array{label: 'Community licence', answer: 'stolen', changeLinkInHeading: true, change: array{sectionLink: 'community-licence'}}}}}
     */
    public static function communityLicenceSection(): \Iterator
    {
        $changeLinkInHeading = true;
        yield 'communityLicenceDestroyed' => [
            [

                "communityLicenceDocumentStatus" => ['id' => 'doc_sts_destroyed'],
                "communityLicenceDocumentInfo" => null,

            ],

            [
                [
                    'label' => 'Community licence',
                    'answer' => 'to be destroyed',
                    'changeLinkInHeading' => $changeLinkInHeading,
                    'change' => ['sectionLink' => 'community-licence']
                ]
            ]

        ];
        yield 'communityLicenceLost' => [
            [

                'communityLicenceDocumentStatus' =>
                    [
                        'id' => RefData::SURRENDER_DOC_STATUS_LOST,
                    ],
                'communityLicenceDocumentInfo' => 'lost content'

            ],

            [
                [
                    'label' => 'Community licence',
                    'answer' => 'lost',
                    'changeLinkInHeading' => $changeLinkInHeading,
                    'change' => ['sectionLink' => 'community-licence']
                ]
            ]

        ];
        yield 'communityLicenceStolen' => [
            [

                'communityLicenceDocumentStatus' =>
                    [
                        'id' => RefData::SURRENDER_DOC_STATUS_STOLEN,
                    ],
                'communityLicenceDocumentInfo' => 'stolen content'

            ],

            [
                [
                    'label' => 'Community licence',
                    'answer' => 'stolen',
                    'changeLinkInHeading' => $changeLinkInHeading,
                    'change' => ['sectionLink' => 'community-licence']
                ]
            ]

        ];
    }
}
