<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeatureTest\Zed\AgenticCommerce\Business\Facade;

use Closure;
use Codeception\Test\Unit;
use Generated\Shared\Transfer\AgenticCommerceRefreshTokenRevocationRequestTransfer;
use Generated\Shared\Transfer\AgenticCommerceRefreshTokenRevocationResponseTransfer;
use Generated\Shared\Transfer\AgenticCommerceRequestClientDataTransfer;
use League\OAuth2\Server\CryptTrait;
use Orm\Zed\AgenticCommerce\Persistence\SpyAgenticCommerceConsentQuery;
use SprykerFeature\Shared\AgenticCommerce\AgenticCommerceConfig;
use SprykerFeature\Shared\AgenticCommerce\AgenticCommerceConstants;
use SprykerFeatureTest\Zed\AgenticCommerce\AgenticCommerceBusinessTester;

/**
 * Auto-generated group annotations
 *
 * @group SprykerFeatureTest
 * @group Zed
 * @group AgenticCommerce
 * @group Business
 * @group Facade
 * @group RevokeAgenticCommerceRefreshTokenTest
 * Add your own group annotations below this line
 */
class RevokeAgenticCommerceRefreshTokenTest extends Unit
{
    protected const string REFRESH_TOKEN_ENCRYPTION_KEY = 'refresh-token-encryption-key-for-tests';

    protected const string PAYLOAD_KEY_CLIENT_ID = 'client_id';

    protected const string PAYLOAD_KEY_REFRESH_TOKEN_ID = 'refresh_token_id';

    protected const string PAYLOAD_KEY_EXPIRE_TIME = 'expire_time';

    protected const int REFRESH_TOKEN_LIFETIME_IN_SECONDS = 3600;

    protected const string RANDOM_PART = 'random-part';

    protected const string ROTATED_RANDOM_PART = 'rotated-random-part';

    protected const string GARBAGE_TOKEN = 'not-a-token';

    protected const string OTHER_CLIENT_IDENTIFIER = 'some-other-client';

    protected const string UNKNOWN_CONSENT_REFRESH_TOKEN_IDENTIFIER = '00000000-0000-0000-0000-000000000000.random-part';

    protected const string REFRESH_TOKEN_IDENTIFIER_WITHOUT_CONSENT_UUID = 'random-part';

    protected const string IP_ADDRESS = '203.0.113.7';

    protected const string USER_AGENT = 'Agent/1.0';

    protected AgenticCommerceBusinessTester $tester;

    protected function _before(): void
    {
        parent::_before();

        $this->tester->setConfig(AgenticCommerceConstants::REFRESH_TOKEN_ENCRYPTION_KEY, static::REFRESH_TOKEN_ENCRYPTION_KEY);
    }

    public function testGivenTheCurrentRefreshTokenOfAConsentWhenRevokedByItsClientThenTheConsentIsRevokedAsClient(): void
    {
        // Arrange
        [$consentTransfer, $refreshToken] = $this->haveConsentWithRefreshToken();

        // Act
        $responseTransfer = $this->revoke($refreshToken, $consentTransfer->getClientIdentifierOrFail());

        // Assert
        $this->assertTrue($responseTransfer->getIsSuccessful());
        $storedConsentTransfer = $this->tester->findConsentByUuid($consentTransfer->getUuidOrFail());
        $this->assertSame(AgenticCommerceConfig::CONSENT_STATUS_REVOKED, $storedConsentTransfer->getStatus());
        $this->assertSame(AgenticCommerceConfig::CONSENT_REVOKED_BY_CLIENT, $storedConsentTransfer->getRevokedBy());
        $this->assertSame(AgenticCommerceConfig::CONSENT_EVENT_REVOKED, $this->tester->getLastConsentEvent($consentTransfer->getUuidOrFail())->getEventOrFail());
    }

    /**
     * @dataProvider unrevocableTokenDataProvider
     */
    public function testGivenATokenThatIsNotACurrentRefreshTokenOfTheClientWhenRevokedThenTheResponseIsSuccessfulAndNothingIsRevoked(
        Closure $createPresentedToken
    ): void {
        // Arrange
        [$consentTransfer, $refreshToken, $refreshTokenIdentifier] = $this->haveConsentWithRefreshToken();
        [$token, $presentedClientIdentifier] = $createPresentedToken($refreshToken, $refreshTokenIdentifier, $consentTransfer->getClientIdentifierOrFail());

        // Act
        $responseTransfer = $this->revoke($token, $presentedClientIdentifier);

        // Assert
        $this->assertTrue($responseTransfer->getIsSuccessful());
        $this->assertSame(AgenticCommerceConfig::CONSENT_STATUS_ACTIVE, $this->tester->findConsentByUuid($consentTransfer->getUuidOrFail())->getStatus());
    }

