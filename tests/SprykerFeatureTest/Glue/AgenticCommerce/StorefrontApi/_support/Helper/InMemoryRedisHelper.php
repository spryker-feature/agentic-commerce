<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeatureTest\Glue\AgenticCommerce\StorefrontApi\Helper;

use Codeception\Module;
use Codeception\TestInterface;
use Spryker\Client\EntityTag\EntityTagDependencyProvider;
use Spryker\Client\EntityTag\EntityTagFactory;
use Spryker\Client\SecurityBlocker\Dependency\Client\SecurityBlockerToRedisClientBridge;
use Spryker\Client\SecurityBlocker\SecurityBlockerDependencyProvider;
use Spryker\Client\SecurityBlocker\SecurityBlockerFactory;
use SprykerFeature\Client\AgenticCommerce\AgenticCommerceDependencyProvider;
use SprykerFeature\Client\AgenticCommerce\AgenticCommerceFactory;
use SprykerTest\Shared\Testify\Helper\DependencyHelperTrait;

class InMemoryRedisHelper extends Module
{
    use DependencyHelperTrait;

    public function _before(TestInterface $test): void
    {
        parent::_before($test);

        $inMemoryRedisClient = new InMemoryRedisClient();

        $this->getDependencyHelper()->setDependency(AgenticCommerceDependencyProvider::CLIENT_REDIS, $inMemoryRedisClient, AgenticCommerceFactory::class);
        $this->getDependencyHelper()->setDependency(
            SecurityBlockerDependencyProvider::CLIENT_REDIS,
            new SecurityBlockerToRedisClientBridge($inMemoryRedisClient),
            SecurityBlockerFactory::class,
        );

        $this->getDependencyHelper()->setDependency(EntityTagDependencyProvider::CLIENT_STORAGE, new InMemoryEntityTagStorageClient(), EntityTagFactory::class);

        (new AgenticCommerceFactory())->createAgenticCommerceRedisWrapper()->resetAvailability();
    }
}
