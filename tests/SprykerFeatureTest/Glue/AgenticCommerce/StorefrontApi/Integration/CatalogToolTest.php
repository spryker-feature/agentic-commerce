<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeatureTest\Glue\AgenticCommerce\StorefrontApi\Integration;

use SprykerFeature\Shared\AgenticCommerce\AgenticCommerceConfig;
use SprykerFeatureTest\Glue\AgenticCommerce\StorefrontApi\AgenticCommerceApiIntegrationTester;
use SprykerFeatureTest\Glue\AgenticCommerce\StorefrontApi\Helper\AgenticCommerceMcpHelper;
use SprykerTest\ApiPlatform\Test\StorefrontApiTestCase;
use Symfony\Component\HttpFoundation\Response;

/**
 * The catalog tools `search_products`, `get_product` and `get_company_context` run on `/mcp` for the delegated principal:
 * they check their scope first, then call the storefront operation behind them through a sub-request that carries the
 * principal, and report what that operation answered.
 *
 * Auto-generated group annotations
 *
 * @group SprykerFeatureTest
 * @group Glue
 * @group AgenticCommerce
 * @group StorefrontApi
 * @group Integration
 * @group CatalogToolTest
 * Add your own group annotations below this line
 */
class CatalogToolTest extends StorefrontApiTestCase
{
    protected const string TOOL_GET_PRODUCT = 'get_product';

    protected const string TOOL_SEARCH_PRODUCTS = 'search_products';

    protected const string TOOL_GET_COMPANY_CONTEXT = 'get_company_context';

    protected const string ARGUMENT_SKU = 'sku';

    protected const string ARGUMENT_QUERY = 'query';

    protected const string KEY_PRICE = 'price';

    protected const string RESOURCE_TYPE_ABSTRACT_PRODUCT_PRICES = 'abstract-product-prices';

    protected const string PATH_ABSTRACT_PRODUCT_WITH_PRICES = '/abstract-products/%s?include=abstract-product-prices';

    protected const string METADATA_PATH_PREFIX = '/.well-known/oauth-protected-resource';

    protected const string HEADER_WWW_AUTHENTICATE = 'WWW-Authenticate';

    protected const string HEADER_AUTHORIZATION = 'Authorization';

    protected const string HEADER_ACCEPT = 'Accept';

    protected const string MEDIA_TYPE_JSON_API = 'application/vnd.api+json';

    protected const string MCP_RESOURCE_NAME = 'mcp';

    protected const int GROSS_AMOUNT = 4321;

    protected AgenticCommerceApiIntegrationTester $tester;

    public function testGivenAProductWhenGettingItThenTheCompanyUserPriceOfTheStorefrontIsReturned(): void
    {
        // Arrange
        $companyUserTransfer = $this->tester->havePublishedCompanyUser();
        $abstractSku = $this->tester->havePublishedProductWithAbstractPrice(static::GROSS_AMOUNT)->getAbstractSkuOrFail();
        $storefrontResponse = $this->tester->handleApiRequest('GET', sprintf(static::PATH_ABSTRACT_PRODUCT_WITH_PRICES, $abstractSku), null, [
            static::HEADER_AUTHORIZATION => 'Bearer ' . $this->tester->getCompanyUserStorefrontAccessToken($companyUserTransfer),
            static::HEADER_ACCEPT => static::MEDIA_TYPE_JSON_API,
        ]);
        $this->tester->haveDelegatedAccessContext(
            [AgenticCommerceConfig::SCOPE_CATALOG_READ],
            $companyUserTransfer->getCustomerOrFail(),
            $companyUserTransfer,
            static::MCP_RESOURCE_NAME,
        );

        // Act
        $response = $this->tester->callMcpTool(static::TOOL_GET_PRODUCT, [static::ARGUMENT_SKU => $abstractSku]);

        // Assert
        $this->assertSame(Response::HTTP_OK, $storefrontResponse->getStatusCode(), (string)$storefrontResponse->getContent());
        $this->assertSame(Response::HTTP_OK, $this->tester->grabToolResult(AgenticCommerceMcpHelper::KEY_STATUS), (string)$response->getContent());
        $storefrontPrices = $this->tester->grabIncludedAttributes($this->tester->decodeJson($storefrontResponse), static::RESOURCE_TYPE_ABSTRACT_PRODUCT_PRICES);
        $toolPrices = $this->tester->grabIncludedAttributes($this->tester->grabToolResult(AgenticCommerceMcpHelper::KEY_DATA), static::RESOURCE_TYPE_ABSTRACT_PRODUCT_PRICES);
        $this->assertSame(static::GROSS_AMOUNT, $storefrontPrices[0][static::KEY_PRICE] ?? null, (string)$storefrontResponse->getContent());
        $this->assertSame($storefrontPrices[0][static::KEY_PRICE], $toolPrices[0][static::KEY_PRICE] ?? null);
        $this->assertSame([static::KEY_PRICE, 'prices'], array_keys($toolPrices[0]));
    }

