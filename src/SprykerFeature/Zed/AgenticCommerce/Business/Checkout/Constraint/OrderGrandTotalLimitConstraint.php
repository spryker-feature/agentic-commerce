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
use SprykerFeature\Shared\AgenticCommerce\AgenticCommerceConfig;

class OrderGrandTotalLimitConstraint implements ConsentConstraintInterface
{
    protected const string GLOSSARY_KEY_LABEL = 'agentic_commerce.constraint.order_total_limit';

    protected const string GLOSSARY_KEY_HINT = 'agentic_commerce.constraint.order_total_limit.hint';

    protected const string GLOSSARY_KEY_ERROR_AMOUNT_POSITIVE = 'agentic_commerce.constraint.order_total_limit.validation.amount_positive';

    protected const string GLOSSARY_KEY_ERROR_CURRENCY_MISMATCH = 'agentic_commerce.constraint.order_total_limit.validation.currency_mismatch';

    protected const string PARAMETER_LIMIT = '%limit%';

    protected const int MINIMUM_AMOUNT = 1;

    /**
     * @param list<\SprykerFeature\Zed\AgenticCommerce\Dependency\Plugin\AgenticCommerceOrderPlacementCheckerPluginInterface> $agenticCommerceOrderPlacementCheckerPlugins
     */
    public function __construct(protected array $agenticCommerceOrderPlacementCheckerPlugins)
    {
    }

    public function getFieldDefinition(AgenticCommerceConstraintFieldRequestTransfer $constraintFieldRequestTransfer): AgenticCommerceConstraintFieldTransfer
    {
        $constraintFieldTransfer = (new AgenticCommerceConstraintFieldTransfer())
            ->setLabelGlossaryKey(static::GLOSSARY_KEY_LABEL)
            ->setInputKind(AgenticCommerceConfig::CONSTRAINT_INPUT_KIND_MONEY)
            ->setCurrencyCode($constraintFieldRequestTransfer->getCurrencyCode());

        $orderTotalLimit = $this->findOrderTotalLimit($constraintFieldRequestTransfer);

        if ($orderTotalLimit === null) {
            return $constraintFieldTransfer;
        }

        return $constraintFieldTransfer
            ->setHintGlossaryKey(static::GLOSSARY_KEY_HINT)
            ->setHintParameters([static::PARAMETER_LIMIT => $orderTotalLimit]);
    }

    /**
     * @param array<string, mixed> $value
     *
     * @return list<\Generated\Shared\Transfer\ErrorTransfer>
     */
    public function validate(array $value, AgenticCommerceConstraintFieldRequestTransfer $constraintFieldRequestTransfer): array
    {
        $errorTransfers = [];
        $amount = $value[AgenticCommerceConfig::CONSTRAINT_VALUE_KEY_AMOUNT] ?? null;

        if (!is_int($amount) || $amount < static::MINIMUM_AMOUNT) {
            $errorTransfers[] = (new ErrorTransfer())->setMessage(static::GLOSSARY_KEY_ERROR_AMOUNT_POSITIVE);
        }

        $requestCurrencyCode = $constraintFieldRequestTransfer->getCurrencyCode();

        if ($requestCurrencyCode === null || ($value[AgenticCommerceConfig::CONSTRAINT_VALUE_KEY_CURRENCY] ?? null) !== $requestCurrencyCode) {
            $errorTransfers[] = (new ErrorTransfer())->setMessage(static::GLOSSARY_KEY_ERROR_CURRENCY_MISMATCH);
        }

        return $errorTransfers;
    }

    protected function findOrderTotalLimit(AgenticCommerceConstraintFieldRequestTransfer $constraintFieldRequestTransfer): ?int
    {
        $principalTransfer = $constraintFieldRequestTransfer->getPrincipalOrFail();
        $currencyCode = $constraintFieldRequestTransfer->getCurrencyCode();

        if ($currencyCode === null) {
            return null;
        }

        foreach ($this->agenticCommerceOrderPlacementCheckerPlugins as $orderPlacementCheckerPlugin) {
            if (!$orderPlacementCheckerPlugin->isApplicable($principalTransfer)) {
                continue;
            }

            return $orderPlacementCheckerPlugin->findOrderTotalLimit(
                $principalTransfer,
                $constraintFieldRequestTransfer->getStoreNameOrFail(),
                $currencyCode,
            );
        }

        return null;
    }

    /**
     * @param array<string, mixed> $requestedValue
     * @param array<string, mixed> $submittedValue
     */
    public function isNarrowerOrEqual(array $requestedValue, array $submittedValue): bool
    {
        $requestedAmount = $requestedValue[AgenticCommerceConfig::CONSTRAINT_VALUE_KEY_AMOUNT] ?? null;
        $submittedAmount = $submittedValue[AgenticCommerceConfig::CONSTRAINT_VALUE_KEY_AMOUNT] ?? null;
        $requestedCurrency = $requestedValue[AgenticCommerceConfig::CONSTRAINT_VALUE_KEY_CURRENCY] ?? null;

        if (!is_int($requestedAmount) || !is_int($submittedAmount) || !is_string($requestedCurrency)) {
            return false;
        }

        return $requestedCurrency === ($submittedValue[AgenticCommerceConfig::CONSTRAINT_VALUE_KEY_CURRENCY] ?? null) && $submittedAmount <= $requestedAmount;
    }
}
