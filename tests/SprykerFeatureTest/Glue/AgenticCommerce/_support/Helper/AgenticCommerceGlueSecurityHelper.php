<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeatureTest\Glue\AgenticCommerce\Helper;

use Codeception\Module;
use Codeception\Stub;
use Codeception\TestInterface;
use Generated\Shared\Transfer\AgenticCommerceAccessTokenTransfer;
use Generated\Shared\Transfer\AgenticCommerceConsentTransfer;
use Generated\Shared\Transfer\AgenticCommerceConsentUsageResponseTransfer;
use Generated\Shared\Transfer\AgenticCommerceContextTransfer;
use Generated\Shared\Transfer\AgenticCommercePrincipalTransfer;
use Generated\Shared\Transfer\CompanyUserTransfer;
use Generated\Shared\Transfer\CustomerTransfer;
use Generated\Shared\Transfer\StoreTransfer;
use Lcobucci\JWT\Encoding\JoseEncoder;
use Lcobucci\JWT\Token\Parser;
use Lcobucci\JWT\Token\RegisteredClaims;
use Lcobucci\JWT\UnencryptedToken;
use Psr\Log\NullLogger;
use Spryker\Client\Store\StoreClientInterface;
use SprykerFeature\Client\AgenticCommerce\AgenticCommerceClient;
use SprykerFeature\Client\AgenticCommerce\AgenticCommerceClientInterface;
use SprykerFeature\Client\AgenticCommerce\AgenticCommerceConfig as ClientAgenticCommerceConfig;
use SprykerFeature\Client\AgenticCommerce\Token\AgenticCommerceAccessTokenValidator;
use SprykerFeature\Glue\AgenticCommerce\AgenticCommerceConfig as GlueAgenticCommerceConfig;
use SprykerFeature\Glue\AgenticCommerce\Security\AgenticCommerceAuthenticationChallengeBuilder;
use SprykerFeature\Glue\AgenticCommerce\Security\AgenticCommerceAuthenticationEntryPoint;
use SprykerFeature\Glue\AgenticCommerce\Security\AgenticCommerceAuthenticator;
use SprykerFeature\Glue\AgenticCommerce\Security\AgenticCommerceBearerTokenExtractor;
use SprykerFeature\Glue\AgenticCommerce\Security\AgenticCommerceDelegatedIdentity;
use SprykerFeature\Glue\AgenticCommerce\Security\AgenticCommercePathMatcher;
use SprykerFeature\Glue\AgenticCommerce\Security\AgenticCommerceProtectedResourceResolver;
use SprykerFeature\Glue\AgenticCommerce\Security\AgenticCommerceScopeRoleMapper;
use SprykerFeature\Shared\AgenticCommerce\AgenticCommerceConfig;
use SprykerFeature\Zed\AgenticCommerce\Communication\Plugin\AgenticCommerce\AgenticCommerceCompanyUserPrincipalResolverPlugin;
use SprykerFeature\Zed\AgenticCommerce\Communication\Plugin\AgenticCommerce\AgenticCommerceCustomerPrincipalResolverPlugin;
use SprykerFeatureTest\Client\AgenticCommerce\Helper\AgenticCommerceClientTokenHelper;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Http\Authenticator\Token\PostAuthenticationToken;

class AgenticCommerceGlueSecurityHelper extends Module
{
    public const string RESOURCE_HOST = 'https://glue.example';

    protected const string HEADER_AUTHORIZATION = 'Authorization';

    protected const string BEARER_PREFIX = 'Bearer ';

    public const string DEFAULT_CLIENT_IDENTIFIER = 'procurement-assistant';

    public const string DEFAULT_CONSENT_UUID = 'consent-1';

    public const string DEFAULT_PRINCIPAL_REFERENCE = 'DE--1';

    public const string DEFAULT_TOKEN_IDENTIFIER = 'token-identifier-1';

    public const string DEFAULT_RESOURCE_NAME = 'contract-probe';

    protected const string USER_IDENTIFIER_KEY_CUSTOMER_REFERENCE = 'customer_reference';

    protected const string USER_IDENTIFIER_KEY_COMPANY_USER = 'id_company_user';

    /**
     * @var array<string, true>
     */
    protected array $revokedConsentUuids = [];

    public function _after(TestInterface $test): void
    {
        $this->revokedConsentUuids = [];

        parent::_after($test);
    }

