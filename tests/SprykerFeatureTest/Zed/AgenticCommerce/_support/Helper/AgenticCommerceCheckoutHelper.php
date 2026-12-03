<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeatureTest\Zed\AgenticCommerce\Helper;

use ArrayObject;
use Codeception\Module;
use DateTime;
use Generated\Shared\Transfer\AgenticCommerceConsentTransfer;
use Generated\Shared\Transfer\AgenticCommerceContextTransfer;
use Generated\Shared\Transfer\AgenticCommerceOrderPlacementCheckRequestTransfer;
use Generated\Shared\Transfer\AgenticCommercePrincipalTransfer;
use Generated\Shared\Transfer\CategoryCriteriaTransfer;
use Generated\Shared\Transfer\CategoryTransfer;
use Generated\Shared\Transfer\CompanyBusinessUnitTransfer;
use Generated\Shared\Transfer\CompanyRoleTransfer;
use Generated\Shared\Transfer\CompanyTransfer;
use Generated\Shared\Transfer\CompanyUserTransfer;
use Generated\Shared\Transfer\CurrencyTransfer;
use Generated\Shared\Transfer\CustomerTransfer;
use Generated\Shared\Transfer\ItemTransfer;
use Generated\Shared\Transfer\LocalizedAttributesTransfer;
use Generated\Shared\Transfer\PermissionTransfer;
use Generated\Shared\Transfer\ProductCategoryTransfer;
use Generated\Shared\Transfer\QuoteApprovalTransfer;
use Generated\Shared\Transfer\QuoteTransfer;
use Generated\Shared\Transfer\SaveOrderTransfer;
use Generated\Shared\Transfer\StoreTransfer;
use Generated\Shared\Transfer\TotalsTransfer;
use Orm\Zed\AgenticCommerce\Persistence\SpyAgenticCommerceConsentEventQuery;
use Orm\Zed\AgenticCommerce\Persistence\SpyAgenticCommerceConsentQuery;
use Orm\Zed\AgenticCommerce\Persistence\SpyAgenticCommerceSalesOrder;
use Orm\Zed\AgenticCommerce\Persistence\SpyAgenticCommerceSalesOrderQuery;
use Orm\Zed\CompanyUser\Persistence\SpyCompanyUserQuery;
use Orm\Zed\Oms\Persistence\SpyOmsOrderItemStateHistoryQuery;
use Orm\Zed\Sales\Persistence\Map\SpySalesOrderItemTableMap;
use Orm\Zed\Sales\Persistence\SpySalesOrderItemQuery;
use Orm\Zed\Sales\Persistence\SpySalesOrderQuery;
use Orm\Zed\Sales\Persistence\SpySalesOrderTotals;
use Orm\Zed\Sales\Persistence\SpySalesOrderTotalsQuery;
use Spryker\Shared\QuoteApproval\QuoteApprovalConfig;
use Spryker\Zed\CompanyRole\Communication\Plugin\PermissionStoragePlugin;
use Spryker\Zed\Permission\PermissionDependencyProvider;
use Spryker\Zed\QuoteApproval\Communication\Plugin\Permission\ApproveQuotePermissionPlugin;
use Spryker\Zed\QuoteApproval\Communication\Plugin\Permission\PlaceOrderPermissionPlugin;
use SprykerFeature\Shared\AgenticCommerce\AgenticCommerceConfig;
use SprykerFeatureTest\Shared\AgenticCommerce\Helper\AgenticCommerceHelper;
use SprykerFeatureTest\Zed\AgenticCommerce\Plugin\OrderTotalLimitOrderConstraintCheckerPlugin;
use SprykerTest\Shared\CompanyUser\Helper\CompanyUserHelper;
use SprykerTest\Shared\Customer\Helper\CustomerDataHelperTrait;
use SprykerTest\Shared\Product\Helper\ProductDataHelper;
use SprykerTest\Shared\Sales\Helper\SalesDataHelper;
use SprykerTest\Shared\Testify\Helper\DataCleanupHelperTrait;
use SprykerTest\Shared\Testify\Helper\DependencyHelperTrait;
use SprykerTest\Shared\Testify\Helper\LocatorHelperTrait;
use SprykerTest\Zed\Category\Helper\CategoryDataHelper;
use SprykerTest\Zed\Company\Helper\CompanyHelper;
use SprykerTest\Zed\CompanyBusinessUnit\Helper\CompanyBusinessUnitHelper;
use SprykerTest\Zed\CompanyRole\Helper\CompanyRoleHelper;
use SprykerTest\Zed\Oms\Helper\OmsHelper;
use SprykerTest\Zed\ProductCategory\Helper\ProductCategoryDataHelper;

