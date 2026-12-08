<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeatureTest\Zed\AgenticCommerce\Communication\Plugin\AgenticCommerce;

use Codeception\Test\Unit;
use SprykerFeature\Zed\AgenticCommerce\Communication\Plugin\AgenticCommerce\AgenticCommerceCompanyScopeProviderPlugin;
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
 * @group AgenticCommerceCompanyScopeProviderPluginTest
 * Add your own group annotations below this line
 */
class AgenticCommerceCompanyScopeProviderPluginTest extends Unit
{
    protected AgenticCommerceCommunicationTester $tester;

    public function testGivenTheCompanyScopeProviderWhenScopesAreReadThenOnlyTheCompanyReadScopeIsDeclaredWithItsGlossaryKey(): void
    {
        // Arrange
        $agenticCommerceCompanyScopeProviderPlugin = new AgenticCommerceCompanyScopeProviderPlugin();

        // Act
        $scopeTransfers = $agenticCommerceCompanyScopeProviderPlugin->getScopes();

        // Assert
        $glossaryKeysByScope = $this->tester->getGlossaryKeysByScopeName($scopeTransfers);
        $this->assertSame([
            'company:read' => 'agentic_commerce.scope.company.read',
        ], $glossaryKeysByScope);
    }
}
