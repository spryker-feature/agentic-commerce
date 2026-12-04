<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeature\Glue\AgenticCommerce\Tool;

class ToolArgumentReader implements ToolArgumentReaderInterface
{
    protected const string PATTERN_IDENTIFIER = '/^(?!\.+\z)[A-Za-z0-9._-]+\z/';

    /**
     * @param array<string, mixed> $arguments
     */
    public function findIdentifier(array $arguments, string $argumentName): ?string
    {
        $value = $arguments[$argumentName] ?? null;

        return $this->isIdentifier($value) ? $value : null;
    }

    /**
     * @phpstan-assert-if-true string $value
     */
    public function isIdentifier(mixed $value): bool
    {
        return is_string($value) && preg_match(static::PATTERN_IDENTIFIER, $value) === 1;
    }
}
