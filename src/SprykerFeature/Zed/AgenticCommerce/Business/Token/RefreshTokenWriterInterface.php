<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeature\Zed\AgenticCommerce\Business\Token;

use DateTimeImmutable;
use League\OAuth2\Server\Entities\AccessTokenEntityInterface;
use League\OAuth2\Server\Entities\RefreshTokenEntityInterface;

interface RefreshTokenWriterInterface
{
    public function createRefreshToken(
        string $consentUuid,
        DateTimeImmutable $expiryDateTime,
        AccessTokenEntityInterface $accessTokenEntity
    ): RefreshTokenEntityInterface;

    public function persistRotatedRefreshToken(RefreshTokenEntityInterface $refreshTokenEntity, ?string $previousRefreshTokenIdentifier): bool;
}
