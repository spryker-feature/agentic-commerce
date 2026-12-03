<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeatureTest\Zed\AgenticCommerce\Business\Checkout\Checker;

use Codeception\Test\Unit;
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
 * @group OrderPlaceScopeOrderPlacementRuleTest
 * Add your own group annotations below this line
 */
class OrderPlaceScopeOrderPlacementRuleTest extends Unit
{
    protected AgenticCommerceBusinessTester $tester;

    public function testGivenAConsentGrantingOrderPlaceWhenCheckingThenNoCheckIsFound(): void
    {
        // Arrange
        $consentTransfer = (new AgenticCommerceConsentTransfer())->setGrantedScopes([AgenticCommerceConfig::SCOPE_CART_READ, AgenticCommerceConfig::SCOPE_ORDER_PLACE]);

        // Act
        $checkTransfer = $this->tester->getFactory()->createOrderPlaceScopeOrderPlacementRule()->findOrderPlacementCheck(new AgenticCommerceOrderPlacementCheckRequestTransfer(), $consentTransfer, []);

        // Assert
        $this->assertNull($checkTransfer);
    }

    public function testGivenAConsentWithoutOrderPlaceWhenCheckingThenItIsRefusedAsScopeMissing(): void
    {
        // Arrange
        $consentTransfer = (new AgenticCommerceConsentTransfer())->setGrantedScopes([AgenticCommerceConfig::SCOPE_CART_READ]);

        // Act
        $checkTransfer = $this->tester->getFactory()->createOrderPlaceScopeOrderPlacementRule()->findOrderPlacementCheck(new AgenticCommerceOrderPlacementCheckRequestTransfer(), $consentTransfer, []);

        // Assert
        $this->assertSame(AgenticCommerceConfig::RESULT_REFUSED, $checkTransfer->getResult());
        $this->assertSame(AgenticCommerceConfig::REASON_SCOPE_MISSING, $checkTransfer->getReason());
    }
}
