<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeatureTest\Zed\AgenticCommerce\Business\Token;

use Codeception\Test\Unit;
use DateTime;
use Generated\Shared\Transfer\AgenticCommerceConsentTransfer;
use Generated\Shared\Transfer\OauthRequestTransfer;
use GuzzleHttp\Psr7\Response;
use GuzzleHttp\Psr7\ServerRequest;
use Lcobucci\JWT\Encoding\JoseEncoder;
use Lcobucci\JWT\Signer\Key\InMemory;
use Lcobucci\JWT\Signer\Rsa\Sha256;
use Lcobucci\JWT\Token\Parser;
use Lcobucci\JWT\Token\Plain;
use Lcobucci\JWT\Token\RegisteredClaims;
use Lcobucci\JWT\Validation\Constraint\SignedWith;
use Lcobucci\JWT\Validation\Validator;
use League\OAuth2\Server\AuthorizationServer;
use League\OAuth2\Server\CryptTrait;
use League\OAuth2\Server\Exception\OAuthServerException;
use LogicException;
use Orm\Zed\OauthCodeFlow\Persistence\SpyOauthCodeFlowAuthCode;
use Spryker\Shared\Oauth\OauthConstants;
use Spryker\Zed\Oauth\Business\OauthBusinessFactory;
use SprykerFeature\Shared\AgenticCommerce\AgenticCommerceConfig;
use SprykerFeature\Shared\AgenticCommerce\AgenticCommerceConstants;
use SprykerFeature\Shared\AgenticCommerce\Exception\AgenticCommerceConfigurationException;
use SprykerFeature\Zed\AgenticCommerce\Communication\Plugin\AgenticCommerce\AgenticCommerceStorefrontKeySeparationTokenPreIssuePlugin;
use SprykerFeatureTest\Shared\AgenticCommerce\Helper\AgenticCommerceHelper;
use SprykerFeatureTest\Zed\AgenticCommerce\AgenticCommerceBusinessTester;
use SprykerFeatureTest\Zed\AgenticCommerce\Plugin\FakeAuthorizationDetailsAwareConstraintPlugin;
use SprykerFeatureTest\Zed\AgenticCommerce\Plugin\FakePrincipalResolverPlugin;

/**
 * Auto-generated group annotations
 *
 * @group SprykerFeatureTest
 * @group Zed
 * @group AgenticCommerce
 * @group Business
 * @group Token
 * @group AgenticCommerceAuthorizationCodeGrantTypeTest
 * Add your own group annotations below this line
 */
class AgenticCommerceAuthorizationCodeGrantTypeTest extends Unit
{
    protected const string STOREFRONT_ENCRYPTION_KEY = 'storefront-encryption-key-for-tests';

    protected const string GRANT_TYPE_REFRESH_TOKEN = 'refresh_token';

    protected const string REFRESH_TOKEN_ENCRYPTION_KEY = 'refresh-token-encryption-key-for-tests';

    protected const string CODE_VERIFIER = 'dBjftJeZ4CVP-mB92K27uhbUJU1p1r_wW1gFWFOEjXk';

    protected const string OTHER_CODE_VERIFIER = 'aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa';

    protected const string MALFORMED_CODE_VERIFIER = 'too-short';

    protected const string USER_IDENTIFIER = '{"customer_reference":"agentic-commerce-test"}';

    protected const string OTHER_CLIENT_IDENTIFIER = 'some-other-client';

    protected const string OTHER_REDIRECT_URI = 'https://other.example/callback';

    protected const string UNDECLARED_RESOURCE_URI = 'https://undeclared.example/api';

    protected const string OTHER_APPLICATION = 'GLUE_STOREFRONT';

    protected const string LIMIT_VALUE = '100';

    protected const int RSA_KEY_BITS = 2048;

    protected const int CODE_LIFETIME_IN_SECONDS = 600;

    protected const int AUTHORIZATION_CODE_IDENTIFIER_BYTES = 20;

    protected const string PARAMETER_GRANT_TYPE = 'grant_type';

    protected const string PARAMETER_CLIENT_ID = 'client_id';

    protected const string PARAMETER_CODE = 'code';

    protected const string PARAMETER_REDIRECT_URI = 'redirect_uri';

    protected const string PARAMETER_CODE_VERIFIER = 'code_verifier';

    protected const string PARAMETER_RESOURCE = 'resource';

    protected const string PARAMETER_REQUEST_APPLICATION = 'request_application';

    protected const string PAYLOAD_KEY_AUTH_CODE_ID = 'auth_code_id';

