<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeature\Zed\AgenticCommerce\Business\Housekeeping;

use Generated\Shared\Transfer\AgenticCommerceConsentCollectionTransfer;
use Generated\Shared\Transfer\AgenticCommerceConsentTransfer;
use Spryker\Zed\Kernel\Persistence\EntityManager\TransactionTrait;
use SprykerFeature\Shared\AgenticCommerce\AgenticCommerceConfig;
use SprykerFeature\Zed\AgenticCommerce\Business\Consent\ConsentCacheInvalidatorInterface;
use SprykerFeature\Zed\AgenticCommerce\Business\Consent\ConsentEventWriterInterface;
use SprykerFeature\Zed\AgenticCommerce\Persistence\AgenticCommerceEntityManagerInterface;
use SprykerFeature\Zed\AgenticCommerce\Persistence\AgenticCommerceRepositoryInterface;

class ConsentExpirer implements HousekeepingCleanerInterface
{
    use TransactionTrait;

    /**
     * @param list<\SprykerFeature\Zed\AgenticCommerce\Dependency\Plugin\AgenticCommerceConsentPostRevokePluginInterface> $agenticCommerceConsentPostRevokePlugins
     */
    public function __construct(
        protected AgenticCommerceRepositoryInterface $agenticCommerceRepository,
        protected AgenticCommerceEntityManagerInterface $agenticCommerceEntityManager,
        protected ConsentEventWriterInterface $consentEventWriter,
        protected array $agenticCommerceConsentPostRevokePlugins,
        protected ConsentCacheInvalidatorInterface $consentCacheInvalidator,
        protected HousekeepingBatchWalkerInterface $housekeepingBatchWalker
    ) {
    }

    public function clean(): int
    {
        $readConsentsPastExpiryBatch = fn (int $idAgenticCommerceConsentAfter, int $limit): array => $this->agenticCommerceRepository->getAgenticCommerceConsentsPastExpiry($idAgenticCommerceConsentAfter, $limit);
        $expireConsentBatchClosure = $this->expireBatch(...);
        $readIdOfConsent = static fn (AgenticCommerceConsentTransfer $agenticCommerceConsentTransfer): int => $agenticCommerceConsentTransfer->getIdAgenticCommerceConsentOrFail();

        return $this->housekeepingBatchWalker->walk($readConsentsPastExpiryBatch, $expireConsentBatchClosure, $readIdOfConsent);
    }

    /**
     * @param list<\Generated\Shared\Transfer\AgenticCommerceConsentTransfer> $agenticCommerceConsentTransfers
     */
    protected function expireBatch(array $agenticCommerceConsentTransfers): int
    {
        $expiredAgenticCommerceConsentTransfers = $this->expireInTransaction($agenticCommerceConsentTransfers);

        $this->consentCacheInvalidator->invalidateConsents($expiredAgenticCommerceConsentTransfers);
        $this->executeAgenticCommerceConsentPostRevokePlugins($expiredAgenticCommerceConsentTransfers);

        return count($expiredAgenticCommerceConsentTransfers);
    }

    /**
     * @param list<\Generated\Shared\Transfer\AgenticCommerceConsentTransfer> $agenticCommerceConsentTransfers
     *
     * @return list<\Generated\Shared\Transfer\AgenticCommerceConsentTransfer>
     */
    protected function expireInTransaction(array $agenticCommerceConsentTransfers): array
    {
        /** @var list<\Generated\Shared\Transfer\AgenticCommerceConsentTransfer> $expiredAgenticCommerceConsentTransfers */
        $expiredAgenticCommerceConsentTransfers = $this->getTransactionHandler()->handleTransaction(function () use ($agenticCommerceConsentTransfers): array {
            return $this->executeExpireTransaction($agenticCommerceConsentTransfers);
        });

        return $expiredAgenticCommerceConsentTransfers;
    }

    /**
     * @param list<\Generated\Shared\Transfer\AgenticCommerceConsentTransfer> $agenticCommerceConsentTransfers
     *
     * @return list<\Generated\Shared\Transfer\AgenticCommerceConsentTransfer>
     */
    protected function executeExpireTransaction(array $agenticCommerceConsentTransfers): array
    {
        $expiredAgenticCommerceConsentTransfers = [];

        foreach ($agenticCommerceConsentTransfers as $agenticCommerceConsentTransfer) {
            $idAgenticCommerceConsent = $agenticCommerceConsentTransfer->getIdAgenticCommerceConsentOrFail();

            if (!$this->agenticCommerceEntityManager->expireAgenticCommerceConsent($idAgenticCommerceConsent)) {
                continue;
            }

            $this->consentEventWriter->write(
                $idAgenticCommerceConsent,
                AgenticCommerceConfig::CONSENT_EVENT_EXPIRED,
                AgenticCommerceConfig::CONSENT_ACTOR_SYSTEM,
                array_values($agenticCommerceConsentTransfer->getGrantedScopes()),
            );

            $expiredAgenticCommerceConsentTransfers[] = $this->agenticCommerceRepository->findAgenticCommerceConsentByUuid($agenticCommerceConsentTransfer->getUuidOrFail())
                ?? $agenticCommerceConsentTransfer->setStatus(AgenticCommerceConfig::CONSENT_STATUS_EXPIRED);
        }

        return $expiredAgenticCommerceConsentTransfers;
    }

    /**
     * @param list<\Generated\Shared\Transfer\AgenticCommerceConsentTransfer> $expiredAgenticCommerceConsentTransfers
     */
    protected function executeAgenticCommerceConsentPostRevokePlugins(array $expiredAgenticCommerceConsentTransfers): void
    {
        if ($expiredAgenticCommerceConsentTransfers === []) {
            return;
        }

        $agenticCommerceConsentCollectionTransfer = new AgenticCommerceConsentCollectionTransfer();

        foreach ($expiredAgenticCommerceConsentTransfers as $expiredAgenticCommerceConsentTransfer) {
            $agenticCommerceConsentCollectionTransfer->addAgenticCommerceConsent($expiredAgenticCommerceConsentTransfer);
        }

        foreach ($this->agenticCommerceConsentPostRevokePlugins as $agenticCommerceConsentPostRevokePlugin) {
            $agenticCommerceConsentPostRevokePlugin->postRevoke($agenticCommerceConsentCollectionTransfer);
        }
    }
}
