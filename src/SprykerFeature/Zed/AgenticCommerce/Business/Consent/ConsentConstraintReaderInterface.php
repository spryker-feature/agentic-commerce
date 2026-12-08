<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeature\Zed\AgenticCommerce\Business\Consent;

use Generated\Shared\Transfer\AgenticCommerceConstraintFieldCollectionTransfer;
use Generated\Shared\Transfer\AgenticCommerceConstraintFieldRequestTransfer;

interface ConsentConstraintReaderInterface
{
    /**
     * @return list<\Generated\Shared\Transfer\AgenticCommerceConsentConstraintTransfer>
     */
    public function getConsentConstraints(string $consentUuid): array;

    /**
     * @return list<\Generated\Shared\Transfer\AgenticCommerceConsentConstraintTransfer>
     */
    public function getConsentConstraintsByIdConsent(int $idAgenticCommerceConsent): array;

    /**
     * @param list<int> $idAgenticCommerceConsents
     *
     * @return array<int, list<\Generated\Shared\Transfer\AgenticCommerceConsentConstraintTransfer>>
     */
    public function getConsentConstraintsGroupedByIdConsent(array $idAgenticCommerceConsents): array;

    public function getConsentConstraintFields(
        AgenticCommerceConstraintFieldRequestTransfer $agenticCommerceConstraintFieldRequestTransfer
    ): AgenticCommerceConstraintFieldCollectionTransfer;
}
