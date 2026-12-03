<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeatureTest\Zed\AgenticCommerce\Business\Checkout\Constraint;

use Codeception\Test\Unit;
use Generated\Shared\Transfer\AgenticCommerceConstraintFieldRequestTransfer;
use Generated\Shared\Transfer\ErrorTransfer;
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
 * @group OrderGrandTotalLimitConstraintValidateTest
 * Add your own group annotations below this line
 */
class OrderGrandTotalLimitConstraintValidateTest extends Unit
{
    protected const string CURRENCY_CODE = 'EUR';

    protected const string OTHER_CURRENCY_CODE = 'CHF';

    protected const int VALID_AMOUNT = 10000;

    protected const string ERROR_AMOUNT_POSITIVE = 'agentic_commerce.constraint.order_total_limit.validation.amount_positive';

    protected const string ERROR_CURRENCY_MISMATCH = 'agentic_commerce.constraint.order_total_limit.validation.currency_mismatch';

    protected AgenticCommerceBusinessTester $tester;

    /**
     * @dataProvider invalidAmountDataProvider
     */
    public function testGivenAnAmountThatIsNoIntegerAboveZeroWhenValidatingThenTheAmountErrorIsReturned(mixed $amount): void
    {
        // Arrange
        $value = [
            AgenticCommerceConfig::CONSTRAINT_VALUE_KEY_AMOUNT => $amount,
            AgenticCommerceConfig::CONSTRAINT_VALUE_KEY_CURRENCY => static::CURRENCY_CODE,
        ];

        // Act
        $errorTransfers = $this->tester->getFactory()->createOrderGrandTotalLimitConstraint()->validate($value, $this->createFieldRequest(static::CURRENCY_CODE));

        // Assert
        $this->assertSame([static::ERROR_AMOUNT_POSITIVE], $this->getMessages($errorTransfers));
    }

    /**
     * @return array<string, array{mixed}>
     */
    public static function invalidAmountDataProvider(): array
    {
        return [
            'zero' => [0],
            'negative' => [-1],
            'numeric string' => ['10000'],
            'missing' => [null],
        ];
    }

    public function testGivenACurrencyOtherThanTheRequestCurrencyWhenValidatingThenTheCurrencyErrorIsReturned(): void
    {
        // Arrange
        $value = [
            AgenticCommerceConfig::CONSTRAINT_VALUE_KEY_AMOUNT => static::VALID_AMOUNT,
            AgenticCommerceConfig::CONSTRAINT_VALUE_KEY_CURRENCY => static::OTHER_CURRENCY_CODE,
        ];

        // Act
        $errorTransfers = $this->tester->getFactory()->createOrderGrandTotalLimitConstraint()->validate($value, $this->createFieldRequest(static::CURRENCY_CODE));

        // Assert
        $this->assertSame([static::ERROR_CURRENCY_MISMATCH], $this->getMessages($errorTransfers));
    }

    public function testGivenARequestWithoutCurrencyWhenValidatingThenTheCurrencyErrorIsReturned(): void
    {
        // Arrange
        $value = [
            AgenticCommerceConfig::CONSTRAINT_VALUE_KEY_AMOUNT => static::VALID_AMOUNT,
            AgenticCommerceConfig::CONSTRAINT_VALUE_KEY_CURRENCY => static::CURRENCY_CODE,
        ];

        // Act
        $errorTransfers = $this->tester->getFactory()->createOrderGrandTotalLimitConstraint()->validate($value, $this->createFieldRequest(null));

        // Assert
        $this->assertSame([static::ERROR_CURRENCY_MISMATCH], $this->getMessages($errorTransfers));
    }

    public function testGivenAValidValueWhenValidatingThenNoErrorIsReturned(): void
    {
        // Arrange
        $value = [
            AgenticCommerceConfig::CONSTRAINT_VALUE_KEY_AMOUNT => static::VALID_AMOUNT,
            AgenticCommerceConfig::CONSTRAINT_VALUE_KEY_CURRENCY => static::CURRENCY_CODE,
        ];

        // Act
        $errorTransfers = $this->tester->getFactory()->createOrderGrandTotalLimitConstraint()->validate($value, $this->createFieldRequest(static::CURRENCY_CODE));

        // Assert
        $this->assertSame([], $errorTransfers);
    }

    protected function createFieldRequest(?string $currencyCode): AgenticCommerceConstraintFieldRequestTransfer
    {
        return $this->tester->createFieldRequest(AgenticCommerceConfig::PRINCIPAL_TYPE_CUSTOMER, [AgenticCommerceConfig::SCOPE_ORDER_PLACE], $currencyCode);
    }

    /**
     * @param list<\Generated\Shared\Transfer\ErrorTransfer> $errorTransfers
     *
     * @return list<string|null>
     */
    protected function getMessages(array $errorTransfers): array
    {
        return array_map(static fn (ErrorTransfer $errorTransfer): ?string => $errorTransfer->getMessage(), $errorTransfers);
    }
}
