<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeatureTest\Glue\AgenticCommerce\StorefrontApi\Helper;

use ArrayObject;
use Codeception\Module;
use Codeception\Stub;
use Codeception\Test\TestCaseWrapper;
use Codeception\TestInterface;
use Generated\Shared\Transfer\AgenticCommerceClientTransfer;
use Generated\Shared\Transfer\AgenticCommerceConsentTransfer;
use Generated\Shared\Transfer\AgenticCommerceProtectedResourceTransfer;
use Generated\Shared\Transfer\CustomerTransfer;
use Generated\Shared\Transfer\GlueRequestTransfer;
use Generated\Shared\Transfer\GlueRequestValidationTransfer;
use Generated\Shared\Transfer\LocaleTransfer;
use Generated\Shared\Transfer\OauthAccessTokenValidationRequestTransfer;
use Generated\Shared\Transfer\OauthAccessTokenValidationResponseTransfer;
use Generated\Shared\Transfer\OauthRequestTransfer;
use Generated\Shared\Transfer\OauthResponseTransfer;
use Generated\Shared\Transfer\RevokeRefreshTokenRequestTransfer;
use League\OAuth2\Server\CryptTrait;
use PHPUnit\Framework\Assert;
use ReflectionProperty;
use Spryker\Client\Oauth\OauthClientInterface;
use Spryker\Glue\OauthApi\Plugin\AccessTokenValidatorPlugin;
use Spryker\Shared\ErrorHandler\ErrorLogger;
use SprykerFeature\Client\AgenticCommerce\AgenticCommerceClientInterface;
use SprykerFeature\Shared\AgenticCommerce\AgenticCommerceConfig;
use SprykerFeature\Shared\AgenticCommerce\AgenticCommerceConstants;
use SprykerFeature\Zed\AgenticCommerce\Business\AgenticCommerceBusinessFactory;
use SprykerFeature\Zed\AgenticCommerce\Business\AgenticCommerceClient\HostAddressGuardInterface;
use SprykerFeature\Zed\AgenticCommerce\Business\AgenticCommerceFacade;
use SprykerFeature\Zed\AgenticCommerce\Business\AgenticCommerceFacadeInterface;
use SprykerFeatureTest\Client\AgenticCommerce\Helper\AgenticCommerceClientTokenHelper;
use SprykerFeatureTest\Glue\AgenticCommerce\Helper\AgenticCommerceContextHelper;
use SprykerFeatureTest\Shared\AgenticCommerce\Helper\AgenticCommerceHelper;
use SprykerTest\ApiPlatform\Helper\ApiRequestHelperTrait;
use SprykerTest\ApiPlatform\Helper\SwappableOauthClient;
use SprykerTest\ApiPlatform\Test\AbstractApiTestCase;
use SprykerTest\Shared\Customer\Helper\CustomerDataHelperTrait;
use SprykerTest\Shared\Testify\Helper\ConfigHelperTrait;
use SprykerTest\Shared\Testify\Helper\LocatorHelperTrait;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Drives the delegated access flow on the in-process Glue storefront: a consent through the Zed facade, its
 * authorization code redeemed at `POST /oauth/token`, and calls to the protected principal resource. Token issuance and
 * validation are real; the OAuth client service is the real client behind one stable proxy.
 */
class DelegatedAccessFlowHelper extends Module
{
    use ApiRequestHelperTrait;
    use ConfigHelperTrait;
    use CustomerDataHelperTrait;
    use LocatorHelperTrait;

    public const string SCOPE = AgenticCommerceHelper::SCOPE;

    public const string OTHER_SCOPE = 'agentic-commerce:other-read';

    public const string RESOURCE_URI = AgenticCommerceClientTokenHelper::RESOURCE_URI;

    public const string PRINCIPAL_PATH = '/agentic-commerce/principals';

    public const string TOKEN_PATH = '/oauth/token';

    public const string REVOCATION_PATH = '/oauth/revoke';

    /**
     * Long enough and mixed enough to pass the registration policy of the confirmed-customer fixture.
     */
    public const string CUSTOMER_PASSWORD = '$SecureP@ssw0rd123#';

