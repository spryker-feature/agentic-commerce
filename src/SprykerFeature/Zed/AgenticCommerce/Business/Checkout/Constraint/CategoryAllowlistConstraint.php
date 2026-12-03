<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeature\Zed\AgenticCommerce\Business\Checkout\Constraint;

use Generated\Shared\Transfer\AgenticCommerceConstraintFieldRequestTransfer;
use Generated\Shared\Transfer\AgenticCommerceConstraintFieldTransfer;
use Generated\Shared\Transfer\CategoryConditionsTransfer;
use Generated\Shared\Transfer\CategoryCriteriaTransfer;
use Generated\Shared\Transfer\CategoryNodeCriteriaTransfer;
use Generated\Shared\Transfer\CategoryTransfer;
use Generated\Shared\Transfer\ErrorTransfer;
use Generated\Shared\Transfer\NodeTransfer;
use Spryker\Zed\Category\Business\CategoryFacadeInterface;
use Spryker\Zed\Store\Business\StoreFacadeInterface;
use SprykerFeature\Shared\AgenticCommerce\AgenticCommerceConfig;

class CategoryAllowlistConstraint implements ConsentConstraintInterface
{
    protected const string GLOSSARY_KEY_LABEL = 'agentic_commerce.constraint.category_allowlist';

    protected const string GLOSSARY_KEY_ERROR_EMPTY = 'agentic_commerce.constraint.category_allowlist.validation.empty';

    protected const string GLOSSARY_KEY_ERROR_CATEGORY_UNAVAILABLE = 'agentic_commerce.constraint.category_allowlist.validation.category_unavailable';

    public function __construct(
        protected CategoryFacadeInterface $categoryFacade,
        protected StoreFacadeInterface $storeFacade
    ) {
    }

    public function getFieldDefinition(AgenticCommerceConstraintFieldRequestTransfer $constraintFieldRequestTransfer): AgenticCommerceConstraintFieldTransfer
    {
        $storeName = $constraintFieldRequestTransfer->getStoreName();
        $localeName = $storeName === null ? null : $this->storeFacade->findStoreByName($storeName)?->getDefaultLocaleIsoCode();
        $categoryTransfers = $this->categoryFacade->getCategoryCollection(
            (new CategoryCriteriaTransfer())->setCategoryConditions(
                (new CategoryConditionsTransfer())->setCategoryKeys($constraintFieldRequestTransfer->getOptionKeys()),
            ),
        )->getCategories();
        $categoryKeysByIdCategoryNode = $this->getCategoryKeysByIdCategoryNode(array_values($categoryTransfers->getArrayCopy()));
        $options = [];
        $parentNodeIdsByCategoryKey = [];

        foreach ($categoryTransfers as $categoryTransfer) {
            $mainNodeTransfer = $this->findMainNode($categoryTransfer);

            if (!$categoryTransfer->getIsActive() || $mainNodeTransfer === null || $mainNodeTransfer->getIsRoot() || !$this->isCategoryAssignedToStore($categoryTransfer, $storeName)) {
                continue;
            }

            $categoryKey = $categoryTransfer->getCategoryKeyOrFail();
            $options[$categoryKey] = $this->getCategoryNameInLocaleOrFirstName($categoryTransfer, $localeName);
            $parentNodeIdsByCategoryKey[$categoryKey] = $mainNodeTransfer->getFkParentCategoryNode();
        }

        return (new AgenticCommerceConstraintFieldTransfer())
            ->setLabelGlossaryKey(static::GLOSSARY_KEY_LABEL)
            ->setInputKind(AgenticCommerceConfig::CONSTRAINT_INPUT_KIND_CATEGORY_TREE)
            ->setValueKey(AgenticCommerceConfig::CONSTRAINT_VALUE_KEY_CATEGORY_KEYS)
            ->setOptions($options)
            ->setOptionParents($this->getParentCategoryKeysOfOptions($parentNodeIdsByCategoryKey, $categoryKeysByIdCategoryNode, $options));
    }