class AgenticCommerceCheckoutHelper extends Module
{
    use CustomerDataHelperTrait;
    use DataCleanupHelperTrait;
    use DependencyHelperTrait;
    use LocatorHelperTrait;

    protected const string DEFAULT_STORE_NAME = 'DE';

    protected const string DEFAULT_CURRENCY_CODE = 'EUR';

    protected const string COLUMN_STATUS = 'Status';

    protected const string COLUMN_EXPIRES_AT = 'ExpiresAt';

    protected const string COLUMN_GRANTED_SCOPES = 'GrantedScopes';

    protected const string COLUMN_IS_ACTIVE = 'IsActive';

    protected const string EXPIRED_AT = '-1 day';

    protected const string DATE_TIME_FORMAT = 'Y-m-d H:i:s';

    protected const string SCOPE_CATALOG_READ = 'catalog:read';

    protected const string COMPANY_STATUS_APPROVED = 'approved';

    protected const string STATE_MACHINE_PROCESS_NAME = 'Test01';

    protected const int ATTRIBUTED_ORDER_GRAND_TOTAL = 100;

    protected const int ID_CATEGORY_ROOT = 1;

    protected const string CATEGORY_ATTRIBUTE_NAME = 'name';

    public function haveCustomerConsent(?int $consentLimit, ?string $currency = null): AgenticCommerceOrderPlacementSetup
    {
        return $this->createCustomerConsentSetup($consentLimit, $currency ?? static::DEFAULT_CURRENCY_CODE, true);
    }

    public function haveCustomerConsentWithoutTermsEvent(?int $consentLimit): AgenticCommerceOrderPlacementSetup
    {
        return $this->createCustomerConsentSetup($consentLimit, static::DEFAULT_CURRENCY_CODE, false);
    }

    public function haveCompanyUserConsent(?int $consentLimit, ?string $currency = null): AgenticCommerceOrderPlacementSetup
    {
        $currency ??= static::DEFAULT_CURRENCY_CODE;
        $customerTransfer = $this->getAgenticCommerceHelper()->haveAgenticCommerceCustomer();
        $companyUserTransfer = $this->haveCompanyUserForCustomer($customerTransfer);
        $consentTransfer = $this->haveOrderPlaceConsent($customerTransfer, AgenticCommerceConfig::PRINCIPAL_TYPE_COMPANY_USER, $companyUserTransfer->getUuidOrFail(), $consentLimit, $currency);

        return new AgenticCommerceOrderPlacementSetup(
            $this->createCompanyUserPrincipal($customerTransfer, $companyUserTransfer),
            $companyUserTransfer,
            static::DEFAULT_STORE_NAME,
            $currency,
            $consentTransfer,
            $customerTransfer,
        );
    }

    public function haveCustomerWithTwoCompanyUsersAndConsentForTheFirst(): AgenticCommerceOrderPlacementSetup
    {
        $customerTransfer = $this->getAgenticCommerceHelper()->haveAgenticCommerceCustomer();
        $firstCompanyUserTransfer = $this->haveCompanyUserForCustomer($customerTransfer);
        $secondCompanyUserTransfer = $this->haveCompanyUserForCustomer($customerTransfer);
        $consentTransfer = $this->haveOrderPlaceConsent($customerTransfer, AgenticCommerceConfig::PRINCIPAL_TYPE_COMPANY_USER, $firstCompanyUserTransfer->getUuidOrFail(), null, static::DEFAULT_CURRENCY_CODE);

        return new AgenticCommerceOrderPlacementSetup(
            $this->createCompanyUserPrincipal($customerTransfer, $firstCompanyUserTransfer),
            $firstCompanyUserTransfer,
            static::DEFAULT_STORE_NAME,
            static::DEFAULT_CURRENCY_CODE,
            $consentTransfer,
            $customerTransfer,
            $secondCompanyUserTransfer,
        );
    }

