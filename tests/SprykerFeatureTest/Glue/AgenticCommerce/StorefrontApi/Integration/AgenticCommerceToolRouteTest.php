<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeatureTest\Glue\AgenticCommerce\StorefrontApi\Integration;

use Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation;
use SprykerFeature\Shared\AgenticCommerce\AgenticCommerceConfig;
use SprykerFeatureTest\Glue\AgenticCommerce\StorefrontApi\AgenticCommerceApiIntegrationTester;
use SprykerTest\ApiPlatform\Test\StorefrontApiTestCase;
use Symfony\Component\HttpFoundation\Response;

/**
 * The tools are served only through the MCP endpoint `/mcp`: the route of a tool is under no protected resource, so the
 * firewall refuses a direct call with `401`, even with a valid token for `/mcp` that holds the scope of the tool.
 *
 * Auto-generated group annotations
 *
 * @group SprykerFeatureTest
 * @group Glue
 * @group AgenticCommerce
 * @group StorefrontApi
 * @group Integration
 * @group AgenticCommerceToolRouteTest
 * Add your own group annotations below this line
 */
class AgenticCommerceToolRouteTest extends StorefrontApiTestCase
{
    protected const string HEADER_WWW_AUTHENTICATE = 'WWW-Authenticate';

    protected const string MCP_RESOURCE_NAME = 'mcp';

    protected const string ERROR_INVALID_TOKEN = 'error="invalid_token"';

    protected AgenticCommerceApiIntegrationTester $tester;

    #[CoversApiOperation('GET', '/agentic-commerce/tools/search-products')]
    #[CoversApiOperation('GET', '/agentic-commerce/tools/search-products', status: Response::HTTP_UNAUTHORIZED)]
    public function testGivenAValidTokenForMcpWhenCallingTheRouteToSearchProductsThenTheFirewallAnswers401(): void
    {
        // Arrange
        $this->tester->haveDelegatedAccessContext([AgenticCommerceConfig::SCOPE_CATALOG_READ], resourceName: static::MCP_RESOURCE_NAME);

        // Act
        $response = $this->tester->handleApiRequest('GET', '/agentic-commerce/tools/search-products');

        // Assert
        $this->assertSame(Response::HTTP_UNAUTHORIZED, $response->getStatusCode(), (string)$response->getContent());
        $this->assertStringContainsString(static::ERROR_INVALID_TOKEN, (string)$response->headers->get(static::HEADER_WWW_AUTHENTICATE));
    }

    #[CoversApiOperation('GET', '/agentic-commerce/tools/get-product')]
    #[CoversApiOperation('GET', '/agentic-commerce/tools/get-product', status: Response::HTTP_UNAUTHORIZED)]
    public function testGivenAValidTokenForMcpWhenCallingTheRouteToGetProductThenTheFirewallAnswers401(): void
    {
        // Arrange
        $this->tester->haveDelegatedAccessContext([AgenticCommerceConfig::SCOPE_CATALOG_READ], resourceName: static::MCP_RESOURCE_NAME);

        // Act
        $response = $this->tester->handleApiRequest('GET', '/agentic-commerce/tools/get-product');

        // Assert
        $this->assertSame(Response::HTTP_UNAUTHORIZED, $response->getStatusCode(), (string)$response->getContent());
        $this->assertStringContainsString(static::ERROR_INVALID_TOKEN, (string)$response->headers->get(static::HEADER_WWW_AUTHENTICATE));
    }

    #[CoversApiOperation('GET', '/agentic-commerce/tools/get-company-context')]
    #[CoversApiOperation('GET', '/agentic-commerce/tools/get-company-context', status: Response::HTTP_UNAUTHORIZED)]
    public function testGivenAValidTokenForMcpWhenCallingTheRouteToGetCompanyContextThenTheFirewallAnswers401(): void
    {
        // Arrange
        $this->tester->haveDelegatedAccessContext([AgenticCommerceConfig::SCOPE_COMPANY_READ], resourceName: static::MCP_RESOURCE_NAME);

        // Act
        $response = $this->tester->handleApiRequest('GET', '/agentic-commerce/tools/get-company-context');

        // Assert
        $this->assertSame(Response::HTTP_UNAUTHORIZED, $response->getStatusCode(), (string)$response->getContent());
        $this->assertStringContainsString(static::ERROR_INVALID_TOKEN, (string)$response->headers->get(static::HEADER_WWW_AUTHENTICATE));
    }

