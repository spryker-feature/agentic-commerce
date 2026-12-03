<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeatureTest\Zed\AgenticCommerce\Business\Checkout\Checker;

use Codeception\Test\Unit;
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
 * @group Checker
 * @group QuoteApprovalOrderPlacementCheckerTest
 * Add your own group annotations below this line
 */
class QuoteApprovalOrderPlacementCheckerTest extends Unit
{
    protected const int ROLE_LIMIT_AMOUNT = 50000;

    protected const int BELOW_ROLE_LIMIT_AMOUNT = 40000;

    protected const int ABOVE_ROLE_LIMIT_AMOUNT = 70000;

    protected const int APPROVER_LIMIT_AMOUNT = 500000;

    protected const string STORE_NAME = 'DE';

    protected const string CURRENCY_CODE = 'EUR';

    protected AgenticCommerceBusinessTester $tester;

    public function testGivenACompanyUserWithinTheRoleLimitWhenCheckingThenItIsAllowed(): void
    {
        // Arrange
        $setup = $this->tester->haveCompanyUserWithPlaceOrderLimit(static::ROLE_LIMIT_AMOUNT, static::STORE_NAME, static::CURRENCY_CODE);
        $quoteTransfer = $this->tester->haveQuoteFor($setup, grandTotal: static::BELOW_ROLE_LIMIT_AMOUNT);

        // Act
        $checkTransfer = $this->tester->getFactory()->createQuoteApprovalOrderPlacementChecker()->check($this->tester->buildCheckRequest($setup, $quoteTransfer));

        // Assert
        $this->assertSame(AgenticCommerceConfig::RESULT_ALLOWED, $checkTransfer->getResult());
    }

    public function testGivenACompanyUserAboveTheRoleLimitWithoutApprovalWhenCheckingThenApprovalIsRequiredWithApproversAndStatusNone(): void
    {
        // Arrange
        $setup = $this->tester->haveCompanyUserWithPlaceOrderLimit(static::ROLE_LIMIT_AMOUNT, static::STORE_NAME, static::CURRENCY_CODE, approverLimit: static::APPROVER_LIMIT_AMOUNT);
        $quoteTransfer = $this->tester->haveQuoteFor($setup, grandTotal: static::ABOVE_ROLE_LIMIT_AMOUNT);

        // Act
        $checkTransfer = $this->tester->getFactory()->createQuoteApprovalOrderPlacementChecker()->check($this->tester->buildCheckRequest($setup, $quoteTransfer));

        // Assert
        $this->assertSame(AgenticCommerceConfig::RESULT_REQUIRES_APPROVAL, $checkTransfer->getResult());
        $this->assertSame(AgenticCommerceConfig::APPROVAL_STATUS_NONE, $checkTransfer->getApprovalStatus());
        $this->assertCount(1, $checkTransfer->getApprovers());
        $this->assertSame($setup->getApproverCompanyUser()->getIdCompanyUserOrFail(), $checkTransfer->getApprovers()->offsetGet(0)->getIdCompanyUser());
    }

    public function testGivenAQuoteWaitingForApprovalWhenCheckingThenApprovalIsRequiredWithStatusWaiting(): void
    {
        // Arrange
        $setup = $this->tester->haveCompanyUserWithPlaceOrderLimit(static::ROLE_LIMIT_AMOUNT, static::STORE_NAME, static::CURRENCY_CODE, approverLimit: static::APPROVER_LIMIT_AMOUNT);
        $quoteTransfer = $this->tester->haveQuoteWaitingForApproval($setup, grandTotal: static::ABOVE_ROLE_LIMIT_AMOUNT);

        // Act
        $checkTransfer = $this->tester->getFactory()->createQuoteApprovalOrderPlacementChecker()->check($this->tester->buildCheckRequest($setup, $quoteTransfer));

        // Assert
        $this->assertSame(AgenticCommerceConfig::RESULT_REQUIRES_APPROVAL, $checkTransfer->getResult());
        $this->assertSame(AgenticCommerceConfig::APPROVAL_STATUS_WAITING, $checkTransfer->getApprovalStatus());
    }

