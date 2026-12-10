<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeatureTest\Glue\AgenticCommerce\StorefrontApi\Integration;

use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Psr7\Request as Psr7Request;
use GuzzleHttp\Psr7\Response as Psr7Response;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation;
use Spryker\Shared\ZedRequest\Client\Exception\InvalidZedResponseException;
use Spryker\Shared\ZedRequest\Client\Exception\RequestException;
use SprykerFeature\Glue\AgenticCommerce\Exception\ZedCallFailedException;
use SprykerFeature\Shared\AgenticCommerce\AgenticCommerceConfig;
use SprykerFeature\Shared\AgenticCommerce\AgenticCommerceConstants;
use SprykerFeatureTest\Glue\AgenticCommerce\StorefrontApi\AgenticCommerceApiIntegrationTester;
use SprykerFeatureTest\Glue\AgenticCommerce\StorefrontApi\Helper\DelegatedAccessFlowHelper;
use SprykerTest\ApiPlatform\Test\StorefrontApiTestCase;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Auto-generated group annotations
 *
 * @group SprykerFeatureTest
 * @group Glue
 * @group AgenticCommerce
 * @group StorefrontApi
 * @group Integration
 * @group AgenticCommerceTokenEndpointTest
 * Add your own group annotations below this line
 */
class AgenticCommerceTokenEndpointTest extends StorefrontApiTestCase
{
    protected const string ERROR_INVALID_GRANT = 'invalid_grant';

    protected const string WRONG_CODE_VERIFIER = 'Zx4i0vOGgjdZyVlqgOBrd1CI8qMg3EvgQqm6Rdlsv5w';

    protected const string UNKNOWN_CLIENT_ID = 'unknown-delegated-access-client';

    protected const string ANY_REFRESH_TOKEN = 'any-refresh-token';

    protected const string MEDIA_TYPE_JSON = 'application/json';

    protected const string ZED_GATEWAY_URL = 'http://backend-gateway.eu.spryker.local/oauth/gateway/process-access-token-request';

    protected const string ZED_FAILURE_REASON = 'Unexpected status code';

    protected const string ZED_CONNECTION_FAILURE_REASON = 'Connection refused';

    protected const string ZED_RESPONSE_BODY_WITH_TOKEN = '{"access_token":"leaked-access-token"}';

    protected const array TOKEN_RESPONSE_KEYS = ['access_token', 'token_type', 'expires_in', 'refresh_token', 'scope'];

    protected AgenticCommerceApiIntegrationTester $tester;

    #[CoversApiOperation('POST', '/oauth/token')]
    public function testGivenAFreshAuthorizationCodeAndItsCodeVerifierWhenRedeemingItThenTheTokenResponseCarriesTheTokenResponseFields(): void
    {
        // Arrange
        ['consent' => $consentTransfer, 'authorizationCode' => $authorizationCode] = $this->tester->haveAuthorizationCode(AgenticCommerceConfig::PRINCIPAL_TYPE_CUSTOMER);

        // Act
        $response = $this->tester->redeemAuthorizationCode($consentTransfer, $authorizationCode);

        // Assert
        $this->assertSame(Response::HTTP_OK, $response->getStatusCode());
        $tokenResponse = $this->tester->decodeJson($response);
        foreach (static::TOKEN_RESPONSE_KEYS as $tokenResponseKey) {
            $this->assertNotEmpty($tokenResponse[$tokenResponseKey] ?? null, $tokenResponseKey);
        }
        $this->assertSame('Bearer', $tokenResponse['token_type']);
        $this->assertSame(DelegatedAccessFlowHelper::SCOPE, $tokenResponse['scope']);
    }

    #[CoversApiOperation('POST', '/oauth/token')]
    public function testGivenTheCurrentRefreshTokenOfAnActiveConsentWhenRefreshingThenANewRefreshTokenIsIssuedWhoseIdentifierStartsWithTheConsent(): void
    {
        // Arrange
        ['consent' => $consentTransfer, 'refreshToken' => $refreshToken] = $this->tester->runAuthorizationFlow(AgenticCommerceConfig::PRINCIPAL_TYPE_CUSTOMER);

        // Act
        $response = $this->tester->requestRefreshGrant($refreshToken, $consentTransfer->getClientIdentifierOrFail());

        // Assert
        $this->assertSame(Response::HTTP_OK, $response->getStatusCode());
        $newRefreshToken = $this->tester->decodeJson($response)[DelegatedAccessFlowHelper::RESPONSE_KEY_REFRESH_TOKEN];
        $this->assertNotSame($refreshToken, $newRefreshToken);
        $this->assertStringStartsWith(
            $consentTransfer->getUuidOrFail() . AgenticCommerceConfig::REFRESH_TOKEN_IDENTIFIER_SEPARATOR,
            $this->tester->decryptRefreshTokenIdentifier($newRefreshToken),
        );
    }

