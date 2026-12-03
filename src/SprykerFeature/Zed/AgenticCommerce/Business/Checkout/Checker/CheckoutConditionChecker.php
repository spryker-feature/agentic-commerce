<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeature\Zed\AgenticCommerce\Business\Checkout\Checker;

use Generated\Shared\Transfer\AgenticCommerceConsentTransfer;
use Generated\Shared\Transfer\AgenticCommerceOrderPlacementCheckRequestTransfer;
use Generated\Shared\Transfer\CheckoutErrorTransfer;
use Generated\Shared\Transfer\CheckoutResponseTransfer;
use Generated\Shared\Transfer\QuoteTransfer;
use SprykerFeature\Shared\AgenticCommerce\AgenticCommerceConfig;
use SprykerFeature\Zed\AgenticCommerce\Business\Request\RequestConsentContextInterface;

class CheckoutConditionChecker implements CheckoutConditionCheckerInterface
{
    public function __construct(
        protected RequestConsentContextInterface $requestConsentContext,
        protected OrderPlacementCheckerInterface $orderPlacementChecker
    ) {
    }

    public function checkCondition(QuoteTransfer $quoteTransfer, CheckoutResponseTransfer $checkoutResponseTransfer): bool
    {
        $consentUuid = $this->requestConsentContext->findConsentUuid();

        if ($consentUuid === null) {
            return true;
        }

        $checkTransfer = $this->orderPlacementChecker->check(
            (new AgenticCommerceOrderPlacementCheckRequestTransfer())
                ->setConsent((new AgenticCommerceConsentTransfer())->setUuid($consentUuid))
                ->setQuote($quoteTransfer),
        );

        if ($checkTransfer->getResult() === AgenticCommerceConfig::RESULT_ALLOWED) {
            return true;
        }

        $reason = $checkTransfer->getResult() === AgenticCommerceConfig::RESULT_REQUIRES_APPROVAL
            ? AgenticCommerceConfig::RESULT_REQUIRES_APPROVAL
            : $checkTransfer->getReasonOrFail();

        $checkoutResponseTransfer
            ->setIsSuccess(false)
            ->addError((new CheckoutErrorTransfer())->setMessage(AgenticCommerceConfig::CHECKOUT_ERROR_PREFIX . $reason));

        return false;
    }
}
