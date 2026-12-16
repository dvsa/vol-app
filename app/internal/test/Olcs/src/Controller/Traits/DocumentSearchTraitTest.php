<?php

declare(strict_types=1);

namespace OlcsTest\Controller\Traits;

use Common\Service\Helper\FormHelperService;
use Dvsa\Olcs\Utils\Constants\FilterOptions;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Olcs\Service\Data\DocumentSubCategory;
use Laminas\Form\Element\Select;
use Laminas\Http\Request;
use OlcsTest\Controller\Traits\Stub\StubDocumentSearchTrait;

#[\PHPUnit\Framework\Attributes\CoversTrait(\Olcs\Controller\Traits\DocumentSearchTrait::class)]
final class DocumentSearchTraitTest extends MockeryTestCase
{
    private FormHelperService&m\MockInterface $mockFormHelper;
    private DocumentSubCategory&m\MockInterface $docSubCategoryDataService;

    public const int CAT_ID = 8001;

    private StubDocumentSearchTrait&m\MockInterface $sut;

    #[\Override]
    public function setUp(): void
    {
        $this->mockFormHelper = m::mock(FormHelperService::class);
        $this->docSubCategoryDataService = m::mock(DocumentSubCategory::class)->makePartial();
        $this->sut = m::mock(\OlcsTest\Controller\Traits\Stub\StubDocumentSearchTrait::class, [
            $this->mockFormHelper,
            $this->docSubCategoryDataService
        ])
            ->makePartial()
            ->shouldAllowMockingProtectedMethods(true);
    }