    /**
     * Builds a request to the path that carries a delegated access token signed with the delegated key.
     * The token's audience defaults to the resource URI a resource with exactly this path prefix has on `RESOURCE_HOST`.
     * With a customer, the token's subject is the user identifier the real principal resolver of the principal type builds; a company user makes the principal a company user.
     * With a consent uuid, the token carries it as its consent claim. A revoked consent fails the consent usage check of `authenticateDelegatedIdentityExpectingFailure()`.
     *
     * @param list<string>|null $scopes
     */
    public function createRequestWithDelegatedToken(
        string $path,
        string $storeName = AgenticCommerceClientTokenHelper::STORE_NAME,
        ?string $audience = null,
        ?array $scopes = null,
        ?CustomerTransfer $customer = null,
        ?CompanyUserTransfer $companyUser = null,
        ?string $consentUuid = null,
        bool $isConsentRevoked = false
    ): Request {
        $agenticCommerceClientTokenHelper = $this->getAgenticCommerceClientTokenHelper();
        $agenticCommerceClientTokenHelper->configureDelegatedAccessTokenValidation();

        $claims = [
            RegisteredClaims::AUDIENCE => $audience ?? static::RESOURCE_HOST . $path,
            AgenticCommerceConfig::CLAIM_STORE => $storeName,
        ];

        if ($scopes !== null) {
            $claims[AgenticCommerceConfig::CLAIM_SCOPES] = $scopes;
        }

        if ($customer !== null) {
            $claims[RegisteredClaims::SUBJECT] = $this->buildUserIdentifier($customer, $companyUser);
        }

        if ($consentUuid !== null) {
            $claims[AgenticCommerceConfig::CLAIM_CONSENT_UUID] = $consentUuid;
        }

        if ($isConsentRevoked) {
            $this->revokedConsentUuids[$consentUuid ?? AgenticCommerceClientTokenHelper::CONSENT_UUID] = true;
        }

        $request = Request::create($path);
        $request->headers->set(static::HEADER_AUTHORIZATION, static::BEARER_PREFIX . $agenticCommerceClientTokenHelper->signTokenWithTheDelegatedKey($claims));

        return $request;
    }

    /**
     * Runs the real authenticator over a request built by `createRequestWithDelegatedToken()`; the token is verified with the real validator.
     * The consent the usage check returns mirrors the token: its principal type follows the user identifier and it grants the token's scopes.
     * The success handler runs after authentication, as the firewall runs it, and fills the real authenticated consent holder.
     */
    public function authenticateDelegatedIdentity(Request $request): AgenticCommerceDelegatedIdentity
    {
        $agenticCommerceAuthenticator = $this->createDelegatedAuthenticator($request);

        $agenticCommerceDelegatedIdentity = $agenticCommerceAuthenticator->authenticate($request)->getUser();
        $this->assertInstanceOf(AgenticCommerceDelegatedIdentity::class, $agenticCommerceDelegatedIdentity);

        $firewallName = (new GlueAgenticCommerceConfig())->getFirewallName();
        $agenticCommerceAuthenticator->onAuthenticationSuccess(
            $request,
            new PostAuthenticationToken($agenticCommerceDelegatedIdentity, $firewallName, $agenticCommerceDelegatedIdentity->getRoles()),
            $firewallName,
        );

        return $agenticCommerceDelegatedIdentity;
    }

    public function authenticateDelegatedIdentityExpectingFailure(Request $request): Response
    {
        $agenticCommerceAuthenticator = $this->createDelegatedAuthenticator($request);

        try {
            $agenticCommerceAuthenticator->authenticate($request);
        } catch (AuthenticationException $authenticationException) {
            $response = $agenticCommerceAuthenticator->onAuthenticationFailure($request, $authenticationException);
            $this->assertNotNull($response);

            return $response;
        }

        $this->fail('The delegated access token was expected to fail authentication.');
    }

