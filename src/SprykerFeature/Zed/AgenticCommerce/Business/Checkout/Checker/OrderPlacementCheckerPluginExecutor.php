<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeature\Zed\AgenticCommerce\Business\Checkout\Checker;

use Generated\Shared\Transfer\AgenticCommerceConsentTransfer;
use Generated\Shared\Transfer\AgenticCommerceOrderPlacementCheckRequestTransfer;
use Generated\Shared\Transfer\AgenticCommerceOrderPlacementCheckTransfer;
use Psr\Log\LoggerInterface;
use SprykerFeature\Shared\AgenticCommerce\AgenticCommerceConfig;

class OrderPlacementCheckerPluginExecutor implements OrderPlacementRuleInterface
{
    protected const string LOG_MESSAGE_PLUGIN_REFUSED = 'An order placement checker plugin refused the order.';

    /**
     * @param list<\SprykerFeature\Zed\AgenticCommerce\Dependency\Plugin\AgenticCommerceOrderPlacementCheckerPluginInterface> $orderPlacementCheckerPlugins
     */
    public function __construct(
        protected array $orderPlacementCheckerPlugins,
        protected LoggerInterface $logger
    ) {
    }

    /**
     * @param list<\Generated\Shared\Transfer\AgenticCommerceConsentConstraintTransfer> $consentConstraintTransfers
     */
    public function findOrderPlacementCheck(
        AgenticCommerceOrderPlacementCheckRequestTransfer $checkRequestTransfer,
        AgenticCommerceConsentTransfer $consentTransfer,
        array $consentConstraintTransfers
    ): ?AgenticCommerceOrderPlacementCheckTransfer {
        $pluginCheckRequestTransfer = (clone $checkRequestTransfer)->setConsent($consentTransfer);
        $checkTransfer = null;

        foreach ($this->orderPlacementCheckerPlugins as $orderPlacementCheckerPlugin) {
            if (!$orderPlacementCheckerPlugin->isApplicable($consentTransfer->getPrincipalOrFail())) {
                continue;
            }

            $checkTransfer = $orderPlacementCheckerPlugin->check($pluginCheckRequestTransfer);

            if ($checkTransfer->getResult() !== AgenticCommerceConfig::RESULT_ALLOWED) {
                $this->logger->info(static::LOG_MESSAGE_PLUGIN_REFUSED, [
                    'consentUuid' => $consentTransfer->getUuid(),
                    'refusedBy' => $orderPlacementCheckerPlugin::class,
                    'reason' => $checkTransfer->getReason(),
                ]);

                return $checkTransfer;
            }
        }

        return $checkTransfer;
    }
}
