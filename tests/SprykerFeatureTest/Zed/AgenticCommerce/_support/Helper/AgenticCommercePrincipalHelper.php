<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeatureTest\Zed\AgenticCommerce\Helper;

use Codeception\Module;
use Generated\Shared\Transfer\AgenticCommerceCompanyAdminRevocationRequestTransfer;
use Generated\Shared\Transfer\AgenticCommerceCompanyConsentConditionsTransfer;
use Generated\Shared\Transfer\AgenticCommerceCompanyConsentCriteriaTransfer;
use Generated\Shared\Transfer\AgenticCommerceConsentTransfer;
use Generated\Shared\Transfer\AgenticCommercePrincipalTransfer;
use Generated\Shared\Transfer\CompanyBusinessUnitTransfer;
use Generated\Shared\Transfer\CompanyRoleTransfer;
use Generated\Shared\Transfer\CompanyTransfer;
use Generated\Shared\Transfer\CompanyUserTransfer;
use Generated\Shared\Transfer\CustomerTransfer;
use Generated\Shared\Transfer\PermissionTransfer;
use Orm\Zed\Company\Persistence\Map\SpyCompanyTableMap;
use Orm\Zed\Company\Persistence\SpyCompanyQuery;
use Orm\Zed\CompanyUser\Persistence\SpyCompanyUserQuery;
use Spryker\Zed\CompanyRole\Communication\Plugin\PermissionStoragePlugin;
use SprykerFeature\Shared\AgenticCommerce\AgenticCommerceConfig;
use SprykerFeature\Shared\AgenticCommerce\Plugin\Permission\ManageCompanyAgenticCommercePermissionPlugin;
use SprykerFeatureTest\Shared\AgenticCommerce\Helper\AgenticCommerceHelper;
use SprykerTest\Shared\CompanyUser\Helper\CompanyUserHelper;
use SprykerTest\Shared\Customer\Helper\CustomerDataHelperTrait;
use SprykerTest\Zed\Company\Helper\CompanyHelper;
use SprykerTest\Zed\CompanyBusinessUnit\Helper\CompanyBusinessUnitHelper;
use SprykerTest\Zed\CompanyRole\Helper\CompanyRoleHelper;
use SprykerTest\Zed\Permission\Helper\PermissionHelper;

class AgenticCommercePrincipalHelper extends Module
{
    use CustomerDataHelperTrait;

    /**
     * @param array<string, mixed> $companySeed
     * @param array<string, mixed> $companyBusinessUnitSeed
     */
    public function haveCompanyUserForCustomer(
        CustomerTransfer $customerTransfer,
        bool $isActive = true,
        array $companySeed = [],
        array $companyBusinessUnitSeed = []
    ): CompanyUserTransfer {
        $companyTransfer = $this->getCompanyHelper()->haveActiveCompany($companySeed + [CompanyTransfer::STATUS => SpyCompanyTableMap::COL_STATUS_APPROVED]);
        $companyBusinessUnitTransfer = $this->getCompanyBusinessUnitHelper()->haveCompanyBusinessUnit($companyBusinessUnitSeed + [
            CompanyBusinessUnitTransfer::FK_COMPANY => $companyTransfer->getIdCompanyOrFail(),
        ]);

        return $this->getCompanyUserHelper()->haveCompanyUser([
            CompanyUserTransfer::CUSTOMER => $customerTransfer,
            CompanyUserTransfer::FK_CUSTOMER => $customerTransfer->getIdCustomerOrFail(),
            CompanyUserTransfer::FK_COMPANY => $companyTransfer->getIdCompanyOrFail(),
            CompanyUserTransfer::FK_COMPANY_BUSINESS_UNIT => $companyBusinessUnitTransfer->getIdCompanyBusinessUnitOrFail(),
            CompanyUserTransfer::IS_ACTIVE => $isActive,
        ]);
    }

    public function haveCompanyUserWithBusinessUnit(): CompanyUserTransfer
    {
        return $this->haveCompanyUserForCustomer($this->getCustomerDataHelper()->haveCustomer(), true);
    }

    public function createCustomerPrincipal(CustomerTransfer $customerTransfer): AgenticCommercePrincipalTransfer
    {
        return (new AgenticCommercePrincipalTransfer())
            ->setPrincipalType(AgenticCommerceConfig::PRINCIPAL_TYPE_CUSTOMER)
            ->setPrincipalReference($customerTransfer->getCustomerReferenceOrFail())
            ->setCustomerReference($customerTransfer->getCustomerReferenceOrFail());
    }

