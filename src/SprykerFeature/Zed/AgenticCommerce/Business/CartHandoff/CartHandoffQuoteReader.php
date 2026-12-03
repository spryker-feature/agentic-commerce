<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeature\Zed\AgenticCommerce\Business\CartHandoff;

use Generated\Shared\Transfer\AgenticCommerceCartHandoffQuoteCriteriaTransfer;
use Generated\Shared\Transfer\QuoteTransfer;
use Spryker\Zed\Quote\Business\QuoteFacadeInterface;

class CartHandoffQuoteReader implements CartHandoffQuoteReaderInterface
{
    public function __construct(protected QuoteFacadeInterface $quoteFacade)
    {
    }

    public function findQuoteOfPrincipal(
        AgenticCommerceCartHandoffQuoteCriteriaTransfer $agenticCommerceCartHandoffQuoteCriteriaTransfer
    ): ?QuoteTransfer {
        $agenticCommerceCartHandoffQuoteConditionsTransfer = $agenticCommerceCartHandoffQuoteCriteriaTransfer->getAgenticCommerceCartHandoffQuoteConditionsOrFail();
        $quoteResponseTransfer = $this->quoteFacade->findQuoteByUuid(
            (new QuoteTransfer())->setUuid($agenticCommerceCartHandoffQuoteConditionsTransfer->getQuoteUuidOrFail()),
        );

        if (!$quoteResponseTransfer->getIsSuccessful()) {
            return null;
        }

        $quoteTransfer = $quoteResponseTransfer->getQuoteTransferOrFail();

        if (
            $quoteTransfer->getCustomerReference() !== $agenticCommerceCartHandoffQuoteConditionsTransfer->getCustomerReferenceOrFail()
            || $quoteTransfer->getStore()?->getName() !== $agenticCommerceCartHandoffQuoteConditionsTransfer->getStoreNameOrFail()
        ) {
            return null;
        }

        return $quoteTransfer;
    }
}
