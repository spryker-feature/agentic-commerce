<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeature\Zed\AgenticCommerce\Business\Consent;

use ArrayObject;
use Generated\Shared\Transfer\AgenticCommerceConsentCollectionTransfer;
use Generated\Shared\Transfer\AgenticCommerceConsentConstraintTransfer;
use Generated\Shared\Transfer\AgenticCommerceConsentTransfer;
use Generated\Shared\Transfer\AgenticCommerceConstraintFieldRequestTransfer;
use Generated\Shared\Transfer\AgenticCommercePrincipalTransfer;
use SprykerFeature\Zed\AgenticCommerce\Dependency\Plugin\AgenticCommerceConsentConstraintPluginInterface;

class ConsentConstraintExpander implements ConsentConstraintExpanderInterface
{
    /**
     * @param list<\SprykerFeature\Zed\AgenticCommerce\Dependency\Plugin\AgenticCommerceConsentConstraintPluginInterface> $agenticCommerceConsentConstraintPlugins
     */
    public function __construct(
        protected ConsentConstraintReaderInterface $consentConstraintReader,
        protected array $agenticCommerceConsentConstraintPlugins
    ) {
    }

    public function expandConsentCollectionWithConstraints(
        AgenticCommerceConsentCollectionTransfer $agenticCommerceConsentCollectionTransfer
    ): AgenticCommerceConsentCollectionTransfer {
        $idAgenticCommerceConsents = [];

        foreach ($agenticCommerceConsentCollectionTransfer->getAgenticCommerceConsents() as $agenticCommerceConsentTransfer) {
            $idAgenticCommerceConsents[] = $agenticCommerceConsentTransfer->getIdAgenticCommerceConsentOrFail();
        }

        $agenticCommerceConsentConstraintTransfersByIdConsent = $this->consentConstraintReader->getConsentConstraintsGroupedByIdConsent($idAgenticCommerceConsents);
        $agenticCommerceConstraintFieldTransfersByKey = [];

        foreach ($agenticCommerceConsentCollectionTransfer->getAgenticCommerceConsents() as $agenticCommerceConsentTransfer) {
            $agenticCommerceConsentTransfer->setConstraints(new ArrayObject(
                $agenticCommerceConsentConstraintTransfersByIdConsent[$agenticCommerceConsentTransfer->getIdAgenticCommerceConsentOrFail()] ?? [],
            ));
        }

        $selectedValuesByConstraintFieldKey = $this->getSelectedValuesByConstraintFieldKey($agenticCommerceConsentCollectionTransfer);

        foreach ($agenticCommerceConsentCollectionTransfer->getAgenticCommerceConsents() as $agenticCommerceConsentTransfer) {
            $this->expandConstraintsWithValueLabels($agenticCommerceConsentTransfer, $agenticCommerceConstraintFieldTransfersByKey, $selectedValuesByConstraintFieldKey);
        }

        return $agenticCommerceConsentCollectionTransfer;
    }

    /**
     * @param array<string, \Generated\Shared\Transfer\AgenticCommerceConstraintFieldTransfer> $agenticCommerceConstraintFieldTransfersByKey
     * @param array<string, list<string>> $selectedValuesByConstraintFieldKey
     */
    protected function expandConstraintsWithValueLabels(
        AgenticCommerceConsentTransfer $agenticCommerceConsentTransfer,
        array &$agenticCommerceConstraintFieldTransfersByKey,
        array $selectedValuesByConstraintFieldKey
    ): void {
        foreach ($agenticCommerceConsentTransfer->getConstraints() as $agenticCommerceConsentConstraintTransfer) {
            $agenticCommerceConsentConstraintPlugin = $this->findConstraintPlugin($agenticCommerceConsentConstraintTransfer->getTypeOrFail());

            if ($agenticCommerceConsentConstraintPlugin === null || !$this->hasListValue($agenticCommerceConsentConstraintTransfer)) {
                continue;
            }

            $constraintFieldKey = $this->buildConstraintFieldKey($agenticCommerceConsentConstraintPlugin->getType(), $agenticCommerceConsentTransfer);

            if (!isset($agenticCommerceConstraintFieldTransfersByKey[$constraintFieldKey])) {
                $agenticCommercePrincipalTransfer = (new AgenticCommercePrincipalTransfer())
                    ->setPrincipalType($agenticCommerceConsentTransfer->getPrincipalType())
                    ->setPrincipalReference($agenticCommerceConsentTransfer->getPrincipalReference());

                $agenticCommerceConstraintFieldRequestTransfer = (new AgenticCommerceConstraintFieldRequestTransfer())
                    ->setPrincipal($agenticCommercePrincipalTransfer)
                    ->setScopes($agenticCommerceConsentTransfer->getGrantedScopes())
                    ->setStoreName($agenticCommerceConsentTransfer->getStoreName())
                    ->setOptionKeys($selectedValuesByConstraintFieldKey[$constraintFieldKey] ?? []);

                $agenticCommerceConstraintFieldTransfersByKey[$constraintFieldKey] = $agenticCommerceConsentConstraintPlugin->getFieldDefinition($agenticCommerceConstraintFieldRequestTransfer);
            }

            $agenticCommerceConstraintFieldTransfer = $agenticCommerceConstraintFieldTransfersByKey[$constraintFieldKey];
            $valueKey = $agenticCommerceConstraintFieldTransfer->getValueKey();

            if ($valueKey === null) {
                continue;
            }

            $valueLabels = [];

            foreach ($agenticCommerceConsentConstraintTransfer->getValue()[$valueKey] ?? [] as $selectedValue) {
                $valueLabels[(string)$selectedValue] = (string)($agenticCommerceConstraintFieldTransfer->getOptions()[$selectedValue] ?? $selectedValue);
            }

            $agenticCommerceConsentConstraintTransfer->setValueLabels($valueLabels);
        }
    }

