<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeatureTest\Zed\AgenticCommerce\Business\Facade;

use Codeception\Test\Unit;
use Generated\Shared\Transfer\AgenticCommerceAuthorizationDetailsTypeCriteriaTransfer;
use SprykerFeature\Shared\AgenticCommerce\AgenticCommerceConfig;
use SprykerFeatureTest\Zed\AgenticCommerce\AgenticCommerceBusinessTester;
use SprykerFeatureTest\Zed\AgenticCommerce\Plugin\FakeAuthorizationDetailsAwareConstraintPlugin;

/**
 * Auto-generated group annotations
 *
 * @group SprykerFeatureTest
 * @group Zed
 * @group AgenticCommerce
 * @group Business
 * @group Facade
 * @group GetAgenticCommerceAuthorizationDetailsTypeCollectionTest
 * Add your own group annotations below this line
 */
class GetAgenticCommerceAuthorizationDetailsTypeCollectionTest extends Unit
{
    protected AgenticCommerceBusinessTester $tester;

    public function testGivenAnAuthorizationDetailsAwareAndAPlainConstraintPluginWhenTheTypesAreReadThenOnlyTheAwarePluginsTypeIsReturned(): void
    {
        // Arrange
        $this->tester->setConsentConstraintPlugins([
            new FakeAuthorizationDetailsAwareConstraintPlugin(),
            $this->tester->createConstraintPlugin(AgenticCommerceConfig::CONSTRAINT_TYPE_ORDER_TOTAL_LIMIT, isApplicable: true, isRequired: false),
        ]);

        // Act
        $authorizationDetailsTypeCollectionTransfer = $this->tester->getFacade()->getAgenticCommerceAuthorizationDetailsTypeCollection(
            new AgenticCommerceAuthorizationDetailsTypeCriteriaTransfer(),
        );

        // Assert
        $this->assertSame(
            [FakeAuthorizationDetailsAwareConstraintPlugin::AUTHORIZATION_DETAILS_TYPE],
            $authorizationDetailsTypeCollectionTransfer->getAuthorizationDetailsTypes(),
        );
    }
}
