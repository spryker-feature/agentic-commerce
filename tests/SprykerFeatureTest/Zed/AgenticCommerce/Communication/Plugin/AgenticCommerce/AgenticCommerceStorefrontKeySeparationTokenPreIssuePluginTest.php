<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeatureTest\Zed\AgenticCommerce\Communication\Plugin\AgenticCommerce;

use Codeception\Test\Unit;
use Generated\Shared\Transfer\AgenticCommerceConsentTransfer;
use Spryker\Shared\Oauth\OauthConstants;
use SprykerFeature\Shared\AgenticCommerce\AgenticCommerceConstants;
use SprykerFeature\Shared\AgenticCommerce\Exception\AgenticCommerceConfigurationException;
use SprykerFeature\Zed\AgenticCommerce\Communication\Plugin\AgenticCommerce\AgenticCommerceStorefrontKeySeparationTokenPreIssuePlugin;
use SprykerFeatureTest\Zed\AgenticCommerce\AgenticCommerceCommunicationTester;

/**
 * Auto-generated group annotations
 *
 * @group SprykerFeatureTest
 * @group Zed
 * @group AgenticCommerce
 * @group Communication
 * @group Plugin
 * @group AgenticCommerce
 * @group AgenticCommerceStorefrontKeySeparationTokenPreIssuePluginTest
 * Add your own group annotations below this line
 */
class AgenticCommerceStorefrontKeySeparationTokenPreIssuePluginTest extends Unit
{
    protected const int RSA_KEY_BITS = 2048;

    protected AgenticCommerceCommunicationTester $tester;

    public function testGivenDelegatedAccessKeysOfTheirOwnWhenThePluginIsExecutedThenNoExceptionIsThrown(): void
    {
        // Arrange
        [$delegatedAccessPrivateKey] = $this->generateKeyPair();
        [, $storefrontPublicKey] = $this->generateKeyPair();
        $this->setKeys($delegatedAccessPrivateKey, $storefrontPublicKey);

        // Act
        (new AgenticCommerceStorefrontKeySeparationTokenPreIssuePlugin())->preIssue(new AgenticCommerceConsentTransfer());

        // Assert
        $this->addToAssertionCount(1);
    }

    public function testGivenTheDelegatedAccessKeyPairEqualToTheStorefrontKeyPairWhenThePluginIsExecutedThenAConfigurationExceptionIsThrown(): void
    {
        // Arrange
        [$privateKey, $publicKey] = $this->generateKeyPair();
        $this->setKeys($privateKey, $publicKey);

        // Assert
        $this->expectException(AgenticCommerceConfigurationException::class);

        // Act
        (new AgenticCommerceStorefrontKeySeparationTokenPreIssuePlugin())->preIssue(new AgenticCommerceConsentTransfer());
    }

    protected function setKeys(string $delegatedAccessPrivateKey, string $storefrontPublicKey): void
    {
        $this->tester->setConfig(AgenticCommerceConstants::PRIVATE_KEY, $delegatedAccessPrivateKey);
        $this->tester->setConfig(OauthConstants::PUBLIC_KEY_PATH, $storefrontPublicKey);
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

        return [$privateKey, $keyDetails['key']];
    }
}