    #[CoversApiOperation('POST', '/oauth/token', status: Response::HTTP_BAD_REQUEST)]
    public function testGivenAWrongCodeVerifierWhenRedeemingTheCodeThenItAnswersInvalidGrantAndTheConsentStaysActive(): void
    {
        // Arrange
        ['consent' => $consentTransfer, 'authorizationCode' => $authorizationCode] = $this->tester->haveAuthorizationCode(AgenticCommerceConfig::PRINCIPAL_TYPE_CUSTOMER);

        // Act
        $response = $this->tester->redeemAuthorizationCode($consentTransfer, $authorizationCode, [
            DelegatedAccessFlowHelper::PARAMETER_CODE_VERIFIER => static::WRONG_CODE_VERIFIER,
        ]);

        // Assert
        $this->assertSame(Response::HTTP_BAD_REQUEST, $response->getStatusCode());
        $this->assertSame(static::ERROR_INVALID_GRANT, $this->tester->decodeJson($response)['error']);
        $this->assertSame(AgenticCommerceConfig::CONSENT_STATUS_ACTIVE, $this->tester->findConsentStatus($consentTransfer->getUuidOrFail()));
    }

    /**
     * RFC 8707 (Resource Indicators for OAuth 2.0) section 2: a code bound to a resource is redeemed only for that resource.
     */
    #[CoversApiOperation('POST', '/oauth/token', status: Response::HTTP_BAD_REQUEST)]
    public function testGivenNoResourceWhenRedeemingTheCodeThenItAnswersInvalidTarget(): void
    {
        // Arrange
        ['consent' => $consentTransfer, 'authorizationCode' => $authorizationCode] = $this->tester->haveAuthorizationCode(AgenticCommerceConfig::PRINCIPAL_TYPE_CUSTOMER);

        // Act
        $response = $this->tester->redeemAuthorizationCode($consentTransfer, $authorizationCode, [
            DelegatedAccessFlowHelper::PARAMETER_RESOURCE => null,
        ]);

        // Assert
        $this->assertSame(Response::HTTP_BAD_REQUEST, $response->getStatusCode());
        $this->assertSame(AgenticCommerceConfig::ERROR_INVALID_TARGET, $this->tester->decodeJson($response)['error']);
    }

    /**
     * RFC 6749 section 5.2: a client that did not authenticate with the Authorization header gets 400 for invalid_client.
     */
    #[CoversApiOperation('POST', '/oauth/token', status: Response::HTTP_BAD_REQUEST)]
    public function testGivenAnUnknownClientWhenRedeemingACodeThenItAnswersInvalidClient(): void
    {
        // Arrange
        ['consent' => $consentTransfer, 'authorizationCode' => $authorizationCode] = $this->tester->haveAuthorizationCode(AgenticCommerceConfig::PRINCIPAL_TYPE_CUSTOMER);

        // Act
        $response = $this->tester->redeemAuthorizationCode($consentTransfer, $authorizationCode, [
            DelegatedAccessFlowHelper::PARAMETER_CLIENT_ID => static::UNKNOWN_CLIENT_ID,
        ]);

        // Assert
        $this->assertSame(Response::HTTP_BAD_REQUEST, $response->getStatusCode());
        $this->assertSame(AgenticCommerceConfig::ERROR_INVALID_CLIENT, $this->tester->decodeJson($response)['error']);
    }

    /**
     * RFC 6749 section 5.2: a client that authenticated with the Authorization header gets 401 and a challenge of its scheme;
     * the token endpoint supports only public clients.
     */
    #[CoversApiOperation('POST', '/oauth/token', status: Response::HTTP_UNAUTHORIZED)]
    public function testGivenAClientSecretInTheAuthorizationHeaderWhenRedeemingACodeThenItAnswers401InvalidClientWithABasicChallenge(): void
    {
        // Arrange
        ['consent' => $consentTransfer, 'authorizationCode' => $authorizationCode] = $this->tester->haveAuthorizationCode(AgenticCommerceConfig::PRINCIPAL_TYPE_CUSTOMER);

        // Act
        $response = $this->tester->redeemAuthorizationCode($consentTransfer, $authorizationCode, [], [
            'Authorization' => 'Basic ' . base64_encode($consentTransfer->getClientIdentifierOrFail() . ':secret'),
        ]);

        // Assert
        $this->assertSame(Response::HTTP_UNAUTHORIZED, $response->getStatusCode());
        $this->assertSame(AgenticCommerceConfig::ERROR_INVALID_CLIENT, $this->tester->decodeJson($response)['error']);
        $this->assertSame('Basic', $response->headers->get('WWW-Authenticate'));
    }

