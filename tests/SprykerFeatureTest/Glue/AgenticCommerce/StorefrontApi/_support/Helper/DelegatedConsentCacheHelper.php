<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeatureTest\Glue\AgenticCommerce\StorefrontApi\Helper;

use Codeception\Module;
use Codeception\TestInterface;
use Generated\Shared\Transfer\AgenticCommerceCompanyAdminRevocationRequestTransfer;
use Generated\Shared\Transfer\AgenticCommerceConsentCollectionRequestTransfer;
use Generated\Shared\Transfer\AgenticCommerceConsentTransfer;
use Generated\Shared\Transfer\AgenticCommerceContextTransfer;
use Generated\Shared\Transfer\CompanyRoleTransfer;
use Generated\Shared\Transfer\CompanyUserTransfer;
use Generated\Shared\Transfer\PermissionTransfer;
use SprykerFeature\Client\AgenticCommerce\AgenticCommerceFactory;
use SprykerFeature\Shared\AgenticCommerce\AgenticCommerceConfig;
use SprykerFeature\Shared\AgenticCommerce\Plugin\Permission\ManageCompanyAgenticCommercePermissionPlugin;
use SprykerFeatureTest\Shared\AgenticCommerce\Helper\AgenticCommerceHelper;
use SprykerTest\Shared\CompanyUser\Helper\CompanyUserHelper;
use SprykerTest\Shared\Customer\Helper\CustomerDataHelperTrait;
use SprykerTest\Shared\Testify\Helper\LocatorHelperTrait;
use SprykerTest\Zed\CompanyRole\Helper\CompanyRoleHelper;

class DelegatedConsentCacheHelper extends Module
{
    use CustomerDataHelperTrait;
    use LocatorHelperTrait;

    /**
     * @uses \SprykerFeature\Client\AgenticCommerce\Zed\AgenticCommerceStub::validateAgenticCommerceConsentUsage()
     */
    protected const string PATH_VALIDATE_CONSENT_USAGE = '/agentic-commerce/gateway/validate-agentic-commerce-consent-usage';

    protected const string ENTRY_KEY_PATTERN = 'agentic_commerce:consent:%s:%s';

    public function _before(TestInterface $test): void
    {
        parent::_before($test);

        InProcessBackendGatewayHttpClient::forgetRequestedPaths();
    }

    public function revokeConsentAsCustomer(string $consentUuid): void
    {
        $agenticCommerceConsentCollectionResponseTransfer = $this->getLocator()->agenticCommerce()->facade()->updateAgenticCommerceConsentCollection(
            (new AgenticCommerceConsentCollectionRequestTransfer())
                ->setIsTransactional(true)
                ->addAgenticCommerceConsent(
                    (new AgenticCommerceConsentTransfer())
                        ->setUuid($consentUuid)
                        ->setCustomerReference($this->getAgenticCommerceHelper()->findConsentByUuid($consentUuid)->getCustomerReferenceOrFail())
                        ->setStatus(AgenticCommerceConfig::CONSENT_STATUS_REVOKED),
                ),
        );

        $this->assertCount(0, $agenticCommerceConsentCollectionResponseTransfer->getErrors(), 'The consent could not be revoked.');
    }

    public function haveCompanyAdminOf(CompanyUserTransfer $companyUserTransfer): CompanyUserTransfer
    {
        $customerTransfer = $this->getCustomerDataHelper()->haveCustomer();
        $adminCompanyUserTransfer = $this->getCompanyUserHelper()->haveCompanyUser([
            CompanyUserTransfer::CUSTOMER => $customerTransfer,
            CompanyUserTransfer::FK_CUSTOMER => $customerTransfer->getIdCustomerOrFail(),
            CompanyUserTransfer::FK_COMPANY => $companyUserTransfer->getFkCompanyOrFail(),
            CompanyUserTransfer::FK_COMPANY_BUSINESS_UNIT => $companyUserTransfer->getFkCompanyBusinessUnitOrFail(),
            CompanyUserTransfer::IS_ACTIVE => true,
        ]);
        $companyRoleTransfer = $this->getCompanyRoleHelper()->haveCompanyRoleWithPermissions(
            [CompanyRoleTransfer::FK_COMPANY => $adminCompanyUserTransfer->getFkCompanyOrFail()],
            [$this->findManageCompanyAgenticCommercePermission()],
        );
        $this->getCompanyRoleHelper()->assignCompanyRoles($adminCompanyUserTransfer, [$companyRoleTransfer]);

        return $adminCompanyUserTransfer;
    }

    public function revokeConsentAsCompanyAdmin(string $consentUuid, CompanyUserTransfer $adminCompanyUserTransfer): void
    {
        $agenticCommerceConsentCollectionResponseTransfer = $this->getLocator()->agenticCommerce()->facade()->revokeAgenticCommerceConsentByCompanyAdmin(
            (new AgenticCommerceCompanyAdminRevocationRequestTransfer())
                ->setConsentUuid($consentUuid)
                ->setIdCompany($adminCompanyUserTransfer->getFkCompanyOrFail())
                ->setCompanyUserUuid($adminCompanyUserTransfer->getUuidOrFail()),
        );

        $this->assertCount(0, $agenticCommerceConsentCollectionResponseTransfer->getErrors(), 'The company admin could not revoke the consent.');
    }

    public function seeConsentCacheEntry(AgenticCommerceContextTransfer $agenticCommerceContextTransfer): void
    {
        $this->assertNotNull(
            (new AgenticCommerceFactory())->createAgenticCommerceRedisWrapper()->get($this->buildEntryKey($agenticCommerceContextTransfer)),
            'The consent check is not cached in the delegated access Redis.',
        );
    }

    public function deleteConsentCacheEntry(AgenticCommerceContextTransfer $agenticCommerceContextTransfer): void
    {
        (new AgenticCommerceFactory())->createAgenticCommerceRedisWrapper()->del([$this->buildEntryKey($agenticCommerceContextTransfer)]);
    }

    public function seeZedConsentUsageCallCount(int $expectedCount): void
    {
        $this->assertSame($expectedCount, InProcessBackendGatewayHttpClient::countRequestsTo(static::PATH_VALIDATE_CONSENT_USAGE));
    }

    protected function buildEntryKey(AgenticCommerceContextTransfer $agenticCommerceContextTransfer): string
    {
        return sprintf(static::ENTRY_KEY_PATTERN, $agenticCommerceContextTransfer->getStoreNameOrFail(), $agenticCommerceContextTransfer->getConsentUuidOrFail());
    }

    protected function findManageCompanyAgenticCommercePermission(): PermissionTransfer
    {
        $this->getLocator()->permission()->facade()->syncPermissionPlugins();
        $permissionTransfer = $this->getLocator()->permission()->facade()->findPermissionByKey(ManageCompanyAgenticCommercePermissionPlugin::KEY);

        if ($permissionTransfer === null) {
            $this->fail(sprintf('The permission "%s" is not registered in the project\'s Zed permission plugins.', ManageCompanyAgenticCommercePermissionPlugin::KEY));
        }

        return $permissionTransfer;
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

    protected function getAgenticCommerceHelper(): AgenticCommerceHelper
    {
        /** @var \SprykerFeatureTest\Shared\AgenticCommerce\Helper\AgenticCommerceHelper $agenticCommerceHelper */
        $agenticCommerceHelper = $this->getModule('\\' . AgenticCommerceHelper::class);

        return $agenticCommerceHelper;
    }
}
