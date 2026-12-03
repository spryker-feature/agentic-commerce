<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeature\Zed\AgenticCommerce\Business\Housekeeping;

use Generated\Shared\Transfer\AgenticCommerceHousekeepingReportTransfer;
use Psr\Log\LoggerInterface;

class HousekeepingRunner implements HousekeepingRunnerInterface
{
    protected const string LOG_MESSAGE_HOUSEKEEPING_DONE = 'agentic_commerce housekeeping finished.';

    protected const string LOG_MESSAGE_PRUNING_SKIPPED = 'agentic_commerce housekeeping skipped pruning consent events and inactive consents: no consent event retention plugin is wired, so events orders reference could not be kept.';

    protected const int PRUNED_COUNT_WHEN_SKIPPED = 0;

    public function __construct(
        protected HousekeepingCleanerInterface $consentExpirer,
        protected HousekeepingCleanerInterface $unusedClientDeleter,
        protected HousekeepingCleanerInterface $consentEventPruner,
        protected HousekeepingCleanerInterface $inactiveConsentPruner,
        protected RetainedConsentEventFilterInterface $retainedConsentEventFilter,
        protected HousekeepingCleanerInterface $consentEventClientDataClearer,
        protected LoggerInterface $logger
    ) {
    }

    public function run(): AgenticCommerceHousekeepingReportTransfer
    {
        $agenticCommerceHousekeepingReportTransfer = (new AgenticCommerceHousekeepingReportTransfer())
            ->setExpiredConsentCount($this->consentExpirer->clean())
            ->setDeletedClientCount($this->unusedClientDeleter->clean());

        $agenticCommerceHousekeepingReportTransfer = $this->prune($agenticCommerceHousekeepingReportTransfer)
            ->setClearedClientDataEventCount($this->consentEventClientDataClearer->clean());

        $this->logger->info(static::LOG_MESSAGE_HOUSEKEEPING_DONE, $agenticCommerceHousekeepingReportTransfer->toArray());

        return $agenticCommerceHousekeepingReportTransfer;
    }

    protected function prune(
        AgenticCommerceHousekeepingReportTransfer $agenticCommerceHousekeepingReportTransfer
    ): AgenticCommerceHousekeepingReportTransfer {
        if (!$this->retainedConsentEventFilter->hasRetentionPlugins()) {
            $this->logger->warning(static::LOG_MESSAGE_PRUNING_SKIPPED);

            return $agenticCommerceHousekeepingReportTransfer
                ->setIsPruningSkipped(true)
                ->setPrunedEventCount(static::PRUNED_COUNT_WHEN_SKIPPED)
                ->setPrunedConsentCount(static::PRUNED_COUNT_WHEN_SKIPPED);
        }

        return $agenticCommerceHousekeepingReportTransfer
            ->setIsPruningSkipped(false)
            ->setPrunedEventCount($this->consentEventPruner->clean())
            ->setPrunedConsentCount($this->inactiveConsentPruner->clean());
    }
}
