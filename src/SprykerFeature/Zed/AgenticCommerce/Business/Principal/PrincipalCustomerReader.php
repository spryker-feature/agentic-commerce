<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeature\Zed\AgenticCommerce\Business\Principal;

use Generated\Shared\Transfer\AgenticCommercePrincipalCustomerRequestTransfer;
use Generated\Shared\Transfer\AgenticCommercePrincipalCustomerResponseTransfer;
use Generated\Shared\Transfer\AgenticCommercePrincipalTransfer;
use Generated\Shared\Transfer\CompanyUserTransfer;
use Generated\Shared\Transfer\CustomerCollectionCriteriaTransfer;
use Generated\Shared\Transfer\CustomerConditionsTransfer;
use Generated\Shared\Transfer\CustomerTransfer;
use Spryker\Zed\CompanyUser\Business\CompanyUserFacadeInterface;
use Spryker\Zed\Customer\Business\CustomerFacadeInterface;
use SprykerFeature\Shared\AgenticCommerce\AgenticCommerceConfig;
use SprykerFeature\Zed\AgenticCommerce\Business\Consent\PrincipalResolverInterface;

class PrincipalCustomerReader implements PrincipalCustomerReaderInterface
{
    public function __construct(
        protected PrincipalResolverInterface $principalResolver,
        protected CustomerFacadeInterface $customerFacade,
        protected CompanyUserFacadeInterface $companyUserFacade,
        protected PrincipalCustomerMapperInterface $principalCustomerMapper
    ) {
    }

    public function getPrincipalCustomer(
        AgenticCommercePrincipalCustomerRequestTransfer $agenticCommercePrincipalCustomerRequestTransfer
    ): AgenticCommercePrincipalCustomerResponseTransfer {
        $agenticCommercePrincipalCustomerResponseTransfer = (new AgenticCommercePrincipalCustomerResponseTransfer())->setIsActive(false);
        $agenticCommercePrincipalTransfer = (new AgenticCommercePrincipalTransfer())
            ->setPrincipalType($agenticCommercePrincipalCustomerRequestTransfer->getPrincipalType())
            ->setPrincipalReference($agenticCommercePrincipalCustomerRequestTransfer->getPrincipalReference())
            ->setCustomerReference($agenticCommercePrincipalCustomerRequestTransfer->getCustomerReference());

        if (!$this->principalResolver->isPrincipalActive($agenticCommercePrincipalTransfer)) {
            return $agenticCommercePrincipalCustomerResponseTransfer;
        }

        $customerTransfer = $this->findCustomer($agenticCommercePrincipalCustomerRequestTransfer->getCustomerReferenceOrFail());

        if ($customerTransfer === null) {
            return $agenticCommercePrincipalCustomerResponseTransfer;
        }

        $principalCustomerTransfer = $this->principalCustomerMapper->mapCustomerTransferToPrincipalCustomerTransfer($customerTransfer, new CustomerTransfer());

        if ($agenticCommercePrincipalTransfer->getPrincipalType() === AgenticCommerceConfig::PRINCIPAL_TYPE_COMPANY_USER) {
            $companyUserTransfer = $this->findCompanyUserWithoutCustomer($agenticCommercePrincipalTransfer->getPrincipalReferenceOrFail());

            if ($companyUserTransfer === null) {
                return $agenticCommercePrincipalCustomerResponseTransfer;
            }

            $principalCustomerTransfer->setCompanyUserTransfer($companyUserTransfer);
        }

        return $agenticCommercePrincipalCustomerResponseTransfer
            ->setIsActive(true)
            ->setCustomer($principalCustomerTransfer);
    }

    protected function findCustomer(string $customerReference): ?CustomerTransfer
    {
        $customerCollectionTransfer = $this->customerFacade->getCustomerCollectionByCollectionCriteria(
            (new CustomerCollectionCriteriaTransfer())->setCustomerConditions(
                (new CustomerConditionsTransfer())->addCustomerReference($customerReference),
            ),
        );
        $customerTransfers = $customerCollectionTransfer->getCustomers();

        return $customerTransfers->count() === 0 ? null : $customerTransfers->offsetGet(0);
    }

    protected function findCompanyUserWithoutCustomer(string $companyUserUuid): ?CompanyUserTransfer
    {
        $companyUserTransfer = $this->companyUserFacade->findActiveCompanyUserByUuid((new CompanyUserTransfer())->setUuid($companyUserUuid));

        return $companyUserTransfer?->setCustomer(null);
    }
}
