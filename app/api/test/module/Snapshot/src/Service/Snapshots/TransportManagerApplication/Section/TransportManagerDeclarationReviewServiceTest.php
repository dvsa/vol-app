<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Snapshot\Service\Snapshots\TransportManagerApplication\Section;

use Dvsa\Olcs\Api\Entity\Application\Application;
use Dvsa\Olcs\Api\Entity\Tm\TransportManagerApplication;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Dvsa\Olcs\Snapshot\Service\Snapshots\TransportManagerApplication\Section\AbstractReviewServiceServices;
use Dvsa\Olcs\Snapshot\Service\Snapshots\TransportManagerApplication\Section\TransportManagerDeclarationReviewService;
use Laminas\I18n\Translator\TranslatorInterface;

/**
 * TransportManagerDeclarationReviewServiceTest
 *
 * @author Mat Evans <mat.evans@valtech.co.uk>
 */
final class TransportManagerDeclarationReviewServiceTest extends MockeryTestCase
{
    protected $sut;

    /** @var TranslatorInterface */
    protected $mockTranslator;

    #[\Override]
    public function setUp(): void
    {
        $this->mockTranslator = m::mock(TranslatorInterface::class);

        $abstractReviewServiceServices = m::mock(AbstractReviewServiceServices::class);
        $abstractReviewServiceServices->expects('getTranslator')
            ->withNoArgs()
            ->andReturn($this->mockTranslator);

        $this->sut = new TransportManagerDeclarationReviewService($abstractReviewServiceServices);
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpRecords')]
    public function testUsesTheLongTextRecordAsItIsWhateverTheTypeOrCategory(string $niFlag, string $key): void
    {
        $this->mockTranslator->expects('translate')
            ->with($key)
            ->andReturn('<p class="govuk-body">Keep records for 100% of journeys</p>');

        // Nothing else is mocked, so asking for the type or the category would fail the test
        $application = m::mock(Application::class);
        $application->expects('getNiFlag')->withNoArgs()->andReturn($niFlag);

        $tma = m::mock(TransportManagerApplication::class);
        $tma->expects('getApplication')->withNoArgs()->andReturn($application);

        $this->assertSame(
            ['markup' => '<p class="govuk-body">Keep records for 100% of journeys</p>'],
            $this->sut->getConfig($tma)
        );
    }

    public static function dpRecords(): \Iterator
    {
        yield 'GB' => ['N', 'markup-tma-tm_declaration'];
        yield 'NI' => ['Y', 'markup-tma-tm_declaration-ni'];
    }
}
