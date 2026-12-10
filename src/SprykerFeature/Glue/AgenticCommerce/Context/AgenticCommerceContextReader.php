<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeature\Glue\AgenticCommerce\Context;

use Generated\Shared\Transfer\AgenticCommerceContextTransfer;
use Generated\Shared\Transfer\AgenticCommercePrincipalCustomerRequestTransfer;
use SprykerFeature\Client\AgenticCommerce\AgenticCommerceClientInterface;
use SprykerFeature\Glue\AgenticCommerce\Security\AgenticCommerceDelegatedIdentity;
use SprykerFeature\Glue\AgenticCommerce\Security\AgenticCommerceDelegatedIdentityReaderInterface;

class AgenticCommerceContextReader implements AgenticCommerceContextReaderInterface
{
    protected ?AgenticCommerceDelegatedIdentity $memoizedAgenticCommerceDelegatedIdentity = null;

    protected ?AgenticCommerceContextTransfer $memoizedAgenticCommerceContextTransfer = null;

    public function __construct(
        protected AgenticCommerceDelegatedIdentityReaderInterface $agenticCommerceDelegatedIdentityReader,
        protected AgenticCommerceClientInterface $agenticCommerceClient
    ) {
    }

    public function findContext(): ?AgenticCommerceContextTransfer
    {
        $agenticCommerceDelegatedIdentity = $this->agenticCommerceDelegatedIdentityReader->findDelegatedIdentity();

        if ($agenticCommerceDelegatedIdentity === null) {
            return null;
        }

        if ($this->memoizedAgenticCommerceDelegatedIdentity !== $agenticCommerceDelegatedIdentity) {
            $this->memoizedAgenticCommerceContextTransfer = $this->readContext($agenticCommerceDelegatedIdentity);
            $this->memoizedAgenticCommerceDelegatedIdentity = $agenticCommerceDelegatedIdentity;
        }

        return $this->memoizedAgenticCommerceContextTransfer;
    }

    protected function readContext(AgenticCommerceDelegatedIdentity $agenticCommerceDelegatedIdentity): ?AgenticCommerceContextTransfer
    {
        $agenticCommerceAccessTokenTransfer = $agenticCommerceDelegatedIdentity->getAgenticCommerceAccessToken();
        $agenticCommerceConsentTransfer = $agenticCommerceDelegatedIdentity->getAgenticCommerceConsent();
        $principalType = $agenticCommerceConsentTransfer->getPrincipalTypeOrFail();
        $principalReference = $agenticCommerceConsentTransfer->getPrincipalReferenceOrFail();

        $agenticCommercePrincipalCustomerResponseTransfer = $this->agenticCommerceClient->getAgenticCommercePrincipalCustomer(
            (new AgenticCommercePrincipalCustomerRequestTransfer())
                ->setPrincipalType($principalType)
                ->setPrincipalReference($principalReference)
                ->setCustomerReference($agenticCommerceDelegatedIdentity->getCustomerReference()),
        );

        $customerTransfer = $agenticCommercePrincipalCustomerResponseTransfer->getCustomer();

        if (!$agenticCommercePrincipalCustomerResponseTransfer->getIsActive() || $customerTransfer === null) {
            return null;
        }

        $companyUserTransfer = $customerTransfer->getCompanyUserTransfer();

        return (new AgenticCommerceContextTransfer())
            ->setClientIdentifier($agenticCommerceAccessTokenTransfer->getClientIdOrFail())
            ->setConsentUuid($agenticCommerceConsentTransfer->getUuidOrFail())
            ->setPrincipalType($principalType)
            ->setPrincipalReference($principalReference)
            ->setCustomer($customerTransfer)
            ->setCompanyUserUuid($companyUserTransfer?->getUuid())
            ->setCompanyBusinessUnitUuid($companyUserTransfer?->getCompanyBusinessUnit()?->getUuid())
            ->setScopes($agenticCommerceDelegatedIdentity->getEffectiveScopes())
            ->setStoreName($agenticCommerceAccessTokenTransfer->getStoreNameOrFail())
            ->setResourceName($agenticCommerceDelegatedIdentity->getResourceName())
            ->setAuthorizationDetails($agenticCommerceAccessTokenTransfer->getAuthorizationDetails());
    }
}
