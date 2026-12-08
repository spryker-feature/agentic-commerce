<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeatureTest\Zed\AgenticCommerce\Communication\Plugin\AgenticCommerce;

use Codeception\Test\Unit;
use SprykerFeature\Zed\AgenticCommerce\Communication\Plugin\AgenticCommerce\AgenticCommerceCartScopeProviderPlugin;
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
 * @group AgenticCommerceCartScopeProviderPluginTest
 * Add your own group annotations below this line
 */
class AgenticCommerceCartScopeProviderPluginTest extends Unit
{
    protected AgenticCommerceCommunicationTester $tester;

    public function testGivenTheCartScopeProviderWhenScopesAreReadThenTheCartReadAndCartWriteScopesAreDeclaredWithTheirGlossaryKeys(): void
    {
        // Arrange
        $agenticCommerceCartScopeProviderPlugin = new AgenticCommerceCartScopeProviderPlugin();

        // Act
        $scopeTransfers = $agenticCommerceCartScopeProviderPlugin->getScopes();

        // Assert
        $glossaryKeysByScope = $this->tester->getGlossaryKeysByScopeName($scopeTransfers);
        $this->assertSame([
            'cart:read' => 'agentic_commerce.scope.cart.read',
            'cart:write' => 'agentic_commerce.scope.cart.write',
        ], $glossaryKeysByScope);
    }
}
