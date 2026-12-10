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
     * - Declares the scope of the commerce tools: catalog tools need `catalog:read`, the company tool `company:read`, the cart read tool `cart:read`, the order read tool `order:read`, the cart write and hand-off tools `cart:write`.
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
            'get_order' => SharedAgenticCommerceConfig::SCOPE_ORDER_READ,
            'get_cart' => SharedAgenticCommerceConfig::SCOPE_CART_READ,
            'update_cart' => SharedAgenticCommerceConfig::SCOPE_CART_WRITE,
            'get_cart_handoff_link' => SharedAgenticCommerceConfig::SCOPE_CART_WRITE,
            'health-check' => static::NO_SCOPE,
        ];
    }
}
