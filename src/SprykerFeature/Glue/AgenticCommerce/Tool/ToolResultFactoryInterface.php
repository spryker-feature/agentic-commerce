<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeature\Glue\AgenticCommerce\Tool;

use Generated\Shared\Transfer\AgenticCommerceToolResultTransfer;

interface ToolResultFactoryInterface
{
    public const string REFUSAL_CONSENT_NOT_ACTIVE = 'consent_not_active';

    public function createBadRequestResult(string $error): AgenticCommerceToolResultTransfer;

    public function createInvalidIdentifierResult(string $argumentName): AgenticCommerceToolResultTransfer;

    /**
     * @param array<string, mixed> $data
     */
    public function createRefusalResult(string $reason, array $data = []): AgenticCommerceToolResultTransfer;

    /**
     * @param array<string, mixed> $data
     */
    public function createPreconditionFailedResult(string $error, array $data = []): AgenticCommerceToolResultTransfer;
}
