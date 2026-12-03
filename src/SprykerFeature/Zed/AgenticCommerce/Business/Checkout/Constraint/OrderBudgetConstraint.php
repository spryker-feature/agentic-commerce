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

class OrderBudgetConstraint implements ConsentConstraintInterface
{
    protected const string GLOSSARY_KEY_LABEL = 'agentic_commerce.constraint.order_budget';

    protected const array GLOSSARY_KEYS_PERIOD = [
        AgenticCommerceConfig::BUDGET_PERIOD_DAY => 'agentic_commerce.constraint.order_budget.period.day',
        AgenticCommerceConfig::BUDGET_PERIOD_WEEK => 'agentic_commerce.constraint.order_budget.period.week',
        AgenticCommerceConfig::BUDGET_PERIOD_MONTH => 'agentic_commerce.constraint.order_budget.period.month',
    ];

    protected const string GLOSSARY_KEY_ERROR_AMOUNT_POSITIVE = 'agentic_commerce.constraint.order_budget.validation.amount_positive';

    protected const string GLOSSARY_KEY_ERROR_CURRENCY_MISMATCH = 'agentic_commerce.constraint.order_budget.validation.currency_mismatch';

    protected const string GLOSSARY_KEY_ERROR_PERIOD_UNSUPPORTED = 'agentic_commerce.constraint.order_budget.validation.period_unsupported';

    protected const int MINIMUM_AMOUNT = 1;

    protected const int PERIODS_SAME = 1;

    protected const int PERIODS_DAY_PER_WEEK = 7;

    protected const int MAXIMUM_DAYS_PER_MONTH = 31;

    protected const int MAXIMUM_CALENDAR_WEEKS_PER_MONTH = 6;

    protected const array PERIOD_COUNTS_BY_REQUESTED_PERIOD = [
        AgenticCommerceConfig::BUDGET_PERIOD_DAY => [
            AgenticCommerceConfig::BUDGET_PERIOD_DAY => self::PERIODS_SAME,
        ],
        AgenticCommerceConfig::BUDGET_PERIOD_WEEK => [
            AgenticCommerceConfig::BUDGET_PERIOD_DAY => self::PERIODS_DAY_PER_WEEK,
            AgenticCommerceConfig::BUDGET_PERIOD_WEEK => self::PERIODS_SAME,
        ],
        AgenticCommerceConfig::BUDGET_PERIOD_MONTH => [
            AgenticCommerceConfig::BUDGET_PERIOD_DAY => self::MAXIMUM_DAYS_PER_MONTH,
            AgenticCommerceConfig::BUDGET_PERIOD_WEEK => self::MAXIMUM_CALENDAR_WEEKS_PER_MONTH,
            AgenticCommerceConfig::BUDGET_PERIOD_MONTH => self::PERIODS_SAME,
        ],
    ];

    public function getFieldDefinition(AgenticCommerceConstraintFieldRequestTransfer $constraintFieldRequestTransfer): AgenticCommerceConstraintFieldTransfer
    {
        return (new AgenticCommerceConstraintFieldTransfer())
            ->setLabelGlossaryKey(static::GLOSSARY_KEY_LABEL)
            ->setInputKind(AgenticCommerceConfig::CONSTRAINT_INPUT_KIND_MONEY_PERIOD)
            ->setCurrencyCode($constraintFieldRequestTransfer->getCurrencyCode())
            ->setOptions(static::GLOSSARY_KEYS_PERIOD);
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

        if (!isset(static::GLOSSARY_KEYS_PERIOD[$value[AgenticCommerceConfig::CONSTRAINT_VALUE_KEY_PERIOD] ?? ''])) {
            $errorTransfers[] = (new ErrorTransfer())->setMessage(static::GLOSSARY_KEY_ERROR_PERIOD_UNSUPPORTED);
        }

        return $errorTransfers;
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
        $requestedPeriod = $requestedValue[AgenticCommerceConfig::CONSTRAINT_VALUE_KEY_PERIOD] ?? null;
        $submittedPeriod = $submittedValue[AgenticCommerceConfig::CONSTRAINT_VALUE_KEY_PERIOD] ?? null;

        if (!is_int($requestedAmount) || !is_int($submittedAmount) || !is_string($requestedCurrency) || !is_string($requestedPeriod) || !is_string($submittedPeriod)) {
            return false;
        }

        $submittedPeriodCount = static::PERIOD_COUNTS_BY_REQUESTED_PERIOD[$requestedPeriod][$submittedPeriod] ?? null;

        if ($submittedPeriodCount === null || $requestedCurrency !== ($submittedValue[AgenticCommerceConfig::CONSTRAINT_VALUE_KEY_CURRENCY] ?? null)) {
            return false;
        }

        return $submittedAmount * $submittedPeriodCount <= $requestedAmount;
    }
}
