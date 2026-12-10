<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeatureTest\Glue\AgenticCommerce\StorefrontApi\Helper;

use Codeception\Module;
use Codeception\TestInterface;
use Generated\Shared\DataBuilder\AddressBuilder;
use Generated\Shared\DataBuilder\CompanyUnitAddressBuilder;
use Generated\Shared\Transfer\AddressTransfer;
use Generated\Shared\Transfer\AgenticCommerceCartHandoffRedeemRequestTransfer;
use Generated\Shared\Transfer\AgenticCommerceCartHandoffRedeemResponseTransfer;
use Generated\Shared\Transfer\CartChangeTransfer;
use Generated\Shared\Transfer\CompanyBusinessUnitCollectionTransfer;
use Generated\Shared\Transfer\CompanyBusinessUnitTransfer;
use Generated\Shared\Transfer\CompanyUnitAddressCriteriaFilterTransfer;
use Generated\Shared\Transfer\CompanyUnitAddressTransfer;
use Generated\Shared\Transfer\CompanyUserTransfer;
use Generated\Shared\Transfer\CurrencyTransfer;
use Generated\Shared\Transfer\CustomerTransfer;
use Generated\Shared\Transfer\ItemTransfer;
use Generated\Shared\Transfer\MoneyValueTransfer;
use Generated\Shared\Transfer\PaymentMethodTransfer;
use Generated\Shared\Transfer\PaymentProviderTransfer;
use Generated\Shared\Transfer\PaymentTransfer;
use Generated\Shared\Transfer\PriceProductTransfer;
use Generated\Shared\Transfer\ProductConcreteTransfer;
use Generated\Shared\Transfer\QuoteTransfer;
use Generated\Shared\Transfer\ShipmentMethodTransfer;
use Generated\Shared\Transfer\ShipmentTransfer;
use Generated\Shared\Transfer\StockProductTransfer;
use Generated\Shared\Transfer\StoreRelationTransfer;
use Generated\Shared\Transfer\StoreTransfer;
use Orm\Zed\Country\Persistence\SpyCountryQuery;
use Orm\Zed\Discount\Persistence\SpyDiscountQuery;
use Spryker\Shared\Application\ApplicationConstants;
use Spryker\Shared\Config\Config;
use Spryker\Shared\Price\PriceConfig;
use SprykerTest\Shared\Customer\Helper\CustomerDataHelperTrait;
use SprykerTest\Shared\Payment\Helper\PaymentDataHelperTrait;
use SprykerTest\Shared\PriceProduct\Helper\PriceProductDataHelper;
use SprykerTest\Shared\Product\Helper\ProductDataHelper;
use SprykerTest\Shared\Shipment\Helper\ShipmentMethodDataHelperTrait;
use SprykerTest\Shared\Stock\Helper\StockDataHelper;
use SprykerTest\Shared\Testify\Helper\DependencyHelperTrait;
use SprykerTest\Shared\Testify\Helper\LocatorHelperTrait;
use SprykerTest\Zed\CompanyUnitAddress\Helper\CompanyUnitAddressDataHelper;
use SprykerTest\Zed\Oms\Helper\OmsTriggerLockHelper;
use SprykerTest\Zed\QuoteCheckoutConnector\Helper\QuoteCheckoutLockHelper;

class AgenticCommerceCheckoutDataHelper extends Module
{
    use CustomerDataHelperTrait;
    use DependencyHelperTrait;
    use LocatorHelperTrait;
    use PaymentDataHelperTrait;
    use ShipmentMethodDataHelperTrait;

    public const string STORE_NAME = 'DE';

    public const string CURRENCY_CODE = 'EUR';

    /**
     * @uses \Spryker\Zed\Payment\Business\Payment\PaymentMethodFilter::PAYMENT_PROVIDER_NAME_DUMMY_PAYMENT
     */
    protected const string PAYMENT_PROVIDER_NAME = 'DummyPayment';

    /**
     * @uses \Spryker\Shared\Discount\DiscountConstants::TYPE_CART_RULE
     */
    protected const string DISCOUNT_TYPE_CART_RULE = 'cart_rule';

    /**
     * @var list<int>
     */
    protected array $suspendedCartRuleIds = [];

    protected const string PAYMENT_METHOD_NAME = 'Invoice';

