<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeatureTest\Glue\AgenticCommerce\Tool\Catalog;

use Codeception\Test\Unit;
use Generated\Shared\Transfer\AgenticCommerceToolResultTransfer;
use SprykerFeature\Glue\AgenticCommerce\AgenticCommerceConfig;
use SprykerFeature\Glue\AgenticCommerce\Tool\Catalog\GetCompanyContextTool;
use SprykerFeature\Glue\AgenticCommerce\Tool\Catalog\GetProductTool;
use SprykerFeature\Glue\AgenticCommerce\Tool\Catalog\SearchProductsTool;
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
 * @group Catalog
 * @group CatalogToolResultTest
 * Add your own group annotations below this line
 */
class CatalogToolResultTest extends Unit
{
    public function testGivenAProductWithMarkupInItsNameWhenGetProductThenTheResultIsReducedAndSanitized(): void
    {
        // Arrange
        $tool = $this->createGetProductTool($this->createInvokerAnswering([
            'data' => [
        'type' => 'abstract-products',
        'id' => '001',
        'attributes' => [
                'sku' => '001',
                'name' => 'Camera <script>alert(1)</script>',
                'description' => "Nice\u{0000} camera",
                'metaTitle' => 'dropped',
                'attributeMap' => ['product_concrete_ids' => ['001_1'], 'super_attributes' => ['color' => ['White']]],
            ]],
            'included' => [
                ['type' => 'abstract-product-prices', 'id' => '001', 'attributes' => ['price' => 100, 'prices' => [['grossAmount' => 100]], 'abstractProductSku' => '001']],
                ['type' => 'abstract-product-availabilities', 'id' => '001', 'attributes' => ['availability' => true, 'quantity' => '5']],
                ['type' => 'product-labels', 'id' => '9', 'attributes' => ['name' => 'dropped']],
            ],
        ]));

        // Act
        $result = $tool->execute([GetProductTool::ARGUMENT_SKU => '001']);

        // Assert
        $this->assertTrue($result->getOk());
        $this->assertSame(['sku' => '001', 'name' => 'Camera', 'description' => 'Nice camera', 'attribute_map' => ['product_concrete_ids' => ['001_1']]], $result->getData()['data']['attributes']);
        $this->assertSame(
            [
                ['type' => 'abstract-product-prices', 'id' => '001', 'attributes' => ['price' => 100, 'prices' => [['gross_amount' => 100]]]],
                ['type' => 'abstract-product-availabilities', 'id' => '001', 'attributes' => ['availability' => true, 'quantity' => '5']],
            ],
            $result->getData()['included'],
        );
    }

    public function testGivenANumericVariantSkuWhenGetProductThenItIsReturnedAsAString(): void
    {
        // Arrange
        $tool = $this->createGetProductTool($this->createInvokerAnswering([
            'data' => [
                'type' => 'abstract-products',
                'id' => '001',
                'attributes' => ['sku' => '001', 'attributeMap' => ['product_concrete_ids' => [3044356644, '001_1']]],
            ],
        ]));

        // Act
        $result = $tool->execute([GetProductTool::ARGUMENT_SKU => '001']);

        // Assert
        $this->assertSame(['3044356644', '001_1'], $result->getData()['data']['attributes']['attribute_map']['product_concrete_ids']);
    }

    public function testGivenAnAttributeMapWithoutVariantSkusWhenGetProductThenNoVariantSkusAreReturned(): void
    {
        // Arrange
        $tool = $this->createGetProductTool($this->createInvokerAnswering([
            'data' => [
                'type' => 'abstract-products',
                'id' => '001',
                'attributes' => ['sku' => '001', 'attributeMap' => ['super_attributes' => ['color' => ['White']]]],
            ],
        ]));

        // Act
        $result = $tool->execute([GetProductTool::ARGUMENT_SKU => '001']);

        // Assert
        $this->assertSame(['sku' => '001', 'attribute_map' => []], $result->getData()['data']['attributes']);
    }

    public function testGivenAProductWithoutAnAttributeMapWhenGetProductThenTheResultHasNoAttributeMap(): void
    {
        // Arrange
        $tool = $this->createGetProductTool($this->createInvokerAnswering([
            'data' => [
                'type' => 'abstract-products',
                'id' => '001',
                'attributes' => ['sku' => '001', 'name' => 'Camera'],
            ],
        ]));

        // Act
        $result = $tool->execute([GetProductTool::ARGUMENT_SKU => '001']);

        // Assert
        $this->assertSame(['sku' => '001', 'name' => 'Camera'], $result->getData()['data']['attributes']);
    }

    /**
     * @dataProvider invalidSkuDataProvider
     */
    public function testGivenASkuThatCouldChangeThePathWhenGetProductThenItAnswers400AndCallsNothing(string $sku): void
    {
        // Arrange
        $invoker = $this->createMock(StorefrontSubRequestInvokerInterface::class);
        $invoker->expects($this->never())->method('invoke');
        $tool = $this->createGetProductTool($invoker);

        // Act
        $result = $tool->execute([GetProductTool::ARGUMENT_SKU => $sku]);

        // Assert
        $this->assertSame(Response::HTTP_BAD_REQUEST, $result->getStatus());
        $this->assertFalse($result->getOk());
        $this->assertNotEmpty($result->getError());
    }

