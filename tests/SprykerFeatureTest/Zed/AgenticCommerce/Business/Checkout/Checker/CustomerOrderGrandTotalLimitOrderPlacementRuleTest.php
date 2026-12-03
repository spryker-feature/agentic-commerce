<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeatureTest\Zed\AgenticCommerce\Business\Checkout\Checker;

use Codeception\Test\Unit;
use Generated\Shared\Transfer\AgenticCommerceConsentConstraintTransfer;
use Generated\Shared\Transfer\AgenticCommerceConsentTransfer;
use Generated\Shared\Transfer\AgenticCommerceOrderPlacementCheckRequestTransfer;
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
 * @group CustomerOrderGrandTotalLimitOrderPlacementRuleTest
 * Add your own group annotations below this line
 */
class CustomerOrderGrandTotalLimitOrderPlacementRuleTest extends Unit
{
    protected AgenticCommerceBusinessTester $tester;

    public function testGivenACustomerConsentWithAnOrderTotalLimitWhenCheckingThenNoCheckIsFound(): void
    {
        // Arrange
        $consentConstraintTransfers = [(new AgenticCommerceConsentConstraintTransfer())->setType(AgenticCommerceConfig::CONSTRAINT_TYPE_ORDER_TOTAL_LIMIT)];

        // Act
        $checkTransfer = $this->tester->getFactory()->createCustomerOrderGrandTotalLimitOrderPlacementRule()
            ->findOrderPlacementCheck(new AgenticCommerceOrderPlacementCheckRequestTransfer(), $this->createConsent(AgenticCommerceConfig::PRINCIPAL_TYPE_CUSTOMER), $consentConstraintTransfers);

        // Assert
        $this->assertNull($checkTransfer);
    }

    public function testGivenACustomerConsentWithoutAnOrderTotalLimitWhenCheckingThenItIsRefusedAsNoLimitForCustomer(): void
    {
        // Arrange
        $consentConstraintTransfers = [(new AgenticCommerceConsentConstraintTransfer())->setType(AgenticCommerceConfig::CONSTRAINT_TYPE_MERCHANT_ALLOWLIST)];

        // Act
        $checkTransfer = $this->tester->getFactory()->createCustomerOrderGrandTotalLimitOrderPlacementRule()
            ->findOrderPlacementCheck(new AgenticCommerceOrderPlacementCheckRequestTransfer(), $this->createConsent(AgenticCommerceConfig::PRINCIPAL_TYPE_CUSTOMER), $consentConstraintTransfers);

        // Assert
        $this->assertSame(AgenticCommerceConfig::RESULT_REFUSED, $checkTransfer->getResult());
        $this->assertSame(AgenticCommerceConfig::REASON_NO_LIMIT_FOR_CUSTOMER, $checkTransfer->getReason());
    }

    public function testGivenACompanyUserConsentWithoutAnOrderTotalLimitWhenCheckingThenNoCheckIsFound(): void
    {
        // Arrange
        $consentTransfer = $this->createConsent(AgenticCommerceConfig::PRINCIPAL_TYPE_COMPANY_USER);

        // Act
        $checkTransfer = $this->tester->getFactory()->createCustomerOrderGrandTotalLimitOrderPlacementRule()
            ->findOrderPlacementCheck(new AgenticCommerceOrderPlacementCheckRequestTransfer(), $consentTransfer, []);

        // Assert
        $this->assertNull($checkTransfer);
    }

    protected function createConsent(string $principalType): AgenticCommerceConsentTransfer
    {
        return (new AgenticCommerceConsentTransfer())->setPrincipalType($principalType);
    }
}
