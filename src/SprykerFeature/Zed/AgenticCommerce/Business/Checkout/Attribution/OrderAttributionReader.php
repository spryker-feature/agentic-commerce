<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeature\Zed\AgenticCommerce\Business\Checkout\Attribution;

use Generated\Shared\Transfer\AgenticCommerceSalesOrderAttributionTransfer;
use SprykerFeature\Zed\AgenticCommerce\Business\Consent\ConsentEventReaderInterface;
use SprykerFeature\Zed\AgenticCommerce\Persistence\AgenticCommerceRepositoryInterface;

class OrderAttributionReader implements OrderAttributionReaderInterface
{
    public function __construct(
        protected AgenticCommerceRepositoryInterface $agenticCommerceRepository,
        protected ConsentEventReaderInterface $consentEventReader
    ) {
    }

    public function findOrderAttribution(int $idSalesOrder): ?AgenticCommerceSalesOrderAttributionTransfer
    {
        $attributionTransfer = $this->agenticCommerceRepository->findAgenticCommerceSalesOrderAttribution($idSalesOrder);
        $idAgenticCommerceConsentEvent = $attributionTransfer?->getConsentEvent()?->getIdAgenticCommerceConsentEvent();

        if ($idAgenticCommerceConsentEvent === null) {
            return $attributionTransfer;
        }

        return $attributionTransfer->setConsentEvent($this->consentEventReader->findConsentEventById($idAgenticCommerceConsentEvent));
    }
}