    protected const string PAYLOAD_KEY_CLIENT_ID = 'client_id';

    protected const string PAYLOAD_KEY_REDIRECT_URI = 'redirect_uri';

    protected const string PAYLOAD_KEY_EXPIRE_TIME = 'expire_time';

    protected const string PAYLOAD_KEY_CODE_CHALLENGE = 'code_challenge';

    protected const string PAYLOAD_KEY_CODE_CHALLENGE_METHOD = 'code_challenge_method';

    protected const string PAYLOAD_KEY_APPLICATION_CONTEXT = 'applicationContext';

    protected const string RESPONSE_KEY_ACCESS_TOKEN = 'access_token';

    protected const string RESPONSE_KEY_REFRESH_TOKEN = 'refresh_token';

    protected const string RESPONSE_KEY_AUTHORIZATION_DETAILS = 'authorization_details';

    protected const string REFRESH_TOKEN_PAYLOAD_KEY_REFRESH_TOKEN_ID = 'refresh_token_id';

    protected const string ERROR_INVALID_REQUEST = 'invalid_request';

    protected const string ERROR_INVALID_GRANT = 'invalid_grant';

    protected const string ERROR_MESSAGE_INVALID_REFRESH_TOKEN = 'The refresh token is invalid.';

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

    public function testGivenAValidCodeOfAnActiveConsentWhenExchangedThenAnAccessTokenWithEveryClaimAndARefreshTokenAreIssued(): void
    {
        // Arrange
        $agenticCommerceConsentTransfer = $this->haveUsableConsent();
        $requestParameters = $this->createTokenRequestParameters($agenticCommerceConsentTransfer);

        // Act
        $tokenResponse = $this->requestTokens($requestParameters);

        // Assert
        $accessToken = $this->parseAccessToken($tokenResponse[static::RESPONSE_KEY_ACCESS_TOKEN]);
        $claims = $accessToken->claims();
        $this->assertSame(AgenticCommerceHelper::ISSUER, $claims->get(RegisteredClaims::ISSUER));
        $this->assertSame([AgenticCommerceHelper::RESOURCE_URI], $claims->get(RegisteredClaims::AUDIENCE));
        $this->assertNotEmpty($claims->get(RegisteredClaims::ID));
        $this->assertEquals($claims->get(RegisteredClaims::ISSUED_AT), $claims->get(RegisteredClaims::NOT_BEFORE));
        $this->assertGreaterThan($claims->get(RegisteredClaims::ISSUED_AT), $claims->get(RegisteredClaims::EXPIRATION_TIME));
        $this->assertSame(static::USER_IDENTIFIER, $claims->get(RegisteredClaims::SUBJECT));
        $this->assertSame($agenticCommerceConsentTransfer->getClientIdentifierOrFail(), $claims->get(AgenticCommerceConfig::CLAIM_CLIENT_ID));
        $this->assertContains(AgenticCommerceHelper::SCOPE, $claims->get(AgenticCommerceConfig::CLAIM_SCOPES));
        $this->assertSame(AgenticCommerceHelper::STORE_NAME, $claims->get(AgenticCommerceConfig::CLAIM_STORE));
        $this->assertSame($agenticCommerceConsentTransfer->getUuidOrFail(), $claims->get(AgenticCommerceConfig::CLAIM_CONSENT_UUID));
        $this->assertFalse($claims->has(AgenticCommerceConfig::CLAIM_AUTHORIZATION_DETAILS));
        $this->assertArrayNotHasKey(static::RESPONSE_KEY_AUTHORIZATION_DETAILS, $tokenResponse);
        $this->assertNotNull($this->tester->findConsentRefreshTokenIdentifier($agenticCommerceConsentTransfer->getUuidOrFail()));
    }

    public function testGivenAConsentThatAlsoHoldsTheIdentityScopeWhenTheCodeIsExchangedThenTheAccessTokenCarriesTheIdentityScopeOnce(): void
    {
        // Arrange
        $agenticCommerceConsentTransfer = $this->haveUsableConsent([
            AgenticCommerceConsentTransfer::GRANTED_SCOPES => [AgenticCommerceConfig::SCOPE_IDENTITY_CUSTOMER, AgenticCommerceHelper::SCOPE],
        ]);

        // Act
        $tokenResponse = $this->requestTokens($this->createTokenRequestParameters($agenticCommerceConsentTransfer));

        // Assert
        $this->assertSame(
            [AgenticCommerceConfig::SCOPE_IDENTITY_CUSTOMER, AgenticCommerceHelper::SCOPE],
            $this->parseAccessToken($tokenResponse[static::RESPONSE_KEY_ACCESS_TOKEN])->claims()->get(AgenticCommerceConfig::CLAIM_SCOPES),
        );
    }

