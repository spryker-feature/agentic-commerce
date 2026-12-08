<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeature\Zed\AgenticCommerce\Business\Token;

use Generated\Shared\Transfer\AgenticCommerceConsentTransfer;

interface TokenConsentReaderInterface
{
    /**
     * @throws \League\OAuth2\Server\Exception\OAuthServerException
     */
    public function getUsableConsentByUuid(string $consentUuid, string $clientIdentifier): AgenticCommerceConsentTransfer;

    /**
     * @throws \League\OAuth2\Server\Exception\OAuthServerException
     */
    public function getUsableConsentByRefreshTokenIdentifier(string $refreshTokenIdentifier, string $clientIdentifier): AgenticCommerceConsentTransfer;

    public function findConsentByRefreshTokenIdentifier(string $refreshTokenIdentifier): ?AgenticCommerceConsentTransfer;

    public function findCurrentRefreshTokenIdentifier(AgenticCommerceConsentTransfer $agenticCommerceConsentTransfer): ?string;

    public function findPrincipalIdentifier(AgenticCommerceConsentTransfer $agenticCommerceConsentTransfer): ?string;
}
