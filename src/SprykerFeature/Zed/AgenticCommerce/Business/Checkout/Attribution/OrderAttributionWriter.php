<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeature\Zed\AgenticCommerce\Business\Checkout\Attribution;

use Generated\Shared\Transfer\SaveOrderTransfer;
use SprykerFeature\Zed\AgenticCommerce\Business\Consent\ConsentEventReaderInterface;
use SprykerFeature\Zed\AgenticCommerce\Business\Exception\AgenticCommerceOrderAttributionException;
use SprykerFeature\Zed\AgenticCommerce\Business\Request\RequestConsentContextInterface;
use SprykerFeature\Zed\AgenticCommerce\Persistence\AgenticCommerceEntityManagerInterface;

class OrderAttributionWriter implements OrderAttributionWriterInterface
{
    public function __construct(
        protected RequestConsentContextInterface $requestConsentContext,
        protected ConsentEventReaderInterface $consentEventReader,
        protected AgenticCommerceEntityManagerInterface $agenticCommerceEntityManager
    ) {
    }

    /**
     * @throws \SprykerFeature\Zed\AgenticCommerce\Business\Exception\AgenticCommerceOrderAttributionException
     */
    public function writeOrderAttribution(SaveOrderTransfer $saveOrderTransfer): void
    {
        $consentUuid = $this->requestConsentContext->findConsentUuid();

        if ($consentUuid === null) {
            return;
        }

        $termsEventTransfer = $this->consentEventReader->findLatestConsentTermsEvent($consentUuid);

        if ($termsEventTransfer === null) {
            throw new AgenticCommerceOrderAttributionException(
                sprintf('Delegated-access consent "%s" has no terms event to attribute the order to.', $consentUuid),
            );
        }

        $this->agenticCommerceEntityManager->createAgenticCommerceSalesOrderAttribution(
            $saveOrderTransfer->getIdSalesOrderOrFail(),
            $termsEventTransfer->getIdAgenticCommerceConsentEventOrFail(),
        );
    }
}
