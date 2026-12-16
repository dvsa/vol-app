<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Domain\CommandHandler\Email;

use DateTime;
use Dvsa\Olcs\Api\Domain\Command\Email\SendEcmtShortTermApsgPartSuccessful as SendEcmtShortTermApsgPartSuccessfulCmd;
use Dvsa\Olcs\Api\Domain\Command\Result;
use Dvsa\Olcs\Api\Domain\CommandHandler\Email\SendEcmtShortTermApsgPartSuccessful as SendEcmtShortTermApsgPartSuccessfulHandler;
use Dvsa\Olcs\Api\Entity\Permits\IrhpApplication;
use Dvsa\Olcs\Api\Entity\Permits\IrhpPermitApplication;
use Dvsa\Olcs\Api\Entity\Fee\Fee;
use Dvsa\Olcs\Api\Entity\System\RefData;
use Dvsa\Olcs\Email\Data\Message;
use Dvsa\Olcs\Email\Domain\Command\SendEmail;
use Dvsa\Olcs\Email\Service\TemplateRenderer;
use Mockery as m;
use Dvsa\Olcs\Api\Entity\Permits\IrhpPermitStock;
use Dvsa\Olcs\Api\Entity\Permits\IrhpPermitWindow;

/**
 * Test the short term permit app part successful email
 */
final class SendEcmtShortTermApsgPartSuccessfulTest extends AbstractPermitTestCase
{
    public $orgEmails;
    public $contactDetails;
    public $userEmail;
    public $orgEmail1;
    public $orgEmail2;
    protected $commandClass = SendEcmtShortTermApsgPartSuccessfulCmd::class;
    protected $commandHandlerClass = SendEcmtShortTermApsgPartSuccessfulHandler::class;
    protected $template = 'ecmt-short-term-app-part-successful';
    protected $subject = 'email.ecmt.short.term.response.subject';
    protected $permitApplicationRepo = 'IrhpApplication';
    protected $applicationEntityClass = IrhpApplication::class;

