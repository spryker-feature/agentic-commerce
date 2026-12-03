<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeatureTest\Zed\AgenticCommerce\Business\Facade;

use Codeception\Test\Unit;
use DateTimeImmutable;
use Generated\Shared\Transfer\AgenticCommerceConsentTransfer;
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
 * @group CreateCartHandoffTest
 * Add your own group annotations below this line
 */
class CreateCartHandoffTest extends Unit
{
    protected const int LIFETIME_IN_SECONDS = 900;

    protected const int LIFETIME_TOLERANCE_IN_SECONDS = 5;

    protected const int TOKEN_BYTE_COUNT = 32;

    protected const int HASH_LENGTH = 64;

    protected const string ENCODED_TOKEN_PATTERN = '/^[A-Za-z0-9_-]{43}$/';

    protected AgenticCommerceBusinessTester $tester;

    public function testGivenACartOfTheConsentCustomerWhenCreatingAHandoffThenTheResponseHasAnUrlSafeTokenThatExpiresInFifteenMinutes(): void
    {
        // Arrange
        $customerTransfer = $this->tester->haveAgenticCommerceCustomer();
        $consentTransfer = $this->tester->haveConsentGrantingCartWrite($customerTransfer);
        $quoteTransfer = $this->tester->havePersistentCartOfCustomer($customerTransfer);
        $requestedAt = new DateTimeImmutable();

        // Act
        $responseTransfer = $this->tester->getFacade()->createAgenticCommerceCartHandoff(
            $this->tester->createCartHandoffRequest($consentTransfer, $quoteTransfer),
        );

        // Assert
        $this->assertCount(0, $responseTransfer->getErrors());
        $this->assertMatchesRegularExpression(static::ENCODED_TOKEN_PATTERN, $responseTransfer->getTokenOrFail());
        $this->assertSame(static::TOKEN_BYTE_COUNT, strlen(base64_decode(strtr($responseTransfer->getTokenOrFail(), '-_', '+/'), true)));
        $secondsUntilExpiry = (new DateTimeImmutable($responseTransfer->getExpiresAtOrFail()))->getTimestamp() - $requestedAt->getTimestamp();
        $this->assertGreaterThanOrEqual(static::LIFETIME_IN_SECONDS - static::LIFETIME_TOLERANCE_IN_SECONDS, $secondsUntilExpiry);
        $this->assertLessThanOrEqual(static::LIFETIME_IN_SECONDS + static::LIFETIME_TOLERANCE_IN_SECONDS, $secondsUntilExpiry);
    }

    public function testGivenAHandoffWhenItWasCreatedThenOnlyTheHashOfTheTokenIsStored(): void
    {
        // Arrange
        $customerTransfer = $this->tester->haveAgenticCommerceCustomer();
        $consentTransfer = $this->tester->haveConsentGrantingCartWrite($customerTransfer);
        $quoteTransfer = $this->tester->havePersistentCartOfCustomer($customerTransfer);

        // Act
        $responseTransfer = $this->tester->getFacade()->createAgenticCommerceCartHandoff(
            $this->tester->createCartHandoffRequest($consentTransfer, $quoteTransfer),
        );

        // Assert
        $storedTokenHashes = $this->tester->findStoredCartHandoffTokenHashes($consentTransfer->getUuidOrFail());
        $this->assertSame([$this->tester->hashCartHandoffToken($responseTransfer->getTokenOrFail())], $storedTokenHashes);
        $this->assertSame(static::HASH_LENGTH, strlen($storedTokenHashes[0]));
        $this->assertNotSame($responseTransfer->getTokenOrFail(), $storedTokenHashes[0]);
    }

    public function testGivenTwoHandoffsForTheSameCartWhenCreatingThemThenTheTokensDiffer(): void
    {
        // Arrange
        $customerTransfer = $this->tester->haveAgenticCommerceCustomer();
        $consentTransfer = $this->tester->haveConsentGrantingCartWrite($customerTransfer);
        $requestTransfer = $this->tester->createCartHandoffRequest($consentTransfer, $this->tester->havePersistentCartOfCustomer($customerTransfer));

        // Act
        $firstResponseTransfer = $this->tester->getFacade()->createAgenticCommerceCartHandoff($requestTransfer);
        $secondResponseTransfer = $this->tester->getFacade()->createAgenticCommerceCartHandoff($requestTransfer);

        // Assert
        $this->assertNotSame($firstResponseTransfer->getTokenOrFail(), $secondResponseTransfer->getTokenOrFail());
    }

