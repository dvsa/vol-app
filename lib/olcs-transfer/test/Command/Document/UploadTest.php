<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Transfer\Command\Document;

use Dvsa\Olcs\Transfer\Command\Document\Upload;
use PHPUnit\Framework\TestCase;

#[\PHPUnit\Framework\Attributes\CoversClass(\Dvsa\Olcs\Transfer\Command\Document\Upload::class)]
final class UploadTest extends TestCase
{
    public function testStructure(): void
    {
        $filename = 'filename';
        $content = 'content';
        $irfoOrganisation = 1;
        $submission = 2;
        $trafficArea = 'B';
        $operatingCentre = 3;
        $opposition = 4;
        $category = 5;
        $subCategory = 6;
        $description = 'description';
        $isExternal = 1;
        $isScan = 1;
        $isEbsrPack = 1;
        $issuedDate = '01/01/2017';
        $user = 7;
        $shouldUploadOnly = true;
        $additionalCopy = true;
        $additionalEntities = ['application', 'licence'];
        $irhpApplication = 17;
        $surrender = 1;
        $isPostSubmissionUpload = 1;

        $data = [
            'filename' => $filename,
            'content' => $content,
            'irfoOrganisation' => $irfoOrganisation,
            'submission' => $submission,
            'trafficArea' => $trafficArea,
            'operatingCentre' => $operatingCentre,
            'opposition' => $opposition,
            'category' => $category,
            'subCategory' => $subCategory,
            'description' => $description,
            'isExternal' => $isExternal,
            'isScan' => $isScan,
            'isEbsrPack' => $isEbsrPack,
            'issuedDate' => $issuedDate,
            'user' => $user,
            'shouldUploadOnly' => $shouldUploadOnly,
            'additionalCopy' => $additionalCopy,
            'additionalEntities' => $additionalEntities,
            'irhpApplication' => $irhpApplication,
            'surrender' => $surrender,
            'isPostSubmissionUpload' => $isPostSubmissionUpload
        ];

        /** @var Upload $command */
        $command = Upload::create($data);

        $this->assertSame($filename, $command->getFilename());
        $this->assertSame($content, $command->getContent());
        $this->assertSame($irfoOrganisation, $command->getIrfoOrganisation());
        $this->assertSame($submission, $command->getSubmission());
        $this->assertSame($trafficArea, $command->getTrafficArea());
        $this->assertSame($operatingCentre, $command->getOperatingCentre());
        $this->assertSame($opposition, $command->getOpposition());
        $this->assertSame($category, $command->getCategory());
        $this->assertSame($subCategory, $command->getSubCategory());
        $this->assertSame($description, $command->getDescription());
        $this->assertSame($isExternal, $command->getIsExternal());
        $this->assertSame($isScan, $command->getIsScan());
        $this->assertSame($isEbsrPack, $command->getIsEbsrPack());
        $this->assertSame($issuedDate, $command->getIssuedDate());
        $this->assertSame($user, $command->getUser());
        $this->assertSame($shouldUploadOnly, $command->getShouldUploadOnly());
        $this->assertSame($additionalCopy, $command->getAdditionalCopy());
        $this->assertSame($additionalEntities, $command->getAdditionalEntities());
        $this->assertSame($irhpApplication, $command->getIrhpApplication());
        $this->assertSame($surrender, $command->getSurrender());
        $this->assertSame($isPostSubmissionUpload, $command->getIsPostSubmissionUpload());
    }

    public function testSurrenderSetter(): void
    {
        $upload = new Upload();
        $upload->setSurrender(1);
        $this->assertSame(1, $upload->getSurrender());
    }
}
