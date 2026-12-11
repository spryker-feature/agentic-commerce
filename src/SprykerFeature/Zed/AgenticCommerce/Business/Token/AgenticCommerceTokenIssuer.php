<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeature\Zed\AgenticCommerce\Business\Token;

use DateInterval;
use DateTimeImmutable;
use Generated\Shared\Transfer\AgenticCommerceConsentTransfer;
use League\OAuth2\Server\CryptKey;
use League\OAuth2\Server\Entities\ClientEntityInterface;
use League\OAuth2\Server\Exception\OAuthServerException;
use League\OAuth2\Server\ResponseTypes\ResponseTypeInterface;
use SprykerFeature\Zed\AgenticCommerce\AgenticCommerceConfig;
use SprykerFeature\Zed\AgenticCommerce\Business\Authorization\AuthorizationDetailsBuilderInterface;
use SprykerFeature\Zed\AgenticCommerce\Business\Key\StorefrontKeySeparationValidatorInterface;
use SprykerFeature\Zed\AgenticCommerce\Business\Token\League\AgenticCommerceAccessTokenEntity;
use SprykerFeature\Zed\AgenticCommerce\Business\Token\League\AgenticCommerceScopeEntity;

class AgenticCommerceTokenIssuer implements AgenticCommerceTokenIssuerInterface
{
    protected const string INTERVAL_SECONDS_FORMAT = 'PT%dS';

    /**
     * @var int<1, max>
     */
    protected const int ACCESS_TOKEN_IDENTIFIER_BYTES = 40;

    /**
     * @param list<\SprykerFeature\Zed\AgenticCommerce\Dependency\Plugin\AgenticCommerceTokenPreIssuePluginInterface> $agenticCommerceTokenPreIssuePlugins
     */
    public function __construct(
        protected StorefrontKeySeparationValidatorInterface $storefrontKeySeparationValidator,
        protected array $agenticCommerceTokenPreIssuePlugins,
        protected CryptKey $agenticCommercePrivateKey,
        protected RefreshTokenWriterInterface $refreshTokenWriter,
        protected AuthorizationDetailsBuilderInterface $authorizationDetailsBuilder,
        protected AgenticCommerceConfig $agenticCommerceConfig,
        protected ResponseTypeInterface $agenticCommerceBearerTokenResponse
    ) {
    }

    public function issueTokens(
        AgenticCommerceConsentTransfer $agenticCommerceConsentTransfer,
        ClientEntityInterface $clientEntity,
        string $userIdentifier,
        array $consentedScopes,
        string $audienceResource,
        ?string $previousRefreshTokenIdentifier
    ): ResponseTypeInterface {
        $this->storefrontKeySeparationValidator->assertRefreshTokenEncryptionKeyDiffersFromStorefront();
        $this->executeAgenticCommerceTokenPreIssuePlugins($agenticCommerceConsentTransfer);

        $accessTokenLifetime = new DateInterval(sprintf(static::INTERVAL_SECONDS_FORMAT, $this->agenticCommerceConfig->getAccessTokenLifetimeInSeconds()));
        $scopes = array_values(array_unique(array_merge(
            $this->agenticCommerceConfig->getIdentityScopes($agenticCommerceConsentTransfer->getPrincipalTypeOrFail()),
            $consentedScopes,
        )));

        $agenticCommerceAccessTokenEntity = new AgenticCommerceAccessTokenEntity();
        $agenticCommerceAccessTokenEntity->setClient($clientEntity);
        $agenticCommerceAccessTokenEntity->setUserIdentifier($userIdentifier);
        $agenticCommerceAccessTokenEntity->setIssuer($this->agenticCommerceConfig->getIssuer());

        foreach ($this->createScopeEntities($scopes) as $agenticCommerceScopeEntity) {
            $agenticCommerceAccessTokenEntity->addScope($agenticCommerceScopeEntity);
        }

        $agenticCommerceAccessTokenEntity->setExpiryDateTime((new DateTimeImmutable())->add($accessTokenLifetime));
        $agenticCommerceAccessTokenEntity->setPrivateKey($this->agenticCommercePrivateKey);
        $agenticCommerceAccessTokenEntity->setIdentifier(bin2hex(random_bytes(static::ACCESS_TOKEN_IDENTIFIER_BYTES)));

        $agenticCommerceAccessTokenEntity->setAudience($audienceResource);
        $agenticCommerceAccessTokenEntity->setIssuedAt($agenticCommerceAccessTokenEntity->getExpiryDateTime()->sub($accessTokenLifetime));
        $agenticCommerceAccessTokenEntity->setStoreName($agenticCommerceConsentTransfer->getStoreNameOrFail());
        $agenticCommerceAccessTokenEntity->setConsentUuid($agenticCommerceConsentTransfer->getUuidOrFail());
        $agenticCommerceAccessTokenEntity->setAuthorizationDetails($this->authorizationDetailsBuilder->buildAuthorizationDetails($agenticCommerceConsentTransfer->getUuidOrFail()));

        $agenticCommerceRefreshTokenEntity = $this->refreshTokenWriter->createRefreshToken(
            $agenticCommerceConsentTransfer->getUuidOrFail(),
            new DateTimeImmutable($agenticCommerceConsentTransfer->getExpiresAtOrFail()),
            $agenticCommerceAccessTokenEntity,
        );
        if (!$this->refreshTokenWriter->persistRotatedRefreshToken($agenticCommerceRefreshTokenEntity, $previousRefreshTokenIdentifier)) {
            throw OAuthServerException::invalidGrant(TokenConsentReader::ERROR_CONSENT_NOT_USABLE);
        }

        $agenticCommerceBearerTokenResponse = clone $this->agenticCommerceBearerTokenResponse;
        $agenticCommerceBearerTokenResponse->setEncryptionKey($this->agenticCommerceConfig->getRefreshTokenEncryptionKey());
        $agenticCommerceBearerTokenResponse->setAccessToken($agenticCommerceAccessTokenEntity);
        $agenticCommerceBearerTokenResponse->setRefreshToken($agenticCommerceRefreshTokenEntity);

        return $agenticCommerceBearerTokenResponse;
    }

    protected function executeAgenticCommerceTokenPreIssuePlugins(AgenticCommerceConsentTransfer $agenticCommerceConsentTransfer): void
    {
        foreach ($this->agenticCommerceTokenPreIssuePlugins as $agenticCommerceTokenPreIssuePlugin) {
            $agenticCommerceTokenPreIssuePlugin->preIssue($agenticCommerceConsentTransfer);
        }
    }

    /**
     * @param list<string> $scopeIdentifiers
     *
     * @return list<\SprykerFeature\Zed\AgenticCommerce\Business\Token\League\AgenticCommerceScopeEntity>
     */
    protected function createScopeEntities(array $scopeIdentifiers): array
    {
        $scopeEntities = [];

        foreach ($scopeIdentifiers as $scopeIdentifier) {
            $scopeEntity = new AgenticCommerceScopeEntity();
            $scopeEntity->setIdentifier($scopeIdentifier);
            $scopeEntities[] = $scopeEntity;
        }

        return $scopeEntities;
    }
}