    /**
     * The verifier of the RFC 7636 (Proof Key for Code Exchange by OAuth Public Clients) appendix B example; its S256
     * challenge is `AgenticCommerceHelper::CODE_CHALLENGE`.
     */
    public const string CODE_VERIFIER = 'dBjftJeZ4CVP-mB92K27uhbUJU1p1r_wW1gFWFOEjXk';

    public const string PARAMETER_GRANT_TYPE = 'grant_type';

    public const string PARAMETER_CLIENT_ID = 'client_id';

    public const string PARAMETER_CODE = 'code';

    public const string PARAMETER_CODE_VERIFIER = 'code_verifier';

    public const string PARAMETER_REDIRECT_URI = 'redirect_uri';

    public const string PARAMETER_RESOURCE = 'resource';

    public const string PARAMETER_REFRESH_TOKEN = 'refresh_token';

    public const string PARAMETER_TOKEN = 'token';

    public const string RESPONSE_KEY_ACCESS_TOKEN = 'access_token';

    public const string RESPONSE_KEY_REFRESH_TOKEN = 'refresh_token';

    protected const string REFRESH_TOKEN_ENCRYPTION_KEY = AgenticCommerceContextHelper::REFRESH_TOKEN_ENCRYPTION_KEY;

    protected const string REFRESH_TOKEN_PAYLOAD_KEY_IDENTIFIER = 'refresh_token_id';

    protected const string STOREFRONT_GRANT_TYPE_PASSWORD = 'password';

    protected const string STOREFRONT_GRANT_TYPE_REFRESH_TOKEN = 'refresh_token';

    protected const string ERROR_LOGGER_INSTANCE_PROPERTY = 'instance';

    protected const string HEADER_AUTHORIZATION = 'Authorization';

    protected const string HEADER_ACCEPT = 'Accept';

    protected const string MEDIA_TYPE_JSON = 'application/json';

    protected const string HEADER_CONTENT_TYPE = 'Content-Type';

    /**
     * @uses \Spryker\Glue\OauthApi\OauthApiConfig::HEADER_AUTHORIZATION
     */
    protected const string GLUE_REQUEST_META_AUTHORIZATION = 'authorization';

    protected ?SwappableOauthClient $oauthClient = null;

    protected ?string $latestRefreshToken = null;

    /**
     * @var list<\Throwable>
     */
    protected array $loggedErrors = [];

    protected bool $isCapturingLoggedErrors = false;

    protected ?AbstractApiTestCase $testCase = null;

    protected ?object $replacedErrorLogger = null;

    public function _before(TestInterface $test): void
    {
        parent::_before($test);

        $this->latestRefreshToken = null;
        $this->configureDelegatedAccess();

        $testCase = $test instanceof TestCaseWrapper ? $test->getTestCase() : $test;

        if (!$testCase instanceof AbstractApiTestCase) {
            return;
        }

        $this->testCase = $testCase;
        $this->getOauthClient()->setDelegate($this->getLocator()->oauth()->client());
        $testCase->setService(OauthClientInterface::class, $this->getOauthClient());
    }

    public function _after(TestInterface $test): void
    {
        if ($this->isCapturingLoggedErrors) {
            $this->getErrorLoggerInstanceProperty()->setValue(null, $this->replacedErrorLogger);
            $this->loggedErrors = [];
            $this->replacedErrorLogger = null;
            $this->isCapturingLoggedErrors = false;
        }

        $this->testCase = null;

        parent::_after($test);
    }

    public function captureLoggedErrors(): void
    {
        $errorLoggerInstanceProperty = $this->getErrorLoggerInstanceProperty();
        $this->replacedErrorLogger = $errorLoggerInstanceProperty->getValue();
        $this->loggedErrors = [];
        $this->isCapturingLoggedErrors = true;

        $errorLoggerInstanceProperty->setValue(null, new class ($this->loggedErrors) extends ErrorLogger {
            /**
             * @param list<\Throwable> $loggedErrors
             */
            public function __construct(protected array &$loggedErrors)
            {
            }

            public function log(mixed $exception): void
            {
                $this->loggedErrors[] = $exception;
            }
        });
    }

    /**
     * @return list<\Throwable>
     */
    public function grabLoggedErrors(): array
    {
        return $this->loggedErrors;
    }