    #[\PHPUnit\Framework\Attributes\DataProvider('dpTranslateToWelshLocaleMappings')]
    public function testHandleCommand(mixed $translateToWelsh, mixed $expectedLocale): void
    {
        $previousLocale = 'aa_DJ';
        $periodNameKey = 'period.name.translation.key';
        $periodName = 'Permits for journeys in January and Feburary 2020';

        $euro5PermitsRequired = 10;
        $euro6PermitsRequired = 11;
        $euro5PermitsGranted = 3;
        $euro6PermitsGranted = 8;

        $issueFeeAmount = '10.00';
        $issueFeeAmountFormatted = '10';
        $issueFeeTotal = '110.00';
        $issueFeeTotalFormatted = '110';

        $paymentDeadlineNumDays = 10;

        $issueFee = m::mock(Fee::class);
        $issueFee->expects('getFeeTypeAmount')->withNoArgs()
            ->andReturn($issueFeeAmount);
        $issueFee->expects('getOutstandingAmount')->withNoArgs()
            ->andReturn($issueFeeTotal);
        $issueFee->expects('getInvoicedDateTime')->withNoArgs()
            ->andReturn(new DateTime('8 March 2019'));

        $templateVars = [
            'applicationRef' => $this->applicationRef,
            'euro5PermitsRequired' => $euro5PermitsRequired,
            'euro6PermitsRequired' => $euro6PermitsRequired,
            'euro5PermitsGranted' => $euro5PermitsGranted,
            'euro6PermitsGranted' => $euro6PermitsGranted,
            'issueFeeAmount' => $issueFeeAmountFormatted,
            'issueFeeTotal' => $issueFeeTotalFormatted,
            'paymentDeadlineNumDays' => $paymentDeadlineNumDays,
            'issueFeeDeadlineDate' => '21 March 2019',
            'paymentUrl' => 'http://selfserve/permits/application/' . $this->permitAppId . '/awaiting-fee',
            'periodName' => 'Permits for journeys in January and Feburary 2020',
        ];

        $this->mockedSmServices['PermitsFeesDaysToPayIssueFeeProvider']->shouldReceive('getDays')
            ->once()
            ->withNoArgs()
            ->andReturn($paymentDeadlineNumDays);

        $this->mockedSmServices[TemplateRenderer::class]->shouldReceive('renderBody')->once()->with(
            m::type(Message::class),
            $this->template,
            $templateVars + ['licNo' => $this->licNo], // licNo added by AbstractEmailHandler
            'default'
        )->andReturnNull();

        $irhpPermitStock = m::mock(IrhpPermitStock::class);
        $irhpPermitStock->expects('getPeriodNameKey')->withNoArgs()
            ->andReturn($periodNameKey);

        $irhpPermitApplication = m::mock(IrhpPermitApplication::class);
        $irhpPermitWindow = m::mock(IrhpPermitWindow::class);
        $irhpPermitApplication->expects('getIrhpPermitWindow')->withNoArgs()->andReturn($irhpPermitWindow);
        $irhpPermitWindow->expects('getIrhpPermitStock')->withNoArgs()
            ->andReturn($irhpPermitStock);
        $irhpPermitApplication->expects('countPermitsAwarded')
            ->with(RefData::EMISSIONS_CATEGORY_EURO5_REF)
            ->andReturn($euro5PermitsGranted);
        $irhpPermitApplication->expects('countPermitsAwarded')
            ->with(RefData::EMISSIONS_CATEGORY_EURO6_REF)
            ->andReturn($euro6PermitsGranted);

        $this->repoMap['IrhpApplication']->shouldReceive('refresh')
            ->with($this->applicationEntity)
            ->once()
            ->globally()
            ->ordered()
            ->andReturnNull();

        $this->applicationEntity->shouldReceive('getCreatedBy')->once()->withNoArgs()->andReturn($this->userEntity);
        $this->applicationEntity->expects('getFirstIrhpPermitApplication')->withNoArgs()
            ->andReturn($irhpPermitApplication);
        $this->applicationEntity->shouldReceive('getLatestIssueFee')
            ->withNoArgs()
            ->once()
            ->globally()
            ->ordered()
            ->andReturn($issueFee);

        $this->organisation->shouldReceive('getAdminEmailAddresses')->withNoArgs()->once()->andReturn($this->orgEmails);

        $this->contactDetails->shouldReceive('getEmailAddress')->once()->withNoArgs()->andReturn($this->userEmail);
        $this->userEntity->shouldReceive('isInternal')->once()->withNoArgs()->andReturn(false);
        $this->userEntity->shouldReceive('getContactDetails')->once()->withNoArgs()->andReturn($this->contactDetails);

        $irhpPermitApplication->expects('getRequiredEuro5')->withNoArgs()
            ->andReturn($euro5PermitsRequired);
        $irhpPermitApplication->expects('getRequiredEuro6')->withNoArgs()
            ->andReturn($euro6PermitsRequired);

        $this->mockedSmServices['translator']->shouldReceive('getLocale')
            ->withNoArgs()
            ->once()
            ->andReturn($previousLocale)
            ->globally()
            ->ordered();
        $this->mockedSmServices['translator']->shouldReceive('setLocale')
            ->with($expectedLocale)
            ->once()
            ->globally()
            ->ordered()
            ->andReturnNull();
        $this->mockedSmServices['translator']->shouldReceive('translate')
            ->with($periodNameKey)
            ->once()
            ->globally()
            ->ordered()
            ->andReturn($periodName);
        $this->mockedSmServices['translator']->shouldReceive('setLocale')
            ->with($previousLocale)
            ->once()
            ->globally()
            ->ordered()
            ->andReturnNull();

        $this->licence->shouldReceive('getTranslateToWelsh')
            ->withNoArgs()->twice()
            ->andReturn($translateToWelsh);

        $expectedData = [
            'to' => $this->userEmail,
            'locale' => $expectedLocale,
            'subject' => $this->subject,
        ];

        $this->expectedSideEffect(SendEmail::class, $expectedData, new Result());

        $result = $this->sut->handleCommand($this->commandEntity);

        $this->assertSame(['IrhpApplication' => $this->permitAppId], $result->getIds());
        $this->assertSame(['Email sent'], $result->getMessages());

        /** @var Message $message */
        $message = $this->sut->getMessage();
        $this->assertSame($this->userEmail, $message->getTo());
        $this->assertSame($this->orgEmails, $message->getCc());
        $this->assertSame($this->subject, $message->getSubject());
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpTranslateToWelshLocaleMappings')]
    public function testHandleCommandForCreatedByInternalUser(mixed $translateToWelsh, mixed $expectedLocale): void
    {
        $previousLocale = 'aa_DJ';
        $periodNameKey = 'period.name.translation.key';
        $periodName = 'Permits for journeys in January and Feburary 2020';

        $euro5PermitsRequired = 10;
        $euro6PermitsRequired = 11;
        $euro5PermitsGranted = 3;
        $euro6PermitsGranted = 8;

        $issueFeeAmount = '10.00';
        $issueFeeAmountFormatted = '10';
        $issueFeeTotal = '110.00';
        $issueFeeTotalFormatted = '110';

        $paymentDeadlineNumDays = 10;

        $issueFee = m::mock(Fee::class);
        $issueFee->expects('getFeeTypeAmount')->withNoArgs()
            ->andReturn($issueFeeAmount);
        $issueFee->expects('getOutstandingAmount')->withNoArgs()
            ->andReturn($issueFeeTotal);
        $issueFee->expects('getInvoicedDateTime')->withNoArgs()
            ->andReturn(new DateTime('8 March 2019'));

        $templateVars = [
            'applicationRef' => $this->applicationRef,
            'euro5PermitsRequired' => $euro5PermitsRequired,
            'euro6PermitsRequired' => $euro6PermitsRequired,
            'euro5PermitsGranted' => $euro5PermitsGranted,
            'euro6PermitsGranted' => $euro6PermitsGranted,
            'issueFeeAmount' => $issueFeeAmountFormatted,
            'issueFeeTotal' => $issueFeeTotalFormatted,
            'paymentDeadlineNumDays' => '10',
            'issueFeeDeadlineDate' => '21 March 2019',
            'paymentUrl' => 'http://selfserve/permits/application/' . $this->permitAppId . '/awaiting-fee',
            'periodName' => 'Permits for journeys in January and Feburary 2020',
        ];

        $this->mockedSmServices['PermitsFeesDaysToPayIssueFeeProvider']->shouldReceive('getDays')
            ->once()
            ->withNoArgs()
            ->andReturn($paymentDeadlineNumDays);

        $this->mockedSmServices[TemplateRenderer::class]->shouldReceive('renderBody')->once()->with(
            m::type(Message::class),
            $this->template,
            $templateVars + ['licNo' => $this->licNo], // licNo added by AbstractEmailHandler
            'default'
        )->andReturnNull();

        $irhpPermitStock = m::mock(IrhpPermitStock::class);
        $irhpPermitStock->expects('getPeriodNameKey')->withNoArgs()
            ->andReturn($periodNameKey);

        $irhpPermitApplication = m::mock(IrhpPermitApplication::class);
        $irhpPermitWindow = m::mock(IrhpPermitWindow::class);
        $irhpPermitApplication->expects('getIrhpPermitWindow')->withNoArgs()->andReturn($irhpPermitWindow);
        $irhpPermitWindow->expects('getIrhpPermitStock')->withNoArgs()
            ->andReturn($irhpPermitStock);
        $irhpPermitApplication->expects('countPermitsAwarded')
            ->with(RefData::EMISSIONS_CATEGORY_EURO5_REF)
            ->andReturn($euro5PermitsGranted);
        $irhpPermitApplication->expects('countPermitsAwarded')
            ->with(RefData::EMISSIONS_CATEGORY_EURO6_REF)
            ->andReturn($euro6PermitsGranted);

        $this->repoMap['IrhpApplication']->shouldReceive('refresh')
            ->with($this->applicationEntity)
            ->once()
            ->globally()
            ->ordered()
            ->andReturnNull();

        $this->applicationEntity->shouldReceive('getCreatedBy')->once()->withNoArgs()->andReturn($this->userEntity);
        $this->applicationEntity->expects('getFirstIrhpPermitApplication')->withNoArgs()
            ->andReturn($irhpPermitApplication);
        $this->applicationEntity->shouldReceive('getLatestIssueFee')
            ->withNoArgs()
            ->once()
            ->globally()
            ->ordered()
            ->andReturn($issueFee);

        $this->organisation->shouldReceive('getAdminEmailAddresses')->withNoArgs()->once()->andReturn($this->orgEmails);

        $this->userEntity->shouldReceive('isInternal')->once()->withNoArgs()->andReturn(true);
        $this->userEntity->shouldReceive('getContactDetails')->never();

        $irhpPermitApplication->expects('getRequiredEuro5')->withNoArgs()
            ->andReturn($euro5PermitsRequired);
        $irhpPermitApplication->expects('getRequiredEuro6')->withNoArgs()
            ->andReturn($euro6PermitsRequired);

        $this->mockedSmServices['translator']->shouldReceive('getLocale')
            ->withNoArgs()
            ->once()
            ->andReturn($previousLocale)
            ->globally()
            ->ordered();
        $this->mockedSmServices['translator']->shouldReceive('setLocale')
            ->with($expectedLocale)
            ->once()
            ->globally()
            ->ordered()
            ->andReturnNull();
        $this->mockedSmServices['translator']->shouldReceive('translate')
            ->with($periodNameKey)
            ->once()
            ->globally()
            ->ordered()
            ->andReturn($periodName);
        $this->mockedSmServices['translator']->shouldReceive('setLocale')
            ->with($previousLocale)
            ->once()
            ->globally()
            ->ordered()
            ->andReturnNull();

        $this->licence->shouldReceive('getTranslateToWelsh')
            ->withNoArgs()->twice()
            ->andReturn($translateToWelsh);

        $expectedData = [
            'to' => $this->orgEmail1,
            'locale' => $expectedLocale,
            'subject' => $this->subject,
        ];

        $this->expectedSideEffect(SendEmail::class, $expectedData, new Result());

        $result = $this->sut->handleCommand($this->commandEntity);

        $this->assertSame(['IrhpApplication' => $this->permitAppId], $result->getIds());
        $this->assertSame(['Email sent'], $result->getMessages());

        /** @var Message $message */
        $message = $this->sut->getMessage();
        $this->assertSame($this->orgEmail1, $message->getTo());
        $this->assertSame([1 => $this->orgEmail2], $message->getCc());
        $this->assertSame($this->subject, $message->getSubject());
    }

    public static function dpTranslateToWelshLocaleMappings(): \Iterator
    {
        yield ['Y', 'cy_GB'];
        yield ['N', 'en_GB'];
    }
}
