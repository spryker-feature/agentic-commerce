<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeature\Zed\AgenticCommerce\Dependency\Plugin;

use Generated\Shared\Transfer\AgenticCommercePrincipalCollectionTransfer;
use Generated\Shared\Transfer\AgenticCommercePrincipalTransfer;
use Generated\Shared\Transfer\CustomerTransfer;

/**
 * Use this plugin to let a customer act through a delegated-access consent as a specific principal, for example as one of their company users.
 */
interface AgenticCommercePrincipalResolverPluginInterface
{
    /**
     * Specification:
     * - Returns the principal type this plugin resolves, e.g. `company_user`.
     * - The value is stored in `spy_agentic_commerce_consent.principal_type`.
     *
     * @api
     */
    public function getPrincipalType(): string;

    /**
     * Specification:
     * - Returns the principals the customer may choose on the consent page; empty when this plugin does not apply to the customer.
     * - The resolver stack is first-applicable: the first plugin in stack order that returns at least one principal supplies all candidates.
     * - Every returned principal has `principalType`, `principalReference`, `displayName` and `customerReference` set.
     * - Executed by `AgenticCommerceFacade::getAgenticCommercePrincipalCandidates()` and `AgenticCommerceFacade::createAgenticCommerceConsentCollection()`.
     *
     * @api
     */
    public function getPrincipalCandidates(CustomerTransfer $customerTransfer): AgenticCommercePrincipalCollectionTransfer;

    /**
     * Specification:
     * - Returns the identifier, as JSON, that storefront OAuth tokens carry for this principal, so storefront business logic resolves it unchanged.
     * - Executed by `AgenticCommerceFacade::createAgenticCommerceConsentCollection()`, and on every token issue and token refresh.
     * - Returns `null` when the principal does not exist, does not belong to `AgenticCommercePrincipalTransfer.customerReference` or is not active.
     *
     * @api
     */
    public function buildPrincipalIdentifier(AgenticCommercePrincipalTransfer $agenticCommercePrincipalTransfer): ?string;

    /**
     * Specification:
     * - Returns `true` when the principal still exists, still belongs to the customer and is active.
     * - Executed by `AgenticCommerceFacade::validateAgenticCommerceConsentUsage()` and `AgenticCommerceFacade::getAgenticCommercePrincipalCustomer()`.
     *
     * @api
     */
    public function isPrincipalActive(AgenticCommercePrincipalTransfer $agenticCommercePrincipalTransfer): bool;
}
