<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeatureTest\Zed\AgenticCommerce\Business\Facade;

use Codeception\Test\Unit;
use Generated\Shared\Transfer\AgenticCommerceCompanyAdminRevocationRequestTransfer;
use Generated\Shared\Transfer\AgenticCommerceConsentCollectionResponseTransfer;
use Generated\Shared\Transfer\AgenticCommerceRequestClientDataTransfer;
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
 * @group RevokeAgenticCommerceConsentByCompanyAdminTest
 * Add your own group annotations below this line
 */
class RevokeAgenticCommerceConsentByCompanyAdminTest extends Unit
{
    protected const string ERROR_MANAGE_PERMISSION_MISSING = 'agentic_commerce.company.validation.manage_permission_missing';

    protected const string UNKNOWN_COMPANY_USER_UUID = 'e0c1b2a3-0000-4000-8000-00000000beef';

    protected const string UNKNOWN_CONSENT_UUID = 'e0c1b2a3-0000-4000-8000-00000000dead';

    protected const string IP_ADDRESS = '203.0.113.7';

    protected AgenticCommerceBusinessTester $tester;

    public function testGivenAConsentOfAnotherCompanyWhenTheAdminRevokesItThenAnErrorIsReturnedAndTheConsentStaysActive(): void
    {
        // Arrange
        [$companyUserTransfer] = $this->tester->haveCompanyUserWithConsent();
        $adminCompanyUserTransfer = $this->tester->haveCompanyAdminInCompanyOf($companyUserTransfer);
        [, $foreignConsentTransfer] = $this->tester->haveCompanyUserWithConsent();

        // Act
        $agenticCommerceConsentCollectionResponseTransfer = $this->tester->getFacade()->revokeAgenticCommerceConsentByCompanyAdmin(
            $this->tester->createCompanyAdminRevocationRequest($foreignConsentTransfer, $adminCompanyUserTransfer),
        );

        // Assert
        $this->assertSame([AgenticCommerceConfig::ERROR_CONSENT_NOT_IN_COMPANY], $this->getErrorMessages($agenticCommerceConsentCollectionResponseTransfer));
        $this->assertSame(AgenticCommerceConfig::CONSENT_STATUS_ACTIVE, $this->tester->findConsentByUuid($foreignConsentTransfer->getUuidOrFail())->getStatus());
    }

    public function testGivenAConsentOfOwnCompanyWhenTheAdminRevokesItThenItIsRevokedAsCompanyAdminWithTheAdminAsActor(): void
    {
        // Arrange
        [$companyUserTransfer, $agenticCommerceConsentTransfer] = $this->tester->haveCompanyUserWithConsent();
        $adminCompanyUserTransfer = $this->tester->haveCompanyAdminInCompanyOf($companyUserTransfer);

        // Act
        $agenticCommerceConsentCollectionResponseTransfer = $this->tester->getFacade()->revokeAgenticCommerceConsentByCompanyAdmin(
            $this->tester->createCompanyAdminRevocationRequest($agenticCommerceConsentTransfer, $adminCompanyUserTransfer),
        );

        // Assert
        $this->assertSame([], $this->getErrorMessages($agenticCommerceConsentCollectionResponseTransfer));
        $revokedAgenticCommerceConsentTransfer = $this->tester->findConsentByUuid($agenticCommerceConsentTransfer->getUuidOrFail());
        $this->assertSame(AgenticCommerceConfig::CONSENT_STATUS_REVOKED, $revokedAgenticCommerceConsentTransfer->getStatus());
        $this->assertSame(AgenticCommerceConfig::CONSENT_REVOKED_BY_COMPANY_ADMIN, $revokedAgenticCommerceConsentTransfer->getRevokedBy());
        $agenticCommerceConsentEventTransfer = $this->tester->getLastConsentEvent($agenticCommerceConsentTransfer->getUuidOrFail());
        $this->assertSame(AgenticCommerceConfig::CONSENT_REVOKED_BY_COMPANY_ADMIN, $agenticCommerceConsentEventTransfer->getActor());
        $this->assertSame($adminCompanyUserTransfer->getUuidOrFail(), $agenticCommerceConsentEventTransfer->getActorReference());
    }