    #[CoversApiOperation('POST', '/oauth/revoke')]
    public function testGivenTheCurrentRefreshTokenWhenRevokingItThenTheResponseIs200AndTheAccessTokenAcceptedBeforeIsRejected(): void
    {
        // Arrange
        ['consent' => $consentTransfer, 'accessToken' => $accessToken, 'refreshToken' => $refreshToken] = $this->tester->runAuthorizationFlow(AgenticCommerceConfig::PRINCIPAL_TYPE_CUSTOMER);

        // Act
        $principalResponseBeforeRevocation = $this->tester->sendGetWithBearer(DelegatedAccessFlowHelper::PRINCIPAL_PATH, $accessToken);
        $revocationResponse = $this->tester->revokeRefreshToken($refreshToken, $consentTransfer->getClientIdentifierOrFail());
        $principalResponse = $this->tester->sendGetWithBearer(DelegatedAccessFlowHelper::PRINCIPAL_PATH, $accessToken);

        // Assert
        $this->assertSame(Response::HTTP_OK, $principalResponseBeforeRevocation->getStatusCode());
        $this->assertSame(Response::HTTP_OK, $revocationResponse->getStatusCode());
        $this->assertSame(Response::HTTP_UNAUTHORIZED, $principalResponse->getStatusCode());
    }

    #[CoversApiOperation('POST', '/oauth/revoke', status: Response::HTTP_BAD_REQUEST)]
    public function testGivenTheCurrentRefreshTokenInAJsonBodyWhenRevokingThenItAnswersInvalidRequestAndTheConsentStaysActive(): void
    {
        // Arrange
        ['consent' => $consentTransfer, 'refreshToken' => $refreshToken] = $this->tester->runAuthorizationFlow(AgenticCommerceConfig::PRINCIPAL_TYPE_CUSTOMER);

        // Act
        $response = $this->tester->handleApiRequest(
            'POST',
            '/oauth/revoke',
            json_encode(['token' => $refreshToken, 'client_id' => $consentTransfer->getClientIdentifierOrFail()], JSON_THROW_ON_ERROR),
            ['Content-Type' => static::MEDIA_TYPE_JSON, 'Accept' => static::MEDIA_TYPE_JSON],
        );

        // Assert
        $this->assertSame(Response::HTTP_BAD_REQUEST, $response->getStatusCode());
        $this->assertSame(AgenticCommerceConfig::ERROR_INVALID_REQUEST, json_decode((string)$response->getContent(), true, flags: JSON_THROW_ON_ERROR)['error']);
        $this->assertSame(AgenticCommerceConfig::CONSENT_STATUS_ACTIVE, $this->tester->findConsentStatus($consentTransfer->getUuidOrFail()));
    }

    #[CoversApiOperation('POST', '/oauth/token', status: Response::HTTP_NOT_FOUND)]
    public function testGivenAnIssuerWithoutAPublicKeyWhenRedeemingACodeThenItAnswersNotFoundWhileTheConfiguredEndpointIssuesTokens(): void
    {
        // Arrange
        ['consent' => $consentTransfer, 'authorizationCode' => $authorizationCode] = $this->tester->haveAuthorizationCode(AgenticCommerceConfig::PRINCIPAL_TYPE_CUSTOMER);
        $configuredResponse = $this->tester->redeemAuthorizationCode($consentTransfer, $authorizationCode);
        $this->tester->setConfig(AgenticCommerceConstants::PUBLIC_KEY, '');

        // Act
        $response = $this->tester->redeemAuthorizationCode($consentTransfer, $authorizationCode);

        // Assert
        $this->assertSame(Response::HTTP_OK, $configuredResponse->getStatusCode());
        $this->assertSame(Response::HTTP_NOT_FOUND, $response->getStatusCode());
    }

    #[CoversApiOperation('POST', '/oauth/revoke', status: Response::HTTP_NOT_FOUND)]
    public function testGivenAnIssuerWithoutAPublicKeyWhenRevokingThenItAnswersNotFoundAndTheConsentStaysActive(): void
    {
        // Arrange
        ['consent' => $consentTransfer, 'refreshToken' => $refreshToken] = $this->tester->runAuthorizationFlow(AgenticCommerceConfig::PRINCIPAL_TYPE_CUSTOMER);
        $this->tester->setConfig(AgenticCommerceConstants::PUBLIC_KEY, '');

        // Act
        $response = $this->tester->revokeRefreshToken($refreshToken, $consentTransfer->getClientIdentifierOrFail());

        // Assert
        $this->assertSame(Response::HTTP_NOT_FOUND, $response->getStatusCode());
        $this->assertSame(AgenticCommerceConfig::CONSENT_STATUS_ACTIVE, $this->tester->findConsentStatus($consentTransfer->getUuidOrFail()));
    }

