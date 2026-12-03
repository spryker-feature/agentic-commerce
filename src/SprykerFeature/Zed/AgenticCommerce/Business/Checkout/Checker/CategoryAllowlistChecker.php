<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeature\Zed\AgenticCommerce\Business\Checkout\Checker;

use Generated\Shared\Transfer\AgenticCommerceConsentConstraintTransfer;
use Generated\Shared\Transfer\AgenticCommerceConsentTransfer;
use Generated\Shared\Transfer\AgenticCommerceOrderPlacementCheckTransfer;
use Generated\Shared\Transfer\CategoryNodeCriteriaTransfer;
use Generated\Shared\Transfer\ProductCategoryConditionsTransfer;
use Generated\Shared\Transfer\ProductCategoryCriteriaTransfer;
use Generated\Shared\Transfer\QuoteTransfer;
use Spryker\Zed\Category\Business\CategoryFacadeInterface;
use Spryker\Zed\ProductCategory\Business\ProductCategoryFacadeInterface;
use SprykerFeature\Shared\AgenticCommerce\AgenticCommerceConfig;

class CategoryAllowlistChecker implements OrderConstraintCheckerInterface
{
    protected const string REASON_DESCRIPTION_NOT_COMPARABLE = 'The categories of the order cannot be compared with the allowed categories.';

    protected const string REASON_DESCRIPTION_CATEGORY_NOT_ALLOWED = 'The order contains products outside the allowed categories: %s.';

    protected const string UNKNOWN_PRODUCT_LABEL = 'an unknown product';

    protected const string MESSAGE_LIST_SEPARATOR = ', ';

    public function __construct(
        protected CategoryFacadeInterface $categoryFacade,
        protected ProductCategoryFacadeInterface $productCategoryFacade
    ) {
    }

    public function check(
        AgenticCommerceConsentConstraintTransfer $categoryAllowlistConstraintTransfer,
        QuoteTransfer $quoteTransfer,
        AgenticCommerceConsentTransfer $consentTransfer
    ): AgenticCommerceOrderPlacementCheckTransfer {
        $allowedCategoryKeys = $categoryAllowlistConstraintTransfer->getValue()[AgenticCommerceConfig::CONSTRAINT_VALUE_KEY_CATEGORY_KEYS] ?? null;

        if (!is_array($allowedCategoryKeys)) {
            return $this->createRefusal(static::REASON_DESCRIPTION_NOT_COMPARABLE);
        }

        $categoryKeysByIdProductAbstract = $this->getCategoryKeysWithAscendantsByIdProductAbstract($quoteTransfer);
        $notAllowedProductLabels = [];

        foreach ($quoteTransfer->getItems() as $itemTransfer) {
            $categoryKeys = $categoryKeysByIdProductAbstract[$itemTransfer->getIdProductAbstract()] ?? [];

            if (array_intersect($categoryKeys, $allowedCategoryKeys) !== []) {
                continue;
            }

            $notAllowedProductLabels[] = $itemTransfer->getSku() ?? static::UNKNOWN_PRODUCT_LABEL;
        }

        if ($notAllowedProductLabels !== []) {
            return $this->createRefusal(sprintf(
                static::REASON_DESCRIPTION_CATEGORY_NOT_ALLOWED,
                implode(static::MESSAGE_LIST_SEPARATOR, array_unique($notAllowedProductLabels)),
            ));
        }

        return (new AgenticCommerceOrderPlacementCheckTransfer())->setResult(AgenticCommerceConfig::RESULT_ALLOWED);
    }

    /**
     * @return array<int, list<string>>
     */
    protected function getCategoryKeysWithAscendantsByIdProductAbstract(QuoteTransfer $quoteTransfer): array
    {
        $categoryIdsByIdProductAbstract = $this->getCategoryIdsByIdProductAbstract($quoteTransfer);

        if ($categoryIdsByIdProductAbstract === []) {
            return [];
        }

        $categoryNodeIdsByIdCategory = $this->getCategoryNodeIdsByIdCategory(array_values(array_unique(array_merge(...array_values($categoryIdsByIdProductAbstract)))));

        if ($categoryNodeIdsByIdCategory === []) {
            return [];
        }

        $categoryKeysByIdCategoryNode = $this->categoryFacade->getAscendantCategoryKeysGroupedByIdCategoryNode(
            (new CategoryNodeCriteriaTransfer())->setCategoryNodeIds(array_merge(...array_values($categoryNodeIdsByIdCategory))),
        );
        $categoryKeysByIdProductAbstract = [];

        foreach ($categoryIdsByIdProductAbstract as $idProductAbstract => $categoryIds) {
            $categoryKeys = [];

            foreach ($categoryIds as $idCategory) {
                foreach ($categoryNodeIdsByIdCategory[$idCategory] ?? [] as $idCategoryNode) {
                    $categoryKeys = array_merge($categoryKeys, $categoryKeysByIdCategoryNode[$idCategoryNode] ?? []);
                }
            }

            $categoryKeysByIdProductAbstract[$idProductAbstract] = array_values(array_unique($categoryKeys));
        }

        return $categoryKeysByIdProductAbstract;
    }

    /**
     * @return array<int, list<int>>
     */
    protected function getCategoryIdsByIdProductAbstract(QuoteTransfer $quoteTransfer): array
    {
        $productAbstractIds = [];

        foreach ($quoteTransfer->getItems() as $itemTransfer) {
            if ($itemTransfer->getIdProductAbstract() !== null) {
                $productAbstractIds[] = $itemTransfer->getIdProductAbstract();
            }
        }

        if ($productAbstractIds === []) {
            return [];
        }

        $productCategoryCollectionTransfer = $this->productCategoryFacade->getProductCategoryCollection(
            (new ProductCategoryCriteriaTransfer())->setProductCategoryConditions(
                (new ProductCategoryConditionsTransfer())->setProductAbstractIds(array_values(array_unique($productAbstractIds))),
            ),
        );
        $categoryIdsByIdProductAbstract = [];

        foreach ($productCategoryCollectionTransfer->getProductCategories() as $productCategoryTransfer) {
            $categoryIdsByIdProductAbstract[$productCategoryTransfer->getFkProductAbstractOrFail()][] = $productCategoryTransfer->getFkCategoryOrFail();
        }

        return $categoryIdsByIdProductAbstract;
    }

    /**
     * @param list<int> $categoryIds
     *
     * @return array<int, list<int>>
     */
    protected function getCategoryNodeIdsByIdCategory(array $categoryIds): array
    {
        $nodeCollectionTransfer = $this->categoryFacade->getCategoryNodes(
            (new CategoryNodeCriteriaTransfer())->setCategoryIds($categoryIds),
        );
        $categoryNodeIdsByIdCategory = [];

        foreach ($nodeCollectionTransfer->getNodes() as $nodeTransfer) {
            $categoryNodeIdsByIdCategory[$nodeTransfer->getFkCategoryOrFail()][] = $nodeTransfer->getIdCategoryNodeOrFail();
        }

        return $categoryNodeIdsByIdCategory;
    }

    protected function createRefusal(string $reasonDescription): AgenticCommerceOrderPlacementCheckTransfer
    {
        return (new AgenticCommerceOrderPlacementCheckTransfer())
            ->setResult(AgenticCommerceConfig::RESULT_REFUSED)
            ->setReason(AgenticCommerceConfig::REASON_CATEGORY_NOT_ALLOWED)
            ->setReasonDescription($reasonDescription);
    }
}
