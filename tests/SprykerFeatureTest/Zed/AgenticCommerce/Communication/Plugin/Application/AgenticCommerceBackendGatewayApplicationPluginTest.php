<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeatureTest\Zed\AgenticCommerce\Communication\Plugin\Application;

use Codeception\Test\Unit;
use Generated\Shared\Transfer\AgenticCommerceRequestMetaDataTransfer;
use Spryker\Service\Container\Container;
use Spryker\Shared\Kernel\Transfer\TransferInterface;
use SprykerFeature\Shared\AgenticCommerce\AgenticCommerceConfig;
use SprykerFeature\Zed\AgenticCommerce\Communication\Plugin\Application\AgenticCommerceBackendGatewayApplicationPlugin;
use SprykerFeatureTest\Zed\AgenticCommerce\AgenticCommerceCommunicationTester;
use SprykerFeatureTest\Zed\AgenticCommerce\Helper\AgenticCommerceRequestConsentHelper;

/**
 * Auto-generated group annotations
 *
 * @group SprykerFeatureTest
 * @group Zed
 * @group AgenticCommerce
 * @group Communication
 * @group Plugin
 * @group Application
 * @group AgenticCommerceBackendGatewayApplicationPluginTest
 * Add your own group annotations below this line
 */
class AgenticCommerceBackendGatewayApplicationPluginTest extends Unit
{
    protected const string CONSENT_UUID = 'e0c1b2a3-0000-4000-8000-000000000001';

    protected AgenticCommerceCommunicationTester $tester;

    /**
     * @dataProvider zedRequestMetaDataDataProvider
     */
    public function testGivenAZedRequestWhenTheApplicationPluginProvidesThenTheConsentUuidServiceHoldsTheUuidItCarries(
        ?string $metaDataKey,
        ?TransferInterface $metaDataTransfer,
        ?string $expectedConsentUuid
    ): void {
        // Arrange
        $container = $this->tester->createContainerWithZedRequest($metaDataKey, $metaDataTransfer);

        // Act
        (new AgenticCommerceBackendGatewayApplicationPlugin())->provide($container);

        // Assert
        $this->assertSame($expectedConsentUuid, $container->get(AgenticCommerceRequestConsentHelper::SERVICE_REQUEST_CONSENT_UUID));
    }

    /**
     * @return array<string, array{string|null, \Spryker\Shared\Kernel\Transfer\TransferInterface|null, string|null}>
     */
    public function zedRequestMetaDataDataProvider(): array
    {
        return [
            'given the meta transfer with a consent uuid then the service holds the uuid' => [
                AgenticCommerceConfig::ZED_REQUEST_META_DATA_KEY,
                (new AgenticCommerceRequestMetaDataTransfer())->setConsentUuid(static::CONSENT_UUID),
                static::CONSENT_UUID,
            ],
            'given no meta transfer then the service is null' => [
                null,
                null,
                null,
            ],
            'given an empty meta transfer then the service is null' => [
                AgenticCommerceConfig::ZED_REQUEST_META_DATA_KEY,
                new AgenticCommerceRequestMetaDataTransfer(),
                null,
            ],
        ];
    }

    public function testGivenAContainerWithoutTheZedRequestServiceWhenTheApplicationPluginProvidesThenTheConsentUuidServiceIsNull(): void
    {
        // Arrange
        $container = new Container();

        // Act
        (new AgenticCommerceBackendGatewayApplicationPlugin())->provide($container);

        // Assert
        $this->assertNull($container->get(AgenticCommerceRequestConsentHelper::SERVICE_REQUEST_CONSENT_UUID));
    }
}
