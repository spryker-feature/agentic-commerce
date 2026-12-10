<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeatureTest\Glue\AgenticCommerce\StorefrontApi\Helper;

use Codeception\Module;
use Codeception\TestInterface;
use ReflectionProperty;
use Spryker\Client\ZedRequest\Client\ZedClient;
use Spryker\Client\ZedRequest\ZedRequestFactory;

class InProcessBackendGatewayHelper extends Module
{
    protected const string PROPERTY_ZED_CLIENT = 'zedClient';

    public function _before(TestInterface $test): void
    {
        parent::_before($test);

        (new ReflectionProperty(ZedRequestFactory::class, static::PROPERTY_ZED_CLIENT))
            ->setValue(null, new ZedClient(new InProcessBackendGatewayHttpClient()));
    }
}
