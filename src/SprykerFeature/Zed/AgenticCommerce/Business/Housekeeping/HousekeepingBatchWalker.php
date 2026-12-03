<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeature\Zed\AgenticCommerce\Business\Housekeeping;

use SprykerFeature\Zed\AgenticCommerce\AgenticCommerceConfig;

class HousekeepingBatchWalker implements HousekeepingBatchWalkerInterface
{
    protected const int ID_BEFORE_FIRST = 0;

    protected const int MINIMUM_BATCH_SIZE = 1;

    public function __construct(protected AgenticCommerceConfig $agenticCommerceConfig)
    {
    }

    /**
     * @template TItem
     *
     * @param callable(int, int): list<TItem> $readBatchAfter
     * @param callable(list<TItem>): int $processBatch
     * @param (callable(TItem): int)|null $readIdOfItem
     */
    public function walk(callable $readBatchAfter, callable $processBatch, ?callable $readIdOfItem = null): int
    {
        $batchSize = max(static::MINIMUM_BATCH_SIZE, $this->agenticCommerceConfig->getHousekeepingBatchSize());
        $idAfter = static::ID_BEFORE_FIRST;
        $processedCount = 0;

        do {
            $items = $readBatchAfter($idAfter, $batchSize);

            if ($items === []) {
                break;
            }

            $lastItem = $items[array_key_last($items)];
            $idAfter = $readIdOfItem === null ? $lastItem : $readIdOfItem($lastItem);
            $processedCount += $processBatch($items);
            $isFullBatch = count($items) === $batchSize;
        } while ($isFullBatch);

        return $processedCount;
    }
}