    /**
     * @return array<string, list<\Closure(string, string, string): array{string, string}>>
     */
    public function unrevocableTokenDataProvider(): array
    {
        return [
            'garbage' => [
                fn (string $refreshToken, string $refreshTokenIdentifier, string $clientIdentifier): array => [static::GARBAGE_TOKEN, $clientIdentifier],
            ],
            'other client' => [
                fn (string $refreshToken, string $refreshTokenIdentifier, string $clientIdentifier): array => [$refreshToken, static::OTHER_CLIENT_IDENTIFIER],
            ],
            'expired' => [
                fn (string $refreshToken, string $refreshTokenIdentifier, string $clientIdentifier): array => [
                    $this->encryptRefreshToken($refreshTokenIdentifier, $clientIdentifier, time() - static::REFRESH_TOKEN_LIFETIME_IN_SECONDS),
                    $clientIdentifier,
                ],
            ],
            'unknown consent uuid prefix' => [
                fn (string $refreshToken, string $refreshTokenIdentifier, string $clientIdentifier): array => [
                    $this->encryptRefreshToken(static::UNKNOWN_CONSENT_REFRESH_TOKEN_IDENTIFIER, $clientIdentifier),
                    $clientIdentifier,
                ],
            ],
            'without consent uuid prefix' => [
                fn (string $refreshToken, string $refreshTokenIdentifier, string $clientIdentifier): array => [
                    $this->encryptRefreshToken(static::REFRESH_TOKEN_IDENTIFIER_WITHOUT_CONSENT_UUID, $clientIdentifier),
                    $clientIdentifier,
                ],
            ],
            'consent of another client' => [
                fn (string $refreshToken, string $refreshTokenIdentifier, string $clientIdentifier): array => [
                    $this->encryptRefreshToken($refreshTokenIdentifier, static::OTHER_CLIENT_IDENTIFIER),
                    static::OTHER_CLIENT_IDENTIFIER,
                ],
            ],
            'without refresh token id' => [
                fn (string $refreshToken, string $refreshTokenIdentifier, string $clientIdentifier): array => [
                    $this->encryptPayload([
                        static::PAYLOAD_KEY_CLIENT_ID => $clientIdentifier,
                        static::PAYLOAD_KEY_EXPIRE_TIME => time() + static::REFRESH_TOKEN_LIFETIME_IN_SECONDS,
                    ]),
                    $clientIdentifier,
                ],
            ],
            'without expire time' => [
                fn (string $refreshToken, string $refreshTokenIdentifier, string $clientIdentifier): array => [
                    $this->encryptPayload([
                        static::PAYLOAD_KEY_CLIENT_ID => $clientIdentifier,
                        static::PAYLOAD_KEY_REFRESH_TOKEN_ID => $refreshTokenIdentifier,
                    ]),
                    $clientIdentifier,
                ],
            ],
        ];
    }

    public function testGivenARotatedRefreshTokenWhenRevokedThenTheResponseIsSuccessfulAndTheConsentStaysActive(): void
    {
        // Arrange
        [$consentTransfer] = $this->haveConsentWithRefreshToken();
        $rotatedRefreshToken = $this->encryptRefreshToken(
            sprintf('%s%s%s', $consentTransfer->getUuidOrFail(), AgenticCommerceConfig::REFRESH_TOKEN_IDENTIFIER_SEPARATOR, static::ROTATED_RANDOM_PART),
            $consentTransfer->getClientIdentifierOrFail(),
        );

        // Act
        $responseTransfer = $this->revoke($rotatedRefreshToken, $consentTransfer->getClientIdentifierOrFail());

        // Assert
        $this->assertTrue($responseTransfer->getIsSuccessful());
        $this->assertSame(AgenticCommerceConfig::CONSENT_STATUS_ACTIVE, $this->tester->findConsentByUuid($consentTransfer->getUuidOrFail())->getStatus());
    }

    public function testGivenARefreshTokenOfAnAlreadyRevokedConsentWhenRevokedAgainThenTheResponseIsSuccessfulAndTheFirstRevocationStays(): void
    {
        // Arrange
        [$consentTransfer, $refreshToken] = $this->haveConsentWithRefreshToken();
        $this->revoke($refreshToken, $consentTransfer->getClientIdentifierOrFail());
        $eventCount = count($this->tester->getConsentEventNames($consentTransfer->getUuidOrFail()));

        // Act
        $responseTransfer = $this->revoke($refreshToken, $consentTransfer->getClientIdentifierOrFail());

        // Assert
        $this->assertTrue($responseTransfer->getIsSuccessful());
        $this->assertSame(AgenticCommerceConfig::CONSENT_REVOKED_BY_CLIENT, $this->tester->findConsentByUuid($consentTransfer->getUuidOrFail())->getRevokedBy());
        $this->assertCount($eventCount, $this->tester->getConsentEventNames($consentTransfer->getUuidOrFail()));
    }

