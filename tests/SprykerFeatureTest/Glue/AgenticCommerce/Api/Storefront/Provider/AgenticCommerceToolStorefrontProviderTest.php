<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeatureTest\Glue\AgenticCommerce\Api\Storefront\Provider;

use ApiPlatform\Metadata\Get;
use Codeception\Test\Unit;
use Generated\Api\Storefront\AgenticCommerceToolStorefrontResource;
use Generated\Shared\Transfer\AgenticCommerceToolResultTransfer;
use LogicException;
use Spryker\Service\Serializer\SerializerService;
use SprykerFeature\Glue\AgenticCommerce\Api\Storefront\Mapper\AgenticCommerceToolResourceMapper;
use SprykerFeature\Glue\AgenticCommerce\Api\Storefront\Provider\AgenticCommerceToolStorefrontProvider;
use SprykerFeature\Glue\AgenticCommerce\Tool\Cart\GetCartTool;
use SprykerFeature\Glue\AgenticCommerce\Tool\Cart\GetOrderTool;
use SprykerFeature\Glue\AgenticCommerce\Tool\Cart\UpdateCartTool;
use SprykerFeature\Glue\AgenticCommerce\Tool\Catalog\GetCompanyContextTool;
use SprykerFeature\Glue\AgenticCommerce\Tool\Catalog\GetProductTool;
use SprykerFeature\Glue\AgenticCommerce\Tool\Catalog\SearchProductsTool;
use SprykerFeature\Glue\AgenticCommerce\Tool\Handoff\GetCartHandoffLinkTool;
use SprykerFeature\Glue\AgenticCommerce\Tool\ToolReader;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Auto-generated group annotations
 *
 * @group SprykerFeatureTest
 * @group Glue
 * @group AgenticCommerce
 * @group Api
 * @group Storefront
 * @group Provider
 * @group AgenticCommerceToolStorefrontProviderTest
 * Add your own group annotations below this line
 */
class AgenticCommerceToolStorefrontProviderTest extends Unit
{
    protected const string EXTRA_PROPERTY_TOOL_NAME = 'mcpToolName';

    protected const string REQUEST_ATTRIBUTE_RESPONSE_STATUS_CODE = '_spryker_response_status_code';

    protected const string ORDER_REFERENCE = 'DE--1';

    protected const string ERROR_NOT_FOUND = 'not_found';

    public function testGivenAnOperationOfAToolWhenProvidingThenTheToolRunsWithTheQueryParametersAndTheResourceCarriesItsResult(): void
    {
        // Arrange
        $getOrderToolMock = $this->createConfiguredMock(GetOrderTool::class, ['getName' => GetOrderTool::NAME]);
        $getOrderToolMock->expects($this->once())
            ->method('execute')
            ->with([GetOrderTool::ARGUMENT_ORDER_REFERENCE => static::ORDER_REFERENCE])
            ->willReturn((new AgenticCommerceToolResultTransfer())->setStatus(Response::HTTP_OK)->setOk(true)->setData(['orderReference' => static::ORDER_REFERENCE]));
        $request = new Request([GetOrderTool::ARGUMENT_ORDER_REFERENCE => static::ORDER_REFERENCE]);

        // Act
        $agenticCommerceToolStorefrontResource = $this->createProvider(getOrderTool: $getOrderToolMock)
            ->provide($this->createOperation(GetOrderTool::NAME), [], ['request' => $request]);

        // Assert
        $this->assertInstanceOf(AgenticCommerceToolStorefrontResource::class, $agenticCommerceToolStorefrontResource);
        $this->assertSame(GetOrderTool::NAME, $agenticCommerceToolStorefrontResource->tool);
        $this->assertTrue($agenticCommerceToolStorefrontResource->ok);
        $this->assertSame(Response::HTTP_OK, $agenticCommerceToolStorefrontResource->status);
        $this->assertSame(['orderReference' => static::ORDER_REFERENCE], $agenticCommerceToolStorefrontResource->data);
        $this->assertFalse($request->attributes->has(static::REQUEST_ATTRIBUTE_RESPONSE_STATUS_CODE));
    }

