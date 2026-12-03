<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeature\Zed\AgenticCommerce\Business\Housekeeping;

interface RetainedConsentEventFilterInterface
{
    public function hasRetentionPlugins(): bool;

    /**
     * @param list<int> $consentEventIds
     *
     * @return list<int>
     */
    public function filterRetainedConsentEventIds(array $consentEventIds): array;
}
