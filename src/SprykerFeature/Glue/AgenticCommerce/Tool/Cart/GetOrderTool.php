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

class GetOrderTool implements ToolInterface
{
    public const string NAME = 'get_order';

    public const string ARGUMENT_ORDER_REFERENCE = 'order_reference';

    protected const string PATH_ORDER = '/orders/%s';

    public function __construct(
        protected ToolAccessGuardInterface $toolAccessGuard,
        protected StorefrontSubRequestInvokerInterface $storefrontSubRequestInvoker,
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

        $orderReference = $this->toolArgumentReader->findIdentifier($arguments, static::ARGUMENT_ORDER_REFERENCE);

        if ($orderReference === null) {
            return $this->toolResultFactory->createInvalidIdentifierResult(static::ARGUMENT_ORDER_REFERENCE);
        }

        $agenticCommerceToolResultTransfer = $this->storefrontSubRequestInvoker->invoke(Request::METHOD_GET, sprintf(static::PATH_ORDER, $orderReference));

        if (!$agenticCommerceToolResultTransfer->getOk()) {
            return $agenticCommerceToolResultTransfer;
        }

        return $agenticCommerceToolResultTransfer->setData($this->toolResultShaper->shape($agenticCommerceToolResultTransfer->getData(), $this->agenticCommerceConfig->getOrderResultShape()));
    }
}
