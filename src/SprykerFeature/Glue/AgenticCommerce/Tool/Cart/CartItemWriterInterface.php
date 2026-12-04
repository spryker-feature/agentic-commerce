<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeature\Glue\AgenticCommerce\Tool\Cart;

use Generated\Shared\Transfer\AgenticCommerceToolResultTransfer;

interface CartItemWriterInterface
{
    /**
     * @param list<array<string, mixed>> $items
     */
    public function addItems(string $cartUuid, array $items): ?AgenticCommerceToolResultTransfer;

    /**
     * @param list<string> $groupKeys
     */
    public function removeLines(string $cartUuid, array $groupKeys): ?AgenticCommerceToolResultTransfer;
}
