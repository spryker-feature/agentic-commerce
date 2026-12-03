<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeature\Zed\AgenticCommerce\Business\Token;

use SprykerFeature\Shared\AgenticCommerce\AgenticCommerceConfig;

class RefreshTokenIdentifierGenerator implements RefreshTokenIdentifierGeneratorInterface
{
    protected const int RANDOM_BYTE_LENGTH = 40;

    public function generate(string $consentUuid): string
    {
        /** @var int<1, max> $randomByteLength */
        $randomByteLength = static::RANDOM_BYTE_LENGTH;

        return sprintf('%s%s%s', $consentUuid, AgenticCommerceConfig::REFRESH_TOKEN_IDENTIFIER_SEPARATOR, bin2hex(random_bytes($randomByteLength)));
    }
}
