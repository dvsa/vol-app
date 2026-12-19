<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Domain\Repository;

use Dvsa\Olcs\Api\Domain\Repository\TranslationKey as Repo;
use Dvsa\Olcs\Api\Entity\System\TranslationKey as Entity;
use Dvsa\Olcs\Transfer\Query\QueryInterface;
use Dvsa\Olcs\Transfer\Query\TranslationKey\GetList;
use Mockery as m;

final class TranslationKeyTest extends RepositoryTestCase
{
    private const string SELECT = 'SELECT m FROM ' . Entity::class . ' m';

    #[\Override]
    public function setUp(): void
    {
        $this->setUpRealSut(Repo::class, true);
    }

    /**
     * The search matches the key, its description or any of its translations, so it is an OR
     * across a join rather than a filter on the root.
     */
    public function testApplyListFilters(): void
    {
        $qb = $this->createRealQb();

        $query = m::mock(GetList::class);
        $query->shouldReceive('getTranslationSearch')->withNoArgs()->twice()->andReturn('searchText');
        $query->expects('getFormat')->withNoArgs()->andReturnNull();
        $query->expects('getMarkupOnly')->withNoArgs()->andReturnFalse();

        $this->sut->applyListFilters($qb, $query);

        $this->assertSame(
            self::SELECT . ' LEFT JOIN m.translationKeyTexts tkt'
            . ' WHERE m.id LIKE :translationSearch'
            . ' OR m.description LIKE :translationSearch'
            . ' OR m.translationKey LIKE :translationSearch'
            . ' OR tkt.translatedText LIKE :translationSearch',
            $qb->getDQL(),
        );
        $this->assertSame('%searchText%', $qb->getParameter('translationSearch')->getValue());
    }

    /** No search term, or a query that cannot carry one, leaves the list query untouched. */
    #[\PHPUnit\Framework\Attributes\DataProvider('noSearchProvider')]
    public function testApplyListFiltersWithoutASearch(string $queryClass, bool $stubSearch): void
    {
        $qb = $this->createRealQb();

        $query = m::mock($queryClass);

        if ($stubSearch) {
            $query->expects('getTranslationSearch')->withNoArgs()->andReturnNull();
            $query->expects('getFormat')->withNoArgs()->andReturnNull();
            $query->expects('getMarkupOnly')->withNoArgs()->andReturnFalse();
        }

        $this->assertNull($this->sut->applyListFilters($qb, $query));

        $this->assertSame(self::SELECT, $qb->getDQL());
    }

    public static function noSearchProvider(): \Iterator
    {
        yield 'an empty search' => [GetList::class, true];
        yield 'another query type' => [QueryInterface::class, false];
    }

    public function testFormatAndMarkupFiltersConstrainSearchResults(): void
    {
        $qb = $this->createRealQb();
        $query = m::mock(GetList::class);
        $query->shouldReceive('getTranslationSearch')->withNoArgs()->andReturn('declaration')->twice();
        $query->shouldReceive('getFormat')->withNoArgs()->andReturn('editorjs')->twice();
        $query->expects('getMarkupOnly')->withNoArgs()->andReturn(true);

        $this->sut->applyListFilters($qb, $query);

        // The search ORs sit in their own brackets so the format and markup filters still apply to every match
        $this->assertSame(
            self::SELECT . ' LEFT JOIN m.translationKeyTexts tkt'
            . ' WHERE m.format = :format AND m.translationKey LIKE :markupPrefix'
            . ' AND (m.id LIKE :translationSearch'
            . ' OR m.description LIKE :translationSearch'
            . ' OR m.translationKey LIKE :translationSearch'
            . ' OR tkt.translatedText LIKE :translationSearch)',
            $qb->getDQL(),
        );
        $this->assertSame('editorjs', $qb->getParameter('format')->getValue());
        $this->assertSame('markup-%', $qb->getParameter('markupPrefix')->getValue());
    }
}
