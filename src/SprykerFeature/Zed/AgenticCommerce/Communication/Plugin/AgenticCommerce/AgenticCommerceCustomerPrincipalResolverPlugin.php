<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeature\Zed\AgenticCommerce\Communication\Plugin\AgenticCommerce;

use Generated\Shared\Transfer\AgenticCommercePrincipalCollectionTransfer;
use Generated\Shared\Transfer\AgenticCommercePrincipalTransfer;
use Generated\Shared\Transfer\CustomerTransfer;
use Spryker\Zed\Kernel\Communication\AbstractPlugin;
use SprykerFeature\Shared\AgenticCommerce\AgenticCommerceConfig;
use SprykerFeature\Zed\AgenticCommerce\Dependency\Plugin\AgenticCommercePrincipalResolverPluginInterface;

/**
 * @method \SprykerFeature\Zed\AgenticCommerce\Business\AgenticCommerceBusinessFactory getBusinessFactory()
 * @method \SprykerFeature\Zed\AgenticCommerce\Communication\AgenticCommerceCommunicationFactory getFactory()
 */
class AgenticCommerceCustomerPrincipalResolverPlugin extends AbstractPlugin implements AgenticCommercePrincipalResolverPluginInterface
{
    /**
     * {@inheritDoc}
     * - Returns `customer`.
     *
     * @api
     */
    public function getPrincipalType(): string
    {
        return AgenticCommerceConfig::PRINCIPAL_TYPE_CUSTOMER;
    }

    /**
     * {@inheritDoc}
     * - Returns exactly the customer as principal.
     *
     * @api
     */
    public function getPrincipalCandidates(CustomerTransfer $customerTransfer): AgenticCommercePrincipalCollectionTransfer
    {
        return $this->getBusinessFactory()->createCustomerPrincipalResolver()->getPrincipalCandidates($customerTransfer);
    }

    /**
     * {@inheritDoc}
     * - Returns the OAuth customer identifier (`CustomerIdentifierTransfer`), without company user or permissions.
     *
     * @api
     */
    public function buildPrincipalIdentifier(AgenticCommercePrincipalTransfer $agenticCommercePrincipalTransfer): ?string
    {
        return $this->getBusinessFactory()->createCustomerPrincipalResolver()->buildPrincipalIdentifier($agenticCommercePrincipalTransfer);
    }

    /**
     * {@inheritDoc}
     * - Returns `true` while the customer exists and is not anonymized.
     *
     * @api
     */
    public function isPrincipalActive(AgenticCommercePrincipalTransfer $agenticCommercePrincipalTransfer): bool
    {
        return $this->getBusinessFactory()->createCustomerPrincipalResolver()->isPrincipalActive($agenticCommercePrincipalTransfer);
    }
}
