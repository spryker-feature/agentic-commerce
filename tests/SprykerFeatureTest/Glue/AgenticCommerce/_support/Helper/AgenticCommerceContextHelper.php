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
use Generated\Shared\Transfer\AgenticCommerceClientTransfer;
use Generated\Shared\Transfer\AgenticCommerceConsentCollectionRequestTransfer;
use Generated\Shared\Transfer\AgenticCommerceConsentConstraintTransfer;
use Generated\Shared\Transfer\AgenticCommerceConsentTransfer;
use Generated\Shared\Transfer\AgenticCommerceContextTransfer;
use Generated\Shared\Transfer\AgenticCommerceProtectedResourceTransfer;
use Generated\Shared\Transfer\CompanyBusinessUnitTransfer;
use Generated\Shared\Transfer\CompanyTransfer;
use Generated\Shared\Transfer\CompanyUserTransfer;
use Generated\Shared\Transfer\CustomerTransfer;
use Generated\Shared\Transfer\GlueAuthenticationRequestContextTransfer;
use Generated\Shared\Transfer\LocaleTransfer;
use Generated\Shared\Transfer\OauthRequestTransfer;
use Generated\Shared\Transfer\OauthResponseTransfer;
use Spryker\Zed\Customer\Business\CustomerBusinessFactory;
use Spryker\Zed\Customer\CustomerDependencyProvider;
use Spryker\Zed\Customer\Dependency\Client\CustomerToStorageRedisClientInterface;
use Spryker\Zed\OauthPermission\Business\OauthPermissionBusinessFactory;
use Spryker\Zed\OauthPermission\Dependency\Client\OauthPermissionToStorageRedisClientInterface;
use Spryker\Zed\OauthPermission\OauthPermissionDependencyProvider;
use SprykerFeature\Shared\AgenticCommerce\AgenticCommerceConfig;
use SprykerFeature\Shared\AgenticCommerce\AgenticCommerceConstants;
use SprykerFeatureTest\Shared\AgenticCommerce\Helper\AgenticCommerceHelper;
use SprykerTest\ApiPlatform\Helper\ApiRequestHelperTrait;
use SprykerTest\Shared\CompanyUser\Helper\CompanyUserHelper;
use SprykerTest\Shared\Customer\Helper\CustomerDataHelperTrait;
use SprykerTest\Shared\Testify\Helper\ConfigHelperTrait;
use SprykerTest\Shared\Testify\Helper\DependencyHelperTrait;
use SprykerTest\Shared\Testify\Helper\LocatorHelperTrait;
use SprykerTest\Zed\Company\Helper\CompanyHelper;
use SprykerTest\Zed\CompanyBusinessUnit\Helper\CompanyBusinessUnitHelper;
use Symfony\Component\HttpFoundation\Response;

/**
 * Gives the tests of a resource server a request authenticated with a real delegated token: a customer, a client, a
 * consent and an authorization code, redeemed through the real token path. The token is signed by the configured key, so
 * the firewall, the audience check and the consent check run for real.
 *
 * Works on its own in any API Platform integration suite of the storefront: it configures the token issuer and signing keys
 * itself, before every test. The suite must enable these modules: `StorefrontApiIntegrationHelper` (with `OauthKeyContentsHelper`),
 * `ApiRequestHelper`, `LocatorHelper`, `ConfigHelper`, `DependencyHelper`, `DataCleanupHelper`, `CustomerDataHelper`, `StoreDataHelper`,
 * `AgenticCommerceHelper`, and for `haveCompanyUserWithBusinessUnit()` also `CompanyHelper`, `CompanyBusinessUnitHelper` and
 * `CompanyUserHelper`. The resource a context is for must be declared by a protected resource provider plugin.
 */
class AgenticCommerceContextHelper extends Module
{
    use ApiRequestHelperTrait;
    use ConfigHelperTrait;
    use CustomerDataHelperTrait;
    use DependencyHelperTrait;
    use LocatorHelperTrait;

