<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeature\Zed\AgenticCommerce\Business\Token;

use SprykerFeature\Shared\AgenticCommerce\AgenticCommerceConfig;

class RefreshTokenIdentifierParser implements RefreshTokenIdentifierParserInterface
{
    public function extractConsentUuid(string $refreshTokenIdentifier): ?string
    {
        $separatorPosition = strpos($refreshTokenIdentifier, AgenticCommerceConfig::REFRESH_TOKEN_IDENTIFIER_SEPARATOR);

        if ($separatorPosition === false) {
            return null;
        }

        return substr($refreshTokenIdentifier, 0, $separatorPosition);
    }
}
