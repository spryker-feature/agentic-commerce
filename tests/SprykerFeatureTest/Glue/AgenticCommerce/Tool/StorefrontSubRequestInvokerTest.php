<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeatureTest\Glue\AgenticCommerce\Tool;

use Codeception\Test\Unit;
use InvalidArgumentException;
use SprykerFeature\Glue\AgenticCommerce\Context\AgenticCommerceRequestAttributeSeederInterface;
use SprykerFeature\Glue\AgenticCommerce\Tool\Safety\UntrustedTextSanitizer;
use SprykerFeature\Glue\AgenticCommerce\Tool\StorefrontSubRequestInvoker;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\HttpKernelInterface;

/**
 * Auto-generated group annotations
 *
 * @group SprykerFeatureTest
 * @group Glue
 * @group AgenticCommerce
 * @group Tool
 * @group StorefrontSubRequestInvokerTest
 * Add your own group annotations below this line
 */
class StorefrontSubRequestInvokerTest extends Unit
{
    /**
     * @dataProvider invalidPathDataProvider
     */
    public function testGivenAPathThatIsNotAnAbsolutePathOfTheHostWhenInvokingThenItThrowsBeforeAnyRequestRuns(string $path): void
    {
        // Arrange
        $requestStack = new RequestStack();
        $requestStack->push(Request::create('/mcp'));
        $httpKernel = $this->createMock(HttpKernelInterface::class);
        $httpKernel->expects($this->never())->method('handle');
        $invoker = new StorefrontSubRequestInvoker($requestStack, $httpKernel, $this->createMock(AgenticCommerceRequestAttributeSeederInterface::class), new UntrustedTextSanitizer());

        // Assert
        $this->expectException(InvalidArgumentException::class);

        // Act
        $invoker->invoke('GET', $path);
    }

    /**
     * @dataProvider methodDataProvider
     */
    public function testGivenAQueryWhenInvokingWithAnyMethodThenTheSubRequestCarriesItAsItsQueryString(string $method): void
    {
        // Arrange
        $requestStack = new RequestStack();
        $requestStack->push(Request::create('/mcp'));
        $subRequests = [];
        $httpKernel = $this->createMock(HttpKernelInterface::class);
        $httpKernel->method('handle')->willReturnCallback(static function (Request $subRequest) use (&$subRequests): Response {
            $subRequests[] = $subRequest;

            return new Response('{}');
        });
        $invoker = new StorefrontSubRequestInvoker($requestStack, $httpKernel, $this->createMock(AgenticCommerceRequestAttributeSeederInterface::class), new UntrustedTextSanitizer());

        // Act
        $invoker->invoke($method, '/checkout-data', ['include' => 'shipment-methods', 'page' => ['limit' => 5]], ['data' => []]);

        // Assert
        $this->assertCount(1, $subRequests);
        $this->assertSame('shipment-methods', $subRequests[0]->query->get('include'));
        $this->assertSame(['limit' => '5'], $subRequests[0]->query->all('page'));
        $this->assertSame([], $subRequests[0]->request->all());
    }

    public function testGivenAMainRequestFromAClientWhenInvokingThenTheSubRequestCarriesItsAddressLanguageAndAgentButNotItsAuthorization(): void
    {
        // Arrange
        $mainRequest = Request::create('/mcp', server: [
            'REMOTE_ADDR' => '203.0.113.7',
            'HTTP_ACCEPT_LANGUAGE' => 'de-DE',
            'HTTP_USER_AGENT' => 'Claude-User',
            'HTTP_X_FORWARDED_FOR' => '198.51.100.4',
            'HTTP_AUTHORIZATION' => 'Bearer token',
        ]);
        $requestStack = new RequestStack();
        $requestStack->push($mainRequest);
        $subRequests = [];
        $httpKernel = $this->createMock(HttpKernelInterface::class);
        $httpKernel->method('handle')->willReturnCallback(static function (Request $subRequest) use (&$subRequests): Response {
            $subRequests[] = $subRequest;

            return new Response('{}');
        });
        $invoker = new StorefrontSubRequestInvoker($requestStack, $httpKernel, $this->createMock(AgenticCommerceRequestAttributeSeederInterface::class), new UntrustedTextSanitizer());

        // Act
        $invoker->invoke(Request::METHOD_GET, '/carts');

        // Assert
        $this->assertSame('203.0.113.7', $subRequests[0]->server->get('REMOTE_ADDR'));
        $this->assertSame('de-DE', $subRequests[0]->headers->get('Accept-Language'));
        $this->assertSame('Claude-User', $subRequests[0]->headers->get('User-Agent'));
        $this->assertSame('198.51.100.4', $subRequests[0]->headers->get('X-Forwarded-For'));
        $this->assertNull($subRequests[0]->headers->get('Authorization'));
    }

    public function testGivenAFailedOperationWithMarkupInItsErrorDetailWhenInvokingThenOnlyTheStatusAndTheSanitizedDetailRemain(): void
    {
        // Arrange
        $requestStack = new RequestStack();
        $requestStack->push(Request::create('/mcp'));
        $httpKernel = $this->createMock(HttpKernelInterface::class);
        $httpKernel->method('handle')->willReturn(new Response(json_encode([
            'errors' => [
                [
                    'status' => 422,
                    'code' => '113',
                    'detail' => "Product '<script>alert(1)</script>SKU-1' is not available.",
                    'meta' => ['sku' => 'SKU-1'],
                ],
            ],
        ], JSON_THROW_ON_ERROR), Response::HTTP_UNPROCESSABLE_ENTITY));
        $invoker = new StorefrontSubRequestInvoker($requestStack, $httpKernel, $this->createMock(AgenticCommerceRequestAttributeSeederInterface::class), new UntrustedTextSanitizer());
        $expectedDetail = "Product ' SKU-1' is not available.";

        // Act
        $agenticCommerceToolResultTransfer = $invoker->invoke(Request::METHOD_POST, '/carts/cart-1/items', jsonApiBody: ['data' => []]);

        // Assert
        $this->assertFalse($agenticCommerceToolResultTransfer->getOk());
        $this->assertSame($expectedDetail, $agenticCommerceToolResultTransfer->getError());
        $this->assertSame(['errors' => [['status' => '422', 'detail' => $expectedDetail]]], $agenticCommerceToolResultTransfer->getData());
    }

    /**
     * @return array<string, array{string}>
     */
    public static function methodDataProvider(): array
    {
        return [
            'GET' => [Request::METHOD_GET],
            'POST' => [Request::METHOD_POST],
            'PATCH' => [Request::METHOD_PATCH],
            'DELETE' => [Request::METHOD_DELETE],
        ];
    }

    /**
     * @return array<string, array{string}>
     */
    public static function invalidPathDataProvider(): array
    {
        return [
            'without a leading slash' => ['carts'],
            'protocol-relative' => ['//evil.example/carts'],
            'absolute URL' => ['https://evil.example/carts'],
            'empty' => [''],
        ];
    }
}
