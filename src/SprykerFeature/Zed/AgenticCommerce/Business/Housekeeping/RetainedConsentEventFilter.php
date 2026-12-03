<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeature\Zed\AgenticCommerce\Business\Housekeeping;

class RetainedConsentEventFilter implements RetainedConsentEventFilterInterface
{
    /**
     * @param list<\SprykerFeature\Zed\AgenticCommerce\Dependency\Plugin\AgenticCommerceConsentEventRetentionPluginInterface> $agenticCommerceConsentEventRetentionPlugins
     */
    public function __construct(protected array $agenticCommerceConsentEventRetentionPlugins)
    {
    }

    public function hasRetentionPlugins(): bool
    {
        return $this->agenticCommerceConsentEventRetentionPlugins !== [];
    }

    /**
     * @param list<int> $consentEventIds
     *
     * @return list<int>
     */
    public function filterRetainedConsentEventIds(array $consentEventIds): array
    {
        if ($consentEventIds === []) {
            return [];
        }

        $retainedConsentEventIds = [];

        foreach ($this->agenticCommerceConsentEventRetentionPlugins as $agenticCommerceConsentEventRetentionPlugin) {
            foreach ($agenticCommerceConsentEventRetentionPlugin->filterRetainedConsentEventIds($consentEventIds) as $retainedConsentEventId) {
                $retainedConsentEventIds[(int)$retainedConsentEventId] = true;
            }
        }

        return array_values(array_filter(
            $consentEventIds,
            static fn (int $consentEventId): bool => isset($retainedConsentEventIds[$consentEventId]),
        ));
    }
}