    /**
     * @uses \Spryker\Shared\DummyPayment\DummyPaymentConfig::PAYMENT_METHOD_INVOICE
     */
    protected const string PAYMENT_METHOD_KEY_DUMMY_PAYMENT_INVOICE = 'dummyPaymentInvoice';

    /**
     * @uses \Spryker\Shared\DummyPayment\DummyPaymentConfig::PAYMENT_METHOD_NAME_INVOICE
     */
    protected const string PAYMENT_METHOD_INVOICE = 'invoice';

    protected const string PRICE_TYPE_NAME = 'DEFAULT';

    protected const string SALUTATION = 'Mr';

    protected const string COUNTRY_ISO2_CODE = 'DE';

    protected const int ITEM_QUANTITY = 1;

    protected const int FREE_SHIPMENT_AMOUNT = 0;

    public function haveCheckoutReadyQuote(
        CompanyUserTransfer|CustomerTransfer $owner,
        int $grandTotal,
        string $storeName = self::STORE_NAME,
        string $currencyCode = self::CURRENCY_CODE
    ): QuoteTransfer {
        $this->arrangeRedisFreeCheckoutLocks();
        $this->suspendActiveCartRules();

        $storeTransfer = $this->getLocator()->store()->facade()->getStoreByName($storeName);
        $currencyTransfer = $this->getLocator()->currency()->facade()->fromIsoCode($currencyCode);
        $addressTransfer = $owner instanceof CompanyUserTransfer ? $this->haveBusinessUnitCheckoutAddress($owner) : $this->buildCustomerAddress();
        $productConcreteTransfer = $this->haveSellableProduct($grandTotal, $storeTransfer, $currencyTransfer);
        $shipmentMethodTransfer = $this->haveFreeShipmentMethod($storeTransfer, $currencyCode);
        $this->haveInvoicePaymentMethod($storeTransfer->getIdStoreOrFail());

        $itemTransfer = (new ItemTransfer())
            ->setSku($productConcreteTransfer->getSkuOrFail())
            ->setAbstractSku($productConcreteTransfer->getAbstractSkuOrFail())
            ->setId($productConcreteTransfer->getIdProductConcreteOrFail())
            ->setIdProductAbstract($productConcreteTransfer->getFkProductAbstractOrFail())
            ->setName($productConcreteTransfer->getSkuOrFail())
            ->setGroupKey($productConcreteTransfer->getSkuOrFail())
            ->setQuantity(static::ITEM_QUANTITY)
            ->setUnitGrossPrice($grandTotal)
            ->setOriginUnitGrossPrice($grandTotal)
            ->setShipment(
                (new ShipmentTransfer())
                    ->setMethod($shipmentMethodTransfer)
                    ->setShipmentSelection((string)$shipmentMethodTransfer->getIdShipmentMethodOrFail())
                    ->setShippingAddress($addressTransfer),
            );

        $customerTransfer = $this->createQuoteCustomer($owner);
        $quoteTransfer = (new QuoteTransfer())
            ->setCustomer($customerTransfer)
            ->setCustomerReference($customerTransfer->getCustomerReferenceOrFail())
            ->setStore($storeTransfer)
            ->setCurrency($currencyTransfer)
            ->setPriceMode(PriceConfig::PRICE_MODE_GROSS)
            ->addItem($itemTransfer)
            ->setBillingAddress($addressTransfer)
            ->setShippingAddress($addressTransfer)
            ->setPayment(
                (new PaymentTransfer())
                    ->setPaymentProvider(static::PAYMENT_PROVIDER_NAME)
                    ->setPaymentMethod(static::PAYMENT_METHOD_INVOICE)
                    ->setPaymentSelection(static::PAYMENT_METHOD_KEY_DUMMY_PAYMENT_INVOICE)
                    ->setAmount($grandTotal),
            );

        $quoteTransfer = $this->getLocator()->calculation()->facade()->recalculateQuote($quoteTransfer);
        $this->assertSame($grandTotal, $quoteTransfer->getTotalsOrFail()->getGrandTotal(), 'The recalculated quote does not total the requested amount.');

        return $this->persistQuote($quoteTransfer);
    }

