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
 * The tool `update_cart` runs on `/mcp` for the delegated principal: it needs the scope `cart:write` and the etag that `get_cart`
 * returned, and it changes only a cart of the principal.
 *
 * Auto-generated group annotations
 *
 * @group SprykerFeatureTest
 * @group Glue
 * @group AgenticCommerce
 * @group StorefrontApi
 * @group Integration
 * @group UpdateCartToolTest
 * Add your own group annotations below this line
 */
class UpdateCartToolTest extends StorefrontApiTestCase
{
    protected const string TOOL_GET_CART = 'get_cart';

    protected const string TOOL_UPDATE_CART = 'update_cart';

    protected const string ARGUMENT_CART_UUID = 'cartUuid';

    protected const string ARGUMENT_ETAG = 'etag';

    protected const string ARGUMENT_ITEMS = 'items';

    protected const string ARGUMENT_REMOVE_SKUS = 'removeSkus';

    protected const string KEY_ETAG = 'etag';

    protected const string KEY_INCLUDED = 'included';

    protected const string KEY_TYPE = 'type';

    protected const string KEY_ATTRIBUTES = 'attributes';

    protected const string KEY_SKU = 'sku';

    protected const string RESOURCE_TYPE_ITEMS = 'items';

    protected const string MCP_RESOURCE_NAME = 'mcp';

    protected const string METADATA_PATH_PREFIX = '/.well-known/oauth-protected-resource';

    protected const string HEADER_WWW_AUTHENTICATE = 'WWW-Authenticate';

    protected const string OUTDATED_ETAG = 'outdated';

    /**
     * Above the store's hard minimum order value of the demo data (DE, EUR: 4000), below its hard maximum.
     */
    protected const int ORDER_AMOUNT = 5000;

    protected AgenticCommerceApiIntegrationTester $tester;

    public function testGivenTheEtagOfTheCartWhenAddingTheSkuOfAnItemAgainThenTheResultIsOkAndHasANewEtag(): void
    {
        // Arrange
        $companyUserTransfer = $this->tester->havePublishedCompanyUser();
        $this->haveCartConsent($companyUserTransfer);
        $quoteTransfer = $this->tester->haveCheckoutReadyQuote($companyUserTransfer, static::ORDER_AMOUNT);
        $etag = $this->grabEtagOfCart($quoteTransfer);

        // Act
        $response = $this->tester->callMcpTool(static::TOOL_UPDATE_CART, [
            static::ARGUMENT_CART_UUID => $quoteTransfer->getUuidOrFail(),
            static::ARGUMENT_ETAG => $etag,
            static::ARGUMENT_ITEMS => [['sku' => $this->getFirstSku($quoteTransfer), 'quantity' => 1]],
        ]);

        // Assert
        $this->assertSame(Response::HTTP_OK, $this->tester->grabToolResult(AgenticCommerceMcpHelper::KEY_STATUS), (string)$response->getContent());
        $this->assertNotSame($etag, $this->tester->grabToolResult(AgenticCommerceMcpHelper::KEY_DATA)[static::KEY_ETAG]);
    }

    public function testGivenTheEtagOfTheCartWhenRemovingTheSkuOfAnItemThenTheResultIsOkAndTheCartHasNoLineWithThatSku(): void
    {
        // Arrange
        $companyUserTransfer = $this->tester->havePublishedCompanyUser();
        $this->haveCartConsent($companyUserTransfer);
        $quoteTransfer = $this->tester->haveCheckoutReadyQuote($companyUserTransfer, static::ORDER_AMOUNT);
        $etag = $this->grabEtagOfCart($quoteTransfer);
        $sku = $this->getFirstSku($quoteTransfer);

        // Act
        $response = $this->tester->callMcpTool(static::TOOL_UPDATE_CART, [
            static::ARGUMENT_CART_UUID => $quoteTransfer->getUuidOrFail(),
            static::ARGUMENT_ETAG => $etag,
            static::ARGUMENT_REMOVE_SKUS => [$sku],
        ]);

        // Assert
        $this->assertSame(Response::HTTP_OK, $this->tester->grabToolResult(AgenticCommerceMcpHelper::KEY_STATUS), (string)$response->getContent());
        $this->assertNotContains($sku, $this->grabSkusOfCart($quoteTransfer));
    }

