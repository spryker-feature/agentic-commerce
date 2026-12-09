<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeatureTest\Zed\AgenticCommerce\Business\Token;

use Codeception\Test\Unit;
use Generated\Shared\Transfer\AgenticCommerceConsentTransfer;
use GuzzleHttp\Psr7\Response;
use GuzzleHttp\Psr7\ServerRequest;
use Lcobucci\JWT\Encoding\JoseEncoder;
use Lcobucci\JWT\Signer\Key\InMemory;
use Lcobucci\JWT\Signer\Rsa\Sha256;
use Lcobucci\JWT\Token\Parser;
use Lcobucci\JWT\Token\Plain;
use Lcobucci\JWT\Validation\Constraint\SignedWith;
use Lcobucci\JWT\Validation\Validator;
use League\OAuth2\Server\AuthorizationServer;
use League\OAuth2\Server\CryptTrait;
use League\OAuth2\Server\Exception\OAuthServerException;
use Spryker\Shared\Oauth\OauthConstants;
use Spryker\Zed\Oauth\Business\OauthBusinessFactory;
use SprykerFeature\Shared\AgenticCommerce\AgenticCommerceConfig;
use SprykerFeature\Shared\AgenticCommerce\AgenticCommerceConstants;
use SprykerFeatureTest\Shared\AgenticCommerce\Helper\AgenticCommerceHelper;
use SprykerFeatureTest\Zed\AgenticCommerce\AgenticCommerceBusinessTester;
use SprykerFeatureTest\Zed\AgenticCommerce\Plugin\FakePrincipalResolverPlugin;

/**
 * Auto-generated group annotations
 *
 * @group SprykerFeatureTest
 * @group Zed
 * @group AgenticCommerce
 * @group Business
 * @group Token
 * @group AgenticCommerceRefreshTokenGrantTypeTest
 * Add your own group annotations below this line
 */
class AgenticCommerceRefreshTokenGrantTypeTest extends Unit
{
    protected const string STOREFRONT_ENCRYPTION_KEY = 'storefront-encryption-key-for-tests';

    protected const string REFRESH_TOKEN_ENCRYPTION_KEY = 'refresh-token-encryption-key-for-tests';

    protected const string USER_IDENTIFIER = '{"customer_reference":"agentic-commerce-test"}';

    protected const string RANDOM_PART = 'random-part';

    protected const string ROTATED_RANDOM_PART = 'rotated-random-part';

    protected const string OTHER_CLIENT_IDENTIFIER = 'some-other-client';

    protected const string UNKNOWN_CONSENT_UUID = '00000000-0000-0000-0000-000000000000';

    protected const string UNDECLARED_RESOURCE_URI = 'https://undeclared.example/api';

    protected const int RSA_KEY_BITS = 2048;

    protected const int REFRESH_TOKEN_LIFETIME_IN_SECONDS = 3600;

    protected const string PARAMETER_GRANT_TYPE = 'grant_type';

    protected const string PARAMETER_CLIENT_ID = 'client_id';

    protected const string PARAMETER_REFRESH_TOKEN = 'refresh_token';

    protected const string PARAMETER_SCOPE = 'scope';

    protected const string PAYLOAD_KEY_CLIENT_ID = 'client_id';

    protected const string PAYLOAD_KEY_REFRESH_TOKEN_ID = 'refresh_token_id';

    protected const string PAYLOAD_KEY_EXPIRE_TIME = 'expire_time';

    protected const string RESPONSE_KEY_ACCESS_TOKEN = 'access_token';

    protected const string RESPONSE_KEY_REFRESH_TOKEN = 'refresh_token';

    protected const string ERROR_INVALID_REQUEST = 'invalid_request';

    protected const string ERROR_INVALID_GRANT = 'invalid_grant';

    protected const string ERROR_INVALID_SCOPE = 'invalid_scope';

    protected AgenticCommerceBusinessTester $tester;

    protected string $delegatedAccessPublicKey;

