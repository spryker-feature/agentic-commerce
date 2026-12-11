<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeatureTest\Zed\AgenticCommerce\Business\Key;

use Codeception\Test\Unit;
use Spryker\Shared\Oauth\OauthConstants;
use SprykerFeature\Shared\AgenticCommerce\AgenticCommerceConstants;
use SprykerFeature\Shared\AgenticCommerce\Exception\AgenticCommerceConfigurationException;
use SprykerFeature\Zed\AgenticCommerce\AgenticCommerceConfig;
use SprykerFeature\Zed\AgenticCommerce\Business\Key\StorefrontKeySeparationValidator;
use SprykerFeatureTest\Zed\AgenticCommerce\AgenticCommerceBusinessTester;

/**
 * Auto-generated group annotations
 *
 * @group SprykerFeatureTest
 * @group Zed
 * @group AgenticCommerce
 * @group Business
 * @group Key
 * @group StorefrontKeySeparationValidatorTest
 * Add your own group annotations below this line
 */
class StorefrontKeySeparationValidatorTest extends Unit
{
    protected const string REFRESH_TOKEN_ENCRYPTION_KEY = 'refresh-token-encryption-key-for-tests';

    protected const string STOREFRONT_ENCRYPTION_KEY = 'storefront-encryption-key-for-tests';

    protected const int RSA_KEY_BITS = 2048;

    protected const string FILE_PATH_PREFIX = 'file://';

    protected const string KEY_FILE_PREFIX = 'storefront-public-key-';

    protected const string MISSING_KEY_FILE_NAME = '/storefront-public-key-that-does-not-exist.pem';

    protected const string UNREADABLE_KEY = 'not-a-key';

    protected const string UNPARSABLE_PUBLIC_KEY = "-----BEGIN PUBLIC KEY-----\nbm90LWEta2V5\n-----END PUBLIC KEY-----\n";

    protected const string PEM_ARMOR_PATTERN = '/-----[^-]+-----|\s/';

    protected const string PKCS1_PUBLIC_KEY_PEM_FORMAT = "-----BEGIN RSA PUBLIC KEY-----\n%s-----END RSA PUBLIC KEY-----\n";

    protected const int PEM_LINE_LENGTH = 64;

    protected const string EXCEPTION_MESSAGE_KEY_PAIRS_EQUAL = '/key pair equals the storefront OAuth key pair/';

    protected const string EXCEPTION_MESSAGE_STOREFRONT_KEY_UNPARSABLE = '/storefront OAuth public key is configured but cannot be parsed/';

    protected const string EXCEPTION_MESSAGE_PRIVATE_KEY_UNREADABLE = '/delegated access private key is not a readable PEM/';

    protected const string EXCEPTION_MESSAGE_KEY_FILE_UNUSABLE = '/public key file ".*" is configured but missing, unreadable or empty/';

    protected const int RSA_2048_SUBJECT_PUBLIC_KEY_INFO_PREFIX_BYTES = 24;

    /**
     * @var list<string>
     */
    protected array $keyFilePaths = [];

    protected AgenticCommerceBusinessTester $tester;

    public function testGivenDelegatedAccessKeysOfTheirOwnWhenTheKeysAreCheckedThenNoExceptionIsThrown(): void
    {
        // Arrange
        [$delegatedAccessPrivateKey] = $this->generateKeyPair();
        [, $storefrontPublicKey] = $this->generateKeyPair();
        $this->setKeys($delegatedAccessPrivateKey, $storefrontPublicKey, static::REFRESH_TOKEN_ENCRYPTION_KEY);

        // Act
        $this->createStorefrontKeySeparationValidator()->assertKeyPairDiffersFromStorefront();
        $this->createStorefrontKeySeparationValidator()->assertRefreshTokenEncryptionKeyDiffersFromStorefront();

        // Assert
        $this->addToAssertionCount(1);
    }

    public function testGivenTheDelegatedAccessKeyPairEqualToTheStorefrontKeyPairWhenTheKeysAreCheckedThenAConfigurationExceptionIsThrown(): void
    {
        // Arrange
        [$privateKey, $publicKey] = $this->generateKeyPair();
        $this->setKeys($privateKey, $publicKey, static::REFRESH_TOKEN_ENCRYPTION_KEY);

        // Assert
        $this->expectException(AgenticCommerceConfigurationException::class);

        // Act
        $this->createStorefrontKeySeparationValidator()->assertKeyPairDiffersFromStorefront();
    }