    public function testGivenAnOutdatedEtagWhenUpdatingTheCartThenTheResultIs412AndHasTheCurrentEtag(): void
    {
        // Arrange
        $companyUserTransfer = $this->tester->havePublishedCompanyUser();
        $this->haveCartConsent($companyUserTransfer);
        $quoteTransfer = $this->tester->haveCheckoutReadyQuote($companyUserTransfer, static::ORDER_AMOUNT);
        $etag = $this->grabEtagOfCart($quoteTransfer);

        // Act
        $this->tester->callMcpTool(static::TOOL_UPDATE_CART, [
            static::ARGUMENT_CART_UUID => $quoteTransfer->getUuidOrFail(),
            static::ARGUMENT_ETAG => static::OUTDATED_ETAG,
            static::ARGUMENT_REMOVE_SKUS => [$this->getFirstSku($quoteTransfer)],
        ]);

        // Assert
        $this->assertFalse($this->tester->grabToolResult(AgenticCommerceMcpHelper::KEY_OK));
        $this->assertSame(Response::HTTP_PRECONDITION_FAILED, $this->tester->grabToolResult(AgenticCommerceMcpHelper::KEY_STATUS));
        $this->assertSame($etag, $this->tester->grabToolResult(AgenticCommerceMcpHelper::KEY_DATA)[static::KEY_ETAG]);
    }

    public function testGivenTheCartOfAnotherCustomerWhenUpdatingTheCartThenTheResultIsNotOk(): void
    {
        // Arrange
        $this->haveCartConsent($this->tester->havePublishedCompanyUser());
        $otherQuoteTransfer = $this->tester->haveCheckoutReadyQuote($this->tester->haveCompanyUserWithBusinessUnit(), static::ORDER_AMOUNT);

        // Act
        $response = $this->tester->callMcpTool(static::TOOL_UPDATE_CART, [
            static::ARGUMENT_CART_UUID => $otherQuoteTransfer->getUuidOrFail(),
            static::ARGUMENT_ETAG => static::OUTDATED_ETAG,
            static::ARGUMENT_REMOVE_SKUS => [$this->getFirstSku($otherQuoteTransfer)],
        ]);

        // Assert
        $this->assertFalse($this->tester->grabToolResult(AgenticCommerceMcpHelper::KEY_OK), (string)$response->getContent());
        $this->assertContains($this->tester->grabToolResult(AgenticCommerceMcpHelper::KEY_STATUS), [Response::HTTP_FORBIDDEN, Response::HTTP_NOT_FOUND]);
    }

    public function testGivenATokenWithoutTheCartWriteScopeWhenCallingUpdateCartThenTheResponseIs403InsufficientScope(): void
    {
        // Arrange
        $this->tester->haveDelegatedAccessContext([AgenticCommerceConfig::SCOPE_CART_READ], resourceName: static::MCP_RESOURCE_NAME);

        // Act
        $response = $this->tester->callMcpTool(static::TOOL_UPDATE_CART);

        // Assert
        $this->assertSame(Response::HTTP_FORBIDDEN, $response->getStatusCode(), (string)$response->getContent());
        $this->assertSame(
            sprintf(
                'Bearer resource_metadata="%s", error="insufficient_scope", scope="%s"',
                $this->tester->getGlueStorefrontUrl(static::METADATA_PATH_PREFIX . AgenticCommerceMcpHelper::MCP_PATH),
                AgenticCommerceConfig::SCOPE_CART_WRITE,
            ),
            $response->headers->get(static::HEADER_WWW_AUTHENTICATE),
        );
    }

    /**
     * A sub-request rebuilds the company user from company-user storage, so the company user must be published.
     */
    protected function haveCartConsent(CompanyUserTransfer $companyUserTransfer): void
    {
        $this->tester->haveDelegatedAccessContext(
            [AgenticCommerceConfig::SCOPE_CART_READ, AgenticCommerceConfig::SCOPE_CART_WRITE],
            $companyUserTransfer->getCustomerOrFail(),
            $companyUserTransfer,
            static::MCP_RESOURCE_NAME,
        );
    }

    protected function grabEtagOfCart(QuoteTransfer $quoteTransfer): string
    {
        $this->tester->callMcpTool(static::TOOL_GET_CART, [static::ARGUMENT_CART_UUID => $quoteTransfer->getUuidOrFail()]);

        return $this->tester->grabToolResult(AgenticCommerceMcpHelper::KEY_DATA)[static::KEY_ETAG];
    }

    /**
     * @return list<string>
     */
    protected function grabSkusOfCart(QuoteTransfer $quoteTransfer): array
    {
        $this->tester->callMcpTool(static::TOOL_GET_CART, [static::ARGUMENT_CART_UUID => $quoteTransfer->getUuidOrFail()]);
        $includedResources = $this->tester->grabToolResult(AgenticCommerceMcpHelper::KEY_DATA)[static::KEY_INCLUDED] ?? [];
        $itemResources = array_filter(
            $includedResources,
            static fn (array $includedResource): bool => $includedResource[static::KEY_TYPE] === static::RESOURCE_TYPE_ITEMS,
        );

        return array_values(array_map(
            static fn (array $itemResource): string => $itemResource[static::KEY_ATTRIBUTES][static::KEY_SKU],
            $itemResources,
        ));
    }

    protected function getFirstSku(QuoteTransfer $quoteTransfer): string
    {
        return $quoteTransfer->getItems()->offsetGet(0)->getSkuOrFail();
    }
}
