<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeature\Zed\AgenticCommerce\Business\Token;

use Generated\Shared\Transfer\AgenticCommerceConsentTransfer;
use League\OAuth2\Server\Entities\ClientEntityInterface;
use League\OAuth2\Server\ResponseTypes\ResponseTypeInterface;

interface AgenticCommerceTokenIssuerInterface
{
    /**
     * @param list<string> $consentedScopes
     *
     * @throws \League\OAuth2\Server\Exception\OAuthServerException
     * @throws \SprykerFeature\Shared\AgenticCommerce\Exception\AgenticCommerceConfigurationException
     */
    public function issueTokens(
        AgenticCommerceConsentTransfer $agenticCommerceConsentTransfer,
        ClientEntityInterface $clientEntity,
        string $userIdentifier,
        array $consentedScopes,
        string $audienceResource,
        ?string $previousRefreshTokenIdentifier
    ): ResponseTypeInterface;
}
