<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeatureTest\Glue\AgenticCommerce\Security;

use Codeception\Test\Unit;
use Spryker\ApiPlatform\EventSubscriber\IdentityRequestSubscriber;
use Spryker\ApiPlatform\Security\Resolver\IdentityResolver;
use SprykerFeatureTest\Glue\AgenticCommerce\AgenticCommerceGlueTester;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\HttpKernelInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorage;

/**
 * Auto-generated group annotations
 *
 * @group SprykerFeatureTest
 * @group Glue
 * @group AgenticCommerce
 * @group Security
 * @group IdentityRequestSubscriberDelegatedTokenTest
 * Add your own group annotations below this line
 */
class IdentityRequestSubscriberDelegatedTokenTest extends Unit
{
    protected const string PATH_CARTS = '/carts';

    protected const string SCOPE_CART_READ = 'cart:read';

    protected AgenticCommerceGlueTester $tester;

    public function testGivenADelegatedTokenOnAMainRouteWhenTheIdentitySubscriberRunsThenNoIdentityClaimsAreSet(): void
    {
        // Arrange
        $request = $this->tester->createRequestWithDelegatedToken(static::PATH_CARTS, scopes: [static::SCOPE_CART_READ]);
        $identityRequestSubscriber = new IdentityRequestSubscriber(new IdentityResolver(new TokenStorage()), $this->tester->getLocator()->oauth()->client());

        // Act
        $identityRequestSubscriber->onKernelRequest(new RequestEvent($this->createStub(HttpKernelInterface::class), $request, HttpKernelInterface::MAIN_REQUEST));

        // Assert
        $this->assertFalse($request->attributes->has(IdentityRequestSubscriber::ATTRIBUTE_OAUTH_IDENTITY_CLAIMS));
    }
}
