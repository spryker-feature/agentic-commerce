<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeature\Zed\AgenticCommerce\Business\Token;

use Generated\Shared\Transfer\AgenticCommerceConsentTransfer;

interface RefreshTokenScopeResolverInterface
{
    /**
     * @param list<string> $requestedScopes
     *
     * @throws \League\OAuth2\Server\Exception\OAuthServerException
     *
     * @return list<string>
     */
    public function resolveTokenScopes(array $requestedScopes, AgenticCommerceConsentTransfer $agenticCommerceConsentTransfer): array;
}
