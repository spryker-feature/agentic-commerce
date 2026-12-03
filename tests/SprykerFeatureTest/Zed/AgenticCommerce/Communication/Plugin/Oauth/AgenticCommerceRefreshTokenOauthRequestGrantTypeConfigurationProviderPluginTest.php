<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeatureTest\Zed\AgenticCommerce\Communication\Plugin\Oauth;

use Codeception\Test\Unit;
use Generated\Shared\Transfer\GlueAuthenticationRequestContextTransfer;
use Generated\Shared\Transfer\OauthRequestTransfer;
use SprykerFeature\Shared\AgenticCommerce\AgenticCommerceConfig;
use SprykerFeature\Zed\AgenticCommerce\Communication\Plugin\Oauth\AgenticCommerceRefreshTokenOauthRequestGrantTypeConfigurationProviderPlugin;

/**
 * Auto-generated group annotations
 *
 * @group SprykerFeatureTest
 * @group Zed
 * @group AgenticCommerce
 * @group Communication
 * @group Plugin
 * @group Oauth
 * @group AgenticCommerceRefreshTokenOauthRequestGrantTypeConfigurationProviderPluginTest
 * Add your own group annotations below this line
 */
class AgenticCommerceRefreshTokenOauthRequestGrantTypeConfigurationProviderPluginTest extends Unit
{
    protected const string OTHER_GRANT_TYPE = 'authorization_code';

    protected const string STOREFRONT_APPLICATION = 'GLUE_STOREFRONT';

    /**
     * @dataProvider tokenRequestDataProvider
     */
    public function testGivenATokenRequestWhenApplicabilityIsCheckedThenOnlyTheRefreshTokenGrantOfTheAgenticCommerceApplicationIsApplicable(
        string $grantType,
        ?string $requestApplication,
        bool $expectedIsApplicable
    ): void {
        // Arrange
        $oauthRequestTransfer = (new OauthRequestTransfer())->setGrantType($grantType);
        $glueAuthenticationRequestContextTransfer = (new GlueAuthenticationRequestContextTransfer())->setRequestApplication($requestApplication);

        // Act
        $isApplicable = (new AgenticCommerceRefreshTokenOauthRequestGrantTypeConfigurationProviderPlugin())->isApplicable($oauthRequestTransfer, $glueAuthenticationRequestContextTransfer);

        // Assert
        $this->assertSame($expectedIsApplicable, $isApplicable);
    }

    /**
     * @return array<string, array{string, string|null, bool}>
     */
    public function tokenRequestDataProvider(): array
    {
        return [
            'refresh token grant of the agentic commerce application' => [AgenticCommerceConfig::GRANT_TYPE_REFRESH_TOKEN, AgenticCommerceConfig::REQUEST_APPLICATION_AGENTIC_COMMERCE, true],
            'refresh token grant of the storefront application' => [AgenticCommerceConfig::GRANT_TYPE_REFRESH_TOKEN, static::STOREFRONT_APPLICATION, false],
            'refresh token grant without a request application' => [AgenticCommerceConfig::GRANT_TYPE_REFRESH_TOKEN, null, false],
            'other grant of the agentic commerce application' => [static::OTHER_GRANT_TYPE, AgenticCommerceConfig::REQUEST_APPLICATION_AGENTIC_COMMERCE, false],
        ];
    }
}