    public function testGivenAConsentWithAnAuthorizationDetailsConstraintWhenTheCodeIsExchangedThenTheTokenAndTheResponseCarryTheAuthorizationDetails(): void
    {
        // Arrange
        $this->tester->setConsentConstraintPlugins([new FakeAuthorizationDetailsAwareConstraintPlugin()]);
        $agenticCommerceConsentTransfer = $this->haveUsableConsent();
        $this->tester->haveAgenticCommerceConsentConstraint($agenticCommerceConsentTransfer, FakeAuthorizationDetailsAwareConstraintPlugin::TYPE, [
            FakeAuthorizationDetailsAwareConstraintPlugin::VALUE_KEY_LIMIT => static::LIMIT_VALUE,
        ]);
        $expectedAuthorizationDetails = [[
            'type' => FakeAuthorizationDetailsAwareConstraintPlugin::AUTHORIZATION_DETAILS_TYPE,
            FakeAuthorizationDetailsAwareConstraintPlugin::VALUE_KEY_LIMIT => static::LIMIT_VALUE,
        ]];

        // Act
        $tokenResponse = $this->requestTokens($this->createTokenRequestParameters($agenticCommerceConsentTransfer));

        // Assert
        $accessToken = $this->parseAccessToken($tokenResponse[static::RESPONSE_KEY_ACCESS_TOKEN]);
        $this->assertSame($expectedAuthorizationDetails, $accessToken->claims()->get(AgenticCommerceConfig::CLAIM_AUTHORIZATION_DETAILS));
        $this->assertSame($expectedAuthorizationDetails, $tokenResponse[static::RESPONSE_KEY_AUTHORIZATION_DETAILS]);
    }

    public function testGivenTheAuthorizationServerOfTheStorefrontWhenACodeIsExchangedThenTheAccessTokenIsSignedWithTheDelegatedKeyAndNotWithTheStorefrontKey(): void
    {
        // Arrange
        $requestParameters = $this->createTokenRequestParameters($this->haveUsableConsent());

        // Act
        $tokenResponse = $this->requestTokens($requestParameters);

        // Assert
        $accessToken = $this->parseAccessToken($tokenResponse[static::RESPONSE_KEY_ACCESS_TOKEN]);
        $this->assertTrue($this->isSignedWith($accessToken, $this->delegatedAccessPublicKey));
        $this->assertFalse($this->isSignedWith($accessToken, $this->storefrontPublicKey));
    }

    public function testGivenTheAuthorizationServerOfTheStorefrontWhenACodeIsExchangedThenTheRefreshTokenDecryptsOnlyWithTheRefreshTokenEncryptionKey(): void
    {
        // Arrange
        $agenticCommerceConsentTransfer = $this->haveUsableConsent();

        // Act
        $tokenResponse = $this->requestTokens($this->createTokenRequestParameters($agenticCommerceConsentTransfer));

        // Assert
        $refreshTokenPayload = json_decode($this->decrypt($tokenResponse[static::RESPONSE_KEY_REFRESH_TOKEN], static::REFRESH_TOKEN_ENCRYPTION_KEY), true, flags: JSON_THROW_ON_ERROR);
        $this->assertSame(
            $this->tester->findConsentRefreshTokenIdentifier($agenticCommerceConsentTransfer->getUuidOrFail()),
            $refreshTokenPayload[static::REFRESH_TOKEN_PAYLOAD_KEY_REFRESH_TOKEN_ID],
        );
        $this->assertSame(AgenticCommerceHelper::RESOURCE_URI, $refreshTokenPayload[AgenticCommerceConfig::AUTHORIZATION_CODE_PAYLOAD_KEY_RESOURCE]);
        $this->assertFalse($this->isDecryptableWith($tokenResponse[static::RESPONSE_KEY_REFRESH_TOKEN], static::STOREFRONT_ENCRYPTION_KEY));
    }

