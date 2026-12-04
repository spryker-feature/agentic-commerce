<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeatureTest\Glue\AgenticCommerce\Tool\Cart;

use Codeception\Test\Unit;
use Generated\Shared\Transfer\AgenticCommerceToolResultTransfer;
use SprykerFeature\Glue\AgenticCommerce\AgenticCommerceConfig;
use SprykerFeature\Glue\AgenticCommerce\Tool\Cart\CartReader;
use SprykerFeature\Glue\AgenticCommerce\Tool\Cart\CartReaderInterface;
use SprykerFeature\Glue\AgenticCommerce\Tool\Cart\GetCartTool;
use SprykerFeature\Glue\AgenticCommerce\Tool\Safety\ToolResultShaper;
use SprykerFeature\Glue\AgenticCommerce\Tool\Safety\UntrustedTextSanitizer;
use SprykerFeature\Glue\AgenticCommerce\Tool\StorefrontSubRequestInvokerInterface;
use SprykerFeature\Glue\AgenticCommerce\Tool\ToolAccessGuardInterface;
use SprykerFeature\Glue\AgenticCommerce\Tool\ToolArgumentReader;
use SprykerFeature\Glue\AgenticCommerce\Tool\ToolResultFactory;
use Symfony\Component\HttpFoundation\Response;

/**
 * Auto-generated group annotations
 *
 * @group SprykerFeatureTest
 * @group Glue
 * @group AgenticCommerce
 * @group Tool
 * @group Cart
 * @group GetCartToolTest
 * Add your own group annotations below this line
 */
class GetCartToolTest extends Unit
{
    protected const string CART_UUID = 'cart-1';

    public function testGivenACartWhenGettingItThenTheResultCarriesTheEtagOfItsLines(): void
    {
        // Arrange
        $cartDocument = $this->createCartDocument(['A' => 1]);
        $cartReader = new CartReader($this->createInvoker($cartDocument));
        $tool = $this->createGetCartTool($cartReader);

        // Act
        $result = $tool->execute([GetCartTool::ARGUMENT_CART_UUID => static::CART_UUID]);

        // Assert
        $this->assertTrue($result->getOk());
        $this->assertSame($cartReader->getVersion($cartDocument), $result->getData()[CartReaderInterface::RESULT_KEY_ETAG]);
    }

    /**
     * @param array<string, int> $quantitiesBySku
     *
     * @return array<string, mixed>
     */
    protected function createCartDocument(array $quantitiesBySku): array
    {
        $included = [];

        foreach ($quantitiesBySku as $sku => $quantity) {
            $included[] = ['type' => 'items', 'id' => $sku, 'attributes' => ['sku' => $sku, 'quantity' => $quantity, 'groupKey' => $sku]];
        }

        return ['data' => ['type' => 'carts', 'id' => static::CART_UUID, 'attributes' => ['name' => 'Cart']], 'included' => $included];
    }

    /**
     * @param array<string, mixed> $cartDocument
     */
    protected function createInvoker(array $cartDocument): StorefrontSubRequestInvokerInterface
    {
        $invoker = $this->createMock(StorefrontSubRequestInvokerInterface::class);
        $invoker->method('invoke')->willReturn((new AgenticCommerceToolResultTransfer())->setStatus(Response::HTTP_OK)->setOk(true)->setData($cartDocument));

        return $invoker;
    }

    protected function createGetCartTool(CartReaderInterface $cartReader): GetCartTool
    {
        return new GetCartTool(
            $this->createMock(ToolAccessGuardInterface::class),
            $this->createMock(StorefrontSubRequestInvokerInterface::class),
            $cartReader,
            new ToolArgumentReader(),
            new ToolResultFactory(),
            new ToolResultShaper(new UntrustedTextSanitizer()),
            new AgenticCommerceConfig(),
        );
    }
}
