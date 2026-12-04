<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeatureTest\Client\AgenticCommerce\AgenticCommerceClient;

use Codeception\Test\Unit;
use SprykerFeature\Client\AgenticCommerce\AgenticCommerceConfig;
use SprykerFeature\Client\AgenticCommerce\Lock\CartWriteLock;
use SprykerFeatureTest\Client\AgenticCommerce\AgenticCommerceClientTester;
use SprykerFeatureTest\Client\AgenticCommerce\Helper\InMemoryAgenticCommerceRedisWrapper;
use SprykerFeatureTest\Client\AgenticCommerce\Helper\RecordingLogger;

/**
 * Auto-generated group annotations
 *
 * @group SprykerFeatureTest
 * @group Client
 * @group AgenticCommerce
 * @group AgenticCommerceClient
 * @group CartWriteLockTest
 * Add your own group annotations below this line
 */
class CartWriteLockTest extends Unit
{
    protected const string CART_UUID = 'cart-1';

    protected const string OTHER_CART_UUID = 'cart-2';

    protected AgenticCommerceClientTester $tester;

    public function testGivenAHeldLockWhenTakingItAgainThenItIsRefusedWhileAnotherCartCanBeLocked(): void
    {
        // Arrange
        $cartWriteLock = new CartWriteLock(new InMemoryAgenticCommerceRedisWrapper(), new AgenticCommerceConfig(), new RecordingLogger());
        $cartWriteLock->acquire(static::CART_UUID);

        // Act
        $isSecondAcquired = $cartWriteLock->acquire(static::CART_UUID);
        $isOtherCartAcquired = $cartWriteLock->acquire(static::OTHER_CART_UUID);

        // Assert
        $this->assertFalse($isSecondAcquired);
        $this->assertTrue($isOtherCartAcquired);
    }

    public function testGivenAFreedLockWhenTakingItAgainThenItIsGranted(): void
    {
        // Arrange
        $cartWriteLock = new CartWriteLock(new InMemoryAgenticCommerceRedisWrapper(), new AgenticCommerceConfig(), new RecordingLogger());
        $cartWriteLock->acquire(static::CART_UUID);
        $cartWriteLock->release(static::CART_UUID);

        // Act
        $isAcquired = $cartWriteLock->acquire(static::CART_UUID);

        // Assert
        $this->assertTrue($isAcquired);
    }

    public function testGivenRedisIsUnreachableWhenTakingTheLockThenItIsRefused(): void
    {
        // Arrange
        $inMemoryRedisWrapper = new InMemoryAgenticCommerceRedisWrapper();
        $inMemoryRedisWrapper->failFromNowOn();
        $cartWriteLock = new CartWriteLock($inMemoryRedisWrapper, new AgenticCommerceConfig(), new RecordingLogger());

        // Act
        $isAcquired = $cartWriteLock->acquire(static::CART_UUID);

        // Assert
        $this->assertFalse($isAcquired);
    }
}
