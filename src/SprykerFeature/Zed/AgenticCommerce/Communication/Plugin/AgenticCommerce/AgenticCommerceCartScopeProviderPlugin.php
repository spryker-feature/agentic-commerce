<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeature\Zed\AgenticCommerce\Communication\Plugin\AgenticCommerce;

use Generated\Shared\Transfer\AgenticCommerceScopeTransfer;
use Spryker\Zed\Kernel\Communication\AbstractPlugin;
use SprykerFeature\Shared\AgenticCommerce\AgenticCommerceConfig;
use SprykerFeature\Zed\AgenticCommerce\Dependency\Plugin\AgenticCommerceScopeProviderPluginInterface;

class AgenticCommerceCartScopeProviderPlugin extends AbstractPlugin implements AgenticCommerceScopeProviderPluginInterface
{
    /**
     * @var array<string, string>
     */
    protected const array GLOSSARY_KEYS_BY_SCOPE = [
        AgenticCommerceConfig::SCOPE_CART_READ => 'agentic_commerce.scope.cart.read',
        AgenticCommerceConfig::SCOPE_CART_WRITE => 'agentic_commerce.scope.cart.write',
    ];

    /**
     * {@inheritDoc}
     * - Declares the scopes `cart:read` and `cart:write` of the cart tools.
     *
     * @api
     */
    public function getScopes(): array
    {
        $scopeTransfers = [];

        foreach (static::GLOSSARY_KEYS_BY_SCOPE as $scopeName => $glossaryKey) {
            $scopeTransfers[] = (new AgenticCommerceScopeTransfer())
                ->setName($scopeName)
                ->setGlossaryKey($glossaryKey);
        }

        return $scopeTransfers;
    }
}