    public function createCompanyUserPrincipal(
        CustomerTransfer $customerTransfer,
        CompanyUserTransfer $companyUserTransfer
    ): AgenticCommercePrincipalTransfer {
        return (new AgenticCommercePrincipalTransfer())
            ->setPrincipalType(AgenticCommerceConfig::PRINCIPAL_TYPE_COMPANY_USER)
            ->setPrincipalReference($companyUserTransfer->getUuidOrFail())
            ->setCustomerReference($customerTransfer->getCustomerReferenceOrFail());
    }

    public function createCompanyUserPrincipalFor(CompanyUserTransfer $companyUserTransfer): AgenticCommercePrincipalTransfer
    {
        return $this->createCompanyUserPrincipal($companyUserTransfer->getCustomerOrFail(), $companyUserTransfer);
    }

    /**
     * @return array{0: \Generated\Shared\Transfer\CompanyUserTransfer, 1: \Generated\Shared\Transfer\AgenticCommerceConsentTransfer}
     */
    public function haveCompanyUserWithConsent(): array
    {
        $customerTransfer = $this->getAgenticCommerceHelper()->haveAgenticCommerceCustomer();
        $companyUserTransfer = $this->haveCompanyUserForCustomer($customerTransfer, true);
        $agenticCommerceConsentTransfer = $this->getAgenticCommerceHelper()->haveAgenticCommerceConsentForCustomer($customerTransfer, [
            AgenticCommerceConsentTransfer::PRINCIPAL_TYPE => AgenticCommerceConfig::PRINCIPAL_TYPE_COMPANY_USER,
            AgenticCommerceConsentTransfer::PRINCIPAL_REFERENCE => $companyUserTransfer->getUuidOrFail(),
        ]);

        return [$companyUserTransfer, $agenticCommerceConsentTransfer];
    }

    /**
     * @return array{0: \Generated\Shared\Transfer\CompanyUserTransfer, 1: \Generated\Shared\Transfer\AgenticCommerceConsentTransfer}
     */
    public function haveCompanyUserWithConsentInCompanyOf(CompanyUserTransfer $companyUserTransfer): array
    {
        $colleagueCompanyUserTransfer = $this->haveCompanyUserInCompanyOf($companyUserTransfer);
        $agenticCommerceConsentTransfer = $this->getAgenticCommerceHelper()->haveAgenticCommerceConsentForCustomer($colleagueCompanyUserTransfer->getCustomerOrFail(), [
            AgenticCommerceConsentTransfer::PRINCIPAL_TYPE => AgenticCommerceConfig::PRINCIPAL_TYPE_COMPANY_USER,
            AgenticCommerceConsentTransfer::PRINCIPAL_REFERENCE => $colleagueCompanyUserTransfer->getUuidOrFail(),
        ]);

        return [$colleagueCompanyUserTransfer, $agenticCommerceConsentTransfer];
    }

    public function haveCompanyUserInCompanyOf(CompanyUserTransfer $companyUserTransfer): CompanyUserTransfer
    {
        $customerTransfer = $this->getAgenticCommerceHelper()->haveAgenticCommerceCustomer();

        return $this->getCompanyUserHelper()->haveCompanyUser([
            CompanyUserTransfer::CUSTOMER => $customerTransfer,
            CompanyUserTransfer::FK_CUSTOMER => $customerTransfer->getIdCustomerOrFail(),
            CompanyUserTransfer::FK_COMPANY => $companyUserTransfer->getFkCompanyOrFail(),
            CompanyUserTransfer::FK_COMPANY_BUSINESS_UNIT => $companyUserTransfer->getFkCompanyBusinessUnitOrFail(),
            CompanyUserTransfer::IS_ACTIVE => true,
        ]);
    }

    public function haveCompanyAdminInCompanyOf(CompanyUserTransfer $companyUserTransfer): CompanyUserTransfer
    {
        $permissionTransfer = $this->registerManageCompanyAgenticCommercePermission();
        $adminCompanyUserTransfer = $this->haveCompanyUserInCompanyOf($companyUserTransfer);
        $companyRoleTransfer = $this->getCompanyRoleHelper()->haveCompanyRoleWithPermissions(
            [CompanyRoleTransfer::FK_COMPANY => $adminCompanyUserTransfer->getFkCompanyOrFail()],
            [$permissionTransfer],
        );
        $this->getCompanyRoleHelper()->assignCompanyRoles($adminCompanyUserTransfer, [$companyRoleTransfer]);

        return $adminCompanyUserTransfer;
    }

    public function haveCompanyUserWithoutManagePermissionInCompanyOf(CompanyUserTransfer $companyUserTransfer): CompanyUserTransfer
    {
        $this->registerManageCompanyAgenticCommercePermission();

        return $this->haveCompanyUserInCompanyOf($companyUserTransfer);
    }