    /**
     * @throws \Throwable
     */
    public function makeTokenRequestsFailWith(Throwable $throwable): void
    {
        $oauthClient = $this->getLocator()->oauth()->client();

        /** @var \Spryker\Client\Oauth\OauthClientInterface $failingOauthClient */
        $failingOauthClient = Stub::makeEmpty(OauthClientInterface::class, [
            'processAccessTokenRequest' => static function () use ($throwable): never {
                throw $throwable;
            },
            'validateOauthAccessToken' => static fn (OauthAccessTokenValidationRequestTransfer $oauthAccessTokenValidationRequestTransfer): OauthAccessTokenValidationResponseTransfer => $oauthClient->validateOauthAccessToken($oauthAccessTokenValidationRequestTransfer),
        ]);

        $this->getOauthClient()->setDelegate($failingOauthClient);
    }

    /**
     * @throws \Throwable
     */
    public function makeRevocationRequestsFailWith(Throwable $throwable): void
    {
        if ($this->testCase === null) {
            $this->fail('The revocation can only be made to fail in a test that extends the API test case.');
        }

        /** @var \SprykerFeature\Client\AgenticCommerce\AgenticCommerceClientInterface $failingAgenticCommerceClient */
        $failingAgenticCommerceClient = Stub::makeEmpty(AgenticCommerceClientInterface::class, [
            'revokeAgenticCommerceRefreshToken' => static function () use ($throwable): never {
                throw $throwable;
            },
        ]);

        $this->testCase->setService(AgenticCommerceClientInterface::class, $failingAgenticCommerceClient);
    }

    public function haveCustomerWithPassword(): CustomerTransfer
    {
        return $this->getCustomerDataHelper()->haveConfirmedCustomer([
            CustomerTransfer::PASSWORD => static::CUSTOMER_PASSWORD,
            CustomerTransfer::NEW_PASSWORD => static::CUSTOMER_PASSWORD,
            LocaleTransfer::LOCALE_NAME => AgenticCommerceHelper::LOCALE_NAME,
        ]);
    }

    /**
     * @param list<string> $scopes
     * @param list<\Generated\Shared\Transfer\AgenticCommerceConsentConstraintTransfer> $constraintTransfers
     *
     * @return array{consent: \Generated\Shared\Transfer\AgenticCommerceConsentTransfer, authorizationCode: string, customer: \Generated\Shared\Transfer\CustomerTransfer}
     */
    public function haveAuthorizationCode(
        string $principalType,
        array $scopes = [self::SCOPE],
        ?string $storeName = null,
        ?string $resourceUri = null,
        array $constraintTransfers = [],
    ): array {
        $agenticCommerceHelper = $this->getAgenticCommerceHelper();
        $agenticCommerceClientTransfer = $agenticCommerceHelper->haveAgenticCommerceClient([
            AgenticCommerceClientTransfer::SCOPE_CEILING => $scopes,
        ]);
        $customerTransfer = $this->haveCustomerWithPassword();
        $principalReference = $principalType === AgenticCommerceConfig::PRINCIPAL_TYPE_COMPANY_USER
            ? $this->getAgenticCommerceContextHelper()->haveCompanyUserWithBusinessUnit($customerTransfer)->getUuidOrFail()
            : $customerTransfer->getCustomerReferenceOrFail();

        $agenticCommerceConsentTransfer = $this->createConsent(
            $agenticCommerceClientTransfer,
            $customerTransfer,
            $scopes,
            $principalType,
            $principalReference,
            $storeName,
            $resourceUri,
            $constraintTransfers,
        );

        return [
            'consent' => $agenticCommerceConsentTransfer,
            'authorizationCode' => $agenticCommerceConsentTransfer->getAuthorizationCodeOrFail(),
            'customer' => $customerTransfer,
        ];
    }

