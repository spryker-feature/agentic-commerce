<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeatureTest\Glue\AgenticCommerce\StorefrontApi\Integration;

use Generated\Shared\Transfer\AgenticCommerceConsentTransfer;
use Lcobucci\JWT\Token\RegisteredClaims;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation;
use SprykerFeature\Shared\AgenticCommerce\AgenticCommerceConfig;
use SprykerFeature\Shared\AgenticCommerce\AgenticCommerceConstants;
use SprykerFeatureTest\Client\AgenticCommerce\Helper\AgenticCommerceClientTokenHelper;
use SprykerFeatureTest\Glue\AgenticCommerce\StorefrontApi\AgenticCommerceApiIntegrationTester;
use SprykerFeatureTest\Shared\AgenticCommerce\Helper\AgenticCommerceHelper;
use SprykerFeatureTest\Zed\AgenticCommerce\Plugin\FakePrincipalResolverPlugin;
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
 * @group AgenticCommerceProtocolEndpointTest
 * Add your own group annotations below this line
 */
class AgenticCommerceProtocolEndpointTest extends StorefrontApiTestCase
{
    protected const string BROWSER_ORIGIN = 'https://inspector.example';

    protected const string ISSUER = AgenticCommerceClientTokenHelper::ISSUER;

    protected const string RESOURCE_URI = AgenticCommerceClientTokenHelper::RESOURCE_URI;

    protected const string RESOURCE_PATH = 'agentic-commerce';

    protected const string YVES_AUTHORIZATION_ENDPOINT = 'http://yves.eu.spryker.local/connect/authorize';

    protected const string TOKEN_ENDPOINT = self::ISSUER . '/oauth/token';

    protected const string REVOCATION_ENDPOINT = self::ISSUER . '/oauth/revoke';

    protected const string PROTECTED_RESOURCE_METADATA_URL = self::ISSUER . '/.well-known/oauth-protected-resource/agentic-commerce';

    protected const string SCOPE = AgenticCommerceHelper::SCOPE;

    protected const string SCOPE_NO_LONGER_GRANTED = AgenticCommerceConfig::SCOPE_CART_WRITE;

    protected const string CLIENT_ID = 'local-test-client';

    protected const string OTHER_STORE_NAME = 'AT';

    protected const string REFRESH_TOKEN_ENCRYPTION_KEY = 'agentic-commerce-refresh-token-test-key';

    protected const string USER_IDENTIFIER_KEY_CUSTOMER_REFERENCE = 'customer_reference';

    protected const string MEDIA_TYPE_JSON = 'application/json';

    protected const string MEDIA_TYPE_FORM = 'application/x-www-form-urlencoded';

    protected const string MEDIA_TYPE_PLAIN_TEXT = 'text/plain';

    protected const array PROTOCOL_HEADERS = ['Accept' => self::MEDIA_TYPE_JSON];

    protected AgenticCommerceApiIntegrationTester $tester;

    protected function _before(): void
    {
        parent::_before();

        $this->tester->configureDelegatedAccessTokenValidation();
        $this->tester->setConfig(AgenticCommerceConstants::AUTHORIZATION_ENDPOINT, static::YVES_AUTHORIZATION_ENDPOINT);
        $this->tester->setConfig(AgenticCommerceConstants::REFRESH_TOKEN_ENCRYPTION_KEY, static::REFRESH_TOKEN_ENCRYPTION_KEY);
        $this->tester->setSupportedScopes([static::SCOPE]);
    }

    #[CoversApiOperation('POST', '/oauth/token', status: Response::HTTP_BAD_REQUEST)]
    public function testGivenTheGrantTypeInTheQueryStringWhenPostingToTheTokenEndpointThenItAnswersInvalidRequest(): void
    {
        // Act
        $response = $this->handleApiFormRequest('POST', '/oauth/token?grant_type=authorization_code', ['client_id' => static::CLIENT_ID], static::PROTOCOL_HEADERS);

        // Assert
        $this->assertSame(Response::HTTP_BAD_REQUEST, $response->getStatusCode());
        $this->assertSame(AgenticCommerceConfig::ERROR_INVALID_REQUEST, $this->decodeJson($response)['error']);
    }