    protected function createDelegatedAuthenticator(Request $request): AgenticCommerceAuthenticator
    {
        $accessToken = (string)(new AgenticCommerceBearerTokenExtractor())->findBearerToken($request);
        $token = (new Parser(new JoseEncoder()))->parse($accessToken);
        $claims = $token instanceof UnencryptedToken ? $token->claims() : null;
        $audience = (string)($claims?->get(RegisteredClaims::AUDIENCE)[0] ?? '');
        $userIdentifierClaims = json_decode((string)$claims?->get(RegisteredClaims::SUBJECT), true, 512, JSON_THROW_ON_ERROR);
        $isCompanyUser = isset($userIdentifierClaims[static::USER_IDENTIFIER_KEY_COMPANY_USER]);
        $scopes = (array)$claims?->get(AgenticCommerceConfig::CLAIM_SCOPES);
        $storeName = (string)$claims?->get(AgenticCommerceConfig::CLAIM_STORE);
        $consentUuid = (string)$claims?->get(AgenticCommerceConfig::CLAIM_CONSENT_UUID);
        $agenticCommerceClient = new AgenticCommerceClient();

        $agenticCommerceService = $this->getAgenticCommerceClientTokenHelper()->createAgenticCommerceService([[
            'name' => static::DEFAULT_RESOURCE_NAME,
            'pathPrefix' => $request->getPathInfo(),
            'resourceUri' => $audience,
            'scopes' => $scopes,
        ]]);
        $agenticCommerceAccessTokenValidator = new AgenticCommerceAccessTokenValidator(new ClientAgenticCommerceConfig(), $agenticCommerceService);
        $agenticCommerceClientStub = Stub::makeEmpty(AgenticCommerceClientInterface::class, [
            'validateAgenticCommerceAccessToken' => $agenticCommerceAccessTokenValidator->validateAgenticCommerceAccessToken(...),
            'validateAgenticCommerceConsentUsage' => (new AgenticCommerceConsentUsageResponseTransfer())
                ->setIsValid(!isset($this->revokedConsentUuids[$consentUuid]))
                ->setAgenticCommerceConsent(
                    (new AgenticCommerceConsentTransfer())
                        ->setUuid($consentUuid)
                        ->setPrincipalType($isCompanyUser ? AgenticCommerceConfig::PRINCIPAL_TYPE_COMPANY_USER : AgenticCommerceConfig::PRINCIPAL_TYPE_CUSTOMER)
                        ->setPrincipalReference((string)($userIdentifierClaims[static::USER_IDENTIFIER_KEY_COMPANY_USER] ?? $userIdentifierClaims[static::USER_IDENTIFIER_KEY_CUSTOMER_REFERENCE]))
                        ->setStoreName($storeName)
                        ->setGrantedScopes($scopes),
                ),
            'setAuthenticatedConsentUuid' => $agenticCommerceClient->setAuthenticatedConsentUuid(...),
            'findAuthenticatedConsentUuid' => $agenticCommerceClient->findAuthenticatedConsentUuid(...),
        ]);
        $storeClient = Stub::makeEmpty(StoreClientInterface::class, ['getCurrentStore' => (new StoreTransfer())->setName($storeName)]);
        $agenticCommerceAuthenticationChallengeBuilder = new AgenticCommerceAuthenticationChallengeBuilder(new GlueAgenticCommerceConfig(), $agenticCommerceService);

        return new AgenticCommerceAuthenticator(
            $agenticCommerceClientStub,
            $storeClient,
            new AgenticCommerceProtectedResourceResolver($agenticCommerceService, new NullLogger(), new GlueAgenticCommerceConfig()),
            $agenticCommerceAuthenticationChallengeBuilder,
            new AgenticCommerceScopeRoleMapper($agenticCommerceService),
            new AgenticCommerceBearerTokenExtractor(),
            new AgenticCommerceAuthenticationEntryPoint($agenticCommerceAuthenticationChallengeBuilder),
            new AgenticCommercePathMatcher($agenticCommerceService),
            new GlueAgenticCommerceConfig(),
        );
    }

