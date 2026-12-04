<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeatureTest\Glue\AgenticCommerce\Tool\Cart;

use Codeception\Test\Unit;
use SprykerFeature\Glue\AgenticCommerce\Tool\Cart\CartReader;
use SprykerFeature\Glue\AgenticCommerce\Tool\StorefrontSubRequestInvokerInterface;

/**
 * Auto-generated group annotations
 *
 * @group SprykerFeatureTest
 * @group Glue
 * @group AgenticCommerce
 * @group Tool
 * @group Cart
 * @group CartReaderTest
 * Add your own group annotations below this line
 */
class CartReaderTest extends Unit
{
    protected const string CART_UUID = 'cart-1';

    public function testGivenTheSameLinesInAnotherOrderWhenGettingTheVersionThenItIsTheSame(): void
    {
        // Arrange
        $cartReader = $this->createCartReader();

        // Act
        $version = $cartReader->getVersion($this->createCartDocument(['A' => 1, 'B' => 2]));
        $otherOrderVersion = $cartReader->getVersion($this->createCartDocument(['B' => 2, 'A' => 1]));

        // Assert
        $this->assertSame($version, $otherOrderVersion);
    }

    public function testGivenAChangedQuantityWhenGettingTheVersionThenItDiffers(): void
    {
        // Arrange
        $cartReader = $this->createCartReader();

        // Act
        $version = $cartReader->getVersion($this->createCartDocument(['A' => 1, 'B' => 2]));
        $changedQuantityVersion = $cartReader->getVersion($this->createCartDocument(['A' => 2, 'B' => 2]));

        // Assert
        $this->assertNotSame($version, $changedQuantityVersion);
    }

    public function testGivenACartWhenALineIsAddedThenItsVersionChanges(): void
    {
        // Arrange
        $cartReader = $this->createCartReader();

        // Act
        $version = $cartReader->getVersion($this->createCartDocument(['A' => 1]));
        $addedLineVersion = $cartReader->getVersion($this->createCartDocument(['A' => 1, 'B' => 1]));

        // Assert
        $this->assertNotSame($version, $addedLineVersion);
    }

    protected function createCartReader(): CartReader
    {
        return new CartReader($this->createMock(StorefrontSubRequestInvokerInterface::class));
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
}
