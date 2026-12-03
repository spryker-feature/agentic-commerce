<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeatureTest\Zed\AgenticCommerce\Communication\Plugin\Oauth;

use Codeception\Test\Unit;
use DateInterval;
use Generated\Shared\Transfer\OauthGrantTypeConfigurationTransfer;
use SprykerFeature\Shared\AgenticCommerce\AgenticCommerceConfig as SharedAgenticCommerceConfig;
use SprykerFeature\Shared\AgenticCommerce\AgenticCommerceConstants;
use SprykerFeature\Zed\AgenticCommerce\Business\Token\AgenticCommerceAuthorizationCodeGrantType;
use SprykerFeature\Zed\AgenticCommerce\Communication\Plugin\Oauth\AgenticCommerceAuthorizationCodeOauthGrantTypeBuilderPlugin;
use SprykerFeatureTest\Zed\AgenticCommerce\AgenticCommerceCommunicationTester;

/**
 * Auto-generated group annotations
 *
 * @group SprykerFeatureTest
 * @group Zed
 * @group AgenticCommerce
 * @group Communication
 * @group Plugin
 * @group Oauth
 * @group AgenticCommerceAuthorizationCodeOauthGrantTypeBuilderPluginTest
 * Add your own group annotations below this line
 */
class AgenticCommerceAuthorizationCodeOauthGrantTypeBuilderPluginTest extends Unit
{
    protected const string REFRESH_TOKEN_ENCRYPTION_KEY = 'refresh-token-encryption-key-for-tests';

    protected const string REFRESH_TOKEN_TIME_TO_LIVE = 'P1M';

    protected const int RSA_KEY_BITS = 2048;

    protected AgenticCommerceCommunicationTester $tester;

    public function testGivenTheDelegatedAccessKeysWhenTheGrantIsBuiltThenTheDelegatedAccessAuthorizationCodeGrantTypeIsReturned(): void
    {
        // Arrange
        $this->tester->setConfig(AgenticCommerceConstants::PRIVATE_KEY, $this->generatePrivateKey());
        $this->tester->setConfig(AgenticCommerceConstants::REFRESH_TOKEN_ENCRYPTION_KEY, static::REFRESH_TOKEN_ENCRYPTION_KEY);

        // Act
        $grantType = (new AgenticCommerceAuthorizationCodeOauthGrantTypeBuilderPlugin())->buildGrant(
            new OauthGrantTypeConfigurationTransfer(),
            new DateInterval(static::REFRESH_TOKEN_TIME_TO_LIVE),
        );

        // Assert
        $this->assertInstanceOf(AgenticCommerceAuthorizationCodeGrantType::class, $grantType);
        $this->assertSame(SharedAgenticCommerceConfig::GRANT_TYPE_AUTHORIZATION_CODE, $grantType->getIdentifier());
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
