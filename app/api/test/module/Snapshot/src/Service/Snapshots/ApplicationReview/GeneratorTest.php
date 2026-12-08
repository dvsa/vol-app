<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Snapshot\Service\Snapshots\ApplicationReview;

use Dvsa\Olcs\Api\Entity\Application\Application;
use Dvsa\Olcs\Api\Entity\Application\ApplicationCompletion;
use Dvsa\Olcs\Api\Entity\Licence\Licence;
use Dvsa\Olcs\Api\Entity\Licence\LicenceVehicle;
use Dvsa\Olcs\Api\Entity\Vehicle\Vehicle;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Criteria;
use Dvsa\Olcs\Api\Entity\Organisation\Organisation;
use Dvsa\Olcs\Api\Entity\System\RefData;
use Dvsa\Olcs\Snapshot\Service\Snapshots\ApplicationReview\Section\SignatureReviewService;
use Laminas\ServiceManager\ServiceManager;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Dvsa\Olcs\Snapshot\Service\Snapshots\ApplicationReview\Generator;
use Dvsa\Olcs\Snapshot\Service\Snapshots\AbstractGeneratorServices;
use Dvsa\Olcs\Api\Service\Lva\SectionAccessService;
use Dvsa\Olcs\Utils\Translation\NiTextTranslation;
use Laminas\View\Model\ViewModel;
use Laminas\View\Renderer\PhpRenderer;
use Dvsa\Olcs\Snapshot\Service\Snapshots\ApplicationReview\Section\AbstractReviewService;

final class GeneratorTest extends MockeryTestCase
{
    public $sm;
    /**
     * @var Generator
     */
    protected $sut;

    /**
     * @var \Mockery\MockInterface|SectionAccessService
     */
    protected $sectionAccessService;

    /**
     * @var \Mockery\MockInterface|PhpRenderer
     */
    protected $viewRenderer;

    /**
     * @var \Mockery\MockInterface|SignatureReviewService
     */
    protected $mockSignature;

    /**
     * @var Application
     */
    protected $application;

    /**
     * @var \Mockery\MockInterface|NiTextTranslation
     */
    protected $niTranslation;

    #[\Override]
    public function setUp(): void
    {
        $sm = m::mock(ServiceManager::class);

        $sm->shouldReceive('setService')
            ->andReturnUsing(
                function ($alias, $service) use ($sm) {
                    $sm->expects('get')->with($alias)->andReturn($service);
                    $sm->expects('has')->with($alias)->andReturn(true);
                    return $sm;
                }
            );

        $this->sm = $sm;

        $this->niTranslation = m::mock(NiTextTranslation::class);

        $this->sectionAccessService = m::mock(SectionAccessService::class);

        $this->viewRenderer = m::mock(PhpRenderer::class);

        $abstractGeneratorServices = m::mock(AbstractGeneratorServices::class);
        $abstractGeneratorServices->expects('getRenderer')
            ->withNoArgs()
            ->andReturn($this->viewRenderer);

        $this->mockSignature = m::mock(SignatureReviewService::class);

        $this->application = m::mock(Application::class)->makePartial();

        $this->sut = new Generator(
            $abstractGeneratorServices,
            $this->sectionAccessService,
            $this->niTranslation,
            $this->mockSignature,
            $this->sm
        );
    }

