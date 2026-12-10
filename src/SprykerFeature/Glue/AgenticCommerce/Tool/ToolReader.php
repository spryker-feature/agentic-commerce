<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeature\Glue\AgenticCommerce\Tool;

use LogicException;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;

class ToolReader implements ToolReaderInterface
{
    /**
     * @var array<string, \SprykerFeature\Glue\AgenticCommerce\Tool\ToolInterface>
     */
    protected array $toolsByName = [];

    /**
     * @param iterable<\SprykerFeature\Glue\AgenticCommerce\Tool\ToolInterface> $tools
     *
     * @throws \LogicException
     */
    public function __construct(
        #[AutowireIterator(ToolInterface::TAG)]
        iterable $tools
    ) {
        foreach ($tools as $tool) {
            $name = $tool->getName();

            if (isset($this->toolsByName[$name])) {
                throw new LogicException(sprintf('Two tools are named "%s": %s and %s.', $name, $this->toolsByName[$name]::class, $tool::class));
            }

            $this->toolsByName[$name] = $tool;
        }
    }

    public function findToolByName(string $toolName): ?ToolInterface
    {
        return $this->toolsByName[$toolName] ?? null;
    }
}
