<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeature\Zed\AgenticCommerce\Communication\Plugin\Oauth;

use Generated\Shared\Transfer\GlueAuthenticationRequestContextTransfer;
use Generated\Shared\Transfer\OauthGrantTypeConfigurationTransfer;
use Generated\Shared\Transfer\OauthRequestTransfer;
use Spryker\Zed\Kernel\Communication\AbstractPlugin;
use Spryker\Zed\OauthExtension\Dependency\Plugin\OauthRequestGrantTypeConfigurationProviderPluginInterface;
use SprykerFeature\Shared\AgenticCommerce\AgenticCommerceConfig;

/**
 * @method \SprykerFeature\Zed\AgenticCommerce\Business\AgenticCommerceFacadeInterface getFacade()
 * @method \SprykerFeature\Zed\AgenticCommerce\AgenticCommerceConfig getConfig()
 */
class AgenticCommerceAuthorizationCodeOauthRequestGrantTypeConfigurationProviderPlugin extends AbstractPlugin implements OauthRequestGrantTypeConfigurationProviderPluginInterface
{
    /**
     * {@inheritDoc}
     * - Applies to the `authorization_code` grant type requested with the `AGENTIC_COMMERCE` request application only, so delegated access tokens are issued nowhere else and no other grant type serves that application.
     *
     * @api
     */
    public function isApplicable(
        OauthRequestTransfer $oauthRequestTransfer,
        GlueAuthenticationRequestContextTransfer $glueAuthenticationRequestContextTransfer
    ): bool {
        return $oauthRequestTransfer->getGrantType() === AgenticCommerceConfig::GRANT_TYPE_AUTHORIZATION_CODE
            && $glueAuthenticationRequestContextTransfer->getRequestApplication() === AgenticCommerceConfig::REQUEST_APPLICATION_AGENTIC_COMMERCE;
    }

    /**
     * {@inheritDoc}
     * - Returns the delegated access `authorization_code` grant type, which signs tokens with the delegated access key and binds them to a consent.
     * - Names `AgenticCommerceAuthorizationCodeOauthGrantTypeBuilderPlugin` as its builder, which must be registered in `OauthDependencyProvider::getOauthGrantTypeBuilderPlugins()`.
     *
     * @api
     */
    public function getGrantTypeConfiguration(): OauthGrantTypeConfigurationTransfer
    {
        return (new OauthGrantTypeConfigurationTransfer())
            ->setIdentifier(AgenticCommerceConfig::GRANT_TYPE_AUTHORIZATION_CODE)
            ->setBuilderFullyQualifiedClassName(AgenticCommerceAuthorizationCodeOauthGrantTypeBuilderPlugin::class);
    }
}
