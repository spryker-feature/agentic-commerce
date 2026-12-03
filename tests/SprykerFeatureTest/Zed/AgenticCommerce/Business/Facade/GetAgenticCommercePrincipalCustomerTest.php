<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeatureTest\Zed\AgenticCommerce\Business\Facade;

use Codeception\Test\Unit;
use Generated\Shared\Transfer\AgenticCommercePrincipalCustomerRequestTransfer;
use Spryker\Zed\CompanyBusinessUnit\Communication\Plugin\CompanyUser\CompanyBusinessUnitHydratePlugin;
use Spryker\Zed\CompanyUser\Business\CompanyUserFacade;
use Spryker\Zed\CompanyUser\CompanyUserDependencyProvider;
use SprykerFeature\Shared\AgenticCommerce\AgenticCommerceConfig;
use SprykerFeature\Zed\AgenticCommerce\AgenticCommerceDependencyProvider;
use SprykerFeatureTest\Zed\AgenticCommerce\AgenticCommerceBusinessTester;
use SprykerFeatureTest\Zed\AgenticCommerce\Plugin\FakePrincipalResolverPlugin;

/**
 * Auto-generated group annotations
 *
 * @group SprykerFeatureTest
 * @group Zed
 * @group AgenticCommerce
 * @group Business
 * @group Facade
 * @group GetAgenticCommercePrincipalCustomerTest
 * Add your own group annotations below this line
 */
class GetAgenticCommercePrincipalCustomerTest extends Unit
{
    protected AgenticCommerceBusinessTester $tester;

    protected function _before(): void
    {
        $this->tester->setPrincipalResolverPlugins([
            new FakePrincipalResolverPlugin(AgenticCommerceConfig::PRINCIPAL_TYPE_COMPANY_USER, []),
            new FakePrincipalResolverPlugin(AgenticCommerceConfig::PRINCIPAL_TYPE_CUSTOMER, []),
        ]);
        $this->setCompanyUserFacadeWithBusinessUnitHydration();
    }

    public function testGivenACompanyUserPrincipalWhenReadingThePrincipalCustomerThenTheCustomerCarriesTheCompanyUserWithBusinessUnit(): void
    {
        // Arrange
        $companyUserTransfer = $this->tester->haveCompanyUserWithBusinessUnit();
        $requestTransfer = (new AgenticCommercePrincipalCustomerRequestTransfer())
            ->setPrincipalType(AgenticCommerceConfig::PRINCIPAL_TYPE_COMPANY_USER)
            ->setPrincipalReference($companyUserTransfer->getUuidOrFail())
            ->setCustomerReference($companyUserTransfer->getCustomerOrFail()->getCustomerReferenceOrFail());

        // Act
        $responseTransfer = $this->tester->getFacade()->getAgenticCommercePrincipalCustomer($requestTransfer);

        // Assert
        $this->assertTrue($responseTransfer->getIsActive());
        $resolvedCompanyUserTransfer = $responseTransfer->getCustomerOrFail()->getCompanyUserTransferOrFail();
        $this->assertSame($companyUserTransfer->getUuid(), $resolvedCompanyUserTransfer->getUuid());
        $this->assertSame($companyUserTransfer->getIdCompanyUser(), $resolvedCompanyUserTransfer->getIdCompanyUser());
        $this->assertSame(
            $companyUserTransfer->getFkCompanyBusinessUnit(),
            $resolvedCompanyUserTransfer->getCompanyBusinessUnitOrFail()->getIdCompanyBusinessUnit(),
        );
    }

    public function testGivenACompanyUserPrincipalWhenReadingThePrincipalCustomerThenTheCompanyUserCarriesNoCustomer(): void
    {
        // Arrange
        $companyUserTransfer = $this->tester->haveCompanyUserWithBusinessUnit();
        $requestTransfer = (new AgenticCommercePrincipalCustomerRequestTransfer())
            ->setPrincipalType(AgenticCommerceConfig::PRINCIPAL_TYPE_COMPANY_USER)
            ->setPrincipalReference($companyUserTransfer->getUuidOrFail())
            ->setCustomerReference($companyUserTransfer->getCustomerOrFail()->getCustomerReferenceOrFail());

        // Act
        $responseTransfer = $this->tester->getFacade()->getAgenticCommercePrincipalCustomer($requestTransfer);

        // Assert
        $this->assertNull($responseTransfer->getCustomerOrFail()->getCompanyUserTransferOrFail()->getCustomer());
    }