    /**
     * The verifier of the RFC 7636 (Proof Key for Code Exchange by OAuth Public Clients) appendix B example; its S256 challenge is `AgenticCommerceHelper::CODE_CHALLENGE`.
     */
    public const string CODE_VERIFIER = 'dBjftJeZ4CVP-mB92K27uhbUJU1p1r_wW1gFWFOEjXk';

    public const string REFRESH_TOKEN_ENCRYPTION_KEY = 'agentic-commerce-refresh-token-test-key';

    public const string ISSUER = 'http://glue-storefront.eu.spryker.local';

    public const string AUTHORIZATION_ENDPOINT = 'http://yves.eu.spryker.local/connect/authorize';

    /**
     * @uses \Orm\Zed\Company\Persistence\Map\SpyCompanyTableMap::COL_STATUS_APPROVED
     */
    protected const string COMPANY_STATUS_APPROVED = 'approved';

    protected const string BUSINESS_UNIT_IBAN = 'DE89370400440532013000';

    protected const string BUSINESS_UNIT_BIC = 'COBADEFFXXX';

    protected const int RSA_KEY_LENGTH_IN_BITS = 2048;

    protected const string KEY_DETAILS_KEY = 'key';

    protected const string HEADER_AUTHORIZATION = 'Authorization';

    protected const string HEADER_CONTENT_TYPE = 'Content-Type';

    protected const string MEDIA_TYPE_JSON = 'application/json';

    protected const string JSON_RPC_VERSION = '2.0';

    protected const int JSON_RPC_REQUEST_ID = 1;

    protected const string DEFAULT_STORE_NAME = 'DE';

    /**
     * @uses \SprykerFeature\Zed\AgenticCommerce\Business\Checkout\Constraint\OrderTotalLimitConstraint::VALUE_KEY_AMOUNT
     */
    protected const string CONSTRAINT_VALUE_KEY_AMOUNT = 'amount';

    /**
     * @uses \SprykerFeature\Zed\AgenticCommerce\Business\Checkout\Constraint\OrderTotalLimitConstraint::VALUE_KEY_CURRENCY
     */
    protected const string CONSTRAINT_VALUE_KEY_CURRENCY = 'currency';

    /**
     * @var array{string, string}|null
     */
    protected static ?array $delegatedAccessKeyPair = null;

    /**
     * @var array<string, string>
     */
    protected array $refreshTokensByConsentUuid = [];

    protected string $latestAccessToken = '';

    public function _before(TestInterface $test): void
    {
        parent::_before($test);

        $this->refreshTokensByConsentUuid = [];
        $this->configureDelegatedAccessIssuance();
    }

    public function configureDelegatedAccessIssuance(): void
    {
        [$privateKey, $publicKey] = $this->getDelegatedAccessKeyPair();

        $this->getConfigHelper()->setConfig(AgenticCommerceConstants::ISSUER, static::ISSUER);
        $this->getConfigHelper()->setConfig(AgenticCommerceConstants::MCP_RESOURCE_URI, static::ISSUER . '/mcp');
        $this->getConfigHelper()->setConfig(AgenticCommerceConstants::PRIVATE_KEY, $privateKey);
        $this->getConfigHelper()->setConfig(AgenticCommerceConstants::PUBLIC_KEY, $publicKey);
        $this->getConfigHelper()->setConfig(AgenticCommerceConstants::REFRESH_TOKEN_ENCRYPTION_KEY, static::REFRESH_TOKEN_ENCRYPTION_KEY);
        $this->getConfigHelper()->setConfig(AgenticCommerceConstants::AUTHORIZATION_ENDPOINT, static::AUTHORIZATION_ENDPOINT);
    }

