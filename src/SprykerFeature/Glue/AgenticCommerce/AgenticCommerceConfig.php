<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeature\Glue\AgenticCommerce;

use Spryker\Glue\Kernel\AbstractBundleConfig;

/**
 * @method \SprykerFeature\Shared\AgenticCommerce\AgenticCommerceConfig getSharedConfig()
 */
class AgenticCommerceConfig extends AbstractBundleConfig
{
    /**
     * @uses \Spryker\Glue\CustomersRestApi\Api\Storefront\EventSubscriber\CustomerIdentityRequestSubscriber::ATTRIBUTE_CUSTOMER_REFERENCE
     */
    public const string ATTRIBUTE_CUSTOMER_REFERENCE = 'customerReference';

    /**
     * @uses \Spryker\Glue\CustomersRestApi\Api\Storefront\EventSubscriber\CustomerIdentityRequestSubscriber::ATTRIBUTE_ID_CUSTOMER
     */
    public const string ATTRIBUTE_ID_CUSTOMER = 'idCustomer';

    public const string ATTRIBUTE_REFUSED_MCP_TOOL = '_agentic_commerce_refused_mcp_tool';

    public const string ATTRIBUTE_MISSING_SCOPE = '_agentic_commerce_missing_scope';

    protected const string FIREWALL_NAME = 'agentic_commerce';

    protected const int UPDATE_CART_MAX_ITEMS = 50;

    protected const int UPDATE_CART_MAX_QUANTITY = 1000;

    /**
     * Specification:
     * - Returns whether delegated access is switched on, as `\SprykerFeature\Shared\AgenticCommerce\AgenticCommerceConfig::isConfigured()` decides.
     * - While it is off, the protocol endpoints answer `404`.
     *
     * @api
     */
    public function isConfigured(): bool
    {
        return $this->getSharedConfig()->isConfigured();
    }

    /**
     * Specification:
     * - Returns the OAuth issuer identifier of the delegated access authorization server; protected resource metadata names it in `authorization_servers` (RFC 9728 section 2).
     *
     * @api
     */
    public function getIssuer(): string
    {
        return $this->getSharedConfig()->getIssuer();
    }

    /**
     * Specification:
     * - Returns the canonical URI of the delegated access resource; its path names the protected resource metadata document (RFC 9728, OAuth 2.0 Protected Resource Metadata, section 3.1).
     *
     * @api
     */
    public function getResourceUri(): string
    {
        return $this->getSharedConfig()->getResourceUri();
    }

    /**
     * Specification:
     * - Returns the URL of the protected resource metadata document that `401` and `403` answers advertise in `WWW-Authenticate` (RFC 9728, section 5.1).
     *
     * @api
     */
    public function getProtectedResourceMetadataUrl(): string
    {
        return $this->getSharedConfig()->getProtectedResourceMetadataUrl();
    }

    /**
     * Specification:
     * - Returns the name of the Glue storefront firewall that authenticates delegated access tokens.
     * - The project security configuration must declare the firewall under this name.
     *
     * @api
     */
    public function getFirewallName(): string
    {
        return static::FIREWALL_NAME;
    }

    /**
     * Specification:
     * - Returns whether a Client ID Metadata Document (CIMD) URL is accepted as `client_id`.
     *
     * @api
     */
    public function isClientIdMetadataDocumentEnabled(): bool
    {
        return $this->getSharedConfig()->isClientIdMetadataDocumentEnabled();
    }

    /**
     * Specification:
     * - Returns whether the Dynamic Client Registration (DCR) endpoint accepts registrations.
     *
     * @api
     */
    public function isDynamicClientRegistrationEnabled(): bool
    {
        return $this->getSharedConfig()->isDynamicClientRegistrationEnabled();
    }

    /**
     * Specification:
     * - Returns the maximum size in bytes of a Dynamic Client Registration (DCR) request body; a larger body is refused before Zed is called.
     *
     * @api
     */
    public function getDynamicClientRegistrationRequestMaxBytes(): int
    {
        return $this->getSharedConfig()->getClientMetadataMaxBytes();
    }

