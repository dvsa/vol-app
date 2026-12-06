<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Transfer\Service;

use Dvsa\Olcs\Transfer\Query\QueryContainerInterface;
use Dvsa\Olcs\Transfer\Service\CacheEncryption;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Psr\Cache\CacheItemPoolInterface;
use Psr\Cache\CacheItemInterface;

final class CacheEncryptionTest extends MockeryTestCase
{
    private const NODE_KEY = 'nodeKey_12345678901234567890abcd';
    private const SHARED_KEY = 'sharedKey_234567890123456789abcd';
    private const NODE_SUFFIX = 'nodeSuffix';
    private $cacheIdentifier = 'cacheIdentifier';

    /**
     * Test cache retrieval
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('dpGetSetItemProvider')]
    public function testGetItem($encryptionMode, $encryptionKey, $nodeSuffix): void
    {
        $unserialisedValue = new \stdClass();
        $cacheKey = $this->cacheIdentifier . $nodeSuffix;

        $cache = m::mock(CacheItemPoolInterface::class);

        // Use a real encrypt cycle to produce a valid ciphertext
        $sut = new CacheEncryption($cache, self::NODE_KEY, self::SHARED_KEY, self::NODE_SUFFIX);

        // First set the item so we capture what the cache would store
        $storedValue = null;
        $setItem = m::mock(CacheItemInterface::class);
        $getItem = m::mock(CacheItemInterface::class);

        $cache
            ->expects('getItem')
            ->with($cacheKey)
            ->twice()
            ->andReturn($setItem, $getItem);

        $setItem
            ->expects('set')
            ->with(m::on(function ($val) use (&$storedValue): bool {
                $storedValue = $val;
                return true;
            }))
            ->andReturnSelf();

        $setItem->expects('expiresAfter')->with(3600)->andReturnSelf();
        $cache->expects('save')->with($setItem)->andReturnTrue();

        $sut->setItem($this->cacheIdentifier, $encryptionMode, $unserialisedValue);

        $getItem->expects('isHit')->withNoArgs()->andReturnTrue();
        $getItem
            ->expects('get')->withNoArgs()
            ->andReturnUsing(static fn () => $storedValue);

        $this->assertEquals($unserialisedValue, $sut->getItem($this->cacheIdentifier, $encryptionMode));
    }

    /**
     * Test getting a custom item (use translations as sample for config purposes)
     */
    public function testGetCustomItem(): void
    {
        $unserialisedValue = new \stdClass();
        $serialisedValue = igbinary_serialize($unserialisedValue);
        $identifier = CacheEncryption::TRANSLATION_KEY_IDENTIFIER;
        $uniqueId = 'uniqueid';
        $cacheKey = $identifier . $uniqueId . CacheEncryption::ENCRYPTION_PUBLIC_NODE_SUFFIX;

        $cache = m::mock(CacheItemPoolInterface::class);
        $item = m::mock(CacheItemInterface::class);

        $cache->expects('getItem')->with($cacheKey)->andReturn($item);
        $item->expects('isHit')->withNoArgs()->andReturnTrue();
        $item->expects('get')->withNoArgs()->andReturn($serialisedValue);

        $sut = new CacheEncryption($cache, self::NODE_KEY, self::SHARED_KEY, self::NODE_SUFFIX);

        $this->assertEquals($unserialisedValue, $sut->getCustomItem($identifier, $uniqueId));
    }

    public function testGetItemWhenItemNotFound(): void
    {
        $cacheKey = $this->cacheIdentifier . self::NODE_SUFFIX;

        $cache = m::mock(CacheItemPoolInterface::class);
        $item = m::mock(CacheItemInterface::class);

        $cache->expects('getItem')->with($cacheKey)->andReturn($item);
        $item->expects('isHit')->withNoArgs()->andReturnFalse();

        $sut = new CacheEncryption($cache, self::NODE_KEY, self::SHARED_KEY, self::NODE_SUFFIX);

        $this->assertNull($sut->getItem($this->cacheIdentifier, CacheEncryption::ENCRYPTION_MODE_NODE));
    }

