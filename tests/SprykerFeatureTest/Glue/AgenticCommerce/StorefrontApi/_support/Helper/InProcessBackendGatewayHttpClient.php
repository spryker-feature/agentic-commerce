<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeatureTest\Glue\AgenticCommerce\StorefrontApi\Helper;

use Spryker\Service\Container\Container;
use Spryker\Shared\Kernel\Container\GlobalContainer;
use Spryker\Shared\Kernel\Transfer\TransferInterface;
use Spryker\Shared\ZedRequest\Client\ResponseInterface;
use Spryker\Zed\Application\Communication\ApplicationCommunicationFactory;
use SprykerFeature\Zed\AgenticCommerce\Communication\Plugin\Application\AgenticCommerceBackendGatewayApplicationPlugin;
use SprykerTest\Client\ZedRequest\Helper\InProcessZedHttpClient;

class InProcessBackendGatewayHttpClient extends InProcessZedHttpClient
{
    /**
     * @uses \Spryker\Zed\ZedRequest\Communication\Plugin\Application\RequestBackendGatewayApplicationPlugin::SERVICE_ZED_REQUEST
     */
    protected const string SERVICE_ZED_REQUEST = 'service_zed_request';

    /**
     * @var list<string>
     */
    protected static array $requestedPaths = [];

    public static function forgetRequestedPaths(): void
    {
        static::$requestedPaths = [];
    }

    public static function countRequestsTo(string $pathInfo): int
    {
        return count(array_keys(static::$requestedPaths, $pathInfo, true));
    }

    /**
     * @param string $pathInfo
     * @param array<mixed> $metaTransfers
     * @param array<string, mixed>|int|null $requestOptions
     */
    public function request( // phpcs:ignore SprykerStrict.TypeHints.ParameterTypeHint.MissingNativeTypeHint
        $pathInfo,
        ?TransferInterface $transferObject = null,
        array $metaTransfers = [],
        $requestOptions = null,
    ): ResponseInterface {
        static::$requestedPaths[] = (string)$pathInfo;
        $this->setRequestConsentUuid($this->resolveRequestConsentUuid($transferObject, $metaTransfers));

        try {
            return parent::request($pathInfo, $transferObject, $metaTransfers, $requestOptions);
        } finally {
            $this->setRequestConsentUuid(null);
        }
    }

    /**
     * @param array<mixed> $metaTransfers
     */
    protected function resolveRequestConsentUuid(?TransferInterface $transferObject, array $metaTransfers): ?string
    {
        $gatewayContainer = new Container();
        $gatewayContainer->set(static::SERVICE_ZED_REQUEST, $this->buildZedRequest($transferObject, $metaTransfers));

        foreach ((new ApplicationCommunicationFactory())->getBackendGatewayApplicationPlugins() as $backendGatewayApplicationPlugin) {
            if ($backendGatewayApplicationPlugin instanceof AgenticCommerceBackendGatewayApplicationPlugin) {
                $backendGatewayApplicationPlugin->provide($gatewayContainer);
            }
        }

        if (!$gatewayContainer->has(AgenticCommerceBackendGatewayApplicationPlugin::SERVICE_REQUEST_CONSENT_UUID)) {
            return null;
        }

        return $gatewayContainer->get(AgenticCommerceBackendGatewayApplicationPlugin::SERVICE_REQUEST_CONSENT_UUID);
    }

    protected function setRequestConsentUuid(?string $consentUuid): void
    {
        $globalContainer = new GlobalContainer();

        if ($consentUuid === null && !$globalContainer->has(AgenticCommerceBackendGatewayApplicationPlugin::SERVICE_REQUEST_CONSENT_UUID)) {
            return;
        }

        $globalContainer->getContainer()->set(AgenticCommerceBackendGatewayApplicationPlugin::SERVICE_REQUEST_CONSENT_UUID, $consentUuid);
    }
}