    public function testGenerateVariation(): void
    {
        $expectedData = [
            'sections' => [
                'vehicles'
            ],
            'id' => 111,
            'isGoods' => true,
            'isSpecialRestricted' => false,
            'isInternal' => true,
            'isOperatingSmallPsvAsPartOfLarge' => true,
            'licence' => [
                'organisation' => [
                    'name' => 'Foo ltd'
                ],
                'licNo' => 'AB12345678'
            ]
        ];

        $mockVehicles = m::mock(AbstractReviewService::class);
        $mockVehicles->expects('getConfigFromData')
            ->with($expectedData)
            ->andReturn(['bar' => 'foo']);
        $mockVehicles->expects('getHeaderTranslationKey')
            ->with($expectedData, 'vehicles')
            ->andReturn('review-vehicles-from-service');

        $this->sm->setService('Review\VariationVehicles', $mockVehicles);

        /** @var ApplicationCompletion $appCompletion */
        $appCompletion = m::mock(ApplicationCompletion::class)->makePartial();
        $appCompletion->setAddressesStatus(Application::VARIATION_STATUS_UNCHANGED);
        $appCompletion->setVehiclesStatus(Application::VARIATION_STATUS_UPDATED);
        $appCompletion->setPeopleStatus(Application::VARIATION_STATUS_UPDATED);

        $this->application->setIsVariation(true);
        $this->application->setNiFlag('Y');
        $this->application->setApplicationCompletion($appCompletion);
        $this->application->expects('isGoods')->withNoArgs()
            ->andReturn(true)
            ->shouldReceive('isSpecialRestricted')->withNoArgs()->once()
            ->andReturn(false)
            ->shouldReceive('serialize')
            ->once()
            ->andReturn($expectedData);
        $this->application->expects('isOperatingSmallPsvAsPartOfLarge')->withNoArgs()->andReturnTrue();

        $this->niTranslation->shouldReceive('setLocaleForNiFlag')
            ->once()
            ->with('Y')
            ->andReturnNull();

        $sections = [
            'vehicles' => 'bar',
            'community_licences' => 'test',
            'addresses' => 'foo',
        ];

        $this->sectionAccessService->expects('getAccessibleSections')
            ->with($this->application)
            ->andReturn($sections);

        $this->viewRenderer->shouldReceive('render')
            ->once()
            ->with(m::type(ViewModel::class))
            ->andReturnUsing(
                function (ViewModel $viewModel) {

                    $expected = [
                        'reviewTitle' => 'variation-review-title-gv',
                        'subTitle' => 'Foo ltd AB12345678/111',
                        'sections' => [
                            [
                                'header' => 'review-vehicles-from-service',
                                'config' => ['bar' => 'foo']
                            ]
                        ]
                    ];

                    $this->assertSame('layout/review', $viewModel->getTemplate());
                    $this->assertTrue($viewModel->terminate());
                    $this->assertSame($expected, $viewModel->getVariables());

                    return 'markup';
                }
            );

        $this->assertSame('markup', $this->sut->generate($this->application, true));
    }

    public function testGenerateApplication(): void
    {
        $expectedData = [
            'sections' => [
                'vehicles',
                'people'
            ],
            'id' => 111,
            'isGoods' => true,
            'isSpecialRestricted' => false,
            'isInternal' => true,
            'isOperatingSmallPsvAsPartOfLarge' => true,
            'licence' => [
                'organisation' => [
                    'name' => 'Foo ltd'
                ],
                'licNo' => 'AB12345678'
            ]
        ];

        $mockVehicles = m::mock(AbstractReviewService::class);
        $mockVehicles->expects('getConfigFromData')
            ->with($expectedData)
            ->andReturn(['bar' => 'foo']);
        $mockVehicles->expects('getHeaderTranslationKey')
            ->with($expectedData, 'vehicles')
            ->andReturn('review-vehicles-from-service');

        $mockPeople = m::mock(AbstractReviewService::class);
        $mockPeople->expects('getConfigFromData')
            ->with($expectedData)
            ->andReturn(['people' => 'foo']);
        $mockPeople->expects('getHeaderTranslationKey')
            ->with($expectedData, 'people')
            ->andReturn('review-people-from-service');

        $this->sm->setService('Review\ApplicationVehicles', $mockVehicles);
        $this->sm->setService('Review\ApplicationPeople', $mockPeople);

        $this->application->setIsVariation(false);
        $this->application->setNiFlag('Y');
        $this->application->expects('isGoods')->withNoArgs()
            ->andReturn(true)
            ->shouldReceive('isSpecialRestricted')->withNoArgs()->once()
            ->andReturn(false)
            ->shouldReceive('serialize')
            ->once()
            ->andReturn($expectedData);
        $this->application->expects('isOperatingSmallPsvAsPartOfLarge')->withNoArgs()->andReturnTrue();

        $this->mockSignatureSection();

        $sections = [
            'vehicles' => 'bar',
            'community_licences' => 'test',
            'people' => 'foo',
        ];

        $this->niTranslation->shouldReceive('setLocaleForNiFlag')
            ->once()
            ->with('Y')
            ->andReturnNull();

        $this->sectionAccessService->expects('getAccessibleSections')
            ->with($this->application)
            ->andReturn($sections);

        $this->viewRenderer->shouldReceive('render')
            ->once()
            ->with(m::type(ViewModel::class))
            ->andReturnUsing(
                function (ViewModel $viewModel) {

                    $expected = [
                        'reviewTitle' => 'application-review-title-gv',
                        'subTitle' => 'Foo ltd AB12345678/111',
                        'sections' => [
                            [
                                'header' => 'review-vehicles-from-service',
                                'config' => ['bar' => 'foo']
                            ],
                            [
                                'header' => 'review-people-from-service',
                                'config' => ['people' => 'foo']
                            ],
                            [
                                'hide-count' => true,
                                'config' => ['signature' => 'foo']
                            ]
                        ]
                    ];

                    $this->assertSame('layout/review', $viewModel->getTemplate());
                    $this->assertTrue($viewModel->terminate());
                    $this->assertSame($expected, $viewModel->getVariables());

                    return 'markup';
                }
            );

        $this->assertSame('markup', $this->sut->generate($this->application, true));
    }

