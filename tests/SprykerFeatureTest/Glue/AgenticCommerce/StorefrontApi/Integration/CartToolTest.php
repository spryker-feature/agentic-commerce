<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeatureTest\Glue\AgenticCommerce\StorefrontApi\Integration;

use Generated\Shared\Transfer\CompanyUserTransfer;
use Generated\Shared\Transfer\QuoteTransfer;
use SprykerFeature\Shared\AgenticCommerce\AgenticCommerceConfig;
use SprykerFeatureTest\Glue\AgenticCommerce\StorefrontApi\AgenticCommerceApiIntegrationTester;
use SprykerFeatureTest\Glue\AgenticCommerce\StorefrontApi\Helper\AgenticCommerceMcpHelper;
use SprykerTest\ApiPlatform\Test\StorefrontApiTestCase;
use Symfony\Component\HttpFoundation\Response;

/**
 * The read tools `get_cart` (scope `cart:read`) and `get_order` (scope `order:read`) run on `/mcp` for the delegated principal: they check their scope first, then
 * read the cart or the order through the storefront operation behind them, which finds only what the principal owns.
 *
 * Auto-generated group annotations
 *
 * @group SprykerFeatureTest
 * @group Glue
 * @group AgenticCommerce
 * @group StorefrontApi
 * @group Integration
 * @group CartToolTest
 * Add your own group annotations below this line
 */
class CartToolTest extends StorefrontApiTestCase
{
    protected const string TOOL_GET_CART = 'get_cart';

    protected const string TOOL_GET_ORDER = 'get_order';

    protected const string ARGUMENT_CART_UUID = 'cartUuid';

    protected const string ARGUMENT_ORDER_REFERENCE = 'orderReference';

    protected const string KEY_INCLUDED = 'included';

    protected const string KEY_ATTRIBUTES = 'attributes';

    protected const string KEY_ID = 'id';

    protected const string KEY_TYPE = 'type';

    protected const string KEY_SKU = 'sku';

    protected const string KEY_ORDER_REFERENCE = 'order_reference';

    protected const string KEY_ITEMS = 'items';

    protected const string RESOURCE_TYPE_ITEMS = 'items';

    protected const string MCP_RESOURCE_NAME = 'mcp';

    protected const string OMS_PROCESS_NAME = 'Test01';

    protected const string METADATA_PATH_PREFIX = '/.well-known/oauth-protected-resource';

    protected const string HEADER_WWW_AUTHENTICATE = 'WWW-Authenticate';

    /**
     * Above the store's hard minimum order value of the demo data (DE, EUR: 4000), below its hard maximum.
     */
    protected const int ORDER_AMOUNT = 5000;

    protected AgenticCommerceApiIntegrationTester $tester;

    public function testGivenACartOfThePrincipalWhenGettingItThenTheCartWithItsLinesIsReturned(): void
    {
        // Arrange
        $companyUserTransfer = $this->tester->havePublishedCompanyUser();
        $this->haveCartConsent($companyUserTransfer);
        $quoteTransfer = $this->tester->haveCheckoutReadyQuote($companyUserTransfer, static::ORDER_AMOUNT);

        // Act
        $response = $this->tester->callMcpTool(static::TOOL_GET_CART, [static::ARGUMENT_CART_UUID => $quoteTransfer->getUuidOrFail()]);

        // Assert
        $this->assertSame(Response::HTTP_OK, $this->tester->grabToolResult(AgenticCommerceMcpHelper::KEY_STATUS), (string)$response->getContent());
        $data = $this->tester->grabToolResult(AgenticCommerceMcpHelper::KEY_DATA);
        $this->assertSame($quoteTransfer->getUuidOrFail(), $data[AgenticCommerceMcpHelper::KEY_DATA][static::KEY_ID]);
        $this->assertSame([$this->getFirstSku($quoteTransfer)], $this->grabLineSkus($data));
    }

