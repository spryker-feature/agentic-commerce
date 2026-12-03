<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeatureTest\Zed\AgenticCommerce\Plugin;

use Generated\Shared\Transfer\AgenticCommerceConsentConstraintTransfer;
use Generated\Shared\Transfer\AgenticCommerceConsentTransfer;
use Generated\Shared\Transfer\AgenticCommerceOrderPlacementCheckTransfer;
use Generated\Shared\Transfer\QuoteTransfer;
use SprykerFeature\Shared\AgenticCommerce\AgenticCommerceConfig;
use SprykerFeature\Zed\AgenticCommerce\Business\AgenticCommerceBusinessFactory;
use SprykerFeature\Zed\AgenticCommerce\Dependency\Plugin\AgenticCommerceOrderConstraintCheckerPluginInterface;

class OrderTotalLimitOrderConstraintCheckerPlugin implements AgenticCommerceOrderConstraintCheckerPluginInterface
{
    public function getType(): string
    {
        return AgenticCommerceConfig::CONSTRAINT_TYPE_ORDER_TOTAL_LIMIT;
    }

    public function check(
        AgenticCommerceConsentConstraintTransfer $consentConstraintTransfer,
        QuoteTransfer $quoteTransfer,
        AgenticCommerceConsentTransfer $consentTransfer
    ): AgenticCommerceOrderPlacementCheckTransfer {
        return (new AgenticCommerceBusinessFactory())->createOrderGrandTotalLimitChecker()->check($consentConstraintTransfer, $quoteTransfer, $consentTransfer);
    }
}
