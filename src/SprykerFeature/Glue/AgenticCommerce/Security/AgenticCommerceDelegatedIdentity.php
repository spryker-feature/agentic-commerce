<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeature\Glue\AgenticCommerce\Security;

use Generated\Shared\Transfer\AgenticCommerceAccessTokenTransfer;
use Generated\Shared\Transfer\AgenticCommerceConsentTransfer;
use Spryker\ApiPlatform\Security\ApiUser;

class AgenticCommerceDelegatedIdentity extends ApiUser
{
    /**
     * @param list<string> $effectiveScopes
     * @param list<string> $roles
     */
    public function __construct(
        protected readonly AgenticCommerceAccessTokenTransfer $agenticCommerceAccessTokenTransfer,
        protected readonly AgenticCommerceConsentTransfer $agenticCommerceConsentTransfer,
        protected readonly array $effectiveScopes,
        array $roles,
        protected readonly string $resourceName,
        protected readonly string $customerReference
    ) {
        parent::__construct(
            $agenticCommerceAccessTokenTransfer->getSubjectOrFail(),
            $roles,
            $agenticCommerceAccessTokenTransfer->getClientIdOrFail(),
            $agenticCommerceAccessTokenTransfer->getTokenIdentifierOrFail(),
        );
    }

    public function getAgenticCommerceAccessToken(): AgenticCommerceAccessTokenTransfer
    {
        return $this->agenticCommerceAccessTokenTransfer;
    }

    public function getAgenticCommerceConsent(): AgenticCommerceConsentTransfer
    {
        return $this->agenticCommerceConsentTransfer;
    }

    /**
     * @return list<string>
     */
    public function getEffectiveScopes(): array
    {
        return $this->effectiveScopes;
    }

    public function getResourceName(): string
    {
        return $this->resourceName;
    }

    public function getCustomerReference(): string
    {
        return $this->customerReference;
    }
}
