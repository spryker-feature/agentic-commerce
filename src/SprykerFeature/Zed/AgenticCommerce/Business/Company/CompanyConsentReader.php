<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeature\Zed\AgenticCommerce\Business\Company;

use Generated\Shared\Transfer\AgenticCommerceCompanyConsentCriteriaTransfer;
use Generated\Shared\Transfer\AgenticCommerceConsentCollectionTransfer;
use Generated\Shared\Transfer\AgenticCommerceConsentConditionsTransfer;
use Generated\Shared\Transfer\AgenticCommerceConsentCriteriaTransfer;
use Generated\Shared\Transfer\CompanyUserCriteriaFilterTransfer;
use Generated\Shared\Transfer\CustomerTransfer;
use Generated\Shared\Transfer\FilterTransfer;
use Propel\Runtime\ActiveQuery\Criteria;
use Spryker\Zed\CompanyUser\Business\CompanyUserFacadeInterface;
use SprykerFeature\Shared\AgenticCommerce\AgenticCommerceConfig as SharedAgenticCommerceConfig;
use SprykerFeature\Zed\AgenticCommerce\AgenticCommerceConfig;
use SprykerFeature\Zed\AgenticCommerce\Business\Consent\ConsentReaderInterface;
use SprykerFeature\Zed\AgenticCommerce\Persistence\AgenticCommerceRepositoryInterface;

class CompanyConsentReader implements CompanyConsentReaderInterface
{
    protected const int MINIMUM_BATCH_SIZE = 1;

    /**
     * @uses \Orm\Zed\CompanyUser\Persistence\Map\SpyCompanyUserTableMap::COL_ID_COMPANY_USER
     */
    protected const string COLUMN_ID_COMPANY_USER = 'spy_company_user.id_company_user';

    public function __construct(
        protected CompanyUserFacadeInterface $companyUserFacade,
        protected CompanyAdminCheckerInterface $companyAdminChecker,
        protected ConsentReaderInterface $consentReader,
        protected AgenticCommerceRepositoryInterface $agenticCommerceRepository,
        protected AgenticCommerceConfig $agenticCommerceConfig
    ) {
    }

    public function getAgenticCommerceConsentsByCompany(
        AgenticCommerceCompanyConsentCriteriaTransfer $agenticCommerceCompanyConsentCriteriaTransfer
    ): AgenticCommerceConsentCollectionTransfer {
        $agenticCommerceCompanyConsentConditionsTransfer = $agenticCommerceCompanyConsentCriteriaTransfer->getAgenticCommerceCompanyConsentConditionsOrFail();
        $idCompany = $agenticCommerceCompanyConsentConditionsTransfer->getIdCompanyOrFail();
        $agenticCommerceConsentCollectionTransfer = new AgenticCommerceConsentCollectionTransfer();

        $errorCollectionTransfer = $this->companyAdminChecker->validateCompanyAdmin($agenticCommerceCompanyConsentConditionsTransfer->getCompanyUserUuidOrFail(), $idCompany);

        if ($errorCollectionTransfer->getErrors()->count() !== 0) {
            return $agenticCommerceConsentCollectionTransfer;
        }

        $batchSize = max(static::MINIMUM_BATCH_SIZE, $this->agenticCommerceConfig->getCompanyConsentReadBatchSize());
        $offset = 0;

        do {
            $customerTransfersByCompanyUserUuid = $this->getCustomersByCompanyUserUuid($idCompany, $batchSize, $offset);
            $this->addActiveConsentsOfCompanyUsers($agenticCommerceConsentCollectionTransfer, $customerTransfersByCompanyUserUuid);
            $offset += $batchSize;
            $isFullBatch = count($customerTransfersByCompanyUserUuid) === $batchSize;
        } while ($isFullBatch);

        return $agenticCommerceConsentCollectionTransfer;
    }

