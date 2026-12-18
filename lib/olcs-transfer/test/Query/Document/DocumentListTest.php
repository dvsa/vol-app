<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Transfer\Query\Document;

use Dvsa\Olcs\Transfer\Query\Document\DocumentList;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;

#[\PHPUnit\Framework\Attributes\CoversClass(\Dvsa\Olcs\Transfer\Query\Document\DocumentList::class)]
final class DocumentListTest extends MockeryTestCase
{
    public function testGetSet(): void
    {
        $data = [
            'isExternal' => 'unit_isExternal',
            'category' => 'unit_category',
            'documentSubCategory' => 'unit_documentSubCategory',
            'showDocs' => 'unit_showDocs',
            'irfoOrganisation' => 'unit_irfoOrganisation',
            'transportManager' => 'unit_transportManager',
            'busReg' => 'unit_busReg',
            'case' => 'unit_case',
            'licence' => 'unit_licence',
            'application' => 'unit_application',
            'irhpApplication' => 'unit_irhpApplication',
            'page' => 'unit_page',
            'limit' => 'unit_limit',
            'sort' => 'unit_sort',
            'order' => 'unit_order',
            'format' => 'foo',
            'onlyUnlinked' => 'Y',
        ];

        $sut = DocumentList::create($data);

        $this->assertSame('unit_isExternal', $sut->getIsExternal());
        $this->assertSame('unit_category', $sut->getCategory());
        $this->assertSame('unit_documentSubCategory', $sut->getDocumentSubCategory());
        $this->assertSame('unit_showDocs', $sut->getShowDocs());
        $this->assertSame('unit_irfoOrganisation', $sut->getIrfoOrganisation());
        $this->assertSame('unit_transportManager', $sut->getTransportManager());
        $this->assertSame('unit_busReg', $sut->getBusReg());
        $this->assertSame('unit_case', $sut->getCase());
        $this->assertSame('unit_licence', $sut->getLicence());
        $this->assertSame('unit_application', $sut->getApplication());
        $this->assertSame('unit_irhpApplication', $sut->getIrhpApplication());
        $this->assertSame('unit_page', $sut->getPage());
        $this->assertSame('unit_limit', $sut->getLimit());
        $this->assertSame('unit_sort', $sut->getSort());
        $this->assertSame('unit_order', $sut->getOrder());
        $this->assertSame('foo', $sut->getFormat());
        $this->assertSame('Y', $sut->getOnlyUnlinked());
    }
}
