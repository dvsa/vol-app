<?php

declare(strict_types=1);

/**
 * Transport Manager Previous Licence Review Service Test
 *
 * @author Rob Caiger <rob@clocal.co.uk>
 */

namespace Dvsa\OlcsTest\Snapshot\Service\Snapshots\TransportManagerApplication\Section;

use Doctrine\Common\Collections\ArrayCollection;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Dvsa\Olcs\Snapshot\Service\Snapshots\TransportManagerApplication;
use Dvsa\Olcs\Api\Entity;
use Laminas\I18n\Translator\TranslatorInterface;
use Dvsa\Olcs\Snapshot\Service\Snapshots\TransportManagerApplication\Section\TransportManagerPreviousLicenceReviewService;

/**
 * Transport Manager Previous Licence Review Service Test
 *
 * @author Rob Caiger <rob@clocal.co.uk>
 */
final class TransportManagerPreviousLicenceReviewServiceTest extends MockeryTestCase
{
    private TransportManagerPreviousLicenceReviewService $sut;

    private TranslatorInterface&m\MockInterface $mockTranslator;

    #[\Override]
    public function setUp(): void
    {
        $this->mockTranslator = m::mock(TranslatorInterface::class);

        $abstractReviewServiceServices = m::mock(
            TransportManagerApplication\Section\AbstractReviewServiceServices::class
        );
        $abstractReviewServiceServices->expects('getTranslator')
            ->withNoArgs()
            ->andReturn($this->mockTranslator);

        $this->sut = new TransportManagerApplication\Section\TransportManagerPreviousLicenceReviewService(
            $abstractReviewServiceServices
        );
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('provider')]
    public function testGetConfig(string $tmaKey, mixed $expected): void
    {
        $tma = self::createTransportManagerApplications()[$tmaKey];

        $this->mockTranslator->shouldReceive('translate')->with('tm-review-previous-licence-none')
            ->andReturnUsing(
                fn(string $string) => $string . '-translated'
            );

        $this->assertSame($expected, $this->sut->getConfig($tma));
    }

    public static function provider(): array
    {
        return [
            [
                'noOtherLicences',
                [
                    'subSections' => [
                        [
                            'mainItems' => [
                                [
                                    'freetext' => 'tm-review-previous-licence-none-translated'
                                ]
                            ]
                        ]
                    ]
                ]
            ],
            [
                'withOtherLicences',
                [
                    'subSections' => [
                        [
                            'mainItems' => [
                                [
                                    'header' => 'AB12345678',
                                    'multiItems' => [
                                        [
                                            [
                                                'label' => 'tm-review-previous-licence-licNo',
                                                'value' => 'AB12345678'
                                            ],
                                            [
                                                'label' => 'tm-review-previous-licence-holder',
                                                'value' => 'Some holder'
                                            ]
                                        ]
                                    ]
                                ],
                                [
                                    'header' => 'BA12345678',
                                    'multiItems' => [
                                        [
                                            [
                                                'label' => 'tm-review-previous-licence-licNo',
                                                'value' => 'BA12345678'
                                            ],
                                            [
                                                'label' => 'tm-review-previous-licence-holder',
                                                'value' => 'Some other holder'
                                            ]
                                        ]
                                    ]
                                ]
                            ]
                        ]
                    ]
                ]
            ]
        ];
    }

    /**
     * Built per test rather than in the provider, so the mocks belong to the running test's Mockery container.
     *
     * @return array<string, \Dvsa\Olcs\Api\Entity\Tm\TransportManagerApplication>
     */
    private static function createTransportManagerApplications(): array
    {
        /** @var Entity\Tm\TransportManager $tm1 */
        $tm1 = m::mock(Entity\Tm\TransportManager::class)->makePartial();
        $tm1->setOtherLicences(new ArrayCollection());

        /** @var Entity\Tm\TransportManagerApplication $tma1 */
        $tma1 = m::mock(Entity\Tm\TransportManagerApplication::class)->makePartial();
        $tma1->setTransportManager($tm1);

        /** @var Entity\OtherLicence\OtherLicence $otherLicence1 */
        $otherLicence1 = m::mock(Entity\OtherLicence\OtherLicence::class)->makePartial();
        $otherLicence1->setLicNo('AB12345678');
        $otherLicence1->setHolderName('Some holder');

        /** @var Entity\OtherLicence\OtherLicence $otherLicence2 */
        $otherLicence2 = m::mock(Entity\OtherLicence\OtherLicence::class)->makePartial();
        $otherLicence2->setLicNo('BA12345678');
        $otherLicence2->setHolderName('Some other holder');

        $otherLicences = new ArrayCollection();
        $otherLicences->add($otherLicence1);
        $otherLicences->add($otherLicence2);

        /** @var Entity\Tm\TransportManager $tm2 */
        $tm2 = m::mock(Entity\Tm\TransportManager::class)->makePartial();
        $tm2->setOtherLicences($otherLicences);

        /** @var Entity\Tm\TransportManagerApplication $tma2 */
        $tma2 = m::mock(Entity\Tm\TransportManagerApplication::class)->makePartial();
        $tma2->setTransportManager($tm2);

        return [
            'noOtherLicences' => $tma1,
            'withOtherLicences' => $tma2,
        ];
    }
}