    public function haveCompanyUserWithPlaceOrderLimit(
        int $limit,
        string $storeName,
        string $currencyCode,
        ?int $approverLimit = null
    ): AgenticCommerceOrderPlacementSetup {
        $this->registerQuoteApprovalPermissionPlugins();
        $companyUserTransfer = $this->haveCompanyUserForCustomer($this->getCustomerDataHelper()->haveCustomer());
        $this->assignRoleWithPermission($companyUserTransfer, $this->createConfiguredPermission(PlaceOrderPermissionPlugin::KEY, $storeName, $currencyCode, $limit));

        $approverCompanyUserTransfer = null;
        if ($approverLimit !== null) {
            $approverCompanyUserTransfer = $this->haveApproverFor(
                $companyUserTransfer,
                $this->createConfiguredPermission(ApproveQuotePermissionPlugin::KEY, $storeName, $currencyCode, $approverLimit),
            );
        }

        return new AgenticCommerceOrderPlacementSetup(
            $this->createCompanyUserPrincipal($companyUserTransfer->getCustomerOrFail(), $companyUserTransfer),
            $companyUserTransfer,
            $storeName,
            $currencyCode,
            approverCompanyUserTransfer: $approverCompanyUserTransfer,
        );
    }

    public function addPlaceOrderLimitRole(AgenticCommerceOrderPlacementSetup $setup, int $limit): void
    {
        $companyUserTransfer = $setup->getCompanyUser();
        $existingCompanyRoleTransfers = $companyUserTransfer->getCompanyRoleCollectionOrFail()->getRoles()->getArrayCopy();
        $companyRoleTransfer = $this->getCompanyRoleHelper()->haveCompanyRoleWithPermissions(
            [CompanyRoleTransfer::FK_COMPANY => $companyUserTransfer->getFkCompanyOrFail()],
            [$this->createConfiguredPermission(PlaceOrderPermissionPlugin::KEY, $setup->getStoreName(), $setup->getCurrencyCode(), $limit)],
        );
        $this->getCompanyRoleHelper()->assignCompanyRoles($companyUserTransfer, [...$existingCompanyRoleTransfers, $companyRoleTransfer]);
    }

    public function haveQuoteFor(AgenticCommerceOrderPlacementSetup $setup, int $grandTotal, ?string $currency = null): QuoteTransfer
    {
        $customerTransfer = $setup->getCustomer();

        return (new QuoteTransfer())
            ->setCustomer(
                (new CustomerTransfer())
                    ->setIdCustomer($customerTransfer->getIdCustomer())
                    ->setCustomerReference($customerTransfer->getCustomerReference()),
            )
            ->setStore((new StoreTransfer())->setName($setup->getStoreName()))
            ->setCurrency((new CurrencyTransfer())->setCode($currency ?? $setup->getCurrencyCode()))
            ->setTotals((new TotalsTransfer())->setGrandTotal($grandTotal));
    }

    public function haveQuoteForSecondCompanyUser(AgenticCommerceOrderPlacementSetup $setup, int $grandTotal): QuoteTransfer
    {
        $quoteTransfer = $this->haveQuoteFor($setup, $grandTotal);
        $quoteTransfer->getCustomerOrFail()->setCompanyUserTransfer($setup->getOtherCompanyUser());

        return $quoteTransfer;
    }

