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
use SprykerFeature\Service\AgenticCommerce\Scope\ScopeRoleMapper;
use Symfony\Component\Yaml\Yaml;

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
    protected const string TOOL_RESOURCE_FILE = __DIR__ . '/../../../../../resources/api/storefront/agentic-commerce-tools.resource.yml';

    /**
     * The MCP server ships this tool itself, so the map declares it although the module has no class for it.
     */
    protected const string TOOL_HEALTH_CHECK = 'health-check';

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

    public function testGivenTheScopeMapWhenListingItsToolsThenItNamesOnlyTheToolsOfTheModuleAndTheHealthCheck(): void
    {
        // Arrange
        $expectedToolNames = [static::TOOL_HEALTH_CHECK];

        foreach (static::toolClassDataProvider() as [$toolClass]) {
            $expectedToolNames[] = (new ReflectionClass($toolClass))->newInstanceWithoutConstructor()->getName();
        }

        // Act
        $mappedToolNames = array_keys((new CommerceAgenticCommerceMcpToolScopeProviderPlugin())->getToolScopes());

        // Assert
        sort($expectedToolNames);
        sort($mappedToolNames);
        $this->assertSame($expectedToolNames, $mappedToolNames);
    }

    /**
     * @dataProvider toolClassDataProvider
     *
     * @param class-string<\SprykerFeature\Glue\AgenticCommerce\Tool\ToolInterface> $toolClass
     */
    public function testGivenAToolWhenReadingItsOperationInTheResourceFileThenTheOperationRequiresTheRoleOfTheScopeOfTheTool(string $toolClass): void
    {
        // Arrange
        $tool = (new ReflectionClass($toolClass))->newInstanceWithoutConstructor();
        $operations = Yaml::parseFile(static::TOOL_RESOURCE_FILE)['resource']['operations'];

        // Act
        $toolOperations = array_values(array_filter(
            $operations,
            static fn (array $operation): bool => ($operation['mcp']['name'] ?? null) === $tool->getName(),
        ));

        // Assert
        $this->assertCount(1, $toolOperations, $tool->getName());
        $this->assertSame($tool->getName(), $toolOperations[0]['mcp']['name']);
        $this->assertSame(
            sprintf("is_granted('%s')", (new ScopeRoleMapper())->mapScopeToRole($tool->getScope())),
            $toolOperations[0]['security'],
        );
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
