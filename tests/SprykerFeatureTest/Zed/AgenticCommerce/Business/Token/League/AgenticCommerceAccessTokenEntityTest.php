<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeatureTest\Zed\AgenticCommerce\Business\Token\League;

use Codeception\Test\Unit;
use DateTimeImmutable;
use League\OAuth2\Server\CryptKey;
use Spryker\Zed\Oauth\Business\Model\League\Entities\ClientEntity;
use SprykerFeature\Zed\AgenticCommerce\Business\Token\League\AgenticCommerceAccessTokenEntity;

/**
 * Auto-generated group annotations
 *
 * @group SprykerFeatureTest
 * @group Zed
 * @group AgenticCommerce
 * @group Business
 * @group Token
 * @group League
 * @group AgenticCommerceAccessTokenEntityTest
 * Add your own group annotations below this line
 */
class AgenticCommerceAccessTokenEntityTest extends Unit
{
    protected const string CLIENT_IDENTIFIER = 'https://agent.example.com/client-metadata.json';

    protected const string USER_IDENTIFIER = 'customer-reference';

    protected const string ACCESS_TOKEN_IDENTIFIER = 'access-token-identifier';

    protected const string ISSUER = 'http://glue-storefront.eu.spryker.local';

    protected const string AUDIENCE = self::ISSUER . '/agentic-commerce';

    protected const string TOKEN_LIFETIME = '+1 hour';

    protected const string JWT_PART_SEPARATOR = '.';

    protected const int JWT_PART_COUNT = 3;

    protected const int RSA_KEY_BITS = 2048;

    public function testToStringReturnsSignedJwtThatEqualsTheStringCast(): void
    {
        // Arrange
        $agenticCommerceAccessTokenEntity = $this->createAccessTokenEntity();

        // Act
        $token = $agenticCommerceAccessTokenEntity->toString();

        // Assert
        $this->assertCount(static::JWT_PART_COUNT, explode(static::JWT_PART_SEPARATOR, $token));
        $this->assertSame((string)$agenticCommerceAccessTokenEntity, $token);
    }

    protected function createAccessTokenEntity(): AgenticCommerceAccessTokenEntity
    {
        $clientEntity = new ClientEntity();
        $clientEntity->setIdentifier(static::CLIENT_IDENTIFIER);

        $agenticCommerceAccessTokenEntity = new AgenticCommerceAccessTokenEntity();
        $agenticCommerceAccessTokenEntity->setClient($clientEntity);
        $agenticCommerceAccessTokenEntity->setUserIdentifier(static::USER_IDENTIFIER);
        $agenticCommerceAccessTokenEntity->setIdentifier(static::ACCESS_TOKEN_IDENTIFIER);
        $agenticCommerceAccessTokenEntity->setIssuer(static::ISSUER);
        $agenticCommerceAccessTokenEntity->setAudience(static::AUDIENCE);
        $agenticCommerceAccessTokenEntity->setExpiryDateTime(new DateTimeImmutable(static::TOKEN_LIFETIME));
        $agenticCommerceAccessTokenEntity->setIssuedAt(new DateTimeImmutable());
        $agenticCommerceAccessTokenEntity->setPrivateKey(new CryptKey($this->generatePrivateKey(), null, false));

        return $agenticCommerceAccessTokenEntity;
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
