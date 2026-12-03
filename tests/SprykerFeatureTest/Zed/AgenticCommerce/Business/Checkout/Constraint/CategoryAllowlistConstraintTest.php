<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeatureTest\Zed\AgenticCommerce\Business\Checkout\Constraint;

use Codeception\Test\Unit;
use Generated\Shared\Transfer\AgenticCommerceConstraintFieldRequestTransfer;
use Generated\Shared\Transfer\CategoryTransfer;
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
 * @group CategoryAllowlistConstraintTest
 * Add your own group annotations below this line
 */
class CategoryAllowlistConstraintTest extends Unit
{
    protected AgenticCommerceBusinessTester $tester;

    public function testGivenARequestedCategoryWhenTheSubmittedCategoryIsTwoLevelsBelowItThenItIsNarrowerOrEqual(): void
    {
        // Arrange
        $requestedCategoryTransfer = $this->tester->haveCategoryBelow($this->tester->getRootCategory());
        $grandchildCategoryTransfer = $this->tester->haveCategoryBelow($this->tester->haveCategoryBelow($requestedCategoryTransfer));

        // Act
        $isNarrowerOrEqual = $this->tester->getFactory()->createCategoryAllowlistConstraint()
            ->isNarrowerOrEqual($this->createValue($requestedCategoryTransfer), $this->createValue($grandchildCategoryTransfer));

        // Assert
        $this->assertTrue($isNarrowerOrEqual);
    }

    public function testGivenARequestedCategoryWhenTheSubmittedCategoryIsInTwoPlacesAndOneIsBelowItThenItIsNarrowerOrEqual(): void
    {
        // Arrange
        $requestedCategoryTransfer = $this->tester->haveCategoryBelow($this->tester->getRootCategory());
        $otherCategoryTransfer = $this->tester->haveCategoryBelow($this->tester->getRootCategory());
        $categoryInTwoPlacesTransfer = $this->tester->haveCategoryBelow($otherCategoryTransfer, [$requestedCategoryTransfer]);

        // Act
        $isNarrowerOrEqual = $this->tester->getFactory()->createCategoryAllowlistConstraint()
            ->isNarrowerOrEqual($this->createValue($requestedCategoryTransfer), $this->createValue($categoryInTwoPlacesTransfer));

        // Assert
        $this->assertTrue($isNarrowerOrEqual);
    }

    public function testGivenARequestedCategoryWhenTheSubmittedCategoryIsBesideItThenItIsNotNarrowerOrEqual(): void
    {
        // Arrange
        $requestedCategoryTransfer = $this->tester->haveCategoryBelow($this->tester->getRootCategory());
        $siblingCategoryTransfer = $this->tester->haveCategoryBelow($this->tester->getRootCategory());

        // Act
        $isNarrowerOrEqual = $this->tester->getFactory()->createCategoryAllowlistConstraint()
            ->isNarrowerOrEqual($this->createValue($requestedCategoryTransfer), $this->createValue($siblingCategoryTransfer));

        // Assert
        $this->assertFalse($isNarrowerOrEqual);
    }

    public function testGivenACategoryTreeWhenGettingTheFieldThenOnlyAnOptionThatIsAParentIsSetAsParent(): void
    {
        // Arrange
        $topCategoryTransfer = $this->tester->haveCategoryBelow($this->tester->getRootCategory());
        $childCategoryTransfer = $this->tester->haveCategoryBelow($topCategoryTransfer);

        // Act
        $constraintFieldTransfer = $this->tester->getFactory()->createCategoryAllowlistConstraint()
            ->getFieldDefinition(new AgenticCommerceConstraintFieldRequestTransfer());

        // Assert
        $optionParents = $constraintFieldTransfer->getOptionParents();
        $this->assertSame($topCategoryTransfer->getCategoryKeyOrFail(), $optionParents[$childCategoryTransfer->getCategoryKeyOrFail()] ?? null);
        $this->assertArrayNotHasKey($topCategoryTransfer->getCategoryKeyOrFail(), $optionParents);
    }

    public function testGivenOptionKeysWhenGettingTheFieldThenOnlyTheseCategoriesAreOptions(): void
    {
        // Arrange
        $selectedCategoryTransfer = $this->tester->haveCategoryBelow($this->tester->getRootCategory());
        $otherCategoryTransfer = $this->tester->haveCategoryBelow($this->tester->getRootCategory());

        // Act
        $constraintFieldTransfer = $this->tester->getFactory()->createCategoryAllowlistConstraint()
            ->getFieldDefinition((new AgenticCommerceConstraintFieldRequestTransfer())->setOptionKeys([$selectedCategoryTransfer->getCategoryKeyOrFail()]));

        // Assert
        $this->assertSame([$selectedCategoryTransfer->getCategoryKeyOrFail()], array_keys($constraintFieldTransfer->getOptions()));
        $this->assertArrayNotHasKey($otherCategoryTransfer->getCategoryKeyOrFail(), $constraintFieldTransfer->getOptions());
    }

    /**
     * @return array<string, list<string>>
     */
    protected function createValue(CategoryTransfer $categoryTransfer): array
    {
        return [AgenticCommerceConfig::CONSTRAINT_VALUE_KEY_CATEGORY_KEYS => [$categoryTransfer->getCategoryKeyOrFail()]];
    }
}
