<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeatureTest\Zed\AgenticCommerce\Business\Facade;

use Codeception\Test\Unit;
use Generated\Shared\Transfer\AgenticCommerceConsentCollectionTransfer;
use Generated\Shared\Transfer\AgenticCommerceConsentTransfer;
use SprykerFeature\Shared\AgenticCommerce\AgenticCommerceConfig;
use SprykerFeatureTest\Zed\AgenticCommerce\AgenticCommerceBusinessTester;

/**
 * Auto-generated group annotations
 *
 * @group SprykerFeatureTest
 * @group Zed
 * @group AgenticCommerce
 * @group Business
 * @group Facade
 * @group GetAgenticCommerceConsentsByCompanyTest
 * Add your own group annotations below this line
 */
class GetAgenticCommerceConsentsByCompanyTest extends Unit
{
    protected const string CLIENT_NAME_AT_CONSENT = 'Shopping Assistant';

    protected const string CLIENT_NAME_RENAMED = 'Renamed Assistant';

    protected const int READ_BATCH_SIZE_OF_ONE = 1;

    protected const int LIMIT_AMOUNT = 5000;

    protected const string CURRENCY_CODE = 'EUR';

    protected AgenticCommerceBusinessTester $tester;

    public function testGivenConsentsOfTwoCompaniesWhenReadingByCompanyThenOnlyTheFirstCompanysConsentsAreReturned(): void
    {
        // Arrange
        [$firstCompanyUserTransfer, $firstCompanyConsentTransfer] = $this->tester->haveCompanyUserWithConsent();
        $this->tester->haveCompanyUserWithConsent();

        // Act
        $agenticCommerceConsentCollectionTransfer = $this->tester->getFacade()->getAgenticCommerceConsentsByCompany(
            $this->tester->createCompanyConsentCriteria($this->tester->haveCompanyAdminInCompanyOf($firstCompanyUserTransfer)),
        );

        // Assert
        $this->assertSame([$firstCompanyConsentTransfer->getUuidOrFail()], $this->getConsentUuids($agenticCommerceConsentCollectionTransfer));
    }

    public function testGivenTwoUsersOfTheCompanyWithConsentsWhenReadingByCompanyWithABatchSizeOfOneThenBothConsentsAreReturned(): void
    {
        // Arrange
        $this->tester->mockConfigMethod('getCompanyConsentReadBatchSize', static::READ_BATCH_SIZE_OF_ONE);
        [$firstCompanyUserTransfer, $firstConsentTransfer] = $this->tester->haveCompanyUserWithConsent();
        [, $secondConsentTransfer] = $this->tester->haveCompanyUserWithConsentInCompanyOf($firstCompanyUserTransfer);

        // Act
        $agenticCommerceConsentCollectionTransfer = $this->tester->getFacade()->getAgenticCommerceConsentsByCompany(
            $this->tester->createCompanyConsentCriteria($this->tester->haveCompanyAdminInCompanyOf($firstCompanyUserTransfer)),
        );

        // Assert
        $consentUuids = $this->getConsentUuids($agenticCommerceConsentCollectionTransfer);
        sort($consentUuids);
        $expectedConsentUuids = [$firstConsentTransfer->getUuidOrFail(), $secondConsentTransfer->getUuidOrFail()];
        sort($expectedConsentUuids);
        $this->assertSame($expectedConsentUuids, $consentUuids);
    }

    public function testGivenARevokedConsentOfACompanyUserWhenReadingByCompanyThenItIsNotReturned(): void
    {
        // Arrange
        [$companyUserTransfer, $agenticCommerceConsentTransfer] = $this->tester->haveCompanyUserWithConsent();
        $this->tester->getFacade()->revokeAgenticCommerceConsentByCompanyAdmin(
            $this->tester->createCompanyAdminRevocationRequest($agenticCommerceConsentTransfer, $this->tester->haveCompanyAdminInCompanyOf($companyUserTransfer)),
        );

        // Act
        $agenticCommerceConsentCollectionTransfer = $this->tester->getFacade()->getAgenticCommerceConsentsByCompany(
            $this->tester->createCompanyConsentCriteria($this->tester->haveCompanyAdminInCompanyOf($companyUserTransfer)),
        );

        // Assert
        $this->assertSame([], $this->getConsentUuids($agenticCommerceConsentCollectionTransfer));
    }

