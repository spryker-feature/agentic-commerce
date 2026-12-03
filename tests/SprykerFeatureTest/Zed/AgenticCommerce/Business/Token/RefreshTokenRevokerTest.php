<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeatureTest\Zed\AgenticCommerce\Business\Token;

use Codeception\Test\Unit;
use Generated\Shared\Transfer\AgenticCommerceConsentTransfer;
use Generated\Shared\Transfer\AgenticCommerceRefreshTokenRevocationRequestTransfer;
use Psr\Log\LoggerInterface;
use SprykerFeature\Shared\AgenticCommerce\AgenticCommerceConfig;
use SprykerFeature\Zed\AgenticCommerce\Business\Consent\ConsentRevokerInterface;
use SprykerFeature\Zed\AgenticCommerce\Business\Exception\InvalidRefreshTokenException;
use SprykerFeature\Zed\AgenticCommerce\Business\Token\RefreshTokenIdentifierParser;
use SprykerFeature\Zed\AgenticCommerce\Business\Token\RefreshTokenPayloadDecoderInterface;
use SprykerFeature\Zed\AgenticCommerce\Business\Token\RefreshTokenRevoker;
use SprykerFeature\Zed\AgenticCommerce\Persistence\AgenticCommerceRepositoryInterface;

/**
 * Auto-generated group annotations
 *
 * @group SprykerFeatureTest
 * @group Zed
 * @group AgenticCommerce
 * @group Business
 * @group Token
 * @group RefreshTokenRevokerTest
 * Add your own group annotations below this line
 */
class RefreshTokenRevokerTest extends Unit
{
    protected const string TOKEN = 'encrypted-refresh-token';

    protected const string CLIENT_IDENTIFIER = 'agent-client';

    protected const string OTHER_CLIENT_IDENTIFIER = 'other-agent-client';

    protected const string CONSENT_UUID = '11111111-1111-1111-1111-111111111111';

    protected const string REFRESH_TOKEN_IDENTIFIER = '11111111-1111-1111-1111-111111111111.random-part';

    protected const string ROTATED_REFRESH_TOKEN_IDENTIFIER = '11111111-1111-1111-1111-111111111111.rotated-random-part';

    protected const string REFRESH_TOKEN_IDENTIFIER_WITHOUT_CONSENT_UUID = 'random-part';

    protected const string DECODER_ERROR = 'Token has expired';

    protected const string LOG_LEVEL_WARNING = 'warning';

    protected const string LOG_LEVEL_INFO = 'info';

    protected const string LOG_MESSAGE_TOKEN_NOT_DECODABLE = 'Refresh token revocation ignored: the token cannot be decoded for this client.';

    protected const string LOG_MESSAGE_CONSENT_UNKNOWN = 'Refresh token revocation ignored: the consent of the token is unknown.';

    protected const string LOG_MESSAGE_CONSENT_OF_ANOTHER_CLIENT = 'Refresh token revocation ignored: the consent of the token belongs to another client.';

    protected const string LOG_MESSAGE_CONSENT_NOT_ACTIVE = 'Refresh token revocation ignored: the consent of the token is no longer active.';

    protected const string LOG_MESSAGE_TOKEN_ROTATED = 'Refresh token revocation ignored: the consent no longer holds this token.';

    /**
     * @dataProvider ignoredRevocationDataProvider
     *
     * @param array<string, string|null> $expectedLogContext
     */
    public function testGivenARevocationThatIsIgnoredWhenRevokedThenOneLineIsLoggedWithTheReasonAndTheResponseIsSuccessful(
        ?string $decodedRefreshTokenIdentifier,
        ?AgenticCommerceConsentTransfer $agenticCommerceConsentTransfer,
        string $expectedLogLevel,
        string $expectedLogMessage,
        array $expectedLogContext
    ): void {
        // Arrange
        $refreshTokenPayloadDecoderMock = $this->createMock(RefreshTokenPayloadDecoderInterface::class);
        if ($decodedRefreshTokenIdentifier === null) {
            $refreshTokenPayloadDecoderMock->method('decodeRefreshTokenIdentifier')->willThrowException(new InvalidRefreshTokenException(static::DECODER_ERROR));
        } else {
            $refreshTokenPayloadDecoderMock->method('decodeRefreshTokenIdentifier')->willReturn($decodedRefreshTokenIdentifier);
        }

        $agenticCommerceRepositoryMock = $this->createMock(AgenticCommerceRepositoryInterface::class);
        $agenticCommerceRepositoryMock->method('findAgenticCommerceConsentByUuid')->willReturn($agenticCommerceConsentTransfer);

        $consentRevokerMock = $this->createMock(ConsentRevokerInterface::class);
        $consentRevokerMock->expects($this->never())->method('revokeAgenticCommerceConsentsBySystem');

        $loggerMock = $this->createMock(LoggerInterface::class);
        $loggerMock->expects($this->once())->method($expectedLogLevel)->with($expectedLogMessage, $expectedLogContext);
        $otherLogLevel = $expectedLogLevel === static::LOG_LEVEL_WARNING ? static::LOG_LEVEL_INFO : static::LOG_LEVEL_WARNING;
        $loggerMock->expects($this->never())->method($otherLogLevel);

        $refreshTokenRevoker = new RefreshTokenRevoker(
            $refreshTokenPayloadDecoderMock,
            new RefreshTokenIdentifierParser(),
            $agenticCommerceRepositoryMock,
            $consentRevokerMock,
            $loggerMock,
        );

        // Act
        $agenticCommerceRefreshTokenRevocationResponseTransfer = $refreshTokenRevoker->revokeAgenticCommerceRefreshToken(
            (new AgenticCommerceRefreshTokenRevocationRequestTransfer())
                ->setToken(static::TOKEN)
                ->setClientIdentifier(static::CLIENT_IDENTIFIER),
        );

        // Assert
        $this->assertTrue($agenticCommerceRefreshTokenRevocationResponseTransfer->getIsSuccessful());
    }

