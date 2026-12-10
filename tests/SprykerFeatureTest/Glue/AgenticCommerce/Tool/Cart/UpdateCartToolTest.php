<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeatureTest\Glue\AgenticCommerce\Tool\Cart;

use Codeception\Test\Unit;
use Generated\Shared\Transfer\AgenticCommerceContextTransfer;
use Generated\Shared\Transfer\AgenticCommerceToolResultTransfer;
use SprykerFeature\Client\AgenticCommerce\AgenticCommerceClientInterface;
use SprykerFeature\Glue\AgenticCommerce\AgenticCommerceConfig;
use SprykerFeature\Glue\AgenticCommerce\Context\AgenticCommerceContextReaderInterface;
use SprykerFeature\Glue\AgenticCommerce\Tool\Cart\CartItemWriter;
use SprykerFeature\Glue\AgenticCommerce\Tool\Cart\CartReader;
use SprykerFeature\Glue\AgenticCommerce\Tool\Cart\CartReaderInterface;
use SprykerFeature\Glue\AgenticCommerce\Tool\Cart\UpdateCartTool;
use SprykerFeature\Glue\AgenticCommerce\Tool\Safety\ToolResultShaper;
use SprykerFeature\Glue\AgenticCommerce\Tool\Safety\UntrustedTextSanitizer;
use SprykerFeature\Glue\AgenticCommerce\Tool\StorefrontSubRequestInvokerInterface;
use SprykerFeature\Glue\AgenticCommerce\Tool\ToolAccessGuardInterface;
use SprykerFeature\Glue\AgenticCommerce\Tool\ToolArgumentReader;
use SprykerFeature\Glue\AgenticCommerce\Tool\ToolResultFactory;
use SprykerFeature\Glue\AgenticCommerce\Tool\ToolResultFactoryInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Auto-generated group annotations
 *
 * @group SprykerFeatureTest
 * @group Glue
 * @group AgenticCommerce
 * @group Tool
 * @group Cart
 * @group UpdateCartToolTest
 * Add your own group annotations below this line
 */
class UpdateCartToolTest extends Unit
{
    protected const string CART_UUID = 'cart-1';

    /**
     * @var list<array{string, string, array<string, mixed>|null}>
     */
    protected array $invocations = [];

    /**
     * @var list<string>
     */
    protected array $lockCalls = [];

    protected bool $isLockFree = true;

    /**
     * @dataProvider invalidItemsDataProvider
     *
     * @param list<mixed> $items
     */
    public function testGivenInvalidItemsWhenUpdatingTheCartThenItAnswers400AndCallsNothing(array $items): void
    {
        // Arrange
        $tool = $this->createUpdateCartTool($this->createRecordingInvoker());

        // Act
        $result = $tool->execute([UpdateCartTool::ARGUMENT_CART_UUID => static::CART_UUID, UpdateCartTool::ARGUMENT_ETAG => $this->getEmptyCartVersion(), UpdateCartTool::ARGUMENT_ITEMS => $items]);

        // Assert
        $this->assertFalse($result->getOk());
        $this->assertSame(Response::HTTP_BAD_REQUEST, $result->getStatus());
        $this->assertSame([], $this->invocations);
    }

    /**
     * @return array<string, array{list<mixed>}>
     */
    public static function invalidItemsDataProvider(): array
    {
        return [
            'more entries than the cap' => [array_fill(0, (new AgenticCommerceConfig())->getUpdateCartMaxItems() + 1, ['sku' => 'A', 'quantity' => 1])],
            'an entry without a sku' => [[['quantity' => 1]]],
            'an entry with quantity 0' => [[['sku' => 'A', 'quantity' => 0]]],
            'an entry with a quantity that is not a number' => [[['sku' => 'A', 'quantity' => 'one']]],
            'an entry with a negative quantity' => [[['sku' => 'A', 'quantity' => '-1']]],
            'an entry with a decimal quantity' => [[['sku' => 'A', 'quantity' => '1.5']]],
            'an entry with a quantity of zero as a string' => [[['sku' => 'A', 'quantity' => '0']]],
            'an entry with a sku that could change the path' => [[['sku' => '../A', 'quantity' => 1]]],
            'a valid entry followed by an invalid one' => [[['sku' => 'A', 'quantity' => 1], ['sku' => 'B']]],
            'quantities of one sku above the cap' => [
                [
                    ['sku' => 'A', 'quantity' => (new AgenticCommerceConfig())->getUpdateCartMaxQuantity()],
                    ['sku' => 'A', 'quantity' => 1],
                ],
            ],
        ];
    }

