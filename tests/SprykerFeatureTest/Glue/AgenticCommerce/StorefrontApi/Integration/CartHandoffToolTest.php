<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeatureTest\Glue\AgenticCommerce\StorefrontApi\Integration;

use DateTimeImmutable;
use Generated\Shared\Transfer\CompanyUserTransfer;
use SprykerFeature\Shared\AgenticCommerce\AgenticCommerceConfig;
use SprykerFeatureTest\Glue\AgenticCommerce\StorefrontApi\AgenticCommerceApiIntegrationTester;
use SprykerFeatureTest\Glue\AgenticCommerce\StorefrontApi\Helper\AgenticCommerceMcpHelper;
use SprykerTest\ApiPlatform\Test\StorefrontApiTestCase;
use Symfony\Component\HttpFoundation\Response;

/**
 * The hand-off tool gives the principal a link that opens one of its own carts; a cart of anyone else gets no link.
 *
 * Auto-generated group annotations
 *
 * @group SprykerFeatureTest
 * @group Glue
 * @group AgenticCommerce
 * @group StorefrontApi
 * @group Integration
 * @group CartHandoffToolTest
 * Add your own group annotations below this line
 */
class CartHandoffToolTest extends StorefrontApiTestCase
{
    protected const string TOOL_GET_CART_HANDOFF_LINK = 'get_cart_handoff_link';

    protected const string ARGUMENT_CART_UUID = 'cartUuid';

    protected const string KEY_URL = 'url';

    protected const string KEY_EXPIRES_AT = 'expires_at';

    protected const string MCP_RESOURCE_NAME = 'mcp';

    protected const string METADATA_PATH_PREFIX = '/.well-known/oauth-protected-resource';

    protected const string HEADER_WWW_AUTHENTICATE = 'WWW-Authenticate';

    protected const string URL_PATH = '/agentic-commerce/cart-handoff/';

    protected const int ORDER_AMOUNT = 5000;

    protected const int LIFETIME_IN_SECONDS = 900;

    protected const int LIFETIME_TOLERANCE_IN_SECONDS = 30;

    protected AgenticCommerceApiIntegrationTester $tester;

    public function testGivenAnOwnedCartWhenTheToolIsCalledThenTheResultHasAnUrlToTheStorefrontAndAnExpiryInFifteenMinutes(): void
    {
        // Arrange
        $companyUserTransfer = $this->tester->havePublishedCompanyUser();
        $this->haveCartConsent($companyUserTransfer);
        $quoteTransfer = $this->tester->haveCheckoutReadyQuote($companyUserTransfer, static::ORDER_AMOUNT);
        $requestedAt = new DateTimeImmutable();

        // Act
        $response = $this->tester->callMcpTool(static::TOOL_GET_CART_HANDOFF_LINK, [static::ARGUMENT_CART_UUID => $quoteTransfer->getUuidOrFail()]);

        // Assert
        $data = $this->tester->grabToolResult(AgenticCommerceMcpHelper::KEY_DATA);
        $this->assertMatchesRegularExpression(
            '#^' . preg_quote($this->tester->getYvesBaseUrl() . static::URL_PATH, '#') . '[A-Za-z0-9_-]{43}$#',
            $data[static::KEY_URL] ?? '',
            (string)$response->getContent(),
        );
        $secondsUntilExpiry = (new DateTimeImmutable($data[static::KEY_EXPIRES_AT]))->getTimestamp() - $requestedAt->getTimestamp();
        $this->assertEqualsWithDelta(static::LIFETIME_IN_SECONDS, $secondsUntilExpiry, static::LIFETIME_TOLERANCE_IN_SECONDS);
    }

