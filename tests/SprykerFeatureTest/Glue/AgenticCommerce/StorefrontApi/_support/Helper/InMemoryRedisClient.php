<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeatureTest\Glue\AgenticCommerce\StorefrontApi\Helper;

use Generated\Shared\Transfer\RedisConfigurationTransfer;
use RuntimeException;
use Spryker\Client\Redis\RedisClientInterface;

class InMemoryRedisClient implements RedisClientInterface
{
    protected const string EXPIRE_RESOLUTION_SECONDS = 'EX';

    protected const string FLAG_ONLY_IF_ABSENT = 'NX';

    protected const int TTL_NO_EXPIRY = -1;

    protected const int TTL_MISSING_KEY = -2;

    /**
     * @var array<string, array<string, array{value: string, expiresAt: int|null}>>
     */
    protected array $entriesByConnection = [];

    public function get(string $connectionKey, string $key): ?string
    {
        return $this->findEntry($connectionKey, $key)['value'] ?? null;
    }

    public function setex(string $connectionKey, string $key, int $seconds, string $value): bool
    {
        $this->entriesByConnection[$connectionKey][$key] = ['value' => $value, 'expiresAt' => time() + $seconds];

        return true;
    }

    public function set(
        string $connectionKey,
        string $key,
        string $value,
        ?string $expireResolution = null,
        ?int $expireTTL = null,
        ?string $flag = null
    ): bool {
        if ($flag === static::FLAG_ONLY_IF_ABSENT && $this->findEntry($connectionKey, $key) !== null) {
            return false;
        }

        if ($expireResolution === static::EXPIRE_RESOLUTION_SECONDS && $expireTTL !== null) {
            return $this->setex($connectionKey, $key, $expireTTL, $value);
        }

        $this->entriesByConnection[$connectionKey][$key] = ['value' => $value, 'expiresAt' => null];

        return true;
    }

    public function del(string $connectionKey, array $keys): int
    {
        $deletedCount = 0;

        foreach ($keys as $key) {
            if ($this->findEntry($connectionKey, $key) !== null) {
                unset($this->entriesByConnection[$connectionKey][$key]);
                $deletedCount++;
            }
        }

        return $deletedCount;
    }

    public function eval(string $connectionKey, string $script, int $numKeys, mixed ...$keysOrArgs): bool
    {
        throw new RuntimeException('Lua scripts are not supported by the in-memory Redis.');
    }

    public function connect(string $connectionKey): void
    {
    }

    public function disconnect(string $connectionKey): void
    {
    }

    public function isConnected(string $connectionKey): bool
    {
        return true;
    }

    public function mget(string $connectionKey, array $keys): array
    {
        return array_map(fn (string $key): ?string => $this->get($connectionKey, $key), $keys);
    }

    public function mset(string $connectionKey, array $dictionary): bool
    {
        foreach ($dictionary as $key => $value) {
            $this->set($connectionKey, (string)$key, (string)$value);
        }

        return true;
    }

    public function info(string $connectionKey, ?string $section = null): array
    {
        return [];
    }

    public function keys(string $connectionKey, string $pattern): array
    {
        return array_values(array_filter(
            array_keys($this->entriesByConnection[$connectionKey] ?? []),
            fn (string $key): bool => fnmatch($pattern, $key) && $this->findEntry($connectionKey, $key) !== null,
        ));
    }

    public function scan(string $connectionKey, int $cursor, array $options): array
    {
        return [0, $this->keys($connectionKey, $options['MATCH'] ?? '*')];
    }

    public function dbSize(string $connectionKey): int
    {
        return count($this->keys($connectionKey, '*'));
    }

    public function flushDb(string $connectionKey): void
    {
        $this->entriesByConnection[$connectionKey] = [];
    }

    public function setupConnection(string $connectionKey, RedisConfigurationTransfer $configurationTransfer): void
    {
    }

    public function incr(string $connectionKey, string $key): int
    {
        $entry = $this->findEntry($connectionKey, $key);
        $value = (int)($entry['value'] ?? 0) + 1;

        $this->entriesByConnection[$connectionKey][$key] = ['value' => (string)$value, 'expiresAt' => $entry['expiresAt'] ?? null];

        return $value;
    }

    public function ttl(string $connectionKey, string $key): int
    {
        $entry = $this->findEntry($connectionKey, $key);

        if ($entry === null) {
            return static::TTL_MISSING_KEY;
        }

        return $entry['expiresAt'] === null ? static::TTL_NO_EXPIRY : $entry['expiresAt'] - time();
    }

    public function expire(string $connectionKey, string $key, int $seconds): bool
    {
        if ($this->findEntry($connectionKey, $key) === null) {
            return false;
        }

        $this->entriesByConnection[$connectionKey][$key]['expiresAt'] = time() + $seconds;

        return true;
    }

    /**
     * @return array{value: string, expiresAt: int|null}|null
     */
    protected function findEntry(string $connectionKey, string $key): ?array
    {
        $entry = $this->entriesByConnection[$connectionKey][$key] ?? null;

        if ($entry === null) {
            return null;
        }

        if ($entry['expiresAt'] !== null && $entry['expiresAt'] <= time()) {
            unset($this->entriesByConnection[$connectionKey][$key]);

            return null;
        }

        return $entry;
    }
}
