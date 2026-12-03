<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeature\Zed\AgenticCommerce\Business\Checkout\Checker;

use Generated\Shared\Transfer\AgenticCommerceConsentTransfer;
use Generated\Shared\Transfer\AgenticCommerceOrderPlacementCheckRequestTransfer;
use Generated\Shared\Transfer\AgenticCommerceOrderPlacementCheckTransfer;
use SprykerFeature\Shared\AgenticCommerce\AgenticCommerceConfig;

class CustomerOrderGrandTotalLimitOrderPlacementRule implements OrderPlacementRuleInterface
{
    protected const string REASON_DESCRIPTION_NO_LIMIT_FOR_CUSTOMER = 'A customer consent needs an order total limit to place orders.';

    /**
     * @param list<\Generated\Shared\Transfer\AgenticCommerceConsentConstraintTransfer> $consentConstraintTransfers
     */
    public function findOrderPlacementCheck(
        AgenticCommerceOrderPlacementCheckRequestTransfer $checkRequestTransfer,
        AgenticCommerceConsentTransfer $consentTransfer,
        array $consentConstraintTransfers
    ): ?AgenticCommerceOrderPlacementCheckTransfer {
        if ($consentTransfer->getPrincipalTypeOrFail() !== AgenticCommerceConfig::PRINCIPAL_TYPE_CUSTOMER) {
            return null;
        }

        foreach ($consentConstraintTransfers as $consentConstraintTransfer) {
            if ($consentConstraintTransfer->getType() === AgenticCommerceConfig::CONSTRAINT_TYPE_ORDER_TOTAL_LIMIT) {
                return null;
            }
        }

        return (new AgenticCommerceOrderPlacementCheckTransfer())
            ->setResult(AgenticCommerceConfig::RESULT_REFUSED)
            ->setReason(AgenticCommerceConfig::REASON_NO_LIMIT_FOR_CUSTOMER)
            ->setReasonDescription(static::REASON_DESCRIPTION_NO_LIMIT_FOR_CUSTOMER);
    }
}
