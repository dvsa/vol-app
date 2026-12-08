<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Entity\Publication;

use Dvsa\OlcsTest\Api\Entity\Abstracts\EntityTester;
use Dvsa\Olcs\Api\Entity\Publication\Recipient as Entity;
use Dvsa\Olcs\Api\Domain\Exception;

/**
 * Recipient Entity Unit Tests
 *
 * Initially auto-generated but won't be overridden
 */
final class RecipientEntityTest extends EntityTester
{
    /**
     * Define the entity to test
     *
     * @var string
     */
    protected $entityClass = Entity::class;

    #[\Override]
    public function setUp(): void
    {
        $this->entity = $this->instantiate($this->entityClass);
    }

    public function testUpdate(): void
    {
        $isObjector = 'Y';
        $contactName = 'test me';
        $emailAddress = 'test@test.me';
        $sendAppDecision = 'Y';
        $sendNoticesProcs = 'N';

        $this->entity->update($isObjector, $contactName, $emailAddress, $sendAppDecision, $sendNoticesProcs);

        $this->assertSame($isObjector, $this->entity->getIsObjector());
        $this->assertSame($contactName, $this->entity->getContactName());
        $this->assertSame($emailAddress, $this->entity->getEmailAddress());
        $this->assertSame($sendAppDecision, $this->entity->getSendAppDecision());
        $this->assertSame($sendNoticesProcs, $this->entity->getSendNoticesProcs());
    }

    public function testUpdateWithInvalidSubscriptionDetails(): void
    {
        $this->expectException(Exception\ValidationException::class);

        $isObjector = 'Y';
        $contactName = 'test me';
        $emailAddress = 'test@test.me';
        $sendAppDecision = 'N';
        $sendNoticesProcs = 'N';

        $this->entity->update($isObjector, $contactName, $emailAddress, $sendAppDecision, $sendNoticesProcs);
    }
}
