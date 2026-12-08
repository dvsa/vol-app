<?php

declare(strict_types=1);

namespace CommonTest\Helper;

use Common\Service\Cqrs\Query\CachingQueryService as QueryService;
use Common\Service\Data\CategoryDataService;
use Common\Service\Helper\FormHelperService;
use Common\Service\Helper\DateHelperService;
use Common\Service\Helper\TranslationHelperService;
use Common\Service\Helper\TransportManagerHelperService;
use Common\Service\Helper\UrlHelperService;
use Common\Service\Table\TableBuilder;
use Common\Service\Table\TableFactory;
use Laminas\Form\Element;
use Laminas\Form\Fieldset;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Dvsa\Olcs\Transfer\Util\Annotation\AnnotationBuilder as TransferAnnotationBuilder;
use Dvsa\Olcs\Transfer\Query\QueryContainerInterface;
use Common\Service\Cqrs\Response;

#[\PHPUnit\Framework\Attributes\CoversClass(\Common\Service\Helper\TransportManagerHelperService::class)]
final class TransportManagerHelperServiceTest extends MockeryTestCase
{
    /** @var TransportManagerHelperService */
    protected $sut;

    /** @var TransferAnnotationBuilder */
    private $transferAnnotationBuilder;

    /** @var QueryService */
    private $queryService;

    /** @var FormHelperService */
    private $formHelper;

    /** @var DateHelperService */
    private $dateHelper;

    /** @var TranslationHelperService */
    private $translationHelper;

    /** @var UrlHelperService */
    private $urlHelper;

    /** @var TableFactory */
    private $tableService;

    /** @var QueryContainerInterface */
    private $query;

    #[\Override]
    protected function setUp(): void
    {
        $this->transferAnnotationBuilder = m::mock(TransferAnnotationBuilder::class);
        $this->queryService = m::mock(QueryService::class);
        $this->formHelper = m::mock(FormHelperService::class);
        $this->dateHelper = m::mock(DateHelperService::class);
        $this->translationHelper = m::mock(TranslationHelperService::class);
        $this->urlHelper = m::mock(UrlHelperService::class);
        $this->tableService = m::mock(TableFactory::class);
        $this->query = m::mock(QueryContainerInterface::class);

        $this->sut = new TransportManagerHelperService(
            $this->transferAnnotationBuilder,
            $this->queryService,
            $this->formHelper,
            $this->dateHelper,
            $this->translationHelper,
            $this->urlHelper,
            $this->tableService
        );
    }

    public function testGetCertificateFileData(): void
    {
        $tmId = 111;
        $file = ['name' => 'foo.txt'];

        $expected = [
            'transportManager' => 111,
            'description' => 'foo.txt',
            'issuedDate' => '2015-01-01 10:10:10',
            'category' => CategoryDataService::CATEGORY_TRANSPORT_MANAGER,
            'subCategory' => CategoryDataService::DOC_SUB_CATEGORY_TRANSPORT_MANAGER_CPC_OR_EXEMPTION
        ];

        $this->dateHelper->shouldReceive('getDate')->with('Y-m-d H:i:s')
            ->andReturn('2015-01-01 10:10:10')
            ->once();

        $response = $this->sut->getCertificateFileData($tmId, $file);

        $this->assertSame($expected, $response);
    }

    public function testRemoveTmTypeBothOption(): void
    {
        /** @var Element $mockTmTypeField */
        $mockTmTypeField = m::mock(Element::class);

        $this->formHelper->shouldReceive('removeOption')->once()->with($mockTmTypeField, 'tm_t_b')->andReturnNull();

        $this->sut->removeTmTypeBothOption($mockTmTypeField);
    }

    public function testPopulateOtherLicencesTable(): void
    {
        /** @var TableBuilder $otherLicencesTable */
        $otherLicencesTable = m::mock(TableBuilder::class);

        /** @var Fieldset $mockOtherLicenceField */
        $mockOtherLicenceField = m::mock(Fieldset::class);

        $this->formHelper->shouldReceive('populateFormTable')
            ->once()
            ->with($mockOtherLicenceField, $otherLicencesTable)
            ->andReturnNull();

        $this->sut->populateOtherLicencesTable($mockOtherLicenceField, $otherLicencesTable);
    }

