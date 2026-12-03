<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeatureTest\Zed\AgenticCommerce\Business\Checkout\Attribution;

use Codeception\Test\Unit;
use SprykerFeatureTest\Zed\AgenticCommerce\AgenticCommerceBusinessTester;

/**
 * Auto-generated group annotations
 *
 * @group SprykerFeatureTest
 * @group Zed
 * @group AgenticCommerce
 * @group Business
 * @group Checkout
 * @group Attribution
 * @group OrderAttributionReaderTest
 * Add your own group annotations below this line
 */
class OrderAttributionReaderTest extends Unit
{
    protected const int CONSENT_LIMIT_AMOUNT = 10000;

    protected AgenticCommerceBusinessTester $tester;

    public function testGivenAnOrderWithoutAttributionWhenFindingTheAttributionThenNullIsReturned(): void
    {
        // Arrange
        $setup = $this->tester->haveCustomerConsent(consentLimit: static::CONSENT_LIMIT_AMOUNT);
        $idSalesOrder = $this->tester->haveSavedOrder($setup)->getIdSalesOrderOrFail();

        // Act
        $attributionTransfer = $this->tester->getFactory()->createOrderAttributionReader()->findOrderAttribution($idSalesOrder);

        // Assert
        $this->assertNull($attributionTransfer);
    }

    public function testGivenAnAttributedOrderWhenFindingTheAttributionThenItCarriesTheExpandedConsentEvent(): void
    {
        // Arrange
        $setup = $this->tester->haveCustomerConsent(consentLimit: static::CONSENT_LIMIT_AMOUNT);
        $idSalesOrder = $this->tester->haveAttributedOrder($setup);

        // Act
        $attributionTransfer = $this->tester->getFactory()->createOrderAttributionReader()->findOrderAttribution($idSalesOrder);

        // Assert
        $consentEventTransfer = $attributionTransfer->getConsentEventOrFail();
        $this->assertSame($setup->getLatestTermsEventId(), $consentEventTransfer->getIdAgenticCommerceConsentEvent());
        $this->assertSame($setup->getConsentUuid(), $consentEventTransfer->getConsentUuid());
    }

    public function testGivenAnAttributedOrderWhoseConsentEventIsGoneWhenFindingTheAttributionThenItHasNoConsentEvent(): void
    {
        // Arrange
        $setup = $this->tester->haveCustomerConsent(consentLimit: static::CONSENT_LIMIT_AMOUNT);
        $idSalesOrder = $this->tester->haveAttributedOrder($setup);
        $this->tester->deleteConsentEvent($setup->getLatestTermsEventId());

        // Act
        $attributionTransfer = $this->tester->getFactory()->createOrderAttributionReader()->findOrderAttribution($idSalesOrder);

        // Assert
        $this->assertNotNull($attributionTransfer);
        $this->assertNull($attributionTransfer->getConsentEvent());
    }
}
