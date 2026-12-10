<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeature\Glue\AgenticCommerce\Tool\Cart;

use Generated\Shared\Transfer\AgenticCommerceToolResultTransfer;
use SprykerFeature\Client\AgenticCommerce\AgenticCommerceClientInterface;
use SprykerFeature\Glue\AgenticCommerce\AgenticCommerceConfig as GlueAgenticCommerceConfig;
use SprykerFeature\Glue\AgenticCommerce\Context\AgenticCommerceContextReaderInterface;
use SprykerFeature\Glue\AgenticCommerce\Tool\Safety\ToolResultShaperInterface;
use SprykerFeature\Glue\AgenticCommerce\Tool\ToolAccessGuardInterface;
use SprykerFeature\Glue\AgenticCommerce\Tool\ToolArgumentReaderInterface;
use SprykerFeature\Glue\AgenticCommerce\Tool\ToolInterface;
use SprykerFeature\Glue\AgenticCommerce\Tool\ToolResultFactoryInterface;
use SprykerFeature\Shared\AgenticCommerce\AgenticCommerceConfig;

class UpdateCartTool implements ToolInterface
{
    public const string NAME = 'update_cart';

    public const string ARGUMENT_CART_UUID = 'cartUuid';

    public const string ARGUMENT_ITEMS = 'items';

    public const string ARGUMENT_REMOVE_SKUS = 'removeSkus';

    public const string ARGUMENT_ETAG = 'etag';

    protected const string ERROR_ITEMS_INVALID = 'The argument "items" must be a list of at most %d objects with a "sku" and a positive integer "quantity", and the quantities of one SKU may add up to at most %d.';

    protected const string ERROR_REMOVE_SKUS_INVALID = 'The argument "removeSkus" must be a list of at most %d SKUs.';

    protected const string ERROR_TOO_MANY_LINES = 'The SKUs to remove match more than %d cart lines.';

    protected const string ERROR_ETAG_MISSING = 'The argument "etag" is required: pass the "etag" that get_cart returned for this cart.';

    protected const string ERROR_CART_CHANGED = 'The cart changed since its "etag" was read. Check the current cart in this result and retry with its "etag".';

    protected const string ERROR_CART_BUSY = 'Another call is changing this cart. Read it again with get_cart and retry with its "etag".';

    protected const string ERROR_NOTHING_TO_CHANGE = 'Pass "items" to add or "removeSkus" to remove.';

    protected const string ERROR_SKU_NOT_IN_CART = 'The cart holds no line with the SKU "%s".';

    public function __construct(
        protected ToolAccessGuardInterface $toolAccessGuard,
        protected CartReaderInterface $cartReader,
        protected CartItemWriterInterface $cartItemWriter,
        protected ToolArgumentReaderInterface $toolArgumentReader,
        protected ToolResultFactoryInterface $toolResultFactory,
        protected AgenticCommerceContextReaderInterface $agenticCommerceContextReader,
        protected ToolResultShaperInterface $toolResultShaper,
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

        $etag = $this->toolArgumentReader->findIdentifier($arguments, static::ARGUMENT_ETAG);

        if ($etag === null) {
            return $this->toolResultFactory->createBadRequestResult(static::ERROR_ETAG_MISSING);
        }

        $items = $this->findItems($arguments);

        if ($items === null) {
            return $this->toolResultFactory->createBadRequestResult(sprintf(
                static::ERROR_ITEMS_INVALID,
                $this->agenticCommerceConfig->getUpdateCartMaxItems(),
                $this->agenticCommerceConfig->getUpdateCartMaxQuantity(),
            ));
        }

        $removeSkus = $this->findRemoveSkus($arguments);

        if ($removeSkus === null) {
            return $this->toolResultFactory->createBadRequestResult(sprintf(static::ERROR_REMOVE_SKUS_INVALID, $this->agenticCommerceConfig->getUpdateCartMaxItems()));
        }

        if ($items === [] && $removeSkus === []) {
            return $this->toolResultFactory->createBadRequestResult(static::ERROR_NOTHING_TO_CHANGE);
        }

        return $this->updateCartUnderLock($cartUuid, $etag, $items, $removeSkus);
    }