    public function testGenerateApplicationWithMappedSection(): void
    {
        $expectedData = [
            'sections' => [
                'vehicles',
                'undertakings'
            ],
            'id' => 111,
            'isGoods' => true,
            'isSpecialRestricted' => false,
            'isInternal' => true,
            'isOperatingSmallPsvAsPartOfLarge' => false,
            'licence' => [
                'organisation' => [
                    'name' => 'Foo ltd'
                ],
                'licNo' => 'AB12345678'
            ]
        ];

        $mockVehicles = m::mock(AbstractReviewService::class);
        $mockVehicles->expects('getConfigFromData')
            ->with($expectedData)
            ->andReturn(['bar' => 'foo']);
        $mockVehicles->expects('getHeaderTranslationKey')
            ->with($expectedData, 'vehicles')
            ->andReturn('review-vehicles-from-service');

        $mockUndertakings = m::mock(AbstractReviewService::class);
        $mockUndertakings->expects('getConfigFromData')
            ->with($expectedData)
            ->andReturn(['undertakings' => 'foo']);
        $mockUndertakings->expects('getHeaderTranslationKey')
            ->with($expectedData, 'undertakings')
            ->andReturn('review-undertakings-from-service');

        $this->sm->setService('Review\ApplicationVehicles', $mockVehicles);
        $this->sm->setService('Review\ApplicationUndertakings', $mockUndertakings);

        $this->application->setIsVariation(false);
        $this->application->setNiFlag('Y');
        $this->application->expects('isGoods')->withNoArgs()
            ->andReturn(true)
            ->shouldReceive('isSpecialRestricted')->withNoArgs()->once()
            ->andReturn(false)
            ->shouldReceive('serialize')
            ->once()
            ->andReturn($expectedData);
        $this->application->expects('isOperatingSmallPsvAsPartOfLarge')->withNoArgs()->andReturnFalse();

        $this->mockSignatureSection();

        $sections = [
            'vehicles' => 'bar',
            'community_licences' => 'test',
            'declarations_internal' => 'foo',
        ];

        $this->niTranslation->shouldReceive('setLocaleForNiFlag')
            ->once()
            ->with('Y')
            ->andReturnNull();

        $this->sectionAccessService->expects('getAccessibleSections')
            ->with($this->application)
            ->andReturn($sections);

        $this->viewRenderer->shouldReceive('render')
            ->once()
            ->with(m::type(ViewModel::class))
            ->andReturnUsing(
                function (ViewModel $viewModel) {

                    $expected = [
                        'reviewTitle' => 'application-review-title-gv',
                        'subTitle' => 'Foo ltd AB12345678/111',
                        'sections' => [
                            [
                                'header' => 'review-vehicles-from-service',
                                'config' => ['bar' => 'foo']
                            ],
                            [
                                'header' => 'review-undertakings-from-service',
                                'config' => ['undertakings' => 'foo']
                            ],
                            [
                                'hide-count' => true,
                                'config' => ['signature' => 'foo']
                            ]
                        ]
                    ];

                    $this->assertSame('layout/review', $viewModel->getTemplate());
                    $this->assertTrue($viewModel->terminate());
                    $this->assertSame($expected, $viewModel->getVariables());

                    return 'markup';
                }
            );

        $this->assertSame('markup', $this->sut->generate($this->application, true));
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('vehicleSectionProvider')]
    public function testGenerateApplicationBundleKeepsOnlyVehiclesNotRemovedWhenTheVehicleListIsLoaded(string $section, string $service): void
    {
        $notRemoved = new LicenceVehicle(m::mock(Licence::class), new Vehicle());
        $notRemoved->setRemovalDate(null);

        $removed = new LicenceVehicle(m::mock(Licence::class), new Vehicle());
        $removed->setRemovalDate('2026-01-02T03:04:05+0000');

        $kept = null;

        $mockReview = m::mock(AbstractReviewService::class);
        $mockReview->expects('getConfigFromData')->andReturn([]);
        $mockReview->expects('getHeaderTranslationKey')->andReturn('header');

        $this->sm->setService($service, $mockReview);

        $this->application->setIsVariation(false);
        $this->application->setNiFlag('Y');
        $this->application->expects('isGoods')->withNoArgs()->andReturn(true);
        $this->application->expects('isSpecialRestricted')->withNoArgs()->andReturn(false);
        $this->application->expects('isOperatingSmallPsvAsPartOfLarge')->withNoArgs()->andReturn(false);
        $this->application->shouldReceive('serialize')
            ->once()
            ->andReturnUsing(
                function (array $bundle) use ($section, $notRemoved, $removed, &$kept) {
                    $this->assertInstanceOf(Criteria::class, $bundle['licenceVehicles']['criteria']);

                    $kept = (new ArrayCollection([$removed, $notRemoved]))
                        ->matching($bundle['licenceVehicles']['criteria'])
                        ->getValues();

                    return [
                        'sections' => [$section],
                        'id' => 111,
                        'licence' => ['organisation' => ['name' => 'Foo ltd'], 'licNo' => 'AB12345678'],
                    ];
                }
            );

        $this->niTranslation->shouldReceive('setLocaleForNiFlag')->once()->with('Y')->andReturnNull();

        $this->sectionAccessService->expects('getAccessibleSections')
            ->with($this->application)
            ->andReturn([$section => 'bar']);

        $this->viewRenderer->shouldReceive('render')->once()->andReturn('markup');

        $this->assertSame('markup', $this->sut->generate($this->application, true));
        $this->assertSame([$notRemoved], $kept);
    }

    public static function vehicleSectionProvider(): \Iterator
    {
        yield 'goods' => ['vehicles', 'Review\\ApplicationVehicles'];
        yield 'psv' => ['vehicles_psv', 'Review\\ApplicationVehiclesPsv'];
    }

    private function mockSignatureSection(): void
    {
        $signatureType = m::mock(RefData::class);

        $organisation = m::mock(Organisation::class);

        $licence = m::mock(Licence::class);
        $licence->expects('getOrganisation')->withNoArgs()->andReturn($organisation);
        $licence->expects('isNi')->withNoArgs()->andReturn(true);

        $this->application->setSignatureType($signatureType);
        $this->application->setDigitalSignature(null);
        $this->application->setLicence($licence);

        $this->mockSignature->expects('getConfigFromData')
            ->with([
                'signatureType' => $signatureType,
                'digitalSignature' => null,
                'organisation' => $organisation,
                'isNi' => true
            ])
            ->andReturn(['signature' => 'foo']);
    }
}