    /**
     * Test setting a cache item
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('dpGetSetItemProvider')]
    public function testSetItem($encryptionMode, $encryptionKey, $nodeSuffix): void
    {
        $valueToBeEncrypted = new \stdClass();
        $cacheKey = $this->cacheIdentifier . $nodeSuffix;
        $ttl = 300;

        $cache = m::mock(CacheItemPoolInterface::class);
        $item = m::mock(CacheItemInterface::class);

        $cache->expects('getItem')->with($cacheKey)->andReturn($item);
        $item->expects('set')->with(m::type('string'))->andReturnSelf();
        $item->expects('expiresAfter')->with($ttl)->andReturnSelf();
        $cache->expects('save')->with($item)->andReturnTrue();

        $sut = new CacheEncryption($cache, self::NODE_KEY, self::SHARED_KEY, self::NODE_SUFFIX);

        $this->assertTrue($sut->setItem($this->cacheIdentifier, $encryptionMode, $valueToBeEncrypted, $ttl));
    }

    public static function dpGetSetItemProvider(): \Iterator
    {
        yield [CacheEncryption::ENCRYPTION_MODE_NODE, self::NODE_KEY, self::NODE_SUFFIX];
        yield [CacheEncryption::ENCRYPTION_MODE_SHARED, self::SHARED_KEY, CacheEncryption::ENCRYPTION_SHARED_NODE_SUFFIX];
    }

    /**
     * Test setting an unencrypted item to the cache
     */
    public function testSetItemPublic(): void
    {
        $valueToBeEncrypted = new \stdClass();
        $serializedValue = igbinary_serialize($valueToBeEncrypted);
        $cacheKey = $this->cacheIdentifier . CacheEncryption::ENCRYPTION_PUBLIC_NODE_SUFFIX;
        $ttl = 300;

        $cache = m::mock(CacheItemPoolInterface::class);
        $item = m::mock(CacheItemInterface::class);

        $cache->expects('getItem')->with($cacheKey)->andReturn($item);
        $item->expects('set')->with($serializedValue)->andReturnSelf();
        $item->expects('expiresAfter')->with($ttl)->andReturnSelf();
        $cache->expects('save')->with($item)->andReturnTrue();

        $sut = new CacheEncryption($cache, self::NODE_KEY, self::SHARED_KEY, self::NODE_SUFFIX);
        $this->assertTrue($sut->setItem($this->cacheIdentifier, CacheEncryption::ENCRYPTION_MODE_PUBLIC, $valueToBeEncrypted, $ttl));
    }

    /**
     * Test setting a custom item (use translations as sample for config purposes)
     */
    public function testSetCustomItem(): void
    {
        $valueToBeEncrypted = new \stdClass();
        $serializedValue = igbinary_serialize($valueToBeEncrypted);
        $identifier = CacheEncryption::TRANSLATION_KEY_IDENTIFIER;
        $config = CacheEncryption::CUSTOM_CACHE_TYPE[CacheEncryption::TRANSLATION_KEY_IDENTIFIER];
        $uniqueId = 'uniqueid';
        $cacheKey = $identifier . $uniqueId . CacheEncryption::ENCRYPTION_PUBLIC_NODE_SUFFIX;

        $cache = m::mock(CacheItemPoolInterface::class);
        $item = m::mock(CacheItemInterface::class);

        $cache->expects('getItem')->with($cacheKey)->andReturn($item);
        $item->expects('set')->with($serializedValue)->andReturnSelf();
        $item->expects('expiresAfter')->with($config['ttl'])->andReturnSelf();
        $cache->expects('save')->with($item)->andReturnTrue();

        $sut = new CacheEncryption($cache, self::NODE_KEY, self::SHARED_KEY, self::NODE_SUFFIX);
        $this->assertTrue($sut->setCustomItem($identifier, $valueToBeEncrypted, $uniqueId));
    }

    public function testRemoveCustomItem(): void
    {
        $identifier = CacheEncryption::TRANSLATION_KEY_IDENTIFIER;
        $uniqueId = 'uniqueid';
        $cacheKey = $identifier . $uniqueId . CacheEncryption::ENCRYPTION_PUBLIC_NODE_SUFFIX;

        $cache = m::mock(CacheItemPoolInterface::class);
        $cache->expects('deleteItem')->with($cacheKey)->andReturnTrue();

        $sut = new CacheEncryption($cache, self::NODE_KEY, self::SHARED_KEY, self::NODE_SUFFIX);
        $this->assertTrue($sut->removeCustomItem($identifier, $uniqueId));
    }