    public function testGivenAnActingCompanyUserWithoutTheManagePermissionWhenRevokingAConsentOfOwnCompanyThenAnErrorIsReturnedAndTheConsentStaysActive(): void
    {
        // Arrange
        [$companyUserTransfer, $agenticCommerceConsentTransfer] = $this->tester->haveCompanyUserWithConsent();
        $actingCompanyUserTransfer = $this->tester->haveCompanyUserWithoutManagePermissionInCompanyOf($companyUserTransfer);

        // Act
        $agenticCommerceConsentCollectionResponseTransfer = $this->tester->getFacade()->revokeAgenticCommerceConsentByCompanyAdmin(
            $this->tester->createCompanyAdminRevocationRequest($agenticCommerceConsentTransfer, $actingCompanyUserTransfer),
        );

        // Assert
        $this->assertSame([static::ERROR_MANAGE_PERMISSION_MISSING], $this->getErrorMessages($agenticCommerceConsentCollectionResponseTransfer));
        $this->assertSame(AgenticCommerceConfig::CONSENT_STATUS_ACTIVE, $this->tester->findConsentByUuid($agenticCommerceConsentTransfer->getUuidOrFail())->getStatus());
    }

    public function testGivenAConsentOfOwnCompanyWhenTheAdminRevokesItWithRequestClientDataThenTheEventRecordsTheIpAddress(): void
    {
        // Arrange
        $this->tester->mockConfigMethod('isConsentEventClientDataCaptured', true);
        [$companyUserTransfer, $agenticCommerceConsentTransfer] = $this->tester->haveCompanyUserWithConsent();
        $agenticCommerceCompanyAdminRevocationRequestTransfer = $this->tester
            ->createCompanyAdminRevocationRequest($agenticCommerceConsentTransfer, $this->tester->haveCompanyAdminInCompanyOf($companyUserTransfer))
            ->setRequestClientData((new AgenticCommerceRequestClientDataTransfer())->setIpAddress(static::IP_ADDRESS));

        // Act
        $this->tester->getFacade()->revokeAgenticCommerceConsentByCompanyAdmin($agenticCommerceCompanyAdminRevocationRequestTransfer);

        // Assert
        $this->assertSame(static::IP_ADDRESS, $this->tester->getLastConsentEvent($agenticCommerceConsentTransfer->getUuidOrFail())->getIpAddress());
    }

    public function testGivenACustomerPrincipalConsentWhenAnAdminRevokesItThenItIsRefused(): void
    {
        // Arrange
        [$companyUserTransfer] = $this->tester->haveCompanyUserWithConsent();
        $customerConsentTransfer = $this->tester->haveAgenticCommerceConsentForCustomer($companyUserTransfer->getCustomerOrFail());

        // Act
        $agenticCommerceConsentCollectionResponseTransfer = $this->tester->getFacade()->revokeAgenticCommerceConsentByCompanyAdmin(
            $this->tester->createCompanyAdminRevocationRequest($customerConsentTransfer, $this->tester->haveCompanyAdminInCompanyOf($companyUserTransfer)),
        );

        // Assert
        $this->assertSame([AgenticCommerceConfig::ERROR_CONSENT_NOT_IN_COMPANY], $this->getErrorMessages($agenticCommerceConsentCollectionResponseTransfer));
        $this->assertSame(AgenticCommerceConfig::CONSENT_STATUS_ACTIVE, $this->tester->findConsentByUuid($customerConsentTransfer->getUuidOrFail())->getStatus());
    }

    public function testGivenAConsentOfAnInactiveCompanyUserOfOwnCompanyWhenTheAdminRevokesItThenItIsRefusedAsNotInTheCompany(): void
    {
        // Arrange
        [$companyUserTransfer, $agenticCommerceConsentTransfer] = $this->tester->haveCompanyUserWithConsent();
        $this->tester->deactivateCompanyUserWithoutPlugins($companyUserTransfer);

        // Act
        $agenticCommerceConsentCollectionResponseTransfer = $this->tester->getFacade()->revokeAgenticCommerceConsentByCompanyAdmin(
            $this->tester->createCompanyAdminRevocationRequest($agenticCommerceConsentTransfer, $this->tester->haveCompanyAdminInCompanyOf($companyUserTransfer)),
        );

        // Assert
        $this->assertSame([AgenticCommerceConfig::ERROR_CONSENT_NOT_IN_COMPANY], $this->getErrorMessages($agenticCommerceConsentCollectionResponseTransfer));
    }

    public function testGivenAnUnknownConsentUuidWhenAnAdminRevokesItThenItIsRefusedAsNotInTheCompany(): void
    {
        // Arrange
        [$companyUserTransfer] = $this->tester->haveCompanyUserWithConsent();

        // Act
        $agenticCommerceConsentCollectionResponseTransfer = $this->tester->getFacade()->revokeAgenticCommerceConsentByCompanyAdmin(
            (new AgenticCommerceCompanyAdminRevocationRequestTransfer())
                ->setConsentUuid(static::UNKNOWN_CONSENT_UUID)
                ->setIdCompany($companyUserTransfer->getFkCompanyOrFail())
                ->setCompanyUserUuid($this->tester->haveCompanyAdminInCompanyOf($companyUserTransfer)->getUuidOrFail()),
        );

        // Assert
        $this->assertSame([AgenticCommerceConfig::ERROR_CONSENT_NOT_IN_COMPANY], $this->getErrorMessages($agenticCommerceConsentCollectionResponseTransfer));
    }

