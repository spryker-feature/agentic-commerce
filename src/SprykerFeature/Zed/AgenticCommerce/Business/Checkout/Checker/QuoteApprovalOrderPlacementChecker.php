<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeature\Zed\AgenticCommerce\Business\Checkout\Checker;

use Generated\Shared\Transfer\AgenticCommerceOrderPlacementCheckRequestTransfer;
use Generated\Shared\Transfer\AgenticCommerceOrderPlacementCheckTransfer;
use Generated\Shared\Transfer\CheckoutResponseTransfer;
use Generated\Shared\Transfer\CompanyUserTransfer;
use Generated\Shared\Transfer\CustomerTransfer;
use Generated\Shared\Transfer\QuoteTransfer;
use Spryker\Zed\CompanyUser\Business\CompanyUserFacadeInterface;
use Spryker\Zed\QuoteApproval\Business\QuoteApprovalFacadeInterface;
use SprykerFeature\Shared\AgenticCommerce\AgenticCommerceConfig;

class QuoteApprovalOrderPlacementChecker implements OrderPlacementCheckerInterface
{
    /**
     * @uses \Spryker\Zed\QuoteApproval\Business\Quote\QuoteStatusChecker::GLOSSARY_KEY_CART_REQUIRE_APPROVAL
     */
    protected const string GLOSSARY_KEY_CART_REQUIRE_APPROVAL = 'quote_approval.cart.require_approval';

    /**
     * @uses \Spryker\Zed\QuoteApproval\Business\Quote\QuoteStatusChecker::GLOSSARY_KEY_CART_WAITING_APPROVAL
     */
    protected const string GLOSSARY_KEY_CART_WAITING_APPROVAL = 'quote_approval.cart.waiting_approval';

    /**
     * @uses \Spryker\Shared\QuoteApproval\QuoteApprovalConfig::STATUS_DECLINED
     */
    protected const string QUOTE_APPROVAL_STATUS_DECLINED = 'declined';

    protected const string REASON_DESCRIPTION_COMPANY_USER_INACTIVE = 'The company user of the consent is not active.';

    public function __construct(
        protected CompanyUserFacadeInterface $companyUserFacade,
        protected QuoteApprovalFacadeInterface $quoteApprovalFacade
    ) {
    }

    public function check(AgenticCommerceOrderPlacementCheckRequestTransfer $checkRequestTransfer): AgenticCommerceOrderPlacementCheckTransfer
    {
        $quoteTransfer = $checkRequestTransfer->getQuoteOrFail();
        $checkoutQuoteTransfer = $quoteTransfer;

        if ($quoteTransfer->getCustomer()?->getCompanyUserTransfer() === null) {
            $companyUserTransfer = $this->companyUserFacade->findActiveCompanyUserByUuid(
                (new CompanyUserTransfer())->setUuid($checkRequestTransfer->getConsentOrFail()->getPrincipalReferenceOrFail()),
            );

            if ($companyUserTransfer === null) {
                return (new AgenticCommerceOrderPlacementCheckTransfer())
                    ->setResult(AgenticCommerceConfig::RESULT_REFUSED)
                    ->setReason(AgenticCommerceConfig::REASON_CONSENT_INACTIVE)
                    ->setReasonDescription(static::REASON_DESCRIPTION_COMPANY_USER_INACTIVE);
            }

            $checkoutQuoteTransfer = $this->createQuoteWithCompanyUser($quoteTransfer, $companyUserTransfer);
        }

        $checkoutResponseTransfer = $this->quoteApprovalFacade->isQuoteReadyForCheckout($checkoutQuoteTransfer, new CheckoutResponseTransfer());
        $errorMessages = [];

        foreach ($checkoutResponseTransfer->getErrors() as $checkoutErrorTransfer) {
            $errorMessages[] = $checkoutErrorTransfer->getMessage();
        }

        if (in_array(static::GLOSSARY_KEY_CART_WAITING_APPROVAL, $errorMessages, true)) {
            return $this->createRequiresApprovalCheck($checkoutQuoteTransfer, AgenticCommerceConfig::APPROVAL_STATUS_WAITING);
        }

        if (in_array(static::GLOSSARY_KEY_CART_REQUIRE_APPROVAL, $errorMessages, true)) {
            return $this->createRequiresApprovalCheck($checkoutQuoteTransfer, $this->resolveApprovalStatus($checkoutQuoteTransfer));
        }

        return (new AgenticCommerceOrderPlacementCheckTransfer())->setResult(AgenticCommerceConfig::RESULT_ALLOWED);
    }

    protected function createQuoteWithCompanyUser(QuoteTransfer $quoteTransfer, CompanyUserTransfer $companyUserTransfer): QuoteTransfer
    {
        $customerTransfer = $quoteTransfer->getCustomer() !== null
            ? clone $quoteTransfer->getCustomer()
            : (new CustomerTransfer())->setIdCustomer($companyUserTransfer->getCustomerOrFail()->getIdCustomer());

        return (clone $quoteTransfer)->setCustomer($customerTransfer->setCompanyUserTransfer($companyUserTransfer));
    }

    protected function createRequiresApprovalCheck(QuoteTransfer $quoteTransfer, string $approvalStatus): AgenticCommerceOrderPlacementCheckTransfer
    {
        $checkTransfer = (new AgenticCommerceOrderPlacementCheckTransfer())
            ->setResult(AgenticCommerceConfig::RESULT_REQUIRES_APPROVAL)
            ->setApprovalStatus($approvalStatus);

        foreach ($this->quoteApprovalFacade->getQuoteApproverList($quoteTransfer)->getCompanyUsers() as $approverCompanyUserTransfer) {
            $checkTransfer->addApprover($approverCompanyUserTransfer);
        }

        return $checkTransfer;
    }

    protected function resolveApprovalStatus(QuoteTransfer $quoteTransfer): string
    {
        $quoteApprovalTransfers = $quoteTransfer->getQuoteApprovals()->getArrayCopy();
        $latestQuoteApprovalTransfer = end($quoteApprovalTransfers);

        if ($latestQuoteApprovalTransfer !== false && $latestQuoteApprovalTransfer->getStatus() === static::QUOTE_APPROVAL_STATUS_DECLINED) {
            return AgenticCommerceConfig::APPROVAL_STATUS_DECLINED;
        }

        return AgenticCommerceConfig::APPROVAL_STATUS_NONE;
    }
}
