<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeature\Zed\AgenticCommerce\Business\Checkout\Checker;

use Generated\Shared\Transfer\AgenticCommerceConsentConstraintTransfer;
use Generated\Shared\Transfer\AgenticCommerceConsentTransfer;
use Generated\Shared\Transfer\AgenticCommerceOrderPlacementCheckTransfer;
use Generated\Shared\Transfer\QuoteTransfer;

interface OrderConstraintCheckerInterface
{
    public function check(
        AgenticCommerceConsentConstraintTransfer $consentConstraintTransfer,
        QuoteTransfer $quoteTransfer,
        AgenticCommerceConsentTransfer $consentTransfer
    ): AgenticCommerceOrderPlacementCheckTransfer;
}
