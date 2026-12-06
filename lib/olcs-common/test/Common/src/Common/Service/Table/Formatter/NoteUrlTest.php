<?php

/**
 * Note Url formatter test
 *
 * @author Alex.Peshkov <alex.peshkov@valtech.co.uk>
 */

declare(strict_types=1);

namespace CommonTest\Service\Table\Formatter;

use Common\Module;
use Common\Service\Helper\UrlHelperService;
use Common\Service\Table\Formatter\NoteUrl;
use Laminas\Http\Request;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;

/**
 * Note Url formatter test
 *
 * @author Alex.Peshkov <alex.peshkov@valtech.co.uk>
 */
final class NoteUrlTest extends MockeryTestCase
{
    public $request;
    protected $urlHelper;

    protected $sut;

    #[\Override]
    protected function setUp(): void
    {
        $this->urlHelper = m::mock(UrlHelperService::class);
        $this->request = m::mock(Request::class);
        $this->sut = new NoteUrl($this->request, $this->urlHelper);
    }

    /**
     * Test the format method
     */
    public function testFormat(): void
    {
        $data = [
            'id' => 1,
            'createdOn' => '2015-01-01 10:10'
        ];

        $this->urlHelper
            ->expects('fromRoute')
            ->with(
                null,
                ['action' => 'edit', 'id' => $data['id']],
                ['query' => ['foo' => 'bar']],
                true
            )
            ->andReturn('the_url')
            ->getMock();

        $this->request
            ->shouldReceive('getQuery')->withNoArgs()
            ->andReturn(
                m::mock()
                    ->shouldReceive('toArray')->withNoArgs()
                    ->once()
                    ->andReturn(['foo' => 'bar'])
                    ->getMock()
            )
            ->once()
            ->getMock();

        $expectedLink = '<a class="govuk-link js-modal-ajax" href="the_url">'
            . new \DateTime($data['createdOn'])->format(Module::$dateFormat) . '</a>';

        $this->assertEquals($expectedLink, $this->sut->format($data, []));
    }
}
