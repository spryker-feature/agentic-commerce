<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeature\Zed\AgenticCommerce\Business\Housekeeping;

use DateTime;
use SprykerFeature\Zed\AgenticCommerce\AgenticCommerceConfig;
use SprykerFeature\Zed\AgenticCommerce\Persistence\AgenticCommerceEntityManagerInterface;
use SprykerFeature\Zed\AgenticCommerce\Persistence\AgenticCommerceRepositoryInterface;

class ConsentEventPruner implements HousekeepingCleanerInterface
{
    public function __construct(
        protected AgenticCommerceRepositoryInterface $agenticCommerceRepository,
        protected AgenticCommerceEntityManagerInterface $agenticCommerceEntityManager,
        protected RetainedConsentEventFilterInterface $retainedConsentEventFilter,
        protected AgenticCommerceConfig $agenticCommerceConfig,
        protected HousekeepingBatchWalkerInterface $housekeepingBatchWalker
    ) {
    }

    public function clean(): int
    {
        $createdBefore = new DateTime(sprintf('-%d days', $this->agenticCommerceConfig->getConsentEventRetentionDays()));

        $readConsentEventIdsBatch = fn (int $idAgenticCommerceConsentEventAfter, int $limit): array => $this->agenticCommerceRepository->getAgenticCommerceConsentEventIdsCreatedBefore(
            $createdBefore,
            $idAgenticCommerceConsentEventAfter,
            $limit,
        );
        $deletePrunableConsentEventsClosure = $this->deletePrunableConsentEvents(...);

        return $this->housekeepingBatchWalker->walk($readConsentEventIdsBatch, $deletePrunableConsentEventsClosure);
    }

    /**
     * @param list<int> $agenticCommerceConsentEventIds
     */
    protected function deletePrunableConsentEvents(array $agenticCommerceConsentEventIds): int
    {
        return $this->agenticCommerceEntityManager->deleteAgenticCommerceConsentEvents(
            $this->filterPrunableConsentEventIds($agenticCommerceConsentEventIds),
        );
    }

    /**
     * @param list<int> $agenticCommerceConsentEventIds
     *
     * @return list<int>
     */
    protected function filterPrunableConsentEventIds(array $agenticCommerceConsentEventIds): array
    {
        $prunableAgenticCommerceConsentEventIds = array_values(array_diff(
            $agenticCommerceConsentEventIds,
            $this->agenticCommerceRepository->getNewestAgenticCommerceConsentEventIds($agenticCommerceConsentEventIds),
        ));

        return array_values(array_diff(
            $prunableAgenticCommerceConsentEventIds,
            $this->retainedConsentEventFilter->filterRetainedConsentEventIds($prunableAgenticCommerceConsentEventIds),
        ));
    }
}