    protected string $storefrontPublicKey;

    protected function _before(): void
    {
        parent::_before();

        [$delegatedAccessPrivateKey, $this->delegatedAccessPublicKey] = $this->generateKeyPair();
        [$storefrontPrivateKey, $this->storefrontPublicKey] = $this->generateKeyPair();
        $this->tester->setConfig(AgenticCommerceConstants::PRIVATE_KEY, $delegatedAccessPrivateKey);
        $this->tester->setConfig(AgenticCommerceConstants::PUBLIC_KEY, $this->delegatedAccessPublicKey);
        $this->tester->setConfig(AgenticCommerceConstants::REFRESH_TOKEN_ENCRYPTION_KEY, static::REFRESH_TOKEN_ENCRYPTION_KEY);
        $this->tester->setConfig(OauthConstants::PRIVATE_KEY_PATH, $storefrontPrivateKey);
        $this->tester->setConfig(OauthConstants::PUBLIC_KEY_PATH, $this->storefrontPublicKey);
        $this->tester->setConfig(OauthConstants::ENCRYPTION_KEY, static::STOREFRONT_ENCRYPTION_KEY);
        $this->tester->declarePrincipalResource();
    }

    public function testGivenTheCurrentRefreshTokenOfAnActiveConsentWhenRefreshedThenNewTokensAreIssuedAndTheConsentHoldsTheRotatedRefreshToken(): void
    {
        // Arrange
        [$agenticCommerceConsentTransfer, $refreshToken, $refreshTokenIdentifier] = $this->haveConsentWithRefreshToken();

        // Act
        $tokenResponse = $this->requestTokens($this->createRequestParameters($agenticCommerceConsentTransfer, $refreshToken));

        // Assert
        $rotatedRefreshTokenIdentifier = $this->tester->findConsentRefreshTokenIdentifier($agenticCommerceConsentTransfer->getUuidOrFail());
        $this->assertNotSame($refreshTokenIdentifier, $rotatedRefreshTokenIdentifier);
        $this->assertStringStartsWith(sprintf('%s%s', $agenticCommerceConsentTransfer->getUuidOrFail(), AgenticCommerceConfig::REFRESH_TOKEN_IDENTIFIER_SEPARATOR), (string)$rotatedRefreshTokenIdentifier);
        $refreshTokenPayload = json_decode($this->decrypt($tokenResponse[static::RESPONSE_KEY_REFRESH_TOKEN]), true, flags: JSON_THROW_ON_ERROR);
        $this->assertSame($rotatedRefreshTokenIdentifier, $refreshTokenPayload[static::PAYLOAD_KEY_REFRESH_TOKEN_ID]);
        $accessToken = $this->parseAccessToken($tokenResponse[static::RESPONSE_KEY_ACCESS_TOKEN]);
        $this->assertSame($agenticCommerceConsentTransfer->getUuidOrFail(), $accessToken->claims()->get(AgenticCommerceConfig::CLAIM_CONSENT_UUID));
        $this->assertTrue($this->isSignedWith($accessToken, $this->delegatedAccessPublicKey));
        $this->assertFalse($this->isSignedWith($accessToken, $this->storefrontPublicKey));
    }

    public function testGivenARefreshTokenThatWasAlreadyRotatedWhenItIsPresentedAgainThenTheRequestIsRejectedAndTheConsentIsRevokedAsReuseDetected(): void
    {
        // Arrange
        [$agenticCommerceConsentTransfer, $refreshToken] = $this->haveConsentWithRefreshToken();
        $this->tester->haveConsentRefreshTokenIdentifier($agenticCommerceConsentTransfer, $this->buildRefreshTokenIdentifier($agenticCommerceConsentTransfer, static::ROTATED_RANDOM_PART));

        // Act
        $errorType = $this->requestTokenError($this->createRequestParameters($agenticCommerceConsentTransfer, $refreshToken));

        // Assert
        $this->assertSame(static::ERROR_INVALID_GRANT, $errorType);
        $storedConsentTransfer = $this->tester->findConsentByUuid($agenticCommerceConsentTransfer->getUuidOrFail());
        $this->assertSame(AgenticCommerceConfig::CONSENT_STATUS_REVOKED, $storedConsentTransfer->getStatus());
        $this->assertSame(AgenticCommerceConfig::CONSENT_REVOKED_BY_SYSTEM_REUSE_DETECTED, $storedConsentTransfer->getRevokedBy());
    }

