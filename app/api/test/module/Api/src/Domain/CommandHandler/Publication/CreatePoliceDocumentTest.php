<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Domain\CommandHandler\Publication;

use Mockery as m;
use Dvsa\OlcsTest\Api\Domain\CommandHandler\AbstractCommandHandlerTestCase;
use Dvsa\Olcs\Api\Domain\Repository\Publication as PublicationRepo;
use Dvsa\Olcs\Api\Domain\CommandHandler\Publication\CreatePoliceDocument;
use Dvsa\Olcs\Api\Entity\Publication\Publication as PublicationEntity;
use Dvsa\Olcs\Api\Domain\Command\Document\GenerateAndStore as GenerateAndStoreCmd;
use Dvsa\Olcs\Api\Domain\Command\Publication\CreatePoliceDocument as CreatePoliceDocumentCmd;
use Dvsa\Olcs\Api\Domain\Command\Result;
use Dvsa\Olcs\Api\Entity\Doc\DocTemplate;
use Dvsa\Olcs\Api\Entity\Doc\Document;

/**
 * Class CreatePoliceDocumentTest
 * @package Dvsa\OlcsTest\Api\Domain\CommandHandler\Publication
 * @author Ian Lindsay <ian@hemera-business-services.co.uk>
 */
final class CreatePoliceDocumentTest extends AbstractCommandHandlerTestCase
{
    public function setUp(): void
    {
        $this->sut = new CreatePoliceDocument();
        $this->mockRepo('Publication', PublicationRepo::class);

        parent::setUp();
    }

    public function testHandleCommand(): void
    {
        $id = 11;
        $docCategory = 22;
        $docSubCategory = 113;
        $publicationNo = 12345;
        $docDescription = 'doc description';
        $docDescriptionPolice = $docDescription . ' ' . $publicationNo . ' police version';
        $generatedDocId = 2345;
        $previousDocId = 33;

        $docGenerateCmdData = [
            'template' => $previousDocId,
            'query' => [
                'id' => $id
            ],
            'description'   => $docDescriptionPolice,
            'category'      => $docCategory,
            'subCategory'   => $docSubCategory,
            'isExternal'    => true,
        ];

        $command = CreatePoliceDocumentCmd::create(['id' => $id]);

        $publicationEntity = m::mock(PublicationEntity::class);
        $docTemplate = m::mock(DocTemplate::class);
        $publicationEntity->shouldReceive('getDocTemplate')->withNoArgs()->times(3)->andReturn($docTemplate);
        $docTemplate->shouldReceive('getDescription')->withNoArgs()->once()->andReturn($docDescription);
        $category = m::mock();
        $docTemplate->expects('getCategory')->withNoArgs()->andReturn($category);
        $category->shouldReceive('getId')->withNoArgs()->once()->andReturn($docCategory);
        $subCategory = m::mock();
        $docTemplate->expects('getSubCategory')->withNoArgs()->andReturn($subCategory);
        $subCategory->shouldReceive('getId')->withNoArgs()->once()->andReturn($docSubCategory);
        $document = m::mock(Document::class);
        $publicationEntity->expects('getDocument')->withNoArgs()->andReturn($document);
        $document->shouldReceive('getId')->withNoArgs()->once()->andReturn($previousDocId);
        $publicationEntity->shouldReceive('getPublicationNo')->withNoArgs()->once()->andReturn($publicationNo);
        $publicationEntity->shouldReceive('getId')->withNoArgs()->once()->andReturn($id);

        $generatedDocResult = new Result();
        $generatedDocResult->addId('document', $generatedDocId);

        $this->expectedSideEffect(GenerateAndStoreCmd::class, $docGenerateCmdData, $generatedDocResult);

        $this->repoMap['Publication']
            ->shouldReceive('fetchUsingId')
            ->once()
            ->with($command)
            ->andReturn($publicationEntity);

        $result = $this->sut->handleCommand($command);

        $expected = [
            'document' => $generatedDocId,
        ];

        $this->assertSame($expected, $result->getIds());
    }
}
