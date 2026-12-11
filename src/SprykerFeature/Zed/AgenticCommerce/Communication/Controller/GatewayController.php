<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeature\Zed\AgenticCommerce\Communication\Controller;

use Generated\Shared\Transfer\AgenticCommerceAuthorizationDetailsTypeCollectionTransfer;
use Generated\Shared\Transfer\AgenticCommerceAuthorizationDetailsTypeCriteriaTransfer;
use Generated\Shared\Transfer\AgenticCommerceAuthorizationRequestTransfer;
use Generated\Shared\Transfer\AgenticCommerceAuthorizationResponseTransfer;
use Generated\Shared\Transfer\AgenticCommerceCartHandoffRedeemRequestTransfer;
use Generated\Shared\Transfer\AgenticCommerceCartHandoffRedeemResponseTransfer;
use Generated\Shared\Transfer\AgenticCommerceCartHandoffRequestTransfer;
use Generated\Shared\Transfer\AgenticCommerceCartHandoffResponseTransfer;
use Generated\Shared\Transfer\AgenticCommerceClientRegistrationRequestTransfer;
use Generated\Shared\Transfer\AgenticCommerceClientRegistrationResponseTransfer;
use Generated\Shared\Transfer\AgenticCommerceCompanyAdminRevocationRequestTransfer;
use Generated\Shared\Transfer\AgenticCommerceCompanyConsentCriteriaTransfer;
use Generated\Shared\Transfer\AgenticCommerceConsentCollectionRequestTransfer;
use Generated\Shared\Transfer\AgenticCommerceConsentCollectionResponseTransfer;
use Generated\Shared\Transfer\AgenticCommerceConsentCollectionTransfer;
use Generated\Shared\Transfer\AgenticCommerceConsentCriteriaTransfer;
use Generated\Shared\Transfer\AgenticCommerceConsentUsageRequestTransfer;
use Generated\Shared\Transfer\AgenticCommerceConsentUsageResponseTransfer;
use Generated\Shared\Transfer\AgenticCommerceConstraintFieldCollectionTransfer;
use Generated\Shared\Transfer\AgenticCommerceConstraintFieldRequestTransfer;
use Generated\Shared\Transfer\AgenticCommerceGrantableScopesRequestTransfer;
use Generated\Shared\Transfer\AgenticCommerceGrantableScopesResponseTransfer;
use Generated\Shared\Transfer\AgenticCommercePrincipalCollectionTransfer;
use Generated\Shared\Transfer\AgenticCommercePrincipalCustomerRequestTransfer;
use Generated\Shared\Transfer\AgenticCommercePrincipalCustomerResponseTransfer;
use Generated\Shared\Transfer\AgenticCommerceRefreshTokenRevocationRequestTransfer;
use Generated\Shared\Transfer\AgenticCommerceRefreshTokenRevocationResponseTransfer;
use Generated\Shared\Transfer\AgenticCommerceScopeCollectionTransfer;
use Generated\Shared\Transfer\AgenticCommerceScopeCriteriaTransfer;
use Generated\Shared\Transfer\CustomerTransfer;
use Spryker\Zed\Kernel\Communication\Controller\AbstractGatewayController;

/**
 * @method \SprykerFeature\Zed\AgenticCommerce\Business\AgenticCommerceFacadeInterface getFacade()
 * @method \SprykerFeature\Zed\AgenticCommerce\Communication\AgenticCommerceCommunicationFactory getFactory()
 * @method \SprykerFeature\Zed\AgenticCommerce\Persistence\AgenticCommerceRepositoryInterface getRepository()
 *
 * @SuppressWarnings("PHPMD.CouplingBetweenObjects")
 */
class GatewayController extends AbstractGatewayController
{
    public function validateAgenticCommerceAuthorizationRequestAction(
        AgenticCommerceAuthorizationRequestTransfer $agenticCommerceAuthorizationRequestTransfer
    ): AgenticCommerceAuthorizationResponseTransfer {
        return $this->getFacade()->validateAgenticCommerceAuthorizationRequest($agenticCommerceAuthorizationRequestTransfer);
    }

    public function getAgenticCommercePrincipalCandidatesAction(CustomerTransfer $customerTransfer): AgenticCommercePrincipalCollectionTransfer
    {
        return $this->getFacade()->getAgenticCommercePrincipalCandidates($customerTransfer);
    }

    public function getAgenticCommercePrincipalCustomerAction(
        AgenticCommercePrincipalCustomerRequestTransfer $agenticCommercePrincipalCustomerRequestTransfer
    ): AgenticCommercePrincipalCustomerResponseTransfer {
        return $this->getFacade()->getAgenticCommercePrincipalCustomer($agenticCommercePrincipalCustomerRequestTransfer);
    }

    public function getAgenticCommerceGrantableScopesAction(
        AgenticCommerceGrantableScopesRequestTransfer $agenticCommerceGrantableScopesRequestTransfer
    ): AgenticCommerceGrantableScopesResponseTransfer {
        return $this->getFacade()->getAgenticCommerceGrantableScopes($agenticCommerceGrantableScopesRequestTransfer);
    }