    public function haveBusinessUnitAddress(CompanyUserTransfer $companyUserTransfer): CompanyUnitAddressTransfer
    {
        $companyBusinessUnitTransfer = $companyUserTransfer->getCompanyBusinessUnitOrFail();
        $companyUnitAddressTransfer = $this->getCompanyUnitAddressDataHelper()->haveCompanyUnitAddress([
            CompanyUnitAddressTransfer::FK_COMPANY => $companyUserTransfer->getFkCompanyOrFail(),
            CompanyUnitAddressTransfer::FK_COUNTRY => SpyCountryQuery::create()->findOneByIso2Code(static::COUNTRY_ISO2_CODE)?->getIdCountry(),
        ]);
        $companyUnitAddressCollectionTransfer = $this->getLocator()->companyUnitAddress()->facade()->getCompanyUnitAddressCollection(
            (new CompanyUnitAddressCriteriaFilterTransfer())->setIdCompanyBusinessUnit($companyBusinessUnitTransfer->getIdCompanyBusinessUnitOrFail()),
        );
        $companyBusinessUnitTransfer->setAddressCollection($companyUnitAddressCollectionTransfer->addCompanyUnitAddress($companyUnitAddressTransfer));
        $this->getCompanyUnitAddressDataHelper()->haveCompanyUnitAddressToCompanyBusinessUnitRelation($companyBusinessUnitTransfer);

        return $companyUnitAddressTransfer;
    }

    public function getYvesBaseUrl(): string
    {
        return Config::get(ApplicationConstants::BASE_URL_YVES);
    }

    public function redeemCartHandoff(string $token, CompanyUserTransfer $companyUserTransfer): AgenticCommerceCartHandoffRedeemResponseTransfer
    {
        return $this->getLocator()->agenticCommerce()->facade()->redeemAgenticCommerceCartHandoff(
            (new AgenticCommerceCartHandoffRedeemRequestTransfer())
                ->setToken($token)
                ->setCustomerReference($companyUserTransfer->getCustomerOrFail()->getCustomerReferenceOrFail())
                ->setCompanyUserUuid($companyUserTransfer->getUuidOrFail())
                ->setStoreName(static::STORE_NAME),
        );
    }

    public function _after(TestInterface $test): void
    {
        $this->resumeSuspendedCartRules();

        parent::_after($test);
    }

    protected function suspendActiveCartRules(): void
    {
        $discountEntities = SpyDiscountQuery::create()
            ->filterByDiscountType(static::DISCOUNT_TYPE_CART_RULE)
            ->filterByIsActive(true)
            ->find();

        foreach ($discountEntities as $discountEntity) {
            $discountEntity->setIsActive(false)->save();
            $this->suspendedCartRuleIds[] = $discountEntity->getIdDiscount();
        }
    }

    protected function resumeSuspendedCartRules(): void
    {
        if ($this->suspendedCartRuleIds === []) {
            return;
        }

        foreach (SpyDiscountQuery::create()->filterByIdDiscount_In($this->suspendedCartRuleIds)->find() as $discountEntity) {
            $discountEntity->setIsActive(true)->save();
        }

        $this->suspendedCartRuleIds = [];
    }

    protected function arrangeRedisFreeCheckoutLocks(): void
    {
        $this->getOmsTriggerLockHelper()->useDatabaseBackedOmsTriggerLock();
        $this->getQuoteCheckoutLockHelper()->useInMemoryQuoteCheckoutLock();
    }

    protected function persistQuote(QuoteTransfer $quoteTransfer): QuoteTransfer
    {
        $quoteResponseTransfer = $this->getLocator()->quote()->facade()->createQuote((new QuoteTransfer())->fromArray($quoteTransfer->toArray(), true));

        if (!$quoteResponseTransfer->getIsSuccessful()) {
            $this->fail('The checkout-ready quote could not be persisted.');
        }

        $persistedQuoteTransfer = $quoteResponseTransfer->getQuoteTransferOrFail();
        $quoteTransfer
            ->setIdQuote($persistedQuoteTransfer->getIdQuoteOrFail())
            ->setUuid($persistedQuoteTransfer->getUuidOrFail());

        // A cart read through the Storefront API is reloaded, and the reload keys each item by the cart it is in; a cart item
        // request looks the item up by that key in the stored quote, so the items are stored under it, as adding them to the cart does.
        $this->getLocator()->cart()->facade()->expandItemGroupKeysWithCartIdentifier(
            (new CartChangeTransfer())->setQuote($quoteTransfer)->setItems($quoteTransfer->getItems()),
        );
        $quoteResponseTransfer = $this->getLocator()->quote()->facade()->updateQuote((new QuoteTransfer())->fromArray($quoteTransfer->toArray(), true));

        if (!$quoteResponseTransfer->getIsSuccessful()) {
            $this->fail('The item group keys of the checkout-ready quote could not be stored.');
        }

        return $quoteTransfer;
    }

