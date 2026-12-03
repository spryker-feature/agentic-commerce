<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeatureTest\Zed\AgenticCommerce\Business\Token;

use Codeception\Test\Unit;
use DateTimeImmutable;
use GuzzleHttp\Psr7\Response;
use League\OAuth2\Server\CryptKey;
use Psr\Http\Message\ResponseInterface;
use Spryker\Zed\Oauth\Business\Model\League\Entities\ClientEntity;
use SprykerFeature\Shared\AgenticCommerce\AgenticCommerceConfig;
use SprykerFeature\Shared\AgenticCommerce\AgenticCommerceConstants;
use SprykerFeature\Zed\AgenticCommerce\Business\Token\League\AgenticCommerceAccessTokenEntity;
use SprykerFeature\Zed\AgenticCommerce\Business\Token\League\AgenticCommerceRefreshTokenEntity;
use SprykerFeature\Zed\AgenticCommerce\Business\Token\League\AgenticCommerceScopeEntity;
use SprykerFeatureTest\Shared\AgenticCommerce\Helper\AgenticCommerceHelper;
use SprykerFeatureTest\Zed\AgenticCommerce\AgenticCommerceBusinessTester;

/**
 * Auto-generated group annotations
 *
 * @group SprykerFeatureTest
 * @group Zed
 * @group AgenticCommerce
 * @group Business
 * @group Token
 * @group AgenticCommerceBearerTokenResponseTest
 * Add your own group annotations below this line
 */
class AgenticCommerceBearerTokenResponseTest extends Unit
{
    protected const string REFRESH_TOKEN_ENCRYPTION_KEY = 'refresh-token-encryption-key-for-tests';

    protected const string CLIENT_IDENTIFIER = 'https://agent.example.com/client-metadata.json';

    protected const string ACCESS_TOKEN_IDENTIFIER = 'access-token-identifier';

    protected const string REFRESH_TOKEN_IDENTIFIER = 'consent-uuid.refresh-token-random-part';

    protected const string USER_IDENTIFIER = 'customer-reference';

    protected const string RESPONSE_PARAMETER_REFRESH_TOKEN = 'refresh_token';

    protected const string RESPONSE_PARAMETER_SCOPE = 'scope';

    protected const string TOKEN_LIFETIME = '+1 hour';

    protected const int RSA_KEY_BITS = 2048;

