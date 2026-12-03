<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeatureTest\Zed\AgenticCommerce\Business\Checkout\Checker;

use Codeception\Test\Unit;
use Generated\Shared\Transfer\CheckoutErrorTransfer;
use Generated\Shared\Transfer\CheckoutResponseTransfer;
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
 * @group CheckoutConditionCheckerTest
 * Add your own group annotations below this line
 */
class CheckoutConditionCheckerTest extends Unit
{
    protected const int CONSENT_LIMIT_AMOUNT = 10000;

    protected const int SMALL_AMOUNT = 100;

    protected const int ABOVE_LIMIT_AMOUNT = 10001;

    protected AgenticCommerceBusinessTester $tester;

    public function testGivenNoDelegatedRequestWhenCheckingTheConditionThenItPassesAndAddsNothing(): void
    {
        // Arrange
        $setup = $this->tester->haveCustomerConsent(consentLimit: static::CONSENT_LIMIT_AMOUNT);
        $quoteTransfer = $this->tester->haveQuoteFor($setup, grandTotal: static::ABOVE_LIMIT_AMOUNT);
        $checkoutResponseTransfer = (new CheckoutResponseTransfer())->setIsSuccess(true);

        // Act
        $isPassed = $this->tester->getFactory()->createCheckoutConditionChecker()->checkCondition($quoteTransfer, $checkoutResponseTransfer);

        // Assert
        $this->assertTrue($isPassed);
        $this->assertTrue($checkoutResponseTransfer->getIsSuccess());
        $this->assertCount(0, $checkoutResponseTransfer->getErrors());
    }

    public function testGivenAnAllowedOrderOfTheRequestConsentWhenCheckingTheConditionThenItPasses(): void
    {
        // Arrange
        $setup = $this->tester->haveCustomerConsent(consentLimit: static::CONSENT_LIMIT_AMOUNT);
        $quoteTransfer = $this->tester->haveQuoteFor($setup, grandTotal: static::SMALL_AMOUNT);
        $checkoutResponseTransfer = (new CheckoutResponseTransfer())->setIsSuccess(true);
        $this->tester->haveRequestConsentUuid($setup->getConsentUuid());

        // Act
        $isPassed = $this->tester->getFactory()->createCheckoutConditionChecker()->checkCondition($quoteTransfer, $checkoutResponseTransfer);

        // Assert
        $this->assertTrue($isPassed);
        $this->assertCount(0, $checkoutResponseTransfer->getErrors());
    }

    public function testGivenARefusedOrderWhenCheckingTheConditionThenItFailsWithTheReasonAsError(): void
    {
        // Arrange
        $setup = $this->tester->haveCustomerConsent(consentLimit: static::CONSENT_LIMIT_AMOUNT);
        $quoteTransfer = $this->tester->haveQuoteFor($setup, grandTotal: static::ABOVE_LIMIT_AMOUNT);
        $checkoutResponseTransfer = (new CheckoutResponseTransfer())->setIsSuccess(true);
        $this->tester->haveRequestConsentUuid($setup->getConsentUuid());

        // Act
        $isPassed = $this->tester->getFactory()->createCheckoutConditionChecker()->checkCondition($quoteTransfer, $checkoutResponseTransfer);

        // Assert
        $this->assertFalse($isPassed);
        $this->assertFalse($checkoutResponseTransfer->getIsSuccess());
        $this->assertSame(
            [AgenticCommerceConfig::CHECKOUT_ERROR_PREFIX . AgenticCommerceConfig::REASON_LIMIT_EXCEEDED],
            $this->getErrorMessages($checkoutResponseTransfer),
        );
    }

    public function testGivenAnOrderThatRequiresApprovalWhenCheckingTheConditionThenItFailsWithTheRequiresApprovalError(): void
    {
        // Arrange
        $this->tester->setOrderPlacementCheckerPlugins([
            $this->tester->createCheckerPlugin(
                principalType: AgenticCommerceConfig::PRINCIPAL_TYPE_COMPANY_USER,
                result: AgenticCommerceConfig::RESULT_REQUIRES_APPROVAL,
                approvalStatus: AgenticCommerceConfig::APPROVAL_STATUS_NONE,
            ),
        ]);
        $setup = $this->tester->haveCompanyUserConsent(consentLimit: null);
        $quoteTransfer = $this->tester->haveQuoteFor($setup, grandTotal: static::SMALL_AMOUNT);
        $checkoutResponseTransfer = (new CheckoutResponseTransfer())->setIsSuccess(true);
        $this->tester->haveRequestConsentUuid($setup->getConsentUuid());

        // Act
        $isPassed = $this->tester->getFactory()->createCheckoutConditionChecker()->checkCondition($quoteTransfer, $checkoutResponseTransfer);

        // Assert
        $this->assertFalse($isPassed);
        $this->assertSame(
            [AgenticCommerceConfig::CHECKOUT_ERROR_PREFIX . AgenticCommerceConfig::RESULT_REQUIRES_APPROVAL],
            $this->getErrorMessages($checkoutResponseTransfer),
        );
    }

    /**
     * @return list<string|null>
     */
    protected function getErrorMessages(CheckoutResponseTransfer $checkoutResponseTransfer): array
    {
        return array_map(
            static fn (CheckoutErrorTransfer $checkoutErrorTransfer): ?string => $checkoutErrorTransfer->getMessage(),
            $checkoutResponseTransfer->getErrors()->getArrayCopy(),
        );
    }
}
