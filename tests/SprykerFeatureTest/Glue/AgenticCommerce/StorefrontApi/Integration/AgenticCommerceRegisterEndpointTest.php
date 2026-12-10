<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeatureTest\Glue\AgenticCommerce\StorefrontApi\Integration;

use Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation;
use SprykerFeature\Glue\AgenticCommerce\AgenticCommerceConfig as GlueAgenticCommerceConfig;
use SprykerFeature\Shared\AgenticCommerce\AgenticCommerceConfig;
use SprykerFeature\Shared\AgenticCommerce\AgenticCommerceConstants;
use SprykerFeatureTest\Glue\AgenticCommerce\StorefrontApi\AgenticCommerceApiIntegrationTester;
use SprykerTest\ApiPlatform\Test\StorefrontApiTestCase;
use Symfony\Component\HttpFoundation\Response;

/**
 * `POST /oauth/register` (RFC 7591, OAuth 2.0 Dynamic Client Registration Protocol) on the whole Glue storefront stack:
 * firewall, Cross-Origin Resource Sharing (CORS), the JSON:API request handling, the processor and the in-process Zed call.
 *
 * Auto-generated group annotations
 *
 * @group SprykerFeatureTest
 * @group Glue
 * @group AgenticCommerce
 * @group StorefrontApi
 * @group Integration
 * @group AgenticCommerceRegisterEndpointTest
 * Add your own group annotations below this line
 */
class AgenticCommerceRegisterEndpointTest extends StorefrontApiTestCase
{
    protected const string REGISTRATION_PATH = '/oauth/register';

    protected const string YVES_AUTHORIZATION_ENDPOINT = 'http://yves.eu.spryker.local/connect/authorize';

    protected const string HOSTED_REDIRECT_URI = 'https://claude.ai/api/mcp/auth_callback';

    protected const string HOSTED_REDIRECT_HOST = 'claude.ai';

    /**
     * The default origin and callback of MCP Inspector, a browser client that registers itself.
     */
    protected const string BROWSER_ORIGIN = 'http://localhost:6274';

    protected const string BROWSER_REDIRECT_URI = 'http://localhost:6274/oauth/callback';

    protected const string PADDING_FIELD = 'padding';

    /**
     * RFC 7591 section 3.2.1 asks for `no-store`; Symfony adds `private` to every `Cache-Control` header that names neither `public` nor `private`.
     */
    protected const string CACHE_CONTROL_NO_STORE = 'no-store, private';

    protected AgenticCommerceApiIntegrationTester $tester;

    protected function _before(): void
    {
        parent::_before();

        $this->tester->configureDelegatedAccessTokenValidation();
        $this->tester->setConfig(AgenticCommerceConstants::AUTHORIZATION_ENDPOINT, static::YVES_AUTHORIZATION_ENDPOINT);
        $this->tester->setConfig(AgenticCommerceConstants::DYNAMIC_CLIENT_REGISTRATION_ENABLED, true);
        $this->tester->setConfig(AgenticCommerceConstants::DYNAMIC_CLIENT_REGISTRATION_REDIRECT_HOST_ALLOWLIST, [static::HOSTED_REDIRECT_HOST]);
    }

    #[CoversApiOperation('POST', '/oauth/register')]
    public function testGivenAPlainJsonRegistrationWhenPostedToTheStorefrontThenItAnswers201WithTheClientInformation(): void
    {
        // Act
        $response = $this->tester->sendJsonPost(static::REGISTRATION_PATH, [
            'client_name' => 'Claude',
            'redirect_uris' => [static::HOSTED_REDIRECT_URI],
            'token_endpoint_auth_method' => 'none',
        ]);

        // Assert
        $this->assertSame(Response::HTTP_CREATED, $response->getStatusCode(), (string)$response->getContent());
        $clientInformation = $this->tester->decodeJson($response);
        $this->assertSame(
            [
                'client_name' => 'Claude',
                'redirect_uris' => [static::HOSTED_REDIRECT_URI],
                'grant_types' => [AgenticCommerceConfig::GRANT_TYPE_AUTHORIZATION_CODE, AgenticCommerceConfig::GRANT_TYPE_REFRESH_TOKEN],
                'response_types' => [AgenticCommerceConfig::RESPONSE_TYPE_CODE],
                'token_endpoint_auth_method' => AgenticCommerceConfig::TOKEN_ENDPOINT_AUTH_METHOD_NONE,
            ],
            array_diff_key($clientInformation, array_flip(['client_id', 'client_id_issued_at'])),
        );
        $this->assertSame(AgenticCommerceConfig::CLIENT_REGISTRATION_TYPE_DYNAMIC, $this->tester->findClient($clientInformation['client_id'])->getRegistrationType());
    }

    public function testGivenAPlainJsonRegistrationWhenPostedThenTheAnswerIsNotCached(): void
    {
        // Act
        $response = $this->tester->sendJsonPost(static::REGISTRATION_PATH, [
            'client_name' => 'Claude',
            'redirect_uris' => [static::HOSTED_REDIRECT_URI],
        ]);

        // Assert
        $this->assertSame(static::CACHE_CONTROL_NO_STORE, $response->headers->get('Cache-Control'));
        $this->assertSame('no-cache', $response->headers->get('Pragma'));
    }

