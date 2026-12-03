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
use Generated\Shared\Transfer\CurrencyTransfer;
use Generated\Shared\Transfer\MoneyTransfer;
use Generated\Shared\Transfer\QuoteTransfer;
use Spryker\Zed\Money\Business\MoneyFacadeInterface;
use Spryker\Zed\Store\Business\StoreFacadeInterface;
use SprykerFeature\Shared\AgenticCommerce\AgenticCommerceConfig as SharedAgenticCommerceConfig;
use SprykerFeature\Zed\AgenticCommerce\AgenticCommerceConfig;
use SprykerFeature\Zed\AgenticCommerce\Business\Checkout\Budget\OrderBudgetPeriodResolverInterface;
use SprykerFeature\Zed\AgenticCommerce\Persistence\AgenticCommerceRepositoryInterface;

class OrderBudgetChecker implements OrderConstraintCheckerInterface
{
    protected const string REASON_DESCRIPTION_NOT_COMPARABLE = 'The order grand total cannot be compared with the budget.';

    protected const string REASON_DESCRIPTION_CURRENCY_DIFFERS = 'The order currency differs from the budget.';

    protected const string REASON_DESCRIPTION_BUDGET_EXCEEDED = 'The order grand total and the orders already placed this %s exceed the budget of %s.';

    protected const string DEFAULT_TIMEZONE = 'UTC';

    public function __construct(
        protected AgenticCommerceRepositoryInterface $agenticCommerceRepository,
        protected OrderBudgetPeriodResolverInterface $orderBudgetPeriodResolver,
        protected StoreFacadeInterface $storeFacade,
        protected MoneyFacadeInterface $moneyFacade,
        protected AgenticCommerceConfig $agenticCommerceConfig
    ) {
    }

    public function check(
        AgenticCommerceConsentConstraintTransfer $orderBudgetConstraintTransfer,
        QuoteTransfer $quoteTransfer,
        AgenticCommerceConsentTransfer $consentTransfer
    ): AgenticCommerceOrderPlacementCheckTransfer {
        $budgetAmount = $orderBudgetConstraintTransfer->getValue()[SharedAgenticCommerceConfig::CONSTRAINT_VALUE_KEY_AMOUNT] ?? null;
        $budgetCurrencyCode = $orderBudgetConstraintTransfer->getValue()[SharedAgenticCommerceConfig::CONSTRAINT_VALUE_KEY_CURRENCY] ?? null;
        $period = $orderBudgetConstraintTransfer->getValue()[SharedAgenticCommerceConfig::CONSTRAINT_VALUE_KEY_PERIOD] ?? null;
        $grandTotal = $quoteTransfer->getTotals()?->getGrandTotal();
        $periodStart = is_string($period) ? $this->orderBudgetPeriodResolver->findPeriodStart($period, $this->getStoreTimezone($quoteTransfer)) : null;

        if (!is_int($budgetAmount) || !is_string($budgetCurrencyCode) || $periodStart === null || $grandTotal === null) {
            return $this->createRefusal(static::REASON_DESCRIPTION_NOT_COMPARABLE);
        }

        if ($quoteTransfer->getCurrency()?->getCode() !== $budgetCurrencyCode) {
            return $this->createRefusal(static::REASON_DESCRIPTION_CURRENCY_DIFFERS);
        }

        $spentAmount = array_sum($this->agenticCommerceRepository->getAgenticCommerceAttributedGrandTotalsIndexedByIdSalesOrder(
            $consentTransfer->getIdAgenticCommerceConsentOrFail(),
            $periodStart,
            $this->agenticCommerceConfig->getCanceledOmsStateNames(),
        ));

        if ($spentAmount + $grandTotal > $budgetAmount) {
            return $this->createRefusal(sprintf(static::REASON_DESCRIPTION_BUDGET_EXCEEDED, $period, $this->formatAmount($budgetAmount, $budgetCurrencyCode)));
        }

        return (new AgenticCommerceOrderPlacementCheckTransfer())->setResult(SharedAgenticCommerceConfig::RESULT_ALLOWED);
    }

    protected function getStoreTimezone(QuoteTransfer $quoteTransfer): string
    {
        $storeTransfer = $quoteTransfer->getStoreOrFail();

        if ($storeTransfer->getTimezone() !== null) {
            return $storeTransfer->getTimezone();
        }

        return $this->storeFacade->getStoreByName($storeTransfer->getNameOrFail())->getTimezone() ?? static::DEFAULT_TIMEZONE;
    }

    protected function formatAmount(int $amount, string $currencyCode): string
    {
        return $this->moneyFacade->formatWithSymbol(
            (new MoneyTransfer())
                ->setAmount((string)$amount)
                ->setCurrency((new CurrencyTransfer())->setCode($currencyCode)),
        );
    }

    protected function createRefusal(string $reasonDescription): AgenticCommerceOrderPlacementCheckTransfer
    {
        return (new AgenticCommerceOrderPlacementCheckTransfer())
            ->setResult(SharedAgenticCommerceConfig::RESULT_REFUSED)
            ->setReason(SharedAgenticCommerceConfig::REASON_BUDGET_EXCEEDED)
            ->setReasonDescription($reasonDescription);
    }
}