    public function testGivenADeclinedQuoteAboveTheRoleLimitWhenCheckingThenApprovalIsRequiredWithStatusDeclined(): void
    {
        // Arrange
        $setup = $this->tester->haveCompanyUserWithPlaceOrderLimit(static::ROLE_LIMIT_AMOUNT, static::STORE_NAME, static::CURRENCY_CODE, approverLimit: static::APPROVER_LIMIT_AMOUNT);
        $quoteTransfer = $this->tester->haveDeclinedQuote($setup, grandTotal: static::ABOVE_ROLE_LIMIT_AMOUNT);

        // Act
        $checkTransfer = $this->tester->getFactory()->createQuoteApprovalOrderPlacementChecker()->check($this->tester->buildCheckRequest($setup, $quoteTransfer));

        // Assert
        $this->assertSame(AgenticCommerceConfig::RESULT_REQUIRES_APPROVAL, $checkTransfer->getResult());
        $this->assertSame(AgenticCommerceConfig::APPROVAL_STATUS_DECLINED, $checkTransfer->getApprovalStatus());
    }

    public function testGivenAnApprovedQuoteAboveTheRoleLimitWhenCheckingThenItIsAllowed(): void
    {
        // Arrange
        $setup = $this->tester->haveCompanyUserWithPlaceOrderLimit(static::ROLE_LIMIT_AMOUNT, static::STORE_NAME, static::CURRENCY_CODE, approverLimit: static::APPROVER_LIMIT_AMOUNT);
        $quoteTransfer = $this->tester->haveApprovedQuote($setup, grandTotal: static::ABOVE_ROLE_LIMIT_AMOUNT);

        // Act
        $checkTransfer = $this->tester->getFactory()->createQuoteApprovalOrderPlacementChecker()->check($this->tester->buildCheckRequest($setup, $quoteTransfer));

        // Assert
        $this->assertSame(AgenticCommerceConfig::RESULT_ALLOWED, $checkTransfer->getResult());
    }

    public function testGivenAQuoteWithoutCompanyUserWhenCheckingThenTheCallersQuoteIsNotChanged(): void
    {
        // Arrange
        $setup = $this->tester->haveCompanyUserWithPlaceOrderLimit(static::ROLE_LIMIT_AMOUNT, static::STORE_NAME, static::CURRENCY_CODE);
        $quoteTransfer = $this->tester->haveQuoteFor($setup, grandTotal: static::BELOW_ROLE_LIMIT_AMOUNT);

        // Act
        $this->tester->getFactory()->createQuoteApprovalOrderPlacementChecker()->check($this->tester->buildCheckRequest($setup, $quoteTransfer));

        // Assert
        $this->assertNull($quoteTransfer->getCustomerOrFail()->getCompanyUserTransfer());
    }

    public function testGivenAnInactiveCompanyUserWhenCheckingThenItIsRefused(): void
    {
        // Arrange
        $setup = $this->tester->haveCompanyUserWithPlaceOrderLimit(static::ROLE_LIMIT_AMOUNT, static::STORE_NAME, static::CURRENCY_CODE);
        $this->tester->deactivateCompanyUserWithoutPlugins($setup->getCompanyUser());
        $quoteTransfer = $this->tester->haveQuoteFor($setup, grandTotal: static::BELOW_ROLE_LIMIT_AMOUNT);

        // Act
        $checkTransfer = $this->tester->getFactory()->createQuoteApprovalOrderPlacementChecker()->check($this->tester->buildCheckRequest($setup, $quoteTransfer));

        // Assert
        $this->assertSame(AgenticCommerceConfig::RESULT_REFUSED, $checkTransfer->getResult());
        $this->assertSame(AgenticCommerceConfig::REASON_CONSENT_INACTIVE, $checkTransfer->getReason());
    }
}