    public function haveQuoteWaitingForApproval(AgenticCommerceOrderPlacementSetup $setup, int $grandTotal): QuoteTransfer
    {
        return $this->haveQuoteFor($setup, $grandTotal)
            ->addQuoteApproval((new QuoteApprovalTransfer())->setStatus(QuoteApprovalConfig::STATUS_WAITING));
    }

    public function haveApprovedQuote(AgenticCommerceOrderPlacementSetup $setup, int $grandTotal): QuoteTransfer
    {
        return $this->haveQuoteFor($setup, $grandTotal)
            ->addQuoteApproval((new QuoteApprovalTransfer())->setStatus(QuoteApprovalConfig::STATUS_APPROVED));
    }

    public function haveDeclinedQuote(AgenticCommerceOrderPlacementSetup $setup, int $grandTotal): QuoteTransfer
    {
        return $this->haveQuoteFor($setup, $grandTotal)
            ->addQuoteApproval((new QuoteApprovalTransfer())->setStatus(QuoteApprovalConfig::STATUS_DECLINED));
    }

    public function buildCheckRequest(
        AgenticCommerceOrderPlacementSetup $setup,
        QuoteTransfer $quoteTransfer
    ): AgenticCommerceOrderPlacementCheckRequestTransfer {
        $principalTransfer = $setup->getPrincipal();
        $scopes = [AgenticCommerceConfig::SCOPE_ORDER_PLACE];

        if ($setup->findConsent() !== null) {
            return (new AgenticCommerceOrderPlacementCheckRequestTransfer())
                ->setContext(
                    (new AgenticCommerceContextTransfer())
                        ->setConsentUuid($setup->findConsent()->getUuidOrFail())
                        ->setScopes($scopes),
                )
                ->setQuote($quoteTransfer);
        }

        return (new AgenticCommerceOrderPlacementCheckRequestTransfer())
            ->setConsent(
                (new AgenticCommerceConsentTransfer())
                    ->setCustomerReference($principalTransfer->getCustomerReference())
                    ->setPrincipalType($principalTransfer->getPrincipalType())
                    ->setPrincipalReference($principalTransfer->getPrincipalReference())
                    ->setPrincipal($principalTransfer)
                    ->setStoreName($setup->getStoreName())
                    ->setGrantedScopes($scopes),
            )
            ->setContext(
                (new AgenticCommerceContextTransfer())
                    ->setPrincipalType($principalTransfer->getPrincipalType())
                    ->setPrincipalReference($principalTransfer->getPrincipalReference())
                    ->setCompanyUserUuid($principalTransfer->getPrincipalReference())
                    ->setStoreName($setup->getStoreName())
                    ->setScopes($scopes),
            )
            ->setQuote($quoteTransfer);
    }

    /**
     * @param list<string> $constraintTypes
     */
    public function declareConsentConstraintTypes(array $constraintTypes): void
    {
        $this->getAgenticCommerceHelper()->setConsentConstraintPlugins(array_map(
            fn (string $constraintType) => $this->getAgenticCommerceHelper()->createConstraintPlugin($constraintType, true, false),
            $constraintTypes,
        ));
    }

    public function revokeConsent(AgenticCommerceOrderPlacementSetup $setup): void
    {
        SpyAgenticCommerceConsentQuery::create()
            ->filterByUuid($setup->getConsentUuid())
            ->update([static::COLUMN_STATUS => AgenticCommerceConfig::CONSENT_STATUS_REVOKED]);
    }

    public function expireConsent(AgenticCommerceOrderPlacementSetup $setup): void
    {
        SpyAgenticCommerceConsentQuery::create()
            ->filterByUuid($setup->getConsentUuid())
            ->update([static::COLUMN_EXPIRES_AT => (new DateTime(static::EXPIRED_AT))->format(static::DATE_TIME_FORMAT)]);
    }

    public function removeOrderPlaceScope(AgenticCommerceOrderPlacementSetup $setup): void
    {
        SpyAgenticCommerceConsentQuery::create()
            ->filterByUuid($setup->getConsentUuid())
            ->update([static::COLUMN_GRANTED_SCOPES => json_encode([static::SCOPE_CATALOG_READ], JSON_THROW_ON_ERROR)]);
    }

