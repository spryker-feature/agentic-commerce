<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeature\Glue\AgenticCommerce\Tool\Handoff;

use Generated\Shared\Transfer\AgenticCommerceCartHandoffRequestTransfer;
use Generated\Shared\Transfer\AgenticCommerceToolResultTransfer;
use SprykerFeature\Client\AgenticCommerce\AgenticCommerceClientInterface;
use SprykerFeature\Glue\AgenticCommerce\AgenticCommerceConfig as GlueAgenticCommerceConfig;
use SprykerFeature\Glue\AgenticCommerce\Context\AgenticCommerceContextReaderInterface;
use SprykerFeature\Glue\AgenticCommerce\Tool\Cart\CartReaderInterface;
use SprykerFeature\Glue\AgenticCommerce\Tool\ToolAccessGuardInterface;
use SprykerFeature\Glue\AgenticCommerce\Tool\ToolArgumentReaderInterface;
use SprykerFeature\Glue\AgenticCommerce\Tool\ToolInterface;
use SprykerFeature\Glue\AgenticCommerce\Tool\ToolResultFactoryInterface;
use SprykerFeature\Shared\AgenticCommerce\AgenticCommerceConfig;
use Symfony\Component\HttpFoundation\Response;

class GetCartHandoffLinkTool implements ToolInterface
{
    public const string NAME = 'get_cart_handoff_link';

    public const string ARGUMENT_CART_UUID = 'cart_uuid';

    public const string KEY_URL = 'url';

    public const string KEY_EXPIRES_AT = 'expires_at';

    public const string REFUSAL_HANDOFF_UNAVAILABLE = 'cart_handoff_unavailable';

    public function __construct(
        protected ToolAccessGuardInterface $toolAccessGuard,
        protected CartReaderInterface $cartReader,
        protected ToolArgumentReaderInterface $toolArgumentReader,
        protected ToolResultFactoryInterface $toolResultFactory,
        protected AgenticCommerceContextReaderInterface $agenticCommerceContextReader,
        protected AgenticCommerceClientInterface $agenticCommerceClient,
        protected GlueAgenticCommerceConfig $agenticCommerceConfig
    ) {
    }

    public function getName(): string
    {
        return static::NAME;
    }

    public function getScope(): string
    {
        return AgenticCommerceConfig::SCOPE_CART_WRITE;
    }

    /**
     * @param array<string, mixed> $arguments
     */
    public function execute(array $arguments): AgenticCommerceToolResultTransfer
    {
        $this->toolAccessGuard->denyAccessUnlessGranted($this->getScope(), [AgenticCommerceConfig::ROLE_CUSTOMER]);

        $cartUuid = $this->toolArgumentReader->findIdentifier($arguments, static::ARGUMENT_CART_UUID);

        if ($cartUuid === null) {
            return $this->toolResultFactory->createInvalidIdentifierResult(static::ARGUMENT_CART_UUID);
        }

        $consentUuid = $this->agenticCommerceContextReader->findContext()?->getConsentUuid();

        if ($consentUuid === null) {
            return $this->toolResultFactory->createRefusalResult(ToolResultFactoryInterface::REFUSAL_CONSENT_NOT_ACTIVE);
        }

        $cartResult = $this->cartReader->readCart($cartUuid);

        if (!$cartResult->getOk()) {
            return $cartResult;
        }

        $agenticCommerceCartHandoffResponseTransfer = $this->agenticCommerceClient->createCartHandoff(
            (new AgenticCommerceCartHandoffRequestTransfer())
                ->setConsentUuid($consentUuid)
                ->setQuoteUuid($cartUuid),
        );

        if ($agenticCommerceCartHandoffResponseTransfer->getErrors()->count() > 0 || $agenticCommerceCartHandoffResponseTransfer->getToken() === null) {
            return $this->toolResultFactory->createRefusalResult(static::REFUSAL_HANDOFF_UNAVAILABLE);
        }

        $url = $this->agenticCommerceConfig->getCartHandoffUrl($agenticCommerceCartHandoffResponseTransfer->getTokenOrFail());

        if ($url === '') {
            return $this->toolResultFactory->createRefusalResult(static::REFUSAL_HANDOFF_UNAVAILABLE);
        }

        return (new AgenticCommerceToolResultTransfer())
            ->setStatus(Response::HTTP_OK)
            ->setOk(true)
            ->setData([
                static::KEY_URL => $url,
                static::KEY_EXPIRES_AT => $agenticCommerceCartHandoffResponseTransfer->getExpiresAtOrFail(),
            ]);
    }
}
