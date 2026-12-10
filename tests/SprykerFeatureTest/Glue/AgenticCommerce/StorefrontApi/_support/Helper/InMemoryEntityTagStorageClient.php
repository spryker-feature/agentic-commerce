<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeatureTest\Glue\AgenticCommerce\StorefrontApi\Helper;

use Spryker\Client\EntityTag\Dependency\Client\EntityTagToStorageClientInterface;

/**
 * The entity tags of the storefront resources live in key-value storage only; the storage database of the host lane has
 * no table for them, so the cart resources that tag their answers would fail on the read.
 */
class InMemoryEntityTagStorageClient implements EntityTagToStorageClientInterface
{
    /**
     * @var array<string, mixed>
     */
    protected array $values = [];

    /**
     * @param string $key
     */
    public function get($key): mixed // phpcs:ignore SprykerStrict.TypeHints.ParameterTypeHint.MissingNativeTypeHint
    {
        return $this->values[$key] ?? null;
    }

    /**
     * @param string $key
     * @param mixed $value
     * @param int|null $ttl
     */
    public function set($key, $value, $ttl = null): bool // phpcs:ignore SprykerStrict.TypeHints.ParameterTypeHint.MissingNativeTypeHint
    {
        $this->values[$key] = $value;

        return true;
    }
}