    public function deactivateCompanyUserWithoutPlugins(CompanyUserTransfer $companyUserTransfer): void
    {
        SpyCompanyUserQuery::create()
            ->filterByIdCompanyUser($companyUserTransfer->getIdCompanyUserOrFail())
            ->update([static::COLUMN_IS_ACTIVE => false]);
    }

    public function haveSavedOrder(AgenticCommerceOrderPlacementSetup $setup): SaveOrderTransfer
    {
        $this->getOmsHelper()->configureTestStateMachine([static::STATE_MACHINE_PROCESS_NAME]);

        $saveOrderTransfer = $this->getSalesDataHelper()->haveOrder(
            [CustomerTransfer::CUSTOMER_REFERENCE => $setup->getCustomerReference()],
            static::STATE_MACHINE_PROCESS_NAME,
        );

        $idSalesOrder = $saveOrderTransfer->getIdSalesOrderOrFail();
        $this->getDataCleanupHelper()->_addCleanup(function () use ($idSalesOrder): void {
            $this->deleteSalesOrder($idSalesOrder);
        });

        return $saveOrderTransfer;
    }

    public function haveAttributedOrder(AgenticCommerceOrderPlacementSetup $setup): int
    {
        $idSalesOrder = $this->haveSavedOrder($setup)->getIdSalesOrderOrFail();

        (new SpyAgenticCommerceSalesOrder())
            ->setFkSalesOrder($idSalesOrder)
            ->setFkAgenticCommerceConsentEvent((string)$setup->getLatestTermsEventId())
            ->save();

        return $idSalesOrder;
    }

    /**
     * @param list<\Generated\Shared\Transfer\CategoryTransfer> $extraParentCategoryTransfers
     */
    public function haveCategoryBelow(CategoryTransfer $parentCategoryTransfer, array $extraParentCategoryTransfers = []): CategoryTransfer
    {
        $extraParentNodeTransfers = new ArrayObject();

        foreach ($extraParentCategoryTransfers as $extraParentCategoryTransfer) {
            $extraParentNodeTransfers->append($extraParentCategoryTransfer->getCategoryNodeOrFail());
        }

        $categoryTransfer = $this->getCategoryDataHelper()->haveLocalizedCategory([
            CategoryTransfer::PARENT_CATEGORY_NODE => $parentCategoryTransfer->getCategoryNodeOrFail(),
            CategoryTransfer::EXTRA_PARENTS => $extraParentNodeTransfers,
        ]);

        // The product category reader joins the category's localized attributes, and the test store has no locales to create them for.
        $this->getCategoryDataHelper()->haveCategoryLocalizedAttributeForCategory($categoryTransfer->getIdCategoryOrFail(), [
            static::CATEGORY_ATTRIBUTE_NAME => $categoryTransfer->getCategoryKeyOrFail(),
            LocalizedAttributesTransfer::LOCALE => $this->getLocator()->locale()->facade()->getCurrentLocale(),
        ]);

        return $categoryTransfer;
    }

    public function getRootCategory(): CategoryTransfer
    {
        return $this->getLocator()->category()->facade()
            ->findCategory((new CategoryCriteriaTransfer())->setIdCategory(static::ID_CATEGORY_ROOT));
    }

    public function haveQuoteWithProductInCategory(CategoryTransfer $categoryTransfer): QuoteTransfer
    {
        $productAbstractTransfer = $this->getProductDataHelper()->haveProductAbstract();
        $this->getProductCategoryDataHelper()->haveProductCategoryForCategory($categoryTransfer->getIdCategoryOrFail(), [
            ProductCategoryTransfer::FK_PRODUCT_ABSTRACT => $productAbstractTransfer->getIdProductAbstractOrFail(),
        ]);

        return (new QuoteTransfer())->addItem(
            (new ItemTransfer())
                ->setIdProductAbstract($productAbstractTransfer->getIdProductAbstractOrFail())
                ->setSku($productAbstractTransfer->getSkuOrFail()),
        );
    }

