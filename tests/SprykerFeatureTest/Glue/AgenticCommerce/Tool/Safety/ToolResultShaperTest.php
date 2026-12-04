<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeatureTest\Glue\AgenticCommerce\Tool\Safety;

use Codeception\Test\Unit;
use SprykerFeature\Glue\AgenticCommerce\Tool\Safety\ToolResultShaper;
use SprykerFeature\Glue\AgenticCommerce\Tool\Safety\UntrustedTextSanitizer;

/**
 * Auto-generated group annotations
 *
 * @group SprykerFeatureTest
 * @group Glue
 * @group AgenticCommerce
 * @group Tool
 * @group Safety
 * @group ToolResultShaperTest
 * Add your own group annotations below this line
 */
class ToolResultShaperTest extends Unit
{
    public function testGivenADocumentWhenShapingThenOnlyTheShapedAttributesRemainAndTextIsSanitized(): void
    {
        // Arrange
        $document = [
            'data' => ['type' => 'things', 'id' => '1', 'attributes' => ['name' => 'Oak <script>x()</script>table', 'secret' => 'hidden', 'tags' => ['a<b>b</b>']], 'links' => ['self' => 'x']],
            'included' => [
                ['type' => 'known', 'id' => '2', 'attributes' => ['price' => 100, 'internal' => 'hidden']],
                ['type' => 'unknown', 'id' => '3', 'attributes' => ['name' => 'dropped']],
            ],
            'links' => ['self' => 'x'],
        ];
        $shape = ['things' => ['name', 'tags'], 'known' => ['price']];

        // Act
        $shapedDocument = (new ToolResultShaper(new UntrustedTextSanitizer()))->shape($document, $shape);

        // Assert
        $this->assertSame([
            'data' => ['type' => 'things', 'id' => '1', 'attributes' => ['name' => 'Oak table', 'tags' => ['ab']]],
            'included' => [['type' => 'known', 'id' => '2', 'attributes' => ['price' => 100]]],
        ], $shapedDocument);
    }

    public function testGivenCamelCaseAttributeNamesWhenShapingThenTheShapedNamesAreSnakeCaseAndValuesStay(): void
    {
        // Arrange
        $toolResultShaper = new ToolResultShaper(new UntrustedTextSanitizer());
        $document = ['data' => ['type' => 'carts', 'id' => 'cart-1', 'attributes' => ['grandTotal' => 100, 'totals' => ['subtotalAmount' => 90], 'priceMode' => 'GROSS_MODE']]];

        // Act
        $shapedDocument = $toolResultShaper->shape($document, ['carts' => ['grandTotal', 'totals' => ['subtotalAmount'], 'priceMode']]);

        // Assert
        $this->assertSame(['grand_total' => 100, 'totals' => ['subtotal_amount' => 90], 'price_mode' => 'GROSS_MODE'], $shapedDocument['data']['attributes']);
    }

    public function testGivenAnAttributeMapWithAMarkupKeyWhenShapingThenTheKeyIsSanitized(): void
    {
        // Arrange
        $document = ['data' => ['type' => 'abstract-products', 'id' => '1', 'attributes' => ['attributes' => ["<script>x</script>color\u{0007}" => 'red', 'size' => 'L']]]];

        // Act
        $shapedDocument = (new ToolResultShaper(new UntrustedTextSanitizer()))->shape($document, ['abstract-products' => ['attributes']]);

        // Assert
        $this->assertSame(['color' => 'red', 'size' => 'L'], $shapedDocument['data']['attributes']['attributes']);
    }

    public function testGivenANestedShapeWhenShapingThenEachObjectOfTheListIsReduced(): void
    {
        // Arrange
        $document = ['data' => ['type' => 'search', 'id' => 's', 'attributes' => ['hits' => [['sku' => '1', 'images' => ['x'], 'price' => 5], ['sku' => '2', 'price' => 6]]]]];

        // Act
        $shapedDocument = (new ToolResultShaper(new UntrustedTextSanitizer()))->shape($document, ['search' => ['hits' => ['sku', 'price']]]);

        // Assert
        $this->assertSame([['sku' => '1', 'price' => 5], ['sku' => '2', 'price' => 6]], $shapedDocument['data']['attributes']['hits']);
    }

    public function testGivenACollectionWhenShapingThenEveryResourceIsShaped(): void
    {
        // Arrange
        $document = ['data' => [['type' => 'things', 'id' => '1', 'attributes' => ['name' => 'a', 'x' => 1]], ['type' => 'other', 'id' => '2', 'attributes' => ['name' => 'b']]]];

        // Act
        $shapedDocument = (new ToolResultShaper(new UntrustedTextSanitizer()))->shape($document, ['things' => ['name']]);

        // Assert
        $this->assertSame([
            ['type' => 'things', 'id' => '1', 'attributes' => ['name' => 'a']],
            ['type' => 'other', 'id' => '2'],
        ], $shapedDocument['data']);
    }
}
