<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeature\Zed\AgenticCommerce\Business\Token;

use DateTimeImmutable;
use Generated\Shared\Transfer\AgenticCommerceConsentTransfer;
use League\OAuth2\Server\Entities\AccessTokenEntityInterface;
use League\OAuth2\Server\Entities\RefreshTokenEntityInterface;
use SprykerFeature\Zed\AgenticCommerce\Business\Token\League\AgenticCommerceRefreshTokenEntity;
use SprykerFeature\Zed\AgenticCommerce\Persistence\AgenticCommerceEntityManagerInterface;
use SprykerFeature\Zed\AgenticCommerce\Persistence\AgenticCommerceRepositoryInterface;

class RefreshTokenWriter implements RefreshTokenWriterInterface
{
    public function __construct(
        protected AgenticCommerceRepositoryInterface $agenticCommerceRepository,
        protected AgenticCommerceEntityManagerInterface $agenticCommerceEntityManager,
        protected RefreshTokenIdentifierGeneratorInterface $refreshTokenIdentifierGenerator,
        protected RefreshTokenIdentifierParserInterface $refreshTokenIdentifierParser
    ) {
    }

    public function createRefreshToken(
        string $consentUuid,
        DateTimeImmutable $expiryDateTime,
        AccessTokenEntityInterface $accessTokenEntity
    ): AgenticCommerceRefreshTokenEntity {
        /** @var non-empty-string $refreshTokenIdentifier */
        $refreshTokenIdentifier = $this->refreshTokenIdentifierGenerator->generate($consentUuid);

        $agenticCommerceRefreshTokenEntity = new AgenticCommerceRefreshTokenEntity();
        $agenticCommerceRefreshTokenEntity->setIdentifier($refreshTokenIdentifier);
        $agenticCommerceRefreshTokenEntity->setExpiryDateTime($expiryDateTime);
        $agenticCommerceRefreshTokenEntity->setAccessToken($accessTokenEntity);

        return $agenticCommerceRefreshTokenEntity;
    }

    public function persistRotatedRefreshToken(RefreshTokenEntityInterface $refreshTokenEntity, ?string $previousRefreshTokenIdentifier): bool
    {
        $agenticCommerceConsentTransfer = $this->findConsentByRefreshTokenIdentifier((string)$refreshTokenEntity->getIdentifier());

        return $agenticCommerceConsentTransfer !== null
            && $this->agenticCommerceEntityManager->updateAgenticCommerceConsentRefreshTokenIdentifier(
                $agenticCommerceConsentTransfer->getIdAgenticCommerceConsentOrFail(),
                $previousRefreshTokenIdentifier,
                (string)$refreshTokenEntity->getIdentifier(),
            );
    }

    protected function findConsentByRefreshTokenIdentifier(string $refreshTokenIdentifier): ?AgenticCommerceConsentTransfer
    {
        $consentUuid = $this->refreshTokenIdentifierParser->extractConsentUuid($refreshTokenIdentifier);

        if ($consentUuid === null) {
            return null;
        }

        return $this->agenticCommerceRepository->findAgenticCommerceConsentByUuid($consentUuid);
    }
}
