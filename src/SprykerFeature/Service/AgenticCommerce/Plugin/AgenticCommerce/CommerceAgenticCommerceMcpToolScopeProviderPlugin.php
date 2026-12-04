<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeature\Service\AgenticCommerce\Plugin\AgenticCommerce;

use Spryker\Service\Kernel\AbstractPlugin;
use SprykerFeature\Service\AgenticCommerce\Dependency\Plugin\AgenticCommerceMcpToolScopeProviderPluginInterface;
use SprykerFeature\Shared\AgenticCommerce\AgenticCommerceConfig as SharedAgenticCommerceConfig;

class CommerceAgenticCommerceMcpToolScopeProviderPlugin extends AbstractPlugin implements AgenticCommerceMcpToolScopeProviderPluginInterface
{
    protected const string NO_SCOPE = '';

    /**
     * {@inheritDoc}
     * - Declares the scope of the commerce tools: catalog tools need `catalog:read`, the company tool `company:read`, read tools `cart:read`, cart and quote tools `cart:write`, checkout tools `order:place`.
     * - Declares `health-check`, which the MCP server ships itself, without a scope.
     *
     * @api
     *
     * @return array<string, string>
     */
    public function getToolScopes(): array
    {
        return [
            'get_company_context' => SharedAgenticCommerceConfig::SCOPE_COMPANY_READ,
            'search_products' => SharedAgenticCommerceConfig::SCOPE_CATALOG_READ,
            'get_product' => SharedAgenticCommerceConfig::SCOPE_CATALOG_READ,
            'list_orders' => SharedAgenticCommerceConfig::SCOPE_CART_READ,
            'get_order' => SharedAgenticCommerceConfig::SCOPE_CART_READ,
            'reorder' => SharedAgenticCommerceConfig::SCOPE_CART_WRITE,
            'list_shopping_lists' => SharedAgenticCommerceConfig::SCOPE_CART_READ,
            'add_shopping_list_to_cart' => SharedAgenticCommerceConfig::SCOPE_CART_WRITE,
            'get_cart' => SharedAgenticCommerceConfig::SCOPE_CART_READ,
            'update_cart' => SharedAgenticCommerceConfig::SCOPE_CART_WRITE,
            'get_checkout_options' => SharedAgenticCommerceConfig::SCOPE_ORDER_PLACE,
            'place_order' => SharedAgenticCommerceConfig::SCOPE_ORDER_PLACE,
            'request_approval' => SharedAgenticCommerceConfig::SCOPE_CART_WRITE,
            'get_approval_status' => SharedAgenticCommerceConfig::SCOPE_CART_READ,
            'create_quote_request' => SharedAgenticCommerceConfig::SCOPE_CART_WRITE,
            'get_cart_handoff_link' => SharedAgenticCommerceConfig::SCOPE_CART_WRITE,
            'health-check' => static::NO_SCOPE,
        ];
    }
}
