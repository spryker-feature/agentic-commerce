<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeatureTest\Glue\AgenticCommerce\Security;

use Codeception\Test\Unit;
use SprykerFeature\Glue\AgenticCommerce\Security\AgenticCommerceDelegatedIdentityReader;
use SprykerFeatureTest\Glue\AgenticCommerce\AgenticCommerceGlueTester;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorage;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;
use Symfony\Component\Security\Core\User\InMemoryUser;
use Symfony\Component\Security\Core\User\UserInterface;

/**
 * Auto-generated group annotations
 *
 * @group SprykerFeatureTest
 * @group Glue
 * @group AgenticCommerce
 * @group Security
 * @group AgenticCommerceDelegatedIdentityReaderTest
 * Add your own group annotations below this line
 */
class AgenticCommerceDelegatedIdentityReaderTest extends Unit
{
    protected const string FIREWALL_NAME = 'agentic_commerce';

    protected AgenticCommerceGlueTester $tester;

    public function testGivenATokenWhoseUserIsADelegatedIdentityWhenFindingTheIdentityThenItIsReturned(): void
    {
        // Arrange
        $agenticCommerceDelegatedIdentity = $this->tester->createDelegatedIdentity();
        $agenticCommerceDelegatedIdentityReader = new AgenticCommerceDelegatedIdentityReader($this->createTokenStorageWith($agenticCommerceDelegatedIdentity));

        // Act
        $foundAgenticCommerceDelegatedIdentity = $agenticCommerceDelegatedIdentityReader->findDelegatedIdentity();

        // Assert
        $this->assertSame($agenticCommerceDelegatedIdentity, $foundAgenticCommerceDelegatedIdentity);
    }

    public function testGivenATokenOfAnotherUserTypeWhenFindingTheIdentityThenNullIsReturned(): void
    {
        // Arrange
        $agenticCommerceDelegatedIdentityReader = new AgenticCommerceDelegatedIdentityReader($this->createTokenStorageWith(new InMemoryUser('user', null)));

        // Act
        $foundAgenticCommerceDelegatedIdentity = $agenticCommerceDelegatedIdentityReader->findDelegatedIdentity();

        // Assert
        $this->assertNull($foundAgenticCommerceDelegatedIdentity);
    }

    protected function createTokenStorageWith(UserInterface $user): TokenStorage
    {
        $tokenStorage = new TokenStorage();
        $tokenStorage->setToken(new UsernamePasswordToken($user, static::FIREWALL_NAME, $user->getRoles()));

        return $tokenStorage;
    }
}
