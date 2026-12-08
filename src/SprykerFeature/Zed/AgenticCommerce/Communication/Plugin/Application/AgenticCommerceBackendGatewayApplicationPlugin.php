<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeature\Zed\AgenticCommerce\Communication\Plugin\Application;

use Spryker\Service\Container\ContainerInterface;
use Spryker\Shared\ApplicationExtension\Dependency\Plugin\ApplicationPluginInterface;
use Spryker\Zed\Kernel\Communication\AbstractPlugin;

/**
 * Register it in `\Pyz\Zed\Application\ApplicationDependencyProvider::getBackendGatewayApplicationPlugins()`.
 *
 * @method \SprykerFeature\Zed\AgenticCommerce\AgenticCommerceConfig getConfig()
 * @method \SprykerFeature\Zed\AgenticCommerce\Business\AgenticCommerceFacadeInterface getFacade()
 * @method \SprykerFeature\Zed\AgenticCommerce\Communication\AgenticCommerceCommunicationFactory getFactory()
 */
class AgenticCommerceBackendGatewayApplicationPlugin extends AbstractPlugin implements ApplicationPluginInterface
{
    public const string SERVICE_REQUEST_CONSENT_UUID = 'agentic_commerce_request_consent_uuid';

    /**
     * {@inheritDoc}
     * - Provides the application service `agentic_commerce_request_consent_uuid`: the consent uuid the Zed request carries in its `agentic_commerce` meta transfer.
     * - The service is `null` when the Zed request carries no such meta transfer or no consent uuid in it, which is the case for every call that is not delegated.
     *
     * @api
     */
    public function provide(ContainerInterface $container): ContainerInterface
    {
        $container->set(static::SERVICE_REQUEST_CONSENT_UUID, function (ContainerInterface $container): ?string {
            return $this->getFactory()->createZedRequestMetaDataReader()->findConsentUuid($container);
        });

        return $container;
    }
}