    /**
     * @param array<string, mixed> $requestedValue
     * @param array<string, mixed> $submittedValue
     */
    public function isNarrowerOrEqual(array $requestedValue, array $submittedValue): bool
    {
        $requestedCategoryKeys = $requestedValue[AgenticCommerceConfig::CONSTRAINT_VALUE_KEY_CATEGORY_KEYS] ?? null;
        $submittedCategoryKeys = $submittedValue[AgenticCommerceConfig::CONSTRAINT_VALUE_KEY_CATEGORY_KEYS] ?? null;

        if (!$this->isNonEmptyStringList($requestedCategoryKeys) || !$this->isNonEmptyStringList($submittedCategoryKeys)) {
            return false;
        }

        $submittedCategoryKeysOutsideRequest = array_values(array_diff($submittedCategoryKeys, $requestedCategoryKeys));

        if ($submittedCategoryKeysOutsideRequest === []) {
            return true;
        }

        $ascendantCategoryKeysBySubmittedCategoryKey = $this->getAscendantCategoryKeysByCategoryKey($submittedCategoryKeysOutsideRequest);

        foreach ($submittedCategoryKeysOutsideRequest as $submittedCategoryKey) {
            if (array_intersect($ascendantCategoryKeysBySubmittedCategoryKey[$submittedCategoryKey] ?? [], $requestedCategoryKeys) === []) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param array<string, mixed> $value
     *
     * @return list<\Generated\Shared\Transfer\ErrorTransfer>
     */
    public function validate(array $value, AgenticCommerceConstraintFieldRequestTransfer $constraintFieldRequestTransfer): array
    {
        $categoryKeys = $value[AgenticCommerceConfig::CONSTRAINT_VALUE_KEY_CATEGORY_KEYS] ?? null;

        if (!$this->isNonEmptyStringList($categoryKeys)) {
            return [(new ErrorTransfer())->setMessage(static::GLOSSARY_KEY_ERROR_EMPTY)];
        }

        $availableCategoryKeys = $this->getCategoryKeysOfStore(array_values(array_unique($categoryKeys)), $constraintFieldRequestTransfer->getStoreName());

        if (array_diff($categoryKeys, $availableCategoryKeys) !== []) {
            return [(new ErrorTransfer())->setMessage(static::GLOSSARY_KEY_ERROR_CATEGORY_UNAVAILABLE)];
        }

        return [];
    }

    /**
     * @param list<string> $categoryKeys
     *
     * @return list<string>
     */
    protected function getCategoryKeysOfStore(array $categoryKeys, ?string $storeName): array
    {
        $categoryCollectionTransfer = $this->categoryFacade->getCategoryCollection(
            (new CategoryCriteriaTransfer())->setCategoryConditions((new CategoryConditionsTransfer())->setCategoryKeys($categoryKeys)),
        );
        $availableCategoryKeys = [];

        foreach ($categoryCollectionTransfer->getCategories() as $categoryTransfer) {
            if ($storeName === null || $this->isCategoryInStore($categoryTransfer, $storeName)) {
                $availableCategoryKeys[] = $categoryTransfer->getCategoryKeyOrFail();
            }
        }

        return $availableCategoryKeys;
    }

    protected function isCategoryInStore(CategoryTransfer $categoryTransfer, string $storeName): bool
    {
        foreach ($categoryTransfer->getStoreRelation()?->getStores() ?? [] as $storeTransfer) {
            if ($storeTransfer->getName() === $storeName) {
                return true;
            }
        }

        return false;
    }

    protected function isNonEmptyStringList(mixed $categoryKeys): bool
    {
        if (!is_array($categoryKeys) || $categoryKeys === [] || !array_is_list($categoryKeys)) {
            return false;
        }

        return array_filter($categoryKeys, 'is_string') === $categoryKeys;
    }

    /**
     * @param list<string> $categoryKeys
     *
     * @return array<string, list<string>>
     */
    protected function getAscendantCategoryKeysByCategoryKey(array $categoryKeys): array
    {
        $categoryCollectionTransfer = $this->categoryFacade->getCategoryCollection(
            (new CategoryCriteriaTransfer())->setCategoryConditions((new CategoryConditionsTransfer())->setCategoryKeys($categoryKeys)),
        );
        $categoryKeysByIdCategory = [];

        foreach ($categoryCollectionTransfer->getCategories() as $categoryTransfer) {
            $categoryKeysByIdCategory[$categoryTransfer->getIdCategoryOrFail()] = $categoryTransfer->getCategoryKeyOrFail();
        }

        if ($categoryKeysByIdCategory === []) {
            return [];
        }

        $nodeCollectionTransfer = $this->categoryFacade->getCategoryNodes(
            (new CategoryNodeCriteriaTransfer())->setCategoryIds(array_keys($categoryKeysByIdCategory)),
        );
        $categoryKeysByIdCategoryNode = $this->categoryFacade->getAscendantCategoryKeysGroupedByIdCategoryNode(
            (new CategoryNodeCriteriaTransfer())->setCategoryNodeIds(array_map(
                static fn (NodeTransfer $nodeTransfer): int => $nodeTransfer->getIdCategoryNodeOrFail(),
                $nodeCollectionTransfer->getNodes()->getArrayCopy(),
            )),
        );
        $ascendantCategoryKeysByCategoryKey = [];

        foreach ($nodeCollectionTransfer->getNodes() as $nodeTransfer) {
            $categoryKey = $categoryKeysByIdCategory[$nodeTransfer->getFkCategoryOrFail()];
            $ascendantCategoryKeysByCategoryKey[$categoryKey] = array_values(array_merge(
                $ascendantCategoryKeysByCategoryKey[$categoryKey] ?? [],
                $categoryKeysByIdCategoryNode[$nodeTransfer->getIdCategoryNodeOrFail()] ?? [],
            ));
        }

        return $ascendantCategoryKeysByCategoryKey;
    }

    /**
     * @param list<\Generated\Shared\Transfer\CategoryTransfer> $categoryTransfers
     *
     * @return array<int, string>
     */
    protected function getCategoryKeysByIdCategoryNode(array $categoryTransfers): array
    {
        $categoryKeysByIdCategoryNode = [];

        foreach ($categoryTransfers as $categoryTransfer) {
            foreach ($categoryTransfer->getNodeCollection()?->getNodes() ?? [] as $nodeTransfer) {
                $categoryKeysByIdCategoryNode[$nodeTransfer->getIdCategoryNodeOrFail()] = $categoryTransfer->getCategoryKeyOrFail();
            }
        }

        return $categoryKeysByIdCategoryNode;
    }

    /**
     * @param array<string, int|null> $parentNodeIdsByCategoryKey
     * @param array<int, string> $categoryKeysByIdCategoryNode
     * @param array<string, string> $options
     *
     * @return array<string, string>
     */
    protected function getParentCategoryKeysOfOptions(array $parentNodeIdsByCategoryKey, array $categoryKeysByIdCategoryNode, array $options): array
    {
        $parentCategoryKeys = [];

        foreach ($parentNodeIdsByCategoryKey as $categoryKey => $idParentCategoryNode) {
            $parentCategoryKey = $categoryKeysByIdCategoryNode[$idParentCategoryNode] ?? null;

            if ($parentCategoryKey !== null && isset($options[$parentCategoryKey])) {
                $parentCategoryKeys[$categoryKey] = $parentCategoryKey;
            }
        }

        return $parentCategoryKeys;
    }

    protected function findMainNode(CategoryTransfer $categoryTransfer): ?NodeTransfer
    {
        foreach ($categoryTransfer->getNodeCollection()?->getNodes() ?? [] as $nodeTransfer) {
            if ($nodeTransfer->getIsMain()) {
                return $nodeTransfer;
            }
        }

        return null;
    }

    protected function isCategoryAssignedToStore(CategoryTransfer $categoryTransfer, ?string $storeName): bool
    {
        return $storeName === null || $this->isCategoryInStore($categoryTransfer, $storeName);
    }

    protected function getCategoryNameInLocaleOrFirstName(CategoryTransfer $categoryTransfer, ?string $localeName): string
    {
        $categoryName = null;

        foreach ($categoryTransfer->getLocalizedAttributes() as $localizedAttributesTransfer) {
            $categoryName ??= $localizedAttributesTransfer->getName();

            if ($localeName !== null && $localizedAttributesTransfer->getLocale()?->getLocaleName() === $localeName) {
                return (string)$localizedAttributesTransfer->getName();
            }
        }

        return $categoryName ?? $categoryTransfer->getCategoryKeyOrFail();
    }
}
