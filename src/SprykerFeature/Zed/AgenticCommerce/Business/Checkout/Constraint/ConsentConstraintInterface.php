<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeature\Zed\AgenticCommerce\Business\Checkout\Constraint;

use Generated\Shared\Transfer\AgenticCommerceConstraintFieldRequestTransfer;
use Generated\Shared\Transfer\AgenticCommerceConstraintFieldTransfer;

interface ConsentConstraintInterface
{
    public function getFieldDefinition(AgenticCommerceConstraintFieldRequestTransfer $constraintFieldRequestTransfer): AgenticCommerceConstraintFieldTransfer;

    /**
     * @param array<string, mixed> $value
     *
     * @return list<\Generated\Shared\Transfer\ErrorTransfer>
     */
    public function validate(array $value, AgenticCommerceConstraintFieldRequestTransfer $constraintFieldRequestTransfer): array;

    /**
     * @param array<string, mixed> $requestedValue
     * @param array<string, mixed> $submittedValue
     */
    public function isNarrowerOrEqual(array $requestedValue, array $submittedValue): bool;
}