    public function testGivenTwoEntriesWithTheSameSkuWhenUpdatingTheCartThenOneWriteAddsTheSummedQuantity(): void
    {
        // Arrange
        $tool = $this->createUpdateCartTool($this->createRecordingInvoker());

        // Act
        $result = $tool->execute([
            UpdateCartTool::ARGUMENT_CART_UUID => static::CART_UUID,
            UpdateCartTool::ARGUMENT_ETAG => $this->getEmptyCartVersion(),
            UpdateCartTool::ARGUMENT_ITEMS => [['sku' => 'A', 'quantity' => 2], ['sku' => 'A', 'quantity' => 3]],
        ]);

        // Assert
        $this->assertTrue($result->getOk());
        $writes = array_values(array_filter($this->invocations, static fn (array $invocation): bool => $invocation[0] !== Request::METHOD_GET));
        $this->assertCount(1, $writes);
        $this->assertSame(['sku' => 'A', 'quantity' => 5], $writes[0][2]['data']['attributes']);
    }

    public function testGivenQuantitiesAsStringsOfDigitsAsTheMcpEndpointPassesThemWhenUpdatingTheCartThenOneWriteAddsTheSummedQuantity(): void
    {
        // Arrange
        $tool = $this->createUpdateCartTool($this->createRecordingInvoker());

        // Act
        $result = $tool->execute([
            UpdateCartTool::ARGUMENT_CART_UUID => static::CART_UUID,
            UpdateCartTool::ARGUMENT_ETAG => $this->getEmptyCartVersion(),
            UpdateCartTool::ARGUMENT_ITEMS => [['sku' => 'A', 'quantity' => '2'], ['sku' => 'A', 'quantity' => '3']],
        ]);

        // Assert
        $this->assertTrue($result->getOk());
        $writes = array_values(array_filter($this->invocations, static fn (array $invocation): bool => $invocation[0] !== Request::METHOD_GET));
        $this->assertCount(1, $writes);
        $this->assertSame(['sku' => 'A', 'quantity' => 5], $writes[0][2]['data']['attributes']);
    }

    public function testGivenASkuToRemoveThatIsNotInTheCartWhenUpdatingTheCartThenItAnswers400AndWritesNothing(): void
    {
        // Arrange
        $tool = $this->createUpdateCartTool($this->createRecordingInvoker());

        // Act
        $result = $tool->execute([UpdateCartTool::ARGUMENT_CART_UUID => static::CART_UUID, UpdateCartTool::ARGUMENT_ETAG => $this->getEmptyCartVersion(), UpdateCartTool::ARGUMENT_REMOVE_SKUS => ['UNKNOWN']]);

        // Assert
        $this->assertFalse($result->getOk());
        $this->assertSame(Response::HTTP_BAD_REQUEST, $result->getStatus());
        $this->assertSame([Request::METHOD_GET], array_column($this->invocations, 0));
    }

    public function testGivenTheSecondAddFailsWhenUpdatingTheCartThenTheResultCarriesTheErrorAndTheCurrentCart(): void
    {
        // Arrange
        $tool = $this->createUpdateCartTool($this->createRecordingInvoker(failingSku: 'B'));

        // Act
        $result = $tool->execute([
            UpdateCartTool::ARGUMENT_CART_UUID => static::CART_UUID,
            UpdateCartTool::ARGUMENT_ETAG => $this->getEmptyCartVersion(),
            UpdateCartTool::ARGUMENT_ITEMS => [['sku' => 'A', 'quantity' => 1], ['sku' => 'B', 'quantity' => 1]],
        ]);

        // Assert
        $this->assertFalse($result->getOk());
        $this->assertSame(Response::HTTP_UNPROCESSABLE_ENTITY, $result->getStatus());
        $this->assertSame('Product is not available.', $result->getError());
        $this->assertSame(['sku' => 'A', 'quantity' => 1], $result->getData()['included'][0]['attributes']);
    }