    /**
     * Specification:
     * - Returns the seconds a valid consent check of Zed stays in the consent cache; `0` switches the cache off.
     *
     * @api
     */
    public function getConsentCacheTtlSeconds(): int
    {
        return $this->getSharedConfig()->getConsentCacheTtlSeconds();
    }

    /**
     * Specification:
     * - Returns the storefront URL that redeems a cart hand-off token, as `\SprykerFeature\Shared\AgenticCommerce\AgenticCommerceConfig::getCartHandoffUrl()` builds it.
     *
     * @api
     */
    public function getCartHandoffUrl(string $token): string
    {
        return $this->getSharedConfig()->getCartHandoffUrl($token);
    }

    /**
     * Specification:
     * - Returns the attributes per resource type that the company context tool returns to the agent; every other attribute is dropped and every kept text is sanitized.
     *
     * @api
     *
     * @return array<string, array<int|string, mixed>>
     */
    public function getCompanyContextResultShape(): array
    {
        return [
            'company-users' => ['isActive', 'isDefault'],
            'companies' => ['uuid', 'name', 'status'],
            'company-business-units' => ['uuid', 'name', 'email', 'phone'],
            'company-business-unit-addresses' => ['uuid', 'address1', 'address2', 'address3', 'zipCode', 'city', 'iso2Code', 'phone'],
        ];
    }

    /**
     * Specification:
     * - Returns the attributes per resource type that the product search tool returns to the agent; every other attribute is dropped and every kept text is sanitized.
     *
     * @api
     *
     * @return array<string, array<int|string, mixed>>
     */
    public function getProductSearchResultShape(): array
    {
        return [
            'catalog-search' => ['abstractProducts' => ['abstractSku', 'abstractName', 'price']],
        ];
    }

    /**
     * Specification:
     * - Returns the attributes per resource type that the product tool returns to the agent; every other attribute is dropped and every kept text is sanitized.
     *
     * @api
     *
     * @return array<string, array<int|string, mixed>>
     */
    public function getProductResultShape(): array
    {
        return [
            'abstract-products' => ['sku', 'name', 'description', 'attributes', 'attributeMap' => ['product_concrete_ids']],
            'abstract-product-prices' => ['price', 'prices'],
            'abstract-product-availabilities' => ['availability', 'quantity'],
        ];
    }

    /**
     * Specification:
     * - Returns the attributes per resource type that the cart read and cart update tools returns to the agent; every other attribute is dropped and every kept text is sanitized.
     *
     * @api
     *
     * @return array<string, array<int|string, mixed>>
     */
    public function getCartResultShape(): array
    {
        return [
            'carts' => ['name', 'currency', 'priceMode', 'isDefault', 'totals' => ['subtotal', 'discountTotal', 'taxTotal', 'expenseTotal', 'grandTotal', 'priceToPay']],
            'items' => ['sku', 'quantity', 'abstractSku', 'calculations' => ['unitPrice', 'sumPrice']],
        ];
    }

    /**
     * Specification:
     * - Returns the attributes per resource type that the order tool returns to the agent; every other attribute is dropped and every kept text is sanitized.
     *
     * @api
     *
     * @return array<string, array<int|string, mixed>>
     */
    public function getOrderResultShape(): array
    {
        return [
            'orders' => [
                'orderReference',
                'createdAt',
                'currencyIsoCode',
                'totals' => ['subtotal', 'discountTotal', 'taxTotal', 'expenseTotal', 'grandTotal'],
                'items' => ['sku', 'name', 'quantity', 'state', 'sumPrice'],
            ],
        ];
    }

    /**
     * Specification:
     * - Returns the maximum number of entries the update cart tool accepts in its `items` argument; the tool refuses a longer list.
     *
     * @api
     */
    public function getUpdateCartMaxItems(): int
    {
        return static::UPDATE_CART_MAX_ITEMS;
    }

    /**
     * Specification:
     * - Returns the maximum quantity the update cart tool adds for one SKU in one call, after entries with the same SKU are merged; the tool refuses a higher quantity.
     *
     * @api
     */
    public function getUpdateCartMaxQuantity(): int
    {
        return static::UPDATE_CART_MAX_QUANTITY;
    }
}