    public function testGivenAConsentWhosePrincipalIsNoLongerActiveWhenRefreshedThenTheRequestIsRejectedAndTheConsentIsRevokedAsPrincipalInactive(): void
    {
        // Arrange
        [$agenticCommerceConsentTransfer, $refreshToken] = $this->haveConsentWithRefreshToken();
        $this->tester->setPrincipalResolverPlugins([
            new FakePrincipalResolverPlugin(AgenticCommerceConfig::PRINCIPAL_TYPE_CUSTOMER, [
                $agenticCommerceConsentTransfer->getPrincipalReferenceOrFail() => static::USER_IDENTIFIER,
            ], false),
        ]);

        // Act
        $errorType = $this->requestTokenError($this->createRequestParameters($agenticCommerceConsentTransfer, $refreshToken));

        // Assert
        $this->assertSame(static::ERROR_INVALID_GRANT, $errorType);
        $storedConsentTransfer = $this->tester->findConsentByUuid($agenticCommerceConsentTransfer->getUuidOrFail());
        $this->assertSame(AgenticCommerceConfig::CONSENT_STATUS_REVOKED, $storedConsentTransfer->getStatus());
        $this->assertSame(AgenticCommerceConfig::CONSENT_REVOKED_BY_SYSTEM_PRINCIPAL_INACTIVE, $storedConsentTransfer->getRevokedBy());
    }

    /**
     * @dataProvider invalidRefreshTokenDataProvider
     *
     * @param callable(string, string, string): string $createPresentedRefreshToken
     */
    public function testGivenARefreshTokenThatFailsOneCheckWhenRefreshedThenItIsRejectedWithTheMatchingErrorAndTheConsentKeepsItsRefreshToken(
        callable $createPresentedRefreshToken,
        string $expectedErrorType
    ): void {
        // Arrange
        [$agenticCommerceConsentTransfer, $refreshToken, $refreshTokenIdentifier] = $this->haveConsentWithRefreshToken();
        $presentedRefreshToken = $createPresentedRefreshToken($refreshToken, $refreshTokenIdentifier, $agenticCommerceConsentTransfer->getClientIdentifierOrFail());

        // Act
        $errorType = $this->requestTokenError($this->createRequestParameters($agenticCommerceConsentTransfer, $presentedRefreshToken));

        // Assert
        $this->assertSame($expectedErrorType, $errorType);
        $this->assertSame($refreshTokenIdentifier, $this->tester->findConsentRefreshTokenIdentifier($agenticCommerceConsentTransfer->getUuidOrFail()));
        $this->assertSame(AgenticCommerceConfig::CONSENT_STATUS_ACTIVE, $this->tester->findConsentByUuid($agenticCommerceConsentTransfer->getUuidOrFail())->getStatus());
    }

