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
use Orm\Zed\AgenticCommerce\Persistence\SpyAgenticCommerceConsentQuery;
use SprykerFeature\Shared\AgenticCommerce\AgenticCommerceConfig;
use SprykerFeature\Zed\AgenticCommerce\Business\Token\League\AgenticCommerceAccessTokenEntity;
use SprykerFeature\Zed\AgenticCommerce\Business\Token\League\AgenticCommerceRefreshTokenEntity;
use SprykerFeatureTest\Zed\AgenticCommerce\AgenticCommerceBusinessTester;

/**
 * Auto-generated group annotations
 *
 * @group SprykerFeatureTest
 * @group Zed
 * @group AgenticCommerce
 * @group Business
 * @group Token
 * @group RefreshTokenWriterTest
 * Add your own group annotations below this line
 */
class RefreshTokenWriterTest extends Unit
{
    protected const string RANDOM_PART = 'random-part';

    protected const string ROTATED_RANDOM_PART = 'rotated-random-part';

    protected const string SECOND_ROTATED_RANDOM_PART = 'second-rotated-random-part';

    protected const int REFRESH_TOKEN_IDENTIFIER_COLUMN_LENGTH = 128;

    protected const string UNKNOWN_CONSENT_UUID = '00000000-0000-0000-0000-000000000000';

    protected AgenticCommerceBusinessTester $tester;

    public function testGivenTwoRotationsOfTheSameRefreshTokenWhenPersistedThenOnlyTheFirstSucceeds(): void
    {
        // Arrange
        [$agenticCommerceConsentTransfer, $refreshTokenIdentifier] = $this->haveConsentHoldingRefreshToken();
        $refreshTokenWriter = $this->tester->getFactory()->createRefreshTokenWriter();
        $firstRotatedRefreshTokenEntity = new AgenticCommerceRefreshTokenEntity();
        $firstRotatedRefreshTokenEntity->setIdentifier($this->buildRefreshTokenIdentifier($agenticCommerceConsentTransfer, static::ROTATED_RANDOM_PART));
        $secondRotatedRefreshTokenEntity = new AgenticCommerceRefreshTokenEntity();
        $secondRotatedRefreshTokenEntity->setIdentifier($this->buildRefreshTokenIdentifier($agenticCommerceConsentTransfer, static::SECOND_ROTATED_RANDOM_PART));

        // Act
        $isFirstRotationPersisted = $refreshTokenWriter->persistRotatedRefreshToken($firstRotatedRefreshTokenEntity, $refreshTokenIdentifier);
        $isSecondRotationPersisted = $refreshTokenWriter->persistRotatedRefreshToken($secondRotatedRefreshTokenEntity, $refreshTokenIdentifier);

        // Assert
        $this->assertTrue($isFirstRotationPersisted);
        $this->assertFalse($isSecondRotationPersisted);
        $this->assertSame(
            $firstRotatedRefreshTokenEntity->getIdentifier(),
            $this->tester->findConsentByUuid($agenticCommerceConsentTransfer->getUuidOrFail())->getRefreshTokenIdentifier(),
        );
    }

    public function testGivenAConsentWithoutARefreshTokenWhenTheFirstRefreshTokenIsPersistedThenTheConsentHoldsIt(): void
    {
        // Arrange
        $agenticCommerceConsentTransfer = $this->tester->haveAgenticCommerceConsent();
        $refreshTokenWriter = $this->tester->getFactory()->createRefreshTokenWriter();
        $refreshTokenEntity = new AgenticCommerceRefreshTokenEntity();
        $refreshTokenEntity->setIdentifier($this->buildRefreshTokenIdentifier($agenticCommerceConsentTransfer, static::RANDOM_PART));

        // Act
        $isPersisted = $refreshTokenWriter->persistRotatedRefreshToken($refreshTokenEntity, null);

        // Assert
        $this->assertTrue($isPersisted);
        $this->assertSame(
            $refreshTokenEntity->getIdentifier(),
            $this->tester->findConsentByUuid($agenticCommerceConsentTransfer->getUuidOrFail())->getRefreshTokenIdentifier(),
        );
    }

    public function testGivenAConsentWhenCreatingARefreshTokenThenItsIdentifierStartsWithTheConsentUuidAndFitsTheRefreshTokenIdentifierColumn(): void
    {
        // Arrange
        $agenticCommerceConsentTransfer = $this->tester->haveAgenticCommerceConsent();

        // Act
        $refreshTokenEntity = $this->tester->getFactory()->createRefreshTokenWriter()->createRefreshToken(
            $agenticCommerceConsentTransfer->getUuidOrFail(),
            new DateTimeImmutable(),
            new AgenticCommerceAccessTokenEntity(),
        );

        // Assert
        $refreshTokenIdentifier = (string)$refreshTokenEntity->getIdentifier();
        $this->assertStringStartsWith(sprintf('%s%s', $agenticCommerceConsentTransfer->getUuidOrFail(), AgenticCommerceConfig::REFRESH_TOKEN_IDENTIFIER_SEPARATOR), $refreshTokenIdentifier);
        $this->assertLessThanOrEqual(static::REFRESH_TOKEN_IDENTIFIER_COLUMN_LENGTH, strlen($refreshTokenIdentifier));
    }

    /**
     * @dataProvider refreshTokenIdentifierOfNoConsentDataProvider
     */
    public function testGivenARefreshTokenIdentifierThatNamesNoConsentWhenPersistedThenItIsNotPersisted(string $refreshTokenIdentifier): void
    {
        // Arrange
        $refreshTokenEntity = new AgenticCommerceRefreshTokenEntity();
        $refreshTokenEntity->setIdentifier($refreshTokenIdentifier);

        // Act
        $isPersisted = $this->tester->getFactory()->createRefreshTokenWriter()->persistRotatedRefreshToken($refreshTokenEntity, null);

        // Assert
        $this->assertFalse($isPersisted);
    }

    /**
     * @return array<string, array{string}>
     */
    public function refreshTokenIdentifierOfNoConsentDataProvider(): array
    {
        return [
            'identifier without the separator' => [static::RANDOM_PART],
            'identifier of an unknown consent' => [sprintf('%s%s%s', static::UNKNOWN_CONSENT_UUID, AgenticCommerceConfig::REFRESH_TOKEN_IDENTIFIER_SEPARATOR, static::RANDOM_PART)],
        ];
    }

    /**
     * @return array{\Generated\Shared\Transfer\AgenticCommerceConsentTransfer, string}
     */
    protected function haveConsentHoldingRefreshToken(): array
    {
        $consentTransfer = $this->tester->haveAgenticCommerceConsent();
        $refreshTokenIdentifier = $this->buildRefreshTokenIdentifier($consentTransfer, static::RANDOM_PART);
        SpyAgenticCommerceConsentQuery::create()
            ->filterByUuid($consentTransfer->getUuidOrFail())
            ->update(['RefreshTokenIdentifier' => $refreshTokenIdentifier]);

        return [$consentTransfer, $refreshTokenIdentifier];
    }

    protected function buildRefreshTokenIdentifier(AgenticCommerceConsentTransfer $agenticCommerceConsentTransfer, string $randomPart): string
    {
        return sprintf('%s%s%s', $agenticCommerceConsentTransfer->getUuidOrFail(), AgenticCommerceConfig::REFRESH_TOKEN_IDENTIFIER_SEPARATOR, $randomPart);
    }
}
