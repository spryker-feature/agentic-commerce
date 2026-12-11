<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeature\Zed\AgenticCommerce\Dependency\Plugin;

use Generated\Shared\Transfer\AgenticCommerceConsentTransfer;

/**
 * Use this plugin to check a condition before delegated access tokens are issued, for example that the delegated access keys differ from the storefront OAuth keys.
 */
interface AgenticCommerceTokenPreIssuePluginInterface
{
    /**
     * Specification:
     * - Executed by `AgenticCommerceAuthorizationCodeOauthGrantTypeBuilderPlugin` and `AgenticCommerceRefreshTokenOauthGrantTypeBuilderPlugin`, before every access token and refresh token pair is issued.
     * - Receives the consent the tokens are issued for.
     * - Throws an exception to stop the token issuing.
     *
     * @api
     */
    public function preIssue(AgenticCommerceConsentTransfer $agenticCommerceConsentTransfer): void;
}