    public function getAgenticCommerceScopeCollectionAction(
        AgenticCommerceScopeCriteriaTransfer $agenticCommerceScopeCriteriaTransfer
    ): AgenticCommerceScopeCollectionTransfer {
        return $this->getFacade()->getAgenticCommerceScopeCollection($agenticCommerceScopeCriteriaTransfer);
    }

    public function getAgenticCommerceAuthorizationDetailsTypeCollectionAction(
        AgenticCommerceAuthorizationDetailsTypeCriteriaTransfer $agenticCommerceAuthorizationDetailsTypeCriteriaTransfer
    ): AgenticCommerceAuthorizationDetailsTypeCollectionTransfer {
        return $this->getFacade()->getAgenticCommerceAuthorizationDetailsTypeCollection($agenticCommerceAuthorizationDetailsTypeCriteriaTransfer);
    }

    public function createAgenticCommerceConsentCollectionAction(
        AgenticCommerceConsentCollectionRequestTransfer $agenticCommerceConsentCollectionRequestTransfer
    ): AgenticCommerceConsentCollectionResponseTransfer {
        return $this->getFacade()->createAgenticCommerceConsentCollection($agenticCommerceConsentCollectionRequestTransfer);
    }

    public function getAgenticCommerceConsentCollectionAction(
        AgenticCommerceConsentCriteriaTransfer $agenticCommerceConsentCriteriaTransfer
    ): AgenticCommerceConsentCollectionTransfer {
        return $this->getFacade()->getAgenticCommerceConsentCollection($agenticCommerceConsentCriteriaTransfer);
    }

    public function getAgenticCommerceConsentsByCompanyAction(
        AgenticCommerceCompanyConsentCriteriaTransfer $agenticCommerceCompanyConsentCriteriaTransfer
    ): AgenticCommerceConsentCollectionTransfer {
        return $this->getFacade()->getAgenticCommerceConsentsByCompany($agenticCommerceCompanyConsentCriteriaTransfer);
    }

    public function revokeAgenticCommerceConsentByCompanyAdminAction(
        AgenticCommerceCompanyAdminRevocationRequestTransfer $agenticCommerceCompanyAdminRevocationRequestTransfer
    ): AgenticCommerceConsentCollectionResponseTransfer {
        return $this->getFacade()->revokeAgenticCommerceConsentByCompanyAdmin($agenticCommerceCompanyAdminRevocationRequestTransfer);
    }

    public function updateAgenticCommerceConsentCollectionAction(
        AgenticCommerceConsentCollectionRequestTransfer $agenticCommerceConsentCollectionRequestTransfer
    ): AgenticCommerceConsentCollectionResponseTransfer {
        return $this->getFacade()->updateAgenticCommerceConsentCollection($agenticCommerceConsentCollectionRequestTransfer);
    }

    public function validateAgenticCommerceConsentUsageAction(
        AgenticCommerceConsentUsageRequestTransfer $agenticCommerceConsentUsageRequestTransfer
    ): AgenticCommerceConsentUsageResponseTransfer {
        return $this->getFacade()->validateAgenticCommerceConsentUsage($agenticCommerceConsentUsageRequestTransfer);
    }

    public function revokeAgenticCommerceRefreshTokenAction(
        AgenticCommerceRefreshTokenRevocationRequestTransfer $agenticCommerceRefreshTokenRevocationRequestTransfer
    ): AgenticCommerceRefreshTokenRevocationResponseTransfer {
        return $this->getFacade()->revokeAgenticCommerceRefreshToken($agenticCommerceRefreshTokenRevocationRequestTransfer);
    }

    public function registerAgenticCommerceClientAction(
        AgenticCommerceClientRegistrationRequestTransfer $agenticCommerceClientRegistrationRequestTransfer
    ): AgenticCommerceClientRegistrationResponseTransfer {
        return $this->getFacade()->registerAgenticCommerceClient($agenticCommerceClientRegistrationRequestTransfer);
    }

    public function getAgenticCommerceConsentConstraintFieldsAction(
        AgenticCommerceConstraintFieldRequestTransfer $agenticCommerceConstraintFieldRequestTransfer
    ): AgenticCommerceConstraintFieldCollectionTransfer {
        return $this->getFacade()->getAgenticCommerceConsentConstraintFields($agenticCommerceConstraintFieldRequestTransfer);
    }

    public function createAgenticCommerceCartHandoffAction(
        AgenticCommerceCartHandoffRequestTransfer $agenticCommerceCartHandoffRequestTransfer
    ): AgenticCommerceCartHandoffResponseTransfer {
        return $this->getFacade()->createAgenticCommerceCartHandoff($agenticCommerceCartHandoffRequestTransfer);
    }

    public function redeemAgenticCommerceCartHandoffAction(
        AgenticCommerceCartHandoffRedeemRequestTransfer $agenticCommerceCartHandoffRedeemRequestTransfer
    ): AgenticCommerceCartHandoffRedeemResponseTransfer {
        return $this->getFacade()->redeemAgenticCommerceCartHandoff($agenticCommerceCartHandoffRedeemRequestTransfer);
    }
}
