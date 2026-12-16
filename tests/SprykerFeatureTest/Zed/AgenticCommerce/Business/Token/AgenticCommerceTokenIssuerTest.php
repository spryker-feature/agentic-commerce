<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeatureTest\Zed\AgenticCommerce\Business\Token;

use Codeception\Test\Unit;
use DateTimeImmutable;
use Generated\Shared\Transfer\AgenticCommerceConsentTransfer;
use League\OAuth2\Server\CryptKey;
use League\OAuth2\Server\Entities\AccessTokenEntityInterface;
use League\OAuth2\Server\Entities\ScopeEntityInterface;
use League\OAuth2\Server\Exception\OAuthServerException;
use League\OAuth2\Server\ResponseTypes\ResponseTypeInterface;
use Spryker\Zed\Oauth\Business\Model\League\Entities\ClientEntity;
use SprykerFeature\Shared\AgenticCommerce\AgenticCommerceConfig as SharedAgenticCommerceConfig;
use SprykerFeature\Zed\AgenticCommerce\AgenticCommerceConfig;
use SprykerFeature\Zed\AgenticCommerce\Business\Authorization\AuthorizationDetailsBuilderInterface;
use SprykerFeature\Zed\AgenticCommerce\Business\Key\StorefrontKeySeparationValidatorInterface;
use SprykerFeature\Zed\AgenticCommerce\Business\Token\AgenticCommerceTokenIssuer;
use SprykerFeature\Zed\AgenticCommerce\Business\Token\League\AgenticCommerceRefreshTokenEntity;
use SprykerFeature\Zed\AgenticCommerce\Business\Token\RefreshTokenWriterInterface;
use SprykerFeature\Zed\AgenticCommerce\Business\Token\TokenConsentReader;

/**
 * Auto-generated group annotations
 *
 * @group SprykerFeatureTest
 * @group Zed
 * @group AgenticCommerce
 * @group Business
 * @group Token
 * @group AgenticCommerceTokenIssuerTest
 * Add your own group annotations below this line
 */
class AgenticCommerceTokenIssuerTest extends Unit
{
    protected const string CLIENT_IDENTIFIER = 'https://agent.example.com/client-metadata.json';

    protected const string USER_IDENTIFIER = 'customer-reference';

    protected const string CONSENT_UUID = 'consent-uuid';

    protected const string STORE_NAME = 'DE';

    protected const string ISSUER = 'http://glue-storefront.eu.spryker.local';

    protected const string AUDIENCE_RESOURCE = self::ISSUER . '/agentic-commerce';

    protected const string SCOPE = 'agentic-commerce:principal-read';

    protected const string CONSENT_LIFETIME = '+7 days';

    protected const int ACCESS_TOKEN_LIFETIME_IN_SECONDS = 300;

    protected const string REFRESH_TOKEN_ENCRYPTION_KEY = 'refresh-token-encryption-key-for-tests';

    protected const string REFRESH_TOKEN_IDENTIFIER = 'consent-uuid.refresh-token-random-part';

    protected const string ERROR_TYPE_INVALID_GRANT = 'invalid_grant';

    public function testIssueTokensWithEmptyUserIdentifierThrowsInvalidGrantException(): void
    {
        // Arrange
        $refreshTokenWriterMock = $this->createMock(RefreshTokenWriterInterface::class);
        $refreshTokenWriterMock->expects($this->never())->method('createRefreshToken');
        $agenticCommerceTokenIssuer = $this->createAgenticCommerceTokenIssuer($refreshTokenWriterMock);

        // Act
        try {
            $agenticCommerceTokenIssuer->issueTokens($this->createConsentTransfer(), $this->createClientEntity(), '', [static::SCOPE], static::AUDIENCE_RESOURCE, null);
        } catch (OAuthServerException $oauthServerException) {
            // Assert
            $this->assertSame(static::ERROR_TYPE_INVALID_GRANT, $oauthServerException->getErrorType());
            $this->assertSame(TokenConsentReader::ERROR_CONSENT_NOT_USABLE, $oauthServerException->getHint());

            return;
        }

        $this->fail('An empty user identifier was accepted.');
    }