    /**
     * @return array<string, list<string>>
     */
    protected function getSelectedValuesByConstraintFieldKey(AgenticCommerceConsentCollectionTransfer $agenticCommerceConsentCollectionTransfer): array
    {
        $selectedValuesByConstraintFieldKey = [];

        foreach ($agenticCommerceConsentCollectionTransfer->getAgenticCommerceConsents() as $agenticCommerceConsentTransfer) {
            $selectedValuesOfConsent = $this->getSelectedValuesOfConsent($agenticCommerceConsentTransfer);
            $selectedValuesByConstraintFieldKey = array_merge_recursive($selectedValuesByConstraintFieldKey, $selectedValuesOfConsent);
        }

        return array_map(static fn (array $selectedValues): array => array_values(array_unique($selectedValues)), $selectedValuesByConstraintFieldKey);
    }

    /**
     * @return array<string, list<string>>
     */
    protected function getSelectedValuesOfConsent(AgenticCommerceConsentTransfer $agenticCommerceConsentTransfer): array
    {
        $selectedValuesByConstraintFieldKey = [];

        foreach ($agenticCommerceConsentTransfer->getConstraints() as $agenticCommerceConsentConstraintTransfer) {
            $constraintFieldKey = $this->buildConstraintFieldKey($agenticCommerceConsentConstraintTransfer->getTypeOrFail(), $agenticCommerceConsentTransfer);
            $selectedValues = $this->getSelectedValues($agenticCommerceConsentConstraintTransfer);
            $selectedValuesByConstraintFieldKey = array_merge_recursive($selectedValuesByConstraintFieldKey, [$constraintFieldKey => $selectedValues]);
        }

        return $selectedValuesByConstraintFieldKey;
    }

    /**
     * @return list<string>
     */
    protected function getSelectedValues(AgenticCommerceConsentConstraintTransfer $agenticCommerceConsentConstraintTransfer): array
    {
        $selectedValues = array_merge(...$this->getListValues($agenticCommerceConsentConstraintTransfer));

        return array_values(array_map('strval', $selectedValues));
    }

    protected function buildConstraintFieldKey(string $constraintType, AgenticCommerceConsentTransfer $agenticCommerceConsentTransfer): string
    {
        $grantedScopes = $agenticCommerceConsentTransfer->getGrantedScopes();
        sort($grantedScopes);

        return json_encode([
            $constraintType,
            $agenticCommerceConsentTransfer->getStoreName(),
            $agenticCommerceConsentTransfer->getPrincipalType(),
            $agenticCommerceConsentTransfer->getPrincipalReference(),
            $grantedScopes,
        ], JSON_THROW_ON_ERROR);
    }

    protected function hasListValue(AgenticCommerceConsentConstraintTransfer $agenticCommerceConsentConstraintTransfer): bool
    {
        return $this->getListValues($agenticCommerceConsentConstraintTransfer) !== [];
    }

    /**
     * @return list<array<mixed>>
     */
    protected function getListValues(AgenticCommerceConsentConstraintTransfer $agenticCommerceConsentConstraintTransfer): array
    {
        return array_values(array_filter($agenticCommerceConsentConstraintTransfer->getValue(), 'is_array'));
    }

    protected function findConstraintPlugin(string $constraintType): ?AgenticCommerceConsentConstraintPluginInterface
    {
        foreach ($this->agenticCommerceConsentConstraintPlugins as $agenticCommerceConsentConstraintPlugin) {
            if ($agenticCommerceConsentConstraintPlugin->getType() === $constraintType) {
                return $agenticCommerceConsentConstraintPlugin;
            }
        }

        return null;
    }
}
