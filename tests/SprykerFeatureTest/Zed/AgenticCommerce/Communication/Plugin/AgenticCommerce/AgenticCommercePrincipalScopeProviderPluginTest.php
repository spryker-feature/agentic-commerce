<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeatureTest\Zed\AgenticCommerce\Communication\Plugin\AgenticCommerce;

use Codeception\Test\Unit;
use SprykerFeature\Zed\AgenticCommerce\Communication\Plugin\AgenticCommerce\AgenticCommercePrincipalScopeProviderPlugin;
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
 * @group AgenticCommercePrincipalScopeProviderPluginTest
 * Add your own group annotations below this line
 */
class AgenticCommercePrincipalScopeProviderPluginTest extends Unit
{
    protected AgenticCommerceCommunicationTester $tester;

    public function testGivenThePrincipalScopeProviderWhenScopesAreReadThenOnlyThePrincipalReadScopeIsDeclaredWithItsGlossaryKey(): void
    {
        // Arrange
        $agenticCommercePrincipalScopeProviderPlugin = new AgenticCommercePrincipalScopeProviderPlugin();

        // Act
        $scopeTransfers = $agenticCommercePrincipalScopeProviderPlugin->getScopes();

        // Assert
        $glossaryKeysByScope = $this->tester->getGlossaryKeysByScopeName($scopeTransfers);
        $this->assertSame([
            'agentic-commerce:principal-read' => 'agentic_commerce.scope.agentic-commerce.principal-read',
        ], $glossaryKeysByScope);
    }
}
