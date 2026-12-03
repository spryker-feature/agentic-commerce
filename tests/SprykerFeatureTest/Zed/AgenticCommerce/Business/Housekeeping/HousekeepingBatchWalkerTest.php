<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeatureTest\Zed\AgenticCommerce\Business\Housekeeping;

use ArrayObject;
use Codeception\Stub;
use Codeception\Test\Unit;
use SprykerFeature\Zed\AgenticCommerce\AgenticCommerceConfig;
use SprykerFeature\Zed\AgenticCommerce\Business\Housekeeping\HousekeepingBatchWalker;

/**
 * Auto-generated group annotations
 *
 * @group SprykerFeatureTest
 * @group Zed
 * @group AgenticCommerce
 * @group Business
 * @group Housekeeping
 * @group HousekeepingBatchWalkerTest
 * Add your own group annotations below this line
 */
class HousekeepingBatchWalkerTest extends Unit
{
    protected const int BATCH_SIZE = 2;

    protected const int ID_BEFORE_FIRST = 0;

    protected const int BATCH_SIZE_ZERO = 0;

    protected const int MINIMUM_BATCH_SIZE = 1;

    public function testGivenFiveIdsWhenWalkingInBatchesOfTwoThenEveryBatchStartsAfterTheLastIdOfTheBatchBefore(): void
    {
        // Arrange
        $readCalls = new ArrayObject();
        $batches = [[1, 2], [3, 4], [5]];

        // Act
        $processedCount = $this->createHousekeepingBatchWalker()->walk(
            function (int $idAfter, int $limit) use ($readCalls, &$batches): array {
                $readCalls[] = [$idAfter, $limit];

                return array_shift($batches) ?? [];
            },
            static fn (array $ids): int => count($ids),
        );

        // Assert
        $this->assertSame(5, $processedCount);
        $this->assertSame([[static::ID_BEFORE_FIRST, static::BATCH_SIZE], [2, static::BATCH_SIZE], [4, static::BATCH_SIZE]], $readCalls->getArrayCopy());
    }

    public function testGivenAFullLastBatchWhenWalkingThenAnEmptyReadEndsTheWalk(): void
    {
        // Arrange
        $readCalls = new ArrayObject();
        $batches = [[1, 2], []];

        // Act
        $processedCount = $this->createHousekeepingBatchWalker()->walk(
            function (int $idAfter) use ($readCalls, &$batches): array {
                $readCalls[] = $idAfter;

                return array_shift($batches) ?? [];
            },
            static fn (array $ids): int => count($ids),
        );

        // Assert
        $this->assertSame(2, $processedCount);
        $this->assertSame([static::ID_BEFORE_FIRST, 2], $readCalls->getArrayCopy());
    }

    public function testGivenAnIdReaderWhenWalkingItemsThenTheNextBatchStartsAfterTheIdOfTheLastItem(): void
    {
        // Arrange
        $readCalls = new ArrayObject();
        $batches = [[['id' => 7], ['id' => 9]], []];

        // Act
        $this->createHousekeepingBatchWalker()->walk(
            function (int $idAfter) use ($readCalls, &$batches): array {
                $readCalls[] = $idAfter;

                return array_shift($batches) ?? [];
            },
            static fn (array $items): int => count($items),
            static fn (array $item): int => $item['id'],
        );

        // Assert
        $this->assertSame([static::ID_BEFORE_FIRST, 9], $readCalls->getArrayCopy());
    }

    public function testGivenProcessingCountsFewerThanReadWhenWalkingThenTheSumOfTheProcessedCountsIsReturned(): void
    {
        // Arrange
        $batches = [[1, 2], [3]];

        // Act
        $processedCount = $this->createHousekeepingBatchWalker()->walk(
            function () use (&$batches): array {
                return array_shift($batches) ?? [];
            },
            static fn (array $ids): int => count($ids) - 1,
        );

        // Assert
        $this->assertSame(1, $processedCount);
    }

    public function testGivenABatchSizeOfZeroWhenWalkingThenEveryItemIsProcessedInBatchesOfOne(): void
    {
        // Arrange
        $ids = [1, 2, 3];
        $readBatchSizes = new ArrayObject();

        // Act
        $processedCount = $this->createHousekeepingBatchWalker(static::BATCH_SIZE_ZERO)->walk(
            function (int $idAfter, int $batchSize) use ($ids, $readBatchSizes): array {
                $readBatchSizes[] = $batchSize;

                return array_slice(array_values(array_filter($ids, static fn (int $id): bool => $id > $idAfter)), 0, $batchSize);
            },
            static fn (array $batchIds): int => count($batchIds),
        );

        // Assert
        $this->assertSame(count($ids), $processedCount);
        $this->assertSame([static::MINIMUM_BATCH_SIZE], array_values(array_unique($readBatchSizes->getArrayCopy())));
    }

    protected function createHousekeepingBatchWalker(int $batchSize = self::BATCH_SIZE): HousekeepingBatchWalker
    {
        return new HousekeepingBatchWalker(Stub::make(AgenticCommerceConfig::class, [
            'getHousekeepingBatchSize' => $batchSize,
        ]));
    }
}