    public function haveOrderBudget(AgenticCommerceOrderPlacementSetup $setup, int $amount, string $period): void
    {
        $this->getAgenticCommerceHelper()->haveAgenticCommerceConsentConstraint(
            $setup->findConsent(),
            AgenticCommerceConfig::CONSTRAINT_TYPE_ORDER_BUDGET,
            [
                AgenticCommerceConfig::CONSTRAINT_VALUE_KEY_AMOUNT => $amount,
                AgenticCommerceConfig::CONSTRAINT_VALUE_KEY_CURRENCY => $setup->getCurrencyCode(),
                AgenticCommerceConfig::CONSTRAINT_VALUE_KEY_PERIOD => $period,
            ],
        );
    }

    public function haveAttributedOrderWithGrandTotal(AgenticCommerceOrderPlacementSetup $setup, int $grandTotal): int
    {
        $idSalesOrder = $this->haveAttributedOrder($setup);

        (new SpySalesOrderTotals())
            ->setFkSalesOrder($idSalesOrder)
            ->setGrandTotal($grandTotal)
            ->save();

        return $idSalesOrder;
    }

    public function countAttributionRowsOf(int $idSalesOrder): int
    {
        return SpyAgenticCommerceSalesOrderQuery::create()->filterByFkSalesOrder($idSalesOrder)->count();
    }

    public function findAttributedConsentEventIdOf(int $idSalesOrder): ?int
    {
        $consentEventId = SpyAgenticCommerceSalesOrderQuery::create()->findOneByFkSalesOrder($idSalesOrder)?->getFkAgenticCommerceConsentEvent();

        return $consentEventId === null ? null : (int)$consentEventId;
    }

    public function deleteConsentEvent(int $idAgenticCommerceConsentEvent): void
    {
        SpyAgenticCommerceConsentEventQuery::create()->filterByIdAgenticCommerceConsentEvent($idAgenticCommerceConsentEvent)->delete();
    }

    protected function createCustomerConsentSetup(?int $consentLimit, string $currency, bool $withTermsEvent): AgenticCommerceOrderPlacementSetup
    {
        $customerTransfer = $this->getAgenticCommerceHelper()->haveAgenticCommerceCustomer();
        $consentTransfer = $this->haveOrderPlaceConsent(
            $customerTransfer,
            AgenticCommerceConfig::PRINCIPAL_TYPE_CUSTOMER,
            $customerTransfer->getCustomerReferenceOrFail(),
            $consentLimit,
            $currency,
        );
        $latestTermsEventId = $withTermsEvent
            ? $this->getAgenticCommerceHelper()->haveAgenticCommerceConsentGrantedEvent($consentTransfer, AgenticCommerceHelper::CLIENT_NAME)
            : null;

        return new AgenticCommerceOrderPlacementSetup(
            (new AgenticCommercePrincipalTransfer())
                ->setPrincipalType(AgenticCommerceConfig::PRINCIPAL_TYPE_CUSTOMER)
                ->setPrincipalReference($customerTransfer->getCustomerReferenceOrFail())
                ->setCustomerReference($customerTransfer->getCustomerReferenceOrFail()),
            null,
            static::DEFAULT_STORE_NAME,
            $currency,
            $consentTransfer,
            $customerTransfer,
            latestTermsEventId: $latestTermsEventId,
        );
    }