    /**
     * @param list<string> $scopes
     * @param list<array<string, mixed>> $authorizationDetails
     */
    public function createDelegatedIdentity(
        array $scopes = ['catalog:read'],
        string $consentUuid = self::DEFAULT_CONSENT_UUID,
        string $principalType = AgenticCommerceConfig::PRINCIPAL_TYPE_CUSTOMER,
        string $principalReference = self::DEFAULT_PRINCIPAL_REFERENCE,
        string $storeName = AgenticCommerceClientTokenHelper::STORE_NAME,
        string $resourceName = self::DEFAULT_RESOURCE_NAME,
        array $authorizationDetails = []
    ): AgenticCommerceDelegatedIdentity {
        $userIdentifierClaims = [static::USER_IDENTIFIER_KEY_CUSTOMER_REFERENCE => static::DEFAULT_PRINCIPAL_REFERENCE];

        if ($principalType === AgenticCommerceConfig::PRINCIPAL_TYPE_COMPANY_USER) {
            $userIdentifierClaims[static::USER_IDENTIFIER_KEY_COMPANY_USER] = $principalReference;
        }

        return new AgenticCommerceDelegatedIdentity(
            (new AgenticCommerceAccessTokenTransfer())
                ->setSubject(json_encode($userIdentifierClaims, JSON_THROW_ON_ERROR))
                ->setClientId(static::DEFAULT_CLIENT_IDENTIFIER)
                ->setTokenIdentifier(static::DEFAULT_TOKEN_IDENTIFIER)
                ->setScopes($scopes)
                ->setStoreName($storeName)
                ->setConsentUuid($consentUuid)
                ->setAuthorizationDetails($authorizationDetails),
            (new AgenticCommerceConsentTransfer())
                ->setUuid($consentUuid)
                ->setClientIdentifier(static::DEFAULT_CLIENT_IDENTIFIER)
                ->setPrincipalType($principalType)
                ->setPrincipalReference($principalReference)
                ->setStoreName($storeName)
                ->setGrantedScopes($scopes),
            $scopes,
            [AgenticCommerceConfig::ROLE_AGENTIC_COMMERCE],
            $resourceName,
            $userIdentifierClaims[static::USER_IDENTIFIER_KEY_CUSTOMER_REFERENCE],
        );
    }

    public function createContext(?CustomerTransfer $customer = null): AgenticCommerceContextTransfer
    {
        return (new AgenticCommerceContextTransfer())
            ->setClientIdentifier(static::DEFAULT_CLIENT_IDENTIFIER)
            ->setConsentUuid(static::DEFAULT_CONSENT_UUID)
            ->setPrincipalType(AgenticCommerceConfig::PRINCIPAL_TYPE_CUSTOMER)
            ->setPrincipalReference(static::DEFAULT_PRINCIPAL_REFERENCE)
            ->setCustomer($customer ?? (new CustomerTransfer())->setCustomerReference(static::DEFAULT_PRINCIPAL_REFERENCE)->setIdCustomer(1))
            ->setStoreName(AgenticCommerceClientTokenHelper::STORE_NAME)
            ->setResourceName(static::DEFAULT_RESOURCE_NAME);
    }

    protected function buildUserIdentifier(CustomerTransfer $customerTransfer, ?CompanyUserTransfer $companyUserTransfer): string
    {
        $agenticCommercePrincipalTransfer = (new AgenticCommercePrincipalTransfer())->setCustomerReference($customerTransfer->getCustomerReferenceOrFail());

        if ($companyUserTransfer === null) {
            $userIdentifier = (new AgenticCommerceCustomerPrincipalResolverPlugin())->buildPrincipalIdentifier(
                $agenticCommercePrincipalTransfer
                    ->setPrincipalType(AgenticCommerceConfig::PRINCIPAL_TYPE_CUSTOMER)
                    ->setPrincipalReference($customerTransfer->getCustomerReferenceOrFail()),
            );
        } else {
            $userIdentifier = (new AgenticCommerceCompanyUserPrincipalResolverPlugin())->buildPrincipalIdentifier(
                $agenticCommercePrincipalTransfer
                    ->setPrincipalType(AgenticCommerceConfig::PRINCIPAL_TYPE_COMPANY_USER)
                    ->setPrincipalReference($companyUserTransfer->getUuidOrFail()),
            );
        }

        $this->assertNotNull($userIdentifier, 'The principal resolver built no user identifier.');

        return $userIdentifier;
    }

    protected function getAgenticCommerceClientTokenHelper(): AgenticCommerceClientTokenHelper
    {
        /** @var \SprykerFeatureTest\Client\AgenticCommerce\Helper\AgenticCommerceClientTokenHelper $agenticCommerceClientTokenHelper */
        $agenticCommerceClientTokenHelper = $this->getModule('\\' . AgenticCommerceClientTokenHelper::class);

        return $agenticCommerceClientTokenHelper;
    }
}