    public function testGivenAnInactiveCompanyUserWithAnActiveConsentWhenReadingByCompanyThenTheConsentIsNotReturned(): void
    {
        // Arrange
        [$companyUserTransfer] = $this->tester->haveCompanyUserWithConsent();
        $this->tester->deactivateCompanyUserWithoutPlugins($companyUserTransfer);

        // Act
        $agenticCommerceConsentCollectionTransfer = $this->tester->getFacade()->getAgenticCommerceConsentsByCompany(
            $this->tester->createCompanyConsentCriteria($this->tester->haveCompanyAdminInCompanyOf($companyUserTransfer)),
        );

        // Assert
        $this->assertSame([], $this->getConsentUuids($agenticCommerceConsentCollectionTransfer));
    }

    public function testGivenAConsentOfACompanyUserWhenReadingByCompanyThenItCarriesTheUserNameEmailAndTheClientNameShownAtConsent(): void
    {
        // Arrange
        [$companyUserTransfer, $agenticCommerceConsentTransfer] = $this->tester->haveCompanyUserWithConsent();
        $this->tester->haveAgenticCommerceConsentGrantedEvent($agenticCommerceConsentTransfer, static::CLIENT_NAME_AT_CONSENT);
        $this->tester->renameClient($agenticCommerceConsentTransfer->getClientIdentifierOrFail(), static::CLIENT_NAME_RENAMED);

        // Act
        $agenticCommerceConsentCollectionTransfer = $this->tester->getFacade()->getAgenticCommerceConsentsByCompany(
            $this->tester->createCompanyConsentCriteria($this->tester->haveCompanyAdminInCompanyOf($companyUserTransfer)),
        );

        // Assert
        $readAgenticCommerceConsentTransfer = $this->getOnlyConsent($agenticCommerceConsentCollectionTransfer);
        $customerTransfer = $companyUserTransfer->getCustomerOrFail();
        $this->assertSame(static::CLIENT_NAME_AT_CONSENT, $readAgenticCommerceConsentTransfer->getClientNameAtConsent());
        $this->assertSame($customerTransfer->getFirstName(), $readAgenticCommerceConsentTransfer->getCustomerOrFail()->getFirstName());
        $this->assertSame($customerTransfer->getLastName(), $readAgenticCommerceConsentTransfer->getCustomerOrFail()->getLastName());
        $this->assertSame($customerTransfer->getEmail(), $readAgenticCommerceConsentTransfer->getCustomerOrFail()->getEmail());
        $this->assertSame($agenticCommerceConsentTransfer->getGrantedScopes(), $readAgenticCommerceConsentTransfer->getGrantedScopes());
    }

    public function testGivenAConsentWithoutAGrantedEventWhenReadingByCompanyThenTheClientNameShownAtConsentIsTheCurrentClientName(): void
    {
        // Arrange
        [$companyUserTransfer, $agenticCommerceConsentTransfer] = $this->tester->haveCompanyUserWithConsent();
        $this->tester->renameClient($agenticCommerceConsentTransfer->getClientIdentifierOrFail(), static::CLIENT_NAME_RENAMED);

        // Act
        $agenticCommerceConsentCollectionTransfer = $this->tester->getFacade()->getAgenticCommerceConsentsByCompany(
            $this->tester->createCompanyConsentCriteria($this->tester->haveCompanyAdminInCompanyOf($companyUserTransfer)),
        );

        // Assert
        $this->assertSame(static::CLIENT_NAME_RENAMED, $this->getOnlyConsent($agenticCommerceConsentCollectionTransfer)->getClientNameAtConsent());
    }

    public function testGivenAConsentWithAnOrderLimitWhenReadingByCompanyThenItCarriesTheOrderLimit(): void
    {
        // Arrange
        $this->tester->setConsentConstraintPlugins([
            $this->tester->createConstraintPlugin(AgenticCommerceConfig::CONSTRAINT_TYPE_ORDER_TOTAL_LIMIT, isApplicable: true, isRequired: false),
        ]);
        [$companyUserTransfer, $agenticCommerceConsentTransfer] = $this->tester->haveCompanyUserWithConsent();
        $this->tester->haveAgenticCommerceConsentConstraint($agenticCommerceConsentTransfer, AgenticCommerceConfig::CONSTRAINT_TYPE_ORDER_TOTAL_LIMIT, [
            AgenticCommerceConfig::CONSTRAINT_VALUE_KEY_AMOUNT => static::LIMIT_AMOUNT,
            AgenticCommerceConfig::CONSTRAINT_VALUE_KEY_CURRENCY => static::CURRENCY_CODE,
        ]);

        // Act
        $agenticCommerceConsentCollectionTransfer = $this->tester->getFacade()->getAgenticCommerceConsentsByCompany(
            $this->tester->createCompanyConsentCriteria($this->tester->haveCompanyAdminInCompanyOf($companyUserTransfer)),
        );

        // Assert
        $constraintTransfers = $this->getOnlyConsent($agenticCommerceConsentCollectionTransfer)->getConstraints();
        $this->assertCount(1, $constraintTransfers);
        $this->assertSame(AgenticCommerceConfig::CONSTRAINT_TYPE_ORDER_TOTAL_LIMIT, $constraintTransfers->offsetGet(0)->getType());
        $this->assertSame(static::LIMIT_AMOUNT, $constraintTransfers->offsetGet(0)->getValue()[AgenticCommerceConfig::CONSTRAINT_VALUE_KEY_AMOUNT]);
    }