    /**
     * @return array<string, array{callable(string, string, string): string, string}>
     */
    public function invalidRefreshTokenDataProvider(): array
    {
        return [
            'refresh token missing' => [
                fn (string $refreshToken, string $refreshTokenIdentifier, string $clientIdentifier): string => '',
                static::ERROR_INVALID_REQUEST,
            ],
            'refresh token not decryptable' => [
                fn (string $refreshToken, string $refreshTokenIdentifier, string $clientIdentifier): string => 'not-a-token',
                static::ERROR_INVALID_GRANT,
            ],
            'refresh token encrypted with the storefront key' => [
                fn (string $refreshToken, string $refreshTokenIdentifier, string $clientIdentifier): string => $this->encryptPayload([
                    static::PAYLOAD_KEY_CLIENT_ID => $clientIdentifier,
                    static::PAYLOAD_KEY_REFRESH_TOKEN_ID => $refreshTokenIdentifier,
                    static::PAYLOAD_KEY_EXPIRE_TIME => time() + static::REFRESH_TOKEN_LIFETIME_IN_SECONDS,
                    AgenticCommerceConfig::AUTHORIZATION_CODE_PAYLOAD_KEY_RESOURCE => AgenticCommerceHelper::RESOURCE_URI,
                ], static::STOREFRONT_ENCRYPTION_KEY),
                static::ERROR_INVALID_GRANT,
            ],
            'refresh token identifier missing' => [
                fn (string $refreshToken, string $refreshTokenIdentifier, string $clientIdentifier): string => $this->encryptPayload([
                    static::PAYLOAD_KEY_CLIENT_ID => $clientIdentifier,
                    static::PAYLOAD_KEY_EXPIRE_TIME => time() + static::REFRESH_TOKEN_LIFETIME_IN_SECONDS,
                    AgenticCommerceConfig::AUTHORIZATION_CODE_PAYLOAD_KEY_RESOURCE => AgenticCommerceHelper::RESOURCE_URI,
                ]),
                static::ERROR_INVALID_GRANT,
            ],
            'refresh token of another client' => [
                fn (string $refreshToken, string $refreshTokenIdentifier, string $clientIdentifier): string => $this->encryptRefreshToken($refreshTokenIdentifier, static::OTHER_CLIENT_IDENTIFIER),
                static::ERROR_INVALID_GRANT,
            ],
            'refresh token expired' => [
                fn (string $refreshToken, string $refreshTokenIdentifier, string $clientIdentifier): string => $this->encryptRefreshToken(
                    $refreshTokenIdentifier,
                    $clientIdentifier,
                    time() - static::REFRESH_TOKEN_LIFETIME_IN_SECONDS,
                ),
                static::ERROR_INVALID_GRANT,
            ],
            'unknown consent' => [
                fn (string $refreshToken, string $refreshTokenIdentifier, string $clientIdentifier): string => $this->encryptRefreshToken(
                    sprintf('%s%s%s', static::UNKNOWN_CONSENT_UUID, AgenticCommerceConfig::REFRESH_TOKEN_IDENTIFIER_SEPARATOR, static::RANDOM_PART),
                    $clientIdentifier,
                ),
                static::ERROR_INVALID_GRANT,
            ],
            'identifier without consent uuid' => [
                fn (string $refreshToken, string $refreshTokenIdentifier, string $clientIdentifier): string => $this->encryptRefreshToken(static::RANDOM_PART, $clientIdentifier),
                static::ERROR_INVALID_GRANT,
            ],
            'resource missing' => [
                fn (string $refreshToken, string $refreshTokenIdentifier, string $clientIdentifier): string => $this->encryptPayload([
                    static::PAYLOAD_KEY_CLIENT_ID => $clientIdentifier,
                    static::PAYLOAD_KEY_REFRESH_TOKEN_ID => $refreshTokenIdentifier,
                    static::PAYLOAD_KEY_EXPIRE_TIME => time() + static::REFRESH_TOKEN_LIFETIME_IN_SECONDS,
                ]),
                static::ERROR_INVALID_GRANT,
            ],
            'resource no longer declared' => [
                fn (string $refreshToken, string $refreshTokenIdentifier, string $clientIdentifier): string => $this->encryptRefreshToken(
                    $refreshTokenIdentifier,
                    $clientIdentifier,
                    null,
                    static::UNDECLARED_RESOURCE_URI,
                ),
                static::ERROR_INVALID_GRANT,
            ],
        ];
    }

