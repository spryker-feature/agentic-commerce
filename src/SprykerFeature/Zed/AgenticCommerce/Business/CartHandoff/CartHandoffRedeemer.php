<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeature\Zed\AgenticCommerce\Business\CartHandoff;

use DateTime;
use Generated\Shared\Transfer\AgenticCommerceCartHandoffQuoteConditionsTransfer;
use Generated\Shared\Transfer\AgenticCommerceCartHandoffQuoteCriteriaTransfer;
use Generated\Shared\Transfer\AgenticCommerceCartHandoffRedeemRequestTransfer;
use Generated\Shared\Transfer\AgenticCommerceCartHandoffRedeemResponseTransfer;
use Generated\Shared\Transfer\AgenticCommerceCartHandoffTransfer;
use Generated\Shared\Transfer\AgenticCommerceConsentTransfer;
use Spryker\Zed\Kernel\Persistence\EntityManager\TransactionTrait;
use SprykerFeature\Shared\AgenticCommerce\AgenticCommerceConfig;
use SprykerFeature\Zed\AgenticCommerce\Persistence\AgenticCommerceEntityManagerInterface;
use SprykerFeature\Zed\AgenticCommerce\Persistence\AgenticCommerceRepositoryInterface;

class CartHandoffRedeemer implements CartHandoffRedeemerInterface
{
    use TransactionTrait;

    public function __construct(
        protected AgenticCommerceRepositoryInterface $agenticCommerceRepository,
        protected AgenticCommerceEntityManagerInterface $agenticCommerceEntityManager,
        protected CartHandoffQuoteReaderInterface $cartHandoffQuoteReader,
        protected CartHandoffTokenHasherInterface $cartHandoffTokenHasher
    ) {
    }

    public function redeemAgenticCommerceCartHandoff(
        AgenticCommerceCartHandoffRedeemRequestTransfer $agenticCommerceCartHandoffRedeemRequestTransfer
    ): AgenticCommerceCartHandoffRedeemResponseTransfer {
        /** @var \Generated\Shared\Transfer\AgenticCommerceCartHandoffRedeemResponseTransfer $agenticCommerceCartHandoffRedeemResponseTransfer */
        $agenticCommerceCartHandoffRedeemResponseTransfer = $this->getTransactionHandler()->handleTransaction(
            function () use ($agenticCommerceCartHandoffRedeemRequestTransfer): AgenticCommerceCartHandoffRedeemResponseTransfer {
                return $this->executeRedeem($agenticCommerceCartHandoffRedeemRequestTransfer);
            },
        );

        return $agenticCommerceCartHandoffRedeemResponseTransfer;
    }

    protected function executeRedeem(
        AgenticCommerceCartHandoffRedeemRequestTransfer $agenticCommerceCartHandoffRedeemRequestTransfer
    ): AgenticCommerceCartHandoffRedeemResponseTransfer {
        $agenticCommerceCartHandoffRedeemResponseTransfer = (new AgenticCommerceCartHandoffRedeemResponseTransfer())->setIsValid(false);
        $tokenHash = $this->cartHandoffTokenHasher->hash((string)$agenticCommerceCartHandoffRedeemRequestTransfer->getToken());
        $agenticCommerceCartHandoffTransfer = $this->agenticCommerceRepository->findAgenticCommerceCartHandoffByTokenHash($tokenHash);

        if ($agenticCommerceCartHandoffTransfer === null) {
            return $agenticCommerceCartHandoffRedeemResponseTransfer;
        }

        if (!$this->isOpen($agenticCommerceCartHandoffTransfer)) {
            return $agenticCommerceCartHandoffRedeemResponseTransfer;
        }

        $agenticCommerceConsentTransfer = $this->agenticCommerceRepository->findAgenticCommerceConsentByUuid($agenticCommerceCartHandoffTransfer->getConsentUuidOrFail());

        if (
            $agenticCommerceConsentTransfer === null
            || !$this->isRedeemable($agenticCommerceCartHandoffRedeemRequestTransfer, $agenticCommerceCartHandoffTransfer, $agenticCommerceConsentTransfer)
        ) {
            return $agenticCommerceCartHandoffRedeemResponseTransfer;
        }

        $quoteTransfer = $this->cartHandoffQuoteReader->findQuoteOfPrincipal(
            (new AgenticCommerceCartHandoffQuoteCriteriaTransfer())->setAgenticCommerceCartHandoffQuoteConditions(
                (new AgenticCommerceCartHandoffQuoteConditionsTransfer())
                    ->setQuoteUuid($agenticCommerceCartHandoffTransfer->getQuoteUuidOrFail())
                    ->setCustomerReference($agenticCommerceConsentTransfer->getCustomerReferenceOrFail())
                    ->setStoreName($agenticCommerceCartHandoffTransfer->getStoreNameOrFail()),
            ),
        );

        if ($quoteTransfer === null || !$this->agenticCommerceEntityManager->markAgenticCommerceCartHandoffUsed($agenticCommerceCartHandoffTransfer->getIdAgenticCommerceCartHandoffOrFail())) {
            return $agenticCommerceCartHandoffRedeemResponseTransfer;
        }

        return $agenticCommerceCartHandoffRedeemResponseTransfer
            ->setIsValid(true)
            ->setQuote($quoteTransfer);
    }