    /**
     * @param list<array{sku: string, quantity: int}> $items
     * @param list<string> $removeSkus
     */
    protected function updateCartUnderLock(string $cartUuid, string $etag, array $items, array $removeSkus): AgenticCommerceToolResultTransfer
    {
        if ($this->agenticCommerceContextReader->findContext()?->getConsentUuid() === null) {
            return $this->toolResultFactory->createRefusalResult(ToolResultFactoryInterface::REFUSAL_CONSENT_NOT_ACTIVE);
        }

        if (!$this->agenticCommerceClient->acquireAgenticCommerceCartWriteLock($cartUuid)) {
            return $this->toolResultFactory->createPreconditionFailedResult(static::ERROR_CART_BUSY);
        }

        try {
            return $this->updateLockedCart($cartUuid, $etag, $items, $removeSkus);
        } finally {
            $this->agenticCommerceClient->releaseAgenticCommerceCartWriteLock($cartUuid);
        }
    }

    /**
     * @param list<array{sku: string, quantity: int}> $items
     * @param list<string> $removeSkus
     */
    protected function updateLockedCart(string $cartUuid, string $etag, array $items, array $removeSkus): AgenticCommerceToolResultTransfer
    {
        $cartResultTransfer = $this->cartReader->readCart($cartUuid);

        if (!$cartResultTransfer->getOk()) {
            return $cartResultTransfer;
        }

        if (!hash_equals($this->cartReader->getVersion($cartResultTransfer->getData()), $etag)) {
            return $this->toolResultFactory->createPreconditionFailedResult(static::ERROR_CART_CHANGED, $this->createCartData($cartResultTransfer->getData()));
        }

        return $this->updateCart($cartUuid, $items, $removeSkus, $this->cartReader->getLines($cartResultTransfer->getData()));
    }

    /**
     * @param array<string, mixed> $arguments
     *
     * @return list<array{sku: string, quantity: int}>|null
     */
    protected function findItems(array $arguments): ?array
    {
        $items = $arguments[static::ARGUMENT_ITEMS] ?? [];

        if (!$this->isValidItemList($items)) {
            return null;
        }

        $quantitiesBySku = [];

        foreach ($items as $item) {
            if (!$this->isValidItem($item)) {
                return null;
            }

            $sku = $item[CartReaderInterface::LINE_KEY_SKU];
            $quantitiesBySku[$sku] = ($quantitiesBySku[$sku] ?? 0) + (int)$item[CartReaderInterface::LINE_KEY_QUANTITY];
        }

        return $this->mergeItems($quantitiesBySku);
    }

    /**
     * @phpstan-assert-if-true list<mixed> $items
     */
    protected function isValidItemList(mixed $items): bool
    {
        return is_array($items)
            && array_is_list($items)
            && count($items) <= $this->agenticCommerceConfig->getUpdateCartMaxItems();
    }

    /**
     * @phpstan-assert-if-true array{sku: string, quantity: int|numeric-string} $item
     */
    protected function isValidItem(mixed $item): bool
    {
        return is_array($item)
            && $this->toolArgumentReader->isIdentifier($item[CartReaderInterface::LINE_KEY_SKU] ?? null)
            && $this->isPositiveInteger($item[CartReaderInterface::LINE_KEY_QUANTITY] ?? null);
    }

    /**
     * @param array<string|int, int> $quantitiesBySku
     *
     * @return list<array{sku: string, quantity: int}>|null
     */
    protected function mergeItems(array $quantitiesBySku): ?array
    {
        $mergedItems = [];

        foreach ($quantitiesBySku as $sku => $quantity) {
            if ($quantity > $this->agenticCommerceConfig->getUpdateCartMaxQuantity()) {
                return null;
            }

            $mergedItems[] = [
                CartReaderInterface::LINE_KEY_SKU => (string)$sku,
                CartReaderInterface::LINE_KEY_QUANTITY => $quantity,
            ];
        }

        return $mergedItems;
    }

