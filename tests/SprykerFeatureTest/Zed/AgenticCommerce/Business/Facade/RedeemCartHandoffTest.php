<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeatureTest\Zed\AgenticCommerce\Business\Facade;

use Codeception\Test\Unit;
use Generated\Shared\Transfer\AgenticCommerceConsentTransfer;
use Generated\Shared\Transfer\QuoteTransfer;
use SprykerFeature\Shared\AgenticCommerce\AgenticCommerceConfig;
use SprykerFeatureTest\Shared\AgenticCommerce\Helper\AgenticCommerceHelper;
use SprykerFeatureTest\Zed\AgenticCommerce\AgenticCommerceBusinessTester;

/**
 * Auto-generated group annotations
 *
 * @group SprykerFeatureTest
 * @group Zed
 * @group AgenticCommerce
 * @group Business
 * @group Facade
 * @group RedeemCartHandoffTest
 * Add your own group annotations below this line
 */
class RedeemCartHandoffTest extends Unit
{
    protected const string OTHER_COMPANY_USER_UUID = 'other-company-user-uuid';

    protected const string INVALID_TOKEN = 'a-token-that-was-never-issued';

    protected AgenticCommerceBusinessTester $tester;

    public function testGivenAnOpenHandoffWhenTheConsentCustomerRedeemsItThenTheCartIsReturned(): void
    {
        // Arrange
        $customerTransfer = $this->tester->haveAgenticCommerceCustomer();
        $consentTransfer = $this->tester->haveConsentGrantingCartWrite($customerTransfer);
        $quoteTransfer = $this->tester->havePersistentCartOfCustomer($customerTransfer);
        $token = $this->createHandoffToken($consentTransfer, $quoteTransfer);

        // Act
        $redeemResponseTransfer = $this->tester->getFacade()->redeemAgenticCommerceCartHandoff(
            $this->tester->createCartHandoffRedeemRequest($token, $customerTransfer->getCustomerReferenceOrFail()),
        );

        // Assert
        $this->assertTrue($redeemResponseTransfer->getIsValid());
        $this->assertSame($quoteTransfer->getUuidOrFail(), $redeemResponseTransfer->getQuoteOrFail()->getUuid());
    }

    public function testGivenARedeemedHandoffWhenRedeemingItAgainThenItIsInvalid(): void
    {
        // Arrange
        $customerTransfer = $this->tester->haveAgenticCommerceCustomer();
        $consentTransfer = $this->tester->haveConsentGrantingCartWrite($customerTransfer);
        $token = $this->createHandoffToken($consentTransfer, $this->tester->havePersistentCartOfCustomer($customerTransfer));
        $redeemRequestTransfer = $this->tester->createCartHandoffRedeemRequest($token, $customerTransfer->getCustomerReferenceOrFail());
        $this->tester->getFacade()->redeemAgenticCommerceCartHandoff($redeemRequestTransfer);

        // Act
        $redeemResponseTransfer = $this->tester->getFacade()->redeemAgenticCommerceCartHandoff($redeemRequestTransfer);

        // Assert
        $this->assertFalse($redeemResponseTransfer->getIsValid());
        $this->assertNull($redeemResponseTransfer->getQuote());
    }

    public function testGivenAnExpiredHandoffWhenRedeemingItThenItIsInvalid(): void
    {
        // Arrange
        $customerTransfer = $this->tester->haveAgenticCommerceCustomer();
        $consentTransfer = $this->tester->haveConsentGrantingCartWrite($customerTransfer);
        $token = $this->createHandoffToken($consentTransfer, $this->tester->havePersistentCartOfCustomer($customerTransfer));
        $this->tester->expireCartHandoff($token);

        // Act
        $redeemResponseTransfer = $this->tester->getFacade()->redeemAgenticCommerceCartHandoff(
            $this->tester->createCartHandoffRedeemRequest($token, $customerTransfer->getCustomerReferenceOrFail()),
        );

        // Assert
        $this->assertFalse($redeemResponseTransfer->getIsValid());
    }

    public function testGivenAnUnknownTokenWhenRedeemingItThenItIsInvalid(): void
    {
        // Arrange
        $customerTransfer = $this->tester->haveAgenticCommerceCustomer();

        // Act
        $redeemResponseTransfer = $this->tester->getFacade()->redeemAgenticCommerceCartHandoff(
            $this->tester->createCartHandoffRedeemRequest(static::INVALID_TOKEN, $customerTransfer->getCustomerReferenceOrFail()),
        );

        // Assert
        $this->assertFalse($redeemResponseTransfer->getIsValid());
    }

    public function testGivenAnotherCustomerWhenRedeemingTheHandoffThenItIsInvalidAndStaysOpenForTheOwner(): void
    {
        // Arrange
        $customerTransfer = $this->tester->haveAgenticCommerceCustomer();
        $consentTransfer = $this->tester->haveConsentGrantingCartWrite($customerTransfer);
        $token = $this->createHandoffToken($consentTransfer, $this->tester->havePersistentCartOfCustomer($customerTransfer));
        $otherCustomerTransfer = $this->tester->haveAgenticCommerceCustomer();

        // Act
        $otherResponseTransfer = $this->tester->getFacade()->redeemAgenticCommerceCartHandoff(
            $this->tester->createCartHandoffRedeemRequest($token, $otherCustomerTransfer->getCustomerReferenceOrFail()),
        );
        $ownerResponseTransfer = $this->tester->getFacade()->redeemAgenticCommerceCartHandoff(
            $this->tester->createCartHandoffRedeemRequest($token, $customerTransfer->getCustomerReferenceOrFail()),
        );

        // Assert
        $this->assertFalse($otherResponseTransfer->getIsValid());
        $this->assertTrue($ownerResponseTransfer->getIsValid());
    }

