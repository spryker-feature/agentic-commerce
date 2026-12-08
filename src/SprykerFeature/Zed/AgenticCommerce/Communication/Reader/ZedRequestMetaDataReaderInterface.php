<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeature\Zed\AgenticCommerce\Communication\Reader;

use Spryker\Service\Container\ContainerInterface;

interface ZedRequestMetaDataReaderInterface
{
    public function findConsentUuid(ContainerInterface $container): ?string;
}
