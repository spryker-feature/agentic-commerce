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
use Generated\Shared\Transfer\AgenticCommerceOrderPlacementCheckTransfer;
use Generated\Shared\Transfer\CategoryTransfer;
use Generated\Shared\Transfer\QuoteTransfer;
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
 * @group CategoryAllowlistCheckerTest
 * Add your own group annotations below this line
 */
class CategoryAllowlistCheckerTest extends Unit
{
    protected AgenticCommerceBusinessTester $tester;

    public function testGivenAnAllowedCategoryWhenTheProductIsInACategoryTwoLevelsBelowItThenTheOrderIsAllowed(): void
    {
        // Arrange
        $allowedCategoryTransfer = $this->tester->haveCategoryBelow($this->tester->getRootCategory());
        $childCategoryTransfer = $this->tester->haveCategoryBelow($allowedCategoryTransfer);
        $grandchildCategoryTransfer = $this->tester->haveCategoryBelow($childCategoryTransfer);

        // Act
        $checkTransfer = $this->check($allowedCategoryTransfer, $this->tester->haveQuoteWithProductInCategory($grandchildCategoryTransfer));

        // Assert
        $this->assertSame(AgenticCommerceConfig::RESULT_ALLOWED, $checkTransfer->getResult());
    }

    public function testGivenACategoryInTwoPlacesOfTheTreeWhenOnlyOnePlaceIsBelowTheAllowedCategoryThenTheOrderIsAllowed(): void
    {
        // Arrange
        $allowedCategoryTransfer = $this->tester->haveCategoryBelow($this->tester->getRootCategory());
        $otherCategoryTransfer = $this->tester->haveCategoryBelow($this->tester->getRootCategory());
        $categoryInTwoPlacesTransfer = $this->tester->haveCategoryBelow($otherCategoryTransfer, [$allowedCategoryTransfer]);

        // Act
        $checkTransfer = $this->check($allowedCategoryTransfer, $this->tester->haveQuoteWithProductInCategory($categoryInTwoPlacesTransfer));

        // Assert
        $this->assertSame(AgenticCommerceConfig::RESULT_ALLOWED, $checkTransfer->getResult());
    }

    public function testGivenAProductOutsideTheAllowedCategoryWhenCheckingThenItIsRefusedAsCategoryNotAllowed(): void
    {
        // Arrange
        $allowedCategoryTransfer = $this->tester->haveCategoryBelow($this->tester->getRootCategory());
        $otherCategoryTransfer = $this->tester->haveCategoryBelow($this->tester->getRootCategory());

        // Act
        $checkTransfer = $this->check($allowedCategoryTransfer, $this->tester->haveQuoteWithProductInCategory($otherCategoryTransfer));

        // Assert
        $this->assertSame(AgenticCommerceConfig::RESULT_REFUSED, $checkTransfer->getResult());
        $this->assertSame(AgenticCommerceConfig::REASON_CATEGORY_NOT_ALLOWED, $checkTransfer->getReason());
    }

    protected function check(CategoryTransfer $allowedCategoryTransfer, QuoteTransfer $quoteTransfer): AgenticCommerceOrderPlacementCheckTransfer
    {
        $constraintTransfer = (new AgenticCommerceConsentConstraintTransfer())
            ->setType(AgenticCommerceConfig::CONSTRAINT_TYPE_CATEGORY_ALLOWLIST)
            ->setValue([AgenticCommerceConfig::CONSTRAINT_VALUE_KEY_CATEGORY_KEYS => [$allowedCategoryTransfer->getCategoryKeyOrFail()]]);

        return $this->tester->getFactory()->createCategoryAllowlistChecker()->check($constraintTransfer, $quoteTransfer, new AgenticCommerceConsentTransfer());
    }
}