    /**
     * @param array<string, string|null> $parameterOverrides Parameter name to value; `null` leaves the parameter out.
     * @param array<string, string> $headers
     */
    public function redeemAuthorizationCode(
        AgenticCommerceConsentTransfer $agenticCommerceConsentTransfer,
        string $authorizationCode,
        array $parameterOverrides = [],
        array $headers = [],
    ): Response {
        $formParameters = array_merge([
            static::PARAMETER_GRANT_TYPE => AgenticCommerceConfig::GRANT_TYPE_AUTHORIZATION_CODE,
            static::PARAMETER_CLIENT_ID => $agenticCommerceConsentTransfer->getClientIdentifierOrFail(),
            static::PARAMETER_CODE => $authorizationCode,
            static::PARAMETER_CODE_VERIFIER => static::CODE_VERIFIER,
            static::PARAMETER_REDIRECT_URI => AgenticCommerceHelper::REDIRECT_URI,
            static::PARAMETER_RESOURCE => static::RESOURCE_URI,
        ], $parameterOverrides);

        return $this->postTokenRequest(array_filter($formParameters, static fn (?string $value): bool => $value !== null), $headers);
    }

    /**
     * Runs the flow for the principal resource, or for the declared resource `$resourceUri` names.
     *
     * @param list<string> $scopes
     * @param list<\Generated\Shared\Transfer\AgenticCommerceConsentConstraintTransfer> $constraintTransfers
     *
     * @return array{consent: \Generated\Shared\Transfer\AgenticCommerceConsentTransfer, accessToken: string, refreshToken: string, customer: \Generated\Shared\Transfer\CustomerTransfer}
     */
    public function runAuthorizationFlow(
        string $principalType,
        array $scopes = [self::SCOPE],
        ?string $storeName = null,
        ?string $resourceUri = null,
        array $constraintTransfers = [],
    ): array {
        [
            'consent' => $agenticCommerceConsentTransfer,
            'authorizationCode' => $authorizationCode,
            'customer' => $customerTransfer,
        ] = $this->haveAuthorizationCode($principalType, $scopes, $storeName, $resourceUri, $constraintTransfers);
        $tokenResponse = $this->decodeSuccessfulTokenResponse($this->redeemAuthorizationCode(
            $agenticCommerceConsentTransfer,
            $authorizationCode,
            $resourceUri === null ? [] : [static::PARAMETER_RESOURCE => $resourceUri],
        ));

        return [
            'consent' => $agenticCommerceConsentTransfer,
            'accessToken' => $tokenResponse[static::RESPONSE_KEY_ACCESS_TOKEN],
            'refreshToken' => $tokenResponse[static::RESPONSE_KEY_REFRESH_TOKEN],
            'customer' => $customerTransfer,
        ];
    }

    /**
     * @param list<string> $scopeCeiling
     *
     * @return array{consent: \Generated\Shared\Transfer\AgenticCommerceConsentTransfer, accessToken: string, refreshToken: string, customer: \Generated\Shared\Transfer\CustomerTransfer}
     */
    public function runAuthorizationFlowForClient(string $clientIdentifier, string $redirectUri, array $scopeCeiling = [self::SCOPE]): array
    {
        $agenticCommerceHelper = $this->getAgenticCommerceHelper();
        $agenticCommerceAuthorizationRequestTransfer = $agenticCommerceHelper->createValidAuthorizationRequestForClientIdentifier($clientIdentifier, $redirectUri)
            ->setResource(static::RESOURCE_URI);
        $this->declarePrincipalResource();

        $agenticCommerceAuthorizationResponseTransfer = $this->createAgenticCommerceFacadeWithAllHostsAllowed()
            ->validateAgenticCommerceAuthorizationRequest($agenticCommerceAuthorizationRequestTransfer);
        $agenticCommerceClientCollectionResponseTransfer = $this->getLocator()
            ->agenticCommerce()
            ->facade()
            ->updateAgenticCommerceClientScopeCeiling($clientIdentifier, $scopeCeiling);

        if ($agenticCommerceClientCollectionResponseTransfer->getErrors()->count() > 0) {
            $this->fail(sprintf(
                'The scope ceiling could not be set: %s (authorization request validation: %s %s)',
                $agenticCommerceClientCollectionResponseTransfer->getErrors()->offsetGet(0)->getMessage(),
                (string)$agenticCommerceAuthorizationResponseTransfer->getErrorCode(),
                (string)$agenticCommerceAuthorizationResponseTransfer->getFailureReason(),
            ));
        }

        $customerTransfer = $this->haveCustomerWithPassword();
        $agenticCommerceConsentTransfer = $this->createConsent(
            $agenticCommerceHelper->findClient($clientIdentifier),
            $customerTransfer,
            $scopeCeiling,
            AgenticCommerceConfig::PRINCIPAL_TYPE_CUSTOMER,
            $customerTransfer->getCustomerReferenceOrFail(),
        );
        $tokenResponse = $this->decodeSuccessfulTokenResponse($this->redeemAuthorizationCode(
            $agenticCommerceConsentTransfer,
            $agenticCommerceConsentTransfer->getAuthorizationCodeOrFail(),
            [static::PARAMETER_REDIRECT_URI => $redirectUri],
        ));

        return [
            'consent' => $agenticCommerceConsentTransfer,
            'accessToken' => $tokenResponse[static::RESPONSE_KEY_ACCESS_TOKEN],
            'refreshToken' => $tokenResponse[static::RESPONSE_KEY_REFRESH_TOKEN],
            'customer' => $customerTransfer,
        ];
    }

