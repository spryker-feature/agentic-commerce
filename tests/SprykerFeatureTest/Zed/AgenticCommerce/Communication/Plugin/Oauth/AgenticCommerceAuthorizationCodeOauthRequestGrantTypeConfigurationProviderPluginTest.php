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
use SprykerFeature\Zed\AgenticCommerce\Communication\Plugin\Oauth\AgenticCommerceAuthorizationCodeOauthRequestGrantTypeConfigurationProviderPlugin;

/**
 * Auto-generated group annotations
 *
 * @group SprykerFeatureTest
 * @group Zed
 * @group AgenticCommerce
 * @group Communication
 * @group Plugin
 * @group Oauth
 * @group AgenticCommerceAuthorizationCodeOauthRequestGrantTypeConfigurationProviderPluginTest
 * Add your own group annotations below this line
 */
class AgenticCommerceAuthorizationCodeOauthRequestGrantTypeConfigurationProviderPluginTest extends Unit
{
    protected const string OTHER_GRANT_TYPE = 'refresh_token';

    protected const string STOREFRONT_APPLICATION = 'GLUE_STOREFRONT';

    /**
     * @dataProvider tokenRequestDataProvider
     */
    public function testGivenATokenRequestWhenApplicabilityIsCheckedThenOnlyTheAuthorizationCodeGrantOfTheAgenticCommerceApplicationIsApplicable(
        string $grantType,
        ?string $requestApplication,
        bool $expectedIsApplicable
    ): void {
        // Arrange
        $oauthRequestTransfer = (new OauthRequestTransfer())->setGrantType($grantType);
        $glueAuthenticationRequestContextTransfer = (new GlueAuthenticationRequestContextTransfer())->setRequestApplication($requestApplication);

        // Act
        $isApplicable = (new AgenticCommerceAuthorizationCodeOauthRequestGrantTypeConfigurationProviderPlugin())->isApplicable($oauthRequestTransfer, $glueAuthenticationRequestContextTransfer);

        // Assert
        $this->assertSame($expectedIsApplicable, $isApplicable);
    }

    /**
     * @return array<string, array{string, string|null, bool}>
     */
    public function tokenRequestDataProvider(): array
    {
        return [
            'authorization code grant of the agentic commerce application' => [AgenticCommerceConfig::GRANT_TYPE_AUTHORIZATION_CODE, AgenticCommerceConfig::REQUEST_APPLICATION_AGENTIC_COMMERCE, true],
            'authorization code grant of the storefront application' => [AgenticCommerceConfig::GRANT_TYPE_AUTHORIZATION_CODE, static::STOREFRONT_APPLICATION, false],
            'authorization code grant without a request application' => [AgenticCommerceConfig::GRANT_TYPE_AUTHORIZATION_CODE, null, false],
            'other grant of the agentic commerce application' => [static::OTHER_GRANT_TYPE, AgenticCommerceConfig::REQUEST_APPLICATION_AGENTIC_COMMERCE, false],
        ];
    }
}
