<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Service\Document\Bookmark\Base\Stub;

use Dvsa\Olcs\Api\Service\Document\Bookmark\Base\DynamicBookmark;

final class DynamicBookmarkStub extends DynamicBookmark
{
    protected string $queryResult = 'foo';

    protected $params = ['bar'];

    #[\Override]
    public function validateDataAndGetQuery($data)
    {
        return parent::validateDataAndGetQuery($data);
    }

    public function getQuery(array $data): mixed
    {
        return $this->queryResult;
    }

    public function render(): void
    {
    }
}