    /**
     * @dataProvider unusableConsentDataProvider
     *
     * @param array<string, mixed> $consentSeed
     */
    public function testGivenARefreshTokenOfAConsentThatIsNotUsableWhenRefreshedThenTheRequestIsRejectedAsInvalidGrant(
        array $consentSeed,
        bool $hasPrincipalResolver
    ): void {
        // Arrange
        [$agenticCommerceConsentTransfer, $refreshToken, $refreshTokenIdentifier] = $this->haveConsentWithRefreshToken($consentSeed);
        if (!$hasPrincipalResolver) {
            $this->tester->setPrincipalResolverPlugins([]);
        }

        // Act
        $errorType = $this->requestTokenError($this->createRequestParameters($agenticCommerceConsentTransfer, $refreshToken));

        // Assert
        $this->assertSame(static::ERROR_INVALID_GRANT, $errorType);
        $this->assertSame($refreshTokenIdentifier, $this->tester->findConsentRefreshTokenIdentifier($agenticCommerceConsentTransfer->getUuidOrFail()));
    }

    /**
     * @return array<string, array{array<string, mixed>, bool}>
     */
    public function unusableConsentDataProvider(): array
    {
        return [
            'consent revoked' => [[AgenticCommerceConsentTransfer::STATUS => AgenticCommerceConfig::CONSENT_STATUS_REVOKED], true],
            'consent without a principal resolver' => [[], false],
        ];
    }

    public function testGivenARefreshTokenOfAConsentOfAnotherClientWhenRefreshedByThatClientThenTheRequestIsRejectedAsInvalidGrant(): void
    {
        // Arrange
        [$agenticCommerceConsentTransfer, , $refreshTokenIdentifier] = $this->haveConsentWithRefreshToken();
        $otherClientIdentifier = $this->tester->haveAgenticCommerceClient()->getClientIdentifierOrFail();
        $requestParameters = [
            static::PARAMETER_CLIENT_ID => $otherClientIdentifier,
        ] + $this->createRequestParameters($agenticCommerceConsentTransfer, $this->encryptRefreshToken($refreshTokenIdentifier, $otherClientIdentifier));

        // Act
        $errorType = $this->requestTokenError($requestParameters);

        // Assert
        $this->assertSame(static::ERROR_INVALID_GRANT, $errorType);
        $this->assertSame(AgenticCommerceConfig::CONSENT_STATUS_ACTIVE, $this->tester->findConsentByUuid($agenticCommerceConsentTransfer->getUuidOrFail())->getStatus());
    }

    /**
     * @dataProvider requestedScopeDataProvider
     *
     * @param list<string> $expectedConsentedScopes
     */
    public function testGivenARequestedScopeParameterWhenRefreshedThenTheAccessTokenCarriesTheParsedSubsetOfTheConsentedScopes(
        ?string $requestedScope,
        array $expectedConsentedScopes
    ): void {
        // Arrange
        [$agenticCommerceConsentTransfer, $refreshToken] = $this->haveConsentWithRefreshToken([
            AgenticCommerceConsentTransfer::GRANTED_SCOPES => [AgenticCommerceHelper::TEST_SCOPE_A, AgenticCommerceHelper::TEST_SCOPE_B],
        ]);
        $requestParameters = $this->createRequestParameters($agenticCommerceConsentTransfer, $refreshToken);
        if ($requestedScope !== null) {
            $requestParameters[static::PARAMETER_SCOPE] = $requestedScope;
        }

        // Act
        $tokenResponse = $this->requestTokens($requestParameters);

        // Assert
        $tokenScopes = $this->parseAccessToken($tokenResponse[static::RESPONSE_KEY_ACCESS_TOKEN])->claims()->get(AgenticCommerceConfig::CLAIM_SCOPES);
        $this->assertSame(
            $expectedConsentedScopes,
            array_values(array_intersect($tokenScopes, [AgenticCommerceHelper::TEST_SCOPE_A, AgenticCommerceHelper::TEST_SCOPE_B])),
        );
    }

