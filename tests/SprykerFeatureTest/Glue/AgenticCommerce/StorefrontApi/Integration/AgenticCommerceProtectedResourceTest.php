<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeatureTest\Glue\AgenticCommerce\StorefrontApi\Integration;

use Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiRequiredResponseAttributes;
use SprykerFeature\Shared\AgenticCommerce\AgenticCommerceConfig;
use SprykerFeatureTest\Glue\AgenticCommerce\StorefrontApi\AgenticCommerceApiIntegrationTester;
use SprykerFeatureTest\Glue\AgenticCommerce\StorefrontApi\Helper\DelegatedAccessFlowHelper;
use SprykerFeatureTest\Shared\AgenticCommerce\Helper\AgenticCommerceHelper;
use SprykerTest\ApiPlatform\Test\JsonApiResponseAssertionsTrait;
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
 * @group AgenticCommerceProtectedResourceTest
 * Add your own group annotations below this line
 */
class AgenticCommerceProtectedResourceTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;

    /**
     * A `tools/list` request of the stateless MCP protocol `2026-07-28`; a request of an older protocol is refused with `400` before authentication.
     */
    protected const string MCP_TOOLS_LIST_BODY = '{"jsonrpc":"2.0","id":1,"method":"tools/list","params":{"_meta":{"io.modelcontextprotocol/protocolVersion":"2026-07-28","io.modelcontextprotocol/clientInfo":{"name":"test","version":"1"},"io.modelcontextprotocol/clientCapabilities":{}}}}';

    /**
     * @var array<string, string>
     */
    protected const array MCP_HEADERS = [
        'Content-Type' => 'application/json',
        'Accept' => 'application/json, text/event-stream',
        'MCP-Protocol-Version' => '2026-07-28',
        'Mcp-Method' => 'tools/list',
    ];

    protected AgenticCommerceApiIntegrationTester $tester;

    #[CoversApiOperation('GET', '/agentic-commerce/principals', status: Response::HTTP_FORBIDDEN)]
    public function testGivenADelegatedTokenWithoutThePrincipalScopeWhenCallingThePrincipalResourceThenTheResponseIs403InsufficientScope(): void
    {
        // Arrange
        $this->tester->setSupportedScopes([DelegatedAccessFlowHelper::SCOPE, DelegatedAccessFlowHelper::OTHER_SCOPE]);
        ['accessToken' => $accessToken] = $this->tester->runAuthorizationFlow(AgenticCommerceConfig::PRINCIPAL_TYPE_CUSTOMER, [DelegatedAccessFlowHelper::OTHER_SCOPE]);

        // Act
        $response = $this->tester->sendGetWithBearer(DelegatedAccessFlowHelper::PRINCIPAL_PATH, $accessToken);

        // Assert
        $this->assertSame(Response::HTTP_FORBIDDEN, $response->getStatusCode());
        $this->assertStringContainsString('error="insufficient_scope"', (string)$response->headers->get('WWW-Authenticate'));
    }

    #[CoversApiOperation('GET', '/agentic-commerce/principals')]
    #[CoversApiRequiredResponseAttributes]
    public function testGivenACompanyUserConsentWhenCallingThePrincipalResourceThenThePrincipalIsReturned(): void
    {
        // Arrange
        ['consent' => $consentTransfer, 'accessToken' => $accessToken] = $this->tester->runAuthorizationFlow(AgenticCommerceConfig::PRINCIPAL_TYPE_COMPANY_USER);

        // Act
        $response = $this->tester->sendGetWithBearer(DelegatedAccessFlowHelper::PRINCIPAL_PATH, $accessToken);

        // Assert
        $this->assertSame(Response::HTTP_OK, $response->getStatusCode());
        $this->assertSame($consentTransfer->getUuid(), $this->getResourceId($response));
        $this->assertResponseAttributes($response, [
            'consent' => $consentTransfer->getUuid(),
            'clientId' => $consentTransfer->getClientIdentifier(),
            'principalType' => AgenticCommerceConfig::PRINCIPAL_TYPE_COMPANY_USER,
            'principalReference' => $consentTransfer->getPrincipalReference(),
            'store' => AgenticCommerceHelper::STORE_NAME,
        ]);
        $this->assertResponseAttributesPresent($response, ['scopes', 'roles']);
        $attributes = $this->getResourceAttributes($response);
        $this->assertContains(DelegatedAccessFlowHelper::SCOPE, $attributes['scopes']);
    }

    public function testGivenNoTokenWhenPostingToMcpThenTheResponseIs401WithTheResourceMetadata(): void
    {
        // Arrange
        $expectedResourceMetadata = sprintf('resource_metadata="%s/.well-known/oauth-protected-resource/mcp"', AgenticCommerceHelper::ISSUER);

        // Act
        $response = $this->tester->handleApiRequest('POST', '/mcp', static::MCP_TOOLS_LIST_BODY, static::MCP_HEADERS);

        // Assert
        $this->assertSame(Response::HTTP_UNAUTHORIZED, $response->getStatusCode());
        $this->assertStringContainsString($expectedResourceMetadata, (string)$response->headers->get('WWW-Authenticate'));
    }
}