    protected AgenticCommerceBusinessTester $tester;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tester->setConfig(AgenticCommerceConstants::REFRESH_TOKEN_ENCRYPTION_KEY, static::REFRESH_TOKEN_ENCRYPTION_KEY);
        $this->tester->declarePrincipalResource();
    }

    public function testGivenAnAccessTokenForADeclaredResourceWhenTheResponseIsGeneratedThenTheRefreshTokenCarriesTheResource(): void
    {
        // Arrange
        $agenticCommerceBearerTokenResponse = $this->tester->getFactory()->createAgenticCommerceBearerTokenResponse();
        $agenticCommerceBearerTokenResponse->setEncryptionKey(static::REFRESH_TOKEN_ENCRYPTION_KEY);
        $agenticCommerceBearerTokenResponse->setAccessToken($this->createAccessTokenEntity([AgenticCommerceHelper::SCOPE]));
        $agenticCommerceBearerTokenResponse->setRefreshToken($this->createRefreshTokenEntity());

        // Act
        $responseParameters = $this->readResponseParameters($agenticCommerceBearerTokenResponse->generateHttpResponse(new Response()));

        // Assert
        $this->assertSame(
            AgenticCommerceHelper::RESOURCE_URI,
            $this->tester->getFactory()->createRefreshTokenPayloadDecoder()->decodeDeclaredRefreshTokenResource($responseParameters[static::RESPONSE_PARAMETER_REFRESH_TOKEN]),
        );
    }

    public function testGivenAnAccessTokenWithDelegatedAndIdentityScopesWhenTheResponseIsGeneratedThenTheScopeListsOnlyTheDelegatedScopes(): void
    {
        // Arrange
        $agenticCommerceBearerTokenResponse = $this->tester->getFactory()->createAgenticCommerceBearerTokenResponse();
        $agenticCommerceBearerTokenResponse->setAccessToken($this->createAccessTokenEntity([
            AgenticCommerceConfig::SCOPE_IDENTITY_CUSTOMER,
            AgenticCommerceHelper::SCOPE,
        ]));

        // Act
        $responseParameters = $this->readResponseParameters($agenticCommerceBearerTokenResponse->generateHttpResponse(new Response()));

        // Assert
        $this->assertSame(AgenticCommerceHelper::SCOPE, $responseParameters[static::RESPONSE_PARAMETER_SCOPE]);
    }

    public function testGivenAnAccessTokenWhenTheResponseIsGeneratedThenItCarriesOnlyTheTokenFieldsAndNoUserIdentifier(): void
    {
        // Arrange
        $agenticCommerceBearerTokenResponse = $this->tester->getFactory()->createAgenticCommerceBearerTokenResponse();
        $agenticCommerceBearerTokenResponse->setEncryptionKey(static::REFRESH_TOKEN_ENCRYPTION_KEY);
        $agenticCommerceBearerTokenResponse->setAccessToken($this->createAccessTokenEntity([AgenticCommerceHelper::SCOPE]));
        $agenticCommerceBearerTokenResponse->setRefreshToken($this->createRefreshTokenEntity());

        // Act
        $responseParameterNames = array_keys($this->readResponseParameters($agenticCommerceBearerTokenResponse->generateHttpResponse(new Response())));
        sort($responseParameterNames);

        // Assert
        $this->assertSame(
            [
                'access_token',
                'expires_in',
                'refresh_token',
                'scope',
                'token_type',
            ],
            $responseParameterNames,
        );
    }

    /**
     * @param list<string> $scopeIdentifiers
     */
    protected function createAccessTokenEntity(array $scopeIdentifiers): AgenticCommerceAccessTokenEntity
    {
        $clientEntity = new ClientEntity();
        $clientEntity->setIdentifier(static::CLIENT_IDENTIFIER);

        $agenticCommerceAccessTokenEntity = new AgenticCommerceAccessTokenEntity();
        $agenticCommerceAccessTokenEntity->setClient($clientEntity);
        $agenticCommerceAccessTokenEntity->setUserIdentifier(static::USER_IDENTIFIER);
        $agenticCommerceAccessTokenEntity->setIdentifier(static::ACCESS_TOKEN_IDENTIFIER);
        $agenticCommerceAccessTokenEntity->setIssuer(AgenticCommerceHelper::ISSUER);
        $agenticCommerceAccessTokenEntity->setAudience(AgenticCommerceHelper::RESOURCE_URI);
        $agenticCommerceAccessTokenEntity->setExpiryDateTime(new DateTimeImmutable(static::TOKEN_LIFETIME));
        $agenticCommerceAccessTokenEntity->setPrivateKey(new CryptKey($this->generatePrivateKey(), null, false));

        foreach ($scopeIdentifiers as $scopeIdentifier) {
            $agenticCommerceScopeEntity = new AgenticCommerceScopeEntity();
            $agenticCommerceScopeEntity->setIdentifier($scopeIdentifier);
            $agenticCommerceAccessTokenEntity->addScope($agenticCommerceScopeEntity);
        }

        return $agenticCommerceAccessTokenEntity;
    }

    protected function createRefreshTokenEntity(): AgenticCommerceRefreshTokenEntity
    {
        $agenticCommerceRefreshTokenEntity = new AgenticCommerceRefreshTokenEntity();
        $agenticCommerceRefreshTokenEntity->setIdentifier(static::REFRESH_TOKEN_IDENTIFIER);
        $agenticCommerceRefreshTokenEntity->setExpiryDateTime(new DateTimeImmutable(static::TOKEN_LIFETIME));

        return $agenticCommerceRefreshTokenEntity;
    }

    /**
     * @return array<string, mixed>
     */
    protected function readResponseParameters(ResponseInterface $response): array
    {
        return json_decode((string)$response->getBody(), true, flags: JSON_THROW_ON_ERROR);
    }

    protected function generatePrivateKey(): string
    {
        $rsaKey = openssl_pkey_new([
            'private_key_bits' => static::RSA_KEY_BITS,
            'private_key_type' => OPENSSL_KEYTYPE_RSA,
        ]);

        if ($rsaKey === false) {
            $this->fail('An RSA key could not be generated.');
        }

        openssl_pkey_export($rsaKey, $privateKey);

        return $privateKey;
    }
}
