<?php

declare(strict_types=1);

/**
 * Internal Licencing Overview Controller Test
 *
 * @author Rob Caiger <rob@clocal.co.uk>
 * @author Dan Eggleston <dan@stolenegg.com>
 */

namespace OlcsTest\Controller\Lva\Licence;

use Common\RefData;
use Common\Service\Helper\FlashMessengerHelperService;
use Common\Service\Helper\FormHelperService;
use Dvsa\Olcs\Transfer\Command\Licence\Overview as OverviewCommand;
use Dvsa\Olcs\Transfer\Query\Licence\Overview as OverviewQuery;
use Dvsa\Olcs\Utils\Translation\NiTextTranslation;
use Laminas\Form\Form;
use Mockery as m;
use Olcs\Controller\Lva\Licence\OverviewController;
use Olcs\Service\Helper\LicenceOverviewHelperService;
use OlcsTest\Controller\Lva\AbstractLvaControllerTestCase;
use LmcRbacMvc\Service\AuthorizationService;
use Laminas\Form\FieldsetInterface;
use Laminas\Navigation\Navigation;
use Laminas\Form\Element\Select;
use Laminas\Mvc\Controller\Plugin\Redirect;

/**
 * Internal Licencing Overview Controller Test
 *
 * @author Rob Caiger <rob@clocal.co.uk>
 * @author Dan Eggleston <dan@stolenegg.com>
 */
final class OverviewControllerTest extends AbstractLvaControllerTestCase
{
    private LicenceOverviewHelperService&m\MockInterface $mockLicenceOverviewHelper;
    private FormHelperService&m\MockInterface $mockFormHelper;

    public function setUp(): void
    {
        parent::setUp();

        $mockNiTextTranslationUtil = m::mock(NiTextTranslation::class);
        $mockAuthService = m::mock(AuthorizationService::class);
        $this->mockLicenceOverviewHelper = m::mock(LicenceOverviewHelperService::class);
        $this->mockFormHelper = m::mock(FormHelperService::class);
        $mockNavigation = m::mock(Navigation::class);
        $mockFlashMessenger = m::mock(FlashMessengerHelperService::class);
        $this->mockController(OverviewController::class, [
           $mockNiTextTranslationUtil,
            $mockAuthService,
            $this->mockLicenceOverviewHelper,
            $this->mockFormHelper,
            $mockNavigation,
            $mockFlashMessenger
        ]);
    }

