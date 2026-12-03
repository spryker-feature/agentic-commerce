<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeature\Zed\AgenticCommerce\Business\Checkout\Budget;

use Generated\Shared\Transfer\QuoteTransfer;
use SprykerFeature\Shared\AgenticCommerce\AgenticCommerceConfig;
use SprykerFeature\Zed\AgenticCommerce\Business\Exception\AgenticCommerceOrderBudgetExceededException;
use SprykerFeature\Zed\AgenticCommerce\Business\Request\RequestConsentContextInterface;

class OrderBudgetSaveOrderGuard implements OrderBudgetSaveOrderGuardInterface
{
    protected const string EXCEPTION_MESSAGE_BUDGET_EXCEEDED = 'Delegated-access consent "%s": %s';

    public function __construct(
        protected OrderBudgetLockedCheckerInterface $orderBudgetLockedChecker,
        protected RequestConsentContextInterface $requestConsentContext
    ) {
    }

    /**
     * @throws \SprykerFeature\Zed\AgenticCommerce\Business\Exception\AgenticCommerceOrderBudgetExceededException
     */
    public function guardOrderBudget(QuoteTransfer $quoteTransfer): void
    {
        $checkTransfer = $this->orderBudgetLockedChecker->checkLocked($quoteTransfer);

        if ($checkTransfer->getResult() === AgenticCommerceConfig::RESULT_ALLOWED) {
            return;
        }

        throw new AgenticCommerceOrderBudgetExceededException(
            sprintf(static::EXCEPTION_MESSAGE_BUDGET_EXCEEDED, $this->requestConsentContext->findConsentUuid(), $checkTransfer->getReasonDescription()),
        );
    }
}