    public function testGivenTheRefreshTokenEncryptionKeyEqualToTheStorefrontEncryptionKeyWhenTheKeysAreCheckedThenAConfigurationExceptionIsThrown(): void
    {
        // Arrange
        [$delegatedAccessPrivateKey] = $this->generateKeyPair();
        [, $storefrontPublicKey] = $this->generateKeyPair();
        $this->setKeys($delegatedAccessPrivateKey, $storefrontPublicKey, static::STOREFRONT_ENCRYPTION_KEY);

        // Assert
        $this->expectException(AgenticCommerceConfigurationException::class);

        // Act
        $this->createStorefrontKeySeparationValidator()->assertRefreshTokenEncryptionKeyDiffersFromStorefront();
    }

    public function testGivenNoStorefrontPublicKeyWhenTheKeysAreCheckedThenTheKeyPairCheckIsSkipped(): void
    {
        // Arrange
        $this->setKeys(static::UNREADABLE_KEY, '', static::REFRESH_TOKEN_ENCRYPTION_KEY);

        // Act
        $this->createStorefrontKeySeparationValidator()->assertKeyPairDiffersFromStorefront();

        // Assert
        $this->addToAssertionCount(1);
    }

    public function testGivenAStorefrontPublicKeyThatCannotBeParsedWhenTheKeysAreCheckedThenAConfigurationExceptionIsThrown(): void
    {
        // Arrange
        [$delegatedAccessPrivateKey] = $this->generateKeyPair();
        $this->setKeys($delegatedAccessPrivateKey, static::UNPARSABLE_PUBLIC_KEY, static::REFRESH_TOKEN_ENCRYPTION_KEY);

        // Assert
        $this->expectException(AgenticCommerceConfigurationException::class);
        $this->expectExceptionMessageMatches(static::EXCEPTION_MESSAGE_STOREFRONT_KEY_UNPARSABLE);

        // Act
        $this->createStorefrontKeySeparationValidator()->assertKeyPairDiffersFromStorefront();
    }

    public function testGivenADelegatedAccessPrivateKeyThatCannotBeReadWhenTheKeysAreCheckedThenAConfigurationExceptionIsThrown(): void
    {
        // Arrange
        [, $storefrontPublicKey] = $this->generateKeyPair();
        $this->setKeys(static::UNREADABLE_KEY, $storefrontPublicKey, static::REFRESH_TOKEN_ENCRYPTION_KEY);

        // Assert
        $this->expectException(AgenticCommerceConfigurationException::class);
        $this->expectExceptionMessageMatches(static::EXCEPTION_MESSAGE_PRIVATE_KEY_UNREADABLE);

        // Act
        $this->createStorefrontKeySeparationValidator()->assertKeyPairDiffersFromStorefront();
    }

    public function testGivenTheStorefrontPublicKeyOfTheDelegatedKeyPairInPkcs1FormWhenTheKeysAreCheckedThenAConfigurationExceptionIsThrown(): void
    {
        // Arrange
        [$privateKey, $publicKey] = $this->generateKeyPair();
        $this->setKeys($privateKey, $this->convertToPkcs1PublicKey($publicKey), static::REFRESH_TOKEN_ENCRYPTION_KEY);

        // Assert
        $this->expectException(AgenticCommerceConfigurationException::class);
        $this->expectExceptionMessageMatches(static::EXCEPTION_MESSAGE_KEY_PAIRS_EQUAL);

        // Act
        $this->createStorefrontKeySeparationValidator()->assertKeyPairDiffersFromStorefront();
    }

    /**
     * @dataProvider storefrontPublicKeyFileReferenceDataProvider
     */
    public function testGivenTheStorefrontPublicKeyOfTheDelegatedKeyPairAsAFileReferenceWhenTheKeysAreCheckedThenAConfigurationExceptionIsThrown(
        string $filePathPrefix
    ): void {
        // Arrange
        [$privateKey, $publicKey] = $this->generateKeyPair();
        $this->setKeys($privateKey, $filePathPrefix . $this->haveKeyFile($publicKey), static::REFRESH_TOKEN_ENCRYPTION_KEY);

        // Assert
        $this->expectException(AgenticCommerceConfigurationException::class);
        $this->expectExceptionMessageMatches(static::EXCEPTION_MESSAGE_KEY_PAIRS_EQUAL);

        // Act
        $this->createStorefrontKeySeparationValidator()->assertKeyPairDiffersFromStorefront();
    }