    /**
     * @return array<string, array{string|null, list<string>}>
     */
    public function requestedScopeDataProvider(): array
    {
        return [
            'no scope parameter' => [null, [AgenticCommerceHelper::TEST_SCOPE_A, AgenticCommerceHelper::TEST_SCOPE_B]],
            'empty scope parameter' => ['   ', [AgenticCommerceHelper::TEST_SCOPE_A, AgenticCommerceHelper::TEST_SCOPE_B]],
            'subset with extra spaces and a duplicate' => [
                sprintf('  %s   %s ', AgenticCommerceHelper::TEST_SCOPE_A, AgenticCommerceHelper::TEST_SCOPE_A),
                [AgenticCommerceHelper::TEST_SCOPE_A],
            ],
        ];
    }

    public function testGivenARequestedScopeTheConsentDoesNotHoldWhenRefreshedThenTheRequestIsRejectedAsInvalidScope(): void
    {
        // Arrange
        [$agenticCommerceConsentTransfer, $refreshToken, $refreshTokenIdentifier] = $this->haveConsentWithRefreshToken([
            AgenticCommerceConsentTransfer::GRANTED_SCOPES => [AgenticCommerceHelper::TEST_SCOPE_A],
        ]);
        $requestParameters = [
            static::PARAMETER_SCOPE => AgenticCommerceHelper::TEST_SCOPE_B,
        ] + $this->createRequestParameters($agenticCommerceConsentTransfer, $refreshToken);

        // Act
        $errorType = $this->requestTokenError($requestParameters);

        // Assert
        $this->assertSame(static::ERROR_INVALID_SCOPE, $errorType);
        $this->assertSame($refreshTokenIdentifier, $this->tester->findConsentRefreshTokenIdentifier($agenticCommerceConsentTransfer->getUuidOrFail()));
    }

    /**
     * @param array<string, mixed> $consentSeed
     *
     * @return array{\Generated\Shared\Transfer\AgenticCommerceConsentTransfer, string, string}
     */
    protected function haveConsentWithRefreshToken(array $consentSeed = []): array
    {
        $agenticCommerceConsentTransfer = $this->tester->haveAgenticCommerceConsent($consentSeed);
        $this->tester->setPrincipalResolverPlugins([
            new FakePrincipalResolverPlugin(AgenticCommerceConfig::PRINCIPAL_TYPE_CUSTOMER, [
                $agenticCommerceConsentTransfer->getPrincipalReferenceOrFail() => static::USER_IDENTIFIER,
            ]),
        ]);
        $refreshTokenIdentifier = $this->buildRefreshTokenIdentifier($agenticCommerceConsentTransfer, static::RANDOM_PART);
        $this->tester->haveConsentRefreshTokenIdentifier($agenticCommerceConsentTransfer, $refreshTokenIdentifier);

        return [
            $agenticCommerceConsentTransfer,
            $this->encryptRefreshToken($refreshTokenIdentifier, $agenticCommerceConsentTransfer->getClientIdentifierOrFail()),
            $refreshTokenIdentifier,
        ];
    }

    protected function buildRefreshTokenIdentifier(AgenticCommerceConsentTransfer $agenticCommerceConsentTransfer, string $randomPart): string
    {
        return sprintf('%s%s%s', $agenticCommerceConsentTransfer->getUuidOrFail(), AgenticCommerceConfig::REFRESH_TOKEN_IDENTIFIER_SEPARATOR, $randomPart);
    }

    /**
     * @return array<string, mixed>
     */
    protected function createRequestParameters(AgenticCommerceConsentTransfer $agenticCommerceConsentTransfer, string $refreshToken): array
    {
        return [
            static::PARAMETER_GRANT_TYPE => AgenticCommerceConfig::GRANT_TYPE_REFRESH_TOKEN,
            static::PARAMETER_CLIENT_ID => $agenticCommerceConsentTransfer->getClientIdentifierOrFail(),
            static::PARAMETER_REFRESH_TOKEN => $refreshToken,
        ];
    }

