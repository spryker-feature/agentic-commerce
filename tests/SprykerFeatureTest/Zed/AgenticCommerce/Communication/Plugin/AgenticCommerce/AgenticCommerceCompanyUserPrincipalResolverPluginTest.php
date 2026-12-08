<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeatureTest\Zed\AgenticCommerce\Communication\Plugin\AgenticCommerce;

use Codeception\Test\Unit;
use Generated\Shared\Transfer\AgenticCommercePrincipalTransfer;
use Generated\Shared\Transfer\CompanyBusinessUnitTransfer;
use Generated\Shared\Transfer\CompanyTransfer;
use Generated\Shared\Transfer\OauthUserTransfer;
use Spryker\Zed\CompanyBusinessUnit\Communication\Plugin\CompanyUser\CompanyBusinessUnitHydratePlugin;
use Spryker\Zed\CompanyUser\Business\CompanyUserFacade;
use Spryker\Zed\CompanyUser\CompanyUserDependencyProvider;
use SprykerFeature\Shared\AgenticCommerce\AgenticCommerceConfig;
use SprykerFeature\Zed\AgenticCommerce\AgenticCommerceDependencyProvider;
use SprykerFeature\Zed\AgenticCommerce\Communication\Plugin\AgenticCommerce\AgenticCommerceCompanyUserPrincipalResolverPlugin;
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
 * @group AgenticCommerceCompanyUserPrincipalResolverPluginTest
 * Add your own group annotations below this line
 */
class AgenticCommerceCompanyUserPrincipalResolverPluginTest extends Unit
{
    protected const string COMPANY_NAME = 'Agentic Commerce Test Company';

    protected const string BUSINESS_UNIT_NAME = 'Agentic Commerce Test Business Unit';

    protected AgenticCommerceCommunicationTester $tester;

    public function testGivenTheCompanyUserPluginWhenGettingThePrincipalTypeThenTheCompanyUserPrincipalTypeIsReturned(): void
    {
        // Arrange
        $agenticCommerceCompanyUserPrincipalResolverPlugin = new AgenticCommerceCompanyUserPrincipalResolverPlugin();

        // Act
        $principalType = $agenticCommerceCompanyUserPrincipalResolverPlugin->getPrincipalType();

        // Assert
        $this->assertSame(AgenticCommerceConfig::PRINCIPAL_TYPE_COMPANY_USER, $principalType);
    }

    public function testGivenACustomerWithOneActiveAndOneInactiveCompanyUserWhenGettingCandidatesThenOnlyTheActiveOneIsReturned(): void
    {
        // Arrange
        $customerTransfer = $this->tester->haveCustomer();
        $activeCompanyUserTransfer = $this->tester->haveCompanyUserForCustomer($customerTransfer, true);
        $this->tester->haveCompanyUserForCustomer($customerTransfer, false);

        // Act
        $principalCollectionTransfer = (new AgenticCommerceCompanyUserPrincipalResolverPlugin())->getPrincipalCandidates($customerTransfer);

        // Assert
        $this->assertCount(1, $principalCollectionTransfer->getPrincipals());
        $principalTransfer = $principalCollectionTransfer->getPrincipals()->offsetGet(0);
        $this->assertSame(AgenticCommerceConfig::PRINCIPAL_TYPE_COMPANY_USER, $principalTransfer->getPrincipalType());
        $this->assertSame($activeCompanyUserTransfer->getUuid(), $principalTransfer->getPrincipalReference());
        $this->assertSame($customerTransfer->getCustomerReference(), $principalTransfer->getCustomerReference());
    }

    public function testGivenACompanyUserInABusinessUnitWhenGettingCandidatesThenTheDisplayNameIsTheCompanyNameFollowedByTheBusinessUnitName(): void
    {
        // Arrange
        $this->setCompanyUserFacadeWithBusinessUnitHydration();
        $customerTransfer = $this->tester->haveCustomer();
        $this->tester->haveCompanyUserForCustomer(
            $customerTransfer,
            true,
            [CompanyTransfer::NAME => static::COMPANY_NAME],
            [CompanyBusinessUnitTransfer::NAME => static::BUSINESS_UNIT_NAME],
        );

        // Act
        $principalCollectionTransfer = (new AgenticCommerceCompanyUserPrincipalResolverPlugin())->getPrincipalCandidates($customerTransfer);

        // Assert
        $this->assertSame(
            sprintf('%s, %s', static::COMPANY_NAME, static::BUSINESS_UNIT_NAME),
            $principalCollectionTransfer->getPrincipals()->offsetGet(0)->getDisplayName(),
        );
    }