    protected function buildCustomerAddress(): AddressTransfer
    {
        return (new AddressBuilder([
            AddressTransfer::SALUTATION => static::SALUTATION,
            AddressTransfer::ISO2_CODE => static::COUNTRY_ISO2_CODE,
        ]))->build();
    }

    /**
     * A delegated company user may ship only to its business unit's addresses, so its quotes use one. The checkout sends
     * the uuid and the person fields next to the address fields, as the Storefront API validates them.
     */
    protected function haveBusinessUnitCheckoutAddress(CompanyUserTransfer $companyUserTransfer): AddressTransfer
    {
        $companyUnitAddressTransfer = (new CompanyUnitAddressBuilder([
            CompanyUnitAddressTransfer::FK_COMPANY => $companyUserTransfer->getFkCompanyOrFail(),
            CompanyUnitAddressTransfer::ISO2_CODE => static::COUNTRY_ISO2_CODE,
        ]))->build()->setCompanyBusinessUnits(
            (new CompanyBusinessUnitCollectionTransfer())->addCompanyBusinessUnit(
                (new CompanyBusinessUnitTransfer())->setIdCompanyBusinessUnit($companyUserTransfer->getFkCompanyBusinessUnitOrFail()),
            ),
        );
        $savedCompanyUnitAddressTransfer = $this->getLocator()->companyUnitAddress()->facade()
            ->create($companyUnitAddressTransfer)
            ->getCompanyUnitAddressTransferOrFail();
        $customerTransfer = $companyUserTransfer->getCustomerOrFail();

        return (new AddressTransfer())
            ->setAddress1($savedCompanyUnitAddressTransfer->getAddress1())
            ->setAddress2($savedCompanyUnitAddressTransfer->getAddress2())
            ->setAddress3($savedCompanyUnitAddressTransfer->getAddress3())
            ->setZipCode($savedCompanyUnitAddressTransfer->getZipCode())
            ->setCity($savedCompanyUnitAddressTransfer->getCity())
            ->setIso2Code($savedCompanyUnitAddressTransfer->getIso2Code())
            ->setPhone($savedCompanyUnitAddressTransfer->getPhone())
            ->setCompanyBusinessUnitAddressUuid($savedCompanyUnitAddressTransfer->getUuidOrFail())
            ->setSalutation(static::SALUTATION)
            ->setFirstName($customerTransfer->getFirstName())
            ->setLastName($customerTransfer->getLastName());
    }

    protected function createQuoteCustomer(CompanyUserTransfer|CustomerTransfer $owner): CustomerTransfer
    {
        if ($owner instanceof CustomerTransfer) {
            return $owner;
        }

        return (new CustomerTransfer())
            ->fromArray($owner->getCustomerOrFail()->toArray(), true)
            ->setCompanyUserTransfer($owner);
    }

    protected function haveSellableProduct(int $grossAmount, StoreTransfer $storeTransfer, CurrencyTransfer $currencyTransfer): ProductConcreteTransfer
    {
        $productConcreteTransfer = $this->getProductDataHelper()->haveFullProduct();

        $this->getStockDataHelper()->haveProductInStockForStore($storeTransfer, [
            StockProductTransfer::SKU => $productConcreteTransfer->getSku(),
            StockProductTransfer::IS_NEVER_OUT_OF_STOCK => 1,
        ]);

        $this->getPriceProductDataHelper()->havePriceProduct([
            PriceProductTransfer::SKU_PRODUCT_ABSTRACT => $productConcreteTransfer->getAbstractSku(),
            PriceProductTransfer::SKU_PRODUCT => $productConcreteTransfer->getSku(),
            PriceProductTransfer::ID_PRODUCT => $productConcreteTransfer->getIdProductConcrete(),
            PriceProductTransfer::PRICE_TYPE_NAME => static::PRICE_TYPE_NAME,
            PriceProductTransfer::MONEY_VALUE => [
                MoneyValueTransfer::NET_AMOUNT => $grossAmount,
                MoneyValueTransfer::GROSS_AMOUNT => $grossAmount,
                MoneyValueTransfer::CURRENCY => $currencyTransfer,
            ],
        ]);

        return $productConcreteTransfer;
    }

