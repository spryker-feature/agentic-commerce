<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeatureTest\Zed\AgenticCommerce\Business\Checkout\Budget;

use Codeception\Test\Unit;
use Generated\Shared\Transfer\CurrencyTransfer;
use Generated\Shared\Transfer\MoneyTransfer;
use SprykerFeature\Shared\AgenticCommerce\AgenticCommerceConfig;
use SprykerFeatureTest\Zed\AgenticCommerce\AgenticCommerceBusinessTester;

/**
 * Auto-generated group annotations
 *
 * @group SprykerFeatureTest
 * @group Zed
 * @group AgenticCommerce
 * @group Business
 * @group Checkout
 * @group Budget
 * @group OrderBudgetLockedCheckerTest
 * Add your own group annotations below this line
 */
class OrderBudgetLockedCheckerTest extends Unit
{
    protected const int CONSENT_LIMIT_AMOUNT = 100000;

    protected const int BUDGET_AMOUNT = 150;

    protected const int PLACED_ORDER_GRAND_TOTAL = 100;

    protected const int FITTING_GRAND_TOTAL = 50;

    protected const int EXCEEDING_GRAND_TOTAL = 51;

    protected AgenticCommerceBusinessTester $tester;

    public function testGivenAnOrderPlacedUnderTheConsentWhenTheNewOrderTogetherWithItExceedsTheBudgetThenTheLockedCheckRefusesIt(): void
    {
        // Arrange
        $setup = $this->tester->haveCustomerConsent(consentLimit: static::CONSENT_LIMIT_AMOUNT);
        $this->tester->declareConsentConstraintTypes([AgenticCommerceConfig::CONSTRAINT_TYPE_ORDER_TOTAL_LIMIT, AgenticCommerceConfig::CONSTRAINT_TYPE_ORDER_BUDGET]);
        $this->tester->haveOrderBudget($setup, static::BUDGET_AMOUNT, AgenticCommerceConfig::BUDGET_PERIOD_MONTH);
        $this->tester->haveAttributedOrderWithGrandTotal($setup, static::PLACED_ORDER_GRAND_TOTAL);
        $this->tester->haveRequestConsentUuid($setup->getConsentUuid());

        // Act
        $checkTransfer = $this->tester->getFactory()->createOrderBudgetLockedChecker()
            ->checkLocked($this->tester->haveQuoteFor($setup, grandTotal: static::EXCEEDING_GRAND_TOTAL));

        // Assert
        $this->assertSame(AgenticCommerceConfig::RESULT_REFUSED, $checkTransfer->getResult());
        $this->assertSame(AgenticCommerceConfig::REASON_BUDGET_EXCEEDED, $checkTransfer->getReason());
    }

    public function testGivenAnOrderExceedingTheBudgetWhenCheckingLockedThenTheRefusalNamesTheBudgetFormattedInItsCurrency(): void
    {
        // Arrange
        $setup = $this->tester->haveCustomerConsent(consentLimit: static::CONSENT_LIMIT_AMOUNT);
        $this->tester->declareConsentConstraintTypes([AgenticCommerceConfig::CONSTRAINT_TYPE_ORDER_TOTAL_LIMIT, AgenticCommerceConfig::CONSTRAINT_TYPE_ORDER_BUDGET]);
        $this->tester->haveOrderBudget($setup, static::BUDGET_AMOUNT, AgenticCommerceConfig::BUDGET_PERIOD_MONTH);
        $this->tester->haveAttributedOrderWithGrandTotal($setup, static::PLACED_ORDER_GRAND_TOTAL);
        $this->tester->haveRequestConsentUuid($setup->getConsentUuid());
        $quoteTransfer = $this->tester->haveQuoteFor($setup, grandTotal: static::EXCEEDING_GRAND_TOTAL);
        $formattedBudget = $this->tester->getLocator()->money()->facade()->formatWithSymbol(
            (new MoneyTransfer())->setAmount((string)static::BUDGET_AMOUNT)->setCurrency((new CurrencyTransfer())->setCode($quoteTransfer->getCurrencyOrFail()->getCodeOrFail())),
        );

        // Act
        $checkTransfer = $this->tester->getFactory()->createOrderBudgetLockedChecker()->checkLocked($quoteTransfer);

        // Assert
        $this->assertStringContainsString($formattedBudget, (string)$checkTransfer->getReasonDescription());
    }

    public function testGivenAnOrderPlacedUnderTheConsentWhenTheNewOrderTogetherWithItFitsTheBudgetThenTheLockedCheckAllowsIt(): void
    {
        // Arrange
        $setup = $this->tester->haveCustomerConsent(consentLimit: static::CONSENT_LIMIT_AMOUNT);
        $this->tester->declareConsentConstraintTypes([AgenticCommerceConfig::CONSTRAINT_TYPE_ORDER_TOTAL_LIMIT, AgenticCommerceConfig::CONSTRAINT_TYPE_ORDER_BUDGET]);
        $this->tester->haveOrderBudget($setup, static::BUDGET_AMOUNT, AgenticCommerceConfig::BUDGET_PERIOD_MONTH);
        $this->tester->haveAttributedOrderWithGrandTotal($setup, static::PLACED_ORDER_GRAND_TOTAL);
        $this->tester->haveRequestConsentUuid($setup->getConsentUuid());

        // Act
        $checkTransfer = $this->tester->getFactory()->createOrderBudgetLockedChecker()
            ->checkLocked($this->tester->haveQuoteFor($setup, grandTotal: static::FITTING_GRAND_TOTAL));

        // Assert
        $this->assertSame(AgenticCommerceConfig::RESULT_ALLOWED, $checkTransfer->getResult());
    }
}