    public function haveCompanyUserWithBusinessUnit(?CustomerTransfer $customerTransfer = null): CompanyUserTransfer
    {
        $customerTransfer ??= $this->haveCustomer();
        $this->stubStorageRedisClients();

        $companyTransfer = $this->getCompanyHelper()->haveActiveCompany([
            CompanyTransfer::STATUS => static::COMPANY_STATUS_APPROVED,
        ]);
        $companyBusinessUnitTransfer = $this->getCompanyBusinessUnitHelper()->haveCompanyBusinessUnit([
            CompanyBusinessUnitTransfer::FK_COMPANY => $companyTransfer->getIdCompanyOrFail(),
            CompanyBusinessUnitTransfer::IBAN => static::BUSINESS_UNIT_IBAN,
            CompanyBusinessUnitTransfer::BIC => static::BUSINESS_UNIT_BIC,
        ]);

        return $this->getCompanyUserHelper()->haveCompanyUser([
            CompanyUserTransfer::CUSTOMER => $customerTransfer,
            CompanyUserTransfer::FK_CUSTOMER => $customerTransfer->getIdCustomerOrFail(),
            CompanyUserTransfer::FK_COMPANY => $companyTransfer->getIdCompanyOrFail(),
            CompanyUserTransfer::FK_COMPANY_BUSINESS_UNIT => $companyBusinessUnitTransfer->getIdCompanyBusinessUnitOrFail(),
            CompanyUserTransfer::IS_ACTIVE => true,
        ])->setCompanyBusinessUnit($companyBusinessUnitTransfer);
    }

    /**
     * @param list<string> $scopes
     * @param list<\Generated\Shared\Transfer\AgenticCommerceConsentConstraintTransfer> $constraintTransfers
     */
    public function haveDelegatedAccessContext(
        array $scopes,
        ?CustomerTransfer $customerTransfer = null,
        ?CompanyUserTransfer $companyUserTransfer = null,
        ?string $resourceName = null,
        ?string $storeName = null,
        ?int $orderTotalLimit = null,
        array $constraintTransfers = [],
        ?string $authorizationDetails = null,
    ): AgenticCommerceContextTransfer {
        $agenticCommerceHelper = $this->getAgenticCommerceHelper();
        $agenticCommerceProtectedResourceTransfer = $this->getProtectedResource($resourceName);

        if (!$agenticCommerceHelper->areProtectedResourcesDeclared()) {
            $agenticCommerceHelper->declareProtectedResources(array_map(
                static fn (AgenticCommerceProtectedResourceTransfer $resourceTransfer): array => $resourceTransfer->toArray(true, true),
                $this->getLocator()->agenticCommerce()->service()->getProtectedResources(),
            ));
        }

        $customerTransfer ??= $companyUserTransfer?->getCustomer() ?? $this->haveCustomer();
        $agenticCommerceClientTransfer = $agenticCommerceHelper->haveAgenticCommerceClient([
            AgenticCommerceClientTransfer::SCOPE_CEILING => $scopes,
        ]);
        $agenticCommerceConsentTransfer = $this->createConsent(
            $agenticCommerceClientTransfer,
            $customerTransfer,
            $companyUserTransfer,
            $scopes,
            $agenticCommerceProtectedResourceTransfer,
            $storeName,
            $orderTotalLimit,
            $constraintTransfers,
            $authorizationDetails,
        );
        $oauthResponseTransfer = $this->redeemAuthorizationCode($agenticCommerceConsentTransfer, $agenticCommerceProtectedResourceTransfer);
        $accessToken = $oauthResponseTransfer->getAccessTokenOrFail();
        $this->latestAccessToken = $accessToken;
        $this->refreshTokensByConsentUuid[$agenticCommerceConsentTransfer->getUuidOrFail()] = $oauthResponseTransfer->getRefreshTokenOrFail();

        $this->addDefaultRequestHeader(static::HEADER_AUTHORIZATION, 'Bearer ' . $accessToken);

        return (new AgenticCommerceContextTransfer())
            ->setClientIdentifier($agenticCommerceClientTransfer->getClientIdentifierOrFail())
            ->setConsentUuid($agenticCommerceConsentTransfer->getUuidOrFail())
            ->setPrincipalType($agenticCommerceConsentTransfer->getPrincipalTypeOrFail())
            ->setPrincipalReference($agenticCommerceConsentTransfer->getPrincipalReferenceOrFail())
            ->setCustomer($customerTransfer)
            ->setCompanyUserUuid($companyUserTransfer?->getUuid())
            ->setCompanyBusinessUnitUuid($companyUserTransfer?->getCompanyBusinessUnit()?->getUuid())
            ->setScopes($scopes)
            ->setStoreName($agenticCommerceConsentTransfer->getStoreNameOrFail())
            ->setResourceName($agenticCommerceProtectedResourceTransfer->getNameOrFail());
    }

