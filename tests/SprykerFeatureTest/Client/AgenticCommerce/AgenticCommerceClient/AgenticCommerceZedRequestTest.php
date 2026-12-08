<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeatureTest\Client\AgenticCommerce\AgenticCommerceClient;

use Codeception\Test\Unit;
use Generated\Shared\Transfer\AgenticCommerceAuthorizationDetailsTypeCollectionTransfer;
use Generated\Shared\Transfer\AgenticCommerceAuthorizationDetailsTypeCriteriaTransfer;
use Generated\Shared\Transfer\AgenticCommerceAuthorizationRequestTransfer;
use Generated\Shared\Transfer\AgenticCommerceAuthorizationResponseTransfer;
use Generated\Shared\Transfer\AgenticCommerceCartHandoffRedeemRequestTransfer;
use Generated\Shared\Transfer\AgenticCommerceCartHandoffRedeemResponseTransfer;
use Generated\Shared\Transfer\AgenticCommerceCartHandoffRequestTransfer;
use Generated\Shared\Transfer\AgenticCommerceCartHandoffResponseTransfer;
use Generated\Shared\Transfer\AgenticCommerceClientRegistrationRequestTransfer;
use Generated\Shared\Transfer\AgenticCommerceClientRegistrationResponseTransfer;
use Generated\Shared\Transfer\AgenticCommerceCompanyAdminRevocationRequestTransfer;
use Generated\Shared\Transfer\AgenticCommerceCompanyConsentCriteriaTransfer;
use Generated\Shared\Transfer\AgenticCommerceConsentCollectionRequestTransfer;
use Generated\Shared\Transfer\AgenticCommerceConsentCollectionResponseTransfer;
use Generated\Shared\Transfer\AgenticCommerceConsentCollectionTransfer;
use Generated\Shared\Transfer\AgenticCommerceConsentCriteriaTransfer;
use Generated\Shared\Transfer\AgenticCommerceConsentUsageRequestTransfer;
use Generated\Shared\Transfer\AgenticCommerceConsentUsageResponseTransfer;
use Generated\Shared\Transfer\AgenticCommerceConstraintFieldCollectionTransfer;
use Generated\Shared\Transfer\AgenticCommerceConstraintFieldRequestTransfer;
use Generated\Shared\Transfer\AgenticCommerceGrantableScopesRequestTransfer;
use Generated\Shared\Transfer\AgenticCommerceGrantableScopesResponseTransfer;
use Generated\Shared\Transfer\AgenticCommercePrincipalCollectionTransfer;
use Generated\Shared\Transfer\AgenticCommercePrincipalCustomerRequestTransfer;
use Generated\Shared\Transfer\AgenticCommercePrincipalCustomerResponseTransfer;
use Generated\Shared\Transfer\AgenticCommerceRefreshTokenRevocationRequestTransfer;
use Generated\Shared\Transfer\AgenticCommerceRefreshTokenRevocationResponseTransfer;
use Generated\Shared\Transfer\AgenticCommerceScopeCollectionTransfer;
use Generated\Shared\Transfer\AgenticCommerceScopeCriteriaTransfer;
use Generated\Shared\Transfer\CustomerTransfer;
use Spryker\Client\ZedRequest\ZedRequestClientInterface;
use Spryker\Shared\Kernel\Transfer\AbstractTransfer;
use SprykerFeature\Client\AgenticCommerce\AgenticCommerceDependencyProvider;
use SprykerFeature\Zed\AgenticCommerce\Communication\Controller\GatewayController;
use SprykerFeatureTest\Client\AgenticCommerce\AgenticCommerceClientTester;

/**
 * Auto-generated group annotations
 *
 * @group SprykerFeatureTest
 * @group Client
 * @group AgenticCommerce
 * @group AgenticCommerceClient
 * @group AgenticCommerceZedRequestTest
 * Add your own group annotations below this line
 */
class AgenticCommerceZedRequestTest extends Unit
{
    protected const string GATEWAY_PATH_PREFIX = '/agentic-commerce/gateway/';

    protected const string ACTION_SUFFIX = 'Action';

    protected const string PATH_WORD_SEPARATOR = '-';

    protected AgenticCommerceClientTester $tester;

    /**
     * @dataProvider provideZedRequests
     */
    public function testGivenAClientMethodForwardingToZedWhenItIsCalledThenItCallsItsGatewayPathOnceAndTheGatewayControllerHasAMatchingAction(
        string $clientMethod,
        AbstractTransfer $requestTransfer,
        AbstractTransfer $responseTransfer,
        string $gatewayPath
    ): void {
        // Arrange
        $zedRequestClientMock = $this->createMock(ZedRequestClientInterface::class);
        $zedRequestClientMock->expects($this->once())
            ->method('call')
            ->with(static::GATEWAY_PATH_PREFIX . $gatewayPath, $requestTransfer)
            ->willReturn($responseTransfer);
        $this->tester->setDependency(AgenticCommerceDependencyProvider::CLIENT_ZED_REQUEST, $zedRequestClientMock);

        // Act
        $this->tester->getClient()->$clientMethod($requestTransfer);

        // Assert
        $this->assertTrue(method_exists(GatewayController::class, $this->convertGatewayPathToActionName($gatewayPath)));
    }