    /**
     * @dataProvider invalidTokenRequestDataProvider
     *
     * @param callable(array<string, mixed>, array<string, mixed>): array{array<string, mixed>, array<string, mixed>} $mutateRequest
     */
    public function testGivenATokenRequestThatFailsOneCheckWhenExchangedThenItIsRejectedWithTheMatchingErrorAndTheConsentStaysActiveWithoutARefreshToken(
        callable $mutateRequest,
        string $expectedErrorType
    ): void {
        // Arrange
        $agenticCommerceConsentTransfer = $this->haveUsableConsent();
        [$payload, $requestParameters] = $mutateRequest(
            $this->createAuthorizationCodePayload($agenticCommerceConsentTransfer),
            $this->createRequestParametersWithoutCode($agenticCommerceConsentTransfer),
        );
        $requestParameters[static::PARAMETER_CODE] ??= $this->encrypt(json_encode($payload, JSON_THROW_ON_ERROR), static::STOREFRONT_ENCRYPTION_KEY);

        // Act
        $errorType = $this->requestTokenError($requestParameters);

        // Assert
        $this->assertSame($expectedErrorType, $errorType);
        $this->assertNull($this->tester->findConsentRefreshTokenIdentifier($agenticCommerceConsentTransfer->getUuidOrFail()));
        $this->assertSame(AgenticCommerceConfig::CONSENT_STATUS_ACTIVE, $this->tester->findConsentByUuid($agenticCommerceConsentTransfer->getUuidOrFail())->getStatus());
    }

    /**
     * @return array<string, array{callable(array<string, mixed>, array<string, mixed>): array{array<string, mixed>, array<string, mixed>}, string}>
     */
    public function invalidTokenRequestDataProvider(): array
    {
        return [
            'code missing' => [
                fn (array $payload, array $parameters): array => [$payload, [static::PARAMETER_CODE => ''] + $parameters],
                static::ERROR_INVALID_REQUEST,
            ],
            'code not decryptable' => [
                fn (array $payload, array $parameters): array => [$payload, [static::PARAMETER_CODE => 'not-an-encrypted-code'] + $parameters],
                static::ERROR_INVALID_GRANT,
            ],
            'code encrypted with another key' => [
                fn (array $payload, array $parameters): array => [
                    $payload,
                    [static::PARAMETER_CODE => $this->encrypt(json_encode($payload, JSON_THROW_ON_ERROR), static::REFRESH_TOKEN_ENCRYPTION_KEY)] + $parameters,
                ],
                static::ERROR_INVALID_GRANT,
            ],
            'payload not an array' => [
                fn (array $payload, array $parameters): array => [$payload, [static::PARAMETER_CODE => $this->encrypt('"text"', static::STOREFRONT_ENCRYPTION_KEY)] + $parameters],
                static::ERROR_INVALID_GRANT,
            ],
            'auth code id missing' => [
                fn (array $payload, array $parameters): array => [array_diff_key($payload, [static::PAYLOAD_KEY_AUTH_CODE_ID => true]), $parameters],
                static::ERROR_INVALID_GRANT,
            ],
            'expire time missing' => [
                fn (array $payload, array $parameters): array => [array_diff_key($payload, [static::PAYLOAD_KEY_EXPIRE_TIME => true]), $parameters],
                static::ERROR_INVALID_GRANT,
            ],
            'code challenge missing' => [
                fn (array $payload, array $parameters): array => [array_diff_key($payload, [static::PAYLOAD_KEY_CODE_CHALLENGE => true]), $parameters],
                static::ERROR_INVALID_GRANT,
            ],
            'consent uuid missing' => [
                fn (array $payload, array $parameters): array => [array_diff_key($payload, [AgenticCommerceConfig::CLAIM_CONSENT_UUID => true]), $parameters],
                static::ERROR_INVALID_GRANT,
            ],
            'code issued to another application' => [
                fn (array $payload, array $parameters): array => [[static::PAYLOAD_KEY_APPLICATION_CONTEXT => static::OTHER_APPLICATION] + $payload, $parameters],
                static::ERROR_INVALID_GRANT,
            ],
            'request from another application' => [
                fn (array $payload, array $parameters): array => [$payload, [static::PARAMETER_REQUEST_APPLICATION => static::OTHER_APPLICATION] + $parameters],
                static::ERROR_INVALID_GRANT,
            ],
            'code expired' => [
                fn (array $payload, array $parameters): array => [[static::PAYLOAD_KEY_EXPIRE_TIME => time() - static::CODE_LIFETIME_IN_SECONDS] + $payload, $parameters],
                static::ERROR_INVALID_GRANT,
            ],
            'code issued to another client' => [
                fn (array $payload, array $parameters): array => [[static::PAYLOAD_KEY_CLIENT_ID => static::OTHER_CLIENT_IDENTIFIER] + $payload, $parameters],
                static::ERROR_INVALID_GRANT,
            ],
            'redirect uri differs' => [
                fn (array $payload, array $parameters): array => [$payload, [static::PARAMETER_REDIRECT_URI => static::OTHER_REDIRECT_URI] + $parameters],
                static::ERROR_INVALID_GRANT,
            ],
            'code challenge method not S256' => [
                fn (array $payload, array $parameters): array => [[static::PAYLOAD_KEY_CODE_CHALLENGE_METHOD => 'plain'] + $payload, $parameters],
                static::ERROR_INVALID_GRANT,
            ],
            'resource missing' => [
                fn (array $payload, array $parameters): array => [$payload, array_diff_key($parameters, [static::PARAMETER_RESOURCE => true])],
                AgenticCommerceConfig::ERROR_INVALID_TARGET,
            ],
            'resource differs from the code' => [
                fn (array $payload, array $parameters): array => [$payload, [static::PARAMETER_RESOURCE => static::UNDECLARED_RESOURCE_URI] + $parameters],
                AgenticCommerceConfig::ERROR_INVALID_TARGET,
            ],
            'resource no longer declared' => [
                fn (array $payload, array $parameters): array => [
                    [AgenticCommerceConfig::AUTHORIZATION_CODE_PAYLOAD_KEY_RESOURCE => static::UNDECLARED_RESOURCE_URI] + $payload,
                    [static::PARAMETER_RESOURCE => static::UNDECLARED_RESOURCE_URI] + $parameters,
                ],
                AgenticCommerceConfig::ERROR_INVALID_TARGET,
            ],
            'code verifier malformed' => [
                fn (array $payload, array $parameters): array => [$payload, [static::PARAMETER_CODE_VERIFIER => static::MALFORMED_CODE_VERIFIER] + $parameters],
                static::ERROR_INVALID_REQUEST,
            ],
            'code verifier wrong' => [
                fn (array $payload, array $parameters): array => [$payload, [static::PARAMETER_CODE_VERIFIER => static::OTHER_CODE_VERIFIER] + $parameters],
                static::ERROR_INVALID_GRANT,
            ],
        ];
    }

