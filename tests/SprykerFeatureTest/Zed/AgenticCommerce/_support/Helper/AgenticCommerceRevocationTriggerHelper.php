<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeatureTest\Zed\AgenticCommerce\Helper;

use Codeception\Module;
use Generated\Shared\Transfer\AgenticCommerceConsentCollectionRequestTransfer;
use Generated\Shared\Transfer\AgenticCommerceConsentTransfer;
use SprykerFeature\Shared\AgenticCommerce\AgenticCommerceConfig;
use SprykerFeature\Zed\AgenticCommerce\AgenticCommerceDependencyProvider;
use SprykerFeature\Zed\AgenticCommerce\Business\AgenticCommerceFacadeInterface;
use SprykerTest\Shared\Testify\Helper\DependencyHelperTrait;
use SprykerTest\Shared\Testify\Helper\LocatorHelperTrait;

class AgenticCommerceRevocationTriggerHelper extends Module
{
    use DependencyHelperTrait;
    use LocatorHelperTrait;

    public function revokeBy(string $trigger, AgenticCommerceConsentTransfer $agenticCommerceConsentTransfer): void
    {
        match ($trigger) {
            AgenticCommerceConfig::CONSENT_REVOKED_BY_CUSTOMER => $this->revokeAsCustomer($agenticCommerceConsentTransfer),
            default => $this->fail(sprintf('Unknown revocation trigger "%s".', $trigger)),
        };
    }

    /**
     * @param list<\SprykerFeature\Zed\AgenticCommerce\Dependency\Plugin\AgenticCommerceConsentPostRevokePluginInterface> $agenticCommerceConsentPostRevokePlugins
     */
    public function setPostRevokePlugins(array $agenticCommerceConsentPostRevokePlugins): void
    {
        $this->getDependencyHelper()->setDependency(AgenticCommerceDependencyProvider::PLUGINS_AGENTIC_COMMERCE_CONSENT_POST_REVOKE, $agenticCommerceConsentPostRevokePlugins);
    }

    protected function revokeAsCustomer(AgenticCommerceConsentTransfer $agenticCommerceConsentTransfer): void
    {
        $this->getFacade()->updateAgenticCommerceConsentCollection(
            (new AgenticCommerceConsentCollectionRequestTransfer())
                ->setIsTransactional(true)
                ->addAgenticCommerceConsent(
                    (new AgenticCommerceConsentTransfer())
                        ->setUuid($agenticCommerceConsentTransfer->getUuidOrFail())
                        ->setCustomerReference($agenticCommerceConsentTransfer->getCustomerReferenceOrFail())
                        ->setStatus(AgenticCommerceConfig::CONSENT_STATUS_REVOKED),
                ),
        );
    }

    protected function getFacade(): AgenticCommerceFacadeInterface
    {
        /** @var \SprykerFeature\Zed\AgenticCommerce\Business\AgenticCommerceFacadeInterface $agenticCommerceFacade */
        $agenticCommerceFacade = $this->getLocator()->agenticCommerce()->facade();

        return $agenticCommerceFacade;
    }
}