    /**
     * The 500 is not part of the resource contract, so the test declares no operation.
     *
     * @dataProvider zedFailureDataProvider
     */
    public function testGivenABackendGatewayThatFailsEveryTokenRequestWhenPostingToTheTokenEndpointThenItAnswersServerErrorWithNoStoreAndLogsWhatTheClientDidNotLog(
        Throwable $zedFailure,
        bool $isLoggedByTheEndpoint,
    ): void {
        // Arrange
        ['consent' => $consentTransfer, 'authorizationCode' => $authorizationCode] = $this->tester->haveAuthorizationCode(AgenticCommerceConfig::PRINCIPAL_TYPE_CUSTOMER);
        $this->tester->makeTokenRequestsFailWith($zedFailure);
        $this->tester->captureLoggedErrors();

        // Act
        $response = $this->tester->redeemAuthorizationCode($consentTransfer, $authorizationCode);

        // Assert
        $this->assertSame(Response::HTTP_INTERNAL_SERVER_ERROR, $response->getStatusCode());
        $this->assertStringContainsString('no-store', (string)$response->headers->get('Cache-Control'));
        $this->assertSame('no-cache', $response->headers->get('Pragma'));
        $this->assertSame(AgenticCommerceConfig::ERROR_SERVER_ERROR, $this->tester->decodeJson($response)['error'] ?? null);
        $this->assertLoggedWithoutTheZedResponseBody($zedFailure, $isLoggedByTheEndpoint);
    }

    /**
     * RFC 7009 section 2.2.1 has no code for a failed backend call either; the answer matches the token endpoint's.
     *
     * @dataProvider zedFailureDataProvider
     */
    public function testGivenABackendGatewayThatFailsEveryRevokeRequestWhenRevokingThenItAnswersServerErrorAndLogsWhatTheClientDidNotLog(
        Throwable $zedFailure,
        bool $isLoggedByTheEndpoint,
    ): void {
        // Arrange
        $this->tester->makeRevocationRequestsFailWith($zedFailure);
        $this->tester->captureLoggedErrors();

        // Act
        $response = $this->tester->revokeRefreshToken(static::ANY_REFRESH_TOKEN, static::UNKNOWN_CLIENT_ID);

        // Assert
        $this->assertSame(Response::HTTP_INTERNAL_SERVER_ERROR, $response->getStatusCode());
        $this->assertSame(AgenticCommerceConfig::ERROR_SERVER_ERROR, $this->tester->decodeJson($response)['error'] ?? null);
        $this->assertLoggedWithoutTheZedResponseBody($zedFailure, $isLoggedByTheEndpoint);
    }

    /**
     * The ZedRequest client logs the error status it wraps into a `RequestException`; the other failures reach the
     * endpoint unlogged.
     *
     * @return array<string, array{\Throwable, bool}>
     */
    public static function zedFailureDataProvider(): array
    {
        return [
            'the gateway answers an error status' => [new RequestException(static::ZED_FAILURE_REASON), false],
            'the gateway answers no usable body' => [new InvalidZedResponseException(static::ZED_FAILURE_REASON, new Psr7Response(Response::HTTP_BAD_GATEWAY, [], static::ZED_RESPONSE_BODY_WITH_TOKEN), static::ZED_GATEWAY_URL), true],
            'the gateway cannot be reached' => [new ConnectException(static::ZED_CONNECTION_FAILURE_REASON, new Psr7Request('POST', static::ZED_GATEWAY_URL)), true],
        ];
    }

    /**
     * The endpoint logs the failure class and the status, never the Zed response body, which can hold tokens.
     */
    protected function assertLoggedWithoutTheZedResponseBody(Throwable $zedFailure, bool $isLoggedByTheEndpoint): void
    {
        $loggedErrors = $this->tester->grabLoggedErrors();

        if (!$isLoggedByTheEndpoint) {
            $this->assertSame([], $loggedErrors);

            return;
        }

        $this->assertCount(1, $loggedErrors);
        $this->assertInstanceOf(ZedCallFailedException::class, $loggedErrors[0]);
        $this->assertStringStartsWith($zedFailure::class, $loggedErrors[0]->getMessage());
        $this->assertStringNotContainsString('leaked-access-token', $loggedErrors[0]->getMessage());
    }
}