    /**
     * @return array<string, array{string, \Spryker\Shared\Kernel\Transfer\AbstractTransfer, \Spryker\Shared\Kernel\Transfer\AbstractTransfer, string}>
     */
    public static function provideZedRequests(): array
    {
        return [
            'validate authorization request' => [
                'validateAgenticCommerceAuthorizationRequest',
                new AgenticCommerceAuthorizationRequestTransfer(),
                new AgenticCommerceAuthorizationResponseTransfer(),
                'validate-agentic-commerce-authorization-request',
            ],
            'get principal candidates' => [
                'getAgenticCommercePrincipalCandidates',
                new CustomerTransfer(),
                new AgenticCommercePrincipalCollectionTransfer(),
                'get-agentic-commerce-principal-candidates',
            ],
            'get grantable scopes' => [
                'getAgenticCommerceGrantableScopes',
                new AgenticCommerceGrantableScopesRequestTransfer(),
                new AgenticCommerceGrantableScopesResponseTransfer(),
                'get-agentic-commerce-grantable-scopes',
            ],
            'get scope collection' => [
                'getAgenticCommerceScopeCollection',
                new AgenticCommerceScopeCriteriaTransfer(),
                new AgenticCommerceScopeCollectionTransfer(),
                'get-agentic-commerce-scope-collection',
            ],
            'get authorization details type collection' => [
                'getAgenticCommerceAuthorizationDetailsTypeCollection',
                new AgenticCommerceAuthorizationDetailsTypeCriteriaTransfer(),
                new AgenticCommerceAuthorizationDetailsTypeCollectionTransfer(),
                'get-agentic-commerce-authorization-details-type-collection',
            ],
            'create consent collection' => [
                'createAgenticCommerceConsentCollection',
                new AgenticCommerceConsentCollectionRequestTransfer(),
                new AgenticCommerceConsentCollectionResponseTransfer(),
                'create-agentic-commerce-consent-collection',
            ],
            'get consent collection' => [
                'getAgenticCommerceConsentCollection',
                new AgenticCommerceConsentCriteriaTransfer(),
                new AgenticCommerceConsentCollectionTransfer(),
                'get-agentic-commerce-consent-collection',
            ],
            'update consent collection' => [
                'updateAgenticCommerceConsentCollection',
                new AgenticCommerceConsentCollectionRequestTransfer(),
                new AgenticCommerceConsentCollectionResponseTransfer(),
                'update-agentic-commerce-consent-collection',
            ],
            'validate consent usage' => [
                'validateAgenticCommerceConsentUsage',
                new AgenticCommerceConsentUsageRequestTransfer(),
                new AgenticCommerceConsentUsageResponseTransfer(),
                'validate-agentic-commerce-consent-usage',
            ],
            'get consents by company' => [
                'getAgenticCommerceConsentsByCompany',
                new AgenticCommerceCompanyConsentCriteriaTransfer(),
                new AgenticCommerceConsentCollectionTransfer(),
                'get-agentic-commerce-consents-by-company',
            ],
            'revoke consent by company admin' => [
                'revokeAgenticCommerceConsentByCompanyAdmin',
                new AgenticCommerceCompanyAdminRevocationRequestTransfer(),
                new AgenticCommerceConsentCollectionResponseTransfer(),
                'revoke-agentic-commerce-consent-by-company-admin',
            ],
            'revoke refresh token' => [
                'revokeAgenticCommerceRefreshToken',
                new AgenticCommerceRefreshTokenRevocationRequestTransfer(),
                new AgenticCommerceRefreshTokenRevocationResponseTransfer(),
                'revoke-agentic-commerce-refresh-token',
            ],
            'get principal customer' => [
                'getAgenticCommercePrincipalCustomer',
                new AgenticCommercePrincipalCustomerRequestTransfer(),
                new AgenticCommercePrincipalCustomerResponseTransfer(),
                'get-agentic-commerce-principal-customer',
            ],
            'register client' => [
                'registerAgenticCommerceClient',
                new AgenticCommerceClientRegistrationRequestTransfer(),
                new AgenticCommerceClientRegistrationResponseTransfer(),
                'register-agentic-commerce-client',
            ],
            'get consent constraint fields' => [
                'getAgenticCommerceConsentConstraintFields',
                new AgenticCommerceConstraintFieldRequestTransfer(),
                new AgenticCommerceConstraintFieldCollectionTransfer(),
                'get-agentic-commerce-consent-constraint-fields',
            ],
            'create cart handoff' => [
                'createCartHandoff',
                new AgenticCommerceCartHandoffRequestTransfer(),
                new AgenticCommerceCartHandoffResponseTransfer(),
                'create-agentic-commerce-cart-handoff',
            ],
            'redeem cart handoff' => [
                'redeemCartHandoff',
                new AgenticCommerceCartHandoffRedeemRequestTransfer(),
                new AgenticCommerceCartHandoffRedeemResponseTransfer(),
                'redeem-agentic-commerce-cart-handoff',
            ],
        ];
    }

    protected function convertGatewayPathToActionName(string $gatewayPath): string
    {
        return lcfirst(str_replace(static::PATH_WORD_SEPARATOR, '', ucwords($gatewayPath, static::PATH_WORD_SEPARATOR))) . static::ACTION_SUFFIX;
    }
}
