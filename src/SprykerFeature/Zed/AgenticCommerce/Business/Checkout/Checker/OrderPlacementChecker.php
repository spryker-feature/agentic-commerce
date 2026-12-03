<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeature\Zed\AgenticCommerce\Business\Checkout\Checker;

use Generated\Shared\Transfer\AgenticCommerceConsentTransfer;
use Generated\Shared\Transfer\AgenticCommerceOrderPlacementCheckRequestTransfer;
use Generated\Shared\Transfer\AgenticCommerceOrderPlacementCheckTransfer;
use Psr\Log\LoggerInterface;
use SprykerFeature\Shared\AgenticCommerce\AgenticCommerceConfig;
use SprykerFeature\Zed\AgenticCommerce\Business\Consent\ConsentConstraintReaderInterface;
use SprykerFeature\Zed\AgenticCommerce\Business\Request\RequestConsentContextInterface;
use SprykerFeature\Zed\AgenticCommerce\Persistence\AgenticCommerceRepositoryInterface;

class OrderPlacementChecker implements OrderPlacementCheckerInterface
{
    protected const string REASON_DESCRIPTION_REQUEST_CONSENT_MISMATCH = 'The delegated request does not carry this consent.';

    protected const string REASON_DESCRIPTION_CONSENT_INACTIVE = 'The consent is not active.';

    protected const string REASON_DESCRIPTION_NOT_CHECKED = 'No checker checked the order.';

    protected const string LOG_MESSAGE_ORDER_PLACEMENT_REFUSED = 'An order placement rule refused the order.';

    /**
     * @param list<\SprykerFeature\Zed\AgenticCommerce\Business\Checkout\Checker\OrderPlacementRuleInterface> $orderPlacementRules
     */
    public function __construct(
        protected AgenticCommerceRepositoryInterface $agenticCommerceRepository,
        protected ConsentConstraintReaderInterface $consentConstraintReader,
        protected RequestConsentContextInterface $requestConsentContext,
        protected array $orderPlacementRules,
        protected LoggerInterface $logger
    ) {
    }

    public function check(AgenticCommerceOrderPlacementCheckRequestTransfer $checkRequestTransfer): AgenticCommerceOrderPlacementCheckTransfer
    {
        if (!$this->isClientRequestOfSameConsent($checkRequestTransfer)) {
            return $this->createRefusal(AgenticCommerceConfig::REASON_CONSENT_MISMATCH, static::REASON_DESCRIPTION_REQUEST_CONSENT_MISMATCH);
        }

        $consentTransfer = $this->findConsent($checkRequestTransfer);

        if ($consentTransfer === null || $consentTransfer->getStatus() !== AgenticCommerceConfig::CONSENT_STATUS_ACTIVE) {
            return $this->createRefusal(AgenticCommerceConfig::REASON_CONSENT_INACTIVE, static::REASON_DESCRIPTION_CONSENT_INACTIVE);
        }

        return $this->checkRules($checkRequestTransfer, $consentTransfer);
    }

    protected function checkRules(
        AgenticCommerceOrderPlacementCheckRequestTransfer $checkRequestTransfer,
        AgenticCommerceConsentTransfer $consentTransfer
    ): AgenticCommerceOrderPlacementCheckTransfer {
        $consentConstraintTransfers = $this->consentConstraintReader->getConsentConstraints($consentTransfer->getUuidOrFail());
        $checkTransfer = $this->createRefusal(AgenticCommerceConfig::REASON_NOT_CHECKED, static::REASON_DESCRIPTION_NOT_CHECKED);

        foreach ($this->orderPlacementRules as $orderPlacementRule) {
            $ruleCheckTransfer = $orderPlacementRule->findOrderPlacementCheck($checkRequestTransfer, $consentTransfer, $consentConstraintTransfers);

            if ($ruleCheckTransfer === null) {
                continue;
            }

            if ($ruleCheckTransfer->getResult() !== AgenticCommerceConfig::RESULT_ALLOWED) {
                $this->logger->info(static::LOG_MESSAGE_ORDER_PLACEMENT_REFUSED, [
                    'consentUuid' => $consentTransfer->getUuid(),
                    'refusedBy' => $orderPlacementRule::class,
                    'reason' => $ruleCheckTransfer->getReason(),
                ]);

                return $ruleCheckTransfer;
            }

            $checkTransfer = $ruleCheckTransfer;
        }

        return $checkTransfer;
    }

    protected function isClientRequestOfSameConsent(AgenticCommerceOrderPlacementCheckRequestTransfer $checkRequestTransfer): bool
    {
        if ($checkRequestTransfer->getConsent() !== null || $checkRequestTransfer->getContext() === null) {
            return true;
        }

        $requestConsentUuid = $this->requestConsentContext->findConsentUuid();

        return $requestConsentUuid !== null && $requestConsentUuid === $checkRequestTransfer->getContext()->getConsentUuid();
    }

    protected function findConsent(AgenticCommerceOrderPlacementCheckRequestTransfer $checkRequestTransfer): ?AgenticCommerceConsentTransfer
    {
        $consentUuid = $checkRequestTransfer->getConsent()?->getUuid() ?? $checkRequestTransfer->getContext()?->getConsentUuid();

        if ($consentUuid === null) {
            return null;
        }

        return $this->agenticCommerceRepository->findAgenticCommerceConsentByUuid($consentUuid);
    }

    protected function createRefusal(string $reason, string $reasonDescription): AgenticCommerceOrderPlacementCheckTransfer
    {
        return (new AgenticCommerceOrderPlacementCheckTransfer())
            ->setResult(AgenticCommerceConfig::RESULT_REFUSED)
            ->setReason($reason)
            ->setReasonDescription($reasonDescription);
    }
}
