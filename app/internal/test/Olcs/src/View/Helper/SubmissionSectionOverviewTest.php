<?php

declare(strict_types=1);

namespace OlcsTest\View\Helper;

use Olcs\View\Helper\SubmissionSectionOverview;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase as TestCase;

/**
 * Class SubmissionSectionOverview
 * @package OlcsTest\View\Helper
 */
final class SubmissionSectionOverviewTest extends TestCase
{
    /**
     * @param $input
     * @param $expected
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('provideInvoke')]
    public function testInvoke(mixed $input, mixed $expected): void
    {
        $sut = new SubmissionSectionOverview();

        $mockView = m::mock(\Laminas\View\Renderer\PhpRenderer::class);

        $mockViewHelper = m::mock(\Olcs\View\Helper\SubmissionSectionOverview::class);

        $mockView->shouldReceive('render')
            ->with('sections/cases/pages/submission/details', ['data' => ['data' => ['overview' => []]]])
            ->andReturnNull();

        $sut->setView($mockView);

        $this->assertEquals(
            $expected,
            $sut(
                $input['submissionSection'],
                $input['data']
            )
        );
    }

    /**
     * @param $input
     * @param $expected
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('provideInvokeNotPluggable')]
    public function testInvokeNotPluggable(mixed $input, mixed $expected): void
    {
        $sut = new SubmissionSectionOverview();

        $mockView = m::mock(\Laminas\View\Renderer\RendererInterface::class);

        $mockView->expects('render')
            ->with('sections/cases/pages/submission/details', ['data' => ['data' => ['overview' => []]]])
            ->andReturnNull();

        $sut->setView($mockView);

        $this->assertEquals(
            $expected,
            $sut(
                $input['submissionSection'],
                $input['data']
            )
        );
    }

    public static function provideInvoke(): \Iterator
    {
        yield [['submissionSection' => '', 'data' => []], ''];
        yield [['submissionSection' => [], 'data' => []], ''];
        yield [['submissionSection' => null, 'data' => []], ''];
        yield [['submissionSection' => false, 'data' => []], ''];
        yield [['submissionSection' => 'rubbish', 'data' => []], ''];
        yield [['submissionSection' => 'introduction', 'data' => []], ''];
    }

    public static function provideInvokeNotPluggable(): \Iterator
    {
        yield [['submissionSection' => 'rubbish', 'data' => []], ''];
        yield [['submissionSection' => 'submission_section_intr', 'data' => []], ''];
    }
}
