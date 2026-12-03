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
 * @group OrderGrandTotalLimitConstraintIsNarrowerOrEqualTest
 * Add your own group annotations below this line
 */
class OrderGrandTotalLimitConstraintIsNarrowerOrEqualTest extends Unit
{
    protected const string CURRENCY_CODE = 'EUR';

    protected const string OTHER_CURRENCY_CODE = 'CHF';

    protected const int REQUESTED_AMOUNT = 10000;

    protected const int LOWER_AMOUNT = 9000;

    protected const int HIGHER_AMOUNT = 11000;

    protected AgenticCommerceBusinessTester $tester;

    /**
     * @dataProvider submittedAmountDataProvider
     */
    public function testGivenTheSameCurrencyWhenComparingThenTheSubmittedAmountMustNotBeGreater(int $submittedAmount, bool $expectedIsNarrowerOrEqual): void
    {
        // Arrange
        $requestedValue = $this->createValue(static::REQUESTED_AMOUNT, static::CURRENCY_CODE);
        $submittedValue = $this->createValue($submittedAmount, static::CURRENCY_CODE);

        // Act
        $isNarrowerOrEqual = $this->tester->getFactory()->createOrderGrandTotalLimitConstraint()->isNarrowerOrEqual($requestedValue, $submittedValue);

        // Assert
        $this->assertSame($expectedIsNarrowerOrEqual, $isNarrowerOrEqual);
    }

    /**
     * @return array<string, array{int, bool}>
     */
    public static function submittedAmountDataProvider(): array
    {
        return [
            'lower' => [static::LOWER_AMOUNT, true],
            'equal' => [static::REQUESTED_AMOUNT, true],
            'higher' => [static::HIGHER_AMOUNT, false],
        ];
    }

    public function testGivenAnotherCurrencyWhenComparingThenItIsNotNarrowerOrEqual(): void
    {
        // Arrange
        $requestedValue = $this->createValue(static::REQUESTED_AMOUNT, static::CURRENCY_CODE);
        $submittedValue = $this->createValue(static::LOWER_AMOUNT, static::OTHER_CURRENCY_CODE);

        // Act
        $isNarrowerOrEqual = $this->tester->getFactory()->createOrderGrandTotalLimitConstraint()->isNarrowerOrEqual($requestedValue, $submittedValue);

        // Assert
        $this->assertFalse($isNarrowerOrEqual);
    }

    /**
     * @dataProvider malformedValueDataProvider
     *
     * @param array<string, mixed> $requestedValue
     * @param array<string, mixed> $submittedValue
     */
    public function testGivenAMalformedValueWhenComparingThenItIsNotNarrowerOrEqual(array $requestedValue, array $submittedValue): void
    {
        // Arrange
        $constraint = $this->tester->getFactory()->createOrderGrandTotalLimitConstraint();

        // Act
        $isNarrowerOrEqual = $constraint->isNarrowerOrEqual($requestedValue, $submittedValue);

        // Assert
        $this->assertFalse($isNarrowerOrEqual);
    }

    /**
     * @return array<string, array{array<string, mixed>, array<string, mixed>}>
     */
    public static function malformedValueDataProvider(): array
    {
        return [
            'requested amount missing' => [
                [AgenticCommerceConfig::CONSTRAINT_VALUE_KEY_CURRENCY => static::CURRENCY_CODE],
                static::createValue(static::LOWER_AMOUNT, static::CURRENCY_CODE),
            ],
            'submitted amount a string' => [
                static::createValue(static::REQUESTED_AMOUNT, static::CURRENCY_CODE),
                [
                    AgenticCommerceConfig::CONSTRAINT_VALUE_KEY_AMOUNT => (string)static::LOWER_AMOUNT,
                    AgenticCommerceConfig::CONSTRAINT_VALUE_KEY_CURRENCY => static::CURRENCY_CODE,
                ],
            ],
            'requested currency missing' => [
                [AgenticCommerceConfig::CONSTRAINT_VALUE_KEY_AMOUNT => static::REQUESTED_AMOUNT],
                [AgenticCommerceConfig::CONSTRAINT_VALUE_KEY_AMOUNT => static::LOWER_AMOUNT],
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected static function createValue(int $amount, string $currencyCode): array
    {
        return [
            AgenticCommerceConfig::CONSTRAINT_VALUE_KEY_AMOUNT => $amount,
            AgenticCommerceConfig::CONSTRAINT_VALUE_KEY_CURRENCY => $currencyCode,
        ];
    }
}