    public function testGivenTheOperationOfUpdateCartWhenProvidingThenTheToolRunsWithTheItemsAndTheEtagOfTheQuery(): void
    {
        // Arrange
        $arguments = [
            UpdateCartTool::ARGUMENT_CART_UUID => 'cart-uuid',
            UpdateCartTool::ARGUMENT_ETAG => 'etag',
            UpdateCartTool::ARGUMENT_ITEMS => [['sku' => 'sku-1', 'quantity' => '2']],
            UpdateCartTool::ARGUMENT_REMOVE_SKUS => ['sku-2'],
        ];
        $updateCartToolMock = $this->createConfiguredMock(UpdateCartTool::class, ['getName' => UpdateCartTool::NAME]);
        $updateCartToolMock->expects($this->once())
            ->method('execute')
            ->with($arguments)
            ->willReturn((new AgenticCommerceToolResultTransfer())->setStatus(Response::HTTP_OK)->setOk(true)->setData(['etag' => 'new-etag']));

        // Act
        $agenticCommerceToolStorefrontResource = $this->createProvider(updateCartTool: $updateCartToolMock)
            ->provide($this->createOperation(UpdateCartTool::NAME), [], ['request' => new Request($arguments)]);

        // Assert
        $this->assertInstanceOf(AgenticCommerceToolStorefrontResource::class, $agenticCommerceToolStorefrontResource);
        $this->assertSame(UpdateCartTool::NAME, $agenticCommerceToolStorefrontResource->tool);
        $this->assertSame(['etag' => 'new-etag'], $agenticCommerceToolStorefrontResource->data);
    }

    public function testGivenAToolResultThatIsNotOkWhenProvidingThenTheRequestCarriesItsStatusForTheMcpError(): void
    {
        // Arrange
        $getOrderToolMock = $this->createConfiguredMock(GetOrderTool::class, ['getName' => GetOrderTool::NAME]);
        $getOrderToolMock->method('execute')->willReturn(
            (new AgenticCommerceToolResultTransfer())->setStatus(Response::HTTP_NOT_FOUND)->setOk(false)->setError(static::ERROR_NOT_FOUND),
        );
        $request = new Request([GetOrderTool::ARGUMENT_ORDER_REFERENCE => static::ORDER_REFERENCE]);

        // Act
        $agenticCommerceToolStorefrontResource = $this->createProvider(getOrderTool: $getOrderToolMock)
            ->provide($this->createOperation(GetOrderTool::NAME), [], ['request' => $request]);

        // Assert
        $this->assertInstanceOf(AgenticCommerceToolStorefrontResource::class, $agenticCommerceToolStorefrontResource);
        $this->assertFalse($agenticCommerceToolStorefrontResource->ok);
        $this->assertSame(static::ERROR_NOT_FOUND, $agenticCommerceToolStorefrontResource->error);
        $this->assertSame(Response::HTTP_NOT_FOUND, $request->attributes->get(static::REQUEST_ATTRIBUTE_RESPONSE_STATUS_CODE));
    }

    public function testGivenAnOperationNamingNoToolWhenProvidingThenItFails(): void
    {
        // Arrange
        $provider = $this->createProvider();

        // Assert
        $this->expectException(LogicException::class);

        // Act
        $provider->provide($this->createOperation('place_order'), [], ['request' => new Request()]);
    }

    protected function createOperation(string $toolName): Get
    {
        return new Get(extraProperties: [static::EXTRA_PROPERTY_TOOL_NAME => $toolName]);
    }

    protected function createProvider(?GetOrderTool $getOrderTool = null, ?UpdateCartTool $updateCartTool = null): AgenticCommerceToolStorefrontProvider
    {
        return new AgenticCommerceToolStorefrontProvider(
            new SerializerService(),
            new AgenticCommerceToolResourceMapper(),
            new ToolReader([
                $this->createConfiguredMock(SearchProductsTool::class, ['getName' => SearchProductsTool::NAME]),
                $this->createConfiguredMock(GetProductTool::class, ['getName' => GetProductTool::NAME]),
                $this->createConfiguredMock(GetCompanyContextTool::class, ['getName' => GetCompanyContextTool::NAME]),
                $this->createConfiguredMock(GetCartTool::class, ['getName' => GetCartTool::NAME]),
                $updateCartTool ?? $this->createConfiguredMock(UpdateCartTool::class, ['getName' => UpdateCartTool::NAME]),
                $getOrderTool ?? $this->createConfiguredMock(GetOrderTool::class, ['getName' => GetOrderTool::NAME]),
                $this->createConfiguredMock(GetCartHandoffLinkTool::class, ['getName' => GetCartHandoffLinkTool::NAME]),
            ]),
        );
    }
}
