<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeature\Glue\AgenticCommerce\Tool\Cart;

use Generated\Shared\Transfer\AgenticCommerceToolResultTransfer;

interface CartReaderInterface
{
    public const string LINE_KEY_SKU = 'sku';

    public const string LINE_KEY_QUANTITY = 'quantity';

    public const string LINE_KEY_GROUP_KEY = 'groupKey';

    public const string RESULT_KEY_ETAG = 'etag';

    public function readCart(string $cartUuid): AgenticCommerceToolResultTransfer;

    /**
     * @param array<string, mixed> $cartDocument
     *
     * @return list<array{sku: string, quantity: int, groupKey: string}>
     */
    public function getLines(array $cartDocument): array;

    /**
     * @param array<string, mixed> $cartDocument
     */
    public function getVersion(array $cartDocument): string;
}
