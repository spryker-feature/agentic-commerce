<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeature\Glue\AgenticCommerce\Api\Storefront\Mapper;

use Generated\Shared\Transfer\AgenticCommerceToolResultTransfer;

class AgenticCommerceToolResourceMapper implements AgenticCommerceToolResourceMapperInterface
{
    /**
     * @return array<string, mixed>
     */
    public function mapAgenticCommerceToolResultTransferToResourceData(
        string $toolName,
        AgenticCommerceToolResultTransfer $agenticCommerceToolResultTransfer,
    ): array {
        return ['tool' => $toolName] + $agenticCommerceToolResultTransfer->toArray(false, true);
    }
}
