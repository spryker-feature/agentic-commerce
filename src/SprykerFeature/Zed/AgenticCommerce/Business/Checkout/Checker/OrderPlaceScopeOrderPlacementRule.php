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

class OrderPlaceScopeOrderPlacementRule implements OrderPlacementRuleInterface
{
    protected const string REASON_DESCRIPTION_SCOPE_MISSING = 'The consent does not grant the scope order:place.';

    /**
     * @param list<\Generated\Shared\Transfer\AgenticCommerceConsentConstraintTransfer> $consentConstraintTransfers
     */
    public function findOrderPlacementCheck(
        AgenticCommerceOrderPlacementCheckRequestTransfer $checkRequestTransfer,
        AgenticCommerceConsentTransfer $consentTransfer,
        array $consentConstraintTransfers
    ): ?AgenticCommerceOrderPlacementCheckTransfer {
        if (in_array(AgenticCommerceConfig::SCOPE_ORDER_PLACE, $consentTransfer->getGrantedScopes(), true)) {
            return null;
        }

        return (new AgenticCommerceOrderPlacementCheckTransfer())
            ->setResult(AgenticCommerceConfig::RESULT_REFUSED)
            ->setReason(AgenticCommerceConfig::REASON_SCOPE_MISSING)
            ->setReasonDescription(static::REASON_DESCRIPTION_SCOPE_MISSING);
    }
}
