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

class CartItemWriter implements CartItemWriterInterface
{
    protected const string PATH_CART_ITEMS = '/carts/%s/items';

    protected const string PATH_CART_ITEM = '/carts/%s/items/%s';

    protected const string RESOURCE_TYPE_ITEMS = 'items';

    protected const string KEY_DATA = 'data';

    protected const string KEY_TYPE = 'type';

    protected const string KEY_ATTRIBUTES = 'attributes';

    public function __construct(protected StorefrontSubRequestInvokerInterface $storefrontSubRequestInvoker)
    {
    }

    /**
     * @param list<array<string, mixed>> $items
     */
    public function addItems(string $cartUuid, array $items): ?AgenticCommerceToolResultTransfer
    {
        foreach ($items as $item) {
            $agenticCommerceToolResultTransfer = $this->storefrontSubRequestInvoker->invoke(
                Request::METHOD_POST,
                sprintf(static::PATH_CART_ITEMS, $cartUuid),
                jsonApiBody: [
                static::KEY_DATA => [
                    static::KEY_TYPE => static::RESOURCE_TYPE_ITEMS,
                    static::KEY_ATTRIBUTES => [
                        CartReaderInterface::LINE_KEY_SKU => $item[CartReaderInterface::LINE_KEY_SKU] ?? null,
                        CartReaderInterface::LINE_KEY_QUANTITY => $item[CartReaderInterface::LINE_KEY_QUANTITY] ?? null,
                    ],
                ]],
            );

            if (!$agenticCommerceToolResultTransfer->getOk()) {
                return $agenticCommerceToolResultTransfer;
            }
        }

        return null;
    }

    /**
     * @param list<string> $groupKeys
     */
    public function removeLines(string $cartUuid, array $groupKeys): ?AgenticCommerceToolResultTransfer
    {
        foreach ($groupKeys as $groupKey) {
            $agenticCommerceToolResultTransfer = $this->storefrontSubRequestInvoker->invoke(
                Request::METHOD_DELETE,
                sprintf(static::PATH_CART_ITEM, $cartUuid, rawurlencode($groupKey)),
            );

            if (!$agenticCommerceToolResultTransfer->getOk()) {
                return $agenticCommerceToolResultTransfer;
            }
        }

        return null;
    }
}
