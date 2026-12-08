<?php

declare(strict_types=1);

namespace CommonTest\Common\Controller\Lva\Adapters;

use Common\Controller\Lva\Adapters\ApplicationFinancialEvidenceAdapter;
use Common\Service\Cqrs\Query\CachingQueryService;
use Common\Service\Data\CategoryDataService as Category;
use Dvsa\Olcs\Transfer\Query\Document\DocumentAnalysisList;
use Dvsa\Olcs\Transfer\Util\Annotation\AnnotationBuilder;
use Psr\Container\ContainerInterface;
use Laminas\Form\ElementInterface;
use Laminas\Form\Form;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Laminas\Form\FieldsetInterface;
use Common\Service\Cqrs\Response;

final class ApplicationFinancialEvidenceAdapterTest extends MockeryTestCase
{
    private ApplicationFinancialEvidenceAdapter&m\MockInterface $sut;

    private ContainerInterface&m\MockInterface $container;

    #[\Override]
    protected function setUp(): void
    {
        $this->container = m::mock(ContainerInterface::class);
        $this->sut = m::mock(ApplicationFinancialEvidenceAdapter::class, [$this->container])
            ->makePartial()
            ->shouldAllowMockingProtectedMethods();
    }

    public function testAlterFormForLva(): void
    {
        $mockForm = m::mock(Form::class)
            ->shouldReceive('get')
            ->with('finance')
            ->andReturn(
                m::mock(FieldsetInterface::class)
                    ->shouldReceive('get')
                    ->with('requiredFinance')
                    ->andReturn(
                        m::mock(ElementInterface::class)
                            ->shouldReceive('setValue')
                            ->with('markup-required-finance-application')
                            ->once()
                            ->andReturnNull()
                            ->getMock()
                    )
                    ->once()
                    ->getMock()
            )
            ->once()
            ->getMock();

        $this->assertNull($this->sut->alterFormForLva($mockForm));
    }

    public function testGetUploadMetaData(): void
    {
        $applicationId = 1;
        $licenceId = 2;
        $file = [
            'name' => 'foo'
        ];

        $this->sut->shouldReceive('getData')
            ->with($applicationId)
            ->andReturn(['licence' => ['id' => $licenceId]])
            ->once();

        $expected = [
            'application' => $applicationId,
            'description' => $file['name'],
            'category'    => Category::CATEGORY_APPLICATION,
            'subCategory' => Category::DOC_SUB_CATEGORY_FINANCIAL_EVIDENCE_DIGITAL,
            'licence'     => $licenceId,
        ];

        $this->assertSame($expected, $this->sut->getUploadMetaData($file, $applicationId));
    }

    public function testGetData(): void
    {
        $applicationId = 1;

        $this->container->shouldReceive('get')
            ->with(AnnotationBuilder::class)
            ->andReturn(
                m::mock(AnnotationBuilder::class)
                    ->shouldReceive('createQuery')
                    ->andReturn('query')
                    ->once()
                    ->getMock()
            )
            ->once()
            ->shouldReceive('get')
            ->with(CachingQueryService::class)
            ->andReturn(
                m::mock()
                    ->shouldReceive('send')
                    ->with('query')
                    ->andReturn(
                        m::mock()
                            ->shouldReceive('getResult')->withNoArgs()
                            ->once()
                            ->andReturn('foo')
                            ->getMock()
                    )
                    ->once()
                    ->getMock()
            )
            ->once()
            ->getMock();

        $this->assertSame('foo', $this->sut->getData($applicationId, true));
        // testing cache
        $this->assertSame('foo', $this->sut->getData($applicationId, false));
    }

    public function testGetDocumentsMergesAnalysisStatus(): void
    {
        $applicationId = 1;

        $this->sut->shouldReceive('getData')
            ->with($applicationId)
            ->andReturn(['documents' => [
                ['id' => 101, 'description' => 'doc-a.pdf'],
                ['id' => 102, 'description' => 'doc-b.pdf'],
            ]])
            ->once();

        $this->sut->shouldReceive('getAnalysesByDocumentId')
            ->with($applicationId)
            ->andReturn([
                101 => ['status' => 'SUCCESS'],
                // no entry for 102
            ])
            ->once();

        $result = $this->sut->getDocuments($applicationId, true);

        $this->assertSame('SUCCESS', $result[0]['analysisStatus']);
        $this->assertNull($result[1]['analysisStatus']);
    }