    #[CoversApiOperation('POST', '/oauth/token', status: Response::HTTP_BAD_REQUEST)]
    public function testGivenAnUnsupportedGrantTypeWhenPostingToTheTokenEndpointThenItAnswersUnsupportedGrantType(): void
    {
        // Act
        $response = $this->handleApiFormRequest('POST', '/oauth/token', ['grant_type' => 'password', 'client_id' => static::CLIENT_ID], static::PROTOCOL_HEADERS);

        // Assert
        $this->assertSame(Response::HTTP_BAD_REQUEST, $response->getStatusCode());
        $this->assertSame('unsupported_grant_type', $this->decodeJson($response)['error']);
    }

    #[CoversApiOperation('POST', '/oauth/token', status: Response::HTTP_BAD_REQUEST)]
    public function testGivenNoGrantTypeWhenPostingToTheTokenEndpointThenItAnswersInvalidRequest(): void
    {
        // Act
        $response = $this->handleApiFormRequest('POST', '/oauth/token', ['client_id' => static::CLIENT_ID], static::PROTOCOL_HEADERS);

        // Assert
        $this->assertSame(Response::HTTP_BAD_REQUEST, $response->getStatusCode());
        $this->assertSame(AgenticCommerceConfig::ERROR_INVALID_REQUEST, $this->decodeJson($response)['error']);
    }

    /**
     * The operation declares only a form input format, so the JSON:API request validation leaves the body to the processor, which refuses the foreign media type itself.
     */
    #[CoversApiOperation('POST', '/oauth/token', status: Response::HTTP_BAD_REQUEST)]
    public function testGivenAPlainTextMediaTypeWhenPostingToTheTokenEndpointThenItAnswersInvalidRequest(): void
    {
        // Act
        $response = $this->tester->handleApiRequest('POST', '/oauth/token', null, ['Content-Type' => static::MEDIA_TYPE_PLAIN_TEXT, 'Accept' => static::MEDIA_TYPE_JSON]);

        // Assert
        $this->assertSame(Response::HTTP_BAD_REQUEST, $response->getStatusCode());
        $this->assertSame(AgenticCommerceConfig::ERROR_INVALID_REQUEST, $this->decodeJson($response)['error']);
    }

