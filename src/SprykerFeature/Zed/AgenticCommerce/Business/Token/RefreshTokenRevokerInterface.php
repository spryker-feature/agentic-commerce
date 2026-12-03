<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeature\Zed\AgenticCommerce\Business\Token;

use Generated\Shared\Transfer\AgenticCommerceRefreshTokenRevocationRequestTransfer;
use Generated\Shared\Transfer\AgenticCommerceRefreshTokenRevocationResponseTransfer;

interface RefreshTokenRevokerInterface
{
    public function revokeAgenticCommerceRefreshToken(
        AgenticCommerceRefreshTokenRevocationRequestTransfer $agenticCommerceRefreshTokenRevocationRequestTransfer
    ): AgenticCommerceRefreshTokenRevocationResponseTransfer;
}