    public function testGivenTheCartOfAnotherCustomerWhenGettingTheCartThenTheResultIsNotOkAndHasNoneOfItsLines(): void
    {
        // Arrange
        $companyUserTransfer = $this->tester->havePublishedCompanyUser();
        $otherQuoteTransfer = $this->tester->haveCheckoutReadyQuote($this->tester->haveCompanyUserWithBusinessUnit(), static::ORDER_AMOUNT);
        $this->haveCartConsent($companyUserTransfer);

        // Act
        $response = $this->tester->callMcpTool(static::TOOL_GET_CART, [static::ARGUMENT_CART_UUID => $otherQuoteTransfer->getUuidOrFail()]);

        // Assert
        $this->assertSame(Response::HTTP_NOT_FOUND, $this->tester->grabToolResult(AgenticCommerceMcpHelper::KEY_STATUS), (string)$response->getContent());
        $this->assertFalse($this->tester->grabToolResult(AgenticCommerceMcpHelper::KEY_OK));
        $this->assertStringNotContainsString($this->getFirstSku($otherQuoteTransfer), (string)$response->getContent());
    }

    public function testGivenACartUuidWithAPathWhenGettingTheCartThenTheResultIs400(): void
    {
        // Arrange
        $this->haveCartConsent($this->tester->havePublishedCompanyUser());

        // Act
        $this->tester->callMcpTool(static::TOOL_GET_CART, [static::ARGUMENT_CART_UUID => '../orders']);

        // Assert
        $this->assertSame(Response::HTTP_BAD_REQUEST, $this->tester->grabToolResult(AgenticCommerceMcpHelper::KEY_STATUS));
        $this->assertFalse($this->tester->grabToolResult(AgenticCommerceMcpHelper::KEY_OK));
    }

    public function testGivenATokenWithoutCartReadWhenGettingTheCartThenAccessIsDenied(): void
    {
        // Arrange
        $this->tester->haveDelegatedAccessContext([AgenticCommerceConfig::SCOPE_CATALOG_READ], resourceName: static::MCP_RESOURCE_NAME);

        // Act
        $response = $this->tester->callMcpTool(static::TOOL_GET_CART);

        // Assert
        $this->assertSame(Response::HTTP_FORBIDDEN, $response->getStatusCode(), (string)$response->getContent());
        $this->assertSame($this->buildInsufficientScopeChallenge(AgenticCommerceConfig::SCOPE_CART_READ), $response->headers->get(static::HEADER_WWW_AUTHENTICATE));
    }

    public function testGivenAnOrderOfThePrincipalWhenGettingItThenTheOrderWithItsLinesIsReturned(): void
    {
        // Arrange
        $companyUserTransfer = $this->tester->havePublishedCompanyUser();
        $this->haveOrderConsent($companyUserTransfer);
        $quoteTransfer = $this->tester->haveCheckoutReadyQuote($companyUserTransfer, static::ORDER_AMOUNT);
        $orderReference = $this->haveOrder($quoteTransfer);

        // Act
        $response = $this->tester->callMcpTool(static::TOOL_GET_ORDER, [static::ARGUMENT_ORDER_REFERENCE => $orderReference]);

        // Assert
        $this->assertSame(Response::HTTP_OK, $this->tester->grabToolResult(AgenticCommerceMcpHelper::KEY_STATUS), (string)$response->getContent());
        $orderAttributes = $this->tester->grabToolResult(AgenticCommerceMcpHelper::KEY_DATA)[AgenticCommerceMcpHelper::KEY_DATA][static::KEY_ATTRIBUTES];
        $this->assertSame($orderReference, $orderAttributes[static::KEY_ORDER_REFERENCE]);
        $this->assertSame([$this->getFirstSku($quoteTransfer)], array_column($orderAttributes[static::KEY_ITEMS], static::KEY_SKU));
    }

    public function testGivenTheOrderOfAnotherCustomerWhenGettingTheOrderThenTheResultIsNotOkAndHasNoneOfItsData(): void
    {
        // Arrange
        $otherCompanyUserTransfer = $this->tester->haveCompanyUserWithBusinessUnit();
        $otherQuoteTransfer = $this->tester->haveCheckoutReadyQuote($otherCompanyUserTransfer, static::ORDER_AMOUNT);
        $otherOrderReference = $this->haveOrder($otherQuoteTransfer);
        $this->haveOrderConsent($this->tester->havePublishedCompanyUser());

        // Act
        $response = $this->tester->callMcpTool(static::TOOL_GET_ORDER, [static::ARGUMENT_ORDER_REFERENCE => $otherOrderReference]);

        // Assert
        $this->assertSame(Response::HTTP_NOT_FOUND, $this->tester->grabToolResult(AgenticCommerceMcpHelper::KEY_STATUS), (string)$response->getContent());
        $this->assertFalse($this->tester->grabToolResult(AgenticCommerceMcpHelper::KEY_OK));
        $this->assertStringNotContainsString($this->getFirstSku($otherQuoteTransfer), (string)$response->getContent());
    }

