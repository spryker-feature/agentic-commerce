<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeature\Zed\AgenticCommerce\Business\Company;

use Generated\Shared\Transfer\CompanyUserTransfer;
use Generated\Shared\Transfer\ErrorCollectionTransfer;
use Generated\Shared\Transfer\ErrorTransfer;
use Spryker\Zed\CompanyUser\Business\CompanyUserFacadeInterface;
use Spryker\Zed\Permission\Business\PermissionFacadeInterface;
use SprykerFeature\Shared\AgenticCommerce\AgenticCommerceConfig;
use SprykerFeature\Shared\AgenticCommerce\Plugin\Permission\ManageCompanyAgenticCommercePermissionPlugin;

class CompanyAdminChecker implements CompanyAdminCheckerInterface
{
    protected const string ERROR_MANAGE_PERMISSION_MISSING = 'agentic_commerce.company.validation.manage_permission_missing';

    public function __construct(
        protected CompanyUserFacadeInterface $companyUserFacade,
        protected PermissionFacadeInterface $permissionFacade
    ) {
    }

    public function validateCompanyAdmin(string $companyUserUuid, int $idCompany): ErrorCollectionTransfer
    {
        $errorCollectionTransfer = new ErrorCollectionTransfer();
        $companyUserTransfer = $this->findActiveCompanyUserOfCompany($companyUserUuid, $idCompany);

        if ($companyUserTransfer === null) {
            return $errorCollectionTransfer->addError((new ErrorTransfer())->setMessage(AgenticCommerceConfig::ERROR_CONSENT_NOT_IN_COMPANY));
        }

        if (!$this->permissionFacade->can(ManageCompanyAgenticCommercePermissionPlugin::KEY, $companyUserTransfer->getIdCompanyUserOrFail())) {
            return $errorCollectionTransfer->addError((new ErrorTransfer())->setMessage(static::ERROR_MANAGE_PERMISSION_MISSING));
        }

        return $errorCollectionTransfer;
    }

    public function isActiveCompanyUserOfCompany(string $companyUserUuid, int $idCompany): bool
    {
        return $this->findActiveCompanyUserOfCompany($companyUserUuid, $idCompany) !== null;
    }

    protected function findActiveCompanyUserOfCompany(string $companyUserUuid, int $idCompany): ?CompanyUserTransfer
    {
        $companyUserTransfer = $this->companyUserFacade->findActiveCompanyUserByUuid((new CompanyUserTransfer())->setUuid($companyUserUuid));

        if ($companyUserTransfer === null || $companyUserTransfer->getFkCompany() !== $idCompany) {
            return null;
        }

        return $companyUserTransfer;
    }
}
