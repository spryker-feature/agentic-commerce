<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeature\Glue\AgenticCommerce\Tool\Catalog;

use Generated\Shared\Transfer\AgenticCommerceToolResultTransfer;
use SprykerFeature\Glue\AgenticCommerce\AgenticCommerceConfig as GlueAgenticCommerceConfig;
use SprykerFeature\Glue\AgenticCommerce\Tool\Safety\ToolResultShaperInterface;
use SprykerFeature\Glue\AgenticCommerce\Tool\StorefrontSubRequestInvokerInterface;
use SprykerFeature\Glue\AgenticCommerce\Tool\ToolAccessGuardInterface;
use SprykerFeature\Glue\AgenticCommerce\Tool\ToolInterface;
use SprykerFeature\Shared\AgenticCommerce\AgenticCommerceConfig;
use Symfony\Component\HttpFoundation\Request;

class GetCompanyContextTool implements ToolInterface
{
    public const string NAME = 'get_company_context';

    public const string PATH_COMPANY_USERS_MINE = '/company-users/mine';

    public const string QUERY_PARAMETER_INCLUDE = 'include';

    public const string INCLUDE_COMPANY_CONTEXT = 'companies,company-business-units,company-business-unit-addresses';

    public function __construct(
        protected ToolAccessGuardInterface $toolAccessGuard,
        protected StorefrontSubRequestInvokerInterface $storefrontSubRequestInvoker,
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
        return AgenticCommerceConfig::SCOPE_COMPANY_READ;
    }

    /**
     * @param array<string, mixed> $arguments
     */
    public function execute(array $arguments): AgenticCommerceToolResultTransfer
    {
        $this->toolAccessGuard->denyAccessUnlessGranted($this->getScope(), [AgenticCommerceConfig::ROLE_CUSTOMER]);

        $agenticCommerceToolResultTransfer = $this->storefrontSubRequestInvoker->invoke(
            Request::METHOD_GET,
            static::PATH_COMPANY_USERS_MINE,
            [static::QUERY_PARAMETER_INCLUDE => static::INCLUDE_COMPANY_CONTEXT],
        );

        if (!$agenticCommerceToolResultTransfer->getOk()) {
            return $agenticCommerceToolResultTransfer;
        }

        return $agenticCommerceToolResultTransfer->setData($this->toolResultShaper->shape($agenticCommerceToolResultTransfer->getData(), $this->agenticCommerceConfig->getCompanyContextResultShape()));
    }
}
