<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeatureTest\Zed\AgenticCommerce\Business\Checkout\Constraint;

use Codeception\Test\Unit;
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
 * @group Constraint
 * @group OrderBudgetConstraintIsNarrowerOrEqualTest
 * Add your own group annotations below this line
 */
class OrderBudgetConstraintIsNarrowerOrEqualTest extends Unit
{
    protected const string CURRENCY_CODE = 'EUR';

    protected const int MONTHLY_BUDGET_AMOUNT = 600;

    protected const int WEEKLY_AMOUNT_SIX_TIMES_WITHIN = 100;

    protected const int WEEKLY_AMOUNT_SIX_TIMES_ABOVE = 101;

    protected const int DAILY_AMOUNT_31_TIMES_WITHIN = 19;

    protected const int DAILY_AMOUNT_31_TIMES_ABOVE = 20;

    protected const int SMALLEST_AMOUNT = 1;

    protected AgenticCommerceBusinessTester $tester;

    /**
     * @dataProvider submittedPeriodDataProvider
     */
    public function testGivenAMonthlyBudgetWhenAShorterPeriodIsSubmittedThenItCountsAsOftenAsItCanTouchTheMonth(
        string $submittedPeriod,
        int $submittedAmount,
        bool $expectedIsNarrowerOrEqual
    ): void {
        // Arrange
        $requestedValue = $this->createValue(static::MONTHLY_BUDGET_AMOUNT, AgenticCommerceConfig::BUDGET_PERIOD_MONTH);
        $submittedValue = $this->createValue($submittedAmount, $submittedPeriod);

        // Act
        $isNarrowerOrEqual = $this->tester->getFactory()->createOrderBudgetConstraint()->isNarrowerOrEqual($requestedValue, $submittedValue);

        // Assert
        $this->assertSame($expectedIsNarrowerOrEqual, $isNarrowerOrEqual);
    }

    /**
     * @return array<string, array{string, int, bool}>
     */
    public static function submittedPeriodDataProvider(): array
    {
        return [
            'six weeks fit the month' => [AgenticCommerceConfig::BUDGET_PERIOD_WEEK, static::WEEKLY_AMOUNT_SIX_TIMES_WITHIN, true],
            'six weeks exceed the month' => [AgenticCommerceConfig::BUDGET_PERIOD_WEEK, static::WEEKLY_AMOUNT_SIX_TIMES_ABOVE, false],
            '31 days fit the month' => [AgenticCommerceConfig::BUDGET_PERIOD_DAY, static::DAILY_AMOUNT_31_TIMES_WITHIN, true],
            '31 days exceed the month' => [AgenticCommerceConfig::BUDGET_PERIOD_DAY, static::DAILY_AMOUNT_31_TIMES_ABOVE, false],
        ];
    }

    public function testGivenAWeeklyBudgetWhenAMonthIsSubmittedThenItIsNeverNarrowerOrEqual(): void
    {
        // Arrange
        $requestedValue = $this->createValue(static::MONTHLY_BUDGET_AMOUNT, AgenticCommerceConfig::BUDGET_PERIOD_WEEK);
        $submittedValue = $this->createValue(static::SMALLEST_AMOUNT, AgenticCommerceConfig::BUDGET_PERIOD_MONTH);

        // Act
        $isNarrowerOrEqual = $this->tester->getFactory()->createOrderBudgetConstraint()->isNarrowerOrEqual($requestedValue, $submittedValue);

        // Assert
        $this->assertFalse($isNarrowerOrEqual);
    }

    /**
     * @return array<string, int|string>
     */
    protected function createValue(int $amount, string $period): array
    {
        return [
            AgenticCommerceConfig::CONSTRAINT_VALUE_KEY_AMOUNT => $amount,
            AgenticCommerceConfig::CONSTRAINT_VALUE_KEY_CURRENCY => static::CURRENCY_CODE,
            AgenticCommerceConfig::CONSTRAINT_VALUE_KEY_PERIOD => $period,
        ];
    }
}
