<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeatureTest\Zed\AgenticCommerce\Communication\Plugin\AgenticCommerce;

use Codeception\Test\Unit;
use SprykerFeature\Zed\AgenticCommerce\Communication\Plugin\AgenticCommerce\AgenticCommerceOrderScopeProviderPlugin;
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
 * @group AgenticCommerceOrderScopeProviderPluginTest
 * Add your own group annotations below this line
 */
class AgenticCommerceOrderScopeProviderPluginTest extends Unit
{
    protected AgenticCommerceCommunicationTester $tester;

    public function testGivenTheOrderScopeProviderWhenScopesAreReadThenOnlyTheOrderReadScopeIsDeclaredWithItsGlossaryKey(): void
    {
        // Arrange
        $agenticCommerceOrderScopeProviderPlugin = new AgenticCommerceOrderScopeProviderPlugin();

        // Act
        $scopeTransfers = $agenticCommerceOrderScopeProviderPlugin->getScopes();

        // Assert
        $glossaryKeysByScope = $this->tester->getGlossaryKeysByScopeName($scopeTransfers);
        $this->assertSame([
            'order:read' => 'agentic_commerce.scope.order.read',
        ], $glossaryKeysByScope);
    }
}
