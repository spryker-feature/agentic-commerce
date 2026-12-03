<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeature\Zed\AgenticCommerce\Business\CartHandoff;

use DateInterval;
use DateTimeImmutable;
use Generated\Shared\Transfer\AgenticCommerceCartHandoffQuoteConditionsTransfer;
use Generated\Shared\Transfer\AgenticCommerceCartHandoffQuoteCriteriaTransfer;
use Generated\Shared\Transfer\AgenticCommerceCartHandoffRequestTransfer;
use Generated\Shared\Transfer\AgenticCommerceCartHandoffResponseTransfer;
use Generated\Shared\Transfer\AgenticCommerceCartHandoffTransfer;
use Generated\Shared\Transfer\AgenticCommerceConsentTransfer;
use Generated\Shared\Transfer\ErrorTransfer;
use SprykerFeature\Shared\AgenticCommerce\AgenticCommerceConfig as SharedAgenticCommerceConfig;
use SprykerFeature\Zed\AgenticCommerce\AgenticCommerceConfig;
use SprykerFeature\Zed\AgenticCommerce\Persistence\AgenticCommerceEntityManagerInterface;
use SprykerFeature\Zed\AgenticCommerce\Persistence\AgenticCommerceRepositoryInterface;

class CartHandoffCreator implements CartHandoffCreatorInterface
{
    protected const string ERROR_CONSENT_NOT_ACTIVE = 'agentic_commerce.cart_handoff.validation.consent_not_active';

    protected const string ERROR_CART_NOT_FOUND = 'agentic_commerce.cart_handoff.validation.cart_not_found';

    protected const string ERROR_SCOPE_NOT_GRANTED = 'agentic_commerce.cart_handoff.validation.scope_not_granted';

    /**
     * @var int<1, max>
     */
    protected const int TOKEN_BYTE_COUNT = 32;

    protected const string DATE_TIME_FORMAT = 'Y-m-d H:i:s';

    protected const string BASE64_URL_SEARCH = '+/';

    protected const string BASE64_URL_REPLACEMENT = '-_';

    protected const string BASE64_PADDING = '=';

    public function __construct(
        protected AgenticCommerceRepositoryInterface $agenticCommerceRepository,
        protected AgenticCommerceEntityManagerInterface $agenticCommerceEntityManager,
        protected CartHandoffQuoteReaderInterface $cartHandoffQuoteReader,
        protected CartHandoffTokenHasherInterface $cartHandoffTokenHasher,
        protected AgenticCommerceConfig $agenticCommerceConfig
    ) {
    }

    public function createAgenticCommerceCartHandoff(
        AgenticCommerceCartHandoffRequestTransfer $agenticCommerceCartHandoffRequestTransfer
    ): AgenticCommerceCartHandoffResponseTransfer {
        $agenticCommerceCartHandoffResponseTransfer = new AgenticCommerceCartHandoffResponseTransfer();
        $agenticCommerceConsentTransfer = $this->agenticCommerceRepository->findAgenticCommerceConsentByUuid(
            $agenticCommerceCartHandoffRequestTransfer->getConsentUuidOrFail(),
        );

        if ($agenticCommerceConsentTransfer === null || $agenticCommerceConsentTransfer->getStatus() !== SharedAgenticCommerceConfig::CONSENT_STATUS_ACTIVE) {
            return $this->addError($agenticCommerceCartHandoffResponseTransfer, static::ERROR_CONSENT_NOT_ACTIVE);
        }

        if (!in_array(SharedAgenticCommerceConfig::SCOPE_CART_WRITE, $agenticCommerceConsentTransfer->getGrantedScopes(), true)) {
            return $this->addError($agenticCommerceCartHandoffResponseTransfer, static::ERROR_SCOPE_NOT_GRANTED);
        }

        $quoteUuid = $agenticCommerceCartHandoffRequestTransfer->getQuoteUuidOrFail();
        $quoteTransfer = $this->cartHandoffQuoteReader->findQuoteOfPrincipal(
            (new AgenticCommerceCartHandoffQuoteCriteriaTransfer())->setAgenticCommerceCartHandoffQuoteConditions(
                (new AgenticCommerceCartHandoffQuoteConditionsTransfer())
                    ->setQuoteUuid($quoteUuid)
                    ->setCustomerReference($agenticCommerceConsentTransfer->getCustomerReferenceOrFail())
                    ->setStoreName($agenticCommerceConsentTransfer->getStoreNameOrFail()),
            ),
        );

        if ($quoteTransfer === null) {
            return $this->addError($agenticCommerceCartHandoffResponseTransfer, static::ERROR_CART_NOT_FOUND);
        }

        $token = $this->generateToken();
        $expiresAt = (new DateTimeImmutable())->add(new DateInterval(sprintf('PT%dS', $this->agenticCommerceConfig->getCartHandoffLifetimeInSeconds())));

        $this->agenticCommerceEntityManager->createAgenticCommerceCartHandoff(
            $this->createCartHandoff($agenticCommerceConsentTransfer, $quoteUuid, $token, $expiresAt),
        );

        return $agenticCommerceCartHandoffResponseTransfer
            ->setToken($token)
            ->setExpiresAt($expiresAt->format(DateTimeImmutable::ATOM));
    }

    protected function createCartHandoff(
        AgenticCommerceConsentTransfer $agenticCommerceConsentTransfer,
        string $quoteUuid,
        string $token,
        DateTimeImmutable $expiresAt
    ): AgenticCommerceCartHandoffTransfer {
        return (new AgenticCommerceCartHandoffTransfer())
            ->setTokenHash($this->cartHandoffTokenHasher->hash($token))
            ->setIdAgenticCommerceConsent($agenticCommerceConsentTransfer->getIdAgenticCommerceConsentOrFail())
            ->setQuoteUuid($quoteUuid)
            ->setPrincipalType($agenticCommerceConsentTransfer->getPrincipalTypeOrFail())
            ->setPrincipalReference($agenticCommerceConsentTransfer->getPrincipalReferenceOrFail())
            ->setIdStore($agenticCommerceConsentTransfer->getIdStoreOrFail())
            ->setExpiresAt($expiresAt->format(static::DATE_TIME_FORMAT));
    }

    protected function generateToken(): string
    {
        return rtrim(
            strtr(base64_encode(random_bytes(static::TOKEN_BYTE_COUNT)), static::BASE64_URL_SEARCH, static::BASE64_URL_REPLACEMENT),
            static::BASE64_PADDING,
        );
    }

    protected function addError(
        AgenticCommerceCartHandoffResponseTransfer $agenticCommerceCartHandoffResponseTransfer,
        string $message
    ): AgenticCommerceCartHandoffResponseTransfer {
        return $agenticCommerceCartHandoffResponseTransfer->addError((new ErrorTransfer())->setMessage($message));
    }
}
