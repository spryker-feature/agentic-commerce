<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeatureTest\Glue\AgenticCommerce\StorefrontApi\Integration;

use SprykerFeature\Shared\AgenticCommerce\AgenticCommerceConfig;
use SprykerFeatureTest\Glue\AgenticCommerce\StorefrontApi\AgenticCommerceApiIntegrationTester;
use SprykerFeatureTest\Glue\AgenticCommerce\StorefrontApi\Helper\DelegatedAccessFlowHelper;
use SprykerTest\ApiPlatform\Test\StorefrontApiTestCase;
use Symfony\Component\HttpFoundation\Response;

/**
 * Auto-generated group annotations
 *
 * @group SprykerFeatureTest
 * @group Glue
 * @group AgenticCommerce
 * @group StorefrontApi
 * @group Integration
 * @group AgenticCommerceDelegatedAccessFlowTest
 * Add your own group annotations below this line
 */
class AgenticCommerceDelegatedAccessFlowTest extends StorefrontApiTestCase
{
    protected AgenticCommerceApiIntegrationTester $tester;

    /**
     * @dataProvider principalTypeDataProvider
     */
    public function testGivenAnAuthorizedConsentOfEitherPrincipalTypeWhenTheClientCallsRefreshesAndRevokesThenThePrincipalResourceAnswers200Then200Then401(
        string $principalType
    ): void {
        // Arrange
        ['consent' => $consentTransfer, 'accessToken' => $accessToken, 'refreshToken' => $refreshToken] = $this->tester->runAuthorizationFlow($principalType);

        // Act
        $firstResponse = $this->tester->sendGetWithBearer(DelegatedAccessFlowHelper::PRINCIPAL_PATH, $accessToken);
        $refreshedAccessToken = $this->tester->refreshAccessToken($refreshToken, $consentTransfer->getClientIdentifierOrFail());
        $secondResponse = $this->tester->sendGetWithBearer(DelegatedAccessFlowHelper::PRINCIPAL_PATH, $refreshedAccessToken);
        $this->tester->revokeRefreshToken($this->tester->grabLatestRefreshToken(), $consentTransfer->getClientIdentifierOrFail());
        $thirdResponse = $this->tester->sendGetWithBearer(DelegatedAccessFlowHelper::PRINCIPAL_PATH, $refreshedAccessToken);

        // Assert
        $this->assertSame(Response::HTTP_OK, $firstResponse->getStatusCode());
        $this->assertSame($consentTransfer->getPrincipalType(), $this->tester->decodeJson($firstResponse)['data']['attributes']['principalType']);
        $this->assertSame(Response::HTTP_OK, $secondResponse->getStatusCode());
        $this->assertSame(Response::HTTP_UNAUTHORIZED, $thirdResponse->getStatusCode());
    }

    /**
     * @return array<string, list<string>>
     */
    public static function principalTypeDataProvider(): array
    {
        return [
            'B2C customer' => [AgenticCommerceConfig::PRINCIPAL_TYPE_CUSTOMER],
            'B2B company user' => [AgenticCommerceConfig::PRINCIPAL_TYPE_COMPANY_USER],
        ];
    }

    /**
     * Delegated refresh tokens are not stored in `spy_oauth_refresh_token`, so revoking every storefront refresh token
     * of the customer does not reach them.
     */
    public function testGivenADelegatedConsentAndAStorefrontRefreshTokenOfTheSameCustomerWhenTheStorefrontRevokesAllRefreshTokensOfTheCustomerThenOnlyTheStorefrontRefreshTokenIsRevokedAndTheDelegatedRefreshTokenStillIssuesAnAccessToken(): void
    {
        // Arrange
        ['consent' => $consentTransfer, 'refreshToken' => $refreshToken, 'customer' => $customerTransfer] = $this->tester->runAuthorizationFlow(AgenticCommerceConfig::PRINCIPAL_TYPE_CUSTOMER);
        $storefrontRefreshToken = $this->tester->getStorefrontRefreshToken($customerTransfer);

        // Act
        $this->tester->revokeAllStorefrontRefreshTokensOf($consentTransfer->getCustomerReferenceOrFail());
        $storefrontRefreshResponseTransfer = $this->tester->requestStorefrontRefreshGrant($storefrontRefreshToken);
        $response = $this->tester->requestRefreshGrant($refreshToken, $consentTransfer->getClientIdentifierOrFail());

        // Assert
        $this->assertFalse($storefrontRefreshResponseTransfer->getIsValid());
        $this->assertSame(Response::HTTP_OK, $response->getStatusCode());
        $this->assertNotEmpty($this->tester->decodeJson($response)[DelegatedAccessFlowHelper::RESPONSE_KEY_ACCESS_TOKEN] ?? null);
        $this->assertSame(AgenticCommerceConfig::CONSENT_STATUS_ACTIVE, $this->tester->findConsentStatus($consentTransfer->getUuidOrFail()));
    }
}