    public function testGivenAnActingCompanyUserOfAnotherCompanyWhenReadingByTheNamedCompanyThenNothingIsReturned(): void
    {
        // Arrange
        [$companyUserTransfer] = $this->tester->haveCompanyUserWithConsent();
        [$otherCompanyUserTransfer] = $this->tester->haveCompanyUserWithConsent();
        $otherCompanyAdminTransfer = $this->tester->haveCompanyAdminInCompanyOf($otherCompanyUserTransfer);

        // Act
        $agenticCommerceConsentCollectionTransfer = $this->tester->getFacade()->getAgenticCommerceConsentsByCompany(
            $this->tester->createCompanyConsentCriteria($otherCompanyAdminTransfer, $companyUserTransfer->getFkCompanyOrFail()),
        );

        // Assert
        $this->assertSame([], $this->getConsentUuids($agenticCommerceConsentCollectionTransfer));
    }

    public function testGivenAnActingCompanyUserWithoutTheManagePermissionWhenReadingByOwnCompanyThenNothingIsReturned(): void
    {
        // Arrange
        [$companyUserTransfer] = $this->tester->haveCompanyUserWithConsent();
        $actingCompanyUserTransfer = $this->tester->haveCompanyUserWithoutManagePermissionInCompanyOf($companyUserTransfer);

        // Act
        $agenticCommerceConsentCollectionTransfer = $this->tester->getFacade()->getAgenticCommerceConsentsByCompany(
            $this->tester->createCompanyConsentCriteria($actingCompanyUserTransfer),
        );

        // Assert
        $this->assertSame([], $this->getConsentUuids($agenticCommerceConsentCollectionTransfer));
    }

    public function testGivenADeactivatedCompanyWhenItsAdminReadsByCompanyThenNothingIsReturned(): void
    {
        // Arrange
        [$companyUserTransfer] = $this->tester->haveCompanyUserWithConsent();
        $adminCompanyUserTransfer = $this->tester->haveCompanyAdminInCompanyOf($companyUserTransfer);
        $this->tester->deactivateCompanyOf($companyUserTransfer);

        // Act
        $agenticCommerceConsentCollectionTransfer = $this->tester->getFacade()->getAgenticCommerceConsentsByCompany(
            $this->tester->createCompanyConsentCriteria($adminCompanyUserTransfer),
        );

        // Assert
        $this->assertSame([], $this->getConsentUuids($agenticCommerceConsentCollectionTransfer));
    }

    public function testGivenACompanyNotYetApprovedWhenItsAdminReadsByCompanyThenNothingIsReturned(): void
    {
        // Arrange
        [$companyUserTransfer] = $this->tester->haveCompanyUserWithConsent();
        $adminCompanyUserTransfer = $this->tester->haveCompanyAdminInCompanyOf($companyUserTransfer);
        $this->tester->makeCompanyOfNotApproved($companyUserTransfer);

        // Act
        $agenticCommerceConsentCollectionTransfer = $this->tester->getFacade()->getAgenticCommerceConsentsByCompany(
            $this->tester->createCompanyConsentCriteria($adminCompanyUserTransfer),
        );

        // Assert
        $this->assertSame([], $this->getConsentUuids($agenticCommerceConsentCollectionTransfer));
    }

    /**
     * @return list<string>
     */
    protected function getConsentUuids(AgenticCommerceConsentCollectionTransfer $agenticCommerceConsentCollectionTransfer): array
    {
        $consentUuids = [];

        foreach ($agenticCommerceConsentCollectionTransfer->getAgenticCommerceConsents() as $agenticCommerceConsentTransfer) {
            $consentUuids[] = $agenticCommerceConsentTransfer->getUuidOrFail();
        }

        return $consentUuids;
    }

    protected function getOnlyConsent(AgenticCommerceConsentCollectionTransfer $agenticCommerceConsentCollectionTransfer): AgenticCommerceConsentTransfer
    {
        $this->assertCount(1, $agenticCommerceConsentCollectionTransfer->getAgenticCommerceConsents());

        return $agenticCommerceConsentCollectionTransfer->getAgenticCommerceConsents()->offsetGet(0);
    }
}
