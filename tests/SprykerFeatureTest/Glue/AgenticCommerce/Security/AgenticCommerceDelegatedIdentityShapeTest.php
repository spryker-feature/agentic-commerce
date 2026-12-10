<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeatureTest\Glue\AgenticCommerce\Security;

use Codeception\Test\Unit;
use SprykerFeatureTest\Glue\AgenticCommerce\AgenticCommerceGlueTester;

/**
 * Auto-generated group annotations
 *
 * @group SprykerFeatureTest
 * @group Glue
 * @group AgenticCommerce
 * @group Security
 * @group AgenticCommerceDelegatedIdentityShapeTest
 * Add your own group annotations below this line
 */
class AgenticCommerceDelegatedIdentityShapeTest extends Unit
{
    protected AgenticCommerceGlueTester $tester;

    public function testGivenACustomerPrincipalWhenTheDelegatedIdentityIsBuiltThenItsIdentifierHasTheStorefrontCustomerKeysAndRoleCustomer(): void
    {
        // Arrange
        $customerTransfer = $this->tester->haveCustomer();
        $request = $this->tester->createRequestWithDelegatedToken('/agentic-commerce/principals', scopes: ['agentic-commerce:principal-read'], customer: $customerTransfer);

        // Act
        $delegatedIdentity = $this->tester->authenticateDelegatedIdentity($request);

        // Assert
        $userIdentifierClaims = json_decode($delegatedIdentity->getUserIdentifier(), true, 512, JSON_THROW_ON_ERROR);
        $this->assertSame($customerTransfer->getCustomerReference(), $userIdentifierClaims['customer_reference']);
        $this->assertSame($customerTransfer->getIdCustomer(), (int)$userIdentifierClaims['id_customer']);
        $this->assertArrayNotHasKey('id_company_user', $userIdentifierClaims);
        $this->assertContains('ROLE_CUSTOMER', $delegatedIdentity->getRoles());
        $this->assertContains('ROLE_AGENTIC_COMMERCE', $delegatedIdentity->getRoles());
        $this->assertContains('ROLE_SCOPE_AGENTIC__COMMERCE_PRINCIPAL__READ', $delegatedIdentity->getRoles());
    }

    public function testGivenACompanyUserPrincipalWhenTheDelegatedIdentityIsBuiltThenItsIdentifierCarriesTheCompanyUserUuidAndItHasRoleCompanyUser(): void
    {
        // Arrange
        $companyUserTransfer = $this->tester->haveCompanyUserWithBusinessUnit();
        $request = $this->tester->createRequestWithDelegatedToken('/agentic-commerce/principals', scopes: ['agentic-commerce:principal-read'], customer: $companyUserTransfer->getCustomerOrFail(), companyUser: $companyUserTransfer);

        // Act
        $delegatedIdentity = $this->tester->authenticateDelegatedIdentity($request);

        // Assert
        $userIdentifierClaims = json_decode($delegatedIdentity->getUserIdentifier(), true, 512, JSON_THROW_ON_ERROR);
        $this->assertSame($companyUserTransfer->getUuid(), $userIdentifierClaims['id_company_user']);
        $this->assertContains('ROLE_CUSTOMER', $delegatedIdentity->getRoles());
        $this->assertContains('ROLE_COMPANY_USER', $delegatedIdentity->getRoles());
    }
}
