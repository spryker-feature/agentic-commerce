<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeature\Zed\AgenticCommerce\Business\Principal;

use Generated\Shared\Transfer\CustomerTransfer;

class PrincipalCustomerMapper implements PrincipalCustomerMapperInterface
{
    public function mapCustomerTransferToPrincipalCustomerTransfer(
        CustomerTransfer $customerTransfer,
        CustomerTransfer $principalCustomerTransfer
    ): CustomerTransfer {
        return $principalCustomerTransfer
            ->setIdCustomer($customerTransfer->getIdCustomer())
            ->setCustomerReference($customerTransfer->getCustomerReference())
            ->setEmail($customerTransfer->getEmail())
            ->setFirstName($customerTransfer->getFirstName())
            ->setLastName($customerTransfer->getLastName());
    }
}
