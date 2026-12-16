<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeature\Zed\AgenticCommerce\Business\Token;

use DateInterval;
use League\OAuth2\Server\Exception\OAuthServerException;
use League\OAuth2\Server\ResponseTypes\ResponseTypeInterface;
use Psr\Http\Message\ServerRequestInterface;
use SprykerFeature\Shared\AgenticCommerce\AgenticCommerceConfig as SharedAgenticCommerceConfig;
use SprykerFeature\Zed\AgenticCommerce\AgenticCommerceConfig;
use SprykerFeature\Zed\AgenticCommerce\Business\Exception\InvalidRefreshTokenException;

class AgenticCommerceRefreshTokenGrantType extends AbstractAgenticCommerceGrantType
{
    protected const string REQUEST_PARAMETER_REFRESH_TOKEN = 'refresh_token';

    protected const string REQUEST_PARAMETER_SCOPE = 'scope';

    public function __construct(
        AgenticCommerceTokenIssuerInterface $agenticCommerceTokenIssuer,
        TokenConsentReaderInterface $tokenConsentReader,
        TokenConsentRevokerInterface $tokenConsentRevoker,
        protected AgenticCommerceConfig $agenticCommerceConfig,
        protected RefreshTokenPayloadDecoderInterface $refreshTokenPayloadDecoder,
        protected RefreshTokenScopeResolverInterface $refreshTokenScopeResolver
    ) {
        parent::__construct(
            $agenticCommerceTokenIssuer,
            $tokenConsentReader,
            $tokenConsentRevoker,
        );
    }

    /**
     * @param \Defuse\Crypto\Key|string|null $key
     */
    public function setEncryptionKey($key = null): void
    {
        parent::setEncryptionKey($this->agenticCommerceConfig->getRefreshTokenEncryptionKey());
    }

    public function getIdentifier(): string
    {
        return SharedAgenticCommerceConfig::GRANT_TYPE_REFRESH_TOKEN;
    }

    public function respondToAccessTokenRequest(
        ServerRequestInterface $request,
        ResponseTypeInterface $responseType,
        DateInterval $accessTokenTTL
    ): ResponseTypeInterface {
        $clientEntity = $this->validateClient($request);
        $refreshTokenIdentifier = $this->validateOldRefreshToken($request, $clientEntity->getIdentifier());

        $agenticCommerceConsentTransfer = $this->tokenConsentReader->getUsableConsentByRefreshTokenIdentifier(
            $refreshTokenIdentifier,
            $clientEntity->getIdentifier(),
        );

        if ($this->tokenConsentReader->findCurrentRefreshTokenIdentifier($agenticCommerceConsentTransfer) !== $refreshTokenIdentifier) {
            $this->tokenConsentRevoker->revokeConsentOnRefreshTokenReuse($agenticCommerceConsentTransfer);

            throw OAuthServerException::invalidGrant(TokenConsentReader::ERROR_REFRESH_TOKEN_REVOKED);
        }

        $userIdentifier = $this->resolveUserIdentifier($agenticCommerceConsentTransfer);

        return $this->agenticCommerceTokenIssuer->issueTokens(
            $agenticCommerceConsentTransfer,
            $clientEntity,
            $userIdentifier,
            $this->refreshTokenScopeResolver->resolveTokenScopes($this->getRequestedScopes($request), $agenticCommerceConsentTransfer),
            $this->getDeclaredRefreshTokenResource($request),
            $refreshTokenIdentifier,
        );
    }

    /**
     * @throws \League\OAuth2\Server\Exception\OAuthServerException
     */
    protected function getDeclaredRefreshTokenResource(ServerRequestInterface $request): string
    {
        try {
            return $this->refreshTokenPayloadDecoder->decodeDeclaredRefreshTokenResource((string)$this->getRequestParameter(static::REQUEST_PARAMETER_REFRESH_TOKEN, $request));
        } catch (InvalidRefreshTokenException $invalidRefreshTokenException) {
            throw OAuthServerException::invalidGrant($invalidRefreshTokenException->getMessage());
        }
    }

    /**
     * @throws \League\OAuth2\Server\Exception\OAuthServerException
     */
    protected function validateOldRefreshToken(ServerRequestInterface $request, string $clientIdentifier): string
    {
        $encryptedRefreshToken = $this->getRequestParameter(static::REQUEST_PARAMETER_REFRESH_TOKEN, $request);

        /** @phpstan-ignore identical.alwaysFalse */
        if (!is_string($encryptedRefreshToken) || $encryptedRefreshToken === '') {
            throw OAuthServerException::invalidRequest(static::REQUEST_PARAMETER_REFRESH_TOKEN);
        }

        try {
            return $this->refreshTokenPayloadDecoder->decodeRefreshTokenIdentifier($encryptedRefreshToken, $clientIdentifier);
        } catch (InvalidRefreshTokenException $invalidRefreshTokenException) {
            throw OAuthServerException::invalidGrant($invalidRefreshTokenException->getMessage());
        }
    }

    /**
     * @return list<string>
     */
    protected function getRequestedScopes(ServerRequestInterface $request): array
    {
        $requestedScope = $this->getRequestParameter(static::REQUEST_PARAMETER_SCOPE, $request);

        if (!is_string($requestedScope) || trim($requestedScope) === '') {
            return [];
        }

        /** @var non-empty-string $scopeDelimiter */
        $scopeDelimiter = SharedAgenticCommerceConfig::SCOPE_DELIMITER;

        return array_values(array_unique(array_filter(explode($scopeDelimiter, trim($requestedScope)))));
    }
}
