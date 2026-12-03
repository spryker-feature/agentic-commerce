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
use Generated\Shared\Transfer\CompanyUserTransfer;
use Generated\Shared\Transfer\CustomerTransfer;
use Generated\Shared\Transfer\QuoteTransfer;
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
 * @group ConsentOwnerOrderPlacementRuleTest
 * Add your own group annotations below this line
 */
class ConsentOwnerOrderPlacementRuleTest extends Unit
{
    protected const string CUSTOMER_REFERENCE = 'DE--owner';

    protected const string OTHER_CUSTOMER_REFERENCE = 'DE--other';

    protected const string COMPANY_USER_UUID = 'company-user-uuid';

    protected const string OTHER_COMPANY_USER_UUID = 'other-company-user-uuid';

    protected AgenticCommerceBusinessTester $tester;

    public function testGivenTheCompanyUserOfTheConsentCheckingOutWhenCheckingThenNoCheckIsFound(): void
    {
        // Arrange
        $checkRequestTransfer = $this->createCheckRequest(static::CUSTOMER_REFERENCE, static::COMPANY_USER_UUID);

        // Act
        $checkTransfer = $this->tester->getFactory()->createConsentOwnerOrderPlacementRule()->findOrderPlacementCheck($checkRequestTransfer, $this->createCompanyUserConsent(), []);

        // Assert
        $this->assertNull($checkTransfer);
    }

    public function testGivenAnotherCompanyUserOfTheSameCustomerCheckingOutWhenCheckingThenItIsRefusedAsConsentMismatch(): void
    {
        // Arrange
        $checkRequestTransfer = $this->createCheckRequest(static::CUSTOMER_REFERENCE, static::OTHER_COMPANY_USER_UUID);

        // Act
        $checkTransfer = $this->tester->getFactory()->createConsentOwnerOrderPlacementRule()->findOrderPlacementCheck($checkRequestTransfer, $this->createCompanyUserConsent(), []);

        // Assert
        $this->assertSame(AgenticCommerceConfig::RESULT_REFUSED, $checkTransfer->getResult());
        $this->assertSame(AgenticCommerceConfig::REASON_CONSENT_MISMATCH, $checkTransfer->getReason());
    }

    public function testGivenAnotherCustomerCheckingOutWhenCheckingThenItIsRefusedAsConsentMismatch(): void
    {
        // Arrange
        $checkRequestTransfer = $this->createCheckRequest(static::OTHER_CUSTOMER_REFERENCE, static::COMPANY_USER_UUID);

        // Act
        $checkTransfer = $this->tester->getFactory()->createConsentOwnerOrderPlacementRule()->findOrderPlacementCheck($checkRequestTransfer, $this->createCompanyUserConsent(), []);

        // Assert
        $this->assertSame(AgenticCommerceConfig::RESULT_REFUSED, $checkTransfer->getResult());
        $this->assertSame(AgenticCommerceConfig::REASON_CONSENT_MISMATCH, $checkTransfer->getReason());
    }

    protected function createCompanyUserConsent(): AgenticCommerceConsentTransfer
    {
        return (new AgenticCommerceConsentTransfer())
            ->setCustomerReference(static::CUSTOMER_REFERENCE)
            ->setPrincipalType(AgenticCommerceConfig::PRINCIPAL_TYPE_COMPANY_USER)
            ->setPrincipalReference(static::COMPANY_USER_UUID);
    }

    protected function createCheckRequest(string $customerReference, string $companyUserUuid): AgenticCommerceOrderPlacementCheckRequestTransfer
    {
        $customerTransfer = (new CustomerTransfer())
            ->setCustomerReference($customerReference)
            ->setCompanyUserTransfer((new CompanyUserTransfer())->setUuid($companyUserUuid));

        return (new AgenticCommerceOrderPlacementCheckRequestTransfer())
            ->setQuote((new QuoteTransfer())->setCustomer($customerTransfer));
    }
}