    public function testGivenAnotherStoreWhenRedeemingTheHandoffThenItIsInvalid(): void
    {
        // Arrange
        $customerTransfer = $this->tester->haveAgenticCommerceCustomer();
        $consentTransfer = $this->tester->haveConsentGrantingCartWrite($customerTransfer);
        $token = $this->createHandoffToken($consentTransfer, $this->tester->havePersistentCartOfCustomer($customerTransfer));

        // Act
        $redeemResponseTransfer = $this->tester->getFacade()->redeemAgenticCommerceCartHandoff(
            $this->tester->createCartHandoffRedeemRequest($token, $customerTransfer->getCustomerReferenceOrFail(), storeName: AgenticCommerceHelper::OTHER_STORE_NAME),
        );

        // Assert
        $this->assertFalse($redeemResponseTransfer->getIsValid());
    }

    public function testGivenACompanyUserPrincipalWhenAnotherCompanyUserOfTheSameCustomerRedeemsThenItIsInvalid(): void
    {
        // Arrange
        $customerTransfer = $this->tester->haveAgenticCommerceCustomer();
        $consentTransfer = $this->tester->haveConsentGrantingCartWrite($customerTransfer, [
            'principalType' => AgenticCommerceConfig::PRINCIPAL_TYPE_COMPANY_USER,
            'principalReference' => 'company-user-uuid',
        ]);
        $token = $this->createHandoffToken($consentTransfer, $this->tester->havePersistentCartOfCustomer($customerTransfer));

        // Act
        $otherCompanyUserResponseTransfer = $this->tester->getFacade()->redeemAgenticCommerceCartHandoff(
            $this->tester->createCartHandoffRedeemRequest($token, $customerTransfer->getCustomerReferenceOrFail(), static::OTHER_COMPANY_USER_UUID),
        );
        $withoutCompanyUserResponseTransfer = $this->tester->getFacade()->redeemAgenticCommerceCartHandoff(
            $this->tester->createCartHandoffRedeemRequest($token, $customerTransfer->getCustomerReferenceOrFail()),
        );
        $principalResponseTransfer = $this->tester->getFacade()->redeemAgenticCommerceCartHandoff(
            $this->tester->createCartHandoffRedeemRequest($token, $customerTransfer->getCustomerReferenceOrFail(), 'company-user-uuid'),
        );

        // Assert
        $this->assertFalse($otherCompanyUserResponseTransfer->getIsValid());
        $this->assertFalse($withoutCompanyUserResponseTransfer->getIsValid());
        $this->assertTrue($principalResponseTransfer->getIsValid());
    }

    public function testGivenAHandoffWhenItsConsentWasRevokedThenItIsInvalidEvenWithoutThePostRevokePlugin(): void
    {
        // Arrange
        $this->tester->setPostRevokePlugins([]);
        $customerTransfer = $this->tester->haveAgenticCommerceCustomer();
        $consentTransfer = $this->tester->haveConsentGrantingCartWrite($customerTransfer);
        $token = $this->createHandoffToken($consentTransfer, $this->tester->havePersistentCartOfCustomer($customerTransfer));
        $this->tester->revokeBy(AgenticCommerceConfig::CONSENT_REVOKED_BY_CUSTOMER, $consentTransfer);

        // Act
        $redeemResponseTransfer = $this->tester->getFacade()->redeemAgenticCommerceCartHandoff(
            $this->tester->createCartHandoffRedeemRequest($token, $customerTransfer->getCustomerReferenceOrFail()),
        );

        // Assert
        $this->assertFalse($redeemResponseTransfer->getIsValid());
    }

    public function testGivenAHandoffWhenItsConsentWasNarrowedAwayFromCartWriteThenItIsInvalid(): void
    {
        // Arrange
        $customerTransfer = $this->tester->haveAgenticCommerceCustomer();
        $consentTransfer = $this->tester->haveConsentGrantingCartWrite($customerTransfer);
        $token = $this->createHandoffToken($consentTransfer, $this->tester->havePersistentCartOfCustomer($customerTransfer));
        $this->tester->narrowConsentScopes($consentTransfer, [AgenticCommerceConfig::SCOPE_CART_READ]);

        // Act
        $redeemResponseTransfer = $this->tester->getFacade()->redeemAgenticCommerceCartHandoff(
            $this->tester->createCartHandoffRedeemRequest($token, $customerTransfer->getCustomerReferenceOrFail()),
        );

        // Assert
        $this->assertFalse($redeemResponseTransfer->getIsValid());
    }

    protected function createHandoffToken(
        AgenticCommerceConsentTransfer $consentTransfer,
        QuoteTransfer $quoteTransfer
    ): string {
        return $this->tester->getFacade()
            ->createAgenticCommerceCartHandoff($this->tester->createCartHandoffRequest($consentTransfer, $quoteTransfer))
            ->getTokenOrFail();
    }
}
