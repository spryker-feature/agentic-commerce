<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeatureTest\Zed\AgenticCommerce\Business\Checkout\Limit;

use Codeception\Test\Unit;
use SprykerFeatureTest\Zed\AgenticCommerce\AgenticCommerceBusinessTester;

/**
 * Auto-generated group annotations
 *
 * @group SprykerFeatureTest
 * @group Zed
 * @group AgenticCommerce
 * @group Business
 * @group Checkout
 * @group Limit
 * @group CompanyUserOrderGrandTotalLimitReaderTest
 * Add your own group annotations below this line
 */
class CompanyUserOrderGrandTotalLimitReaderTest extends Unit
{
    protected const int ROLE_LIMIT_AMOUNT = 50000;

    protected const int LOWER_ROLE_LIMIT_AMOUNT = 30000;

    protected const string STORE_NAME = 'DE';

    protected const string CURRENCY_CODE = 'EUR';

    protected const string OTHER_CURRENCY_CODE = 'CHF';

    protected AgenticCommerceBusinessTester $tester;

    public function testGivenARoleLimitForDeEurWhenReadingTheLimitForDeEurThenItIsReturnedAndForChfItIsNull(): void
    {
        // Arrange
        $setup = $this->tester->haveCompanyUserWithPlaceOrderLimit(static::ROLE_LIMIT_AMOUNT, static::STORE_NAME, static::CURRENCY_CODE);

        // Act
        $limitEur = $this->tester->getFactory()->createCompanyUserOrderGrandTotalLimitReader()->findOrderTotalLimit($setup->getPrincipal(), static::STORE_NAME, static::CURRENCY_CODE);
        $limitChf = $this->tester->getFactory()->createCompanyUserOrderGrandTotalLimitReader()->findOrderTotalLimit($setup->getPrincipal(), static::STORE_NAME, static::OTHER_CURRENCY_CODE);

        // Assert
        $this->assertSame(static::ROLE_LIMIT_AMOUNT, $limitEur);
        $this->assertNull($limitChf);
    }

    public function testGivenTwoRolesWithDifferentLimitsWhenReadingTheLimitThenTheHighestIsReturned(): void
    {
        // Arrange
        $setup = $this->tester->haveCompanyUserWithPlaceOrderLimit(static::LOWER_ROLE_LIMIT_AMOUNT, static::STORE_NAME, static::CURRENCY_CODE);
        $this->tester->addPlaceOrderLimitRole($setup, static::ROLE_LIMIT_AMOUNT);

        // Act
        $limit = $this->tester->getFactory()->createCompanyUserOrderGrandTotalLimitReader()->findOrderTotalLimit($setup->getPrincipal(), static::STORE_NAME, static::CURRENCY_CODE);

        // Assert
        $this->assertSame(static::ROLE_LIMIT_AMOUNT, $limit);
    }
}
