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
use SprykerFeature\Shared\AgenticCommerce\Exception\AgenticCommerceConfigurationException;

class OrderConstraintCheckerPluginExecutor implements OrderPlacementRuleInterface
{
    protected const string LOG_MESSAGE_PLUGIN_REFUSED = 'An order constraint checker plugin refused the order.';

    protected const string EXCEPTION_MESSAGE_CONSTRAINT_NOT_CHECKED = 'The consent constraint "%s" of consent "%s" is not checked: no order constraint checker plugin is wired for its type.';

    /**
     * @param list<\SprykerFeature\Zed\AgenticCommerce\Dependency\Plugin\AgenticCommerceOrderConstraintCheckerPluginInterface> $orderConstraintCheckerPlugins
     */
    public function __construct(
        protected array $orderConstraintCheckerPlugins,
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
        $this->assertEveryConstraintIsCheckable($consentConstraintTransfers, $consentTransfer);

        $quoteTransfer = $checkRequestTransfer->getQuoteOrFail();
        $checkTransfer = null;

        foreach ($this->orderConstraintCheckerPlugins as $orderConstraintCheckerPlugin) {
            foreach ($consentConstraintTransfers as $consentConstraintTransfer) {
                if ($consentConstraintTransfer->getType() !== $orderConstraintCheckerPlugin->getType()) {
                    continue;
                }

                $checkTransfer = $orderConstraintCheckerPlugin->check($consentConstraintTransfer, $quoteTransfer, $consentTransfer);

                if ($checkTransfer->getResult() !== AgenticCommerceConfig::RESULT_ALLOWED) {
                    $this->logger->info(static::LOG_MESSAGE_PLUGIN_REFUSED, [
                        'consentUuid' => $consentTransfer->getUuid(),
                        'refusedBy' => $orderConstraintCheckerPlugin::class,
                        'reason' => $checkTransfer->getReason(),
                    ]);

                    return $checkTransfer;
                }
            }
        }

        return $checkTransfer;
    }

    /**
     * @param list<\Generated\Shared\Transfer\AgenticCommerceConsentConstraintTransfer> $consentConstraintTransfers
     *
     * @throws \SprykerFeature\Shared\AgenticCommerce\Exception\AgenticCommerceConfigurationException
     */
    protected function assertEveryConstraintIsCheckable(array $consentConstraintTransfers, AgenticCommerceConsentTransfer $consentTransfer): void
    {
        $checkedTypes = [];

        foreach ($this->orderConstraintCheckerPlugins as $orderConstraintCheckerPlugin) {
            $checkedTypes[$orderConstraintCheckerPlugin->getType()] = true;
        }

        foreach ($consentConstraintTransfers as $consentConstraintTransfer) {
            if (!isset($checkedTypes[$consentConstraintTransfer->getTypeOrFail()])) {
                throw new AgenticCommerceConfigurationException(
                    sprintf(static::EXCEPTION_MESSAGE_CONSTRAINT_NOT_CHECKED, $consentConstraintTransfer->getTypeOrFail(), $consentTransfer->getUuidOrFail()),
                );
            }
        }
    }
}
