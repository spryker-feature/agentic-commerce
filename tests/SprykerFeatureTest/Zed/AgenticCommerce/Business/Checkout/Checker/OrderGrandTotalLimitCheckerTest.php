<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeatureTest\Zed\AgenticCommerce\Business\Checkout\Checker;

use Codeception\Test\Unit;
use Generated\Shared\Transfer\AgenticCommerceConsentConstraintTransfer;
use Generated\Shared\Transfer\AgenticCommerceConsentTransfer;
use Generated\Shared\Transfer\CurrencyTransfer;
use Generated\Shared\Transfer\MoneyTransfer;
use Generated\Shared\Transfer\QuoteTransfer;
use Generated\Shared\Transfer\TotalsTransfer;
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
 * @group Checker
 * @group OrderGrandTotalLimitCheckerTest
 * Add your own group annotations below this line
 */
class OrderGrandTotalLimitCheckerTest extends Unit
{
    protected const string CURRENCY_CODE = 'EUR';

    protected const string OTHER_CURRENCY_CODE = 'CHF';

    protected const int LIMIT_AMOUNT = 10000;

    protected const int BELOW_LIMIT_AMOUNT = 9999;

    protected const int ABOVE_LIMIT_AMOUNT = 10001;

    protected AgenticCommerceBusinessTester $tester;

    /**
     * @dataProvider allowedGrandTotalDataProvider
     */
    public function testGivenAGrandTotalNotAboveTheLimitWhenCheckingThenTheResultIsAllowed(int $grandTotal): void
    {
        // Arrange
        $quoteTransfer = $this->createQuote($grandTotal, static::CURRENCY_CODE);

        // Act
        $checkTransfer = $this->tester->getFactory()->createOrderGrandTotalLimitChecker()->check($this->createLimit(), $quoteTransfer, new AgenticCommerceConsentTransfer());

        // Assert
        $this->assertSame(AgenticCommerceConfig::RESULT_ALLOWED, $checkTransfer->getResult());
        $this->assertNull($checkTransfer->getReason());
    }

    /**
     * @return array<string, array{int}>
     */
    public static function allowedGrandTotalDataProvider(): array
    {
        return [
            'below the limit' => [static::BELOW_LIMIT_AMOUNT],
            'exactly the limit' => [static::LIMIT_AMOUNT],
        ];
    }

    public function testGivenAGrandTotalAboveTheLimitWhenCheckingThenItIsRefusedAsLimitExceeded(): void
    {
        // Arrange
        $quoteTransfer = $this->createQuote(static::ABOVE_LIMIT_AMOUNT, static::CURRENCY_CODE);

        // Act
        $checkTransfer = $this->tester->getFactory()->createOrderGrandTotalLimitChecker()->check($this->createLimit(), $quoteTransfer, new AgenticCommerceConsentTransfer());

        // Assert
        $this->assertSame(AgenticCommerceConfig::RESULT_REFUSED, $checkTransfer->getResult());
        $this->assertSame(AgenticCommerceConfig::REASON_LIMIT_EXCEEDED, $checkTransfer->getReason());
    }

    public function testGivenAGrandTotalAboveTheLimitWhenCheckingThenTheRefusalNamesTheLimitFormattedInItsCurrency(): void
    {
        // Arrange
        $quoteTransfer = $this->createQuote(static::ABOVE_LIMIT_AMOUNT, static::CURRENCY_CODE);
        $formattedLimit = $this->tester->getLocator()->money()->facade()->formatWithSymbol(
            (new MoneyTransfer())->setAmount((string)static::LIMIT_AMOUNT)->setCurrency((new CurrencyTransfer())->setCode(static::CURRENCY_CODE)),
        );

        // Act
        $checkTransfer = $this->tester->getFactory()->createOrderGrandTotalLimitChecker()->check($this->createLimit(), $quoteTransfer, new AgenticCommerceConsentTransfer());

        // Assert
        $this->assertStringContainsString($formattedLimit, (string)$checkTransfer->getReasonDescription());
        $this->assertStringNotContainsString((string)static::LIMIT_AMOUNT, (string)$checkTransfer->getReasonDescription());
    }