    protected function haveOrderPlaceConsent(
        CustomerTransfer $customerTransfer,
        string $principalType,
        string $principalReference,
        ?int $consentLimit,
        string $currency
    ): AgenticCommerceConsentTransfer {
        $this->declareConsentConstraintTypes([AgenticCommerceConfig::CONSTRAINT_TYPE_ORDER_TOTAL_LIMIT]);
        $this->getAgenticCommerceHelper()->setOrderConstraintCheckerPlugins([new OrderTotalLimitOrderConstraintCheckerPlugin()]);
        $consentTransfer = $this->getAgenticCommerceHelper()->haveAgenticCommerceConsentForCustomer($customerTransfer, [
            AgenticCommerceConsentTransfer::PRINCIPAL_TYPE => $principalType,
            AgenticCommerceConsentTransfer::PRINCIPAL_REFERENCE => $principalReference,
            AgenticCommerceConsentTransfer::GRANTED_SCOPES => [AgenticCommerceConfig::SCOPE_ORDER_PLACE],
        ]);

        if ($consentLimit !== null) {
            $this->getAgenticCommerceHelper()->haveAgenticCommerceConsentConstraint(
                $consentTransfer,
                AgenticCommerceConfig::CONSTRAINT_TYPE_ORDER_TOTAL_LIMIT,
                [
                    AgenticCommerceConfig::CONSTRAINT_VALUE_KEY_AMOUNT => $consentLimit,
                    AgenticCommerceConfig::CONSTRAINT_VALUE_KEY_CURRENCY => $currency,
                ],
            );
        }

        return $consentTransfer;
    }

    protected function haveCompanyUserForCustomer(CustomerTransfer $customerTransfer): CompanyUserTransfer
    {
        $companyTransfer = $this->getCompanyHelper()->haveActiveCompany([CompanyTransfer::STATUS => static::COMPANY_STATUS_APPROVED]);
        $companyBusinessUnitTransfer = $this->getCompanyBusinessUnitHelper()->haveCompanyBusinessUnit([
            CompanyBusinessUnitTransfer::FK_COMPANY => $companyTransfer->getIdCompanyOrFail(),
        ]);

        return $this->getCompanyUserHelper()->haveCompanyUser([
            CompanyUserTransfer::CUSTOMER => $customerTransfer,
            CompanyUserTransfer::FK_CUSTOMER => $customerTransfer->getIdCustomerOrFail(),
            CompanyUserTransfer::FK_COMPANY => $companyTransfer->getIdCompanyOrFail(),
            CompanyUserTransfer::FK_COMPANY_BUSINESS_UNIT => $companyBusinessUnitTransfer->getIdCompanyBusinessUnitOrFail(),
            CompanyUserTransfer::IS_ACTIVE => true,
        ]);
    }

    protected function createCompanyUserPrincipal(
        CustomerTransfer $customerTransfer,
        CompanyUserTransfer $companyUserTransfer
    ): AgenticCommercePrincipalTransfer {
        return (new AgenticCommercePrincipalTransfer())
            ->setPrincipalType(AgenticCommerceConfig::PRINCIPAL_TYPE_COMPANY_USER)
            ->setPrincipalReference($companyUserTransfer->getUuidOrFail())
            ->setCustomerReference($customerTransfer->getCustomerReferenceOrFail());
    }

    protected function registerQuoteApprovalPermissionPlugins(): void
    {
        $this->getDependencyHelper()->setDependency(PermissionDependencyProvider::PLUGINS_PERMISSION, [
            new PlaceOrderPermissionPlugin(),
            new ApproveQuotePermissionPlugin(),
        ]);
        $this->getDependencyHelper()->setDependency(PermissionDependencyProvider::PLUGINS_PERMISSION_STORAGE, [new PermissionStoragePlugin()]);
        $this->getLocator()->permission()->facade()->syncPermissionPlugins();
    }

    protected function createConfiguredPermission(string $permissionKey, string $storeName, string $currencyCode, int $limit): PermissionTransfer
    {
        return $this->getLocator()->permission()->facade()
            ->findPermissionByKey($permissionKey)
            ->setConfiguration([
                PlaceOrderPermissionPlugin::FIELD_STORE_MULTI_CURRENCY => [$storeName => [$currencyCode => $limit]],
            ]);
    }

