<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeature\Zed\AgenticCommerce\Business\Company;

use Generated\Shared\Transfer\ErrorCollectionTransfer;

interface CompanyAdminCheckerInterface
{
    public function validateCompanyAdmin(string $companyUserUuid, int $idCompany): ErrorCollectionTransfer;

    public function isActiveCompanyUserOfCompany(string $companyUserUuid, int $idCompany): bool;
}
