<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeature\Glue\AgenticCommerce\Tool\Safety;

interface ToolResultShaperInterface
{
    /**
     * @param array<string, mixed> $document
     * @param array<string, array<int|string, mixed>> $shapeByResourceType
     *
     * @return array<string, mixed>
     */
    public function shape(array $document, array $shapeByResourceType): array;
}
