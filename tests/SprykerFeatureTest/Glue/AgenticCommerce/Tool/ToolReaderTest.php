<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeatureTest\Glue\AgenticCommerce\Tool;

use Codeception\Test\Unit;
use LogicException;
use SprykerFeature\Glue\AgenticCommerce\Tool\Catalog\GetProductTool;
use SprykerFeature\Glue\AgenticCommerce\Tool\Catalog\SearchProductsTool;
use SprykerFeature\Glue\AgenticCommerce\Tool\ToolReader;

/**
 * Auto-generated group annotations
 *
 * @group SprykerFeatureTest
 * @group Glue
 * @group AgenticCommerce
 * @group Tool
 * @group ToolReaderTest
 * Add your own group annotations below this line
 */
class ToolReaderTest extends Unit
{
    public function testGivenTwoToolsWithTheSameNameWhenBuildingTheReaderThenItFails(): void
    {
        // Arrange
        $tools = [
            $this->createConfiguredMock(SearchProductsTool::class, ['getName' => SearchProductsTool::NAME]),
            $this->createConfiguredMock(GetProductTool::class, ['getName' => SearchProductsTool::NAME]),
        ];

        // Assert
        $this->expectException(LogicException::class);

        // Act
        new ToolReader($tools);
    }

    public function testGivenARegisteredToolWhenFindingItByNameThenItIsReturned(): void
    {
        // Arrange
        $getProductTool = $this->createConfiguredMock(GetProductTool::class, ['getName' => GetProductTool::NAME]);
        $toolReader = new ToolReader([
            $this->createConfiguredMock(SearchProductsTool::class, ['getName' => SearchProductsTool::NAME]),
            $getProductTool,
        ]);

        // Act
        $tool = $toolReader->findToolByName(GetProductTool::NAME);

        // Assert
        $this->assertSame($getProductTool, $tool);
    }

    public function testGivenNoToolWithTheNameWhenFindingItThenNullIsReturned(): void
    {
        // Arrange
        $toolReader = new ToolReader([
            $this->createConfiguredMock(SearchProductsTool::class, ['getName' => SearchProductsTool::NAME]),
        ]);

        // Act
        $tool = $toolReader->findToolByName('place_order');

        // Assert
        $this->assertNull($tool);
    }
}