    public function testGivenACartOfAnotherCustomerWhenCreatingAHandoffThenTheResponseHasAnErrorAndNoToken(): void
    {
        // Arrange
        $consentTransfer = $this->tester->haveConsentGrantingCartWrite($this->tester->haveAgenticCommerceCustomer());
        $foreignQuoteTransfer = $this->tester->havePersistentCartOfCustomer($this->tester->haveAgenticCommerceCustomer());

        // Act
        $responseTransfer = $this->tester->getFacade()->createAgenticCommerceCartHandoff(
            $this->tester->createCartHandoffRequest($consentTransfer, $foreignQuoteTransfer),
        );

        // Assert
        $this->assertCount(1, $responseTransfer->getErrors());
        $this->assertNull($responseTransfer->getToken());
        $this->assertSame([], $this->tester->findStoredCartHandoffTokenHashes($consentTransfer->getUuidOrFail()));
    }

    public function testGivenAnUnknownCartWhenCreatingAHandoffThenTheResponseHasAnErrorAndNoToken(): void
    {
        // Arrange
        $consentTransfer = $this->tester->haveConsentGrantingCartWrite($this->tester->haveAgenticCommerceCustomer());
        $quoteTransfer = $this->tester->havePersistentCartOfCustomer($this->tester->haveAgenticCommerceCustomer())->setUuid('unknown-cart-uuid');

        // Act
        $responseTransfer = $this->tester->getFacade()->createAgenticCommerceCartHandoff(
            $this->tester->createCartHandoffRequest($consentTransfer, $quoteTransfer),
        );

        // Assert
        $this->assertCount(1, $responseTransfer->getErrors());
        $this->assertNull($responseTransfer->getToken());
    }

    public function testGivenACartInAnotherStoreThanTheConsentWhenCreatingAHandoffThenTheResponseHasAnErrorAndNoToken(): void
    {
        // Arrange
        $customerTransfer = $this->tester->haveAgenticCommerceCustomer();
        $consentTransfer = $this->tester->haveConsentGrantingCartWrite($customerTransfer, ['storeName' => AgenticCommerceHelper::OTHER_STORE_NAME]);
        $quoteTransfer = $this->tester->havePersistentCartOfCustomer($customerTransfer);

        // Act
        $responseTransfer = $this->tester->getFacade()->createAgenticCommerceCartHandoff(
            $this->tester->createCartHandoffRequest($consentTransfer, $quoteTransfer),
        );

        // Assert
        $this->assertCount(1, $responseTransfer->getErrors());
        $this->assertNull($responseTransfer->getToken());
    }

    public function testGivenARevokedConsentWhenCreatingAHandoffThenTheResponseHasAnErrorAndNoToken(): void
    {
        // Arrange
        $customerTransfer = $this->tester->haveAgenticCommerceCustomer();
        $consentTransfer = $this->tester->haveConsentGrantingCartWrite($customerTransfer, ['status' => AgenticCommerceConfig::CONSENT_STATUS_REVOKED]);
        $quoteTransfer = $this->tester->havePersistentCartOfCustomer($customerTransfer);

        // Act
        $responseTransfer = $this->tester->getFacade()->createAgenticCommerceCartHandoff(
            $this->tester->createCartHandoffRequest($consentTransfer, $quoteTransfer),
        );

        // Assert
        $this->assertCount(1, $responseTransfer->getErrors());
        $this->assertNull($responseTransfer->getToken());
    }

    public function testGivenAConsentWithoutCartWriteWhenCreatingAHandoffThenTheResponseHasAnErrorAndNoToken(): void
    {
        // Arrange
        $customerTransfer = $this->tester->haveAgenticCommerceCustomer();
        $consentTransfer = $this->tester->haveConsentGrantingCartWrite($customerTransfer, [
            AgenticCommerceConsentTransfer::GRANTED_SCOPES => [AgenticCommerceConfig::SCOPE_CART_READ],
        ]);
        $quoteTransfer = $this->tester->havePersistentCartOfCustomer($customerTransfer);

        // Act
        $responseTransfer = $this->tester->getFacade()->createAgenticCommerceCartHandoff(
            $this->tester->createCartHandoffRequest($consentTransfer, $quoteTransfer),
        );

        // Assert
        $this->assertCount(1, $responseTransfer->getErrors());
        $this->assertNull($responseTransfer->getToken());
    }
}