    /**
     * The token is real and still carries a valid signature; the consent behind it is revoked through the facade.
     *
     * @param list<string> $scopes
     */
    public function haveRevokedDelegatedAccessContext(array $scopes, ?string $resourceName = null): AgenticCommerceContextTransfer
    {
        $agenticCommerceContextTransfer = $this->haveDelegatedAccessContext($scopes, resourceName: $resourceName);

        $agenticCommerceConsentCollectionResponseTransfer = $this->getLocator()->agenticCommerce()->facade()->updateAgenticCommerceConsentCollection(
            (new AgenticCommerceConsentCollectionRequestTransfer())
                ->setIsTransactional(true)
                ->addAgenticCommerceConsent(
                    (new AgenticCommerceConsentTransfer())
                        ->setUuid($agenticCommerceContextTransfer->getConsentUuidOrFail())
                        ->setCustomerReference($agenticCommerceContextTransfer->getCustomerOrFail()->getCustomerReferenceOrFail())
                        ->setStatus(AgenticCommerceConfig::CONSENT_STATUS_REVOKED),
                ),
        );

        if ($agenticCommerceConsentCollectionResponseTransfer->getErrors()->count() > 0) {
            $this->fail(sprintf('The consent could not be revoked: %s', $agenticCommerceConsentCollectionResponseTransfer->getErrors()->offsetGet(0)->getMessage()));
        }

        return $agenticCommerceContextTransfer;
    }

    public function grabLatestDelegatedAccessToken(): string
    {
        return $this->latestAccessToken;
    }

    public function grabRefreshTokenOf(AgenticCommerceContextTransfer $agenticCommerceContextTransfer): string
    {
        $consentUuid = $agenticCommerceContextTransfer->getConsentUuidOrFail();

        if (!isset($this->refreshTokensByConsentUuid[$consentUuid])) {
            $this->fail(sprintf('No refresh token was kept for the consent "%s".', $consentUuid));
        }

        return $this->refreshTokensByConsentUuid[$consentUuid];
    }

    /**
     * Posts a JSON-RPC 2.0 request. A context created before sends its token as the default bearer.
     *
     * @param array<string, mixed> $params
     */
    public function sendJsonRpc(string $path, string $method, array $params = []): Response
    {
        return $this->handleApiRequest(
            'POST',
            $path,
            json_encode([
                'jsonrpc' => static::JSON_RPC_VERSION,
                'id' => static::JSON_RPC_REQUEST_ID,
                'method' => $method,
                'params' => $params,
            ], JSON_THROW_ON_ERROR),
            [static::HEADER_CONTENT_TYPE => static::MEDIA_TYPE_JSON],
        );
    }

    protected function haveCustomer(): CustomerTransfer
    {
        return $this->getCustomerDataHelper()->haveConfirmedCustomer([
            LocaleTransfer::LOCALE_NAME => AgenticCommerceHelper::LOCALE_NAME,
        ]);
    }

