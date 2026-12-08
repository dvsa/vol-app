<?php

declare(strict_types=1);

namespace CommonTest\Common\FormService\Form\Lva\BusinessDetails;

use Common\RefData;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Common\FormService\Form\Lva\BusinessDetails\VariationBusinessDetails;
use Common\FormService\Form\Lva\Variation;
use Common\FormService\FormServiceManager;
use Common\Service\Helper\FormHelperService;

/**
 * Variation Business Details Test
 *
 * @author Rob Caiger <rob@clocal.co.uk>
 */
final class VariationBusinessDetailsTest extends MockeryTestCase
{
    private VariationBusinessDetails $sut;

    private FormServiceManager&m\MockInterface $fsl;

    private FormHelperService&m\MockInterface $formHelper;

    #[\Override]
    protected function setUp(): void
    {
        $this->formHelper = m::mock(\Common\Service\Helper\FormHelperService::class);
        $this->fsl = m::mock(\Common\FormService\FormServiceManager::class)->makePartial();

        $this->sut = new VariationBusinessDetails($this->formHelper, $this->fsl);
    }

    public function testAlterForm(): void
    {
        // Params
        $orgType = RefData::ORG_TYPE_REGISTERED_COMPANY;
        $hasInforceLicences = true;
        $hasOrganisationSubmittedLicenceApplication = false;

        // Mocks
        $mockForm = m::mock(\Common\Form\Form::class);
        $mockLva = m::mock(Variation::class);

        $this->fsl->setService('lva-variation', $mockLva);

        // Expectations
        $mockLva->expects('alterForm')
            ->with($mockForm)
            ->andReturnNull();

        $this->formHelper->expects('createForm')
            ->with('Lva\BusinessDetails')
            ->andReturn($mockForm);

        $form = $this->sut->getForm($orgType, $hasInforceLicences, $hasOrganisationSubmittedLicenceApplication);

        $this->assertSame($mockForm, $form);
    }
}