    /**
     * @param array $overviewData
     * @param boolean $shouldRemoveTcArea
     * @param boolean $shouldRemoveReviewDate
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('indexProvider')]
    public function testIndexActionGet(mixed $overviewData, mixed $shouldRemoveReviewDate): void
    {
        $licenceId = 123;

        $this->sut->shouldAllowMockingMethod('params')->expects('params')
            ->with('licence')
            ->andReturn($licenceId);

        $form = m::mock(Form::class);

        $this->expectQuery(OverviewQuery::class, ['id' => $licenceId], $overviewData);

        $viewData = ['foo' => 'bar'];

        $this->mockLicenceOverviewHelper->shouldReceive('getViewData')
            ->with($overviewData)
            ->once()
            ->andReturn($viewData);

        $this->mockTcAreaSelect($form);

        $form->shouldReceive('setData')
            ->once()
            ->with(
                [
                    'details' => [
                        'continuationDate' => '2017-06-05',
                        'reviewDate'       => '2016-05-04',
                        'translateToWelsh' => 'Y',
                        'leadTcArea'       => 'B',
                    ],
                    'id' => $licenceId,
                    'version' => 1,
                ]
            )
            ->andReturnSelf();

        if ($shouldRemoveReviewDate) {
            $this->mockFormHelper
                ->shouldReceive('remove')
                ->once()
                ->with($form, 'details->reviewDate')
                ->andReturnNull();
        }

        $this->mockFormHelper->shouldReceive('createForm')
            ->once()
            ->with('LicenceOverview')
            ->andReturn($form);

        $this->mockRender();

        $view = $this->sut->indexAction();
        $this->assertSame('sections/licence/pages/overview', $view->getTemplate());

        foreach ($viewData as $key => $value) {
            $this->assertSame($value, $view->getVariable($key), "'$key' not as expected");
        }
    }

    public static function indexProvider(): \Iterator
    {
        $valueOptions = [
            'trafficAreas' => [
                'A' => 'Traffic area A',
                'B' => 'Traffic area B',
            ],
        ];
        yield 'valid goods licence' => [
            [
                'id'           => 123,
                'version'      => 1,
                'translateToWelsh' => 'Y',
                'reviewDate'   => '2016-05-04',
                'expiryDate'   => '2017-06-05',
                'status'       => ['id' => RefData::LICENCE_STATUS_VALID],
                'organisation' => [
                    'id' => 72,
                    'licences' => [
                        ['id' => 210],
                        ['id' => 208],
                        ['id' => 203],
                    ],
                    'leadTcArea' => ['id' => 'B', 'isWales' => true],
                ],
                'trafficArea' => ['id' => 'B', 'isWales' => true],
                'valueOptions' => $valueOptions,
            ],
            false,
        ];
        yield 'surrendered psv licence' => [
            [
                'id'           => 123,
                'version'      => 1,
                'translateToWelsh' => 'Y',
                'reviewDate'   => '2016-05-04',
                'expiryDate'   => '2017-06-05',
                'status'       => ['id' => RefData::LICENCE_STATUS_SURRENDERED],
                'organisation' => [
                    'id' => 72,
                    'licences' => [
                        ['id' => 210],
                        ['id' => 208],
                        ['id' => 203],
                    ],
                    'leadTcArea' => ['id' => 'B', 'isWales' => true],
                ],
                'trafficArea' => ['id' => 'B', 'isWales' => true],
                'valueOptions' => $valueOptions,
            ],
            true,
        ];
        yield 'special restricted psv licence' => [
            [
                'id'           => 123,
                'version'      => 1,
                'translateToWelsh' => 'Y',
                'reviewDate'   => '2016-05-04',
                'expiryDate'   => '2017-06-05',
                'status'       => ['id' => RefData::LICENCE_STATUS_VALID],
                'organisation' => [
                    'id' => 72,
                    'licences' => [
                        ['id' => 210],
                    ],
                    'leadTcArea' => ['id' => 'B', 'isWales' => true],
                ],
                'trafficArea' => ['id' => 'B', 'isWales' => true],
                'valueOptions' => $valueOptions,
            ],
            false,
        ];
    }

    public function testIndexActionPostValidSaveSuccess(): void
    {
        $licenceId = 123;
        $organisationId = 234;

        $this->sut->shouldAllowMockingMethod('params')->expects('params')
            ->with('licence')
            ->andReturn($licenceId);

        $form = m::mock(Form::class);

        $overviewData = [
            'id' => $licenceId,
            'status' => ['id' => RefData::LICENCE_STATUS_VALID],
            'organisation' => [
                'id' => $organisationId,
                'leadTcArea' => ['id' => 'B', 'isWales' => false],
                'licences' => [
                    ['id' => 69],
                    ['id' => 70],
                ],
            ],
            'trafficArea' => ['id' => 'B', 'isWales' => false],
            'valueOptions' => [
                'trafficAreas' => [
                    'A' => 'Traffic area A',
                    'B' => 'Traffic area B',
                ],
            ],
        ];

        $this->expectQuery(OverviewQuery::class, ['id' => $licenceId], $overviewData);

        $postData = [
            'id' => $licenceId,
            'version' => '1',
            'details' => [
                'continuationDate' => [
                    'day' => '04',
                    'month' => '03',
                    'year' => '2012'
                ],
                'reviewDate' => [
                    'day' => '11',
                    'month' => '12',
                    'year' => '2021'
                ],
                'leadTcArea' => 'B',
                'translateToWelsh' => 'N',
            ],
        ];

        $formData = [
            'id' => $licenceId,
            'version' => '1',
            'details' => [
                'continuationDate' => '2012-03-04',
                'reviewDate' =>  '2021-12-11',
                'leadTcArea' => 'B',
                'translateToWelsh' => 'N',
            ],
        ];

        $expectedCmdData = [
            'id' => $licenceId,
            'version' => '1',
            'leadTcArea' => 'B',
            'expiryDate' => '2012-03-04',
            'reviewDate' => '2021-12-11',
            'translateToWelsh' => 'N',
        ];

        $this->setPost($postData);

        $form->shouldReceive('setData')
            ->once()
            ->with($postData)
            ->andReturnSelf()
            ->shouldReceive('getData')->withNoArgs()->once()
            ->andReturn($formData);

        $form->shouldReceive('isValid')->withNoArgs()
            ->once()
            ->andReturn(true);

        $this->mockFormHelper
            ->shouldReceive('remove')
            ->with($form, 'details->translateToWelsh')->once()->andReturnNull();

        $this->mockTcAreaSelect($form);

        $this->mockFormHelper->shouldReceive('createForm')
            ->once()
            ->with('LicenceOverview')
            ->andReturn($form);

        $this->expectCommand(
            OverviewCommand::class,
            $expectedCmdData,
            [
                'id' => [
                    'licence' => $licenceId,
                ],
                'messages' => [
                    'licence updated',
                ]
            ]
        );

        $this->sut->shouldReceive('addSuccessMessage')->with('licence.overview.saved')->once()->andReturnNull();
        $this->sut->expects('reload')->withNoArgs()->andReturn('REDIRECT');

        $this->assertSame('REDIRECT', $this->sut->indexAction());
    }

    public function testIndexActionPostValidSaveFails(): void
    {
        $licenceId = 123;
        $organisationId = 234;

        $this->sut->shouldAllowMockingMethod('params')->expects('params')
            ->with('licence')
            ->andReturn($licenceId);

        $form = m::mock(Form::class);

        $overviewData = [
            'id' => $licenceId,
            'status' => ['id' => RefData::LICENCE_STATUS_VALID],
            'organisation' => [
                'id' => $organisationId,
                'leadTcArea' => ['id' => 'B', 'isWales' => false],
                'licences' => [
                    ['id' => 69],
                    ['id' => 70],
                ],
            ],
            'trafficArea' => ['id' => 'B', 'isWales' => false],
            'valueOptions' => [
                'trafficAreas' => [
                    'A' => 'Traffic area A',
                    'B' => 'Traffic area B',
                ],
            ],
        ];

        $this->expectQuery(OverviewQuery::class, ['id' => $licenceId], $overviewData);

        $postData = [
            'id' => $licenceId,
            'version' => '1',
            'details' => [
                'continuationDate' => [
                    'day' => '04',
                    'month' => '03',
                    'year' => '2012'
                ],
                'reviewDate' => [
                    'day' => '11',
                    'month' => '12',
                    'year' => '2021'
                ],
                'leadTcArea' => 'B',
            ],
        ];

        $formData = [
            'id' => $licenceId,
            'version' => '1',
            'details' => [
                'continuationDate' => '2012-03-04',
                'reviewDate' =>  '2021-12-11',
                'leadTcArea' => 'B',
            ],
        ];

        $expectedCmdData = [
            'id' => $licenceId,
            'version' => '1',
            'leadTcArea' => 'B',
            'expiryDate' => '2012-03-04',
            'reviewDate' => '2021-12-11',
            'translateToWelsh' => null,
        ];

        $this->setPost($postData);

        $form->shouldReceive('setData')
            ->once()
            ->with($postData)
            ->andReturnSelf()
            ->shouldReceive('getData')->withNoArgs()->once()
            ->andReturn($formData);

        $form->shouldReceive('isValid')->withNoArgs()
            ->once()
            ->andReturn(true);

        $this->mockFormHelper
            ->shouldReceive('remove')
            ->with($form, 'details->translateToWelsh')->once()->andReturnNull();

        $this->mockTcAreaSelect($form);

        $this->expectCommand(
            OverviewCommand::class,
            $expectedCmdData,
            [
                'messages'  => [
                    'failed',
                ]
            ],
            false
        );

        $this->sut->shouldReceive('addErrorMessage')->with('licence.overview.save.failed')->once()->andReturnNull();

        $this->mockLicenceOverviewHelper->shouldReceive('getViewData')
            ->with($overviewData)
            ->once()
            ->andReturn([]);

        $this->mockFormHelper->shouldReceive('createForm')
            ->once()
            ->with('LicenceOverview')
            ->andReturn($form);

        $this->mockTcAreaSelect($form);

        $this->mockRender();

        $view = $this->sut->indexAction();
        $this->assertSame('sections/licence/pages/overview', $view->getTemplate());
    }

    public function testIndexActionPostInvalid(): void
    {
        $licenceId = 123;

        $this->sut->shouldAllowMockingMethod('params')->expects('params')
            ->with('licence')
            ->andReturn($licenceId);

        $form = m::mock(Form::class);

        $overviewData = [
            'id'           => 123,
            'version'      => 1,
            'reviewDate'   => '2016-05-04',
            'expiryDate'   => '2017-06-05',
            'status'       => ['id' => RefData::LICENCE_STATUS_VALID],
            'organisation' => [
                'id' => 72,
                'licences' => [
                    ['id' => 210],
                    ['id' => 208],
                    ['id' => 203],
                ],
                'leadTcArea' => ['id' => 'B', 'isWales' => true],
            ],
            'trafficArea' => ['id' => 'B', 'isWales' => true],
            'valueOptions' => [
                'trafficAreas' => [
                    'A' => 'Traffic area A',
                    'B' => 'Traffic area B',
                ],
            ],
        ];

        $this->expectQuery(OverviewQuery::class, ['id' => $licenceId], $overviewData);

        $postData = [
            'id' => $licenceId,
            'version' => '1',
            'details' => [],
        ];

        $this->setPost($postData);

        $form->shouldReceive('setData')
            ->once()
            ->with($postData)
            ->andReturnSelf();

        $form->shouldReceive('isValid')->withNoArgs()
            ->once()
            ->andReturn(false);

        $this->mockLicenceOverviewHelper->shouldReceive('getViewData')
            ->with($overviewData)
            ->once()
            ->andReturn([]);

        $this->mockFormHelper->shouldReceive('createForm')
            ->once()
            ->with('LicenceOverview')
            ->andReturn($form);

        $this->mockTcAreaSelect($form);

        $this->mockRender();

        $view = $this->sut->indexAction();
        $this->assertSame('sections/licence/pages/overview', $view->getTemplate());
    }

    private function mockTcAreaSelect(mixed $form): void
    {
        $tcAreaOptions = [
            'A' => 'Traffic area A',
            'B' => 'Traffic area B',
        ];

        $form->shouldReceive('get')->with('details')->andReturn(
            m::mock(FieldsetInterface::class)
                ->shouldReceive('get')
                    ->with('leadTcArea')
                    ->andReturn(
                        m::mock(Select::class)
                            ->shouldReceive('setValueOptions')
                            ->with($tcAreaOptions)
                            ->andReturnNull()
                            ->getMock()
                    )
                ->getMock()
        );
    }

    public function testIndexActionUnlicensedRedirect(): void
    {
        $licenceId = 123;
        $organisationId = 1;

        $overviewData = [
            'id' => $licenceId,
            'status' => [
                'id' => RefData::LICENCE_STATUS_UNLICENSED,
            ],
            'organisation' => [
                'id' => $organisationId,
                'isUnlicensed' => true,
            ],
        ];

        $this->sut->shouldAllowMockingMethod('params')->expects('params')
            ->with('licence')
            ->andReturn($licenceId);

        $this->mockFormHelper->expects('createForm')
            ->with('LicenceOverview')
            ->andReturnNull();

        $this->expectQuery(OverviewQuery::class, ['id' => $licenceId], $overviewData);

        $redirect = m::mock(Redirect::class);
        $this->sut->shouldAllowMockingMethod('redirect')->expects('redirect')->withNoArgs()->andReturn($redirect);
        $redirect->expects('toRoute')
            ->with('operator-unlicensed', ['organisation' => 1])
            ->andReturn('REDIRECT');

        $this->assertSame('REDIRECT', $this->sut->indexAction());
    }
}
