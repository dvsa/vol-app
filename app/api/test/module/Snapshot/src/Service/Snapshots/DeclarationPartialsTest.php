<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Snapshot\Service\Snapshots;

use Dvsa\Olcs\Api\Service\EditorJs\ConverterService;
use Dvsa\Olcs\Snapshot\Service\Snapshots\TransportManagerApplication\Section\TransportManagerDeclarationReviewService;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class DeclarationPartialsTest extends TestCase
{
    private const string PARTIALS = __DIR__ . '/../../../../../../module/Snapshot/config/language/partials';
    private const string COMMON_PARTIALS = __DIR__
        . '/../../../../../../../../lib/olcs-common/Common/config/language/partials';
    private const array LONG_TEXT = [
        'markup-application-declaration-*',
        'markup-variation-declaration-*',
        'markup-continuation-full-declaration-*',
        TransportManagerDeclarationReviewService::GB_DECLARATION,
    ];

    #[DataProvider('dpDeclarations')]
    public function testShippedWordingIsWhatTheLongTextEditorWouldSave(string $file): void
    {
        $shipped = trim((string) file_get_contents($file));

        $this->assertSame($shipped, (new ConverterService())->purifyGovukHtml($shipped));
    }

    public function testTheTmDeclarationShipsTheSameWordingToSelfserveAndTheSnapshot(): void
    {
        $this->assertFileEquals(
            self::COMMON_PARTIALS . '/en_GB/' . TransportManagerDeclarationReviewService::GB_DECLARATION . '.phtml',
            self::PARTIALS . '/en_GB/' . TransportManagerDeclarationReviewService::GB_DECLARATION . '.phtml'
        );
    }

    public function testNoNiPartialSharesALongTextKey(): void
    {
        // An NI text saved on the record would replace such a partial, and NI wording that has slots would lose them
        foreach ([self::PARTIALS, self::COMMON_PARTIALS] as $root) {
            foreach (self::LONG_TEXT as $pattern) {
                $this->assertSame([], glob($root . '/*_NI/' . $pattern . '.phtml'));
            }
        }
    }

    public static function dpDeclarations(): \Iterator
    {
        foreach (self::LONG_TEXT as $pattern) {
            foreach (glob(self::PARTIALS . '/*/' . $pattern . '.phtml') as $file) {
                yield basename(dirname($file)) . '/' . basename($file, '.phtml') => [$file];
            }
        }
    }
}
