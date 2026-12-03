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
use SprykerFeature\Shared\AgenticCommerce\AgenticCommerceConfig as SharedAgenticCommerceConfig;
use SprykerFeature\Zed\AgenticCommerce\AgenticCommerceConfig;

class MerchantAllowlistChecker implements OrderConstraintCheckerInterface
{
    protected const string REASON_DESCRIPTION_NOT_COMPARABLE = 'The merchants of the order cannot be compared with the allowed merchants.';

    protected const string REASON_DESCRIPTION_MERCHANT_NOT_ALLOWED = 'The order contains items of merchants that are not allowed: %s.';

    protected const string SHOP_MERCHANT_LABEL = 'the shop';

    protected const string MESSAGE_LIST_SEPARATOR = ', ';

    public function __construct(protected AgenticCommerceConfig $agenticCommerceConfig)
    {
    }

    public function check(
        AgenticCommerceConsentConstraintTransfer $merchantAllowlistConstraintTransfer,
        QuoteTransfer $quoteTransfer,
        AgenticCommerceConsentTransfer $consentTransfer
    ): AgenticCommerceOrderPlacementCheckTransfer {
        $allowedMerchantReferences = $merchantAllowlistConstraintTransfer->getValue()[SharedAgenticCommerceConfig::CONSTRAINT_VALUE_KEY_MERCHANT_REFERENCES] ?? null;

        if (!is_array($allowedMerchantReferences)) {
            return $this->createRefusal(static::REASON_DESCRIPTION_NOT_COMPARABLE);
        }

        $notAllowedMerchantLabels = [];

        foreach ($quoteTransfer->getItems() as $itemTransfer) {
            $merchantReference = $itemTransfer->getMerchantReference() ?? $this->agenticCommerceConfig->getShopMerchantReference();

            if ($merchantReference !== null && in_array($merchantReference, $allowedMerchantReferences, true)) {
                continue;
            }

            $notAllowedMerchantLabels[] = $merchantReference ?? static::SHOP_MERCHANT_LABEL;
        }

        if ($notAllowedMerchantLabels !== []) {
            return $this->createRefusal(sprintf(
                static::REASON_DESCRIPTION_MERCHANT_NOT_ALLOWED,
                implode(static::MESSAGE_LIST_SEPARATOR, array_unique($notAllowedMerchantLabels)),
            ));
        }

        return (new AgenticCommerceOrderPlacementCheckTransfer())->setResult(SharedAgenticCommerceConfig::RESULT_ALLOWED);
    }

    protected function createRefusal(string $reasonDescription): AgenticCommerceOrderPlacementCheckTransfer
    {
        return (new AgenticCommerceOrderPlacementCheckTransfer())
            ->setResult(SharedAgenticCommerceConfig::RESULT_REFUSED)
            ->setReason(SharedAgenticCommerceConfig::REASON_MERCHANT_NOT_ALLOWED)
            ->setReasonDescription($reasonDescription);
    }
}
