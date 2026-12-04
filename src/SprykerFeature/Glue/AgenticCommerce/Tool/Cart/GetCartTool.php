<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeature\Glue\AgenticCommerce\Tool\Cart;

use Generated\Shared\Transfer\AgenticCommerceToolResultTransfer;
use SprykerFeature\Glue\AgenticCommerce\AgenticCommerceConfig as GlueAgenticCommerceConfig;
use SprykerFeature\Glue\AgenticCommerce\Tool\Safety\ToolResultShaperInterface;
use SprykerFeature\Glue\AgenticCommerce\Tool\StorefrontSubRequestInvokerInterface;
use SprykerFeature\Glue\AgenticCommerce\Tool\ToolAccessGuardInterface;
use SprykerFeature\Glue\AgenticCommerce\Tool\ToolArgumentReaderInterface;
use SprykerFeature\Glue\AgenticCommerce\Tool\ToolInterface;
use SprykerFeature\Glue\AgenticCommerce\Tool\ToolResultFactoryInterface;
use SprykerFeature\Shared\AgenticCommerce\AgenticCommerceConfig;
use Symfony\Component\HttpFoundation\Request;

class GetCartTool implements ToolInterface
{
    public const string NAME = 'get_cart';

    public const string ARGUMENT_CART_UUID = 'cart_uuid';

    protected const string PATH_CARTS = '/carts';

    protected const string QUERY_PARAMETER_INCLUDE = 'include';

    protected const string INCLUDE_ITEMS = 'items';

    public function __construct(
        protected ToolAccessGuardInterface $toolAccessGuard,
        protected StorefrontSubRequestInvokerInterface $storefrontSubRequestInvoker,
        protected CartReaderInterface $cartReader,
        protected ToolArgumentReaderInterface $toolArgumentReader,
        protected ToolResultFactoryInterface $toolResultFactory,
        protected ToolResultShaperInterface $toolResultShaper,
        protected GlueAgenticCommerceConfig $agenticCommerceConfig
    ) {
    }

    public function getName(): string
    {
        return static::NAME;
    }

    public function getScope(): string
    {
        return AgenticCommerceConfig::SCOPE_CART_READ;
    }

    /**
     * @param array<string, mixed> $arguments
     */
    public function execute(array $arguments): AgenticCommerceToolResultTransfer
    {
        $this->toolAccessGuard->denyAccessUnlessGranted($this->getScope(), [AgenticCommerceConfig::ROLE_CUSTOMER]);

        if (!array_key_exists(static::ARGUMENT_CART_UUID, $arguments)) {
            return $this->createCartResult(
                $this->storefrontSubRequestInvoker->invoke(Request::METHOD_GET, static::PATH_CARTS, [static::QUERY_PARAMETER_INCLUDE => static::INCLUDE_ITEMS]),
            );
        }

        $cartUuid = $this->toolArgumentReader->findIdentifier($arguments, static::ARGUMENT_CART_UUID);

        if ($cartUuid === null) {
            return $this->toolResultFactory->createInvalidIdentifierResult(static::ARGUMENT_CART_UUID);
        }

        $cartResultTransfer = $this->cartReader->readCart($cartUuid);

        if (!$cartResultTransfer->getOk()) {
            return $cartResultTransfer;
        }

        $version = $this->cartReader->getVersion($cartResultTransfer->getData());
        $shapedCart = $this->toolResultShaper->shape($cartResultTransfer->getData(), $this->agenticCommerceConfig->getCartResultShape());

        return $cartResultTransfer->setData([...$shapedCart, CartReaderInterface::RESULT_KEY_ETAG => $version]);
    }

    protected function createCartResult(AgenticCommerceToolResultTransfer $agenticCommerceToolResultTransfer): AgenticCommerceToolResultTransfer
    {
        if (!$agenticCommerceToolResultTransfer->getOk()) {
            return $agenticCommerceToolResultTransfer;
        }

        return $agenticCommerceToolResultTransfer->setData($this->toolResultShaper->shape($agenticCommerceToolResultTransfer->getData(), $this->agenticCommerceConfig->getCartResultShape()));
    }
}