    public function testGetResponsibilityFileData(): void
    {
        $tmId = 111;

        $expected = [
            'transportManager' => 111,
            'issuedDate' => '2014-01-20 10:10:10',
            'category' => CategoryDataService::CATEGORY_TRANSPORT_MANAGER,
            'subCategory' => CategoryDataService::DOC_SUB_CATEGORY_TRANSPORT_MANAGER_TM1_ASSISTED_DIGITAL
        ];

        // Expectations
        $this->dateHelper->expects('getDate')
            ->with(\DateTime::W3C)
            ->andReturn('2014-01-20 10:10:10');

        // Assertions
        $data = $this->sut->getResponsibilityFileData($tmId);

        $this->assertSame($expected, $data);
    }

    public function testGetConvictionsAndPenaltiesTable(): void
    {
        $tmId = 111;

        $tableData = [
            'foo' => 'bar'
        ];
        $mockTable = $this->expectedGetConvictionsAndPenaltiesTable($tableData);

        $this->assertSame($mockTable, $this->sut->getConvictionsAndPenaltiesTable($tmId));
    }

    public function testGetPreviousLicencesTable(): void
    {
        $tmId = 111;

        $tableData = [
            'foo' => 'bar'
        ];
        $mockTable = $this->expectGetPreviousLicencesTable($tableData);

        $this->assertSame($mockTable, $this->sut->getPreviousLicencesTable($tmId));
    }

    public function testAlterPreviousHistoryFieldsetTm(): void
    {
        $fieldset = m::mock(\Laminas\Form\Fieldset::class);
        $hasConvictions = m::mock(\Laminas\Form\Fieldset::class);
        $hasConvictions->expects('setOption')->with('hint', 'string')->andReturnNull();
        $convictions = m::mock(\Laminas\Form\Fieldset::class);
        $hasPreviousLicences = m::mock(\Laminas\Form\Fieldset::class);
        $previousLicences = m::mock(\Laminas\Form\Fieldset::class);
        $fieldset->expects('get')->with('hasConvictions')->andReturn($hasConvictions);
        $fieldset->expects('get')->with('convictions')->andReturn($convictions);
        $fieldset->expects('get')->with('previousLicences')->andReturn($previousLicences);

        $mockResponse = m::mock();

        // Expectations

        $tm = [
            'previousConvictions' => [
                'foo' => 'bar'
            ],
            'otherLicences' => [
                'foo' => 'bar'
            ]
        ];
        $convictionTable = $this->expectedGetConvictionsAndPenaltiesTable($tm['previousConvictions']);
        $licenceTable = $this->expectGetPreviousLicencesTable($tm['otherLicences']);

        $this->formHelper->shouldReceive('populateFormTable')
            ->once()
            ->with($convictions, $convictionTable, 'convictions')
            ->andReturnNull()
            ->shouldReceive('populateFormTable')
            ->once()
            ->with($previousLicences, $licenceTable, 'previousLicences')
            ->andReturnNull();

        $this->translationHelper->expects('translate')
            ->with('convictions-and-penalties-guidance-route-param')->andReturn('string');
        $this->translationHelper->expects('translateReplace')
            ->with('transport-manager.convictions-and-penalties.form.radio.hint', ['string'])->andReturn('string');

        $this->urlHelper->expects('fromRoute')->with('guides/guide', ['guide' => 'string'])->andReturn('string');

        $this->sut->alterPreviousHistoryFieldsetTm($fieldset, $tm);
    }