    public function createCompanyAdminRevocationRequest(
        AgenticCommerceConsentTransfer $agenticCommerceConsentTransfer,
        CompanyUserTransfer $actingCompanyUserTransfer,
        ?int $idCompany = null
    ): AgenticCommerceCompanyAdminRevocationRequestTransfer {
        return (new AgenticCommerceCompanyAdminRevocationRequestTransfer())
            ->setConsentUuid($agenticCommerceConsentTransfer->getUuidOrFail())
            ->setIdCompany($idCompany ?? $actingCompanyUserTransfer->getFkCompanyOrFail())
            ->setCompanyUserUuid($actingCompanyUserTransfer->getUuidOrFail());
    }

    public function createCompanyConsentCriteria(
        CompanyUserTransfer $actingCompanyUserTransfer,
        ?int $idCompany = null
    ): AgenticCommerceCompanyConsentCriteriaTransfer {
        return (new AgenticCommerceCompanyConsentCriteriaTransfer())->setAgenticCommerceCompanyConsentConditions(
            (new AgenticCommerceCompanyConsentConditionsTransfer())
                ->setIdCompany($idCompany ?? $actingCompanyUserTransfer->getFkCompanyOrFail())
                ->setCompanyUserUuid($actingCompanyUserTransfer->getUuidOrFail()),
        );
    }

    public function deactivateCompanyUserWithoutPlugins(CompanyUserTransfer $companyUserTransfer): void
    {
        SpyCompanyUserQuery::create()
            ->filterByIdCompanyUser($companyUserTransfer->getIdCompanyUserOrFail())
            ->update(['IsActive' => false]);
    }

    public function deactivateCompanyOf(CompanyUserTransfer $companyUserTransfer): void
    {
        SpyCompanyQuery::create()
            ->filterByIdCompany($companyUserTransfer->getFkCompanyOrFail())
            ->update(['IsActive' => false]);
    }

    public function makeCompanyOfNotApproved(CompanyUserTransfer $companyUserTransfer): void
    {
        SpyCompanyQuery::create()
            ->requireOneByIdCompany($companyUserTransfer->getFkCompanyOrFail())
            ->setStatus(SpyCompanyTableMap::COL_STATUS_PENDING)
            ->save();
    }

    protected function registerManageCompanyAgenticCommercePermission(): PermissionTransfer
    {
        $permissionTransfer = $this->getPermissionHelper()->havePermission(new ManageCompanyAgenticCommercePermissionPlugin());
        $this->getPermissionHelper()->preparePermissionStorageDependency(new PermissionStoragePlugin());

        return $permissionTransfer;
    }

    protected function getCompanyHelper(): CompanyHelper
    {
        /** @var \SprykerTest\Zed\Company\Helper\CompanyHelper $companyHelper */
        $companyHelper = $this->getModule('\\' . CompanyHelper::class);

        return $companyHelper;
    }

    protected function getCompanyBusinessUnitHelper(): CompanyBusinessUnitHelper
    {
        /** @var \SprykerTest\Zed\CompanyBusinessUnit\Helper\CompanyBusinessUnitHelper $companyBusinessUnitHelper */
        $companyBusinessUnitHelper = $this->getModule('\\' . CompanyBusinessUnitHelper::class);

        return $companyBusinessUnitHelper;
    }

    protected function getCompanyUserHelper(): CompanyUserHelper
    {
        /** @var \SprykerTest\Shared\CompanyUser\Helper\CompanyUserHelper $companyUserHelper */
        $companyUserHelper = $this->getModule('\\' . CompanyUserHelper::class);

        return $companyUserHelper;
    }

    protected function getCompanyRoleHelper(): CompanyRoleHelper
    {
        /** @var \SprykerTest\Zed\CompanyRole\Helper\CompanyRoleHelper $companyRoleHelper */
        $companyRoleHelper = $this->getModule('\\' . CompanyRoleHelper::class);

        return $companyRoleHelper;
    }

    protected function getPermissionHelper(): PermissionHelper
    {
        /** @var \SprykerTest\Zed\Permission\Helper\PermissionHelper $permissionHelper */
        $permissionHelper = $this->getModule('\\' . PermissionHelper::class);

        return $permissionHelper;
    }

    protected function getAgenticCommerceHelper(): AgenticCommerceHelper
    {
        /** @var \SprykerFeatureTest\Shared\AgenticCommerce\Helper\AgenticCommerceHelper $agenticCommerceHelper */
        $agenticCommerceHelper = $this->getModule('\\' . AgenticCommerceHelper::class);

        return $agenticCommerceHelper;
    }
}