    /**
     * @return array<string, array{string}>
     */
    public function storefrontPublicKeyFileReferenceDataProvider(): array
    {
        return [
            'plain file path' => [''],
            'file path with the file scheme' => [static::FILE_PATH_PREFIX],
        ];
    }

    public function testGivenAnotherStorefrontPublicKeyAsAFileReferenceWhenTheKeysAreCheckedThenNoExceptionIsThrown(): void
    {
        // Arrange
        [$delegatedAccessPrivateKey] = $this->generateKeyPair();
        [, $storefrontPublicKey] = $this->generateKeyPair();
        $this->setKeys($delegatedAccessPrivateKey, static::FILE_PATH_PREFIX . $this->haveKeyFile($storefrontPublicKey), static::REFRESH_TOKEN_ENCRYPTION_KEY);

        // Act
        $this->createStorefrontKeySeparationValidator()->assertKeyPairDiffersFromStorefront();

        // Assert
        $this->addToAssertionCount(1);
    }

    /**
     * @dataProvider unusableStorefrontPublicKeyFileDataProvider
     */
    public function testGivenAStorefrontPublicKeyFileThatIsMissingOrEmptyWhenTheKeysAreCheckedThenAConfigurationExceptionIsThrown(bool $isFileCreated): void
    {
        // Arrange
        [$delegatedAccessPrivateKey] = $this->generateKeyPair();
        $keyFilePath = $isFileCreated ? $this->haveKeyFile('') : sys_get_temp_dir() . static::MISSING_KEY_FILE_NAME;
        $this->setKeys($delegatedAccessPrivateKey, $keyFilePath, static::REFRESH_TOKEN_ENCRYPTION_KEY);

        // Assert
        $this->expectException(AgenticCommerceConfigurationException::class);
        $this->expectExceptionMessageMatches(static::EXCEPTION_MESSAGE_KEY_FILE_UNUSABLE);

        // Act
        $this->createStorefrontKeySeparationValidator()->assertKeyPairDiffersFromStorefront();
    }

    /**
     * @return array<string, array{bool}>
     */
    public function unusableStorefrontPublicKeyFileDataProvider(): array
    {
        return [
            'missing file' => [false],
            'empty file' => [true],
        ];
    }

    protected function _after(): void
    {
        foreach ($this->keyFilePaths as $keyFilePath) {
            if (is_file($keyFilePath)) {
                unlink($keyFilePath);
            }
        }

        parent::_after();
    }

    protected function haveKeyFile(string $keyContents): string
    {
        $keyFilePath = (string)tempnam(sys_get_temp_dir(), static::KEY_FILE_PREFIX);
        file_put_contents($keyFilePath, $keyContents);
        $this->keyFilePaths[] = $keyFilePath;

        return $keyFilePath;
    }

    protected function convertToPkcs1PublicKey(string $subjectPublicKeyInfoPem): string
    {
        $subjectPublicKeyInfo = (string)base64_decode((string)preg_replace(static::PEM_ARMOR_PATTERN, '', $subjectPublicKeyInfoPem), true);

        return sprintf(
            static::PKCS1_PUBLIC_KEY_PEM_FORMAT,
            chunk_split(base64_encode(substr($subjectPublicKeyInfo, static::RSA_2048_SUBJECT_PUBLIC_KEY_INFO_PREFIX_BYTES)), static::PEM_LINE_LENGTH, "\n"),
        );
    }

    protected function setKeys(string $delegatedAccessPrivateKey, string $storefrontPublicKey, string $refreshTokenEncryptionKey): void
    {
        $this->tester->setConfig(AgenticCommerceConstants::PRIVATE_KEY, $delegatedAccessPrivateKey);
        $this->tester->setConfig(OauthConstants::PUBLIC_KEY_PATH, $storefrontPublicKey);
        $this->tester->setConfig(AgenticCommerceConstants::REFRESH_TOKEN_ENCRYPTION_KEY, $refreshTokenEncryptionKey);
        $this->tester->setConfig(OauthConstants::ENCRYPTION_KEY, static::STOREFRONT_ENCRYPTION_KEY);
    }

    protected function createStorefrontKeySeparationValidator(): StorefrontKeySeparationValidator
    {
        return new StorefrontKeySeparationValidator(new AgenticCommerceConfig());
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