    public function testGivenACustomerPrincipalWhenReadingThePrincipalCustomerThenNoCompanyUserIsSet(): void
    {
        // Arrange
        $customerTransfer = $this->tester->haveCustomer();
        $requestTransfer = (new AgenticCommercePrincipalCustomerRequestTransfer())
            ->setPrincipalType(AgenticCommerceConfig::PRINCIPAL_TYPE_CUSTOMER)
            ->setPrincipalReference($customerTransfer->getCustomerReferenceOrFail())
            ->setCustomerReference($customerTransfer->getCustomerReferenceOrFail());

        // Act
        $responseTransfer = $this->tester->getFacade()->getAgenticCommercePrincipalCustomer($requestTransfer);

        // Assert
        $this->assertNull($responseTransfer->getCustomerOrFail()->getCompanyUserTransfer());
    }

    public function testGivenACustomerPrincipalWhenReadingThePrincipalCustomerThenOnlyTheIdentifyingFieldsAreReturned(): void
    {
        // Arrange
        $customerTransfer = $this->tester->haveCustomer();
        $requestTransfer = (new AgenticCommercePrincipalCustomerRequestTransfer())
            ->setPrincipalType(AgenticCommerceConfig::PRINCIPAL_TYPE_CUSTOMER)
            ->setPrincipalReference($customerTransfer->getCustomerReferenceOrFail())
            ->setCustomerReference($customerTransfer->getCustomerReferenceOrFail());

        // Act
        $responseTransfer = $this->tester->getFacade()->getAgenticCommercePrincipalCustomer($requestTransfer);

        // Assert
        $resolvedCustomerTransfer = $responseTransfer->getCustomerOrFail();
        $this->assertSame($customerTransfer->getIdCustomer(), $resolvedCustomerTransfer->getIdCustomer());
        $this->assertSame($customerTransfer->getCustomerReference(), $resolvedCustomerTransfer->getCustomerReference());
        $this->assertNull($resolvedCustomerTransfer->getPassword());
    }

    public function testGivenAnInactiveCompanyUserPrincipalWhenReadingThePrincipalCustomerThenTheResponseIsInactiveWithoutCustomer(): void
    {
        // Arrange
        $this->tester->setPrincipalResolverPlugins([
            new FakePrincipalResolverPlugin(AgenticCommerceConfig::PRINCIPAL_TYPE_COMPANY_USER, [], false),
        ]);
        $customerTransfer = $this->tester->haveCustomer();
        $companyUserTransfer = $this->tester->haveCompanyUserForCustomer($customerTransfer, false);
        $requestTransfer = (new AgenticCommercePrincipalCustomerRequestTransfer())
            ->setPrincipalType(AgenticCommerceConfig::PRINCIPAL_TYPE_COMPANY_USER)
            ->setPrincipalReference($companyUserTransfer->getUuidOrFail())
            ->setCustomerReference($customerTransfer->getCustomerReferenceOrFail());

        // Act
        $responseTransfer = $this->tester->getFacade()->getAgenticCommercePrincipalCustomer($requestTransfer);

        // Assert
        $this->assertFalse($responseTransfer->getIsActive());
        $this->assertNull($responseTransfer->getCustomer());
    }

    protected function setCompanyUserFacadeWithBusinessUnitHydration(): void
    {
        $this->tester->setDependency(CompanyUserDependencyProvider::PLUGINS_COMPANY_USER_HYDRATE, [new CompanyBusinessUnitHydratePlugin()]);
        $this->tester->setDependency(AgenticCommerceDependencyProvider::FACADE_COMPANY_USER, new CompanyUserFacade());
    }
}
