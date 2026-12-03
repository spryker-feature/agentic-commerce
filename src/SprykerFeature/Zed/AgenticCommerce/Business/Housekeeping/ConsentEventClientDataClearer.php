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

class ConsentEventClientDataClearer implements HousekeepingCleanerInterface
{
    public function __construct(
        protected AgenticCommerceRepositoryInterface $agenticCommerceRepository,
        protected AgenticCommerceEntityManagerInterface $agenticCommerceEntityManager,
        protected AgenticCommerceConfig $agenticCommerceConfig,
        protected HousekeepingBatchWalkerInterface $housekeepingBatchWalker
    ) {
    }

    public function clean(): int
    {
        $createdBefore = new DateTime(sprintf('-%d days', $this->agenticCommerceConfig->getConsentEventClientDataRetentionDays()));

        $readConsentEventIdsWithClientDataBatch = fn (int $idAgenticCommerceConsentEventAfter, int $limit): array => $this->agenticCommerceRepository->getAgenticCommerceConsentEventIdsWithClientDataCreatedBefore(
            $createdBefore,
            $idAgenticCommerceConsentEventAfter,
            $limit,
        );
        $deleteClientDataOfConsentEvents = $this->agenticCommerceEntityManager->deleteAgenticCommerceConsentEventIpAddressesAndUserAgents(...);

        return $this->housekeepingBatchWalker->walk($readConsentEventIdsWithClientDataBatch, $deleteClientDataOfConsentEvents);
    }
}