    /**
     * @return array<string, \Generated\Shared\Transfer\CustomerTransfer>
     */
    protected function getCustomersByCompanyUserUuid(int $idCompany, int $limit, int $offset): array
    {
        $filterTransfer = (new FilterTransfer())
            ->setLimit($limit)
            ->setOffset($offset)
            ->setOrderBy(static::COLUMN_ID_COMPANY_USER)
            ->setOrderDirection(Criteria::ASC);

        $companyUserCriteriaFilterTransfer = (new CompanyUserCriteriaFilterTransfer())
            ->setIdCompany($idCompany)
            ->setIsActive(true)
            ->setFilter($filterTransfer);

        $companyUserCollectionTransfer = $this->companyUserFacade->getRawCompanyUsersByCriteria($companyUserCriteriaFilterTransfer);

        $customerTransfersByCompanyUserUuid = [];

        foreach ($companyUserCollectionTransfer->getCompanyUsers() as $companyUserTransfer) {
            $customerTransfersByCompanyUserUuid[$companyUserTransfer->getUuidOrFail()] = $companyUserTransfer->getCustomer() ?? new CustomerTransfer();
        }

        return $customerTransfersByCompanyUserUuid;
    }

    /**
     * @param array<string, \Generated\Shared\Transfer\CustomerTransfer> $customerTransfersByCompanyUserUuid
     */
    protected function addActiveConsentsOfCompanyUsers(
        AgenticCommerceConsentCollectionTransfer $agenticCommerceConsentCollectionTransfer,
        array $customerTransfersByCompanyUserUuid
    ): void {
        if ($customerTransfersByCompanyUserUuid === []) {
            return;
        }

        $agenticCommerceConsentConditionsTransfer = (new AgenticCommerceConsentConditionsTransfer())
            ->addPrincipalType(SharedAgenticCommerceConfig::PRINCIPAL_TYPE_COMPANY_USER)
            ->setPrincipalReferences(array_map('strval', array_keys($customerTransfersByCompanyUserUuid)))
            ->addStatus(SharedAgenticCommerceConfig::CONSENT_STATUS_ACTIVE);

        $agenticCommerceConsentCriteriaTransfer = (new AgenticCommerceConsentCriteriaTransfer())
            ->setAgenticCommerceConsentConditions($agenticCommerceConsentConditionsTransfer);

        $agenticCommerceConsentTransfers = $this->consentReader
            ->getAgenticCommerceConsentCollection($agenticCommerceConsentCriteriaTransfer)
            ->getAgenticCommerceConsents();

        $agenticCommerceConsentIds = [];

        foreach ($agenticCommerceConsentTransfers as $agenticCommerceConsentTransfer) {
            $agenticCommerceConsentIds[] = $agenticCommerceConsentTransfer->getIdAgenticCommerceConsentOrFail();
        }

        $clientNamesAtConsent = $this->agenticCommerceRepository->getClientNamesAtConsentIndexedByIdConsent($agenticCommerceConsentIds);

        foreach ($agenticCommerceConsentTransfers as $agenticCommerceConsentTransfer) {
            $customerTransfer = $customerTransfersByCompanyUserUuid[$agenticCommerceConsentTransfer->getPrincipalReferenceOrFail()];

            $consentCustomerTransfer = (new CustomerTransfer())
                ->setFirstName($customerTransfer->getFirstName())
                ->setLastName($customerTransfer->getLastName())
                ->setEmail($customerTransfer->getEmail());

            $agenticCommerceConsentTransfer
                ->setCustomer($consentCustomerTransfer)
                ->setClientNameAtConsent(
                    $clientNamesAtConsent[$agenticCommerceConsentTransfer->getIdAgenticCommerceConsentOrFail()]
                        ?? $agenticCommerceConsentTransfer->getAgenticCommerceClient()?->getName(),
                );

            $agenticCommerceConsentCollectionTransfer->addAgenticCommerceConsent($agenticCommerceConsentTransfer);
        }
    }
}
