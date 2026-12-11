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
use SprykerFeature\Glue\AgenticCommerce\Tool\ToolArgumentReaderInterface;
use SprykerFeature\Glue\AgenticCommerce\Tool\ToolInterface;
use SprykerFeature\Glue\AgenticCommerce\Tool\ToolResultFactoryInterface;
use SprykerFeature\Shared\AgenticCommerce\AgenticCommerceConfig;
use Symfony\Component\HttpFoundation\Request;

class GetProductTool implements ToolInterface
{
    public const string NAME = 'get_product';

    public const string ARGUMENT_SKU = 'sku';

    protected const string PATH_ABSTRACT_PRODUCT = '/abstract-products/%s';

    protected const string QUERY_PARAMETER_INCLUDE = 'include';

    protected const string INCLUDE_PRICES_AND_AVAILABILITIES = 'abstract-product-prices,abstract-product-availabilities';

    protected const string KEY_DATA = 'data';

    protected const string KEY_ATTRIBUTES = 'attributes';

    protected const string KEY_ATTRIBUTE_MAP = 'attribute_map';

    protected const string KEY_PRODUCT_CONCRETE_IDS = 'product_concrete_ids';

    public function __construct(
        protected ToolAccessGuardInterface $toolAccessGuard,
        protected StorefrontSubRequestInvokerInterface $storefrontSubRequestInvoker,
        protected ToolResultShaperInterface $toolResultShaper,
        protected GlueAgenticCommerceConfig $agenticCommerceConfig,
        protected ToolArgumentReaderInterface $toolArgumentReader,
        protected ToolResultFactoryInterface $toolResultFactory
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

        $sku = $this->toolArgumentReader->findIdentifier($arguments, static::ARGUMENT_SKU);

        if ($sku === null) {
            return $this->toolResultFactory->createInvalidIdentifierResult(static::ARGUMENT_SKU);
        }

        $agenticCommerceToolResultTransfer = $this->storefrontSubRequestInvoker->invoke(
            Request::METHOD_GET,
            sprintf(static::PATH_ABSTRACT_PRODUCT, $sku),
            [static::QUERY_PARAMETER_INCLUDE => static::INCLUDE_PRICES_AND_AVAILABILITIES],
        );

        if (!$agenticCommerceToolResultTransfer->getOk()) {
            return $agenticCommerceToolResultTransfer;
        }

        $shapedData = $this->toolResultShaper->shape($agenticCommerceToolResultTransfer->getData(), $this->agenticCommerceConfig->getProductResultShape());

        return $agenticCommerceToolResultTransfer->setData($this->castVariantSkusToStrings($shapedData));
    }

    /**
     * @param array<string, mixed> $data
     *
     * @return array<string, mixed>
     */
    protected function castVariantSkusToStrings(array $data): array
    {
        $variantSkus = $data[static::KEY_DATA][static::KEY_ATTRIBUTES][static::KEY_ATTRIBUTE_MAP][static::KEY_PRODUCT_CONCRETE_IDS] ?? null;

        if (!is_array($variantSkus)) {
            return $data;
        }

        $data[static::KEY_DATA][static::KEY_ATTRIBUTES][static::KEY_ATTRIBUTE_MAP][static::KEY_PRODUCT_CONCRETE_IDS] = array_map(
            fn (mixed $variantSku): mixed => is_int($variantSku) ? (string)$variantSku : $variantSku,
            $variantSkus,
        );

        return $data;
    }
}