    public function testGivenAProductWhenGettingItThenTheVariantSkusTheCartTakesAreReturned(): void
    {
        // Arrange
        $companyUserTransfer = $this->tester->havePublishedCompanyUser();
        $productConcreteTransfer = $this->tester->havePublishedProductWithAbstractPrice(static::GROSS_AMOUNT);
        $this->tester->haveDelegatedAccessContext(
            [AgenticCommerceConfig::SCOPE_CATALOG_READ],
            $companyUserTransfer->getCustomerOrFail(),
            $companyUserTransfer,
            static::MCP_RESOURCE_NAME,
        );

        // Act
        $response = $this->tester->callMcpTool(static::TOOL_GET_PRODUCT, [static::ARGUMENT_SKU => $productConcreteTransfer->getAbstractSkuOrFail()]);

        // Assert
        $this->assertSame(Response::HTTP_OK, $this->tester->grabToolResult(AgenticCommerceMcpHelper::KEY_STATUS), (string)$response->getContent());
        $attributes = $this->tester->grabToolResult(AgenticCommerceMcpHelper::KEY_DATA)['data']['attributes'] ?? [];
        $this->assertSame([$productConcreteTransfer->getSkuOrFail()], $attributes['attribute_map']['product_concrete_ids'] ?? null, (string)$response->getContent());
    }

    public function testGivenAnEncodedSlashInTheSkuWhenGettingTheProductThenTheResultIs400(): void
    {
        // Arrange
        $companyUserTransfer = $this->tester->havePublishedCompanyUser();
        $this->tester->haveDelegatedAccessContext(
            [AgenticCommerceConfig::SCOPE_CATALOG_READ],
            $companyUserTransfer->getCustomerOrFail(),
            $companyUserTransfer,
            static::MCP_RESOURCE_NAME,
        );

        // Act
        $this->tester->callMcpTool(static::TOOL_GET_PRODUCT, [static::ARGUMENT_SKU => '001%2Fabstract-product-prices']);

        // Assert
        $this->assertSame(Response::HTTP_BAD_REQUEST, $this->tester->grabToolResult(AgenticCommerceMcpHelper::KEY_STATUS));
        $this->assertFalse($this->tester->grabToolResult(AgenticCommerceMcpHelper::KEY_OK));
    }

    public function testGivenAQueryWhenSearchingProductsThenTheStorefrontSearchAnswersAndTheResultIsOk(): void
    {
        // Arrange
        $companyUserTransfer = $this->tester->havePublishedCompanyUser();
        $this->tester->haveDelegatedAccessContext(
            [AgenticCommerceConfig::SCOPE_CATALOG_READ],
            $companyUserTransfer->getCustomerOrFail(),
            $companyUserTransfer,
            static::MCP_RESOURCE_NAME,
        );
        $this->tester->stubSearchResult([]);

        // Act
        $response = $this->tester->callMcpTool(static::TOOL_SEARCH_PRODUCTS, [static::ARGUMENT_QUERY => 'camera']);

        // Assert
        $this->assertSame(Response::HTTP_OK, $this->tester->grabToolResult(AgenticCommerceMcpHelper::KEY_STATUS), (string)$response->getContent());
    }