    public function testGivenAQuoteInAnotherCurrencyWhenCheckingThenItIsRefusedAsLimitExceeded(): void
    {
        // Arrange
        $quoteTransfer = $this->createQuote(static::BELOW_LIMIT_AMOUNT, static::OTHER_CURRENCY_CODE);

        // Act
        $checkTransfer = $this->tester->getFactory()->createOrderGrandTotalLimitChecker()->check($this->createLimit(), $quoteTransfer, new AgenticCommerceConsentTransfer());

        // Assert
        $this->assertSame(AgenticCommerceConfig::REASON_LIMIT_EXCEEDED, $checkTransfer->getReason());
    }

    public function testGivenAQuoteWithoutGrandTotalWhenCheckingThenItIsRefusedAsLimitExceeded(): void
    {
        // Arrange
        $quoteTransfer = $this->createQuote(static::BELOW_LIMIT_AMOUNT, static::CURRENCY_CODE)->setTotals(new TotalsTransfer());

        // Act
        $checkTransfer = $this->tester->getFactory()->createOrderGrandTotalLimitChecker()->check($this->createLimit(), $quoteTransfer, new AgenticCommerceConsentTransfer());

        // Assert
        $this->assertSame(AgenticCommerceConfig::REASON_LIMIT_EXCEEDED, $checkTransfer->getReason());
    }

    /**
     * @dataProvider incompleteLimitDataProvider
     *
     * @param array<string, mixed> $limitValue
     */
    public function testGivenALimitWithoutAmountOrCurrencyWhenCheckingThenItIsRefusedAsLimitExceeded(array $limitValue): void
    {
        // Arrange
        $limitTransfer = $this->tester->createConsentConstraint(AgenticCommerceConfig::CONSTRAINT_TYPE_ORDER_TOTAL_LIMIT, $limitValue);
        $quoteTransfer = $this->createQuote(static::BELOW_LIMIT_AMOUNT, static::CURRENCY_CODE);

        // Act
        $checkTransfer = $this->tester->getFactory()->createOrderGrandTotalLimitChecker()->check($limitTransfer, $quoteTransfer, new AgenticCommerceConsentTransfer());

        // Assert
        $this->assertSame(AgenticCommerceConfig::REASON_LIMIT_EXCEEDED, $checkTransfer->getReason());
    }

    /**
     * @return array<string, array{array<string, mixed>}>
     */
    public static function incompleteLimitDataProvider(): array
    {
        return [
            'no amount' => [[AgenticCommerceConfig::CONSTRAINT_VALUE_KEY_CURRENCY => static::CURRENCY_CODE]],
            'no currency' => [[AgenticCommerceConfig::CONSTRAINT_VALUE_KEY_AMOUNT => static::LIMIT_AMOUNT]],
        ];
    }

    protected function createLimit(): AgenticCommerceConsentConstraintTransfer
    {
        return $this->tester->createConsentConstraint(AgenticCommerceConfig::CONSTRAINT_TYPE_ORDER_TOTAL_LIMIT, [
            AgenticCommerceConfig::CONSTRAINT_VALUE_KEY_AMOUNT => static::LIMIT_AMOUNT,
            AgenticCommerceConfig::CONSTRAINT_VALUE_KEY_CURRENCY => static::CURRENCY_CODE,
        ]);
    }

    protected function createQuote(int $grandTotal, string $currencyCode): QuoteTransfer
    {
        return (new QuoteTransfer())
            ->setCurrency((new CurrencyTransfer())->setCode($currencyCode))
            ->setTotals((new TotalsTransfer())->setGrandTotal($grandTotal));
    }
}