    protected function haveApproverFor(CompanyUserTransfer $companyUserTransfer, PermissionTransfer $permissionTransfer): CompanyUserTransfer
    {
        $customerTransfer = $this->getCustomerDataHelper()->haveCustomer();
        $approverCompanyUserTransfer = $this->getCompanyUserHelper()->haveCompanyUser([
            CompanyUserTransfer::CUSTOMER => $customerTransfer,
            CompanyUserTransfer::FK_CUSTOMER => $customerTransfer->getIdCustomerOrFail(),
            CompanyUserTransfer::FK_COMPANY => $companyUserTransfer->getFkCompanyOrFail(),
            CompanyUserTransfer::FK_COMPANY_BUSINESS_UNIT => $companyUserTransfer->getFkCompanyBusinessUnitOrFail(),
            CompanyUserTransfer::IS_ACTIVE => true,
        ]);
        $this->assignRoleWithPermission($approverCompanyUserTransfer, $permissionTransfer);

        return $approverCompanyUserTransfer;
    }

    protected function assignRoleWithPermission(CompanyUserTransfer $companyUserTransfer, PermissionTransfer $permissionTransfer): void
    {
        $companyRoleTransfer = $this->getCompanyRoleHelper()->haveCompanyRoleWithPermissions(
            [CompanyRoleTransfer::FK_COMPANY => $companyUserTransfer->getFkCompanyOrFail()],
            [$permissionTransfer],
        );
        $this->getCompanyRoleHelper()->assignCompanyRoles($companyUserTransfer, [$companyRoleTransfer]);
    }

    protected function deleteSalesOrder(int $idSalesOrder): void
    {
        $idSalesOrderItems = SpySalesOrderItemQuery::create()
            ->filterByFkSalesOrder($idSalesOrder)
            ->select([SpySalesOrderItemTableMap::COL_ID_SALES_ORDER_ITEM])
            ->find()
            ->getData();

        SpyOmsOrderItemStateHistoryQuery::create()->filterByFkSalesOrderItem_In($idSalesOrderItems)->delete();
        SpySalesOrderItemQuery::create()->filterByIdSalesOrderItem_In($idSalesOrderItems)->delete();
        SpySalesOrderTotalsQuery::create()->filterByFkSalesOrder($idSalesOrder)->delete();
        SpySalesOrderQuery::create()->filterByIdSalesOrder($idSalesOrder)->delete();
    }

    protected function getAgenticCommerceHelper(): AgenticCommerceHelper
    {
        /** @var \SprykerFeatureTest\Shared\AgenticCommerce\Helper\AgenticCommerceHelper $agenticCommerceHelper */
        $agenticCommerceHelper = $this->getModule('\\' . AgenticCommerceHelper::class);

        return $agenticCommerceHelper;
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

    protected function getSalesDataHelper(): SalesDataHelper
    {
        /** @var \SprykerTest\Shared\Sales\Helper\SalesDataHelper $salesDataHelper */
        $salesDataHelper = $this->getModule('\\' . SalesDataHelper::class);

        return $salesDataHelper;
    }

    protected function getOmsHelper(): OmsHelper
    {
        /** @var \SprykerTest\Zed\Oms\Helper\OmsHelper $omsHelper */
        $omsHelper = $this->getModule('\\' . OmsHelper::class);

        return $omsHelper;
    }

    protected function getCategoryDataHelper(): CategoryDataHelper
    {
        /** @var \SprykerTest\Zed\Category\Helper\CategoryDataHelper $categoryDataHelper */
        $categoryDataHelper = $this->getModule('\\' . CategoryDataHelper::class);

        return $categoryDataHelper;
    }

    protected function getProductDataHelper(): ProductDataHelper
    {
        /** @var \SprykerTest\Shared\Product\Helper\ProductDataHelper $productDataHelper */
        $productDataHelper = $this->getModule('\\' . ProductDataHelper::class);

        return $productDataHelper;
    }

    protected function getProductCategoryDataHelper(): ProductCategoryDataHelper
    {
        /** @var \SprykerTest\Zed\ProductCategory\Helper\ProductCategoryDataHelper $productCategoryDataHelper */
        $productCategoryDataHelper = $this->getModule('\\' . ProductCategoryDataHelper::class);

        return $productCategoryDataHelper;
    }
}
