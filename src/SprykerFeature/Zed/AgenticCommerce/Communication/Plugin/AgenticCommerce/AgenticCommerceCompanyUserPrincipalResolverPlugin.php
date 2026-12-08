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
class AgenticCommerceCompanyUserPrincipalResolverPlugin extends AbstractPlugin implements AgenticCommercePrincipalResolverPluginInterface
{
    /**
     * {@inheritDoc}
     * - Returns `company_user`.
     *
     * @api
     */
    public function getPrincipalType(): string
    {
        return AgenticCommerceConfig::PRINCIPAL_TYPE_COMPANY_USER;
    }

    /**
     * {@inheritDoc}
     * - Returns the active company users of the customer as principals, identified by company user uuid.
     * - Leaves out company users whose company is not active or not approved.
     *
     * @api
     */
    public function getPrincipalCandidates(CustomerTransfer $customerTransfer): AgenticCommercePrincipalCollectionTransfer
    {
        return $this->getBusinessFactory()->createCompanyUserPrincipalResolver()->getPrincipalCandidates($customerTransfer);
    }

    /**
     * {@inheritDoc}
     * - Returns the OAuth company user identifier (`CompanyUserIdentifierTransfer`) of the company user, or `null` for a company user of another customer.
     *
     * @api
     */
    public function buildPrincipalIdentifier(AgenticCommercePrincipalTransfer $agenticCommercePrincipalTransfer): ?string
    {
        return $this->getBusinessFactory()->createCompanyUserPrincipalResolver()->buildPrincipalIdentifier($agenticCommercePrincipalTransfer);
    }

    /**
     * {@inheritDoc}
     * - Returns `true` while the company user and its company are active, the company is approved and the company user still belongs to the customer.
     *
     * @api
     */
    public function isPrincipalActive(AgenticCommercePrincipalTransfer $agenticCommercePrincipalTransfer): bool
    {
        return $this->getBusinessFactory()->createCompanyUserPrincipalResolver()->isPrincipalActive($agenticCommercePrincipalTransfer);
    }
}
