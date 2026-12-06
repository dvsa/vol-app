<?php

declare(strict_types=1);

namespace CommonTest\Service\Qa\Custom\Ecmt;

use Common\Form\QaForm;
use Common\Service\Qa\Custom\Common\IsValidBasedWarningAdder;
use Common\Service\Qa\Custom\Ecmt\InternationalJourneysDataHandler;
use Common\Service\Qa\Custom\Ecmt\InternationalJourneysIsValidHandler;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;

/**
 * InternationalJourneysDataHandlerTest
 *
 * @author Jonathan Thomas <jonathan@opalise.co.uk>
 */
final class InternationalJourneysDataHandlerTest extends MockeryTestCase
{
    public function testSetData(): void
    {
        $qaForm = m::mock(QaForm::class);

        $internationalJourneysIsValidHandler = m::mock(InternationalJourneysIsValidHandler::class);

        $isValidBasedWarningAdder = m::mock(IsValidBasedWarningAdder::class);
        $isValidBasedWarningAdder->shouldReceive('add')
            ->with($internationalJourneysIsValidHandler, $qaForm, 'permits.form.trips.warning', 20)
            ->once()
            ->andReturnNull();

        $internationalJourneysDataHandler = new InternationalJourneysDataHandler(
            $isValidBasedWarningAdder,
            $internationalJourneysIsValidHandler
        );

        $internationalJourneysDataHandler->setData($qaForm);
    }
}
