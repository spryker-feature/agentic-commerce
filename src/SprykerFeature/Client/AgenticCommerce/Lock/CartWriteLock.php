<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeature\Client\AgenticCommerce\Lock;

use Psr\Log\LoggerInterface;
use SprykerFeature\Client\AgenticCommerce\AgenticCommerceConfig;
use SprykerFeature\Client\AgenticCommerce\Exception\AgenticCommerceStorageUnavailableException;
use SprykerFeature\Client\AgenticCommerce\Redis\AgenticCommerceRedisWrapperInterface;
use SprykerFeature\Shared\AgenticCommerce\AgenticCommerceConfig as SharedAgenticCommerceConfig;

class CartWriteLock implements CartWriteLockInterface
{
    protected const string KEY_TYPE = 'cart-write-lock';

    protected const string VALUE_LOCKED = '1';

    protected const string LOG_MESSAGE_ACQUIRE_FAILED = 'agentic_commerce cart write lock could not be taken, so the cart write is refused.';

    protected const string LOG_MESSAGE_RELEASE_FAILED = 'agentic_commerce cart write lock could not be freed; it expires with its TTL.';

    public function __construct(
        protected AgenticCommerceRedisWrapperInterface $redisWrapper,
        protected AgenticCommerceConfig $agenticCommerceConfig,
        protected LoggerInterface $logger
    ) {
    }

    public function acquire(string $cartUuid): bool
    {
        try {
            return $this->redisWrapper->setIfAbsent(
                $this->buildKey($cartUuid),
                static::VALUE_LOCKED,
                $this->agenticCommerceConfig->getCartWriteLockTtlInSeconds(),
            );
        } catch (AgenticCommerceStorageUnavailableException $exception) {
            $this->logger->error(static::LOG_MESSAGE_ACQUIRE_FAILED, ['exception' => $exception]);

            return false;
        }
    }

    public function release(string $cartUuid): void
    {
        try {
            $this->redisWrapper->del([$this->buildKey($cartUuid)]);
        } catch (AgenticCommerceStorageUnavailableException $exception) {
            $this->logger->error(static::LOG_MESSAGE_RELEASE_FAILED, ['exception' => $exception]);
        }
    }

    protected function buildKey(string $cartUuid): string
    {
        return implode(SharedAgenticCommerceConfig::REDIS_KEY_SEPARATOR, [SharedAgenticCommerceConfig::REDIS_KEY_PREFIX, static::KEY_TYPE, $cartUuid]);
    }
}