    public function testRemoveCustomItems(): void
    {
        $identifier = CacheEncryption::TRANSLATION_KEY_IDENTIFIER;
        $uniqueIds = ['uniqueId1', 'uniqueId2', 'uniqueId3'];

        $cacheKeysRemoved = [
            'uniqueId1' => $identifier . 'uniqueId1' . CacheEncryption::ENCRYPTION_PUBLIC_NODE_SUFFIX,
            'uniqueId2' => $identifier . 'uniqueId2' . CacheEncryption::ENCRYPTION_PUBLIC_NODE_SUFFIX,
            'uniqueId3' => $identifier . 'uniqueId3' . CacheEncryption::ENCRYPTION_PUBLIC_NODE_SUFFIX,
        ];

        $cache = m::mock(CacheItemPoolInterface::class);
        $cache->expects('deleteItems')->with(array_values($cacheKeysRemoved))->andReturnTrue();

        $sut = new CacheEncryption($cache, self::NODE_KEY, self::SHARED_KEY, self::NODE_SUFFIX);
        $sut->removeCustomItems($identifier, $uniqueIds);
    }

    public function testRemoveCustomItemsMissingIds(): void
    {
        $this->expectException(\Exception::class);
        $this->expectExceptionMessage(CacheEncryption::ERR_NO_IDS_TO_DELETE);

        $cache = m::mock(CacheItemPoolInterface::class);
        $sut = new CacheEncryption($cache, self::NODE_KEY, self::SHARED_KEY, self::NODE_SUFFIX);
        $sut->removeCustomItems('cache key', []);
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpHasItemProvider')]
    public function testHasItem($hasItem, $encryptionMode, $nodeSuffix): void
    {
        $cacheKey = $this->cacheIdentifier . $nodeSuffix;
        $cache = m::mock(CacheItemPoolInterface::class);
        $cache->expects('hasItem')->with($cacheKey)->andReturn($hasItem);

        $sut = new CacheEncryption($cache, self::NODE_KEY, self::SHARED_KEY, self::NODE_SUFFIX);

        $this->assertEquals($sut->hasItem($this->cacheIdentifier, $encryptionMode), $hasItem);
    }

    public static function dpHasItemProvider(): \Iterator
    {
        yield [true, CacheEncryption::ENCRYPTION_MODE_NODE, self::NODE_SUFFIX];
        yield [false, CacheEncryption::ENCRYPTION_MODE_NODE, self::NODE_SUFFIX];
        yield [true, CacheEncryption::ENCRYPTION_MODE_SHARED, CacheEncryption::ENCRYPTION_SHARED_NODE_SUFFIX];
        yield [false, CacheEncryption::ENCRYPTION_MODE_SHARED, CacheEncryption::ENCRYPTION_SHARED_NODE_SUFFIX];
        yield [true, CacheEncryption::ENCRYPTION_MODE_PUBLIC, CacheEncryption::ENCRYPTION_PUBLIC_NODE_SUFFIX];
        yield [false, CacheEncryption::ENCRYPTION_MODE_PUBLIC, CacheEncryption::ENCRYPTION_PUBLIC_NODE_SUFFIX];
    }

    /**
     * Test has custom item (use translations as sample for config purposes)
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('dpTrueFalseProvider')]
    public function testHasCustomItem($hasItem): void
    {
        $identifier = CacheEncryption::TRANSLATION_KEY_IDENTIFIER;
        $uniqueId = 'uniqueid';
        $cacheIdentifier = $identifier . $uniqueId . CacheEncryption::ENCRYPTION_PUBLIC_NODE_SUFFIX;

        $cache = m::mock(CacheItemPoolInterface::class);
        $cache->expects('hasItem')->with($cacheIdentifier)->andReturn($hasItem);

        $sut = new CacheEncryption($cache, self::NODE_KEY, self::SHARED_KEY, self::NODE_SUFFIX);
        $this->assertEquals($sut->hasCustomItem($identifier, $uniqueId), $hasItem);
    }

    public static function dpTrueFalseProvider(): \Iterator
    {
        yield [true];
        yield [false];
    }

    public function testMissingCustomConfig(): void
    {
        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('missing config for cache type missing_cache_type');

        $cache = m::mock(CacheItemPoolInterface::class);

        $sut = new CacheEncryption($cache, self::NODE_KEY, self::SHARED_KEY, self::NODE_SUFFIX);
        $sut->hasCustomItem('missing_cache_type', '');
    }

    /**
     * Test that exception is thrown for missing encryption key
     */
    public function testMissingEncryptionKeyException(): void
    {
        $this->expectException(\Exception::class);
        $this->expectExceptionMessage(CacheEncryption::ERR_NO_KEY_AVAILABLE);
        $cache = m::mock(CacheItemPoolInterface::class);

        $sut = new CacheEncryption($cache, self::NODE_KEY, self::SHARED_KEY, self::NODE_SUFFIX);
        $this->assertTrue($sut->setItem($this->cacheIdentifier, 'made up encryption mode', 'value'));
    }

    /**
     * Test encrypt/decrypt round-trip produces original value
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('dpGetSetItemProvider')]
    public function testEncryptDecryptRoundTrip($encryptionMode, $encryptionKey, $nodeSuffix): void
    {
        $originalValue = ['key' => 'value', 'nested' => ['data' => true]];
        $cacheKey = $this->cacheIdentifier . $nodeSuffix;
        $storedValue = null;

        $cache = m::mock(CacheItemPoolInterface::class);
        $setItem = m::mock(CacheItemInterface::class);
        $getItem = m::mock(CacheItemInterface::class);

        $cache
            ->expects('getItem')
            ->with($cacheKey)
            ->twice()
            ->andReturn($setItem, $getItem);
        $setItem
            ->expects('set')
            ->with(m::on(function ($val) use (&$storedValue): bool {
                $storedValue = $val;
                return true;
            }))
            ->andReturnSelf();
        $setItem->expects('expiresAfter')->with(3600)->andReturnSelf();
        $cache->expects('save')->with($setItem)->andReturnTrue();

        $sut = new CacheEncryption($cache, self::NODE_KEY, self::SHARED_KEY, self::NODE_SUFFIX);
        $sut->setItem($this->cacheIdentifier, $encryptionMode, $originalValue);

        $getItem->expects('isHit')->withNoArgs()->andReturnTrue();
        $getItem
            ->expects('get')->withNoArgs()
            ->andReturnUsing(static fn () => $storedValue);

        $this->assertEquals($originalValue, $sut->getItem($this->cacheIdentifier, $encryptionMode));
    }

    public function testGetCustomCacheIdentifierForCqrs(): void
    {
        $cache = m::mock(CacheItemPoolInterface::class);
        $dto = m::mock(QueryContainerInterface::class);

        $sut = new CacheEncryption($cache, self::NODE_KEY, self::SHARED_KEY, self::NODE_SUFFIX);
        $map = CacheEncryption::QUERY_MAP;

        foreach ($map as $dtoClass => $cacheIdentifier) {
            $dto->expects('getDtoClassName')->withNoArgs()->andReturn($dtoClass);
            $this->assertEquals($cacheIdentifier, $sut->getCustomCacheIdentifierForCqrs($dto));
        }

        $dto->expects('getDtoClassName')->withNoArgs()->andReturn('dto');

        $sut = new CacheEncryption($cache, self::NODE_KEY, self::SHARED_KEY, self::NODE_SUFFIX);
        $this->assertNull($sut->getCustomCacheIdentifierForCqrs($dto));
    }

    public function testGetCustomCacheIdentifierForCqrsWhenNull(): void
    {
        $cache = m::mock(CacheItemPoolInterface::class);
        $dto = m::mock(QueryContainerInterface::class);
        $dto->expects('getDtoClassName')->withNoArgs()->andReturn('dto');

        $sut = new CacheEncryption($cache, self::NODE_KEY, self::SHARED_KEY, self::NODE_SUFFIX);
        $this->assertNull($sut->getCustomCacheIdentifierForCqrs($dto));
    }

    public function testGetQueryFromCustomIdentifier(): void
    {
        $cache = m::mock(CacheItemPoolInterface::class);

        $sut = new CacheEncryption($cache, self::NODE_KEY, self::SHARED_KEY, self::NODE_SUFFIX);
        $map = CacheEncryption::QUERY_MAP;

        foreach ($map as $dtoClass => $cacheIdentifier) {
            $this->assertEquals($dtoClass, $sut->getQueryFromCustomIdentifier($cacheIdentifier));
        }
    }

    public function testGetQueryFromCustomIdentifierWhenNull(): void
    {
        $cache = m::mock(CacheItemPoolInterface::class);

        $sut = new CacheEncryption($cache, self::NODE_KEY, self::SHARED_KEY, self::NODE_SUFFIX);
        $this->assertNull($sut->getQueryFromCustomIdentifier('missing identifier'));
    }
}