    public function testGivenACodeThatWasAlreadyExchangedWhenItIsExchangedAgainThenTheRequestIsRejectedAndTheConsentIsRevokedAsCodeReplay(): void
    {
        // Arrange
        $agenticCommerceConsentTransfer = $this->haveUsableConsent();
        $requestParameters = $this->createTokenRequestParameters($agenticCommerceConsentTransfer);
        $this->requestTokens($requestParameters);

        // Act
        $errorType = $this->requestTokenError($requestParameters);

        // Assert
        $this->assertSame(static::ERROR_INVALID_GRANT, $errorType);
        $storedConsentTransfer = $this->tester->findConsentByUuid($agenticCommerceConsentTransfer->getUuidOrFail());
        $this->assertSame(AgenticCommerceConfig::CONSENT_STATUS_REVOKED, $storedConsentTransfer->getStatus());
        $this->assertSame(AgenticCommerceConfig::CONSENT_REVOKED_BY_SYSTEM_CODE_REPLAY, $storedConsentTransfer->getRevokedBy());
    }

    /**
     * @dataProvider unusableConsentDataProvider
     *
     * @param array<string, mixed> $consentSeed
     */
    public function testGivenACodeOfAConsentThatIsNotUsableWhenExchangedThenTheRequestIsRejectedAsInvalidGrant(
        array $consentSeed,
        bool $hasPrincipalResolver
    ): void {
        // Arrange
        $agenticCommerceConsentTransfer = $this->haveUsableConsent($consentSeed);
        if (!$hasPrincipalResolver) {
            $this->tester->setPrincipalResolverPlugins([]);
        }

        // Act
        $errorType = $this->requestTokenError($this->createTokenRequestParameters($agenticCommerceConsentTransfer));

        // Assert
        $this->assertSame(static::ERROR_INVALID_GRANT, $errorType);
        $this->assertNull($this->tester->findConsentRefreshTokenIdentifier($agenticCommerceConsentTransfer->getUuidOrFail()));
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

    public function testGivenACodeOfAConsentOfAnotherClientWhenExchangedByThisClientThenTheRequestIsRejectedAsInvalidGrant(): void
    {
        // Arrange
        $agenticCommerceConsentTransfer = $this->haveUsableConsent();
        $otherClientIdentifier = $this->tester->haveAgenticCommerceClient()->getClientIdentifierOrFail();
        $payload = [static::PAYLOAD_KEY_CLIENT_ID => $otherClientIdentifier] + $this->createAuthorizationCodePayload($agenticCommerceConsentTransfer);
        $requestParameters = [
            static::PARAMETER_CLIENT_ID => $otherClientIdentifier,
            static::PARAMETER_CODE => $this->encrypt(json_encode($payload, JSON_THROW_ON_ERROR), static::STOREFRONT_ENCRYPTION_KEY),
        ] + $this->createRequestParametersWithoutCode($agenticCommerceConsentTransfer);

        // Act
        $errorType = $this->requestTokenError($requestParameters);

        // Assert
        $this->assertSame(static::ERROR_INVALID_GRANT, $errorType);
        $this->assertSame(AgenticCommerceConfig::CONSENT_STATUS_ACTIVE, $this->tester->findConsentByUuid($agenticCommerceConsentTransfer->getUuidOrFail())->getStatus());
    }

    public function testGivenACodeOfAConsentWhosePrincipalIsNoLongerActiveWhenExchangedThenTheRequestIsRejectedAndTheConsentIsRevokedAsPrincipalInactive(): void
    {
        // Arrange
        $agenticCommerceConsentTransfer = $this->haveUsableConsent();
        $this->tester->setPrincipalResolverPlugins([
            new FakePrincipalResolverPlugin(AgenticCommerceConfig::PRINCIPAL_TYPE_CUSTOMER, [
                $agenticCommerceConsentTransfer->getPrincipalReferenceOrFail() => static::USER_IDENTIFIER,
            ], false),
        ]);

        // Act
        $errorType = $this->requestTokenError($this->createTokenRequestParameters($agenticCommerceConsentTransfer));

        // Assert
        $this->assertSame(static::ERROR_INVALID_GRANT, $errorType);
        $storedConsentTransfer = $this->tester->findConsentByUuid($agenticCommerceConsentTransfer->getUuidOrFail());
        $this->assertSame(AgenticCommerceConfig::CONSENT_STATUS_REVOKED, $storedConsentTransfer->getStatus());
        $this->assertSame(AgenticCommerceConfig::CONSENT_REVOKED_BY_SYSTEM_PRINCIPAL_INACTIVE, $storedConsentTransfer->getRevokedBy());
    }

    public function testGivenAConsentThatAlreadyHoldsARefreshTokenWhenACodeIsExchangedThenTheRotationFailsAndTheRequestIsRejectedAsInvalidGrant(): void
    {
        // Arrange
        $agenticCommerceConsentTransfer = $this->haveUsableConsent();
        $heldRefreshTokenIdentifier = sprintf('%s%sheld', $agenticCommerceConsentTransfer->getUuidOrFail(), AgenticCommerceConfig::REFRESH_TOKEN_IDENTIFIER_SEPARATOR);
        $this->tester->haveConsentRefreshTokenIdentifier($agenticCommerceConsentTransfer, $heldRefreshTokenIdentifier);

        // Act
        $errorType = $this->requestTokenError($this->createTokenRequestParameters($agenticCommerceConsentTransfer));

        // Assert
        $this->assertSame(static::ERROR_INVALID_GRANT, $errorType);
        $this->assertSame($heldRefreshTokenIdentifier, $this->tester->findConsentRefreshTokenIdentifier($agenticCommerceConsentTransfer->getUuidOrFail()));
    }

    public function testGivenTheStorefrontKeyPairAndNoTokenPreIssuePluginWhenACodeIsExchangedThenTheTokensAreIssuedWithTheStorefrontKeyPair(): void
    {
        // Arrange
        $agenticCommerceConsentTransfer = $this->haveUsableConsent();
        $this->tester->setConfig(OauthConstants::PUBLIC_KEY_PATH, $this->delegatedAccessPublicKey);

        // Act
        $tokenResponse = $this->requestTokens($this->createTokenRequestParameters($agenticCommerceConsentTransfer));

        // Assert
        $this->assertTrue($this->isSignedWith($this->parseAccessToken($tokenResponse[static::RESPONSE_KEY_ACCESS_TOKEN]), $this->delegatedAccessPublicKey));
        $this->assertTrue($this->isDecryptableWith($tokenResponse[static::RESPONSE_KEY_REFRESH_TOKEN], static::REFRESH_TOKEN_ENCRYPTION_KEY));
        $this->assertNotNull($this->tester->findConsentRefreshTokenIdentifier($agenticCommerceConsentTransfer->getUuidOrFail()));
    }

    public function testGivenTheStorefrontKeyPairAndARefreshTokenEncryptionKeyOfItsOwnWhenTheDelegatedAccessRefreshTokenIsSentToTheStorefrontRefreshGrantThenItIsRejected(): void
    {
        // Arrange
        $agenticCommerceConsentTransfer = $this->haveUsableConsent();
        $this->tester->setConfig(OauthConstants::PUBLIC_KEY_PATH, $this->delegatedAccessPublicKey);
        $tokenResponse = $this->requestTokens($this->createTokenRequestParameters($agenticCommerceConsentTransfer));
        $oauthRequestTransfer = (new OauthRequestTransfer())
            ->setGrantType(static::GRANT_TYPE_REFRESH_TOKEN)
            ->setClientId($agenticCommerceConsentTransfer->getClientIdentifierOrFail())
            ->setRefreshToken($tokenResponse[static::RESPONSE_KEY_REFRESH_TOKEN]);

        // Act
        $oauthResponseTransfer = $this->tester->getLocator()->oauth()->facade()->processAccessTokenRequest($oauthRequestTransfer);

        // Assert
        $this->assertFalse($oauthResponseTransfer->getIsValid());
        $this->assertSame(static::ERROR_INVALID_REQUEST, $oauthResponseTransfer->getErrorOrFail()->getErrorType());
        $this->assertSame(static::ERROR_MESSAGE_INVALID_REFRESH_TOKEN, $oauthResponseTransfer->getErrorOrFail()->getMessage());
        $this->assertNull($oauthResponseTransfer->getAccessToken());
    }

    public function testGivenARefreshTokenEncryptionKeyEqualToTheStorefrontEncryptionKeyAndNoTokenPreIssuePluginWhenACodeIsExchangedThenAConfigurationExceptionIsThrownBeforeAnyRefreshTokenIsStored(): void
    {
        // Arrange
        $agenticCommerceConsentTransfer = $this->haveUsableConsent();
        $this->tester->setConfig(AgenticCommerceConstants::REFRESH_TOKEN_ENCRYPTION_KEY, static::STOREFRONT_ENCRYPTION_KEY);
        $requestParameters = $this->createTokenRequestParameters($agenticCommerceConsentTransfer);

        $agenticCommerceConfigurationException = null;

        // Act
        try {
            $this->requestTokens($requestParameters);
        } catch (AgenticCommerceConfigurationException $agenticCommerceConfigurationException) {
        }

        // Assert
        $this->assertInstanceOf(AgenticCommerceConfigurationException::class, $agenticCommerceConfigurationException);
        $this->assertNull($this->tester->findConsentRefreshTokenIdentifier($agenticCommerceConsentTransfer->getUuidOrFail()));
    }

    public function testGivenTheDelegatedKeyPairEqualToTheStorefrontKeyPairAndTheKeySeparationPluginWhenACodeIsExchangedThenAConfigurationExceptionIsThrownBeforeAnyRefreshTokenIsStored(): void
    {
        // Arrange
        $agenticCommerceConsentTransfer = $this->haveUsableConsent();
        $this->tester->setConfig(OauthConstants::PUBLIC_KEY_PATH, $this->delegatedAccessPublicKey);
        $this->tester->setTokenPreIssuePlugins([new AgenticCommerceStorefrontKeySeparationTokenPreIssuePlugin()]);
        $requestParameters = $this->createTokenRequestParameters($agenticCommerceConsentTransfer);

        $agenticCommerceConfigurationException = null;

        // Act
        try {
            $this->requestTokens($requestParameters);
        } catch (AgenticCommerceConfigurationException $agenticCommerceConfigurationException) {
        }

        // Assert
        $this->assertInstanceOf(AgenticCommerceConfigurationException::class, $agenticCommerceConfigurationException);
        $this->assertNull($this->tester->findConsentRefreshTokenIdentifier($agenticCommerceConsentTransfer->getUuidOrFail()));
    }

    /**
     * @param array<string, mixed> $seed
     */
    protected function haveUsableConsent(array $seed = []): AgenticCommerceConsentTransfer
    {
        $agenticCommerceConsentTransfer = $this->tester->haveAgenticCommerceConsent($seed);
        $this->tester->setPrincipalResolverPlugins([
            new FakePrincipalResolverPlugin(AgenticCommerceConfig::PRINCIPAL_TYPE_CUSTOMER, [
                $agenticCommerceConsentTransfer->getPrincipalReferenceOrFail() => static::USER_IDENTIFIER,
            ]),
        ]);

        return $agenticCommerceConsentTransfer;
    }

    /**
     * @return array<string, mixed>
     */
    protected function createTokenRequestParameters(AgenticCommerceConsentTransfer $agenticCommerceConsentTransfer): array
    {
        $payload = $this->createAuthorizationCodePayload($agenticCommerceConsentTransfer);

        return [
            static::PARAMETER_CODE => $this->encrypt(json_encode($payload, JSON_THROW_ON_ERROR), static::STOREFRONT_ENCRYPTION_KEY),
        ] + $this->createRequestParametersWithoutCode($agenticCommerceConsentTransfer);
    }

    /**
     * @return array<string, mixed>
     */
    protected function createRequestParametersWithoutCode(AgenticCommerceConsentTransfer $agenticCommerceConsentTransfer): array
    {
        return [
            static::PARAMETER_GRANT_TYPE => AgenticCommerceConfig::GRANT_TYPE_AUTHORIZATION_CODE,
            static::PARAMETER_CLIENT_ID => $agenticCommerceConsentTransfer->getClientIdentifierOrFail(),
            static::PARAMETER_REDIRECT_URI => AgenticCommerceHelper::REDIRECT_URI,
            static::PARAMETER_CODE_VERIFIER => static::CODE_VERIFIER,
            static::PARAMETER_RESOURCE => AgenticCommerceHelper::RESOURCE_URI,
            static::PARAMETER_REQUEST_APPLICATION => AgenticCommerceConfig::REQUEST_APPLICATION_AGENTIC_COMMERCE,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function createAuthorizationCodePayload(AgenticCommerceConsentTransfer $agenticCommerceConsentTransfer): array
    {
        $authorizationCodeIdentifier = bin2hex(random_bytes(static::AUTHORIZATION_CODE_IDENTIFIER_BYTES));
        $this->haveStoredAuthorizationCode($authorizationCodeIdentifier, $agenticCommerceConsentTransfer->getClientIdentifierOrFail());

        return [
            static::PAYLOAD_KEY_AUTH_CODE_ID => $authorizationCodeIdentifier,
            static::PAYLOAD_KEY_CLIENT_ID => $agenticCommerceConsentTransfer->getClientIdentifierOrFail(),
            static::PAYLOAD_KEY_REDIRECT_URI => AgenticCommerceHelper::REDIRECT_URI,
            static::PAYLOAD_KEY_EXPIRE_TIME => time() + static::CODE_LIFETIME_IN_SECONDS,
            static::PAYLOAD_KEY_CODE_CHALLENGE => AgenticCommerceHelper::CODE_CHALLENGE,
            static::PAYLOAD_KEY_CODE_CHALLENGE_METHOD => AgenticCommerceConfig::CODE_CHALLENGE_METHOD_S256,
            static::PAYLOAD_KEY_APPLICATION_CONTEXT => AgenticCommerceConfig::REQUEST_APPLICATION_AGENTIC_COMMERCE,
            AgenticCommerceConfig::CLAIM_CONSENT_UUID => $agenticCommerceConsentTransfer->getUuidOrFail(),
            AgenticCommerceConfig::AUTHORIZATION_CODE_PAYLOAD_KEY_RESOURCE => AgenticCommerceHelper::RESOURCE_URI,
        ];
    }

    protected function haveStoredAuthorizationCode(string $authorizationCodeIdentifier, string $clientIdentifier): void
    {
        (new SpyOauthCodeFlowAuthCode())
            ->setIdentifier($authorizationCodeIdentifier)
            ->setRedirectUri(AgenticCommerceHelper::REDIRECT_URI)
            ->setScopes(json_encode([AgenticCommerceHelper::SCOPE], JSON_THROW_ON_ERROR))
            ->setExpirityDate(new DateTime(sprintf('+%d seconds', static::CODE_LIFETIME_IN_SECONDS)))
            ->setUserIdentifier(static::USER_IDENTIFIER)
            ->setFkOauthClient($clientIdentifier)
            ->save();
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
        $authorizationServer->enableGrantType($this->tester->getFactory()->createAgenticCommerceAuthorizationCodeGrantType());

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

    protected function encrypt(string $unencryptedData, string $encryptionKey): string
    {
        return $this->createCrypter($encryptionKey)->encryptData($unencryptedData);
    }

    protected function decrypt(string $encryptedData, string $encryptionKey): string
    {
        return $this->createCrypter($encryptionKey)->decryptData($encryptedData);
    }

    protected function isDecryptableWith(string $encryptedData, string $encryptionKey): bool
    {
        try {
            $this->decrypt($encryptedData, $encryptionKey);
        } catch (LogicException) {
            return false;
        }

        return true;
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
