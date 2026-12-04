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

class SearchProductsTool implements ToolInterface
{
    public const string NAME = 'search_products';

    public const string ARGUMENT_QUERY = 'query';

    public const string ARGUMENT_LIMIT = 'limit';

    protected const int DEFAULT_LIMIT = 10;

    protected const int MIN_LIMIT = 1;

    protected const int MAX_LIMIT = 20;

    protected const string PATH_CATALOG_SEARCH = '/catalog-search';

    protected const string QUERY_PARAMETER_QUERY = 'q';

    protected const string QUERY_PARAMETER_PAGE = 'page';

    protected const string QUERY_PARAMETER_PAGE_LIMIT = 'limit';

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
        return AgenticCommerceConfig::SCOPE_CATALOG_READ;
    }

    /**
     * @param array<string, mixed> $arguments
     */
    public function execute(array $arguments): AgenticCommerceToolResultTransfer
    {
        $this->toolAccessGuard->denyAccessUnlessGranted($this->getScope());

        $agenticCommerceToolResultTransfer = $this->storefrontSubRequestInvoker->invoke(Request::METHOD_GET, static::PATH_CATALOG_SEARCH, [
            static::QUERY_PARAMETER_QUERY => is_string($arguments[static::ARGUMENT_QUERY] ?? null) ? $arguments[static::ARGUMENT_QUERY] : '',
            static::QUERY_PARAMETER_PAGE => [static::QUERY_PARAMETER_PAGE_LIMIT => $this->resolveLimit($arguments)],
        ]);

        if (!$agenticCommerceToolResultTransfer->getOk()) {
            return $agenticCommerceToolResultTransfer;
        }

        return $agenticCommerceToolResultTransfer->setData($this->toolResultShaper->shape($agenticCommerceToolResultTransfer->getData(), $this->agenticCommerceConfig->getProductSearchResultShape()));
    }

    /**
     * @param array<string, mixed> $arguments
     */
    protected function resolveLimit(array $arguments): int
    {
        $limit = $arguments[static::ARGUMENT_LIMIT] ?? null;

        if (!is_int($limit)) {
            return static::DEFAULT_LIMIT;
        }

        return max(static::MIN_LIMIT, min(static::MAX_LIMIT, $limit));
    }
}
