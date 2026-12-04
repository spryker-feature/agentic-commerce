<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeature\Glue\AgenticCommerce\Tool;

interface ToolArgumentReaderInterface
{
    /**
     * @param array<string, mixed> $arguments
     */
    public function findIdentifier(array $arguments, string $argumentName): ?string;

    /**
     * @phpstan-assert-if-true string $value
     */
    public function isIdentifier(mixed $value): bool;
}
