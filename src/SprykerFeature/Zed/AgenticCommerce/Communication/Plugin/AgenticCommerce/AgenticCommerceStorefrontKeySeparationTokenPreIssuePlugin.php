<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeature\Zed\AgenticCommerce\Communication\Plugin\AgenticCommerce;

use Generated\Shared\Transfer\AgenticCommerceConsentTransfer;
use Spryker\Zed\Kernel\Communication\AbstractPlugin;
use SprykerFeature\Zed\AgenticCommerce\Dependency\Plugin\AgenticCommerceTokenPreIssuePluginInterface;

/**
 * @method \SprykerFeature\Zed\AgenticCommerce\Business\AgenticCommerceBusinessFactory getBusinessFactory()
 * @method \SprykerFeature\Zed\AgenticCommerce\Communication\AgenticCommerceCommunicationFactory getFactory()
 */
class AgenticCommerceStorefrontKeySeparationTokenPreIssuePlugin extends AbstractPlugin implements AgenticCommerceTokenPreIssuePluginInterface
{
    /**
     * {@inheritDoc}
     * - Throws `AgenticCommerceConfigurationException` when the public key derived from `AgenticCommerceConstants::PRIVATE_KEY` equals the storefront public key in `OauthConstants::PUBLIC_KEY_PATH`.
     * - Skips the key pair comparison when no storefront public key is configured.
     *
     * @api
     */
    public function preIssue(AgenticCommerceConsentTransfer $agenticCommerceConsentTransfer): void
    {
        $this->getBusinessFactory()->createStorefrontKeySeparationValidator()->assertKeyPairDiffersFromStorefront();
    }
}