    protected function isOpen(AgenticCommerceCartHandoffTransfer $agenticCommerceCartHandoffTransfer): bool
    {
        return !$this->isUsed($agenticCommerceCartHandoffTransfer)
            && !$this->isExpired($agenticCommerceCartHandoffTransfer);
    }

    protected function isUsed(AgenticCommerceCartHandoffTransfer $agenticCommerceCartHandoffTransfer): bool
    {
        return $agenticCommerceCartHandoffTransfer->getUsedAt() !== null;
    }

    protected function isExpired(AgenticCommerceCartHandoffTransfer $agenticCommerceCartHandoffTransfer): bool
    {
        return new DateTime($agenticCommerceCartHandoffTransfer->getExpiresAtOrFail()) <= new DateTime();
    }

    protected function isRedeemable(
        AgenticCommerceCartHandoffRedeemRequestTransfer $agenticCommerceCartHandoffRedeemRequestTransfer,
        AgenticCommerceCartHandoffTransfer $agenticCommerceCartHandoffTransfer,
        AgenticCommerceConsentTransfer $agenticCommerceConsentTransfer
    ): bool {
        return $this->isValidStatus($agenticCommerceConsentTransfer)
            && $this->hasCartWriteScope($agenticCommerceConsentTransfer)
            && $this->isRedeemerThePrincipal($agenticCommerceCartHandoffRedeemRequestTransfer, $agenticCommerceCartHandoffTransfer, $agenticCommerceConsentTransfer)
            && $this->isValidStore($agenticCommerceCartHandoffRedeemRequestTransfer, $agenticCommerceCartHandoffTransfer);
    }

    protected function isValidStatus(AgenticCommerceConsentTransfer $agenticCommerceConsentTransfer): bool
    {
        return $agenticCommerceConsentTransfer->getStatus() === AgenticCommerceConfig::CONSENT_STATUS_ACTIVE;
    }

    protected function hasCartWriteScope(AgenticCommerceConsentTransfer $agenticCommerceConsentTransfer): bool
    {
        return in_array(AgenticCommerceConfig::SCOPE_CART_WRITE, $agenticCommerceConsentTransfer->getGrantedScopes(), true);
    }

    protected function isValidStore(
        AgenticCommerceCartHandoffRedeemRequestTransfer $agenticCommerceCartHandoffRedeemRequestTransfer,
        AgenticCommerceCartHandoffTransfer $agenticCommerceCartHandoffTransfer
    ): bool {
        return $agenticCommerceCartHandoffRedeemRequestTransfer->getStoreName() === $agenticCommerceCartHandoffTransfer->getStoreName();
    }

    protected function isRedeemerThePrincipal(
        AgenticCommerceCartHandoffRedeemRequestTransfer $agenticCommerceCartHandoffRedeemRequestTransfer,
        AgenticCommerceCartHandoffTransfer $agenticCommerceCartHandoffTransfer,
        AgenticCommerceConsentTransfer $agenticCommerceConsentTransfer
    ): bool {
        $customerReference = $agenticCommerceCartHandoffRedeemRequestTransfer->getCustomerReference();

        if ($customerReference === null || $customerReference !== $agenticCommerceConsentTransfer->getCustomerReference()) {
            return false;
        }

        if ($agenticCommerceCartHandoffTransfer->getPrincipalType() === AgenticCommerceConfig::PRINCIPAL_TYPE_COMPANY_USER) {
            return $agenticCommerceCartHandoffRedeemRequestTransfer->getCompanyUserUuid() === $agenticCommerceCartHandoffTransfer->getPrincipalReference();
        }

        return $customerReference === $agenticCommerceCartHandoffTransfer->getPrincipalReference();
    }
}