    /**
     * @return array<string, array{string|null, \Generated\Shared\Transfer\AgenticCommerceConsentTransfer|null, string, string, array<string, string|null>}>
     */
    public function ignoredRevocationDataProvider(): array
    {
        return [
            'token not decodable for this client' => [
                null,
                null,
                static::LOG_LEVEL_WARNING,
                static::LOG_MESSAGE_TOKEN_NOT_DECODABLE,
                ['client_id' => static::CLIENT_IDENTIFIER, 'reason' => static::DECODER_ERROR],
            ],
            'identifier without consent uuid' => [
                static::REFRESH_TOKEN_IDENTIFIER_WITHOUT_CONSENT_UUID,
                null,
                static::LOG_LEVEL_INFO,
                static::LOG_MESSAGE_CONSENT_UNKNOWN,
                ['client_id' => static::CLIENT_IDENTIFIER, 'consent_uuid' => null],
            ],
            'consent unknown' => [
                static::REFRESH_TOKEN_IDENTIFIER,
                null,
                static::LOG_LEVEL_INFO,
                static::LOG_MESSAGE_CONSENT_UNKNOWN,
                ['client_id' => static::CLIENT_IDENTIFIER, 'consent_uuid' => static::CONSENT_UUID],
            ],
            'consent of another client' => [
                static::REFRESH_TOKEN_IDENTIFIER,
                $this->createConsentTransfer(static::OTHER_CLIENT_IDENTIFIER, AgenticCommerceConfig::CONSENT_STATUS_ACTIVE, static::REFRESH_TOKEN_IDENTIFIER),
                static::LOG_LEVEL_WARNING,
                static::LOG_MESSAGE_CONSENT_OF_ANOTHER_CLIENT,
                ['client_id' => static::CLIENT_IDENTIFIER, 'consent_uuid' => static::CONSENT_UUID],
            ],
            'consent no longer active' => [
                static::REFRESH_TOKEN_IDENTIFIER,
                $this->createConsentTransfer(static::CLIENT_IDENTIFIER, AgenticCommerceConfig::CONSENT_STATUS_EXPIRED, static::REFRESH_TOKEN_IDENTIFIER),
                static::LOG_LEVEL_INFO,
                static::LOG_MESSAGE_CONSENT_NOT_ACTIVE,
                ['client_id' => static::CLIENT_IDENTIFIER, 'consent_uuid' => static::CONSENT_UUID, 'status' => AgenticCommerceConfig::CONSENT_STATUS_EXPIRED],
            ],
            'token rotated' => [
                static::REFRESH_TOKEN_IDENTIFIER,
                $this->createConsentTransfer(static::CLIENT_IDENTIFIER, AgenticCommerceConfig::CONSENT_STATUS_ACTIVE, static::ROTATED_REFRESH_TOKEN_IDENTIFIER),
                static::LOG_LEVEL_INFO,
                static::LOG_MESSAGE_TOKEN_ROTATED,
                ['client_id' => static::CLIENT_IDENTIFIER, 'consent_uuid' => static::CONSENT_UUID],
            ],
        ];
    }

    protected function createConsentTransfer(string $clientIdentifier, string $status, string $refreshTokenIdentifier): AgenticCommerceConsentTransfer
    {
        return (new AgenticCommerceConsentTransfer())
            ->setUuid(static::CONSENT_UUID)
            ->setClientIdentifier($clientIdentifier)
            ->setStatus($status)
            ->setRefreshTokenIdentifier($refreshTokenIdentifier);
    }
}