    public function testGivenNoEtagWhenUpdatingTheCartThenItAnswers400AndCallsNothing(): void
    {
        // Arrange
        $tool = $this->createUpdateCartTool($this->createRecordingInvoker());

        // Act
        $result = $tool->execute([UpdateCartTool::ARGUMENT_CART_UUID => static::CART_UUID, UpdateCartTool::ARGUMENT_ITEMS => [['sku' => 'A', 'quantity' => 1]]]);

        // Assert
        $this->assertSame(Response::HTTP_BAD_REQUEST, $result->getStatus());
        $this->assertSame([], $this->invocations);
        $this->assertSame([], $this->lockCalls);
    }

    public function testGivenMoreSkusToRemoveThanTheCapWhenUpdatingTheCartThenItAnswers400AndCallsNothing(): void
    {
        // Arrange
        $tool = $this->createUpdateCartTool($this->createRecordingInvoker());
        $removeSkus = array_map(static fn (int $index): string => 'SKU-' . $index, range(0, (new AgenticCommerceConfig())->getUpdateCartMaxItems()));

        // Act
        $result = $tool->execute([UpdateCartTool::ARGUMENT_CART_UUID => static::CART_UUID, UpdateCartTool::ARGUMENT_ETAG => $this->getEmptyCartVersion(), UpdateCartTool::ARGUMENT_REMOVE_SKUS => $removeSkus]);

        // Assert
        $this->assertSame(Response::HTTP_BAD_REQUEST, $result->getStatus());
        $this->assertSame([], $this->invocations);
    }

    public function testGivenNoDelegatedContextWhenUpdatingTheCartThenItRefusesWithConsentNotActiveAndCallsNothing(): void
    {
        // Arrange
        $tool = $this->createUpdateCartTool($this->createRecordingInvoker(), null);

        // Act
        $result = $tool->execute([
            UpdateCartTool::ARGUMENT_CART_UUID => static::CART_UUID,
            UpdateCartTool::ARGUMENT_ETAG => $this->getEmptyCartVersion(),
            UpdateCartTool::ARGUMENT_ITEMS => [['sku' => 'A', 'quantity' => 1]],
        ]);

        // Assert
        $this->assertSame(Response::HTTP_UNPROCESSABLE_ENTITY, $result->getStatus());
        $this->assertSame(ToolResultFactoryInterface::REFUSAL_CONSENT_NOT_ACTIVE, $result->getError());
        $this->assertSame([], $this->invocations);
    }

    public function testGivenTwoWritesWithTheSameEtagWhenBothRunThenTheFirstSucceedsAndTheSecondAnswers412AndWritesNothing(): void
    {
        // Arrange
        $tool = $this->createUpdateCartTool($this->createRecordingInvoker());
        $arguments = [
            UpdateCartTool::ARGUMENT_CART_UUID => static::CART_UUID,
            UpdateCartTool::ARGUMENT_ETAG => $this->getEmptyCartVersion(),
            UpdateCartTool::ARGUMENT_ITEMS => [['sku' => 'A', 'quantity' => 1]],
        ];

        // Act
        $firstResult = $tool->execute($arguments);
        $writesAfterFirst = $this->countWrites();
        $secondResult = $tool->execute($arguments);

        // Assert
        $this->assertTrue($firstResult->getOk());
        $this->assertSame(Response::HTTP_PRECONDITION_FAILED, $secondResult->getStatus());
        $this->assertSame($writesAfterFirst, $this->countWrites());
        $this->assertSame($firstResult->getData()[CartReaderInterface::RESULT_KEY_ETAG], $secondResult->getData()[CartReaderInterface::RESULT_KEY_ETAG]);
        $this->assertNotSame($this->getEmptyCartVersion(), $firstResult->getData()[CartReaderInterface::RESULT_KEY_ETAG]);
    }

    public function testGivenAnotherCallHoldsTheCartLockWhenUpdatingTheCartThenItAnswers412AndCallsNothing(): void
    {
        // Arrange
        $tool = $this->createUpdateCartTool($this->createRecordingInvoker());
        $this->isLockFree = false;

        // Act
        $result = $tool->execute([
            UpdateCartTool::ARGUMENT_CART_UUID => static::CART_UUID,
            UpdateCartTool::ARGUMENT_ETAG => $this->getEmptyCartVersion(),
            UpdateCartTool::ARGUMENT_ITEMS => [['sku' => 'A', 'quantity' => 1]],
        ]);

        // Assert
        $this->assertSame(Response::HTTP_PRECONDITION_FAILED, $result->getStatus());
        $this->assertSame([], $this->invocations);
        $this->assertSame(['acquire'], $this->lockCalls);
    }