    public function testGivenAnExpiredConsentHoldingTheRefreshTokenWhenRevokedThenTheResponseIsSuccessfulAndTheConsentStaysExpiredWithoutANewEvent(): void
    {
        // Arrange
        [$consentTransfer, $refreshToken] = $this->haveConsentWithRefreshToken();
        SpyAgenticCommerceConsentQuery::create()
            ->filterByUuid($consentTransfer->getUuidOrFail())
            ->update(['Status' => AgenticCommerceConfig::CONSENT_STATUS_EXPIRED]);
        $eventCount = count($this->tester->getConsentEventNames($consentTransfer->getUuidOrFail()));

        // Act
        $responseTransfer = $this->revoke($refreshToken, $consentTransfer->getClientIdentifierOrFail());

        // Assert
        $this->assertTrue($responseTransfer->getIsSuccessful());
        $this->assertSame(AgenticCommerceConfig::CONSENT_STATUS_EXPIRED, $this->tester->findConsentByUuid($consentTransfer->getUuidOrFail())->getStatus());
        $this->assertCount($eventCount, $this->tester->getConsentEventNames($consentTransfer->getUuidOrFail()));
    }

    public function testGivenRequestClientDataWhenTheCurrentRefreshTokenIsRevokedThenTheRevocationEventCarriesTheClientData(): void
    {
        // Arrange
        $this->tester->setConfig(AgenticCommerceConstants::CONSENT_EVENT_CLIENT_DATA_CAPTURED, true);
        [$consentTransfer, $refreshToken] = $this->haveConsentWithRefreshToken();
        $requestClientDataTransfer = (new AgenticCommerceRequestClientDataTransfer())
            ->setIpAddress(static::IP_ADDRESS)
            ->setUserAgent(static::USER_AGENT);

        // Act
        $responseTransfer = $this->revoke($refreshToken, $consentTransfer->getClientIdentifierOrFail(), $requestClientDataTransfer);

        // Assert
        $this->assertTrue($responseTransfer->getIsSuccessful());
        $consentEventTransfer = $this->tester->getLastConsentEvent($consentTransfer->getUuidOrFail());
        $this->assertSame(AgenticCommerceConfig::CONSENT_EVENT_REVOKED, $consentEventTransfer->getEventOrFail());
        $this->assertSame(static::IP_ADDRESS, $consentEventTransfer->getIpAddress());
        $this->assertSame(static::USER_AGENT, $consentEventTransfer->getUserAgent());
    }

    /**
     * @return array{\Generated\Shared\Transfer\AgenticCommerceConsentTransfer, string, string}
     */
    protected function haveConsentWithRefreshToken(): array
    {
        $consentTransfer = $this->tester->haveAgenticCommerceConsent();
        $refreshTokenIdentifier = sprintf('%s%s%s', $consentTransfer->getUuidOrFail(), AgenticCommerceConfig::REFRESH_TOKEN_IDENTIFIER_SEPARATOR, static::RANDOM_PART);
        SpyAgenticCommerceConsentQuery::create()
            ->filterByUuid($consentTransfer->getUuidOrFail())
            ->update(['RefreshTokenIdentifier' => $refreshTokenIdentifier]);

        return [
            $consentTransfer,
            $this->encryptRefreshToken($refreshTokenIdentifier, $consentTransfer->getClientIdentifierOrFail()),
            $refreshTokenIdentifier,
        ];
    }

    protected function encryptRefreshToken(string $refreshTokenIdentifier, string $clientIdentifier, ?int $expireTime = null): string
    {
        return $this->encryptPayload([
            static::PAYLOAD_KEY_CLIENT_ID => $clientIdentifier,
            static::PAYLOAD_KEY_REFRESH_TOKEN_ID => $refreshTokenIdentifier,
            static::PAYLOAD_KEY_EXPIRE_TIME => $expireTime ?? time() + static::REFRESH_TOKEN_LIFETIME_IN_SECONDS,
        ]);
    }

    /**
     * @param array<string, mixed> $payload
     */
    protected function encryptPayload(array $payload): string
    {
        $refreshTokenEncrypter = new class (static::REFRESH_TOKEN_ENCRYPTION_KEY) {
            use CryptTrait;

            public function __construct(string $encryptionKey)
            {
                $this->setEncryptionKey($encryptionKey);
            }

            public function encryptPayload(string $payload): string
            {
                return $this->encrypt($payload);
            }
        };

        return $refreshTokenEncrypter->encryptPayload(json_encode($payload, JSON_THROW_ON_ERROR));
    }

    protected function revoke(
        string $token,
        string $clientIdentifier,
        ?AgenticCommerceRequestClientDataTransfer $requestClientDataTransfer = null
    ): AgenticCommerceRefreshTokenRevocationResponseTransfer {
        return $this->tester->getFacade()->revokeAgenticCommerceRefreshToken(
            (new AgenticCommerceRefreshTokenRevocationRequestTransfer())
                ->setToken($token)
                ->setClientIdentifier($clientIdentifier)
                ->setRequestClientData($requestClientDataTransfer),
        );
    }
}
