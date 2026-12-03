<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeature\Zed\AgenticCommerce\Business\Housekeeping;

interface HousekeepingBatchWalkerInterface
{
    /**
     * @template TItem
     *
     * @param callable(int, int): list<TItem> $readBatchAfter
     * @param callable(list<TItem>): int $processBatch
     * @param (callable(TItem): int)|null $readIdOfItem
     */
    public function walk(callable $readBatchAfter, callable $processBatch, ?callable $readIdOfItem = null): int;
}