    protected function encryptRefreshToken(
        string $refreshTokenIdentifier,
        string $clientIdentifier,
        ?int $expireTime = null,
        string $resource = AgenticCommerceHelper::RESOURCE_URI
    ): string {
        return $this->encryptPayload([
            static::PAYLOAD_KEY_CLIENT_ID => $clientIdentifier,
            static::PAYLOAD_KEY_REFRESH_TOKEN_ID => $refreshTokenIdentifier,
            static::PAYLOAD_KEY_EXPIRE_TIME => $expireTime ?? time() + static::REFRESH_TOKEN_LIFETIME_IN_SECONDS,
            AgenticCommerceConfig::AUTHORIZATION_CODE_PAYLOAD_KEY_RESOURCE => $resource,
        ]);
    }

    /**
     * @param array<string, mixed> $payload
     */
    protected function encryptPayload(array $payload, string $encryptionKey = self::REFRESH_TOKEN_ENCRYPTION_KEY): string
    {
        return $this->createCrypter($encryptionKey)->encryptData(json_encode($payload, JSON_THROW_ON_ERROR));
    }

    protected function decrypt(string $encryptedData): string
    {
        return $this->createCrypter(static::REFRESH_TOKEN_ENCRYPTION_KEY)->decryptData($encryptedData);
    }

    /**
     * @param array<string, mixed> $requestParameters
     *
     * @return array<string, mixed>
     */
    protected function requestTokens(array $requestParameters): array
    {
        $response = $this->createAuthorizationServer()->respondToAccessTokenRequest(
            (new ServerRequest('POST', ''))->withParsedBody($requestParameters),
            new Response(),
        );

        return json_decode((string)$response->getBody(), true, flags: JSON_THROW_ON_ERROR);
    }

    /**
     * @param array<string, mixed> $requestParameters
     */
    protected function requestTokenError(array $requestParameters): string
    {
        try {
            $this->requestTokens($requestParameters);
        } catch (OAuthServerException $oauthServerException) {
            return $oauthServerException->getErrorType();
        }

        $this->fail('The token request was expected to be rejected.');
    }

    protected function createAuthorizationServer(): AuthorizationServer
    {
        $authorizationServer = (new OauthBusinessFactory())->createAuthorizationServerBuilder()->build();
        $authorizationServer->enableGrantType($this->tester->getFactory()->createAgenticCommerceRefreshTokenGrantType());

        return $authorizationServer;
    }

    protected function parseAccessToken(string $accessToken): Plain
    {
        $token = (new Parser(new JoseEncoder()))->parse($accessToken);
        $this->assertInstanceOf(Plain::class, $token);

        return $token;
    }

    protected function isSignedWith(Plain $accessToken, string $publicKey): bool
    {
        return (new Validator())->validate(
            $accessToken,
            new SignedWith(new Sha256(), InMemory::plainText($publicKey)),
        );
    }

    protected function createCrypter(string $encryptionKey): object
    {
        return new class ($encryptionKey) {
            use CryptTrait;

            public function __construct(string $encryptionKey)
            {
                $this->setEncryptionKey($encryptionKey);
            }

            public function encryptData(string $unencryptedData): string
            {
                return $this->encrypt($unencryptedData);
            }

            public function decryptData(string $encryptedData): string
            {
                return $this->decrypt($encryptedData);
            }
        };
    }

    /**
     * @return array{string, string}
     */
    protected function generateKeyPair(): array
    {
        $rsaKey = openssl_pkey_new([
            'private_key_bits' => static::RSA_KEY_BITS,
            'private_key_type' => OPENSSL_KEYTYPE_RSA,
        ]);

        if ($rsaKey === false) {
            $this->fail('An RSA key could not be generated.');
        }

        openssl_pkey_export($rsaKey, $privateKey);
        $keyDetails = openssl_pkey_get_details($rsaKey);

        if ($keyDetails === false) {
            $this->fail('The public key of the generated RSA key could not be read.');
        }

        return [
            $privateKey,
            $keyDetails['key'],
        ];
    }
}
