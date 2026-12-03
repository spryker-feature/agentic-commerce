<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeatureTest\Zed\AgenticCommerce\Business\Checkout\Attribution;

use Codeception\Test\Unit;
use SprykerFeature\Zed\AgenticCommerce\Business\Exception\AgenticCommerceOrderAttributionException;
use SprykerFeatureTest\Shared\AgenticCommerce\Helper\AgenticCommerceHelper;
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
 * @group OrderAttributionWriterTest
 * Add your own group annotations below this line
 */
class OrderAttributionWriterTest extends Unit
{
    protected const int CONSENT_LIMIT_AMOUNT = 10000;

    protected AgenticCommerceBusinessTester $tester;

    public function testGivenNoDelegatedRequestWhenSavingTheAttributionThenNothingIsPersisted(): void
    {
        // Arrange
        $setup = $this->tester->haveCustomerConsent(consentLimit: static::CONSENT_LIMIT_AMOUNT);
        $saveOrderTransfer = $this->tester->haveSavedOrder($setup);

        // Act
        $this->tester->getFactory()->createOrderAttributionWriter()->writeOrderAttribution($saveOrderTransfer);

        // Assert
        $this->assertSame(0, $this->tester->countAttributionRowsOf($saveOrderTransfer->getIdSalesOrderOrFail()));
    }

    public function testGivenADelegatedRequestWhenSavingTheAttributionThenOneAttributionToTheLatestTermsEventIsPersisted(): void
    {
        // Arrange
        $setup = $this->tester->haveCustomerConsent(consentLimit: static::CONSENT_LIMIT_AMOUNT);
        $latestTermsEventId = $this->tester->haveAgenticCommerceConsentGrantedEvent($setup->findConsent(), AgenticCommerceHelper::CLIENT_NAME);
        $saveOrderTransfer = $this->tester->haveSavedOrder($setup);
        $this->tester->haveRequestConsentUuid($setup->getConsentUuid());

        // Act
        $this->tester->getFactory()->createOrderAttributionWriter()->writeOrderAttribution($saveOrderTransfer);

        // Assert
        $idSalesOrder = $saveOrderTransfer->getIdSalesOrderOrFail();
        $this->assertSame(1, $this->tester->countAttributionRowsOf($idSalesOrder));
        $this->assertSame($latestTermsEventId, $this->tester->findAttributedConsentEventIdOf($idSalesOrder));
    }

    public function testGivenAConsentWithoutTermsEventWhenSavingTheAttributionThenAnAttributionExceptionIsThrown(): void
    {
        // Arrange
        $setup = $this->tester->haveCustomerConsentWithoutTermsEvent(consentLimit: static::CONSENT_LIMIT_AMOUNT);
        $saveOrderTransfer = $this->tester->haveSavedOrder($setup);
        $this->tester->haveRequestConsentUuid($setup->getConsentUuid());

        // Assert
        $this->expectException(AgenticCommerceOrderAttributionException::class);

        // Act
        $this->tester->getFactory()->createOrderAttributionWriter()->writeOrderAttribution($saveOrderTransfer);
    }
}