    #[CoversApiOperation('POST', '/oauth/register', status: Response::HTTP_BAD_REQUEST)]
    public function testGivenAnHttpRedirectUriToAPublicHostWhenPostedThenItAnswers400InvalidRedirectUri(): void
    {
        // Act
        $response = $this->tester->sendJsonPost(static::REGISTRATION_PATH, ['client_name' => 'X', 'redirect_uris' => ['http://public.example/cb']]);

        // Assert
        $this->assertSame(Response::HTTP_BAD_REQUEST, $response->getStatusCode());
        $this->assertSame(AgenticCommerceConfig::ERROR_INVALID_REDIRECT_URI, $this->tester->decodeJson($response)['error']);
    }

    #[CoversApiOperation('POST', '/oauth/register', status: Response::HTTP_BAD_REQUEST)]
    public function testGivenAJsonListInsteadOfAnObjectWhenPostedThenItAnswers400InvalidClientMetadata(): void
    {
        // Act
        $response = $this->tester->sendJsonPost(static::REGISTRATION_PATH, '[]');

        // Assert
        $this->assertSame(Response::HTTP_BAD_REQUEST, $response->getStatusCode());
        $this->assertSame(AgenticCommerceConfig::ERROR_INVALID_CLIENT_METADATA, $this->tester->decodeJson($response)['error']);
    }

    #[CoversApiOperation('POST', '/oauth/register')]
    public function testGivenARegistrationOfExactlyTheConfiguredSizeLimitWhenPostedThenItAnswers201(): void
    {
        // Arrange
        $body = $this->createRegistrationBodyOfSize((new GlueAgenticCommerceConfig())->getDynamicClientRegistrationRequestMaxBytes());

        // Act
        $response = $this->tester->sendJsonPost(static::REGISTRATION_PATH, $body);

        // Assert
        $this->assertSame(Response::HTTP_CREATED, $response->getStatusCode(), (string)$response->getContent());
    }

    #[CoversApiOperation('POST', '/oauth/register', status: Response::HTTP_BAD_REQUEST)]
    public function testGivenARegistrationOneByteOverTheConfiguredSizeLimitWhenPostedThenItAnswers400InvalidClientMetadata(): void
    {
        // Arrange
        $body = $this->createRegistrationBodyOfSize((new GlueAgenticCommerceConfig())->getDynamicClientRegistrationRequestMaxBytes() + 1);

        // Act
        $response = $this->tester->sendJsonPost(static::REGISTRATION_PATH, $body);

        // Assert
        $this->assertSame(Response::HTTP_BAD_REQUEST, $response->getStatusCode());
        $this->assertSame(AgenticCommerceConfig::ERROR_INVALID_CLIENT_METADATA, $this->tester->decodeJson($response)['error']);
    }

    public function testGivenABrowserClientWhenItSendsAPreflightForRegistrationThenTheCorsHeadersAllowThePost(): void
    {
        // Act
        $response = $this->tester->handleApiRequest('OPTIONS', static::REGISTRATION_PATH, null, [
            'Origin' => static::BROWSER_ORIGIN,
            'Access-Control-Request-Method' => 'POST',
            'Access-Control-Request-Headers' => 'content-type',
        ]);

        // Assert
        $this->assertSame(Response::HTTP_OK, $response->getStatusCode());
        $this->assertNotEmpty($response->headers->get('Access-Control-Allow-Origin'));
        $this->assertStringContainsString('POST', (string)$response->headers->get('Access-Control-Allow-Methods'));
        $this->assertStringContainsStringIgnoringCase('content-type', (string)$response->headers->get('Access-Control-Allow-Headers'));
    }

    #[CoversApiOperation('POST', '/oauth/register')]
    public function testGivenABrowserClientWhenItRegistersThenTheAnswerCarriesTheCorsOriginHeader(): void
    {
        // Act
        $response = $this->tester->sendJsonPost(
            static::REGISTRATION_PATH,
            ['client_name' => 'MCP Inspector', 'redirect_uris' => [static::BROWSER_REDIRECT_URI]],
            ['Origin' => static::BROWSER_ORIGIN],
        );

        // Assert
        $this->assertSame(Response::HTTP_CREATED, $response->getStatusCode(), (string)$response->getContent());
        $this->assertNotEmpty($response->headers->get('Access-Control-Allow-Origin'));
    }

    #[CoversApiOperation('POST', '/oauth/register', status: Response::HTTP_NOT_FOUND)]
    public function testGivenDynamicRegistrationIsDisabledWhenPostedThenItAnswers404AndRegistersNothing(): void
    {
        // Arrange
        $this->tester->setConfig(AgenticCommerceConstants::DYNAMIC_CLIENT_REGISTRATION_ENABLED, false);
        $clientCountBefore = $this->tester->countClients();

        // Act
        $response = $this->tester->sendJsonPost(static::REGISTRATION_PATH, ['client_name' => 'X', 'redirect_uris' => [static::HOSTED_REDIRECT_URI]]);

        // Assert
        $this->assertSame(Response::HTTP_NOT_FOUND, $response->getStatusCode());
        $this->assertSame('', (string)$response->getContent());
        $this->assertSame($clientCountBefore, $this->tester->countClients());
    }

    /**
     * Pads a valid registration with a field the registration ignores until its body is `$sizeInBytes` long.
     */
    protected function createRegistrationBodyOfSize(int $sizeInBytes): string
    {
        $registration = ['client_name' => 'Padded', 'redirect_uris' => [static::HOSTED_REDIRECT_URI], static::PADDING_FIELD => ''];
        $bodyWithoutPadding = json_encode($registration, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);
        $registration[static::PADDING_FIELD] = str_repeat('a', $sizeInBytes - strlen($bodyWithoutPadding));

        return json_encode($registration, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);
    }
}
