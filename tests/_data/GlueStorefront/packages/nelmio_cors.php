<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

use Spryker\Shared\Config\Config;
use Spryker\Shared\GlueStorefrontApiApplication\GlueStorefrontApiApplicationConstants;
use SprykerFeature\Service\AgenticCommerce\AgenticCommerceService;
use Symfony\Config\NelmioCorsConfig;

// CORS rule of a project that installs the feature; the suite project has none.
return static function (NelmioCorsConfig $nelmioCors): void {
    $allowOrigin = (string)Config::get(GlueStorefrontApiApplicationConstants::GLUE_STOREFRONT_CORS_ALLOW_ORIGIN, '');

    if ($allowOrigin === '') {
        return;
    }

    $nelmioCors->paths((new AgenticCommerceService())->getDelegatedAccessPathPattern())
        ->allowOrigin(array_map('trim', explode(',', $allowOrigin)))
        ->allowMethods(['GET', 'POST', 'OPTIONS'])
        ->allowHeaders(['Authorization', 'Content-Type'])
        ->exposeHeaders(['WWW-Authenticate'])
        ->maxAge(3600);
};
