<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeatureTest\Glue\AgenticCommerce\StorefrontApi\Helper;

use Codeception\Module;
use Generated\Shared\Transfer\CompanyUserTransfer;
use Generated\Shared\Transfer\MoneyValueTransfer;
use Generated\Shared\Transfer\OauthRequestTransfer;
use Generated\Shared\Transfer\PriceProductTransfer;
use Generated\Shared\Transfer\ProductConcreteTransfer;
use SprykerFeatureTest\Glue\AgenticCommerce\Helper\AgenticCommerceContextHelper;
use SprykerTest\Shared\PriceProduct\Helper\PriceProductDataHelper;
use SprykerTest\Shared\Product\Helper\ProductDataHelper;
use SprykerTest\Shared\Testify\Helper\LocatorHelperTrait;

/**
 * Arranges what a storefront request of a company user reads from storage: the company user and a priced abstract product,
 * both published, and issues the company-user storefront token to read the product the way the shop does.
 */
class AgenticCommerceCatalogDataHelper extends Module
{
    use LocatorHelperTrait;

    /**
     * @uses \Spryker\Zed\OauthCompanyUser\OauthCompanyUserConfig::GRANT_TYPE_ID_COMPANY_USER
     */
    protected const string GRANT_TYPE_ID_COMPANY_USER = 'idCompanyUser';

    protected const string KEY_INCLUDED = 'included';

    protected const string KEY_TYPE = 'type';

    protected const string KEY_ATTRIBUTES = 'attributes';

    public function havePublishedCompanyUser(): CompanyUserTransfer
    {
        $companyUserTransfer = $this->getAgenticCommerceContextHelper()->haveCompanyUserWithBusinessUnit();
        $this->getLocator()->companyUserStorage()->facade()->publishByCompanyUserIds([$companyUserTransfer->getIdCompanyUserOrFail()]);

        return $companyUserTransfer;
    }

    public function havePublishedProductWithAbstractPrice(int $grossAmount): ProductConcreteTransfer
    {
        $productConcreteTransfer = $this->getProductDataHelper()->haveFullProduct();
        $idProductAbstract = $productConcreteTransfer->getFkProductAbstractOrFail();

        $this->getPriceProductDataHelper()->havePriceProductAbstract($idProductAbstract, [
            PriceProductTransfer::MONEY_VALUE => [MoneyValueTransfer::GROSS_AMOUNT => $grossAmount, MoneyValueTransfer::NET_AMOUNT => $grossAmount],
        ]);

        $this->getLocator()->productStorage()->facade()->publishAbstractProducts([$idProductAbstract]);
        $this->getLocator()->priceProductStorage()->facade()->publishPriceProductAbstract([$idProductAbstract]);

        return $productConcreteTransfer;
    }

    public function getCompanyUserStorefrontAccessToken(CompanyUserTransfer $companyUserTransfer): string
    {
        $oauthResponseTransfer = $this->getLocator()->oauth()->facade()->processAccessTokenRequest(
            (new OauthRequestTransfer())
                ->setGrantType(static::GRANT_TYPE_ID_COMPANY_USER)
                ->setIdCompanyUser($companyUserTransfer->getUuidOrFail())
                ->setCustomerReference($companyUserTransfer->getCustomerOrFail()->getCustomerReferenceOrFail()),
        );

        if (!$oauthResponseTransfer->getIsValid()) {
            $this->fail(sprintf('No company-user storefront access token was issued: %s', (string)$oauthResponseTransfer->getError()?->getMessage()));
        }

        return $oauthResponseTransfer->getAccessTokenOrFail();
    }

    /**
     * @param array<string, mixed> $jsonApiDocument
     *
     * @return list<array<string, mixed>>
     */
    public function grabIncludedAttributes(array $jsonApiDocument, string $resourceType): array
    {
        $attributes = [];

        foreach ($jsonApiDocument[static::KEY_INCLUDED] ?? [] as $includedResource) {
            if (($includedResource[static::KEY_TYPE] ?? null) === $resourceType) {
                $attributes[] = $includedResource[static::KEY_ATTRIBUTES] ?? [];
            }
        }

        return $attributes;
    }

    protected function getAgenticCommerceContextHelper(): AgenticCommerceContextHelper
    {
        /** @var \SprykerFeatureTest\Glue\AgenticCommerce\Helper\AgenticCommerceContextHelper $agenticCommerceContextHelper */
        $agenticCommerceContextHelper = $this->getModule('\\' . AgenticCommerceContextHelper::class);

        return $agenticCommerceContextHelper;
    }

    protected function getProductDataHelper(): ProductDataHelper
    {
        /** @var \SprykerTest\Shared\Product\Helper\ProductDataHelper $productDataHelper */
        $productDataHelper = $this->getModule('\\' . ProductDataHelper::class);

        return $productDataHelper;
    }

    protected function getPriceProductDataHelper(): PriceProductDataHelper
    {
        /** @var \SprykerTest\Shared\PriceProduct\Helper\PriceProductDataHelper $priceProductDataHelper */
        $priceProductDataHelper = $this->getModule('\\' . PriceProductDataHelper::class);

        return $priceProductDataHelper;
    }
}
