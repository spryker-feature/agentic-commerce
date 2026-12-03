<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeatureTest\Zed\AgenticCommerce\Business\Checkout\Budget;

use Codeception\Test\Unit;
use DateTimeImmutable;
use DateTimeZone;
use Lcobucci\Clock\FrozenClock;
use SprykerFeature\Shared\AgenticCommerce\AgenticCommerceConfig;
use SprykerFeatureTest\Zed\AgenticCommerce\AgenticCommerceBusinessTester;

/**
 * Auto-generated group annotations
 *
 * @group SprykerFeatureTest
 * @group Zed
 * @group AgenticCommerce
 * @group Business
 * @group Checkout
 * @group Budget
 * @group OrderBudgetPeriodResolverTest
 * Add your own group annotations below this line
 */
class OrderBudgetPeriodResolverTest extends Unit
{
    protected const string TIMEZONE_UTC = 'UTC';

    protected const string TIMEZONE_BERLIN = 'Europe/Berlin';

    protected const string TIMEZONE_NEW_YORK = 'America/New_York';

    protected const string DATE_TIME_FORMAT = 'Y-m-d H:i:s e';

    protected const string UNKNOWN_PERIOD = 'year';

    protected const string MONTH_STARTING_ON_A_SUNDAY = '2026-03';

    protected const int LAST_DAY_OF_A_LONG_MONTH = 31;

    protected const int MAXIMUM_CALENDAR_WEEKS_PER_MONTH = 6;

    protected const string DAY_OF_MONTH_FORMAT = '%s-%02d 12:00:00';

    protected AgenticCommerceBusinessTester $tester;

    /**
     * @dataProvider periodStartDataProvider
     */
    public function testGivenANowAndAStoreTimezoneWhenResolvingThePeriodStartThenItIsTheStartOfThePeriodInThatTimezone(
        string $nowInUtc,
        string $timezone,
        string $period,
        string $expectedPeriodStart
    ): void {
        // Arrange
        $this->haveNow($nowInUtc);

        // Act
        $periodStart = $this->tester->getFactory()->createOrderBudgetPeriodResolver()->findPeriodStart($period, $timezone);

        // Assert
        $this->assertSame($expectedPeriodStart, $periodStart?->format(static::DATE_TIME_FORMAT));
    }

    /**
     * @return array<string, array{string, string, string, string}>
     */
    public static function periodStartDataProvider(): array
    {
        return [
            'a Sunday late evening in Berlin belongs to the week that started on Monday' => [
                '2026-11-29 22:30:00',
                static::TIMEZONE_BERLIN,
                AgenticCommerceConfig::BUDGET_PERIOD_WEEK,
                '2026-11-23 00:00:00 Europe/Berlin',
            ],
            'just after midnight UTC is still the previous day in New York' => [
                '2026-12-01 00:30:00',
                static::TIMEZONE_NEW_YORK,
                AgenticCommerceConfig::BUDGET_PERIOD_DAY,
                '2026-11-30 00:00:00 America/New_York',
            ],
            'the last evening of a month in UTC is already the next month in Berlin' => [
                '2026-11-30 23:30:00',
                static::TIMEZONE_BERLIN,
                AgenticCommerceConfig::BUDGET_PERIOD_MONTH,
                '2026-12-01 00:00:00 Europe/Berlin',
            ],
        ];
    }

    public function testGivenAMonthStartingOnASundayWhenResolvingTheWeekOfEachOfItsDaysThenSixWeeklyBudgetsStartWithinTheMonth(): void
    {
        // Arrange
        $weekStarts = [];

        // Act
        for ($dayOfMonth = 1; $dayOfMonth <= static::LAST_DAY_OF_A_LONG_MONTH; $dayOfMonth++) {
            $this->haveNow(sprintf(static::DAY_OF_MONTH_FORMAT, static::MONTH_STARTING_ON_A_SUNDAY, $dayOfMonth));
            $weekStart = $this->tester->getFactory()->createOrderBudgetPeriodResolver()->findPeriodStart(AgenticCommerceConfig::BUDGET_PERIOD_WEEK, static::TIMEZONE_UTC);
            $weekStarts[$weekStart?->format(static::DATE_TIME_FORMAT)] = true;
        }

        // Assert
        $this->assertCount(static::MAXIMUM_CALENDAR_WEEKS_PER_MONTH, $weekStarts);
    }

    public function testGivenAnUnknownPeriodWhenResolvingThePeriodStartThenThereIsNone(): void
    {
        // Arrange
        $this->haveNow('2026-11-30 12:00:00');

        // Act
        $periodStart = $this->tester->getFactory()->createOrderBudgetPeriodResolver()->findPeriodStart(static::UNKNOWN_PERIOD, static::TIMEZONE_BERLIN);

        // Assert
        $this->assertNull($periodStart);
    }

    protected function haveNow(string $nowInUtc): void
    {
        $this->tester->mockFactoryMethod('getClock', new FrozenClock(new DateTimeImmutable($nowInUtc, new DateTimeZone(static::TIMEZONE_UTC))));
    }
}
