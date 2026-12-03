<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeature\Zed\AgenticCommerce\Business\CartHandoff;

use Generated\Shared\Transfer\AgenticCommerceCartHandoffQuoteCriteriaTransfer;
use Generated\Shared\Transfer\QuoteTransfer;

interface CartHandoffQuoteReaderInterface
{
    public function findQuoteOfPrincipal(
        AgenticCommerceCartHandoffQuoteCriteriaTransfer $agenticCommerceCartHandoffQuoteCriteriaTransfer
    ): ?QuoteTransfer;
}
