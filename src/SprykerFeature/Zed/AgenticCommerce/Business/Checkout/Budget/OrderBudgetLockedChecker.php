<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeature\Zed\AgenticCommerce\Business\Checkout\Budget;

use Generated\Shared\Transfer\AgenticCommerceOrderPlacementCheckTransfer;
use Generated\Shared\Transfer\QuoteTransfer;
use SprykerFeature\Shared\AgenticCommerce\AgenticCommerceConfig;
use SprykerFeature\Zed\AgenticCommerce\Business\Checkout\Checker\OrderConstraintCheckerInterface;
use SprykerFeature\Zed\AgenticCommerce\Business\Consent\ConsentConstraintReaderInterface;
use SprykerFeature\Zed\AgenticCommerce\Business\Request\RequestConsentContextInterface;
use SprykerFeature\Zed\AgenticCommerce\Persistence\AgenticCommerceRepositoryInterface;

class OrderBudgetLockedChecker implements OrderBudgetLockedCheckerInterface
{
    public function __construct(
        protected RequestConsentContextInterface $requestConsentContext,
        protected AgenticCommerceRepositoryInterface $agenticCommerceRepository,
        protected ConsentConstraintReaderInterface $consentConstraintReader,
        protected OrderConstraintCheckerInterface $orderBudgetChecker
    ) {
    }

    public function checkLocked(QuoteTransfer $quoteTransfer): AgenticCommerceOrderPlacementCheckTransfer
    {
        $consentUuid = $this->requestConsentContext->findConsentUuid();

        if ($consentUuid === null || !$this->agenticCommerceRepository->lockAgenticCommerceConsentByUuid($consentUuid)) {
            return $this->createAllowed();
        }

        $consentTransfer = $this->agenticCommerceRepository->findAgenticCommerceConsentByUuid($consentUuid);

        if ($consentTransfer === null) {
            return $this->createAllowed();
        }

        foreach ($this->consentConstraintReader->getConsentConstraints($consentUuid) as $consentConstraintTransfer) {
            if ($consentConstraintTransfer->getType() !== AgenticCommerceConfig::CONSTRAINT_TYPE_ORDER_BUDGET) {
                continue;
            }

            $checkTransfer = $this->orderBudgetChecker->check($consentConstraintTransfer, $quoteTransfer, $consentTransfer);

            if ($checkTransfer->getResult() !== AgenticCommerceConfig::RESULT_ALLOWED) {
                return $checkTransfer;
            }
        }

        return $this->createAllowed();
    }

    protected function createAllowed(): AgenticCommerceOrderPlacementCheckTransfer
    {
        return (new AgenticCommerceOrderPlacementCheckTransfer())->setResult(AgenticCommerceConfig::RESULT_ALLOWED);
    }
}
