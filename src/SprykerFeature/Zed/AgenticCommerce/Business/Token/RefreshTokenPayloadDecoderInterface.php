<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeature\Zed\AgenticCommerce\Business\Token;

interface RefreshTokenPayloadDecoderInterface
{
    /**
     * @throws \SprykerFeature\Zed\AgenticCommerce\Business\Exception\InvalidRefreshTokenException
     */
    public function decodeRefreshTokenIdentifier(string $encryptedRefreshToken, string $clientIdentifier): string;

    /**
     * @throws \SprykerFeature\Zed\AgenticCommerce\Business\Exception\InvalidRefreshTokenException
     */
    public function decodeDeclaredRefreshTokenResource(string $encryptedRefreshToken): string;
}
