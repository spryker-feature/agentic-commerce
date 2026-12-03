<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeatureTest\Zed\AgenticCommerce\Business\Token;

use Codeception\Test\Unit;
use Generated\Shared\Transfer\AgenticCommerceConsentTransfer;
use League\OAuth2\Server\Exception\OAuthServerException;
use SprykerFeature\Shared\AgenticCommerce\AgenticCommerceConfig;
use SprykerFeature\Zed\AgenticCommerce\Business\Consent\ConsentCacheInvalidatorInterface;
use SprykerFeatureTest\Shared\AgenticCommerce\Helper\AgenticCommerceHelper;
use SprykerFeatureTest\Zed\AgenticCommerce\AgenticCommerceBusinessTester;
use SprykerFeatureTest\Zed\AgenticCommerce\Plugin\FakeAuthorizationDetailsAwareConstraintPlugin;
use SprykerFeatureTest\Zed\AgenticCommerce\Plugin\FakeScopeFilterPlugin;

/**
 * Auto-generated group annotations
 *
 * @group SprykerFeatureTest
 * @group Zed
 * @group AgenticCommerce
 * @group Business
 * @group Token
 * @group RefreshTokenScopeResolverTest
 * Add your own group annotations below this line
 */
class RefreshTokenScopeResolverTest extends Unit
{
    protected const string NOT_HELD_SCOPE = 'test:scope-not-held';

    protected const string LIMIT_VALUE = '100';

    protected const string ERROR_INVALID_SCOPE = 'invalid_scope';

    protected AgenticCommerceBusinessTester $tester;

    public function testGivenAHeldScopeTheFiltersNowRemoveWhenResolvingThenTheCachedConsentCheckIsInvalidated(): void
    {
        // Arrange
        $agenticCommerceConsentTransfer = $this->tester->haveAgenticCommerceConsent([
            AgenticCommerceConsentTransfer::GRANTED_SCOPES => [AgenticCommerceHelper::TEST_SCOPE_A, AgenticCommerceHelper::TEST_SCOPE_B],
        ]);
        $this->tester->setScopeFilterPlugins([
            new FakeScopeFilterPlugin([AgenticCommerceHelper::TEST_SCOPE_B]),
        ]);
        $consentCacheInvalidatorMock = $this->createMock(ConsentCacheInvalidatorInterface::class);
        $consentCacheInvalidatorMock->expects($this->once())
            ->method('invalidateConsents')
            ->with($this->callback(fn (array $agenticCommerceConsentTransfers): bool => count($agenticCommerceConsentTransfers) === 1 && $agenticCommerceConsentTransfers[0]->getUuid() === $agenticCommerceConsentTransfer->getUuidOrFail()));
        $this->tester->mockFactoryMethod('createConsentCacheInvalidator', $consentCacheInvalidatorMock);

        // Act
        $tokenScopes = $this->tester->getFactory()->createRefreshTokenScopeResolver()->resolveTokenScopes(
            [],
            $this->tester->findConsentByUuid($agenticCommerceConsentTransfer->getUuidOrFail()),
        );

        // Assert
        $this->assertSame([AgenticCommerceHelper::TEST_SCOPE_A], $tokenScopes);
    }

    /**
     * @dataProvider resolvableScopeRequestDataProvider
     *
     * @param list<string> $requestedScopes
     * @param list<string> $expectedTokenScopes
     */
    public function testGivenAConsentNothingNarrowsWhenResolvingARequestThenTheTokenScopesAreTheRequestedSubsetAndNoNarrowingIsWritten(
        array $requestedScopes,
        array $expectedTokenScopes
    ): void {
        // Arrange
        $agenticCommerceConsentTransfer = $this->haveConsentWithScopesAAndB();

        // Act
        $tokenScopes = $this->resolveTokenScopes($requestedScopes, $agenticCommerceConsentTransfer);

        // Assert
        $this->assertSame($expectedTokenScopes, $tokenScopes);
        $this->assertNotContains(AgenticCommerceConfig::CONSENT_EVENT_SCOPES_NARROWED, $this->tester->getConsentEventNames($agenticCommerceConsentTransfer->getUuidOrFail()));
        $this->assertSame(
            [AgenticCommerceHelper::TEST_SCOPE_A, AgenticCommerceHelper::TEST_SCOPE_B],
            array_values($this->tester->findConsentByUuid($agenticCommerceConsentTransfer->getUuidOrFail())->getGrantedScopes()),
        );
    }

    /**
     * @return array<string, array{list<string>, list<string>}>
     */
    public function resolvableScopeRequestDataProvider(): array
    {
        return [
            'no scopes requested' => [[], [AgenticCommerceHelper::TEST_SCOPE_A, AgenticCommerceHelper::TEST_SCOPE_B]],
            'a subset requested' => [[AgenticCommerceHelper::TEST_SCOPE_B], [AgenticCommerceHelper::TEST_SCOPE_B]],
            'an identity scope requested with a held scope' => [
                [AgenticCommerceConfig::SCOPE_IDENTITY_CUSTOMER, AgenticCommerceHelper::TEST_SCOPE_A],
                [AgenticCommerceHelper::TEST_SCOPE_A],
            ],
        ];
    }