    public function testGivenACompanyUserWithoutABusinessUnitWhenGettingCandidatesThenTheDisplayNameIsTheCompanyName(): void
    {
        // Arrange
        $this->tester->setDependency(CompanyUserDependencyProvider::PLUGINS_COMPANY_USER_HYDRATE, []);
        $this->tester->setDependency(AgenticCommerceDependencyProvider::FACADE_COMPANY_USER, new CompanyUserFacade());
        $customerTransfer = $this->tester->haveCustomer();
        $this->tester->haveCompanyUserForCustomer($customerTransfer, true, [CompanyTransfer::NAME => static::COMPANY_NAME]);

        // Act
        $principalCollectionTransfer = (new AgenticCommerceCompanyUserPrincipalResolverPlugin())->getPrincipalCandidates($customerTransfer);

        // Assert
        $this->assertSame(static::COMPANY_NAME, $principalCollectionTransfer->getPrincipals()->offsetGet(0)->getDisplayName());
    }

    public function testGivenACustomerWithoutCompanyUsersWhenGettingCandidatesThenNoPrincipalIsReturned(): void
    {
        // Arrange
        $customerTransfer = $this->tester->haveCustomer();

        // Act
        $principalCollectionTransfer = (new AgenticCommerceCompanyUserPrincipalResolverPlugin())->getPrincipalCandidates($customerTransfer);

        // Assert
        $this->assertCount(0, $principalCollectionTransfer->getPrincipals());
    }

    public function testGivenACompanyUserOfAnotherCustomerWhenBuildingTheCompanyUserIdentifierThenNullIsReturned(): void
    {
        // Arrange
        $foreignCompanyUserTransfer = $this->tester->haveCompanyUserForCustomer($this->tester->haveCustomer(), true);
        $principalTransfer = (new AgenticCommercePrincipalTransfer())
            ->setPrincipalType(AgenticCommerceConfig::PRINCIPAL_TYPE_COMPANY_USER)
            ->setPrincipalReference($foreignCompanyUserTransfer->getUuidOrFail())
            ->setCustomerReference($this->tester->haveCustomer()->getCustomerReferenceOrFail());

        // Act
        $companyUserIdentifier = (new AgenticCommerceCompanyUserPrincipalResolverPlugin())->buildPrincipalIdentifier($principalTransfer);

        // Assert
        $this->assertNull($companyUserIdentifier);
    }

    public function testGivenAnUnknownCompanyUserWhenBuildingTheCompanyUserIdentifierThenNullIsReturned(): void
    {
        // Arrange
        $principalTransfer = (new AgenticCommercePrincipalTransfer())
            ->setPrincipalType(AgenticCommerceConfig::PRINCIPAL_TYPE_COMPANY_USER)
            ->setPrincipalReference('00000000-0000-0000-0000-000000000000')
            ->setCustomerReference($this->tester->haveCustomer()->getCustomerReferenceOrFail());

        // Act
        $companyUserIdentifier = (new AgenticCommerceCompanyUserPrincipalResolverPlugin())->buildPrincipalIdentifier($principalTransfer);

        // Assert
        $this->assertNull($companyUserIdentifier);
    }

    public function testGivenACompanyUserPrincipalWhenBuildingTheCompanyUserIdentifierThenItEqualsTheOauthCompanyUserIdentifier(): void
    {
        // Arrange
        $customerTransfer = $this->tester->haveCustomer();
        $companyUserTransfer = $this->tester->haveCompanyUserForCustomer($customerTransfer, true);
        $principalTransfer = $this->tester->createCompanyUserPrincipal($customerTransfer, $companyUserTransfer);

        // Act
        $companyUserIdentifier = (new AgenticCommerceCompanyUserPrincipalResolverPlugin())->buildPrincipalIdentifier($principalTransfer);

        // Assert
        $expectedCompanyUserIdentifier = $this->tester->getLocator()->oauthCompanyUser()->facade()
            ->getOauthCompanyUser((new OauthUserTransfer())->setCustomerReference($customerTransfer->getCustomerReferenceOrFail())->setIdCompanyUser($companyUserTransfer->getUuidOrFail()))
            ->getUserIdentifier();
        $this->assertNotNull($expectedCompanyUserIdentifier);
        $this->assertSame($expectedCompanyUserIdentifier, $companyUserIdentifier);
    }

    public function testGivenAnInactiveCompanyUserWhenBuildingTheCompanyUserIdentifierThenNullIsReturned(): void
    {
        // Arrange
        $customerTransfer = $this->tester->haveCustomer();
        $principalTransfer = $this->tester->createCompanyUserPrincipal($customerTransfer, $this->tester->haveCompanyUserForCustomer($customerTransfer, false));

        // Act
        $companyUserIdentifier = (new AgenticCommerceCompanyUserPrincipalResolverPlugin())->buildPrincipalIdentifier($principalTransfer);

        // Assert
        $this->assertNull($companyUserIdentifier);
    }