    /**
     * @phpstan-assert-if-true int|numeric-string $value
     */
    protected function isPositiveInteger(mixed $value): bool
    {
        if (is_string($value) && ctype_digit($value)) {
            $value = (int)$value;
        }

        return is_int($value) && $value > 0;
    }

    /**
     * @param array<string, mixed> $arguments
     *
     * @return list<string>|null
     */
    protected function findRemoveSkus(array $arguments): ?array
    {
        $removeSkus = $arguments[static::ARGUMENT_REMOVE_SKUS] ?? [];

        if (!is_array($removeSkus) || !array_is_list($removeSkus) || count($removeSkus) > $this->agenticCommerceConfig->getUpdateCartMaxItems()) {
            return null;
        }

        foreach ($removeSkus as $removeSku) {
            if (!$this->toolArgumentReader->isIdentifier($removeSku)) {
                return null;
            }
        }

        return $removeSkus;
    }

    /**
     * @param list<array{sku: string, quantity: int}> $items
     * @param list<string> $removeSkus
     * @param list<array{sku: string, quantity: int, groupKey: string}> $cartLines
     */
    protected function updateCart(string $cartUuid, array $items, array $removeSkus, array $cartLines): AgenticCommerceToolResultTransfer
    {
        $cartSkus = array_column($cartLines, CartReaderInterface::LINE_KEY_SKU);

        foreach ($removeSkus as $removeSku) {
            if (!in_array($removeSku, $cartSkus, true)) {
                return $this->toolResultFactory->createBadRequestResult(sprintf(static::ERROR_SKU_NOT_IN_CART, $removeSku));
            }
        }

        $removedCartLines = array_filter(
            $cartLines,
            static fn (array $cartLine): bool => in_array($cartLine[CartReaderInterface::LINE_KEY_SKU], $removeSkus, true),
        );

        if (count($removedCartLines) > $this->agenticCommerceConfig->getUpdateCartMaxItems()) {
            return $this->toolResultFactory->createBadRequestResult(sprintf(static::ERROR_TOO_MANY_LINES, $this->agenticCommerceConfig->getUpdateCartMaxItems()));
        }

        $failedResultTransfer = $this->cartItemWriter->removeLines($cartUuid, array_column($removedCartLines, CartReaderInterface::LINE_KEY_GROUP_KEY))
            ?? $this->cartItemWriter->addItems($cartUuid, $items);

        if ($failedResultTransfer !== null) {
            return $this->addCurrentCart($cartUuid, $failedResultTransfer);
        }

        $cartResultTransfer = $this->cartReader->readCart($cartUuid);

        if (!$cartResultTransfer->getOk()) {
            return $cartResultTransfer;
        }

        return $cartResultTransfer->setData($this->createCartData($cartResultTransfer->getData()));
    }

    protected function addCurrentCart(string $cartUuid, AgenticCommerceToolResultTransfer $failedResultTransfer): AgenticCommerceToolResultTransfer
    {
        $cartResultTransfer = $this->cartReader->readCart($cartUuid);

        if (!$cartResultTransfer->getOk()) {
            return $failedResultTransfer;
        }

        return $failedResultTransfer->setData($this->createCartData($cartResultTransfer->getData()));
    }

    /**
     * @param array<string, mixed> $cartDocument
     *
     * @return array<string, mixed>
     */
    protected function createCartData(array $cartDocument): array
    {
        return [
            ...$this->toolResultShaper->shape($cartDocument, $this->agenticCommerceConfig->getCartResultShape()),
            CartReaderInterface::RESULT_KEY_ETAG => $this->cartReader->getVersion($cartDocument),
        ];
    }
}