    /**
     * RFC 6749 section 3.2: a parameter must not be included more than once; the parsed body would keep only the last value.
     * PHP turns a dot or a space in a parameter name into an underscore, so `grant.type` repeats `grant_type`.
     *
     * @dataProvider repeatedParameterBodyDataProvider
     */
    #[CoversApiOperation('POST', '/oauth/token', status: Response::HTTP_BAD_REQUEST)]
    public function testGivenARepeatedParameterWhenPostingToTheTokenEndpointThenItAnswersInvalidRequest(string $body): void
    {
        // Act
        $response = $this->tester->handleApiRequest(
            'POST',
            '/oauth/token',
            $body,
            ['Content-Type' => static::MEDIA_TYPE_FORM, 'Accept' => static::MEDIA_TYPE_JSON],
        );

        // Assert
        $this->assertSame(Response::HTTP_BAD_REQUEST, $response->getStatusCode());
        $this->assertSame(AgenticCommerceConfig::ERROR_INVALID_REQUEST, $this->decodeJson($response)['error']);
        $this->assertStringContainsString('more than once', $this->decodeJson($response)['error_description']);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function repeatedParameterBodyDataProvider(): array
    {
        return [
            'the same name twice' => ['grant_type=authorization_code&client_id=' . static::CLIENT_ID . '&code=first&code=second'],
            'a dot in the name' => ['grant_type=refresh_token&client_id=' . static::CLIENT_ID . '&grant.type=authorization_code'],
            'a space in the name' => ['grant_type=refresh_token&client_id=' . static::CLIENT_ID . '&grant+type=authorization_code'],
        ];
    }

    /**
     * The operation declares only a form input format, so a JSON body reaches the processor, which answers the RFC 6749 error instead of the JSON:API one.
     */
    #[CoversApiOperation('POST', '/oauth/token', status: Response::HTTP_BAD_REQUEST)]
    public function testGivenAJsonBodyWhenPostingToTheTokenEndpointThenItAnswersInvalidRequestWithoutATokenBeingIssued(): void
    {
        // Act
        $response = $this->tester->handleApiRequest(
            'POST',
            '/oauth/token',
            json_encode(['grant_type' => AgenticCommerceConfig::GRANT_TYPE_AUTHORIZATION_CODE, 'client_id' => static::CLIENT_ID], JSON_THROW_ON_ERROR),
            ['Content-Type' => static::MEDIA_TYPE_JSON, 'Accept' => static::MEDIA_TYPE_JSON],
        );

        // Assert
        $this->assertSame(Response::HTTP_BAD_REQUEST, $response->getStatusCode());
        $this->assertSame(AgenticCommerceConfig::ERROR_INVALID_REQUEST, $this->decodeJson($response)['error']);
        $this->assertStringNotContainsString('access_token', (string)$response->getContent());
    }

    #[CoversApiOperation('POST', '/oauth/token', status: Response::HTTP_NOT_FOUND)]
    public function testGivenDelegatedAccessIsNotConfiguredWhenPostingToTheTokenEndpointThenItAnswersNotFound(): void
    {
        // Arrange
        $this->tester->setConfig(AgenticCommerceConstants::ISSUER, '');

        // Act
        $response = $this->handleApiFormRequest('POST', '/oauth/token', ['grant_type' => AgenticCommerceConfig::GRANT_TYPE_AUTHORIZATION_CODE], static::PROTOCOL_HEADERS);

        // Assert
        $this->assertSame(Response::HTTP_NOT_FOUND, $response->getStatusCode());
    }

    #[CoversApiOperation('POST', '/oauth/revoke')]
    public function testGivenAGarbageTokenAndAStrayAuthorizationHeaderWhenRevokingThenTheResponseIs200WithNoStore(): void
    {
        // Act
        $response = $this->handleApiFormRequest(
            'POST',
            '/oauth/revoke',
            ['token' => 'garbage', 'client_id' => static::CLIENT_ID],
            static::PROTOCOL_HEADERS + ['Authorization' => 'Bearer garbage'],
        );

        // Assert
        $this->assertSame(Response::HTTP_OK, $response->getStatusCode());
        $this->assertSame('', (string)$response->getContent());
        $this->assertStringContainsString('no-store', (string)$response->headers->get('Cache-Control'));
        $this->assertSame('no-cache', $response->headers->get('Pragma'));
    }

    #[CoversApiOperation('POST', '/oauth/revoke', status: Response::HTTP_NOT_FOUND)]
    public function testGivenDelegatedAccessIsNotConfiguredWhenRevokingThenItAnswersNotFound(): void
    {
        // Arrange
        $this->tester->setConfig(AgenticCommerceConstants::ISSUER, '');

        // Act
        $response = $this->handleApiFormRequest('POST', '/oauth/revoke', ['token' => 'garbage', 'client_id' => static::CLIENT_ID], static::PROTOCOL_HEADERS);

        // Assert
        $this->assertSame(Response::HTTP_NOT_FOUND, $response->getStatusCode());
    }

    #[CoversApiOperation('GET', '/.well-known/oauth-authorization-server')]
    public function testGivenTheConfiguredIssuerWhenReadingTheAuthorizationServerMetadataThenTheIssuerIsTheGlueStorefrontAndAuthorizeIsOnYves(): void
    {
        // Act
        $response = $this->tester->handleApiRequest('GET', '/.well-known/oauth-authorization-server', null, static::PROTOCOL_HEADERS);

        // Assert
        $this->assertSame(Response::HTTP_OK, $response->getStatusCode());
        $expectedMetadata = [
            'issuer' => static::ISSUER,
            'authorization_endpoint' => static::YVES_AUTHORIZATION_ENDPOINT,
            'token_endpoint' => static::TOKEN_ENDPOINT,
            'revocation_endpoint' => static::REVOCATION_ENDPOINT,
            'response_types_supported' => [AgenticCommerceConfig::RESPONSE_TYPE_CODE],
            'grant_types_supported' => [AgenticCommerceConfig::GRANT_TYPE_AUTHORIZATION_CODE, AgenticCommerceConfig::GRANT_TYPE_REFRESH_TOKEN],
            'code_challenge_methods_supported' => ['S256'],
            'token_endpoint_auth_methods_supported' => ['none'],
            'revocation_endpoint_auth_methods_supported' => ['none'],
            // Every scope of every declared resource: the suite declares the principal and the commerce tools resources.
            'scopes_supported' => [
                static::SCOPE,
                AgenticCommerceConfig::SCOPE_CATALOG_READ,
                AgenticCommerceConfig::SCOPE_COMPANY_READ,
                AgenticCommerceConfig::SCOPE_CART_READ,
                AgenticCommerceConfig::SCOPE_CART_WRITE,
                AgenticCommerceConfig::SCOPE_ORDER_READ,
                AgenticCommerceConfig::SCOPE_ORDER_PLACE,
            ],
            'authorization_response_iss_parameter_supported' => true,
        ];
        $this->assertSame($expectedMetadata, array_intersect_key($this->decodeJson($response), $expectedMetadata));
    }

    #[CoversApiOperation('GET', '/.well-known/oauth-authorization-server', status: Response::HTTP_NOT_FOUND)]
    public function testGivenDelegatedAccessIsNotConfiguredWhenReadingTheAuthorizationServerMetadataThenItAnswersNotFound(): void
    {
        // Arrange
        $this->tester->setConfig(AgenticCommerceConstants::ISSUER, '');

        // Act
        $response = $this->tester->handleApiRequest('GET', '/.well-known/oauth-authorization-server', null, static::PROTOCOL_HEADERS);

        // Assert
        $this->assertSame(Response::HTTP_NOT_FOUND, $response->getStatusCode());
    }

    #[CoversApiOperation('GET', '/.well-known/oauth-authorization-server', status: Response::HTTP_NOT_FOUND)]
    public function testGivenAnIssuerWithoutAPublicKeyWhenReadingTheAuthorizationServerMetadataThenItAnswersNotFound(): void
    {
        // Arrange
        $this->tester->setConfig(AgenticCommerceConstants::PUBLIC_KEY, '');

        // Act
        $response = $this->tester->handleApiRequest('GET', '/.well-known/oauth-authorization-server', null, static::PROTOCOL_HEADERS);

        // Assert
        $this->assertSame(Response::HTTP_NOT_FOUND, $response->getStatusCode());
    }

    #[CoversApiOperation('GET', '/.well-known/oauth-protected-resource/{resourcePath}')]
    public function testGivenThePathOfTheResourceUriWhenReadingTheProtectedResourceMetadataThenItNamesTheResourceAndItsAuthorizationServer(): void
    {
        // Act
        $response = $this->tester->handleApiRequest('GET', '/.well-known/oauth-protected-resource/' . static::RESOURCE_PATH, null, static::PROTOCOL_HEADERS);

        // Assert
        $this->assertSame(Response::HTTP_OK, $response->getStatusCode());
        $metadata = $this->decodeJson($response);
        $this->assertSame(static::RESOURCE_URI, $metadata['resource']);
        $this->assertSame([static::ISSUER], $metadata['authorization_servers']);
        $this->assertSame(['header'], $metadata['bearer_methods_supported']);
        $this->assertSame([static::SCOPE], $metadata['scopes_supported']);
    }

    #[CoversApiOperation('GET', '/.well-known/oauth-protected-resource/{resourcePath}', status: Response::HTTP_NOT_FOUND)]
    public function testGivenAnUnknownResourcePathWhenReadingTheProtectedResourceMetadataThenItAnswersNotFound(): void
    {
        // Act
        $response = $this->tester->handleApiRequest('GET', '/.well-known/oauth-protected-resource/unknown', null, static::PROTOCOL_HEADERS);

        // Assert
        $this->assertSame(Response::HTTP_NOT_FOUND, $response->getStatusCode());
    }

    #[CoversApiOperation('GET', '/.well-known/oauth-protected-resource/{resourcePath}', status: Response::HTTP_NOT_FOUND)]
    public function testGivenDelegatedAccessIsNotConfiguredWhenReadingTheProtectedResourceMetadataThenItAnswersNotFound(): void
    {
        // Arrange
        $this->tester->setConfig(AgenticCommerceConstants::ISSUER, '');

        // Act
        $response = $this->tester->handleApiRequest('GET', '/.well-known/oauth-protected-resource/' . static::RESOURCE_PATH, null, static::PROTOCOL_HEADERS);

        // Assert
        $this->assertSame(Response::HTTP_NOT_FOUND, $response->getStatusCode());
    }

    /**
     * @dataProvider hiddenItemPathDataProvider
     */
    public function testGivenTheItemRouteApiPlatformAddsForAPostOnlyResourceWhenCallingItThenItAnswersNotFound(string $path): void
    {
        // Act
        $response = $this->tester->handleApiRequest('GET', $path, null, static::PROTOCOL_HEADERS);

        // Assert
        $this->assertSame(Response::HTTP_NOT_FOUND, $response->getStatusCode());
        $this->assertStringNotContainsString('access_token', (string)$response->getContent());
        /** @var \Symfony\Component\Routing\RouterInterface $router */
        $router = $this->getContainer()->get('router');
        $routeParameters = $router->match($path);
        $this->assertArrayHasKey('_api_operation_name', $routeParameters);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function hiddenItemPathDataProvider(): array
    {
        return [
            'token' => ['/oauth-tokens/any-token'],
            'revoke' => ['/oauth-revocations/any-token'],
            'register' => ['/oauth-registrations/any-client'],
        ];
    }

    /**
     * @dataProvider crossOriginPathDataProvider
     */
    public function testGivenABrowserPreflightWhenSentToADelegatedAccessPathThenTheCorsRuleAllowsItWithoutAuthentication(
        string $path,
        string $requestedMethod,
    ): void {
        // Act
        $response = $this->tester->handleApiRequest('OPTIONS', $path, null, [
            'Origin' => static::BROWSER_ORIGIN,
            'Access-Control-Request-Method' => $requestedMethod,
            'Access-Control-Request-Headers' => 'authorization, content-type',
        ]);

        // Assert
        $this->assertLessThan(Response::HTTP_MULTIPLE_CHOICES, $response->getStatusCode());
        $this->assertNotEmpty($response->headers->get('Access-Control-Allow-Origin'));
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function crossOriginPathDataProvider(): array
    {
        return [
            'token' => ['/oauth/token', 'POST'],
            'revoke' => ['/oauth/revoke', 'POST'],
            'register' => ['/oauth/register', 'POST'],
            'authorization server metadata' => ['/.well-known/oauth-authorization-server', 'GET'],
            'protected resource metadata' => ['/.well-known/oauth-protected-resource/agentic-commerce', 'GET'],
            'protected principal resource' => ['/agentic-commerce/principals', 'GET'],
        ];
    }

    #[CoversApiOperation('GET', '/agentic-commerce/principals', status: Response::HTTP_UNAUTHORIZED)]
    public function testGivenACrossOriginCallWithoutATokenWhenCallingThePrincipalResourceThen401ExposesWwwAuthenticate(): void
    {
        // Act
        $response = $this->tester->handleApiRequest('GET', '/agentic-commerce/principals', null, ['Origin' => static::BROWSER_ORIGIN]);

        // Assert
        $this->assertSame(Response::HTTP_UNAUTHORIZED, $response->getStatusCode());
        $this->assertSame(
            sprintf('Bearer resource_metadata="%s", scope="%s"', static::PROTECTED_RESOURCE_METADATA_URL, static::SCOPE),
            $response->headers->get('WWW-Authenticate'),
        );
        $this->assertStringContainsStringIgnoringCase('WWW-Authenticate', (string)$response->headers->get('Access-Control-Expose-Headers'));
    }

    #[CoversApiOperation('GET', '/agentic-commerce/principals', status: Response::HTTP_UNAUTHORIZED)]
    public function testGivenAStorefrontTokenWhenCallingThePrincipalResourceThenItAnswers401InvalidToken(): void
    {
        // Act
        $response = $this->tester->handleApiRequest('GET', '/agentic-commerce/principals', null, ['Authorization' => 'Bearer ' . $this->tester->buildStorefrontAccessToken()]);

        // Assert
        $this->assertSame(Response::HTTP_UNAUTHORIZED, $response->getStatusCode());
        $this->assertStringContainsString('error="invalid_token"', (string)$response->headers->get('WWW-Authenticate'));
        $this->assertSame(AgenticCommerceConfig::ERROR_INVALID_TOKEN, $this->decodeJson($response)['error']);
    }

    #[CoversApiOperation('GET', '/agentic-commerce/principals', status: Response::HTTP_UNAUTHORIZED)]
    public function testGivenATokenIssuedForAnotherStoreWhenCallingThePrincipalResourceThenItAnswers401InvalidToken(): void
    {
        // Arrange
        $consentTransfer = $this->haveUsableConsent();

        // Act
        $response = $this->tester->handleApiRequest('GET', '/agentic-commerce/principals', null, [
            'Authorization' => 'Bearer ' . $this->signTokenForConsent($consentTransfer, [static::SCOPE], static::OTHER_STORE_NAME),
            'Store' => AgenticCommerceHelper::STORE_NAME,
        ]);

        // Assert
        $this->assertSame(Response::HTTP_UNAUTHORIZED, $response->getStatusCode());
        $this->assertStringContainsString('error="invalid_token"', (string)$response->headers->get('WWW-Authenticate'));
        $this->assertSame(AgenticCommerceConfig::ERROR_INVALID_TOKEN, $this->decodeJson($response)['error']);
    }

    #[CoversApiOperation('GET', '/agentic-commerce/principals', status: Response::HTTP_FORBIDDEN)]
    public function testGivenATokenWithoutThePrincipalScopeWhenCallingThePrincipalResourceThenItAnswersInsufficientScope(): void
    {
        // Arrange
        $consentTransfer = $this->haveUsableConsent();

        // Act
        $response = $this->tester->handleApiRequest('GET', '/agentic-commerce/principals', null, [
            'Authorization' => 'Bearer ' . $this->signTokenForConsent($consentTransfer, [AgenticCommerceConfig::SCOPE_IDENTITY_CUSTOMER]),
        ]);

        // Assert
        $this->assertSame(Response::HTTP_FORBIDDEN, $response->getStatusCode());
        $this->assertSame(
            sprintf('Bearer resource_metadata="%s", error="insufficient_scope", scope="%s"', static::PROTECTED_RESOURCE_METADATA_URL, static::SCOPE),
            $response->headers->get('WWW-Authenticate'),
        );
    }

    #[CoversApiOperation('GET', '/agentic-commerce/principals')]
    public function testGivenAValidTokenWithThePrincipalScopeWhenCallingThePrincipalResourceThenItShowsThePrincipalAndItsScopes(): void
    {
        // Arrange
        $consentTransfer = $this->haveUsableConsent();

        // Act
        $response = $this->tester->handleApiRequest('GET', '/agentic-commerce/principals', null, [
            'Authorization' => 'Bearer ' . $this->signTokenForConsent($consentTransfer, [AgenticCommerceConfig::SCOPE_IDENTITY_CUSTOMER, static::SCOPE]),
        ]);

        // Assert
        $this->assertSame(Response::HTTP_OK, $response->getStatusCode());
        $this->assertSame(
            [
                'consent' => $consentTransfer->getUuid(),
                'clientId' => $consentTransfer->getClientIdentifier(),
                'principalType' => AgenticCommerceConfig::PRINCIPAL_TYPE_CUSTOMER,
                'principalReference' => $consentTransfer->getPrincipalReference(),
                'scopes' => [static::SCOPE],
                'store' => AgenticCommerceHelper::STORE_NAME,
            ],
            array_diff_key($this->decodeJson($response)['data']['attributes'], ['roles' => true]),
        );
    }

    #[CoversApiOperation('GET', '/agentic-commerce/principals')]
    public function testGivenATokenWithAScopeTheConsentNoLongerGrantsWhenCallingThePrincipalResourceThenTheScopeIsNotListed(): void
    {
        // Arrange
        $consentTransfer = $this->haveUsableConsent();

        // Act
        $response = $this->tester->handleApiRequest('GET', '/agentic-commerce/principals', null, [
            'Authorization' => 'Bearer ' . $this->signTokenForConsent($consentTransfer, [static::SCOPE, static::SCOPE_NO_LONGER_GRANTED]),
        ]);

        // Assert
        $this->assertSame(Response::HTTP_OK, $response->getStatusCode());
        $this->assertSame([static::SCOPE], $this->decodeJson($response)['data']['attributes']['scopes']);
    }

    protected function haveUsableConsent(): AgenticCommerceConsentTransfer
    {
        $customerTransfer = $this->tester->haveAgenticCommerceCustomer();
        $this->tester->setPrincipalResolverPlugins([
            new FakePrincipalResolverPlugin(AgenticCommerceConfig::PRINCIPAL_TYPE_CUSTOMER, [
                $customerTransfer->getCustomerReferenceOrFail() => $this->buildUserIdentifier($customerTransfer->getCustomerReferenceOrFail()),
            ]),
        ]);

        return $this->tester->haveAgenticCommerceConsentForCustomer($customerTransfer);
    }

    /**
     * @param list<string> $scopes
     */
    protected function signTokenForConsent(
        AgenticCommerceConsentTransfer $agenticCommerceConsentTransfer,
        array $scopes,
        string $storeName = AgenticCommerceHelper::STORE_NAME,
    ): string {
        return $this->tester->signTokenWithTheDelegatedKey([
            RegisteredClaims::SUBJECT => $this->buildUserIdentifier($agenticCommerceConsentTransfer->getCustomerReferenceOrFail()),
            AgenticCommerceConfig::CLAIM_CLIENT_ID => $agenticCommerceConsentTransfer->getClientIdentifierOrFail(),
            AgenticCommerceConfig::CLAIM_CONSENT_UUID => $agenticCommerceConsentTransfer->getUuidOrFail(),
            AgenticCommerceConfig::CLAIM_STORE => $storeName,
            AgenticCommerceConfig::CLAIM_SCOPES => $scopes,
        ]);
    }

    protected function buildUserIdentifier(string $customerReference): string
    {
        return json_encode([static::USER_IDENTIFIER_KEY_CUSTOMER_REFERENCE => $customerReference], JSON_THROW_ON_ERROR);
    }

    /**
     * @return array<string, mixed>
     */
    protected function decodeJson(Response $response): array
    {
        return json_decode((string)$response->getContent(), true, flags: JSON_THROW_ON_ERROR);
    }
}