    public function testGivenATokenWithoutCatalogReadWhenSearchingProductsThenAccessIsDenied(): void
    {
        // Arrange
        $this->tester->haveDelegatedAccessContext([AgenticCommerceConfig::SCOPE_CART_READ], resourceName: static::MCP_RESOURCE_NAME);

        // Act
        $response = $this->tester->callMcpTool(static::TOOL_SEARCH_PRODUCTS, [static::ARGUMENT_QUERY => 'camera']);

        // Assert
        $this->assertSame(Response::HTTP_FORBIDDEN, $response->getStatusCode(), (string)$response->getContent());
        $this->assertSame($this->buildInsufficientScopeChallenge(AgenticCommerceConfig::SCOPE_CATALOG_READ), $response->headers->get(static::HEADER_WWW_AUTHENTICATE));
    }

    public function testGivenATokenWithoutCatalogReadWhenGettingAProductThenAccessIsDenied(): void
    {
        // Arrange
        $this->tester->haveDelegatedAccessContext([AgenticCommerceConfig::SCOPE_CART_READ], resourceName: static::MCP_RESOURCE_NAME);

        // Act
        $response = $this->tester->callMcpTool(static::TOOL_GET_PRODUCT, [static::ARGUMENT_SKU => '001']);

        // Assert
        $this->assertSame(Response::HTTP_FORBIDDEN, $response->getStatusCode(), (string)$response->getContent());
        $this->assertSame($this->buildInsufficientScopeChallenge(AgenticCommerceConfig::SCOPE_CATALOG_READ), $response->headers->get(static::HEADER_WWW_AUTHENTICATE));
    }

    public function testGivenAnAddressOfTheBusinessUnitWhenGettingTheCompanyContextThenTheAddressesOfThePrincipalAreReturned(): void
    {
        // Arrange
        $companyUserTransfer = $this->tester->haveCompanyUserWithBusinessUnit();
        $companyUnitAddressTransfer = $this->tester->haveBusinessUnitAddress($companyUserTransfer);
        $this->tester->haveDelegatedAccessContext(
            [AgenticCommerceConfig::SCOPE_COMPANY_READ],
            $companyUserTransfer->getCustomerOrFail(),
            $companyUserTransfer,
            static::MCP_RESOURCE_NAME,
        );

        // Act
        $response = $this->tester->callMcpTool(static::TOOL_GET_COMPANY_CONTEXT);

        // Assert
        $this->assertSame(Response::HTTP_OK, $this->tester->grabToolResult(AgenticCommerceMcpHelper::KEY_STATUS), (string)$response->getContent());
        $addressAttributes = $this->tester->grabIncludedAttributes($this->tester->grabToolResult(AgenticCommerceMcpHelper::KEY_DATA), 'company-business-unit-addresses');
        $this->assertSame([$companyUnitAddressTransfer->getAddress1OrFail()], array_column($addressAttributes, 'address1'));
    }

    public function testGivenOnlyCatalogReadWhenGettingTheCompanyContextThenAccessIsDeniedForCompanyRead(): void
    {
        // Arrange
        $companyUserTransfer = $this->tester->haveCompanyUserWithBusinessUnit();
        $this->tester->haveDelegatedAccessContext(
            [AgenticCommerceConfig::SCOPE_CATALOG_READ],
            $companyUserTransfer->getCustomerOrFail(),
            $companyUserTransfer,
            static::MCP_RESOURCE_NAME,
        );

        // Act
        $response = $this->tester->callMcpTool(static::TOOL_GET_COMPANY_CONTEXT);

        // Assert
        $this->assertSame(Response::HTTP_FORBIDDEN, $response->getStatusCode(), (string)$response->getContent());
        $this->assertSame($this->buildInsufficientScopeChallenge(AgenticCommerceConfig::SCOPE_COMPANY_READ), $response->headers->get(static::HEADER_WWW_AUTHENTICATE));
    }

    protected function buildInsufficientScopeChallenge(string $scope): string
    {
        return sprintf(
            'Bearer resource_metadata="%s", error="insufficient_scope", scope="%s"',
            $this->tester->getGlueStorefrontUrl(static::METADATA_PATH_PREFIX . AgenticCommerceMcpHelper::MCP_PATH),
            $scope,
        );
    }
}
