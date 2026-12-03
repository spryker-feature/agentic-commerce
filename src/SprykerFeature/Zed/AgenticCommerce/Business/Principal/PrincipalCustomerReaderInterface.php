<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeature\Zed\AgenticCommerce\Business\Principal;

use Generated\Shared\Transfer\AgenticCommercePrincipalCustomerRequestTransfer;
use Generated\Shared\Transfer\AgenticCommercePrincipalCustomerResponseTransfer;

interface PrincipalCustomerReaderInterface
{
    public function getPrincipalCustomer(
        AgenticCommercePrincipalCustomerRequestTransfer $agenticCommercePrincipalCustomerRequestTransfer
    ): AgenticCommercePrincipalCustomerResponseTransfer;
}