    /**
     * @param array<string, mixed>|string $body
     * @param array<string, string> $headers
     */
    public function sendJsonPost(string $path, array|string $body, array $headers = []): Response
    {
        return $this->handleApiRequest(
            'POST',
            $path,
            is_string($body) ? $body : json_encode($body, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES),
            $headers + [static::HEADER_CONTENT_TYPE => static::MEDIA_TYPE_JSON, static::HEADER_ACCEPT => static::MEDIA_TYPE_JSON],
        );
    }

    /**
     * @param array<string, string> $additionalParameters
     */
    public function requestRefreshGrant(string $refreshToken, string $clientIdentifier, array $additionalParameters = []): Response
    {
        $response = $this->postTokenRequest([
            static::PARAMETER_GRANT_TYPE => AgenticCommerceConfig::GRANT_TYPE_REFRESH_TOKEN,
            static::PARAMETER_CLIENT_ID => $clientIdentifier,
            static::PARAMETER_REFRESH_TOKEN => $refreshToken,
            ...$additionalParameters,
        ]);

        if ($response->getStatusCode() === Response::HTTP_OK) {
            $this->latestRefreshToken = $this->decodeJson($response)[static::RESPONSE_KEY_REFRESH_TOKEN] ?? null;
        }

        return $response;
    }

    public function refreshAccessToken(string $refreshToken, string $clientIdentifier): string
    {
        return $this->decodeSuccessfulTokenResponse($this->requestRefreshGrant($refreshToken, $clientIdentifier))[static::RESPONSE_KEY_ACCESS_TOKEN];
    }

    public function revokeRefreshToken(string $refreshToken, string $clientIdentifier): Response
    {
        return $this->handleApiFormRequest('POST', static::REVOCATION_PATH, [
            static::PARAMETER_TOKEN => $refreshToken,
            static::PARAMETER_CLIENT_ID => $clientIdentifier,
        ], [static::HEADER_ACCEPT => static::MEDIA_TYPE_JSON]);
    }

    public function grabLatestRefreshToken(): string
    {
        if ($this->latestRefreshToken === null) {
            $this->fail('No refresh token has been issued in this test yet.');
        }

        return $this->latestRefreshToken;
    }

    /**
     * @param array<string, string> $headers
     */
    public function sendGetWithBearer(string $path, string $accessToken, array $headers = []): Response
    {
        return $this->handleApiRequest('GET', $path, null, [static::HEADER_AUTHORIZATION => 'Bearer ' . $accessToken] + $headers);
    }

    public function getStorefrontAccessToken(CustomerTransfer $customerTransfer): string
    {
        return $this->issueStorefrontTokens($customerTransfer)->getAccessTokenOrFail();
    }

    public function getStorefrontRefreshToken(CustomerTransfer $customerTransfer): string
    {
        return $this->issueStorefrontTokens($customerTransfer)->getRefreshTokenOrFail();
    }

    public function requestStorefrontRefreshGrant(string $refreshToken): OauthResponseTransfer
    {
        return $this->getLocator()->oauth()->facade()->processAccessTokenRequest(
            (new OauthRequestTransfer())
                ->setGrantType(static::STOREFRONT_GRANT_TYPE_REFRESH_TOKEN)
                ->setRefreshToken($refreshToken),
        );
    }

    public function revokeAllStorefrontRefreshTokensOf(string $customerReference): void
    {
        $this->getLocator()->oauth()->facade()->revokeAllRefreshTokens(
            (new RevokeRefreshTokenRequestTransfer())->setCustomerReference($customerReference),
        );
    }

