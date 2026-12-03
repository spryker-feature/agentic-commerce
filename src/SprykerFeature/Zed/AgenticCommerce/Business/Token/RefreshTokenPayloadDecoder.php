<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeature\Zed\AgenticCommerce\Business\Token;

use League\OAuth2\Server\CryptTrait;
use LogicException;
use SprykerFeature\Service\AgenticCommerce\AgenticCommerceServiceInterface;
use SprykerFeature\Shared\AgenticCommerce\AgenticCommerceConfig as SharedAgenticCommerceConfig;
use SprykerFeature\Zed\AgenticCommerce\AgenticCommerceConfig;
use SprykerFeature\Zed\AgenticCommerce\Business\Exception\InvalidRefreshTokenException;

class RefreshTokenPayloadDecoder implements RefreshTokenPayloadDecoderInterface
{
    use CryptTrait;

    protected const string PAYLOAD_KEY_CLIENT_ID = 'client_id';

    protected const string PAYLOAD_KEY_REFRESH_TOKEN_ID = 'refresh_token_id';

    protected const string PAYLOAD_KEY_EXPIRE_TIME = 'expire_time';

    protected const string ERROR_UNDECRYPTABLE = 'Cannot decrypt the refresh token';

    protected const string ERROR_MALFORMED = 'Refresh token malformed';

    protected const string ERROR_CLIENT_MISMATCH = 'Token is not linked to client';

    protected const string ERROR_EXPIRED = 'Token has expired';

    protected const string ERROR_RESOURCE_NOT_DECLARED = 'The resource of the refresh token is no longer a protected resource of this server.';

    public function __construct(
        protected AgenticCommerceConfig $agenticCommerceConfig,
        protected AgenticCommerceServiceInterface $agenticCommerceService
    ) {
        $this->encryptionKey = $agenticCommerceConfig->getRefreshTokenEncryptionKey();
    }

    public function decodeRefreshTokenIdentifier(string $encryptedRefreshToken, string $clientIdentifier): string
    {
        $refreshTokenPayload = $this->decryptRefreshTokenPayload($encryptedRefreshToken);

        if (!is_array($refreshTokenPayload) || !is_string($refreshTokenPayload[static::PAYLOAD_KEY_REFRESH_TOKEN_ID] ?? null) || !isset($refreshTokenPayload[static::PAYLOAD_KEY_EXPIRE_TIME])) {
            throw new InvalidRefreshTokenException(static::ERROR_MALFORMED);
        }

        if (($refreshTokenPayload[static::PAYLOAD_KEY_CLIENT_ID] ?? null) !== $clientIdentifier) {
            throw new InvalidRefreshTokenException(static::ERROR_CLIENT_MISMATCH);
        }

        if ((int)$refreshTokenPayload[static::PAYLOAD_KEY_EXPIRE_TIME] < time()) {
            throw new InvalidRefreshTokenException(static::ERROR_EXPIRED);
        }

        return $refreshTokenPayload[static::PAYLOAD_KEY_REFRESH_TOKEN_ID];
    }

    public function decodeDeclaredRefreshTokenResource(string $encryptedRefreshToken): string
    {
        $refreshTokenPayload = $this->decryptRefreshTokenPayload($encryptedRefreshToken);

        $resource = is_array($refreshTokenPayload) ? ($refreshTokenPayload[SharedAgenticCommerceConfig::AUTHORIZATION_CODE_PAYLOAD_KEY_RESOURCE] ?? null) : null;

        if (!is_string($resource) || $resource === '') {
            throw new InvalidRefreshTokenException(static::ERROR_MALFORMED);
        }

        if ($this->agenticCommerceService->findProtectedResourceByResourceUri($resource) === null) {
            throw new InvalidRefreshTokenException(static::ERROR_RESOURCE_NOT_DECLARED);
        }

        return $resource;
    }

    /**
     * @throws \SprykerFeature\Zed\AgenticCommerce\Business\Exception\InvalidRefreshTokenException
     */
    protected function decryptRefreshTokenPayload(string $encryptedRefreshToken): mixed
    {
        try {
            return json_decode($this->decrypt($encryptedRefreshToken), true);
        } catch (LogicException $logicException) {
            throw new InvalidRefreshTokenException(static::ERROR_UNDECRYPTABLE, 0, $logicException);
        }
    }
}