    /**
     * @dataProvider unresolvableScopeRequestDataProvider
     *
     * @param list<string> $removedScopes
     * @param list<string> $requestedScopes
     */
    public function testGivenAScopeRequestThatLeavesNoUsableScopeWhenResolvingThenAnInvalidScopeErrorIsThrown(
        array $removedScopes,
        array $requestedScopes
    ): void {
        // Arrange
        $agenticCommerceConsentTransfer = $this->haveConsentWithScopesAAndB();
        $this->tester->setScopeFilterPlugins([new FakeScopeFilterPlugin($removedScopes)]);
        $oauthServerException = null;

        // Act
        try {
            $this->resolveTokenScopes($requestedScopes, $agenticCommerceConsentTransfer);
        } catch (OAuthServerException $oauthServerException) {
        }

        // Assert
        $this->assertInstanceOf(OAuthServerException::class, $oauthServerException);
        $this->assertSame(static::ERROR_INVALID_SCOPE, $oauthServerException->getErrorType());
    }

    /**
     * @return array<string, array{list<string>, list<string>}>
     */
    public function unresolvableScopeRequestDataProvider(): array
    {
        return [
            'every held scope narrowed away' => [[AgenticCommerceHelper::TEST_SCOPE_A, AgenticCommerceHelper::TEST_SCOPE_B], []],
            'a scope the consent does not hold requested' => [[], [static::NOT_HELD_SCOPE]],
            'only a narrowed away scope requested' => [[AgenticCommerceHelper::TEST_SCOPE_B], [AgenticCommerceHelper::TEST_SCOPE_B]],
            'only an identity scope requested' => [[], [AgenticCommerceConfig::SCOPE_IDENTITY_CUSTOMER]],
        ];
    }

    public function testGivenAHeldScopeTheFiltersNowRemoveWhenResolvingThenTheConsentKeepsTheNarrowedScopesLosesTheInapplicableConstraintAndRecordsTheNarrowing(): void
    {
        // Arrange
        $agenticCommerceConsentTransfer = $this->haveConsentWithScopesAAndB();
        $this->tester->setScopeFilterPlugins([new FakeScopeFilterPlugin([AgenticCommerceHelper::TEST_SCOPE_B])]);
        $this->tester->setConsentConstraintPlugins([new FakeAuthorizationDetailsAwareConstraintPlugin(false)]);
        $this->tester->haveAgenticCommerceConsentConstraint($agenticCommerceConsentTransfer, FakeAuthorizationDetailsAwareConstraintPlugin::TYPE, [
            FakeAuthorizationDetailsAwareConstraintPlugin::VALUE_KEY_LIMIT => static::LIMIT_VALUE,
        ]);

        // Act
        $tokenScopes = $this->resolveTokenScopes([], $agenticCommerceConsentTransfer);

        // Assert
        $this->assertSame([AgenticCommerceHelper::TEST_SCOPE_A], $tokenScopes);
        $storedConsentTransfer = $this->tester->findConsentByUuid($agenticCommerceConsentTransfer->getUuidOrFail());
        $this->assertSame([AgenticCommerceHelper::TEST_SCOPE_A], array_values($storedConsentTransfer->getGrantedScopes()));
        $this->assertSame(0, $this->tester->countConsentConstraintRows($agenticCommerceConsentTransfer->getIdAgenticCommerceConsentOrFail()));
        $this->assertSame(AgenticCommerceConfig::CONSENT_EVENT_SCOPES_NARROWED, $this->tester->getLastConsentEvent($agenticCommerceConsentTransfer->getUuidOrFail())->getEventOrFail());
    }

    protected function haveConsentWithScopesAAndB(): AgenticCommerceConsentTransfer
    {
        $agenticCommerceConsentTransfer = $this->tester->haveAgenticCommerceConsent([
            AgenticCommerceConsentTransfer::GRANTED_SCOPES => [AgenticCommerceHelper::TEST_SCOPE_A, AgenticCommerceHelper::TEST_SCOPE_B],
        ]);

        return $this->tester->findConsentByUuid($agenticCommerceConsentTransfer->getUuidOrFail());
    }

    /**
     * @param list<string> $requestedScopes
     *
     * @return list<string>
     */
    protected function resolveTokenScopes(array $requestedScopes, AgenticCommerceConsentTransfer $agenticCommerceConsentTransfer): array
    {
        return $this->tester->getFactory()->createRefreshTokenScopeResolver()->resolveTokenScopes($requestedScopes, $agenticCommerceConsentTransfer);
    }
}
