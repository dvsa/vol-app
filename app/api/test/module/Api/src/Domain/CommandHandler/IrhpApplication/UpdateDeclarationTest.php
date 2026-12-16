<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Domain\CommandHandler\IrhpApplication;

use Dvsa\Olcs\Api\Domain\CommandHandler\IrhpApplication\UpdateDeclaration;
use Dvsa\Olcs\Api\Domain\Repository\IrhpApplication as IrhpApplicationRepo;
use Dvsa\OlcsTest\Api\Domain\CommandHandler\AbstractCallEntityMethodTestCase;
use Dvsa\Olcs\Api\Entity\Permits\IrhpApplication;

final class UpdateDeclarationTest extends AbstractCallEntityMethodTestCase
{
    protected $repoServiceName = 'IrhpApplication';
    protected $entityMethodName = 'makeDeclaration';
    protected $entityClass = IrhpApplication::class;
    protected $repoClass = IrhpApplicationRepo::class;
    protected $sutClass = UpdateDeclaration::class;
}