    /**
     * @param list<string> $scopes
     * @param list<\Generated\Shared\Transfer\AgenticCommerceConsentConstraintTransfer> $constraintTransfers
     */
    protected function createConsent(
        AgenticCommerceClientTransfer $agenticCommerceClientTransfer,
        CustomerTransfer $customerTransfer,
        ?CompanyUserTransfer $companyUserTransfer,
        array $scopes,
        AgenticCommerceProtectedResourceTransfer $agenticCommerceProtectedResourceTransfer,
        ?string $storeName,
        ?int $orderTotalLimit,
        array $constraintTransfers = [],
        ?string $authorizationDetails = null,
    ): AgenticCommerceConsentTransfer {
        $agenticCommerceConsentCollectionRequestTransfer = $this->getAgenticCommerceHelper()->createConsentCollectionRequest(
            $agenticCommerceClientTransfer,
            $customerTransfer,
            $scopes,
            $companyUserTransfer === null ? AgenticCommerceConfig::PRINCIPAL_TYPE_CUSTOMER : AgenticCommerceConfig::PRINCIPAL_TYPE_COMPANY_USER,
            $companyUserTransfer?->getUuidOrFail() ?? $customerTransfer->getCustomerReferenceOrFail(),
            $storeName,
            $agenticCommerceProtectedResourceTransfer->getResourceUriOrFail(),
        );

        if ($orderTotalLimit !== null) {
            $agenticCommerceConsentCollectionRequestTransfer->getAgenticCommerceConsents()->offsetGet(0)->addConstraint(
                $this->createOrderTotalLimitConstraint($orderTotalLimit, $storeName ?? static::DEFAULT_STORE_NAME),
            );
        }

        foreach ($constraintTransfers as $constraintTransfer) {
            $agenticCommerceConsentCollectionRequestTransfer->getAgenticCommerceConsents()->offsetGet(0)->addConstraint($constraintTransfer);
        }

        $agenticCommerceConsentCollectionRequestTransfer->getAuthorizationRequestOrFail()->setAuthorizationDetails($authorizationDetails);

        $agenticCommerceConsentCollectionResponseTransfer = $this->getLocator()
            ->agenticCommerce()
            ->facade()
            ->createAgenticCommerceConsentCollection($agenticCommerceConsentCollectionRequestTransfer);

        if ($agenticCommerceConsentCollectionResponseTransfer->getErrors()->count() > 0) {
            $this->fail(sprintf('The consent could not be created: %s', $agenticCommerceConsentCollectionResponseTransfer->getErrors()->offsetGet(0)->getMessage()));
        }

        return $agenticCommerceConsentCollectionResponseTransfer->getAgenticCommerceConsents()->offsetGet(0);
    }

    protected function createOrderTotalLimitConstraint(int $orderTotalLimit, string $storeName): AgenticCommerceConsentConstraintTransfer
    {
        $currencyCode = $this->getLocator()->store()->facade()->getStoreByName($storeName)->getDefaultCurrencyIsoCodeOrFail();

        return (new AgenticCommerceConsentConstraintTransfer())
            ->setType(AgenticCommerceConfig::CONSTRAINT_TYPE_ORDER_TOTAL_LIMIT)
            ->setValue([
                static::CONSTRAINT_VALUE_KEY_AMOUNT => $orderTotalLimit,
                static::CONSTRAINT_VALUE_KEY_CURRENCY => $currencyCode,
            ]);
    }

    protected function redeemAuthorizationCode(
        AgenticCommerceConsentTransfer $agenticCommerceConsentTransfer,
        AgenticCommerceProtectedResourceTransfer $agenticCommerceProtectedResourceTransfer
    ): OauthResponseTransfer {
        $oauthResponseTransfer = $this->getLocator()->oauth()->facade()->processAccessTokenRequest(
            (new OauthRequestTransfer())
                ->setGrantType(AgenticCommerceConfig::GRANT_TYPE_AUTHORIZATION_CODE)
                ->setClientId($agenticCommerceConsentTransfer->getClientIdentifierOrFail())
                ->setCode($agenticCommerceConsentTransfer->getAuthorizationCodeOrFail())
                ->setCodeVerifier(static::CODE_VERIFIER)
                ->setRedirectUri(AgenticCommerceHelper::REDIRECT_URI)
                ->setResource($agenticCommerceProtectedResourceTransfer->getResourceUriOrFail())
                ->setGlueAuthenticationRequestContext(
                    (new GlueAuthenticationRequestContextTransfer())->setRequestApplication(AgenticCommerceConfig::REQUEST_APPLICATION_AGENTIC_COMMERCE),
                ),
        );

        if (!$oauthResponseTransfer->getIsValid()) {
            $this->fail(sprintf('No delegated access token was issued: %s', (string)$oauthResponseTransfer->getError()?->getMessage()));
        }

        return $oauthResponseTransfer;
    }

