<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeature\Zed\AgenticCommerce\Business\Consent;

use Generated\Shared\Transfer\AgenticCommerceConsentConstraintTransfer;
use Generated\Shared\Transfer\AgenticCommerceConstraintFieldCollectionTransfer;
use Generated\Shared\Transfer\AgenticCommerceConstraintFieldRequestTransfer;
use SprykerFeature\Zed\AgenticCommerce\Dependency\Plugin\AgenticCommerceConsentConstraintPluginInterface;
use SprykerFeature\Zed\AgenticCommerce\Persistence\AgenticCommerceRepositoryInterface;

class ConsentConstraintReader implements ConsentConstraintReaderInterface
{
    /**
     * @param list<\SprykerFeature\Zed\AgenticCommerce\Dependency\Plugin\AgenticCommerceConsentConstraintPluginInterface> $agenticCommerceConsentConstraintPlugins
     */
    public function __construct(
        protected array $agenticCommerceConsentConstraintPlugins,
        protected AgenticCommerceRepositoryInterface $agenticCommerceRepository
    ) {
    }

    /**
     * @return list<\Generated\Shared\Transfer\AgenticCommerceConsentConstraintTransfer>
     */
    public function getConsentConstraints(string $consentUuid): array
    {
        return $this->filterDeclaredConstraints($this->agenticCommerceRepository->getAgenticCommerceConsentConstraintsByConsentUuid($consentUuid));
    }

    /**
     * @return list<\Generated\Shared\Transfer\AgenticCommerceConsentConstraintTransfer>
     */
    public function getConsentConstraintsByIdConsent(int $idAgenticCommerceConsent): array
    {
        return $this->filterDeclaredConstraints($this->agenticCommerceRepository->getAgenticCommerceConsentConstraintsByIdConsent($idAgenticCommerceConsent));
    }

    /**
     * @param list<int> $idAgenticCommerceConsents
     *
     * @return array<int, list<\Generated\Shared\Transfer\AgenticCommerceConsentConstraintTransfer>>
     */
    public function getConsentConstraintsGroupedByIdConsent(array $idAgenticCommerceConsents): array
    {
        return array_map(
            $this->filterDeclaredConstraints(...),
            $this->agenticCommerceRepository->getAgenticCommerceConsentConstraintsGroupedByIdConsent($idAgenticCommerceConsents),
        );
    }

    public function getConsentConstraintFields(
        AgenticCommerceConstraintFieldRequestTransfer $agenticCommerceConstraintFieldRequestTransfer
    ): AgenticCommerceConstraintFieldCollectionTransfer {
        $agenticCommercePrincipalTransfer = $agenticCommerceConstraintFieldRequestTransfer->getPrincipalOrFail();
        $scopes = array_values($agenticCommerceConstraintFieldRequestTransfer->getScopes());
        $agenticCommerceConstraintFieldCollectionTransfer = new AgenticCommerceConstraintFieldCollectionTransfer();

        foreach ($this->agenticCommerceConsentConstraintPlugins as $agenticCommerceConsentConstraintPlugin) {
            if (!$agenticCommerceConsentConstraintPlugin->isApplicable($agenticCommercePrincipalTransfer, $scopes)) {
                continue;
            }

            $agenticCommerceConstraintFieldCollectionTransfer->addField(
                $agenticCommerceConsentConstraintPlugin->getFieldDefinition($agenticCommerceConstraintFieldRequestTransfer)
                    ->setType($agenticCommerceConsentConstraintPlugin->getType())
                    ->setIsRequired($agenticCommerceConsentConstraintPlugin->isRequired($agenticCommercePrincipalTransfer, $scopes)),
            );
        }

        return $agenticCommerceConstraintFieldCollectionTransfer;
    }

    /**
     * @param list<\Generated\Shared\Transfer\AgenticCommerceConsentConstraintTransfer> $agenticCommerceConsentConstraintTransfers
     *
     * @return list<\Generated\Shared\Transfer\AgenticCommerceConsentConstraintTransfer>
     */
    protected function filterDeclaredConstraints(array $agenticCommerceConsentConstraintTransfers): array
    {
        $declaredTypes = array_map(
            static fn (AgenticCommerceConsentConstraintPluginInterface $agenticCommerceConsentConstraintPlugin): string => $agenticCommerceConsentConstraintPlugin->getType(),
            $this->agenticCommerceConsentConstraintPlugins,
        );

        return array_values(array_filter(
            $agenticCommerceConsentConstraintTransfers,
            static fn (AgenticCommerceConsentConstraintTransfer $agenticCommerceConsentConstraintTransfer): bool => in_array($agenticCommerceConsentConstraintTransfer->getType(), $declaredTypes, true),
        ));
    }
}
