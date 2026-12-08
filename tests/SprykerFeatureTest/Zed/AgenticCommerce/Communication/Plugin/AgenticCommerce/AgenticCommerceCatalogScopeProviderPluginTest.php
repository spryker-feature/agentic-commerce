<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeatureTest\Zed\AgenticCommerce\Communication\Plugin\AgenticCommerce;

use Codeception\Test\Unit;
use SprykerFeature\Zed\AgenticCommerce\Communication\Plugin\AgenticCommerce\AgenticCommerceCatalogScopeProviderPlugin;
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
 * @group AgenticCommerceCatalogScopeProviderPluginTest
 * Add your own group annotations below this line
 */
class AgenticCommerceCatalogScopeProviderPluginTest extends Unit
{
    protected AgenticCommerceCommunicationTester $tester;

    public function testGivenTheCatalogScopeProviderWhenScopesAreReadThenOnlyTheCatalogReadScopeIsDeclaredWithItsGlossaryKey(): void
    {
        // Arrange
        $agenticCommerceCatalogScopeProviderPlugin = new AgenticCommerceCatalogScopeProviderPlugin();

        // Act
        $scopeTransfers = $agenticCommerceCatalogScopeProviderPlugin->getScopes();

        // Assert
        $glossaryKeysByScope = $this->tester->getGlossaryKeysByScopeName($scopeTransfers);
        $this->assertSame([
            'catalog:read' => 'agentic_commerce.scope.catalog.read',
        ], $glossaryKeysByScope);
    }
}
