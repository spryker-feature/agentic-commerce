<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeatureTest\Zed\AgenticCommerce\Communication\Plugin\AgenticCommerce;

use Codeception\Test\Unit;
use SprykerFeature\Shared\AgenticCommerce\AgenticCommerceConfig;
use SprykerFeature\Zed\AgenticCommerce\Communication\Plugin\AgenticCommerce\AgenticCommerceCustomerPrincipalResolverPlugin;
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
 * @group AgenticCommerceCustomerPrincipalResolverPluginTest
 * Add your own group annotations below this line
 */
class AgenticCommerceCustomerPrincipalResolverPluginTest extends Unit
{
    protected const string UNKNOWN_CUSTOMER_REFERENCE = 'unknown-customer-reference';

    protected AgenticCommerceCommunicationTester $tester;

    public function testGivenTheCustomerPluginWhenGettingThePrincipalTypeThenTheCustomerPrincipalTypeIsReturned(): void
    {
        // Arrange
        $agenticCommerceCustomerPrincipalResolverPlugin = new AgenticCommerceCustomerPrincipalResolverPlugin();

        // Act
        $principalType = $agenticCommerceCustomerPrincipalResolverPlugin->getPrincipalType();

        // Assert
        $this->assertSame(AgenticCommerceConfig::PRINCIPAL_TYPE_CUSTOMER, $principalType);
    }

    public function testGivenACustomerWhenGettingCandidatesThenExactlyTheCustomerIsReturned(): void
    {
        // Arrange
        $customerTransfer = $this->tester->haveAgenticCommerceCustomer();

        // Act
        $principalCollectionTransfer = (new AgenticCommerceCustomerPrincipalResolverPlugin())->getPrincipalCandidates($customerTransfer);

        // Assert
        $this->assertCount(1, $principalCollectionTransfer->getPrincipals());
        $principalTransfer = $principalCollectionTransfer->getPrincipals()->offsetGet(0);
        $this->assertSame(AgenticCommerceConfig::PRINCIPAL_TYPE_CUSTOMER, $principalTransfer->getPrincipalType());
        $this->assertSame($customerTransfer->getCustomerReference(), $principalTransfer->getPrincipalReference());
        $this->assertSame($customerTransfer->getCustomerReference(), $principalTransfer->getCustomerReference());
        $this->assertSame($customerTransfer->getFirstName() . ' ' . $customerTransfer->getLastName(), $principalTransfer->getDisplayName());
    }

    public function testGivenACustomerWhoIsAlsoACompanyUserWhenBuildingTheCustomerIdentifierThenItHoldsExactlyTheCustomerReferenceAndId(): void
    {
        // Arrange
        $customerTransfer = $this->tester->haveAgenticCommerceCustomer();
        $this->tester->haveCompanyUserForCustomer($customerTransfer);
        $principalTransfer = $this->tester->createCustomerPrincipal($customerTransfer);

        // Act
        $customerIdentifier = (new AgenticCommerceCustomerPrincipalResolverPlugin())->buildPrincipalIdentifier($principalTransfer);

        // Assert
        $this->assertSame(
            [
                'customer_reference' => $customerTransfer->getCustomerReferenceOrFail(),
                'id_customer' => $customerTransfer->getIdCustomerOrFail(),
            ],
            json_decode((string)$customerIdentifier, true),
        );
    }

    public function testGivenAPrincipalWhoseCustomerReferenceDiffersFromItsPrincipalReferenceWhenBuildingTheCustomerIdentifierThenNullIsReturned(): void
    {
        // Arrange
        $principalTransfer = $this->tester->createCustomerPrincipal($this->tester->haveAgenticCommerceCustomer())
            ->setPrincipalReference($this->tester->haveAgenticCommerceCustomer()->getCustomerReferenceOrFail());

        // Act
        $customerIdentifier = (new AgenticCommerceCustomerPrincipalResolverPlugin())->buildPrincipalIdentifier($principalTransfer);

        // Assert
        $this->assertNull($customerIdentifier);
    }

    public function testGivenAnUnknownCustomerReferenceWhenBuildingTheCustomerIdentifierThenNullIsReturned(): void
    {
        // Arrange
        $principalTransfer = $this->tester->createCustomerPrincipal($this->tester->haveAgenticCommerceCustomer())
            ->setPrincipalReference(static::UNKNOWN_CUSTOMER_REFERENCE)
            ->setCustomerReference(static::UNKNOWN_CUSTOMER_REFERENCE);

        // Act
        $customerIdentifier = (new AgenticCommerceCustomerPrincipalResolverPlugin())->buildPrincipalIdentifier($principalTransfer);

        // Assert
        $this->assertNull($customerIdentifier);
    }

    public function testGivenAnExistingCustomerWhenCheckingThePrincipalThenItIsActive(): void
    {
        // Arrange
        $principalTransfer = $this->tester->createCustomerPrincipal($this->tester->haveAgenticCommerceCustomer());

        // Act
        $isPrincipalActive = (new AgenticCommerceCustomerPrincipalResolverPlugin())->isPrincipalActive($principalTransfer);

        // Assert
        $this->assertTrue($isPrincipalActive);
    }

    public function testGivenAnAnonymizedCustomerWhenCheckingThePrincipalThenItIsInactive(): void
    {
        // Arrange
        $customerTransfer = $this->tester->haveAgenticCommerceCustomer();
        $principalTransfer = $this->tester->createCustomerPrincipal($customerTransfer);
        $this->tester->getLocator()->customer()->facade()->anonymizeCustomer($customerTransfer);

        // Act
        $isPrincipalActive = (new AgenticCommerceCustomerPrincipalResolverPlugin())->isPrincipalActive($principalTransfer);

        // Assert
        $this->assertFalse($isPrincipalActive);
    }

    public function testGivenAnAnonymizedCustomerWhenBuildingTheCustomerIdentifierThenNullIsReturned(): void
    {
        // Arrange
        $customerTransfer = $this->tester->haveAgenticCommerceCustomer();
        $principalTransfer = $this->tester->createCustomerPrincipal($customerTransfer);
        $this->tester->getLocator()->customer()->facade()->anonymizeCustomer($customerTransfer);

        // Act
        $customerIdentifier = (new AgenticCommerceCustomerPrincipalResolverPlugin())->buildPrincipalIdentifier($principalTransfer);

        // Assert
        $this->assertNull($customerIdentifier);
    }

    public function testGivenAPrincipalWhoseCustomerReferenceDiffersFromItsPrincipalReferenceWhenCheckingThePrincipalThenItIsInactive(): void
    {
        // Arrange
        $principalTransfer = $this->tester->createCustomerPrincipal($this->tester->haveAgenticCommerceCustomer())
            ->setPrincipalReference($this->tester->haveAgenticCommerceCustomer()->getCustomerReferenceOrFail());

        // Act
        $isPrincipalActive = (new AgenticCommerceCustomerPrincipalResolverPlugin())->isPrincipalActive($principalTransfer);

        // Assert
        $this->assertFalse($isPrincipalActive);
    }
}
