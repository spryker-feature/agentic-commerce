<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeature\Zed\AgenticCommerce\Business\Token\League;

use DateTimeImmutable;
use Lcobucci\JWT\Configuration;
use Lcobucci\JWT\Signer\Key\InMemory;
use Lcobucci\JWT\Signer\Rsa\Sha256;
use League\OAuth2\Server\CryptKey;
use League\OAuth2\Server\CryptKeyInterface;
use League\OAuth2\Server\Entities\AccessTokenEntityInterface;
use League\OAuth2\Server\Entities\ScopeEntityInterface;
use League\OAuth2\Server\Entities\Traits\EntityTrait;
use League\OAuth2\Server\Entities\Traits\TokenEntityTrait;
use SprykerFeature\Shared\AgenticCommerce\AgenticCommerceConfig;

class AgenticCommerceAccessTokenEntity implements AccessTokenEntityInterface
{
    use EntityTrait;
    use TokenEntityTrait;

    protected const string UNUSED_VERIFICATION_KEY = 'empty';

    protected CryptKey|CryptKeyInterface $privateKey;

    protected string $issuer = '';

    protected string $audience = '';

    protected string $storeName = '';

    protected string $consentUuid = '';

    /**
     * @var list<array<string, mixed>>
     */
    protected array $authorizationDetails = [];

    protected ?DateTimeImmutable $issuedAt = null;

    public function setPrivateKey(CryptKey|CryptKeyInterface $privateKey): void
    {
        $this->privateKey = $privateKey;
    }

    public function setIssuer(string $issuer): void
    {
        $this->issuer = $issuer;
    }

    public function setAudience(string $audience): void
    {
        $this->audience = $audience;
    }

    public function getAudience(): string
    {
        return $this->audience;
    }

    public function setStoreName(string $storeName): void
    {
        $this->storeName = $storeName;
    }

    public function setConsentUuid(string $consentUuid): void
    {
        $this->consentUuid = $consentUuid;
    }

    /**
     * @param list<array<string, mixed>> $authorizationDetails
     */
    public function setAuthorizationDetails(array $authorizationDetails): void
    {
        $this->authorizationDetails = $authorizationDetails;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function getAuthorizationDetails(): array
    {
        return $this->authorizationDetails;
    }

    public function setIssuedAt(DateTimeImmutable $issuedAt): void
    {
        $this->issuedAt = $issuedAt;
    }

    public function __toString(): string
    {
        return $this->toString();
    }

    public function toString(): string
    {
        /** @var non-empty-string $privateKeyContents */
        $privateKeyContents = $this->privateKey->getKeyContents();
        /** @var non-empty-string $unusedVerificationKey */
        $unusedVerificationKey = static::UNUSED_VERIFICATION_KEY;
        /** @var non-empty-string $issuer */
        $issuer = $this->issuer;
        /** @var non-empty-string $audience */
        $audience = $this->audience;
        /** @var non-empty-string $subject */
        $subject = (string)$this->getUserIdentifier();

        $configuration = Configuration::forAsymmetricSigner(
            new Sha256(),
            InMemory::plainText($privateKeyContents, (string)$this->privateKey->getPassPhrase()),
            InMemory::plainText($unusedVerificationKey, $unusedVerificationKey),
        );
        $issuedAt = $this->issuedAt ?? new DateTimeImmutable();

        $tokenBuilder = $configuration->builder()
            ->issuedBy($issuer)
            ->permittedFor($audience)
            ->identifiedBy($this->getIdentifier())
            ->issuedAt($issuedAt)
            ->canOnlyBeUsedAfter($issuedAt)
            ->expiresAt($this->getExpiryDateTime())
            ->relatedTo($subject)
            ->withClaim(AgenticCommerceConfig::CLAIM_CLIENT_ID, $this->getClient()->getIdentifier())
            ->withClaim(AgenticCommerceConfig::CLAIM_SCOPES, $this->getScopeIdentifiers())
            ->withClaim(AgenticCommerceConfig::CLAIM_STORE, $this->storeName)
            ->withClaim(AgenticCommerceConfig::CLAIM_CONSENT_UUID, $this->consentUuid);

        if ($this->authorizationDetails !== []) {
            $tokenBuilder = $tokenBuilder->withClaim(AgenticCommerceConfig::CLAIM_AUTHORIZATION_DETAILS, $this->authorizationDetails);
        }

        return $tokenBuilder
            ->getToken($configuration->signer(), $configuration->signingKey())
            ->toString();
    }

    /**
     * @return list<string>
     */
    protected function getScopeIdentifiers(): array
    {
        return array_values(array_map(
            static fn (ScopeEntityInterface $scopeEntity): string => $scopeEntity->getIdentifier(),
            $this->getScopes(),
        ));
    }
}
