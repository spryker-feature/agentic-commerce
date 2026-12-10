<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeatureTest\Glue\AgenticCommerce\Security;

use Codeception\Test\Unit;
use Generated\Shared\Transfer\AgenticCommerceAccessTokenTransfer;
use Generated\Shared\Transfer\AgenticCommerceConsentTransfer;
use SprykerFeature\Glue\AgenticCommerce\Security\AgenticCommerceDelegatedIdentity;
use SprykerFeature\Glue\AgenticCommerce\Security\AgenticCommerceDelegatedIdentityProvider;
use Symfony\Component\Security\Core\Exception\UnsupportedUserException;
use Symfony\Component\Security\Core\Exception\UserNotFoundException;
use Symfony\Component\Security\Core\User\InMemoryUser;

/**
 * Auto-generated group annotations
 *
 * @group SprykerFeatureTest
 * @group Glue
 * @group AgenticCommerce
 * @group Security
 * @group AgenticCommerceDelegatedIdentityProviderTest
 * Add your own group annotations below this line
 */
class AgenticCommerceDelegatedIdentityProviderTest extends Unit
{
    public function testGivenAnIdentifierWhenLoadingTheUserThenNoUserIsLoadedBecauseTheFirewallIsStateless(): void
    {
        // Arrange
        $agenticCommerceDelegatedIdentityProvider = new AgenticCommerceDelegatedIdentityProvider();

        // Assert
        $this->expectException(UserNotFoundException::class);

        // Act
        $agenticCommerceDelegatedIdentityProvider->loadUserByIdentifier('token-identifier');
    }

    public function testGivenAUserOfAnotherKindWhenRefreshingThenTheUserIsRefused(): void
    {
        // Arrange
        $agenticCommerceDelegatedIdentityProvider = new AgenticCommerceDelegatedIdentityProvider();

        // Assert
        $this->expectException(UnsupportedUserException::class);

        // Act
        $agenticCommerceDelegatedIdentityProvider->refreshUser(new InMemoryUser('user', null));
    }

    public function testGivenADelegatedIdentityWhenRefreshingThenTheSameUserIsReturned(): void
    {
        // Arrange
        $agenticCommerceDelegatedIdentity = new AgenticCommerceDelegatedIdentity(
            (new AgenticCommerceAccessTokenTransfer())->setSubject('subject')->setClientId('client')->setTokenIdentifier('token'),
            new AgenticCommerceConsentTransfer(),
            [],
            [],
            'mcp',
            'customer-reference',
        );

        // Act
        $refreshedUser = (new AgenticCommerceDelegatedIdentityProvider())->refreshUser($agenticCommerceDelegatedIdentity);

        // Assert
        $this->assertSame($agenticCommerceDelegatedIdentity, $refreshedUser);
    }

    public function testGivenTheDelegatedIdentityClassAndAnotherClassWhenAskingForSupportThenOnlyTheDelegatedIdentityClassIsSupported(): void
    {
        // Arrange
        $agenticCommerceDelegatedIdentityProvider = new AgenticCommerceDelegatedIdentityProvider();

        // Act
        $supportsDelegatedIdentity = $agenticCommerceDelegatedIdentityProvider->supportsClass(AgenticCommerceDelegatedIdentity::class);
        $supportsOtherUser = $agenticCommerceDelegatedIdentityProvider->supportsClass(InMemoryUser::class);

        // Assert
        $this->assertTrue($supportsDelegatedIdentity);
        $this->assertFalse($supportsOtherUser);
    }
}