    public function testGivenAnActiveCompanyUserOfTheCustomerWhenCheckingThePrincipalThenItIsActive(): void
    {
        // Arrange
        $customerTransfer = $this->tester->haveCustomer();
        $principalTransfer = $this->tester->createCompanyUserPrincipal($customerTransfer, $this->tester->haveCompanyUserForCustomer($customerTransfer, true));

        // Act
        $isPrincipalActive = (new AgenticCommerceCompanyUserPrincipalResolverPlugin())->isPrincipalActive($principalTransfer);

        // Assert
        $this->assertTrue($isPrincipalActive);
    }

    public function testGivenAnInactiveCompanyUserWhenCheckingThePrincipalThenItIsInactive(): void
    {
        // Arrange
        $customerTransfer = $this->tester->haveCustomer();
        $principalTransfer = $this->tester->createCompanyUserPrincipal($customerTransfer, $this->tester->haveCompanyUserForCustomer($customerTransfer, false));

        // Act
        $isPrincipalActive = (new AgenticCommerceCompanyUserPrincipalResolverPlugin())->isPrincipalActive($principalTransfer);

        // Assert
        $this->assertFalse($isPrincipalActive);
    }

    public function testGivenACompanyUserOfAnotherCustomerWhenCheckingThePrincipalThenItIsInactive(): void
    {
        // Arrange
        $foreignCompanyUserTransfer = $this->tester->haveCompanyUserForCustomer($this->tester->haveCustomer(), true);
        $principalTransfer = $this->tester->createCompanyUserPrincipal($this->tester->haveCustomer(), $foreignCompanyUserTransfer);

        // Act
        $isPrincipalActive = (new AgenticCommerceCompanyUserPrincipalResolverPlugin())->isPrincipalActive($principalTransfer);

        // Assert
        $this->assertFalse($isPrincipalActive);
    }

    public function testGivenACompanyUserOfADeactivatedCompanyWhenCheckingThePrincipalThenItIsInactive(): void
    {
        // Arrange
        [$companyUserTransfer] = $this->tester->haveCompanyUserWithConsent();
        $principalTransfer = $this->tester->createCompanyUserPrincipalFor($companyUserTransfer);
        $this->tester->deactivateCompanyOf($companyUserTransfer);

        // Act
        $isPrincipalActive = (new AgenticCommerceCompanyUserPrincipalResolverPlugin())->isPrincipalActive($principalTransfer);

        // Assert
        $this->assertFalse($isPrincipalActive);
    }

    public function testGivenACompanyUserOfACompanyThatIsNotApprovedWhenCheckingThePrincipalThenItIsInactive(): void
    {
        // Arrange
        [$companyUserTransfer] = $this->tester->haveCompanyUserWithConsent();
        $principalTransfer = $this->tester->createCompanyUserPrincipalFor($companyUserTransfer);
        $this->tester->makeCompanyOfNotApproved($companyUserTransfer);

        // Act
        $isPrincipalActive = (new AgenticCommerceCompanyUserPrincipalResolverPlugin())->isPrincipalActive($principalTransfer);

        // Assert
        $this->assertFalse($isPrincipalActive);
    }

    public function testGivenACompanyUserOfACompanyThatIsNotApprovedWhenBuildingTheCompanyUserIdentifierThenNullIsReturned(): void
    {
        // Arrange
        [$companyUserTransfer] = $this->tester->haveCompanyUserWithConsent();
        $principalTransfer = $this->tester->createCompanyUserPrincipalFor($companyUserTransfer);
        $this->tester->makeCompanyOfNotApproved($companyUserTransfer);

        // Act
        $companyUserIdentifier = (new AgenticCommerceCompanyUserPrincipalResolverPlugin())->buildPrincipalIdentifier($principalTransfer);

        // Assert
        $this->assertNull($companyUserIdentifier);
    }

    public function testGivenACustomerWhoseOnlyCompanyUserBelongsToACompanyThatIsNotApprovedWhenGettingCandidatesThenNoPrincipalIsReturned(): void
    {
        // Arrange
        $customerTransfer = $this->tester->haveCustomer();
        $this->tester->makeCompanyOfNotApproved($this->tester->haveCompanyUserForCustomer($customerTransfer, true));

        // Act
        $principalCollectionTransfer = (new AgenticCommerceCompanyUserPrincipalResolverPlugin())->getPrincipalCandidates($customerTransfer);

        // Assert
        $this->assertCount(0, $principalCollectionTransfer->getPrincipals());
    }

    protected function setCompanyUserFacadeWithBusinessUnitHydration(): void
    {
        $this->tester->setDependency(CompanyUserDependencyProvider::PLUGINS_COMPANY_USER_HYDRATE, [new CompanyBusinessUnitHydratePlugin()]);
        $this->tester->setDependency(AgenticCommerceDependencyProvider::FACADE_COMPANY_USER, new CompanyUserFacade());
    }
}