    /**
     * DocumentAnalysisList is internal-only (IsInternalUser), so when analysis
     * status is not requested (e.g. selfserve) the adapter must not query it at all.
     */
    public function testGetDocumentsDoesNotQueryAnalysesWhenAnalysisStatusNotRequested(): void
    {
        $applicationId = 1;
        $documents = [
            ['id' => 101, 'description' => 'doc-a.pdf'],
        ];

        $this->sut->shouldReceive('getData')
            ->with($applicationId)
            ->andReturn(['documents' => $documents])
            ->once();

        $this->sut->shouldNotReceive('getAnalysesByDocumentId');

        $result = $this->sut->getDocuments($applicationId);

        $this->assertSame($documents, $result);
        $this->assertArrayNotHasKey('analysisStatus', $result[0]);
    }

    public function testGetDocumentsReturnsEmptyArrayWhenDocumentsIsNotArray(): void
    {
        $applicationId = 1;

        $this->sut->shouldReceive('getData')
            ->with($applicationId)
            ->andReturn(['documents' => null])
            ->once();

        $this->sut->shouldReceive('getAnalysesByDocumentId')
            ->with($applicationId)
            ->andReturn([])
            ->once();

        $this->assertSame([], $this->sut->getDocuments($applicationId, true));
    }

    public function testGetAnalysesByDocumentIdReturnsEmptyArrayWhenResponseNotOk(): void
    {
        $applicationId = 1;

        $mockResponse = m::mock()
            ->shouldReceive('isOk')->withNoArgs()->andReturn(false)->once()
            ->getMock();

        $this->container->shouldReceive('get')
            ->with(AnnotationBuilder::class)
            ->andReturn(
                m::mock(AnnotationBuilder::class)->shouldReceive('createQuery')->andReturn('query')->once()->getMock()
            )
            ->once()
            ->shouldReceive('get')
            ->with(CachingQueryService::class)
            ->andReturn(
                m::mock()->shouldReceive('send')->with('query')->andReturn($mockResponse)->once()->getMock()
            )
            ->once()
            ->getMock();

        $method = new \ReflectionMethod($this->sut, 'getAnalysesByDocumentId');
        $method->setAccessible(true);

        $this->assertSame([], $method->invoke($this->sut, $applicationId));
    }

    /**
     * The first row per document wins, so the query must ask for one page, newest first. The
     * paging and ordering fields are required by the transfer validation.
     */
    public function testGetAnalysesByDocumentIdIndexesByDocumentId(): void
    {
        $applicationId = 1;

        $mockResponse = m::mock(Response::class)
            ->shouldReceive('isOk')->withNoArgs()->andReturn(true)->once()
            ->shouldReceive('getResult')->withNoArgs()->andReturn([
                'analyses' => [
                    ['documentId' => 101, 'status' => 'SUCCESS'],
                    ['documentId' => 102, 'status' => 'PENDING'],
                ],
            ])->once()
            ->getMock();

        $this->container->shouldReceive('get')
            ->with(AnnotationBuilder::class)
            ->andReturn(
                m::mock(AnnotationBuilder::class)->shouldReceive('createQuery')
                    ->with(m::on(static fn(DocumentAnalysisList $dto): bool => $dto instanceof DocumentAnalysisList
                        && $dto->getApplication() === $applicationId
                        && $dto->getPage() === 1
                        && $dto->getLimit() === 100
                        && $dto->getSort() === 'createdOn'
                        && $dto->getOrder() === 'DESC'))
                    ->andReturn('query')->once()->getMock()
            )
            ->once()
            ->shouldReceive('get')
            ->with(CachingQueryService::class)
            ->andReturn(
                m::mock()->shouldReceive('send')->with('query')->andReturn($mockResponse)->once()->getMock()
            )
            ->once()
            ->getMock();

        $method = new \ReflectionMethod($this->sut, 'getAnalysesByDocumentId');
        $method->setAccessible(true);

        $result = $method->invoke($this->sut, $applicationId);

        $this->assertEquals(['status' => 'SUCCESS', 'documentId' => 101], $result[101]);
        $this->assertEquals(['status' => 'PENDING', 'documentId' => 102], $result[102]);
    }
}