    public function testIssueTokensSkipsEmptyScopeIdentifiers(): void
    {
        // Arrange
        $issuedScopeIdentifiers = [];
        $refreshTokenWriterMock = $this->createMock(RefreshTokenWriterInterface::class);
        $refreshTokenWriterMock->method('createRefreshToken')->willReturnCallback(
            function (string $consentUuid, DateTimeImmutable $expiryDateTime, AccessTokenEntityInterface $accessTokenEntity) use (&$issuedScopeIdentifiers): AgenticCommerceRefreshTokenEntity {
                $issuedScopeIdentifiers = array_map(
                    static fn (ScopeEntityInterface $scopeEntity): string => $scopeEntity->getIdentifier(),
                    $accessTokenEntity->getScopes(),
                );

                return $this->createRefreshTokenEntity();
            },
        );
        $refreshTokenWriterMock->method('persistRotatedRefreshToken')->willReturn(true);
        $agenticCommerceTokenIssuer = $this->createAgenticCommerceTokenIssuer($refreshTokenWriterMock);

        // Act
        $agenticCommerceTokenIssuer->issueTokens($this->createConsentTransfer(), $this->createClientEntity(), static::USER_IDENTIFIER, ['', static::SCOPE, ''], static::AUDIENCE_RESOURCE, null);

        // Assert
        $this->assertSame([static::SCOPE], array_values($issuedScopeIdentifiers));
    }

    protected function createAgenticCommerceTokenIssuer(RefreshTokenWriterInterface $refreshTokenWriter): AgenticCommerceTokenIssuer
    {
        $agenticCommerceConfigMock = $this->createMock(AgenticCommerceConfig::class);
        $agenticCommerceConfigMock->method('getAccessTokenLifetimeInSeconds')->willReturn(static::ACCESS_TOKEN_LIFETIME_IN_SECONDS);
        $agenticCommerceConfigMock->method('getIdentityScopes')->willReturn([]);
        $agenticCommerceConfigMock->method('getIssuer')->willReturn(static::ISSUER);
        $agenticCommerceConfigMock->method('getRefreshTokenEncryptionKey')->willReturn(static::REFRESH_TOKEN_ENCRYPTION_KEY);

        $authorizationDetailsBuilderMock = $this->createMock(AuthorizationDetailsBuilderInterface::class);
        $authorizationDetailsBuilderMock->method('buildAuthorizationDetails')->willReturn([]);

        return new AgenticCommerceTokenIssuer(
            $this->createMock(StorefrontKeySeparationValidatorInterface::class),
            $this->createMock(CryptKey::class),
            $refreshTokenWriter,
            $authorizationDetailsBuilderMock,
            $agenticCommerceConfigMock,
            $this->createMock(ResponseTypeInterface::class),
        );
    }

    protected function createConsentTransfer(): AgenticCommerceConsentTransfer
    {
        return (new AgenticCommerceConsentTransfer())
            ->setUuid(static::CONSENT_UUID)
            ->setPrincipalType(SharedAgenticCommerceConfig::PRINCIPAL_TYPE_CUSTOMER)
            ->setStoreName(static::STORE_NAME)
            ->setExpiresAt((new DateTimeImmutable(static::CONSENT_LIFETIME))->format(DATE_ATOM));
    }

    protected function createClientEntity(): ClientEntity
    {
        $clientEntity = new ClientEntity();
        $clientEntity->setIdentifier(static::CLIENT_IDENTIFIER);

        return $clientEntity;
    }

    protected function createRefreshTokenEntity(): AgenticCommerceRefreshTokenEntity
    {
        $agenticCommerceRefreshTokenEntity = new AgenticCommerceRefreshTokenEntity();
        $agenticCommerceRefreshTokenEntity->setIdentifier(static::REFRESH_TOKEN_IDENTIFIER);
        $agenticCommerceRefreshTokenEntity->setExpiryDateTime(new DateTimeImmutable(static::CONSENT_LIFETIME));

        return $agenticCommerceRefreshTokenEntity;
    }
}
