<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Domain\QueryHandler\Template;

use Dvsa\Olcs\Api\Domain\QueryHandler\Template\TemplateSource as TemplateSourceHandler;
use Dvsa\Olcs\Api\Domain\Repository\Template as TemplateRepo;
use Dvsa\Olcs\Transfer\Query\Template\TemplateSource as QryClass;
use Dvsa\OlcsTest\Api\Domain\QueryHandler\AbstractQueryByIdHandlerTestCase;
use Dvsa\Olcs\Api\Entity\Template\Template as TemplateEntity;
use Mockery as m;

/**
 * Template Source Test
 *
 * @author Andy Newton <andy@vitri.ltd>
 */
final class TemplateSourceTest extends AbstractQueryByIdHandlerTestCase
{
    protected $sutClass = TemplateSourceHandler::class;
    protected $sutRepo = 'Template';
    protected $qryClass = QryClass::class;
    protected $repoClass = TemplateRepo::class;
    protected $entityClass = TemplateEntity::class;

    public function setUp(): void
    {
        $this->mockedSmServices = [
            'config' => ['notify' => ['email' => ['test_dsn' => null]]],
        ];
        parent::setUp();
    }

    /**
     * Overrides the generic base test because this handler also fetches siblings (VOL-7238)
     * and merges them into the result via the Result `values` arg.
     */
    #[\Override]
    public function testHandleQuery(): void
    {
        $query = QryClass::create(['id' => 1]);

        $siblings = [
            ['id' => 2, 'locale' => 'cy_GB', 'format' => 'html'],
            ['id' => 3, 'locale' => 'en_GB', 'format' => 'md'],
        ];

        $entity = m::mock($this->entityClass);
        $entity->expects('getName')->withNoArgs()->andReturn('auth-forgot-password');
        $entity->expects('getId')->withNoArgs()->andReturn(1);
        $entity->shouldReceive('serialize')->once()->with($this->bundle)->andReturn(['id' => 1, 'name' => 'auth-forgot-password']);

        $this->repoMap[$this->sutRepo]
            ->shouldReceive('fetchUsingId')->with($query)->once()->andReturn($entity);
        $this->repoMap[$this->sutRepo]
            ->shouldReceive('fetchSiblings')->with('auth-forgot-password', 1)->once()->andReturn($siblings);

        $result = $this->sut->handleQuery($query)->serialize();

        $this->assertSame('auth-forgot-password', $result['name']);
        $this->assertSame($siblings, $result['siblings']);
        $this->assertFalse($result['notifyTestEnabled']);
        $this->assertSame('', $result['notifyTestHint']);
    }

    public function testNotifyTestEnabledWithMailpitDsnExposesMailpitHint(): void
    {
        $this->mockedSmServices = [
            'config' => ['notify' => ['email' => ['test_dsn' => 'govuknotify+mailpit://mailpit:1025']]],
        ];
        parent::setUp();

        $query = QryClass::create(['id' => 1]);

        $entity = m::mock($this->entityClass);
        $entity->expects('getName')->withNoArgs()->andReturn('some-template');
        $entity->expects('getId')->withNoArgs()->andReturn(1);
        $entity->expects('serialize')->with([])->andReturn(['id' => 1]);

        $this->repoMap[$this->sutRepo]
            ->expects('fetchUsingId')->andReturn($entity);
        $this->repoMap[$this->sutRepo]
            ->expects('fetchSiblings')->with('some-template', 1)->andReturn([]);

        $result = $this->sut->handleQuery($query)->serialize();

        $this->assertTrue($result['notifyTestEnabled']);
        $this->assertStringContainsString('Mailpit', (string) $result['notifyTestHint']);
    }

    public function testNotifyTestEnabledWithRealNotifyDsnExposesSafelistHint(): void
    {
        $this->mockedSmServices = [
            'config' => ['notify' => ['email' => ['test_dsn' => 'govuknotify://test-key@api.notifications.service.gov.uk']]],
        ];
        parent::setUp();

        $query = QryClass::create(['id' => 1]);

        $entity = m::mock($this->entityClass);
        $entity->expects('getName')->withNoArgs()->andReturn('some-template');
        $entity->expects('getId')->withNoArgs()->andReturn(1);
        $entity->expects('serialize')->with([])->andReturn(['id' => 1]);

        $this->repoMap[$this->sutRepo]
            ->expects('fetchUsingId')->andReturn($entity);
        $this->repoMap[$this->sutRepo]
            ->expects('fetchSiblings')->with('some-template', 1)->andReturn([]);

        $result = $this->sut->handleQuery($query)->serialize();

        $this->assertTrue($result['notifyTestEnabled']);
        $this->assertStringContainsString('safelist', (string) $result['notifyTestHint']);
    }

    /** Prep and prod set the DSN to " ", which SSM uses for unset. */
    #[\PHPUnit\Framework\Attributes\DataProvider('blankDsns')]
    public function testBlankDsnHidesTheButton(?string $dsn): void
    {
        $this->mockedSmServices = [
            'config' => ['notify' => ['email' => ['test_dsn' => $dsn]]],
        ];
        parent::setUp();

        $entity = m::mock($this->entityClass);
        $entity->expects('getName')->withNoArgs()->andReturn('some-template');
        $entity->expects('getId')->withNoArgs()->andReturn(1);
        $entity->expects('serialize')->with([])->andReturn(['id' => 1]);
        $this->repoMap[$this->sutRepo]->expects('fetchUsingId')->andReturn($entity);
        $this->repoMap[$this->sutRepo]->expects('fetchSiblings')->with('some-template', 1)->andReturn([]);

        $result = $this->sut->handleQuery(QryClass::create(['id' => 1]))->serialize();

        $this->assertFalse($result['notifyTestEnabled']);
        $this->assertSame('', $result['notifyTestHint']);
    }

    public static function blankDsns(): array
    {
        return [[null], [''], [' '], ['null'], ['%olcs_notify_test_dsn%']];
    }

    /** Older local.php files set it under email.notify_test. */
    public function testDsnUnderEmailNotifyTestStillWorks(): void
    {
        $this->mockedSmServices = [
            'config' => ['email' => ['notify_test' => ['dsn' => 'govuknotify+mailpit://mailpit:1025']]],
        ];
        parent::setUp();

        $entity = m::mock($this->entityClass);
        $entity->expects('getName')->withNoArgs()->andReturn('some-template');
        $entity->expects('getId')->withNoArgs()->andReturn(1);
        $entity->expects('serialize')->with([])->andReturn(['id' => 1]);
        $this->repoMap[$this->sutRepo]->expects('fetchUsingId')->andReturn($entity);
        $this->repoMap[$this->sutRepo]->expects('fetchSiblings')->with('some-template', 1)->andReturn([]);

        $result = $this->sut->handleQuery(QryClass::create(['id' => 1]))->serialize();

        $this->assertTrue($result['notifyTestEnabled']);
    }
}
