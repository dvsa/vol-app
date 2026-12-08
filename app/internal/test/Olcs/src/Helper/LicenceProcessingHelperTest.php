<?php

declare(strict_types=1);

namespace OlcsTest\Helper;

use Olcs\Helper\LicenceProcessingHelper;

/**
 * Class LicenceProcessingHelper Test
 * @author Ian Lindsay <ian@hemera-business-services.co.uk>
 */
final class LicenceProcessingHelperTest extends \PHPUnit\Framework\TestCase
{
    private LicenceProcessingHelper $sut;

    public function setUp(): void
    {
        $this->sut = new LicenceProcessingHelper();

        parent::setUp();
    }

    /**
     *
     * @param int $licenceId
     * @param string $activeSection
     * @param array $sections
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('getNavigationProvider')]
    public function testGetNavigation(mixed $licenceId, mixed $activeSection, mixed $sections): void
    {
        $expected = [];

        //work out expected data
        foreach ($sections as $section => $val) {
            $expected[] = [
                'label' => 'internal-licence-processing-' . $section . '-label',
                'title' => 'internal-licence-processing-' . $section . '-title',
                'route' => 'licence/processing/' . $section,
                'use_route_match' => true,
                'params' => [
                    'licence' => $licenceId
                ],
                'active' => $activeSection == $section ? true : false
            ];
        }

        $this->sut->setSections($sections);

        $this->assertSame($expected, $this->sut->getNavigation($licenceId, $activeSection));
    }

    public static function getNavigationProvider(): \Iterator
    {
        yield [7, 'notes', ['notes' => [], 'tasks' => []]];
        yield [7, 'tasks', ['notes' => [], 'tasks' => []]];
    }
}
