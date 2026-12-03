<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeature\Zed\AgenticCommerce\Business\Checkout\Limit;

use Generated\Shared\Transfer\AgenticCommercePrincipalTransfer;

interface OrderGrandTotalLimitReaderInterface
{
    public function findOrderTotalLimit(AgenticCommercePrincipalTransfer $principalTransfer, string $storeName, string $currencyCode): ?int;
}