    public function testAlterPreviousHistoryFieldset(): void
    {
        $fieldset = m::mock(\Laminas\Form\Fieldset::class);
        $hasConvictions = m::mock(\Laminas\Form\Fieldset::class);
        $hasConvictions->shouldAllowMockingMethod('unsetValueOption')->expects('unsetValueOption')->with('Y')->andReturnNull();
        $hasConvictions->shouldAllowMockingMethod('unsetValueOption')->expects('unsetValueOption')->with('N')->andReturnNull();
        $hasConvictions->expects('setOption')->with('hint', 'string')->andReturnNull();
        $convictions = m::mock(\Laminas\Form\Fieldset::class);
        $convictions->expects('removeAttribute')->with('class')->andReturnNull();
        $hasPreviousLicences = m::mock(\Laminas\Form\Fieldset::class);
        $hasPreviousLicences->shouldAllowMockingMethod('unsetValueOption')->expects('unsetValueOption')->with('Y')->andReturnNull();
        $hasPreviousLicences->shouldAllowMockingMethod('unsetValueOption')->expects('unsetValueOption')->with('N')->andReturnNull();
        $previousLicences = m::mock(\Laminas\Form\Fieldset::class);
        $previousLicences->expects('removeAttribute')->with('class')->andReturnNull();
        $fieldset->shouldReceive('get')->with('hasConvictions')->times(3)->andReturn($hasConvictions);
        $fieldset->shouldReceive('get')->with('convictions')->twice()->andReturn($convictions);
        $fieldset->shouldReceive('get')->with('previousLicences')->twice()->andReturn($previousLicences);
        $fieldset->shouldReceive('get')->with('hasPreviousLicences')->twice()->andReturn($hasPreviousLicences);

        $tmId = 111;

        $mockResponse = m::mock(Response::class);

        // Expectations
        $this->transferAnnotationBuilder->expects('createQuery')
            ->with(\Dvsa\Olcs\Transfer\Query\Tm\TransportManager::class)
            ->andReturn($this->query);

        $mockResponse->expects('isOk')->withNoArgs()
            ->andReturn(true);
        $mockResponse->expects('getResult')->withNoArgs()
            ->andReturn(['id' => $tmId, 'removedDate' => null]);

        $this->queryService->expects('send')
            ->with($this->query)
            ->andReturn($mockResponse);

        $tm = [
            'previousConvictions' => [
                'foo' => 'bar'
            ],
            'otherLicences' => [
                'foo' => 'bar'
            ]
        ];
        $convictionTable = $this->expectedGetConvictionsAndPenaltiesTable($tm['previousConvictions']);
        $licenceTable = $this->expectGetPreviousLicencesTable($tm['otherLicences']);

        $this->formHelper->shouldReceive('populateFormTable')
            ->once()
            ->with($convictions, $convictionTable, 'convictions')
            ->andReturnNull()
            ->shouldReceive('populateFormTable')
            ->once()
            ->with($previousLicences, $licenceTable, 'previousLicences')
            ->andReturnNull();

        $this->translationHelper->expects('translate')
            ->with('convictions-and-penalties-guidance-route-param')->andReturn('string');
        $this->translationHelper->expects('translateReplace')
            ->with('transport-manager.convictions-and-penalties.form.radio.hint', ['string'])->andReturn('string');

        $this->urlHelper->expects('fromRoute')->with('guides/guide', ['guide' => 'string'])->andReturn('string');

        $this->sut->alterPreviousHistoryFieldset($fieldset, $tmId);
    }

    protected function expectedGetConvictionsAndPenaltiesTable(array $tableData): TableBuilder
    {
        // Mocks
        $mockTable = m::mock(TableBuilder::class);

        $mockResponse = m::mock(Response::class);

        $query = m::mock(QueryContainerInterface::class);

        // Expectations
        $this->transferAnnotationBuilder->shouldReceive('createQuery')
            ->with(\Dvsa\Olcs\Transfer\Query\PreviousConviction\GetList::class)
            ->andReturn($query);

        $mockResponse->shouldReceive('isOk')->withNoArgs()
            ->andReturn(true);
        $mockResponse->shouldReceive('getResult')->withNoArgs()
            ->andReturn(['results' => $tableData]);

        $this->queryService->shouldReceive('send')
            ->with($query)
            ->andReturn($mockResponse);

        $this->tableService->shouldReceive('prepareTable')
            ->once()
            ->with('tm.convictionsandpenalties', $tableData)
            ->andReturn($mockTable);

        return $mockTable;
    }

    protected function expectGetPreviousLicencesTable(array $tableData): TableBuilder
    {
        // Mocks
        $mockTable = m::mock(TableBuilder::class);

        $mockResponse = m::mock(Response::class);

        $query = m::mock(QueryContainerInterface::class);

        // Expectations
        $this->transferAnnotationBuilder->shouldReceive('createQuery')
            ->with(\Dvsa\Olcs\Transfer\Query\OtherLicence\GetList::class)
            ->andReturn($query);

        $mockResponse->shouldReceive('isOk')->withNoArgs()
            ->andReturn(true);
        $mockResponse->shouldReceive('getResult')->withNoArgs()
            ->andReturn(['results' => $tableData]);

        $this->queryService->shouldReceive('send')
            ->with($query)
            ->andReturn($mockResponse);

        $this->tableService->shouldReceive('prepareTable')
            ->once()
            ->with('tm.previouslicences', $tableData)
            ->andReturn($mockTable);

        return $mockTable;
    }
}