    public function testUpdateSelectValueOptions(): void
    {
        $options = [
            'exists1' => 'exists1_Val',
            'exists2' => 'exists2_Val',
            'exists3' => 'exists3_Val',
        ];

        $changeOptions =
            [
                'exists2' => 'exists2_NewVal',
                'new1' => 'new Val',
                'exists1' => null,
                'new2' => '',
                'new3' => null,
            ];

        $mockEl = m::mock(\Laminas\Form\Element\Select::class);
        $mockEl->shouldReceive('getValueOptions')->withNoArgs()->once()->andReturn($options);
        $mockEl->shouldReceive('setValueOptions')
            ->with(['exists2' => 'exists2_NewVal', 'new1' => 'new Val', 'new2' => '', 'exists3' => 'exists3_Val'])
            ->once()
            ->andReturnUsing(
                function (array $arg) {
                    $this->assertEquals([
                        'exists2' => 'exists2_NewVal',
                        'exists3' => 'exists3_Val',
                        'new1' => 'new Val',
                        'new2' => '',
                    ], $arg);

                    return $this;
                }
            );

        $this->sut->traitUpdateSelectValueOptions($mockEl, $changeOptions);
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpTestMapDocumentFilters')]
    public function testMapDocumentFilters(mixed $extra, mixed $expect): void
    {
        $mockRequest = m::mock(\Laminas\Http\Request::class);
        $query = m::mock();
        $mockRequest->expects('getQuery')->withNoArgs()->andReturn($query);
        $query->shouldReceive('toArray')->withNoArgs()->once()->andReturn(['query' => 'unit_Query']);

        $this->sut->shouldAllowMockingMethod('getRequest')->shouldReceive('getRequest')->withNoArgs()->once()->andReturn($mockRequest);

        $this->assertEquals($expect, $this->sut->traitMapDocumentFilters($extra));
    }

    public static function dpTestMapDocumentFilters(): \Iterator
    {
        $def = [
            'sort' => 'issuedDate',
            'order' => 'DESC',
            'page' => 1,
            'limit' => 10,
            'showDocs' => FilterOptions::SHOW_ALL,
            'query' => 'unit_Query',
            'hideUnsubmittedApplicationDocs' => 'Y',
        ];
        yield [
            'extra' => [
                'sort' => null,
                'order' => '',
                'page' => 0,
                'showDocs' => '0',
                'isExternal' => 'internal',
                'newKey' => 'unit_NewKey',
            ],
            'expect' =>
                [
                    'limit' => 10,
                    'isExternal' => 'N',
                    'newKey' => 'unit_NewKey',
                    'query' => 'unit_Query',
                    'hideUnsubmittedApplicationDocs' => 'Y',
                ],
        ];
        yield [
            'extra' => [
                'order' => 'unit_newOrder',
                'key1' => false,
                'isExternal' => 'external',
            ],
            'expect' =>
                [
                    'order' => 'unit_newOrder',
                    'key1' => false,
                    'isExternal' => 'Y',
                ] + $def,
        ];
        yield [
            'extra' => [
                'isExternal' => 'invalid',
            ],
            'expect' => $def,
        ];
    }

    public function testGetDocumentForm(): void
    {
        $expectCategory = 8777;
        $filters = [
            'category' => $expectCategory,
        ];

        $mockRequest = m::mock(\Laminas\Http\Request::class);

        $mockField = m::mock(Select::class)->makePartial()
            ->shouldReceive('setValueOptions')->once()->with(m::hasKey(FilterOptions::SHOW_ALL))->andReturnNull()
            ->getMock();
        $mockFormatSelect = m::mock(\Laminas\Form\Element\Select::class);
        $mockFormatSelect->shouldReceive('setValueOptions')->with(['' => 'All', 'RTF' => 'RTF', 'D' => 'D'])->once()
            ->andReturnNull();

        $mockForm = m::mock(\Laminas\Form\FormInterface::class)->makePartial()
            ->shouldReceive('setData')->once()->with($filters)->andReturnNull()
            ->shouldReceive('get')->once()->with('showDocs')->andReturn($mockField)
            ->shouldReceive('get')->once()->with('format')->andReturn($mockFormatSelect)
            ->getMock();

        $this->mockFormHelper
            ->shouldReceive('createForm')->once()->with('DocumentsHome', false)->andReturn($mockForm)
            ->shouldReceive('setFormActionFromRequest')->once()->with($mockForm, $mockRequest)->andReturnNull();

        $this->docSubCategoryDataService
            ->shouldReceive('setCategory')->once()->with($expectCategory)->andReturnNull()
            ->getMock();

        $mockDocumentListResponse = m::mock(\Common\Service\Cqrs\Response::class);
        $mockDocumentListResponse->shouldReceive('isOk')->with()->once()->andReturn(true);
        $mockDocumentListResponse->shouldReceive('getResult')->with()->once()->andReturn(
            ['extra' => ['extensionList' => ['RTF', 'D']]]
        );

        //  call
        $this->sut
            ->shouldAllowMockingMethod('getRequest')->shouldReceive('getRequest')->withNoArgs()->once()->andReturn($mockRequest)
            ->getMock()->shouldAllowMockingMethod('handleQuery')->shouldReceive('handleQuery')->once()->andReturn($mockDocumentListResponse);

        $this->sut->traitGetDocumentForm($filters);
    }

    public function testGetDocumentsTable(): void
    {
        $mockDocumentListResponse = m::mock(\Common\Service\Cqrs\Response::class);
        $mockDocumentListResponse->shouldReceive('isOk')->with()->once()->andReturn(true);
        $mockDocumentListResponse->shouldReceive('getResult')->with()->once()->andReturn('DOCUMENT_LIST');

        $mockRequest = m::mock(Request::class);
        $mockRequest->shouldReceive('getQuery')->with()->once()->andReturn('QUERY');
        $uri = m::mock();
        $mockRequest->expects('getUri')->withNoArgs()->andReturn($uri);
        $uri->shouldReceive('getQuery')->with()->once()->andReturn(null);

        $filters = ['foo' => 'bar'];
        $this->sut->shouldAllowMockingMethod('getRequest')->shouldReceive('getRequest')->with()->twice()->andReturn($mockRequest);
        $this->sut->shouldAllowMockingMethod('handleQuery')->shouldReceive('handleQuery')->once()->andReturn($mockDocumentListResponse);
        $this->sut->shouldReceive('getDocumentTableName')->with()->once()->andReturn('TABLE_NAME');
        $this->sut->shouldAllowMockingMethod('getTable')->shouldReceive('getTable')
            ->with('TABLE_NAME', 'DOCUMENT_LIST', ['foo' => 'bar', 'query' => 'QUERY'])
            ->once()
            ->andReturn('TABLE');

        $this->assertSame('TABLE', $this->sut->getDocumentsTable($filters));
    }

    public function testGetExtensionListNoValues(): void
    {
        $mockDocumentListResponse = m::mock(\Common\Service\Cqrs\Response::class);
        $mockDocumentListResponse->shouldReceive('isOk')->with()->once()->andReturn(true);
        $mockDocumentListResponse->shouldReceive('getResult')->with()->once()->andReturn([]);

        $filters = ['foo' => 'bar'];
        $this->sut->shouldAllowMockingMethod('handleQuery')->shouldReceive('handleQuery')->once()->andReturn($mockDocumentListResponse);

        $this->assertSame([], $this->sut->getDocumentsExtensionList($filters));
    }

    public function testNullIsExternalDoesNotOverrideQueryWhenPassedAsExtraParameter(): void
    {
        $query = ['isExternal' => 'external'];
        $overrides = ['isExternal' => null];

        $mockRequest = m::mock(\Laminas\Http\Request::class);
        $queryMock = m::mock();
        $mockRequest->expects('getQuery')->withNoArgs()->andReturn($queryMock);
        $queryMock->shouldReceive('toArray')->withNoArgs()->once()->andReturn($query);
        $this->sut->shouldAllowMockingMethod('getRequest')->shouldReceive('getRequest')->withNoArgs()->once()->andReturn($mockRequest);

        $filters = $this->sut->traitMapDocumentFilters($overrides);

        $this->assertSame('Y', $filters['isExternal']);
    }

    public function testExternalDoesNotOverrideQueryWhenPassedAsExtraParameter(): void
    {
        $query = ['isExternal' => 'internal'];
        $overrides = ['isExternal' => 'external'];

        $mockRequest = m::mock(\Laminas\Http\Request::class);
        $queryMock = m::mock();
        $mockRequest->expects('getQuery')->withNoArgs()->andReturn($queryMock);
        $queryMock->shouldReceive('toArray')->withNoArgs()->once()->andReturn($query);
        $this->sut->shouldAllowMockingMethod('getRequest')->shouldReceive('getRequest')->withNoArgs()->once()->andReturn($mockRequest);

        $filters = $this->sut->traitMapDocumentFilters($overrides);

        $this->assertSame('N', $filters['isExternal']);
    }

    public function testHideUnsubmittedApplicationDocsCannotBeTurnedOffFromQuery(): void
    {
        $mockRequest = m::mock(\Laminas\Http\Request::class);
        $query = m::mock();
        $mockRequest->expects('getQuery')->withNoArgs()->andReturn($query);
        $query->shouldReceive('toArray')->withNoArgs()->once()->andReturn(['hideUnsubmittedApplicationDocs' => 'N']);
        $this->sut->shouldAllowMockingMethod('getRequest')->shouldReceive('getRequest')->withNoArgs()->once()->andReturn($mockRequest);

        $filters = $this->sut->traitMapDocumentFilters([]);

        $this->assertSame('Y', $filters['hideUnsubmittedApplicationDocs']);
    }
}
