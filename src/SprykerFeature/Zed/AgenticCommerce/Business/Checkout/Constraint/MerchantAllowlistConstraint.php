<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeature\Zed\AgenticCommerce\Business\Checkout\Constraint;

use Generated\Shared\Transfer\AgenticCommerceConstraintFieldRequestTransfer;
use Generated\Shared\Transfer\AgenticCommerceConstraintFieldTransfer;
use Generated\Shared\Transfer\ErrorTransfer;
use Generated\Shared\Transfer\MerchantCriteriaTransfer;
use Spryker\Zed\Merchant\Business\MerchantFacadeInterface;
use SprykerFeature\Shared\AgenticCommerce\AgenticCommerceConfig;

class MerchantAllowlistConstraint implements ConsentConstraintInterface
{
    protected const string GLOSSARY_KEY_LABEL = 'agentic_commerce.constraint.merchant_allowlist';

    protected const string GLOSSARY_KEY_ERROR_EMPTY = 'agentic_commerce.constraint.merchant_allowlist.validation.empty';

    protected const string GLOSSARY_KEY_ERROR_MERCHANT_UNAVAILABLE = 'agentic_commerce.constraint.merchant_allowlist.validation.merchant_unavailable';

    public function __construct(protected MerchantFacadeInterface $merchantFacade)
    {
    }

    public function getFieldDefinition(AgenticCommerceConstraintFieldRequestTransfer $constraintFieldRequestTransfer): AgenticCommerceConstraintFieldTransfer
    {
        return (new AgenticCommerceConstraintFieldTransfer())
            ->setLabelGlossaryKey(static::GLOSSARY_KEY_LABEL)
            ->setInputKind(AgenticCommerceConfig::CONSTRAINT_INPUT_KIND_MULTI_SELECT)
            ->setValueKey(AgenticCommerceConfig::CONSTRAINT_VALUE_KEY_MERCHANT_REFERENCES)
            ->setOptions($this->getActiveMerchantNamesByReference($this->createActiveMerchantCriteria($constraintFieldRequestTransfer)));
    }

    /**
     * @param array<string, mixed> $value
     *
     * @return list<\Generated\Shared\Transfer\ErrorTransfer>
     */
    public function validate(array $value, AgenticCommerceConstraintFieldRequestTransfer $constraintFieldRequestTransfer): array
    {
        $merchantReferences = $value[AgenticCommerceConfig::CONSTRAINT_VALUE_KEY_MERCHANT_REFERENCES] ?? null;

        if (!$this->isNonEmptyStringList($merchantReferences)) {
            return [(new ErrorTransfer())->setMessage(static::GLOSSARY_KEY_ERROR_EMPTY)];
        }

        $merchantCriteriaTransfer = $this->createActiveMerchantCriteria($constraintFieldRequestTransfer)
            ->setMerchantReferences(array_values(array_unique($merchantReferences)));
        $availableMerchantNamesByReference = $this->getActiveMerchantNamesByReference($merchantCriteriaTransfer);

        if (array_diff($merchantReferences, array_keys($availableMerchantNamesByReference)) !== []) {
            return [(new ErrorTransfer())->setMessage(static::GLOSSARY_KEY_ERROR_MERCHANT_UNAVAILABLE)];
        }

        return [];
    }

    protected function createActiveMerchantCriteria(AgenticCommerceConstraintFieldRequestTransfer $constraintFieldRequestTransfer): MerchantCriteriaTransfer
    {
        $merchantCriteriaTransfer = (new MerchantCriteriaTransfer())->setIsActive(true);

        if ($constraintFieldRequestTransfer->getStoreName() !== null) {
            $merchantCriteriaTransfer->addStoreName($constraintFieldRequestTransfer->getStoreName());
        }

        return $merchantCriteriaTransfer;
    }

    /**
     * @return array<string, string>
     */
    protected function getActiveMerchantNamesByReference(MerchantCriteriaTransfer $merchantCriteriaTransfer): array
    {
        $merchantNamesByReference = [];

        foreach ($this->merchantFacade->get($merchantCriteriaTransfer)->getMerchants() as $merchantTransfer) {
            $merchantNamesByReference[$merchantTransfer->getMerchantReferenceOrFail()] = (string)$merchantTransfer->getName();
        }

        return $merchantNamesByReference;
    }

    protected function isNonEmptyStringList(mixed $merchantReferences): bool
    {
        if (!is_array($merchantReferences) || $merchantReferences === [] || !array_is_list($merchantReferences)) {
            return false;
        }

        return array_filter($merchantReferences, 'is_string') === $merchantReferences;
    }

    /**
     * @param array<string, mixed> $requestedValue
     * @param array<string, mixed> $submittedValue
     */
    public function isNarrowerOrEqual(array $requestedValue, array $submittedValue): bool
    {
        $requestedMerchantReferences = $requestedValue[AgenticCommerceConfig::CONSTRAINT_VALUE_KEY_MERCHANT_REFERENCES] ?? null;
        $submittedMerchantReferences = $submittedValue[AgenticCommerceConfig::CONSTRAINT_VALUE_KEY_MERCHANT_REFERENCES] ?? null;

        if (!$this->isNonEmptyStringList($requestedMerchantReferences) || !$this->isNonEmptyStringList($submittedMerchantReferences)) {
            return false;
        }

        return array_diff($submittedMerchantReferences, $requestedMerchantReferences) === [];
    }
}
