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
use SprykerFeature\Shared\AgenticCommerce\AgenticCommerceConfig;

class OrderGrandTotalLimitChecker implements OrderConstraintCheckerInterface
{
    protected const string REASON_DESCRIPTION_CURRENCY_DIFFERS = 'The order currency differs from the limit.';

    protected const string REASON_DESCRIPTION_NOT_COMPARABLE = 'The order grand total cannot be compared with the limit.';

    protected const string REASON_DESCRIPTION_LIMIT_EXCEEDED = 'The order grand total exceeds the limit of %s per order.';

    public function __construct(protected MoneyFacadeInterface $moneyFacade)
    {
    }

    public function check(
        AgenticCommerceConsentConstraintTransfer $orderGrandTotalLimitConstraintTransfer,
        QuoteTransfer $quoteTransfer,
        AgenticCommerceConsentTransfer $consentTransfer
    ): AgenticCommerceOrderPlacementCheckTransfer {
        $limitAmount = $orderGrandTotalLimitConstraintTransfer->getValue()[AgenticCommerceConfig::CONSTRAINT_VALUE_KEY_AMOUNT] ?? null;
        $limitCurrencyCode = $orderGrandTotalLimitConstraintTransfer->getValue()[AgenticCommerceConfig::CONSTRAINT_VALUE_KEY_CURRENCY] ?? null;

        $grandTotal = $quoteTransfer->getTotals()?->getGrandTotal();

        if (!is_int($limitAmount) || !is_string($limitCurrencyCode) || $grandTotal === null) {
            return $this->createRefusal(static::REASON_DESCRIPTION_NOT_COMPARABLE);
        }

        if ($quoteTransfer->getCurrency()?->getCode() !== $limitCurrencyCode) {
            return $this->createRefusal(static::REASON_DESCRIPTION_CURRENCY_DIFFERS);
        }

        if ($grandTotal > $limitAmount) {
            return $this->createRefusal(sprintf(static::REASON_DESCRIPTION_LIMIT_EXCEEDED, $this->formatAmount($limitAmount, $limitCurrencyCode)));
        }

        return (new AgenticCommerceOrderPlacementCheckTransfer())->setResult(AgenticCommerceConfig::RESULT_ALLOWED);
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
            ->setResult(AgenticCommerceConfig::RESULT_REFUSED)
            ->setReason(AgenticCommerceConfig::REASON_LIMIT_EXCEEDED)
            ->setReasonDescription($reasonDescription);
    }
}
