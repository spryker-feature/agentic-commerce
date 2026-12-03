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

class InactiveConsentPruner implements HousekeepingCleanerInterface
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
        $updatedBefore = new DateTime(sprintf('-%d days', $this->agenticCommerceConfig->getInactiveConsentRetentionDays()));

        $readInactiveConsentIdsBatch = fn (int $idAgenticCommerceConsentAfter, int $limit): array => $this->agenticCommerceRepository->getInactiveAgenticCommerceConsentIds($updatedBefore, $idAgenticCommerceConsentAfter, $limit);

        return $this->housekeepingBatchWalker->walk(
            $readInactiveConsentIdsBatch,
            fn (array $agenticCommerceConsentIds): int => $this->agenticCommerceEntityManager->deleteInactiveAgenticCommerceConsents(
                $this->filterConsentsWithoutRetainedEvent($agenticCommerceConsentIds),
                $updatedBefore,
            ),
        );
    }

    /**
     * @param list<int> $agenticCommerceConsentIds
     *
     * @return list<int>
     */
    protected function filterConsentsWithoutRetainedEvent(array $agenticCommerceConsentIds): array
    {
        $agenticCommerceConsentEventIdsByIdConsent = $this->agenticCommerceRepository->getAgenticCommerceConsentEventIdsGroupedByIdConsent($agenticCommerceConsentIds);
        $retainedConsentEventIds = $this->retainedConsentEventFilter->filterRetainedConsentEventIds(
            array_merge(...array_values($agenticCommerceConsentEventIdsByIdConsent)),
        );

        return array_values(array_filter(
            $agenticCommerceConsentIds,
            static fn (int $idAgenticCommerceConsent): bool => array_intersect($agenticCommerceConsentEventIdsByIdConsent[$idAgenticCommerceConsent] ?? [], $retainedConsentEventIds) === [],
        ));
    }
}
