<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeature\Zed\AgenticCommerce\Business\Company;

use Generated\Shared\Transfer\AgenticCommerceCompanyAdminRevocationRequestTransfer;
use Generated\Shared\Transfer\AgenticCommerceConsentCollectionResponseTransfer;
use Generated\Shared\Transfer\AgenticCommerceConsentRevocationRequestTransfer;
use Generated\Shared\Transfer\ErrorTransfer;
use SprykerFeature\Shared\AgenticCommerce\AgenticCommerceConfig;
use SprykerFeature\Zed\AgenticCommerce\Business\Consent\ConsentRevokerInterface;
use SprykerFeature\Zed\AgenticCommerce\Persistence\AgenticCommerceRepositoryInterface;

class CompanyAdminConsentRevoker implements CompanyAdminConsentRevokerInterface
{
    public function __construct(
        protected AgenticCommerceRepositoryInterface $agenticCommerceRepository,
        protected CompanyAdminCheckerInterface $companyAdminChecker,
        protected ConsentRevokerInterface $consentRevoker
    ) {
    }

    public function revokeAgenticCommerceConsentByCompanyAdmin(
        AgenticCommerceCompanyAdminRevocationRequestTransfer $agenticCommerceCompanyAdminRevocationRequestTransfer
    ): AgenticCommerceConsentCollectionResponseTransfer {
        $idCompany = $agenticCommerceCompanyAdminRevocationRequestTransfer->getIdCompanyOrFail();

        $errorCollectionTransfer = $this->companyAdminChecker->validateCompanyAdmin(
            $agenticCommerceCompanyAdminRevocationRequestTransfer->getCompanyUserUuidOrFail(),
            $idCompany,
        );

        if ($errorCollectionTransfer->getErrors()->count() !== 0) {
            return (new AgenticCommerceConsentCollectionResponseTransfer())->setErrors($errorCollectionTransfer->getErrors());
        }

        $agenticCommerceConsentTransfer = $this->agenticCommerceRepository->findAgenticCommerceConsentByUuid(
            $agenticCommerceCompanyAdminRevocationRequestTransfer->getConsentUuidOrFail(),
        );

        if (
            $agenticCommerceConsentTransfer === null
            || $agenticCommerceConsentTransfer->getPrincipalType() !== AgenticCommerceConfig::PRINCIPAL_TYPE_COMPANY_USER
            || !$this->companyAdminChecker->isActiveCompanyUserOfCompany($agenticCommerceConsentTransfer->getPrincipalReferenceOrFail(), $idCompany)
        ) {
            return $this->createErrorResponse(AgenticCommerceConfig::ERROR_CONSENT_NOT_IN_COMPANY);
        }

        $agenticCommerceConsentCollectionResponseTransfer = $this->consentRevoker->revokeAgenticCommerceConsentsBySystem(
            (new AgenticCommerceConsentRevocationRequestTransfer())
                ->addConsentUuid($agenticCommerceConsentTransfer->getUuidOrFail())
                ->setRevokedBy(AgenticCommerceConfig::CONSENT_REVOKED_BY_COMPANY_ADMIN)
                ->setActorReference($agenticCommerceCompanyAdminRevocationRequestTransfer->getCompanyUserUuidOrFail())
                ->setRequestClientData($agenticCommerceCompanyAdminRevocationRequestTransfer->getRequestClientData()),
        );

        if (
            $agenticCommerceConsentCollectionResponseTransfer->getErrors()->count() === 0
            && $agenticCommerceConsentCollectionResponseTransfer->getAgenticCommerceConsents()->count() === 0
        ) {
            return $agenticCommerceConsentCollectionResponseTransfer->addError((new ErrorTransfer())->setMessage(AgenticCommerceConfig::ERROR_CONSENT_NOT_ACTIVE));
        }

        return $agenticCommerceConsentCollectionResponseTransfer;
    }

    protected function createErrorResponse(string $message): AgenticCommerceConsentCollectionResponseTransfer
    {
        return (new AgenticCommerceConsentCollectionResponseTransfer())->addError((new ErrorTransfer())->setMessage($message));
    }
}
