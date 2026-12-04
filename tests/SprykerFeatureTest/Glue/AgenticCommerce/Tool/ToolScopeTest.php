<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeatureTest\Glue\AgenticCommerce\Tool;

use Codeception\Test\Unit;
use ReflectionClass;
use SprykerFeature\Glue\AgenticCommerce\Tool\Cart\GetCartTool;
use SprykerFeature\Glue\AgenticCommerce\Tool\Cart\GetOrderTool;
use SprykerFeature\Glue\AgenticCommerce\Tool\Cart\UpdateCartTool;
use SprykerFeature\Glue\AgenticCommerce\Tool\Catalog\GetCompanyContextTool;
use SprykerFeature\Glue\AgenticCommerce\Tool\Catalog\GetProductTool;
use SprykerFeature\Glue\AgenticCommerce\Tool\Catalog\SearchProductsTool;
use SprykerFeature\Glue\AgenticCommerce\Tool\Handoff\GetCartHandoffLinkTool;
use SprykerFeature\Glue\AgenticCommerce\Tool\ToolInterface;
use SprykerFeature\Service\AgenticCommerce\Plugin\AgenticCommerce\CommerceAgenticCommerceMcpToolScopeProviderPlugin;

/**
 * Auto-generated group annotations
 *
 * @group SprykerFeatureTest
 * @group Glue
 * @group AgenticCommerce
 * @group Tool
 * @group ToolScopeTest
 * Add your own group annotations below this line
 */
class ToolScopeTest extends Unit
{
    /**
     * @dataProvider toolClassDataProvider
     *
     * @param class-string<\SprykerFeature\Glue\AgenticCommerce\Tool\ToolInterface> $toolClass
     */
    public function testGivenAToolWhenComparingItWithTheScopeMapThenTheMapNamesItWithTheSameScope(string $toolClass): void
    {
        // Arrange
        $tool = (new ReflectionClass($toolClass))->newInstanceWithoutConstructor();
        $toolScopes = (new CommerceAgenticCommerceMcpToolScopeProviderPlugin())->getToolScopes();

        // Act
        $mappedScope = $toolScopes[$tool->getName()] ?? null;

        // Assert
        $this->assertInstanceOf(ToolInterface::class, $tool);
        $this->assertSame($tool->getScope(), $mappedScope);
    }

    /**
     * @return array<string, array{class-string<\SprykerFeature\Glue\AgenticCommerce\Tool\ToolInterface>}>
     */
    public static function toolClassDataProvider(): array
    {
        return [
            'search products' => [SearchProductsTool::class],
            'get product' => [GetProductTool::class],
            'get company context' => [GetCompanyContextTool::class],
            'get cart' => [GetCartTool::class],
            'update cart' => [UpdateCartTool::class],
            'get order' => [GetOrderTool::class],
            'get cart handoff link' => [GetCartHandoffLinkTool::class],
        ];
    }
}
