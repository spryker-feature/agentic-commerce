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

class AgenticCommercePrincipalScopeProviderPlugin extends AbstractPlugin implements AgenticCommerceScopeProviderPluginInterface
{
    protected const string GLOSSARY_KEY = 'agentic_commerce.scope.agentic-commerce.principal-read';

    /**
     * {@inheritDoc}
     * - Declares the scope `agentic-commerce:principal-read` of the principal resource.
     *
     * @api
     */
    public function getScopes(): array
    {
        return [
            (new AgenticCommerceScopeTransfer())
                ->setName(AgenticCommerceConfig::SCOPE_PRINCIPAL_READ)
                ->setGlossaryKey(static::GLOSSARY_KEY),
        ];
    }
}