    public function validateLikeTheGlueStorefrontRequestFlow(string $path, string $accessToken): GlueRequestValidationTransfer
    {
        return (new AccessTokenValidatorPlugin())->validate(
            (new GlueRequestTransfer())
                ->setPath($path)
                ->setMeta([static::GLUE_REQUEST_META_AUTHORIZATION => ['Bearer ' . $accessToken]]),
        );
    }

    public function decryptRefreshTokenIdentifier(string $refreshToken): string
    {
        $refreshTokenDecrypter = new class (static::REFRESH_TOKEN_ENCRYPTION_KEY) {
            use CryptTrait;

            public function __construct(string $encryptionKey)
            {
                $this->setEncryptionKey($encryptionKey);
            }

            public function decryptPayload(string $encryptedPayload): string
            {
                return $this->decrypt($encryptedPayload);
            }
        };

        $refreshTokenPayload = json_decode($refreshTokenDecrypter->decryptPayload($refreshToken), true, flags: JSON_THROW_ON_ERROR);

        return (string)$refreshTokenPayload[static::REFRESH_TOKEN_PAYLOAD_KEY_IDENTIFIER];
    }

    public function findConsentStatus(string $consentUuid): string
    {
        return $this->getAgenticCommerceHelper()->findConsentByUuid($consentUuid)->getStatusOrFail();
    }

    /**
     * @return array<string, mixed>
     */
    public function decodeJson(Response $response): array
    {
        return json_decode((string)$response->getContent(), true, flags: JSON_THROW_ON_ERROR);
    }

    protected function issueStorefrontTokens(CustomerTransfer $customerTransfer): OauthResponseTransfer
    {
        $oauthResponseTransfer = $this->getLocator()->oauth()->facade()->processAccessTokenRequest(
            (new OauthRequestTransfer())
                ->setGrantType(static::STOREFRONT_GRANT_TYPE_PASSWORD)
                ->setUsername($customerTransfer->getEmailOrFail())
                ->setPassword(static::CUSTOMER_PASSWORD),
        );

        if (!$oauthResponseTransfer->getIsValid()) {
            $this->fail(sprintf('No storefront access token was issued: %s', (string)$oauthResponseTransfer->getError()?->getMessage()));
        }

        return $oauthResponseTransfer;
    }

    /**
     * @param list<string> $scopes
     * @param list<\Generated\Shared\Transfer\AgenticCommerceConsentConstraintTransfer> $constraintTransfers
     */
    protected function createConsent(
        AgenticCommerceClientTransfer $agenticCommerceClientTransfer,
        CustomerTransfer $customerTransfer,
        array $scopes,
        string $principalType,
        string $principalReference,
        ?string $storeName = null,
        ?string $resourceUri = null,
        array $constraintTransfers = [],
    ): AgenticCommerceConsentTransfer {
        $agenticCommerceHelper = $this->getAgenticCommerceHelper();
        $agenticCommerceConsentCollectionRequestTransfer = $agenticCommerceHelper->createConsentCollectionRequest(
            $agenticCommerceClientTransfer,
            $customerTransfer,
            $scopes,
            $principalType,
            $principalReference,
        );
        $agenticCommerceConsentCollectionRequestTransfer->getAuthorizationRequestOrFail()->setResource($resourceUri ?? static::RESOURCE_URI);

        if ($resourceUri === null) {
            $this->declarePrincipalResource();
        } else {
            $agenticCommerceHelper->declareProtectedResources($this->getDeclaredProtectedResources());
        }

        if ($storeName !== null) {
            $agenticCommerceConsentCollectionRequestTransfer->getAgenticCommerceConsents()->offsetGet(0)->setStoreName($storeName);
        }

        $agenticCommerceConsentCollectionRequestTransfer->getAgenticCommerceConsents()->offsetGet(0)->setConstraints(new ArrayObject($constraintTransfers));

        $agenticCommerceConsentCollectionResponseTransfer = $this->getLocator()
            ->agenticCommerce()
            ->facade()
            ->createAgenticCommerceConsentCollection($agenticCommerceConsentCollectionRequestTransfer);

        if ($agenticCommerceConsentCollectionResponseTransfer->getErrors()->count() > 0) {
            $this->fail(sprintf('The consent could not be created: %s', $agenticCommerceConsentCollectionResponseTransfer->getErrors()->offsetGet(0)->getMessage()));
        }

        return $agenticCommerceConsentCollectionResponseTransfer->getAgenticCommerceConsents()->offsetGet(0);
    }

