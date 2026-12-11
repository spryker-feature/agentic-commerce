<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeature\Zed\AgenticCommerce\Communication\Plugin\Oauth;

use DateInterval;
use Generated\Shared\Transfer\OauthGrantTypeConfigurationTransfer;
use League\OAuth2\Server\Grant\GrantTypeInterface;
use Spryker\Zed\Kernel\Communication\AbstractPlugin;
use Spryker\Zed\OauthExtension\Dependency\Plugin\OauthGrantTypeBuilderPluginInterface;

/**
 * @method \SprykerFeature\Zed\AgenticCommerce\Business\AgenticCommerceFacadeInterface getFacade()
 * @method \SprykerFeature\Zed\AgenticCommerce\Business\AgenticCommerceBusinessFactory getBusinessFactory()
 * @method \SprykerFeature\Zed\AgenticCommerce\AgenticCommerceConfig getConfig()
 */
class AgenticCommerceAuthorizationCodeOauthGrantTypeBuilderPlugin extends AbstractPlugin implements OauthGrantTypeBuilderPluginInterface
{
    /**
     * {@inheritDoc}
     * - Returns the delegated access `authorization_code` grant type, which signs tokens with the delegated access key and binds them to a consent.
     * - Issuing a token with it throws `AgenticCommerceConfigurationException` when the refresh token encryption key equals the storefront OAuth encryption key.
     * - Issuing a token with it executes the `AgenticCommerceTokenPreIssuePluginInterface` stack first. A plugin that throws stops the issuing.
     *
     * @api
     */
    public function buildGrant(
        OauthGrantTypeConfigurationTransfer $oauthGrantTypeConfigurationTransfer,
        DateInterval $refreshTokenTimeToLive
    ): GrantTypeInterface {
        return $this->getBusinessFactory()->createAgenticCommerceAuthorizationCodeGrantType();
    }
}
