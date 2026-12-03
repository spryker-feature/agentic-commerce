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
use Generated\Shared\Transfer\QuoteTransfer;
use SprykerFeature\Shared\AgenticCommerce\AgenticCommerceConfig;

class ConsentOwnerOrderPlacementRule implements OrderPlacementRuleInterface
{
    protected const string REASON_DESCRIPTION_CONSENT_MISMATCH = 'The consent does not belong to the person checking out.';

    /**
     * @param list<\Generated\Shared\Transfer\AgenticCommerceConsentConstraintTransfer> $consentConstraintTransfers
     */
    public function findOrderPlacementCheck(
        AgenticCommerceOrderPlacementCheckRequestTransfer $checkRequestTransfer,
        AgenticCommerceConsentTransfer $consentTransfer,
        array $consentConstraintTransfers
    ): ?AgenticCommerceOrderPlacementCheckTransfer {
        if ($this->isConsentOfPersonCheckingOut($consentTransfer, $checkRequestTransfer->getQuoteOrFail())) {
            return null;
        }

        return (new AgenticCommerceOrderPlacementCheckTransfer())
            ->setResult(AgenticCommerceConfig::RESULT_REFUSED)
            ->setReason(AgenticCommerceConfig::REASON_CONSENT_MISMATCH)
            ->setReasonDescription(static::REASON_DESCRIPTION_CONSENT_MISMATCH);
    }

    protected function isConsentOfPersonCheckingOut(AgenticCommerceConsentTransfer $consentTransfer, QuoteTransfer $quoteTransfer): bool
    {
        $customerTransfer = $quoteTransfer->getCustomer();

        if ($customerTransfer === null || $customerTransfer->getCustomerReference() !== $consentTransfer->getCustomerReference()) {
            return false;
        }

        if ($consentTransfer->getPrincipalType() === AgenticCommerceConfig::PRINCIPAL_TYPE_CUSTOMER) {
            return $consentTransfer->getPrincipalReference() === $customerTransfer->getCustomerReference();
        }

        $companyUserTransfer = $customerTransfer->getCompanyUserTransfer();

        return $companyUserTransfer === null || $companyUserTransfer->getUuid() === $consentTransfer->getPrincipalReference();
    }
}