    public function testGivenTheLinkOfAnOwnedCartWhenThePrincipalRedeemsItThenItOpensTheCartOnceOnly(): void
    {
        // Arrange
        $companyUserTransfer = $this->tester->havePublishedCompanyUser();
        $this->haveCartConsent($companyUserTransfer);
        $quoteTransfer = $this->tester->haveCheckoutReadyQuote($companyUserTransfer, static::ORDER_AMOUNT);
        $this->tester->callMcpTool(static::TOOL_GET_CART_HANDOFF_LINK, [static::ARGUMENT_CART_UUID => $quoteTransfer->getUuidOrFail()]);
        $url = $this->tester->grabToolResult(AgenticCommerceMcpHelper::KEY_DATA)[static::KEY_URL];
        $token = substr($url, strlen($this->tester->getYvesBaseUrl() . static::URL_PATH));

        // Act
        $firstRedeemResponseTransfer = $this->tester->redeemCartHandoff($token, $companyUserTransfer);
        $secondRedeemResponseTransfer = $this->tester->redeemCartHandoff($token, $companyUserTransfer);

        // Assert
        $this->assertTrue($firstRedeemResponseTransfer->getIsValid());
        $this->assertSame($quoteTransfer->getUuidOrFail(), $firstRedeemResponseTransfer->getQuoteOrFail()->getUuid());
        $this->assertFalse($secondRedeemResponseTransfer->getIsValid());
    }

    public function testGivenACartOfAnotherCustomerWhenTheToolIsCalledThenTheResultIsNotOkAndHasNoLink(): void
    {
        // Arrange
        $this->haveCartConsent($this->tester->havePublishedCompanyUser());
        $otherQuoteTransfer = $this->tester->haveCheckoutReadyQuote($this->tester->haveCompanyUserWithBusinessUnit(), static::ORDER_AMOUNT);

        // Act
        $response = $this->tester->callMcpTool(static::TOOL_GET_CART_HANDOFF_LINK, [static::ARGUMENT_CART_UUID => $otherQuoteTransfer->getUuidOrFail()]);

        // Assert
        $this->assertFalse($this->tester->grabToolResult(AgenticCommerceMcpHelper::KEY_OK), (string)$response->getContent());
        $this->assertContains($this->tester->grabToolResult(AgenticCommerceMcpHelper::KEY_STATUS), [Response::HTTP_FORBIDDEN, Response::HTTP_NOT_FOUND]);
        $this->assertStringNotContainsString(static::URL_PATH, (string)$response->getContent());
    }

    public function testGivenAMalformedCartUuidWhenTheToolIsCalledThenTheResultIs400(): void
    {
        // Arrange
        $this->haveCartConsent($this->tester->havePublishedCompanyUser());

        // Act
        $this->tester->callMcpTool(static::TOOL_GET_CART_HANDOFF_LINK, [static::ARGUMENT_CART_UUID => '../orders']);

        // Assert
        $this->assertSame(Response::HTTP_BAD_REQUEST, $this->tester->grabToolResult(AgenticCommerceMcpHelper::KEY_STATUS));
        $this->assertFalse($this->tester->grabToolResult(AgenticCommerceMcpHelper::KEY_OK));
    }

    public function testGivenATokenWithoutTheCartWriteScopeWhenTheToolIsCalledThenTheResponseIs403InsufficientScope(): void
    {
        // Arrange
        $this->tester->haveDelegatedAccessContext([AgenticCommerceConfig::SCOPE_CART_READ], resourceName: static::MCP_RESOURCE_NAME);

        // Act
        $response = $this->tester->callMcpTool(static::TOOL_GET_CART_HANDOFF_LINK);

        // Assert
        $this->assertSame(Response::HTTP_FORBIDDEN, $response->getStatusCode(), (string)$response->getContent());
        $this->assertSame(
            sprintf(
                'Bearer resource_metadata="%s", error="insufficient_scope", scope="%s"',
                $this->tester->getGlueStorefrontUrl(static::METADATA_PATH_PREFIX . AgenticCommerceMcpHelper::MCP_PATH),
                AgenticCommerceConfig::SCOPE_CART_WRITE,
            ),
            $response->headers->get(static::HEADER_WWW_AUTHENTICATE),
        );
    }

    /**
     * A sub-request rebuilds the company user from company-user storage, so the company user must be published.
     */
    protected function haveCartConsent(CompanyUserTransfer $companyUserTransfer): void
    {
        $this->tester->haveDelegatedAccessContext(
            [AgenticCommerceConfig::SCOPE_CART_READ, AgenticCommerceConfig::SCOPE_CART_WRITE],
            $companyUserTransfer->getCustomerOrFail(),
            $companyUserTransfer,
            static::MCP_RESOURCE_NAME,
        );
    }
}