    public function testGivenAnOrderReferenceWithAnEncodedSlashWhenGettingTheOrderThenTheResultIs400(): void
    {
        // Arrange
        $this->haveOrderConsent($this->tester->havePublishedCompanyUser());

        // Act
        $this->tester->callMcpTool(static::TOOL_GET_ORDER, [static::ARGUMENT_ORDER_REFERENCE => 'DE--1%2Fitems']);

        // Assert
        $this->assertSame(Response::HTTP_BAD_REQUEST, $this->tester->grabToolResult(AgenticCommerceMcpHelper::KEY_STATUS));
        $this->assertFalse($this->tester->grabToolResult(AgenticCommerceMcpHelper::KEY_OK));
    }

    public function testGivenATokenWithCartReadButWithoutOrderReadWhenGettingAnOrderThenAccessIsDeniedForOrderRead(): void
    {
        // Arrange
        $this->tester->haveDelegatedAccessContext([AgenticCommerceConfig::SCOPE_CART_READ], resourceName: static::MCP_RESOURCE_NAME);

        // Act
        $response = $this->tester->callMcpTool(static::TOOL_GET_ORDER, [static::ARGUMENT_ORDER_REFERENCE => 'DE--1']);

        // Assert
        $this->assertSame(Response::HTTP_FORBIDDEN, $response->getStatusCode(), (string)$response->getContent());
        $this->assertSame($this->buildInsufficientScopeChallenge(AgenticCommerceConfig::SCOPE_ORDER_READ), $response->headers->get(static::HEADER_WWW_AUTHENTICATE));
    }

    /**
     * A sub-request rebuilds the company user from company-user storage, so the company user must be published.
     */
    protected function haveCartConsent(CompanyUserTransfer $companyUserTransfer): void
    {
        $this->tester->haveDelegatedAccessContext(
            [AgenticCommerceConfig::SCOPE_CART_READ],
            $companyUserTransfer->getCustomerOrFail(),
            $companyUserTransfer,
            static::MCP_RESOURCE_NAME,
        );
    }

    /**
     * A sub-request rebuilds the company user from company-user storage, so the company user must be published.
     */
    protected function haveOrderConsent(CompanyUserTransfer $companyUserTransfer): void
    {
        $this->tester->haveDelegatedAccessContext(
            [AgenticCommerceConfig::SCOPE_ORDER_READ],
            $companyUserTransfer->getCustomerOrFail(),
            $companyUserTransfer,
            static::MCP_RESOURCE_NAME,
        );
    }

    protected function haveOrder(QuoteTransfer $quoteTransfer): string
    {
        $this->tester->configureTestStateMachine([static::OMS_PROCESS_NAME]);

        return $this->tester->haveOrderFromQuote($quoteTransfer, static::OMS_PROCESS_NAME)->getOrderReferenceOrFail();
    }

    protected function buildInsufficientScopeChallenge(string $scope): string
    {
        return sprintf(
            'Bearer resource_metadata="%s", error="insufficient_scope", scope="%s"',
            $this->tester->getGlueStorefrontUrl(static::METADATA_PATH_PREFIX . AgenticCommerceMcpHelper::MCP_PATH),
            $scope,
        );
    }

    protected function getFirstSku(QuoteTransfer $quoteTransfer): string
    {
        return $quoteTransfer->getItems()->offsetGet(0)->getSkuOrFail();
    }

    /**
     * @param array<string, mixed> $data
     *
     * @return list<string>
     */
    protected function grabLineSkus(array $data): array
    {
        $skus = [];

        foreach ($data[static::KEY_INCLUDED] ?? [] as $resource) {
            if (($resource[static::KEY_TYPE] ?? null) === static::RESOURCE_TYPE_ITEMS) {
                $skus[] = $resource[static::KEY_ATTRIBUTES][static::KEY_SKU] ?? null;
            }
        }

        return $skus;
    }
}