    #[CoversApiOperation('GET', '/agentic-commerce/tools/get-cart')]
    #[CoversApiOperation('GET', '/agentic-commerce/tools/get-cart', status: Response::HTTP_UNAUTHORIZED)]
    public function testGivenAValidTokenForMcpWhenCallingTheRouteToGetCartThenTheFirewallAnswers401(): void
    {
        // Arrange
        $this->tester->haveDelegatedAccessContext([AgenticCommerceConfig::SCOPE_CART_READ], resourceName: static::MCP_RESOURCE_NAME);

        // Act
        $response = $this->tester->handleApiRequest('GET', '/agentic-commerce/tools/get-cart');

        // Assert
        $this->assertSame(Response::HTTP_UNAUTHORIZED, $response->getStatusCode(), (string)$response->getContent());
        $this->assertStringContainsString(static::ERROR_INVALID_TOKEN, (string)$response->headers->get(static::HEADER_WWW_AUTHENTICATE));
    }

    #[CoversApiOperation('GET', '/agentic-commerce/tools/get-order')]
    #[CoversApiOperation('GET', '/agentic-commerce/tools/get-order', status: Response::HTTP_UNAUTHORIZED)]
    public function testGivenAValidTokenForMcpWhenCallingTheRouteToGetOrderThenTheFirewallAnswers401(): void
    {
        // Arrange
        $this->tester->haveDelegatedAccessContext([AgenticCommerceConfig::SCOPE_ORDER_READ], resourceName: static::MCP_RESOURCE_NAME);

        // Act
        $response = $this->tester->handleApiRequest('GET', '/agentic-commerce/tools/get-order');

        // Assert
        $this->assertSame(Response::HTTP_UNAUTHORIZED, $response->getStatusCode(), (string)$response->getContent());
        $this->assertStringContainsString(static::ERROR_INVALID_TOKEN, (string)$response->headers->get(static::HEADER_WWW_AUTHENTICATE));
    }

    #[CoversApiOperation('GET', '/agentic-commerce/tools/get-cart-handoff-link')]
    #[CoversApiOperation('GET', '/agentic-commerce/tools/get-cart-handoff-link', status: Response::HTTP_UNAUTHORIZED)]
    public function testGivenAValidTokenForMcpWhenCallingTheRouteToGetCartHandoffLinkThenTheFirewallAnswers401(): void
    {
        // Arrange
        $this->tester->haveDelegatedAccessContext([AgenticCommerceConfig::SCOPE_CART_WRITE], resourceName: static::MCP_RESOURCE_NAME);

        // Act
        $response = $this->tester->handleApiRequest('GET', '/agentic-commerce/tools/get-cart-handoff-link');

        // Assert
        $this->assertSame(Response::HTTP_UNAUTHORIZED, $response->getStatusCode(), (string)$response->getContent());
        $this->assertStringContainsString(static::ERROR_INVALID_TOKEN, (string)$response->headers->get(static::HEADER_WWW_AUTHENTICATE));
    }

    #[CoversApiOperation('GET', '/agentic-commerce/tools/update-cart')]
    #[CoversApiOperation('GET', '/agentic-commerce/tools/update-cart', status: Response::HTTP_UNAUTHORIZED)]
    public function testGivenAValidTokenForMcpWhenCallingTheRouteToUpdateCartThenTheFirewallAnswers401(): void
    {
        // Arrange
        $this->tester->haveDelegatedAccessContext([AgenticCommerceConfig::SCOPE_CART_WRITE], resourceName: static::MCP_RESOURCE_NAME);

        // Act
        $response = $this->tester->handleApiRequest('GET', '/agentic-commerce/tools/update-cart');

        // Assert
        $this->assertSame(Response::HTTP_UNAUTHORIZED, $response->getStatusCode(), (string)$response->getContent());
        $this->assertStringContainsString(static::ERROR_INVALID_TOKEN, (string)$response->headers->get(static::HEADER_WWW_AUTHENTICATE));
    }

    public function testGivenAStorefrontCustomerTokenWhenCallingTheRouteToSearchProductsThenTheFirewallAnswers401(): void
    {
        // Arrange
        $storefrontAccessToken = $this->tester->buildStorefrontAccessToken();

        // Act
        $response = $this->tester->handleApiRequest('GET', '/agentic-commerce/tools/search-products', null, ['Authorization' => 'Bearer ' . $storefrontAccessToken]);

        // Assert
        $this->assertSame(Response::HTTP_UNAUTHORIZED, $response->getStatusCode(), (string)$response->getContent());
        $this->assertStringContainsString(static::ERROR_INVALID_TOKEN, (string)$response->headers->get(static::HEADER_WWW_AUTHENTICATE));
    }
}
