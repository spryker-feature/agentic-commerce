<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeature\Zed\AgenticCommerce\Communication\Reader;

use Generated\Shared\Transfer\AgenticCommerceRequestMetaDataTransfer;
use Spryker\Service\Container\ContainerInterface;
use Spryker\Shared\Kernel\Transfer\TransferInterface;
use Spryker\Shared\ZedRequest\Client\AbstractRequest;
use SprykerFeature\Shared\AgenticCommerce\AgenticCommerceConfig;

class ZedRequestMetaDataReader implements ZedRequestMetaDataReaderInterface
{
    /**
     * @uses \Spryker\Zed\ZedRequest\Communication\Plugin\Application\RequestBackendGatewayApplicationPlugin::SERVICE_ZED_REQUEST
     */
    protected const string SERVICE_ZED_REQUEST = 'service_zed_request';

    public function findConsentUuid(ContainerInterface $container): ?string
    {
        $agenticCommerceRequestMetaDataTransfer = $this->findZedRequestMetaTransfer($container, AgenticCommerceConfig::ZED_REQUEST_META_DATA_KEY);

        if (!$agenticCommerceRequestMetaDataTransfer instanceof AgenticCommerceRequestMetaDataTransfer) {
            return null;
        }

        return $agenticCommerceRequestMetaDataTransfer->getConsentUuid();
    }

    protected function findZedRequestMetaTransfer(ContainerInterface $container, string $metaDataKey): ?TransferInterface
    {
        $zedRequest = $container->get(static::SERVICE_ZED_REQUEST);

        if (!$zedRequest instanceof AbstractRequest) {
            return null;
        }

        return $zedRequest->getMetaTransfer($metaDataKey);
    }
}
