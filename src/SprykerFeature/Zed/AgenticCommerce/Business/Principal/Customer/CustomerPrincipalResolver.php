<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeature\Zed\AgenticCommerce\Business\Principal\Customer;

use Generated\Shared\Transfer\AgenticCommercePrincipalCollectionTransfer;
use Generated\Shared\Transfer\AgenticCommercePrincipalTransfer;
use Generated\Shared\Transfer\CustomerCollectionCriteriaTransfer;
use Generated\Shared\Transfer\CustomerConditionsTransfer;
use Generated\Shared\Transfer\CustomerIdentifierTransfer;
use Generated\Shared\Transfer\CustomerTransfer;
use Spryker\Service\UtilEncoding\UtilEncodingServiceInterface;
use Spryker\Zed\Customer\Business\CustomerFacadeInterface;
use SprykerFeature\Shared\AgenticCommerce\AgenticCommerceConfig;
use SprykerFeature\Zed\AgenticCommerce\Business\Principal\PrincipalTypeResolverInterface;

class CustomerPrincipalResolver implements PrincipalTypeResolverInterface
{
    public function __construct(
        protected CustomerFacadeInterface $customerFacade,
        protected UtilEncodingServiceInterface $utilEncodingService
    ) {
    }

    public function getPrincipalCandidates(CustomerTransfer $customerTransfer): AgenticCommercePrincipalCollectionTransfer
    {
        $customerReference = $customerTransfer->getCustomerReferenceOrFail();

        return (new AgenticCommercePrincipalCollectionTransfer())->addPrincipal(
            (new AgenticCommercePrincipalTransfer())
                ->setPrincipalType(AgenticCommerceConfig::PRINCIPAL_TYPE_CUSTOMER)
                ->setPrincipalReference($customerReference)
                ->setCustomerReference($customerReference)
                ->setDisplayName(trim(sprintf('%s %s', $customerTransfer->getFirstName(), $customerTransfer->getLastName()))),
        );
    }

    public function buildPrincipalIdentifier(AgenticCommercePrincipalTransfer $agenticCommercePrincipalTransfer): ?string
    {
        $customerTransfer = $this->findActiveCustomer($agenticCommercePrincipalTransfer);

        if ($customerTransfer === null) {
            return null;
        }

        $customerIdentifierTransfer = (new CustomerIdentifierTransfer())
            ->setCustomerReference($customerTransfer->getCustomerReference())
            ->setIdCustomer($customerTransfer->getIdCustomer());

        return $this->utilEncodingService->encodeJson(
            array_filter($customerIdentifierTransfer->toArray(), static fn (mixed $value): bool => $value !== null),
        );
    }

    public function isPrincipalActive(AgenticCommercePrincipalTransfer $agenticCommercePrincipalTransfer): bool
    {
        return $this->findActiveCustomer($agenticCommercePrincipalTransfer) !== null;
    }

    protected function findActiveCustomer(AgenticCommercePrincipalTransfer $agenticCommercePrincipalTransfer): ?CustomerTransfer
    {
        $customerReference = $agenticCommercePrincipalTransfer->getCustomerReference();

        if ($customerReference === null || $customerReference !== $agenticCommercePrincipalTransfer->getPrincipalReference()) {
            return null;
        }

        $customerCollectionTransfer = $this->customerFacade->getCustomerCollectionByCollectionCriteria(
            (new CustomerCollectionCriteriaTransfer())->setCustomerConditions(
                (new CustomerConditionsTransfer())->addCustomerReference($customerReference),
            ),
        );
        $customerTransfers = $customerCollectionTransfer->getCustomers();

        return $customerTransfers->count() === 0 ? null : $customerTransfers->offsetGet(0);
    }
}
