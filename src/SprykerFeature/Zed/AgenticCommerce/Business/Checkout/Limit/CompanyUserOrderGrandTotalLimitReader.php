<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeature\Zed\AgenticCommerce\Business\Checkout\Limit;

use Generated\Shared\Transfer\AgenticCommercePrincipalTransfer;
use Generated\Shared\Transfer\CompanyUserTransfer;
use Spryker\Zed\CompanyUser\Business\CompanyUserFacadeInterface;
use Spryker\Zed\Permission\Business\PermissionFacadeInterface;

class CompanyUserOrderGrandTotalLimitReader implements OrderGrandTotalLimitReaderInterface
{
    /**
     * @uses \Spryker\Zed\QuoteApproval\Communication\Plugin\Permission\PlaceOrderPermissionPlugin::KEY
     */
    protected const string PERMISSION_KEY_PLACE_ORDER = 'PlaceOrderPermissionPlugin';

    /**
     * @uses \Spryker\Zed\QuoteApproval\Communication\Plugin\Permission\PlaceOrderPermissionPlugin::FIELD_STORE_MULTI_CURRENCY
     */
    protected const string PERMISSION_FIELD_STORE_MULTI_CURRENCY = 'store_multi_currency';

    public function __construct(
        protected CompanyUserFacadeInterface $companyUserFacade,
        protected PermissionFacadeInterface $permissionFacade
    ) {
    }

    public function findOrderTotalLimit(AgenticCommercePrincipalTransfer $principalTransfer, string $storeName, string $currencyCode): ?int
    {
        $companyUserTransfer = $this->companyUserFacade->findActiveCompanyUserByUuid(
            (new CompanyUserTransfer())->setUuid($principalTransfer->getPrincipalReferenceOrFail()),
        );

        if ($companyUserTransfer === null) {
            return null;
        }

        $orderTotalLimit = null;
        $permissionCollectionTransfer = $this->permissionFacade->getPermissionsByIdentifier((string)$companyUserTransfer->getIdCompanyUserOrFail());

        foreach ($permissionCollectionTransfer->getPermissions() as $permissionTransfer) {
            if ($permissionTransfer->getKey() !== static::PERMISSION_KEY_PLACE_ORDER) {
                continue;
            }

            $limit = $permissionTransfer->getConfiguration()[static::PERMISSION_FIELD_STORE_MULTI_CURRENCY][$storeName][$currencyCode] ?? null;

            if (is_numeric($limit)) {
                $orderTotalLimit = max($orderTotalLimit ?? (int)$limit, (int)$limit);
            }
        }

        return $orderTotalLimit;
    }
}