    public function testGivenAnUnknownActingCompanyUserUuidWhenRevokingAConsentOfTheCompanyThenAnErrorIsReturnedAndTheConsentStaysActive(): void
    {
        // Arrange
        [$companyUserTransfer, $agenticCommerceConsentTransfer] = $this->tester->haveCompanyUserWithConsent();

        // Act
        $agenticCommerceConsentCollectionResponseTransfer = $this->tester->getFacade()->revokeAgenticCommerceConsentByCompanyAdmin(
            (new AgenticCommerceCompanyAdminRevocationRequestTransfer())
                ->setConsentUuid($agenticCommerceConsentTransfer->getUuidOrFail())
                ->setIdCompany($companyUserTransfer->getFkCompanyOrFail())
                ->setCompanyUserUuid(static::UNKNOWN_COMPANY_USER_UUID),
        );

        // Assert
        $this->assertSame([AgenticCommerceConfig::ERROR_CONSENT_NOT_IN_COMPANY], $this->getErrorMessages($agenticCommerceConsentCollectionResponseTransfer));
        $this->assertSame(AgenticCommerceConfig::CONSENT_STATUS_ACTIVE, $this->tester->findConsentByUuid($agenticCommerceConsentTransfer->getUuidOrFail())->getStatus());
    }

    public function testGivenAnActingCompanyUserOfAnotherCompanyWhenRevokingAConsentOfTheNamedCompanyThenAnErrorIsReturnedAndTheConsentStaysActive(): void
    {
        // Arrange
        [$companyUserTransfer, $agenticCommerceConsentTransfer] = $this->tester->haveCompanyUserWithConsent();
        [$otherCompanyUserTransfer] = $this->tester->haveCompanyUserWithConsent();

        // Act
        $agenticCommerceConsentCollectionResponseTransfer = $this->tester->getFacade()->revokeAgenticCommerceConsentByCompanyAdmin(
            $this->tester->createCompanyAdminRevocationRequest($agenticCommerceConsentTransfer, $otherCompanyUserTransfer, $companyUserTransfer->getFkCompanyOrFail()),
        );

        // Assert
        $this->assertSame([AgenticCommerceConfig::ERROR_CONSENT_NOT_IN_COMPANY], $this->getErrorMessages($agenticCommerceConsentCollectionResponseTransfer));
        $this->assertSame(AgenticCommerceConfig::CONSENT_STATUS_ACTIVE, $this->tester->findConsentByUuid($agenticCommerceConsentTransfer->getUuidOrFail())->getStatus());
    }

    public function testGivenAnAlreadyRevokedConsentOfOwnCompanyWhenTheAdminRevokesItAgainThenNotActiveIsReturnedAndNoSecondEventIsWritten(): void
    {
        // Arrange
        [$companyUserTransfer, $agenticCommerceConsentTransfer] = $this->tester->haveCompanyUserWithConsent();
        $agenticCommerceCompanyAdminRevocationRequestTransfer = $this->tester->createCompanyAdminRevocationRequest($agenticCommerceConsentTransfer, $this->tester->haveCompanyAdminInCompanyOf($companyUserTransfer));
        $this->tester->getFacade()->revokeAgenticCommerceConsentByCompanyAdmin($agenticCommerceCompanyAdminRevocationRequestTransfer);
        $consentEventCount = count($this->tester->getConsentEvents($agenticCommerceConsentTransfer->getUuidOrFail()));

        // Act
        $agenticCommerceConsentCollectionResponseTransfer = $this->tester->getFacade()->revokeAgenticCommerceConsentByCompanyAdmin($agenticCommerceCompanyAdminRevocationRequestTransfer);

        // Assert
        $this->assertSame([AgenticCommerceConfig::ERROR_CONSENT_NOT_ACTIVE], $this->getErrorMessages($agenticCommerceConsentCollectionResponseTransfer));
        $this->assertCount($consentEventCount, $this->tester->getConsentEvents($agenticCommerceConsentTransfer->getUuidOrFail()));
    }

    /**
     * @return list<string>
     */
    protected function getErrorMessages(AgenticCommerceConsentCollectionResponseTransfer $agenticCommerceConsentCollectionResponseTransfer): array
    {
        $errorMessages = [];

        foreach ($agenticCommerceConsentCollectionResponseTransfer->getErrors() as $errorTransfer) {
            $errorMessages[] = (string)$errorTransfer->getMessage();
        }

        return $errorMessages;
    }
}
