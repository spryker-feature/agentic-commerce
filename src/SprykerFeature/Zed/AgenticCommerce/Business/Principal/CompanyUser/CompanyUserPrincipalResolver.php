<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeature\Zed\AgenticCommerce\Business\Principal\CompanyUser;

use Generated\Shared\Transfer\AgenticCommercePrincipalCollectionTransfer;
use Generated\Shared\Transfer\AgenticCommercePrincipalTransfer;
use Generated\Shared\Transfer\CompanyUserTransfer;
use Generated\Shared\Transfer\CustomerTransfer;
use Generated\Shared\Transfer\OauthUserTransfer;
use Spryker\Zed\CompanyUser\Business\CompanyUserFacadeInterface;
use Spryker\Zed\OauthCompanyUser\Business\OauthCompanyUserFacadeInterface;
use SprykerFeature\Shared\AgenticCommerce\AgenticCommerceConfig;
use SprykerFeature\Zed\AgenticCommerce\Business\Principal\PrincipalTypeResolverInterface;

class CompanyUserPrincipalResolver implements PrincipalTypeResolverInterface
{
    protected const string DISPLAY_NAME_FORMAT = '%s, %s';

    /**
     * @uses \Orm\Zed\Company\Persistence\Map\SpyCompanyTableMap::COL_STATUS_APPROVED
     */
    protected const string COMPANY_STATUS_APPROVED = 'approved';

    public function __construct(
        protected CompanyUserFacadeInterface $companyUserFacade,
        protected OauthCompanyUserFacadeInterface $oauthCompanyUserFacade
    ) {
    }

    public function getPrincipalCandidates(CustomerTransfer $customerTransfer): AgenticCommercePrincipalCollectionTransfer
    {
        $customerReference = $customerTransfer->getCustomerReferenceOrFail();
        $agenticCommercePrincipalCollectionTransfer = new AgenticCommercePrincipalCollectionTransfer();
        $companyUserCollectionTransfer = $this->companyUserFacade->getActiveCompanyUsersByCustomerReference($customerTransfer);

        foreach ($companyUserCollectionTransfer->getCompanyUsers() as $companyUserTransfer) {
            if ($companyUserTransfer->getUuid() === null || $companyUserTransfer->getCompany()?->getStatus() !== static::COMPANY_STATUS_APPROVED) {
                continue;
            }

            $agenticCommercePrincipalCollectionTransfer->addPrincipal(
                (new AgenticCommercePrincipalTransfer())
                    ->setPrincipalType(AgenticCommerceConfig::PRINCIPAL_TYPE_COMPANY_USER)
                    ->setPrincipalReference($companyUserTransfer->getUuid())
                    ->setCustomerReference($customerReference)
                    ->setDisplayName($this->buildDisplayName($companyUserTransfer)),
            );
        }

        return $agenticCommercePrincipalCollectionTransfer;
    }

    public function buildPrincipalIdentifier(AgenticCommercePrincipalTransfer $agenticCommercePrincipalTransfer): ?string
    {
        $customerReference = $agenticCommercePrincipalTransfer->getCustomerReference();
        $principalReference = $agenticCommercePrincipalTransfer->getPrincipalReference();

        if ($customerReference === null || $principalReference === null) {
            return null;
        }

        $oauthUserTransfer = $this->oauthCompanyUserFacade->getOauthCompanyUser(
            (new OauthUserTransfer())
                ->setCustomerReference($customerReference)
                ->setIdCompanyUser($principalReference),
        );

        return $oauthUserTransfer->getIsSuccess() ? $oauthUserTransfer->getUserIdentifier() : null;
    }

    public function isPrincipalActive(AgenticCommercePrincipalTransfer $agenticCommercePrincipalTransfer): bool
    {
        $customerReference = $agenticCommercePrincipalTransfer->getCustomerReference();
        $principalReference = $agenticCommercePrincipalTransfer->getPrincipalReference();

        if ($customerReference === null || $principalReference === null) {
            return false;
        }

        $companyUserTransfer = $this->companyUserFacade->findActiveCompanyUserByUuid(
            (new CompanyUserTransfer())->setUuid($principalReference),
        );

        return $companyUserTransfer !== null && $companyUserTransfer->getCustomer()?->getCustomerReference() === $customerReference;
    }

    protected function buildDisplayName(CompanyUserTransfer $companyUserTransfer): string
    {
        $companyName = (string)$companyUserTransfer->getCompany()?->getName();
        $businessUnitName = $companyUserTransfer->getCompanyBusinessUnit()?->getName();

        if ($businessUnitName === null) {
            return $companyName;
        }

        return sprintf(static::DISPLAY_NAME_FORMAT, $companyName, $businessUnitName);
    }
}