    protected function declarePrincipalResource(): void
    {
        $this->getAgenticCommerceHelper()->declareProtectedResources([[
            'name' => AgenticCommerceHelper::PRINCIPAL_RESOURCE_NAME,
            'pathPrefix' => (string)parse_url(static::RESOURCE_URI, PHP_URL_PATH),
            'resourceUri' => static::RESOURCE_URI,
            'scopes' => [static::SCOPE],
        ]]);
    }

    protected function createAgenticCommerceFacadeWithAllHostsAllowed(): AgenticCommerceFacadeInterface
    {
        $agenticCommerceFacade = new AgenticCommerceFacade();
        $agenticCommerceFacade->setFactory(new class ($this->getAgenticCommerceHelper()->createAllHostsAllowedAddressGuard()) extends AgenticCommerceBusinessFactory {
            public function __construct(protected HostAddressGuardInterface $hostAddressGuard)
            {
            }

            public function createHostAddressGuard(): HostAddressGuardInterface
            {
                return $this->hostAddressGuard;
            }
        });

        return $agenticCommerceFacade;
    }

    /**
     * @return list<array<string, mixed>>
     */
    protected function getDeclaredProtectedResources(): array
    {
        return array_map(
            static fn (AgenticCommerceProtectedResourceTransfer $agenticCommerceProtectedResourceTransfer): array => $agenticCommerceProtectedResourceTransfer->toArray(true, true),
            $this->getLocator()->agenticCommerce()->service()->getProtectedResources(),
        );
    }

    protected function getErrorLoggerInstanceProperty(): ReflectionProperty
    {
        return new ReflectionProperty(ErrorLogger::class, static::ERROR_LOGGER_INSTANCE_PROPERTY);
    }

    protected function configureDelegatedAccess(): void
    {
        $this->getAgenticCommerceContextHelper()->configureDelegatedAccessIssuance();
        $this->getConfigHelper()->setConfig(AgenticCommerceConstants::SUPPORTED_SCOPES, [static::SCOPE]);
    }

    /**
     * @param array<string, string> $formParameters
     * @param array<string, string> $headers
     */
    protected function postTokenRequest(array $formParameters, array $headers = []): Response
    {
        return $this->handleApiFormRequest('POST', static::TOKEN_PATH, $formParameters, [static::HEADER_ACCEPT => static::MEDIA_TYPE_JSON, ...$headers]);
    }

    /**
     * @return array<string, mixed>
     */
    protected function decodeSuccessfulTokenResponse(Response $response): array
    {
        Assert::assertSame(Response::HTTP_OK, $response->getStatusCode(), (string)$response->getContent());

        $tokenResponse = $this->decodeJson($response);
        $this->latestRefreshToken = $tokenResponse[static::RESPONSE_KEY_REFRESH_TOKEN];

        return $tokenResponse;
    }

    protected function getOauthClient(): SwappableOauthClient
    {
        if ($this->oauthClient === null) {
            $this->oauthClient = new SwappableOauthClient($this->getLocator()->oauth()->client());
        }

        return $this->oauthClient;
    }

    protected function getAgenticCommerceHelper(): AgenticCommerceHelper
    {
        /** @var \SprykerFeatureTest\Shared\AgenticCommerce\Helper\AgenticCommerceHelper $agenticCommerceHelper */
        $agenticCommerceHelper = $this->getModule('\\' . AgenticCommerceHelper::class);

        return $agenticCommerceHelper;
    }

    protected function getAgenticCommerceContextHelper(): AgenticCommerceContextHelper
    {
        /** @var \SprykerFeatureTest\Glue\AgenticCommerce\Helper\AgenticCommerceContextHelper $agenticCommerceContextHelper */
        $agenticCommerceContextHelper = $this->getModule('\\' . AgenticCommerceContextHelper::class);

        return $agenticCommerceContextHelper;
    }
}