    /**
     * @return array<string, array{string}>
     */
    public static function invalidSkuDataProvider(): array
    {
        return [
            'encoded slash' => ['001%2Fprices'],
            'slash' => ['001/prices'],
            'query' => ['001?include=x'],
            'only dots' => ['..'],
            'space' => ['001 1'],
            'trailing newline' => ["001\n"],
        ];
    }

    public function testGivenSearchHitsWhenSearchProductsThenTheHitsAreReducedAndSanitized(): void
    {
        // Arrange
        $tool = new SearchProductsTool(
            $this->createGrantingGuard(),
            $this->createInvokerAnswering([
            'data' => [[
            'type' => 'catalog-search',
            'id' => 'catalog-search',
            'attributes' => [
                'abstractProducts' => [['abstractSku' => '001', 'abstractName' => 'Camera <script>alert(1)</script>', 'price' => 100, 'images' => [['externalUrlSmall' => 'x']]]],
                'valueFacets' => [['name' => 'dropped']],
            ]]]]),
            $this->createShaper(),
            new AgenticCommerceConfig(),
        );

        // Act
        $result = $tool->execute([SearchProductsTool::ARGUMENT_QUERY => 'camera']);

        // Assert
        $this->assertSame(['abstract_products' => [['abstract_sku' => '001', 'abstract_name' => 'Camera', 'price' => 100]]], $result->getData()['data'][0]['attributes']);
    }

    public function testGivenTheCompanyContextWhenGetCompanyContextThenNamesAndAddressesRemainSanitized(): void
    {
        // Arrange
        $tool = new GetCompanyContextTool(
            $this->createGrantingGuard(),
            $this->createInvokerAnswering([
                'data' => [['type' => 'company-users', 'id' => 'cu-1', 'attributes' => ['isActive' => true, 'idCompanyUser' => 7, 'customerReference' => 'DE--1']]],
                'included' => [
                    ['type' => 'companies', 'id' => 'c-1', 'attributes' => ['uuid' => 'c-1', 'name' => 'ACME <script>x()</script>', 'idCompany' => 3]],
                    ['type' => 'company-business-unit-addresses', 'id' => 'a-1', 'attributes' => ['address1' => 'Main St 1', 'city' => 'Berlin', 'comment' => 'dropped', 'idCompanyUnitAddress' => 4]],
                ],
            ]),
            $this->createShaper(),
            new AgenticCommerceConfig(),
        );

        // Act
        $result = $tool->execute([]);

        // Assert
        $this->assertSame(['is_active' => true], $result->getData()['data'][0]['attributes']);
        $this->assertSame(['uuid' => 'c-1', 'name' => 'ACME'], $result->getData()['included'][0]['attributes']);
        $this->assertSame(['address1' => 'Main St 1', 'city' => 'Berlin'], $result->getData()['included'][1]['attributes']);
    }

    public function testGivenAFailedStorefrontOperationWhenGetProductThenTheFailureIsReported(): void
    {
        // Arrange
        $invoker = $this->createMock(StorefrontSubRequestInvokerInterface::class);
        $invoker->method('invoke')->willReturn(
            (new AgenticCommerceToolResultTransfer())->setStatus(Response::HTTP_NOT_FOUND)->setOk(false)->setData(['errors' => [['detail' => 'nope']]])->setError('nope'),
        );

        // Act
        $result = $this->createGetProductTool($invoker)->execute([GetProductTool::ARGUMENT_SKU => '001']);

        // Assert
        $this->assertFalse($result->getOk());
        $this->assertSame(Response::HTTP_NOT_FOUND, $result->getStatus());
    }

    protected function createGetProductTool(StorefrontSubRequestInvokerInterface $invoker): GetProductTool
    {
        return new GetProductTool(
            $this->createGrantingGuard(),
            $invoker,
            $this->createShaper(),
            new AgenticCommerceConfig(),
            new ToolArgumentReader(),
            new ToolResultFactory(),
        );
    }

    protected function createShaper(): ToolResultShaper
    {
        return new ToolResultShaper(new UntrustedTextSanitizer());
    }

    protected function createGrantingGuard(): ToolAccessGuardInterface
    {
        return $this->createMock(ToolAccessGuardInterface::class);
    }

    /**
     * @param array<string, mixed> $document
     */
    protected function createInvokerAnswering(array $document): StorefrontSubRequestInvokerInterface
    {
        $invoker = $this->createMock(StorefrontSubRequestInvokerInterface::class);
        $invoker->method('invoke')->willReturn(
            (new AgenticCommerceToolResultTransfer())->setStatus(Response::HTTP_OK)->setOk(true)->setData($document),
        );

        return $invoker;
    }
}