    protected function getProtectedResource(?string $resourceName): AgenticCommerceProtectedResourceTransfer
    {
        $agenticCommerceProtectedResourceTransfers = $this->getLocator()->agenticCommerce()->service()->getProtectedResources();

        foreach ($agenticCommerceProtectedResourceTransfers as $agenticCommerceProtectedResourceTransfer) {
            if ($resourceName === null || $agenticCommerceProtectedResourceTransfer->getName() === $resourceName) {
                return $agenticCommerceProtectedResourceTransfer;
            }
        }

        $this->fail($resourceName === null
            ? 'No protected resource is declared.'
            : sprintf('The protected resource "%s" is not declared.', $resourceName));
    }

    protected function getAgenticCommerceHelper(): AgenticCommerceHelper
    {
        /** @var \SprykerFeatureTest\Shared\AgenticCommerce\Helper\AgenticCommerceHelper $agenticCommerceHelper */
        $agenticCommerceHelper = $this->getModule('\\' . AgenticCommerceHelper::class);

        return $agenticCommerceHelper;
    }

    /**
     * The host lane has no Redis. Creating a company saves its default roles, whose post-save plugin invalidates the
     * customer in storage, and the company-user identifier of a token stores the company user's permissions; both go
     * through a StorageRedis client.
     */
    protected function stubStorageRedisClients(): void
    {
        /** @var \Spryker\Zed\Customer\Dependency\Client\CustomerToStorageRedisClientInterface $customerStorageRedisClientStub */
        $customerStorageRedisClientStub = Stub::makeEmpty(CustomerToStorageRedisClientInterface::class);
        /** @var \Spryker\Zed\OauthPermission\Dependency\Client\OauthPermissionToStorageRedisClientInterface $oauthPermissionStorageRedisClientStub */
        $oauthPermissionStorageRedisClientStub = Stub::makeEmpty(OauthPermissionToStorageRedisClientInterface::class);

        $this->getDependencyHelper()->setDependency(CustomerDependencyProvider::CLIENT_STORAGE_REDIS, $customerStorageRedisClientStub, CustomerBusinessFactory::class);
        $this->getDependencyHelper()->setDependency(OauthPermissionDependencyProvider::CLIENT_STORAGE_REDIS, $oauthPermissionStorageRedisClientStub, OauthPermissionBusinessFactory::class);
        $this->getDependencyHelper()->clearFactoryContainerCache();
    }

    /**
     * @return array{string, string}
     */
    protected function getDelegatedAccessKeyPair(): array
    {
        if (static::$delegatedAccessKeyPair !== null) {
            return static::$delegatedAccessKeyPair;
        }

        $rsaKey = openssl_pkey_new(['private_key_bits' => static::RSA_KEY_LENGTH_IN_BITS, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);

        if ($rsaKey === false) {
            $this->fail('No RSA (Rivest–Shamir–Adleman) key pair could be generated.');
        }

        openssl_pkey_export($rsaKey, $privateKey);
        $keyDetails = openssl_pkey_get_details($rsaKey);

        if ($keyDetails === false) {
            $this->fail('The public key of the generated RSA key pair could not be read.');
        }

        static::$delegatedAccessKeyPair = [(string)$privateKey, (string)$keyDetails[static::KEY_DETAILS_KEY]];

        return static::$delegatedAccessKeyPair;
    }

    protected function getCompanyHelper(): CompanyHelper
    {
        /** @var \SprykerTest\Zed\Company\Helper\CompanyHelper $companyHelper */
        $companyHelper = $this->getModule('\\' . CompanyHelper::class);

        return $companyHelper;
    }

    protected function getCompanyBusinessUnitHelper(): CompanyBusinessUnitHelper
    {
        /** @var \SprykerTest\Zed\CompanyBusinessUnit\Helper\CompanyBusinessUnitHelper $companyBusinessUnitHelper */
        $companyBusinessUnitHelper = $this->getModule('\\' . CompanyBusinessUnitHelper::class);

        return $companyBusinessUnitHelper;
    }

    protected function getCompanyUserHelper(): CompanyUserHelper
    {
        /** @var \SprykerTest\Shared\CompanyUser\Helper\CompanyUserHelper $companyUserHelper */
        $companyUserHelper = $this->getModule('\\' . CompanyUserHelper::class);

        return $companyUserHelper;
    }
}
