<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeature\Zed\AgenticCommerce\Business\Token;

use Generated\Shared\Transfer\AgenticCommerceConsentTransfer;
use League\OAuth2\Server\CryptKey;
use League\OAuth2\Server\CryptKeyInterface;
use League\OAuth2\Server\Exception\OAuthServerException;
use League\OAuth2\Server\Grant\AbstractGrant;
use League\OAuth2\Server\Repositories\AccessTokenRepositoryInterface;
use Spryker\Zed\Oauth\Business\Model\League\Grant\GrantTypeInterface;

abstract class AbstractAgenticCommerceGrantType extends AbstractGrant implements GrantTypeInterface
{
    public function __construct(
        protected AgenticCommerceTokenIssuerInterface $agenticCommerceTokenIssuer,
        protected TokenConsentReaderInterface $tokenConsentReader,
        protected TokenConsentRevokerInterface $tokenConsentRevoker
    ) {
    }

    public function setAccessTokenRepository(AccessTokenRepositoryInterface $accessTokenRepository): void
    {
    }

    public function setPrivateKey(CryptKey|CryptKeyInterface $privateKey): void
    {
    }

    /**
     * @throws \League\OAuth2\Server\Exception\OAuthServerException
     */
    protected function resolveUserIdentifier(AgenticCommerceConsentTransfer $agenticCommerceConsentTransfer): string
    {
        $userIdentifier = $this->tokenConsentReader->findPrincipalIdentifier($agenticCommerceConsentTransfer);

        if ($userIdentifier === null) {
            $this->tokenConsentRevoker->revokeConsentOfInactivePrincipal($agenticCommerceConsentTransfer);

            throw OAuthServerException::invalidGrant(TokenConsentReader::ERROR_CONSENT_NOT_USABLE);
        }

        return $userIdentifier;
    }
}
