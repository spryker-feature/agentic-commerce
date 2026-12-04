<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeature\Glue\AgenticCommerce\Tool\Cart;

use Generated\Shared\Transfer\AgenticCommerceToolResultTransfer;
use SprykerFeature\Glue\AgenticCommerce\Tool\StorefrontSubRequestInvokerInterface;
use Symfony\Component\HttpFoundation\Request;

class CartReader implements CartReaderInterface
{
    protected const string PATH_CART = '/carts/%s';

    protected const string QUERY_PARAMETER_INCLUDE = 'include';

    protected const string RESOURCE_TYPE_ITEMS = 'items';

    protected const string KEY_INCLUDED = 'included';

    protected const string KEY_TYPE = 'type';

    protected const string KEY_ATTRIBUTES = 'attributes';

    protected const string HASH_ALGORITHM = 'sha256';

    public function __construct(protected StorefrontSubRequestInvokerInterface $storefrontSubRequestInvoker)
    {
    }

    public function readCart(string $cartUuid): AgenticCommerceToolResultTransfer
    {
        return $this->storefrontSubRequestInvoker->invoke(
            Request::METHOD_GET,
            sprintf(static::PATH_CART, $cartUuid),
            [static::QUERY_PARAMETER_INCLUDE => static::RESOURCE_TYPE_ITEMS],
        );
    }

    /**
     * @param array<string, mixed> $cartDocument
     *
     * @return list<array{sku: string, quantity: int, groupKey: string}>
     */
    public function getLines(array $cartDocument): array
    {
        $lines = [];
        $included = $cartDocument[static::KEY_INCLUDED] ?? [];

        foreach (is_array($included) ? $included : [] as $resource) {
            if (!is_array($resource) || ($resource[static::KEY_TYPE] ?? null) !== static::RESOURCE_TYPE_ITEMS) {
                continue;
            }

            $attributes = $resource[static::KEY_ATTRIBUTES] ?? [];
            $sku = $attributes[static::LINE_KEY_SKU] ?? null;
            $quantity = $attributes[static::LINE_KEY_QUANTITY] ?? null;
            $groupKey = $attributes[static::LINE_KEY_GROUP_KEY] ?? null;

            if (is_string($sku) && is_int($quantity) && is_string($groupKey)) {
                $lines[] = [CartReaderInterface::LINE_KEY_SKU => $sku, CartReaderInterface::LINE_KEY_QUANTITY => $quantity, CartReaderInterface::LINE_KEY_GROUP_KEY => $groupKey];
            }
        }

        return $lines;
    }

    /**
     * @param array<string, mixed> $cartDocument
     */
    public function getVersion(array $cartDocument): string
    {
        $linesByGroupKey = array_column($this->getLines($cartDocument), null, static::LINE_KEY_GROUP_KEY);
        ksort($linesByGroupKey, SORT_STRING);

        return hash(static::HASH_ALGORITHM, json_encode(array_values($linesByGroupKey), JSON_THROW_ON_ERROR));
    }
}
