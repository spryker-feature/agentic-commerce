<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeature\Zed\AgenticCommerce\Business\Token;

use Generated\Shared\Transfer\AgenticCommerceConsentRevocationRequestTransfer;
use Generated\Shared\Transfer\AgenticCommerceRefreshTokenRevocationRequestTransfer;
use Generated\Shared\Transfer\AgenticCommerceRefreshTokenRevocationResponseTransfer;
use Generated\Shared\Transfer\AgenticCommerceRequestClientDataTransfer;
use Psr\Log\LoggerInterface;
use SprykerFeature\Shared\AgenticCommerce\AgenticCommerceConfig;
use SprykerFeature\Zed\AgenticCommerce\Business\Consent\ConsentRevokerInterface;
use SprykerFeature\Zed\AgenticCommerce\Business\Exception\InvalidRefreshTokenException;
use SprykerFeature\Zed\AgenticCommerce\Persistence\AgenticCommerceRepositoryInterface;

class RefreshTokenRevoker implements RefreshTokenRevokerInterface
{
    protected const string LOG_MESSAGE_TOKEN_NOT_DECODABLE = 'Refresh token revocation ignored: the token cannot be decoded for this client.';

    protected const string LOG_MESSAGE_CONSENT_UNKNOWN = 'Refresh token revocation ignored: the consent of the token is unknown.';

    protected const string LOG_MESSAGE_CONSENT_OF_ANOTHER_CLIENT = 'Refresh token revocation ignored: the consent of the token belongs to another client.';

    protected const string LOG_MESSAGE_CONSENT_NOT_ACTIVE = 'Refresh token revocation ignored: the consent of the token is no longer active.';

    protected const string LOG_MESSAGE_TOKEN_ROTATED = 'Refresh token revocation ignored: the consent no longer holds this token.';

    protected const string LOG_CONTEXT_CLIENT_ID = 'client_id';

    protected const string LOG_CONTEXT_CONSENT_UUID = 'consent_uuid';

    protected const string LOG_CONTEXT_STATUS = 'status';

    protected const string LOG_CONTEXT_REASON = 'reason';

    public function __construct(
        protected RefreshTokenPayloadDecoderInterface $refreshTokenPayloadDecoder,
        protected RefreshTokenIdentifierParserInterface $refreshTokenIdentifierParser,
        protected AgenticCommerceRepositoryInterface $agenticCommerceRepository,
        protected ConsentRevokerInterface $consentRevoker,
        protected LoggerInterface $logger
    ) {
    }

    public function revokeAgenticCommerceRefreshToken(
        AgenticCommerceRefreshTokenRevocationRequestTransfer $agenticCommerceRefreshTokenRevocationRequestTransfer
    ): AgenticCommerceRefreshTokenRevocationResponseTransfer {
        $this->revokeConsentHoldingRefreshToken(
            (string)$agenticCommerceRefreshTokenRevocationRequestTransfer->getToken(),
            (string)$agenticCommerceRefreshTokenRevocationRequestTransfer->getClientIdentifier(),
            $agenticCommerceRefreshTokenRevocationRequestTransfer->getRequestClientData(),
        );

        return (new AgenticCommerceRefreshTokenRevocationResponseTransfer())->setIsSuccessful(true);
    }

    protected function revokeConsentHoldingRefreshToken(
        string $token,
        string $clientIdentifier,
        ?AgenticCommerceRequestClientDataTransfer $requestClientDataTransfer
    ): void {
        try {
            $refreshTokenIdentifier = $this->refreshTokenPayloadDecoder->decodeRefreshTokenIdentifier($token, $clientIdentifier);
        } catch (InvalidRefreshTokenException $invalidRefreshTokenException) {
            $this->logger->warning(static::LOG_MESSAGE_TOKEN_NOT_DECODABLE, [
                static::LOG_CONTEXT_CLIENT_ID => $clientIdentifier,
                static::LOG_CONTEXT_REASON => $invalidRefreshTokenException->getMessage(),
            ]);

            return;
        }

        $consentUuid = $this->refreshTokenIdentifierParser->extractConsentUuid($refreshTokenIdentifier);
        $agenticCommerceConsentTransfer = $consentUuid === null ? null : $this->agenticCommerceRepository->findAgenticCommerceConsentByUuid($consentUuid);

        if ($agenticCommerceConsentTransfer === null) {
            $this->logger->info(static::LOG_MESSAGE_CONSENT_UNKNOWN, [
                static::LOG_CONTEXT_CLIENT_ID => $clientIdentifier,
                static::LOG_CONTEXT_CONSENT_UUID => $consentUuid,
            ]);

            return;
        }

        $logContext = [
            static::LOG_CONTEXT_CLIENT_ID => $clientIdentifier,
            static::LOG_CONTEXT_CONSENT_UUID => $agenticCommerceConsentTransfer->getUuid(),
        ];

        if ($agenticCommerceConsentTransfer->getClientIdentifier() !== $clientIdentifier) {
            $this->logger->warning(static::LOG_MESSAGE_CONSENT_OF_ANOTHER_CLIENT, $logContext);

            return;
        }

        if ($agenticCommerceConsentTransfer->getStatus() !== AgenticCommerceConfig::CONSENT_STATUS_ACTIVE) {
            $this->logger->info(static::LOG_MESSAGE_CONSENT_NOT_ACTIVE, $logContext + [
                static::LOG_CONTEXT_STATUS => $agenticCommerceConsentTransfer->getStatus(),
            ]);

            return;
        }

        if ($agenticCommerceConsentTransfer->getRefreshTokenIdentifier() !== $refreshTokenIdentifier) {
            $this->logger->info(static::LOG_MESSAGE_TOKEN_ROTATED, $logContext);

            return;
        }

        $this->consentRevoker->revokeAgenticCommerceConsentsBySystem(
            (new AgenticCommerceConsentRevocationRequestTransfer())
                ->addConsentUuid($agenticCommerceConsentTransfer->getUuidOrFail())
                ->setRevokedBy(AgenticCommerceConfig::CONSENT_REVOKED_BY_CLIENT)
                ->setRequestClientData($requestClientDataTransfer),
        );
    }
}