    protected function haveFreeShipmentMethod(StoreTransfer $storeTransfer, string $currencyCode): ShipmentMethodTransfer
    {
        return $this->getShipmentMethodDataHelper()->haveShipmentMethod(
            [ShipmentMethodTransfer::IS_ACTIVE => true],
            [],
            [
                $storeTransfer->getNameOrFail() => [
                    $currencyCode => [
                        MoneyValueTransfer::NET_AMOUNT => static::FREE_SHIPMENT_AMOUNT,
                        MoneyValueTransfer::GROSS_AMOUNT => static::FREE_SHIPMENT_AMOUNT,
                    ],
                ],
            ],
            [$storeTransfer->getIdStoreOrFail()],
        );
    }

    protected function haveInvoicePaymentMethod(int $idStore): PaymentMethodTransfer
    {
        return $this->getPaymentDataHelper()->havePaymentMethodWithPaymentProviderPersisted([
            PaymentMethodTransfer::NAME => static::PAYMENT_METHOD_NAME,
            PaymentMethodTransfer::PAYMENT_METHOD_KEY => static::PAYMENT_METHOD_KEY_DUMMY_PAYMENT_INVOICE,
            PaymentMethodTransfer::IS_ACTIVE => true,
            PaymentMethodTransfer::STORE_RELATION => [
                StoreRelationTransfer::ID_STORES => [$idStore],
            ],
            PaymentMethodTransfer::PAYMENT_PROVIDER => [
                PaymentProviderTransfer::NAME => static::PAYMENT_PROVIDER_NAME,
                PaymentProviderTransfer::PAYMENT_PROVIDER_KEY => static::PAYMENT_PROVIDER_NAME,
            ],
        ]);
    }

    protected function getCompanyUnitAddressDataHelper(): CompanyUnitAddressDataHelper
    {
        /** @var \SprykerTest\Zed\CompanyUnitAddress\Helper\CompanyUnitAddressDataHelper $companyUnitAddressDataHelper */
        $companyUnitAddressDataHelper = $this->getModule('\\' . CompanyUnitAddressDataHelper::class);

        return $companyUnitAddressDataHelper;
    }

    protected function getProductDataHelper(): ProductDataHelper
    {
        /** @var \SprykerTest\Shared\Product\Helper\ProductDataHelper $productDataHelper */
        $productDataHelper = $this->getModule('\\' . ProductDataHelper::class);

        return $productDataHelper;
    }

    protected function getStockDataHelper(): StockDataHelper
    {
        /** @var \SprykerTest\Shared\Stock\Helper\StockDataHelper $stockDataHelper */
        $stockDataHelper = $this->getModule('\\' . StockDataHelper::class);

        return $stockDataHelper;
    }

    protected function getPriceProductDataHelper(): PriceProductDataHelper
    {
        /** @var \SprykerTest\Shared\PriceProduct\Helper\PriceProductDataHelper $priceProductDataHelper */
        $priceProductDataHelper = $this->getModule('\\' . PriceProductDataHelper::class);

        return $priceProductDataHelper;
    }

    protected function getOmsTriggerLockHelper(): OmsTriggerLockHelper
    {
        /** @var \SprykerTest\Zed\Oms\Helper\OmsTriggerLockHelper $omsTriggerLockHelper */
        $omsTriggerLockHelper = $this->getModule('\\' . OmsTriggerLockHelper::class);

        return $omsTriggerLockHelper;
    }

    protected function getQuoteCheckoutLockHelper(): QuoteCheckoutLockHelper
    {
        /** @var \SprykerTest\Zed\QuoteCheckoutConnector\Helper\QuoteCheckoutLockHelper $quoteCheckoutLockHelper */
        $quoteCheckoutLockHelper = $this->getModule('\\' . QuoteCheckoutLockHelper::class);

        return $quoteCheckoutLockHelper;
    }
}
