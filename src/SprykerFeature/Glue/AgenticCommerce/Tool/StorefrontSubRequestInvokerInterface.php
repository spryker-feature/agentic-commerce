<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeature\Glue\AgenticCommerce\Tool;

use Generated\Shared\Transfer\AgenticCommerceToolResultTransfer;

interface StorefrontSubRequestInvokerInterface
{
    /**
     * @param array<string, mixed> $query
     * @param array<string, mixed>|null $jsonApiBody
     *
     * @throws \SprykerFeature\Glue\AgenticCommerce\Exception\AgenticCommerceContextMissingException
     */
    public function invoke(string $method, string $path, array $query = [], ?array $jsonApiBody = null): AgenticCommerceToolResultTransfer;
}
