<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeature\Zed\AgenticCommerce\Business\Housekeeping;

use DateTime;
use Propel\Runtime\Exception\PropelException;
use Psr\Log\LoggerInterface;
use Spryker\Zed\Kernel\Persistence\EntityManager\TransactionTrait;
use SprykerFeature\Shared\AgenticCommerce\AgenticCommerceConfig as SharedAgenticCommerceConfig;
use SprykerFeature\Zed\AgenticCommerce\AgenticCommerceConfig;
use SprykerFeature\Zed\AgenticCommerce\Persistence\AgenticCommerceEntityManagerInterface;
use SprykerFeature\Zed\AgenticCommerce\Persistence\AgenticCommerceRepositoryInterface;

class UnusedClientDeleter implements HousekeepingCleanerInterface
{
    use TransactionTrait;

    protected const string LOG_MESSAGE_DELETE_FAILED = 'agentic_commerce housekeeping could not delete an unused client; it is tried again on the next run.';

    /**
     * @var list<string>
     */
    protected const array SELF_REGISTERED_REGISTRATION_TYPES = [
        SharedAgenticCommerceConfig::CLIENT_REGISTRATION_TYPE_DYNAMIC,
        SharedAgenticCommerceConfig::CLIENT_REGISTRATION_TYPE_CLIENT_ID_METADATA_DOCUMENT,
    ];

    public function __construct(
        protected AgenticCommerceRepositoryInterface $agenticCommerceRepository,
        protected AgenticCommerceEntityManagerInterface $agenticCommerceEntityManager,
        protected AgenticCommerceConfig $agenticCommerceConfig,
        protected LoggerInterface $logger,
        protected HousekeepingBatchWalkerInterface $housekeepingBatchWalker
    ) {
    }

    public function clean(): int
    {
        $createdBefore = new DateTime(sprintf('-%d days', $this->agenticCommerceConfig->getUnusedClientRetentionDays()));

        $readSelfRegisteredClientIdsBatch = fn (int $idAgenticCommerceClientAfter, int $limit): array => $this->agenticCommerceRepository->getAgenticCommerceClientIdsCreatedBefore(
            static::SELF_REGISTERED_REGISTRATION_TYPES,
            $createdBefore,
            $idAgenticCommerceClientAfter,
            $limit,
        );
        $deleteUnusedClientBatchClosure = $this->deleteUnusedClients(...);

        return $this->housekeepingBatchWalker->walk($readSelfRegisteredClientIdsBatch, $deleteUnusedClientBatchClosure);
    }

    /**
     * @param list<int> $agenticCommerceClientIds
     */
    protected function deleteUnusedClients(array $agenticCommerceClientIds): int
    {
        $unusedAgenticCommerceClientIds = array_diff(
            $agenticCommerceClientIds,
            $this->agenticCommerceRepository->getAgenticCommerceClientIdsWithConsent($agenticCommerceClientIds),
        );
        $deletedClientCount = 0;

        foreach ($unusedAgenticCommerceClientIds as $idUnusedAgenticCommerceClient) {
            $deletedClientCount += (int)$this->deleteClient($idUnusedAgenticCommerceClient);
        }

        return $deletedClientCount;
    }

    protected function deleteClient(int $idAgenticCommerceClient): bool
    {
        try {
            return (bool)$this->getTransactionHandler()->handleTransaction(function () use ($idAgenticCommerceClient): bool {
                return $this->deleteLockedClientWithoutConsent($idAgenticCommerceClient);
            });
        } catch (PropelException $propelException) {
            $this->logger->error(static::LOG_MESSAGE_DELETE_FAILED, [
                'exception' => $propelException,
                'idAgenticCommerceClient' => $idAgenticCommerceClient,
            ]);

            return false;
        }
    }

    protected function deleteLockedClientWithoutConsent(int $idAgenticCommerceClient): bool
    {
        $oauthClientIdentifier = $this->agenticCommerceRepository->lockAgenticCommerceClientById($idAgenticCommerceClient);

        if ($oauthClientIdentifier === null || $this->agenticCommerceRepository->getAgenticCommerceClientIdsWithConsent([$idAgenticCommerceClient]) !== []) {
            return false;
        }

        $this->agenticCommerceEntityManager->deleteAgenticCommerceClient($idAgenticCommerceClient);
        $this->agenticCommerceEntityManager->deleteOauthClientByIdentifier($oauthClientIdentifier);

        return true;
    }
}