    public function testGivenAFailingWriteWhenUpdatingTheCartThenTheCartLockIsFreed(): void
    {
        // Arrange
        $tool = $this->createUpdateCartTool($this->createRecordingInvoker(failingSku: 'A'));

        // Act
        $tool->execute([
            UpdateCartTool::ARGUMENT_CART_UUID => static::CART_UUID,
            UpdateCartTool::ARGUMENT_ETAG => $this->getEmptyCartVersion(),
            UpdateCartTool::ARGUMENT_ITEMS => [['sku' => 'A', 'quantity' => 1]],
        ]);

        // Assert
        $this->assertSame(['acquire', 'release'], $this->lockCalls);
    }

    protected function getEmptyCartVersion(): string
    {
        return (new CartReader($this->createMock(StorefrontSubRequestInvokerInterface::class)))->getVersion([]);
    }

    protected function countWrites(): int
    {
        return count(array_filter($this->invocations, static fn (array $invocation): bool => $invocation[0] !== Request::METHOD_GET));
    }

    protected function createRecordingInvoker(?string $failingSku = null): StorefrontSubRequestInvokerInterface
    {
        $invoker = $this->createMock(StorefrontSubRequestInvokerInterface::class);
        $invoker->method('invoke')->willReturnCallback(function (string $method, string $path, array $query = [], ?array $jsonApiBody = null) use ($failingSku): AgenticCommerceToolResultTransfer {
            $this->invocations[] = [$method, $path, $jsonApiBody];

            if ($method === Request::METHOD_POST && ($jsonApiBody['data']['attributes']['sku'] ?? null) === $failingSku) {
                return (new AgenticCommerceToolResultTransfer())
                    ->setStatus(Response::HTTP_UNPROCESSABLE_ENTITY)
                    ->setOk(false)
                    ->setData([])
                    ->setError('Product is not available.');
            }

            return (new AgenticCommerceToolResultTransfer())
                ->setStatus(Response::HTTP_OK)
                ->setOk(true)
                ->setData($this->createCartDocument($failingSku));
        });

        return $invoker;
    }

    /**
     * @return array<string, mixed>
     */
    protected function createCartDocument(?string $failingSku): array
    {
        $addedSkus = [];

        foreach ($this->invocations as [$method, , $jsonApiBody]) {
            if ($method === Request::METHOD_POST && $jsonApiBody['data']['attributes']['sku'] !== $failingSku) {
                $addedSkus[] = $jsonApiBody['data']['attributes']['sku'];
            }
        }

        return [
            'data' => ['type' => 'carts', 'id' => static::CART_UUID, 'attributes' => ['name' => 'Cart']],
            'included' => array_map(
                static fn (string $sku): array => ['type' => 'items', 'id' => $sku, 'attributes' => ['sku' => $sku, 'quantity' => 1, 'groupKey' => $sku]],
                $addedSkus,
            ),
        ];
    }

    protected function createUpdateCartTool(
        StorefrontSubRequestInvokerInterface $invoker,
        ?AgenticCommerceContextTransfer $agenticCommerceContextTransfer = new AgenticCommerceContextTransfer()
    ): UpdateCartTool {
        $contextReader = $this->createMock(AgenticCommerceContextReaderInterface::class);
        $contextReader->method('findContext')->willReturn($agenticCommerceContextTransfer?->setConsentUuid('consent-1'));

        $agenticCommerceClient = $this->createMock(AgenticCommerceClientInterface::class);
        $agenticCommerceClient->method('acquireAgenticCommerceCartWriteLock')->willReturnCallback(function (): bool {
            $this->lockCalls[] = 'acquire';

            return $this->isLockFree;
        });
        $agenticCommerceClient->method('releaseAgenticCommerceCartWriteLock')->willReturnCallback(function (): void {
            $this->lockCalls[] = 'release';
        });

        return new UpdateCartTool(
            $this->createMock(ToolAccessGuardInterface::class),
            new CartReader($invoker),
            new CartItemWriter($invoker),
            new ToolArgumentReader(),
            new ToolResultFactory(),
            $contextReader,
            new ToolResultShaper(new UntrustedTextSanitizer()),
            $agenticCommerceClient,
            new AgenticCommerceConfig(),
        );
    }
}
