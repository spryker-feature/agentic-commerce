<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeature\Zed\AgenticCommerce\Business\Checkout\Budget;

use DateTimeImmutable;
use DateTimeZone;
use Lcobucci\Clock\Clock;
use SprykerFeature\Shared\AgenticCommerce\AgenticCommerceConfig;

class OrderBudgetPeriodResolver implements OrderBudgetPeriodResolverInterface
{
    protected const string MODIFIER_START_OF_DAY = 'today';

    protected const string MODIFIER_START_OF_WEEK = 'monday this week';

    protected const string MODIFIER_START_OF_MONTH = 'first day of this month';

    public function __construct(protected Clock $clock)
    {
    }

    public function findPeriodStart(string $period, string $timezone): ?DateTimeImmutable
    {
        $now = $this->clock->now()->setTimezone(new DateTimeZone($timezone));

        return match ($period) {
            AgenticCommerceConfig::BUDGET_PERIOD_DAY => $now->modify(static::MODIFIER_START_OF_DAY),
            AgenticCommerceConfig::BUDGET_PERIOD_WEEK => $now->modify(static::MODIFIER_START_OF_WEEK)->modify(static::MODIFIER_START_OF_DAY),
            AgenticCommerceConfig::BUDGET_PERIOD_MONTH => $now->modify(static::MODIFIER_START_OF_MONTH)->modify(static::MODIFIER_START_OF_DAY),
            default => null,
        };
    }
}
