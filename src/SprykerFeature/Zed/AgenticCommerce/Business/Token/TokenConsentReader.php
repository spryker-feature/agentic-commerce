<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeature\Zed\AgenticCommerce\Business\Token;

use Generated\Shared\Transfer\AgenticCommerceConsentTransfer;
use League\OAuth2\Server\Exception\OAuthServerException;
use SprykerFeature\Shared\AgenticCommerce\AgenticCommerceConfig as SharedAgenticCommerceConfig;
use SprykerFeature\Zed\AgenticCommerce\Business\Consent\PrincipalResolverInterface;
use SprykerFeature\Zed\AgenticCommerce\Persistence\AgenticCommerceRepositoryInterface;

class TokenConsentReader implements TokenConsentReaderInterface
{
    public const string ERROR_CONSENT_NOT_USABLE = 'The consent behind this request is revoked, expired or unknown.';

    public const string ERROR_REFRESH_TOKEN_REVOKED = 'Token has been revoked';

    public function __construct(
        protected AgenticCommerceRepositoryInterface $agenticCommerceRepository,
        protected PrincipalResolverInterface $principalResolver,
        protected RefreshTokenIdentifierParserInterface $refreshTokenIdentifierParser
    ) {
    }

    public function getUsableConsentByUuid(string $consentUuid, string $clientIdentifier): AgenticCommerceConsentTransfer
    {
        $agenticCommerceConsentTransfer = $this->agenticCommerceRepository->findAgenticCommerceConsentByUuid($consentUuid);

        if ($agenticCommerceConsentTransfer === null || !$this->isActiveConsentOfClient($agenticCommerceConsentTransfer, $clientIdentifier)) {
            throw OAuthServerException::invalidGrant(static::ERROR_CONSENT_NOT_USABLE);
        }

        $this->assertPrincipalResolvable($agenticCommerceConsentTransfer);

        return $agenticCommerceConsentTransfer;
    }

    public function getUsableConsentByRefreshTokenIdentifier(string $refreshTokenIdentifier, string $clientIdentifier): AgenticCommerceConsentTransfer
    {
        $agenticCommerceConsentTransfer = $this->findConsentByRefreshTokenIdentifier($refreshTokenIdentifier);

        if ($agenticCommerceConsentTransfer === null || !$this->isActiveConsentOfClient($agenticCommerceConsentTransfer, $clientIdentifier)) {
            throw OAuthServerException::invalidGrant(static::ERROR_REFRESH_TOKEN_REVOKED);
        }

        $this->assertPrincipalResolvable($agenticCommerceConsentTransfer);

        return $agenticCommerceConsentTransfer;
    }

    public function findConsentByRefreshTokenIdentifier(string $refreshTokenIdentifier): ?AgenticCommerceConsentTransfer
    {
        $consentUuid = $this->refreshTokenIdentifierParser->extractConsentUuid($refreshTokenIdentifier);

        return $consentUuid === null ? null : $this->agenticCommerceRepository->findAgenticCommerceConsentByUuid($consentUuid);
    }

    public function findCurrentRefreshTokenIdentifier(AgenticCommerceConsentTransfer $agenticCommerceConsentTransfer): ?string
    {
        return $this->agenticCommerceRepository->findAgenticCommerceConsentRefreshTokenIdentifier($agenticCommerceConsentTransfer->getIdAgenticCommerceConsentOrFail());
    }

    public function findPrincipalIdentifier(AgenticCommerceConsentTransfer $agenticCommerceConsentTransfer): ?string
    {
        return $this->principalResolver->buildPrincipalIdentifier($agenticCommerceConsentTransfer->getPrincipalOrFail());
    }

    /**
     * @throws \League\OAuth2\Server\Exception\OAuthServerException
     */
    protected function assertPrincipalResolvable(AgenticCommerceConsentTransfer $agenticCommerceConsentTransfer): void
    {
        if (!$this->principalResolver->hasPrincipalResolver($agenticCommerceConsentTransfer->getPrincipalOrFail())) {
            throw OAuthServerException::invalidGrant(static::ERROR_CONSENT_NOT_USABLE);
        }
    }

    protected function isActiveConsentOfClient(AgenticCommerceConsentTransfer $agenticCommerceConsentTransfer, string $clientIdentifier): bool
    {
        return $agenticCommerceConsentTransfer->getStatus() === SharedAgenticCommerceConfig::CONSENT_STATUS_ACTIVE
            && $agenticCommerceConsentTransfer->getClientIdentifier() === $clientIdentifier;
    }
}
