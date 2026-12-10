<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeature\Glue\AgenticCommerce\Tool;

use Generated\Shared\Transfer\AgenticCommerceToolResultTransfer;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag(self::TAG)]
interface ToolInterface
{
    public const string TAG = 'agentic_commerce.tool';

    public function getName(): string;

    public function getScope(): string;

    /**
     * @param array<string, mixed> $arguments
     *
     * @throws \Symfony\Component\Security\Core\Exception\AccessDeniedException
     */
    public function execute(array $arguments): AgenticCommerceToolResultTransfer;
}
