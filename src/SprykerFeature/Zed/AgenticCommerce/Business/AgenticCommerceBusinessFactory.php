<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeature\Zed\AgenticCommerce\Business;

use GuzzleHttp\ClientInterface;
use Lcobucci\Clock\Clock;
use Lcobucci\Clock\SystemClock;
use League\OAuth2\Server\CodeChallengeVerifiers\CodeChallengeVerifierInterface;
use League\OAuth2\Server\CodeChallengeVerifiers\S256Verifier;
use League\OAuth2\Server\CryptKey;
use League\OAuth2\Server\ResponseTypes\ResponseTypeInterface;
use Spryker\Service\UtilEncoding\UtilEncodingServiceInterface;
use Spryker\Shared\Log\LoggerTrait;
use Spryker\Zed\Category\Business\CategoryFacadeInterface;
use Spryker\Zed\CompanyRole\Business\CompanyRoleFacadeInterface;
use Spryker\Zed\CompanyUser\Business\CompanyUserFacadeInterface;
use Spryker\Zed\Customer\Business\CustomerFacadeInterface;
use Spryker\Zed\Kernel\Business\AbstractBusinessFactory;
use Spryker\Zed\Merchant\Business\MerchantFacadeInterface;
use Spryker\Zed\Money\Business\MoneyFacadeInterface;
use Spryker\Zed\Oauth\Business\Model\League\Grant\GrantTypeInterface;
use Spryker\Zed\Oauth\Business\OauthFacadeInterface;
use Spryker\Zed\OauthCodeFlow\Business\OauthCodeFlowFacadeInterface;
use Spryker\Zed\OauthCompanyUser\Business\OauthCompanyUserFacadeInterface;
use Spryker\Zed\Permission\Business\PermissionFacadeInterface;
use Spryker\Zed\ProductCategory\Business\ProductCategoryFacadeInterface;
use Spryker\Zed\Quote\Business\QuoteFacadeInterface;
use Spryker\Zed\QuoteApproval\Business\QuoteApprovalFacadeInterface;
use Spryker\Zed\Store\Business\StoreFacadeInterface;
use SprykerFeature\Client\AgenticCommerce\AgenticCommerceClientInterface;
use SprykerFeature\Service\AgenticCommerce\AgenticCommerceServiceInterface;
use SprykerFeature\Zed\AgenticCommerce\AgenticCommerceDependencyProvider;
use SprykerFeature\Zed\AgenticCommerce\Business\AgenticCommerceClient\AgenticCommerceClientCreator;
use SprykerFeature\Zed\AgenticCommerce\Business\AgenticCommerceClient\AgenticCommerceClientCreatorInterface;
use SprykerFeature\Zed\AgenticCommerce\Business\AgenticCommerceClient\AgenticCommerceClientStatusUpdater;
use SprykerFeature\Zed\AgenticCommerce\Business\AgenticCommerceClient\AgenticCommerceClientStatusUpdaterInterface;
use SprykerFeature\Zed\AgenticCommerce\Business\AgenticCommerceClient\BlockedClientMatcher;
use SprykerFeature\Zed\AgenticCommerce\Business\AgenticCommerceClient\BlockedClientMatcherInterface;
use SprykerFeature\Zed\AgenticCommerce\Business\AgenticCommerceClient\ClientMetadataDocumentClientWriter;
use SprykerFeature\Zed\AgenticCommerce\Business\AgenticCommerceClient\ClientMetadataDocumentClientWriterInterface;
use SprykerFeature\Zed\AgenticCommerce\Business\AgenticCommerceClient\ClientMetadataDocumentFailureCache;
use SprykerFeature\Zed\AgenticCommerce\Business\AgenticCommerceClient\ClientMetadataDocumentFailureCacheInterface;
use SprykerFeature\Zed\AgenticCommerce\Business\AgenticCommerceClient\ClientMetadataDocumentFetcher;
use SprykerFeature\Zed\AgenticCommerce\Business\AgenticCommerceClient\ClientMetadataDocumentFetcherInterface;
use SprykerFeature\Zed\AgenticCommerce\Business\AgenticCommerceClient\ClientMetadataDocumentRefusalChecker;
use SprykerFeature\Zed\AgenticCommerce\Business\AgenticCommerceClient\ClientMetadataDocumentRefusalCheckerInterface;
use SprykerFeature\Zed\AgenticCommerce\Business\AgenticCommerceClient\ClientMetadataMapper;
use SprykerFeature\Zed\AgenticCommerce\Business\AgenticCommerceClient\ClientMetadataMapperInterface;
use SprykerFeature\Zed\AgenticCommerce\Business\AgenticCommerceClient\ClientMetadataValidator;
use SprykerFeature\Zed\AgenticCommerce\Business\AgenticCommerceClient\ClientMetadataValidatorInterface;
use SprykerFeature\Zed\AgenticCommerce\Business\AgenticCommerceClient\ClientResolver;
use SprykerFeature\Zed\AgenticCommerce\Business\AgenticCommerceClient\ClientResolverInterface;
use SprykerFeature\Zed\AgenticCommerce\Business\AgenticCommerceClient\ClientScopeCeilingResolver;
use SprykerFeature\Zed\AgenticCommerce\Business\AgenticCommerceClient\ClientScopeCeilingResolverInterface;
use SprykerFeature\Zed\AgenticCommerce\Business\AgenticCommerceClient\ClientScopeCeilingUpdater;
use SprykerFeature\Zed\AgenticCommerce\Business\AgenticCommerceClient\ClientScopeCeilingUpdaterInterface;
use SprykerFeature\Zed\AgenticCommerce\Business\AgenticCommerceClient\DynamicClientRegistrar;
use SprykerFeature\Zed\AgenticCommerce\Business\AgenticCommerceClient\DynamicClientRegistrarInterface;
use SprykerFeature\Zed\AgenticCommerce\Business\AgenticCommerceClient\HostAddressGuard;
use SprykerFeature\Zed\AgenticCommerce\Business\AgenticCommerceClient\HostAddressGuardInterface;
use SprykerFeature\Zed\AgenticCommerce\Business\AgenticCommerceClient\RedirectUriValidator;
use SprykerFeature\Zed\AgenticCommerce\Business\AgenticCommerceClient\RedirectUriValidatorInterface;
use SprykerFeature\Zed\AgenticCommerce\Business\AgenticCommerceClient\SelfRegisteredClientWriter;
use SprykerFeature\Zed\AgenticCommerce\Business\AgenticCommerceClient\SelfRegisteredClientWriterInterface;
use SprykerFeature\Zed\AgenticCommerce\Business\Authorization\AuthorizationDetailsBuilder;
use SprykerFeature\Zed\AgenticCommerce\Business\Authorization\AuthorizationDetailsBuilderInterface;
use SprykerFeature\Zed\AgenticCommerce\Business\Authorization\AuthorizationDetailsParser;
use SprykerFeature\Zed\AgenticCommerce\Business\Authorization\AuthorizationDetailsParserInterface;
use SprykerFeature\Zed\AgenticCommerce\Business\Authorization\AuthorizationDetailsTypeReader;
use SprykerFeature\Zed\AgenticCommerce\Business\Authorization\AuthorizationDetailsTypeReaderInterface;
use SprykerFeature\Zed\AgenticCommerce\Business\Authorization\AuthorizationRequestValidator;
use SprykerFeature\Zed\AgenticCommerce\Business\Authorization\AuthorizationRequestValidatorInterface;
use SprykerFeature\Zed\AgenticCommerce\Business\Authorization\RedirectUriMatcher;
use SprykerFeature\Zed\AgenticCommerce\Business\Authorization\RedirectUriMatcherInterface;
use SprykerFeature\Zed\AgenticCommerce\Business\Authorization\RequestedScopeNarrower;
use SprykerFeature\Zed\AgenticCommerce\Business\Authorization\RequestedScopeNarrowerInterface;
use SprykerFeature\Zed\AgenticCommerce\Business\CartHandoff\CartHandoffCreator;
use SprykerFeature\Zed\AgenticCommerce\Business\CartHandoff\CartHandoffCreatorInterface;
use SprykerFeature\Zed\AgenticCommerce\Business\CartHandoff\CartHandoffQuoteReader;
use SprykerFeature\Zed\AgenticCommerce\Business\CartHandoff\CartHandoffQuoteReaderInterface;
use SprykerFeature\Zed\AgenticCommerce\Business\CartHandoff\CartHandoffRedeemer;
use SprykerFeature\Zed\AgenticCommerce\Business\CartHandoff\CartHandoffRedeemerInterface;
use SprykerFeature\Zed\AgenticCommerce\Business\CartHandoff\CartHandoffTokenHasher;
use SprykerFeature\Zed\AgenticCommerce\Business\CartHandoff\CartHandoffTokenHasherInterface;
use SprykerFeature\Zed\AgenticCommerce\Business\Checkout\Attribution\OrderAttributionReader;
use SprykerFeature\Zed\AgenticCommerce\Business\Checkout\Attribution\OrderAttributionReaderInterface;
use SprykerFeature\Zed\AgenticCommerce\Business\Checkout\Attribution\OrderAttributionWriter;
use SprykerFeature\Zed\AgenticCommerce\Business\Checkout\Attribution\OrderAttributionWriterInterface;
use SprykerFeature\Zed\AgenticCommerce\Business\Checkout\Budget\OrderBudgetLockedChecker;
use SprykerFeature\Zed\AgenticCommerce\Business\Checkout\Budget\OrderBudgetLockedCheckerInterface;
use SprykerFeature\Zed\AgenticCommerce\Business\Checkout\Budget\OrderBudgetPeriodResolver;
use SprykerFeature\Zed\AgenticCommerce\Business\Checkout\Budget\OrderBudgetPeriodResolverInterface;
use SprykerFeature\Zed\AgenticCommerce\Business\Checkout\Budget\OrderBudgetSaveOrderGuard;
use SprykerFeature\Zed\AgenticCommerce\Business\Checkout\Budget\OrderBudgetSaveOrderGuardInterface;
use SprykerFeature\Zed\AgenticCommerce\Business\Checkout\Checker\CategoryAllowlistChecker;
use SprykerFeature\Zed\AgenticCommerce\Business\Checkout\Checker\CheckoutConditionChecker;
use SprykerFeature\Zed\AgenticCommerce\Business\Checkout\Checker\CheckoutConditionCheckerInterface;
use SprykerFeature\Zed\AgenticCommerce\Business\Checkout\Checker\ConsentOwnerOrderPlacementRule;
use SprykerFeature\Zed\AgenticCommerce\Business\Checkout\Checker\CustomerOrderGrandTotalLimitOrderPlacementRule;
use SprykerFeature\Zed\AgenticCommerce\Business\Checkout\Checker\MerchantAllowlistChecker;
use SprykerFeature\Zed\AgenticCommerce\Business\Checkout\Checker\OrderBudgetChecker;
use SprykerFeature\Zed\AgenticCommerce\Business\Checkout\Checker\OrderConstraintCheckerInterface;
use SprykerFeature\Zed\AgenticCommerce\Business\Checkout\Checker\OrderConstraintCheckerPluginExecutor;
use SprykerFeature\Zed\AgenticCommerce\Business\Checkout\Checker\OrderGrandTotalLimitChecker;
use SprykerFeature\Zed\AgenticCommerce\Business\Checkout\Checker\OrderPlacementChecker;
use SprykerFeature\Zed\AgenticCommerce\Business\Checkout\Checker\OrderPlacementCheckerInterface;
use SprykerFeature\Zed\AgenticCommerce\Business\Checkout\Checker\OrderPlacementCheckerPluginExecutor;
use SprykerFeature\Zed\AgenticCommerce\Business\Checkout\Checker\OrderPlacementRuleInterface;
use SprykerFeature\Zed\AgenticCommerce\Business\Checkout\Checker\OrderPlaceScopeOrderPlacementRule;
use SprykerFeature\Zed\AgenticCommerce\Business\Checkout\Checker\QuoteApprovalOrderPlacementChecker;
use SprykerFeature\Zed\AgenticCommerce\Business\Checkout\Constraint\CategoryAllowlistConstraint;
use SprykerFeature\Zed\AgenticCommerce\Business\Checkout\Constraint\ConsentConstraintInterface;
use SprykerFeature\Zed\AgenticCommerce\Business\Checkout\Constraint\MerchantAllowlistConstraint;
use SprykerFeature\Zed\AgenticCommerce\Business\Checkout\Constraint\OrderBudgetConstraint;
use SprykerFeature\Zed\AgenticCommerce\Business\Checkout\Constraint\OrderGrandTotalLimitConstraint;
use SprykerFeature\Zed\AgenticCommerce\Business\Checkout\Limit\CompanyUserOrderGrandTotalLimitReader;
use SprykerFeature\Zed\AgenticCommerce\Business\Checkout\Limit\OrderGrandTotalLimitReaderInterface;
use SprykerFeature\Zed\AgenticCommerce\Business\Company\CompanyAdminChecker;
use SprykerFeature\Zed\AgenticCommerce\Business\Company\CompanyAdminCheckerInterface;
use SprykerFeature\Zed\AgenticCommerce\Business\Company\CompanyAdminConsentRevoker;
use SprykerFeature\Zed\AgenticCommerce\Business\Company\CompanyAdminConsentRevokerInterface;
use SprykerFeature\Zed\AgenticCommerce\Business\Company\CompanyConsentReader;
use SprykerFeature\Zed\AgenticCommerce\Business\Company\CompanyConsentReaderInterface;
use SprykerFeature\Zed\AgenticCommerce\Business\Consent\ConsentAuthorizationCodeIssuer;
use SprykerFeature\Zed\AgenticCommerce\Business\Consent\ConsentAuthorizationCodeIssuerInterface;
use SprykerFeature\Zed\AgenticCommerce\Business\Consent\ConsentCacheInvalidator;
use SprykerFeature\Zed\AgenticCommerce\Business\Consent\ConsentCacheInvalidatorInterface;
use SprykerFeature\Zed\AgenticCommerce\Business\Consent\ConsentConstraintExpander;
use SprykerFeature\Zed\AgenticCommerce\Business\Consent\ConsentConstraintExpanderInterface;
use SprykerFeature\Zed\AgenticCommerce\Business\Consent\ConsentConstraintReader;
use SprykerFeature\Zed\AgenticCommerce\Business\Consent\ConsentConstraintReaderInterface;
use SprykerFeature\Zed\AgenticCommerce\Business\Consent\ConsentConstraintValidator;
use SprykerFeature\Zed\AgenticCommerce\Business\Consent\ConsentConstraintValidatorInterface;
use SprykerFeature\Zed\AgenticCommerce\Business\Consent\ConsentConstraintWriter;
use SprykerFeature\Zed\AgenticCommerce\Business\Consent\ConsentConstraintWriterInterface;
use SprykerFeature\Zed\AgenticCommerce\Business\Consent\ConsentCreator;
use SprykerFeature\Zed\AgenticCommerce\Business\Consent\ConsentCreatorInterface;
use SprykerFeature\Zed\AgenticCommerce\Business\Consent\ConsentEventReader;
use SprykerFeature\Zed\AgenticCommerce\Business\Consent\ConsentEventReaderInterface;
use SprykerFeature\Zed\AgenticCommerce\Business\Consent\ConsentEventWriter;
use SprykerFeature\Zed\AgenticCommerce\Business\Consent\ConsentEventWriterInterface;
use SprykerFeature\Zed\AgenticCommerce\Business\Consent\ConsentReader;
use SprykerFeature\Zed\AgenticCommerce\Business\Consent\ConsentReaderInterface;
use SprykerFeature\Zed\AgenticCommerce\Business\Consent\ConsentResolver;
use SprykerFeature\Zed\AgenticCommerce\Business\Consent\ConsentResolverInterface;
use SprykerFeature\Zed\AgenticCommerce\Business\Consent\ConsentRevoker;
use SprykerFeature\Zed\AgenticCommerce\Business\Consent\ConsentRevokerInterface;
use SprykerFeature\Zed\AgenticCommerce\Business\Consent\ConsentUsageValidator;
use SprykerFeature\Zed\AgenticCommerce\Business\Consent\ConsentUsageValidatorInterface;
use SprykerFeature\Zed\AgenticCommerce\Business\Consent\PrincipalResolver;
use SprykerFeature\Zed\AgenticCommerce\Business\Consent\PrincipalResolverInterface;
use SprykerFeature\Zed\AgenticCommerce\Business\Consent\ScopeNarrower;
use SprykerFeature\Zed\AgenticCommerce\Business\Consent\ScopeNarrowerInterface;
use SprykerFeature\Zed\AgenticCommerce\Business\Housekeeping\ConsentEventClientDataClearer;
use SprykerFeature\Zed\AgenticCommerce\Business\Housekeeping\ConsentEventPruner;
use SprykerFeature\Zed\AgenticCommerce\Business\Housekeeping\ConsentExpirer;
use SprykerFeature\Zed\AgenticCommerce\Business\Housekeeping\HousekeepingBatchWalker;
use SprykerFeature\Zed\AgenticCommerce\Business\Housekeeping\HousekeepingBatchWalkerInterface;
use SprykerFeature\Zed\AgenticCommerce\Business\Housekeeping\HousekeepingCleanerInterface;
use SprykerFeature\Zed\AgenticCommerce\Business\Housekeeping\HousekeepingRunner;
use SprykerFeature\Zed\AgenticCommerce\Business\Housekeeping\HousekeepingRunnerInterface;
use SprykerFeature\Zed\AgenticCommerce\Business\Housekeeping\InactiveConsentPruner;
use SprykerFeature\Zed\AgenticCommerce\Business\Housekeeping\RetainedConsentEventFilter;
use SprykerFeature\Zed\AgenticCommerce\Business\Housekeeping\RetainedConsentEventFilterInterface;
use SprykerFeature\Zed\AgenticCommerce\Business\Housekeeping\UnusedClientDeleter;
use SprykerFeature\Zed\AgenticCommerce\Business\Key\StorefrontKeySeparationValidator;
use SprykerFeature\Zed\AgenticCommerce\Business\Key\StorefrontKeySeparationValidatorInterface;
use SprykerFeature\Zed\AgenticCommerce\Business\Principal\CompanyUser\CompanyUserPrincipalResolver;
use SprykerFeature\Zed\AgenticCommerce\Business\Principal\Customer\CustomerPrincipalResolver;
use SprykerFeature\Zed\AgenticCommerce\Business\Principal\PrincipalCustomerMapper;
use SprykerFeature\Zed\AgenticCommerce\Business\Principal\PrincipalCustomerMapperInterface;
use SprykerFeature\Zed\AgenticCommerce\Business\Principal\PrincipalCustomerReader;
use SprykerFeature\Zed\AgenticCommerce\Business\Principal\PrincipalCustomerReaderInterface;
use SprykerFeature\Zed\AgenticCommerce\Business\Principal\PrincipalTypeResolverInterface;
use SprykerFeature\Zed\AgenticCommerce\Business\Request\RequestConsentContext;
use SprykerFeature\Zed\AgenticCommerce\Business\Request\RequestConsentContextInterface;
use SprykerFeature\Zed\AgenticCommerce\Business\Scope\SupportedScopeReader;
use SprykerFeature\Zed\AgenticCommerce\Business\Scope\SupportedScopeReaderInterface;
use SprykerFeature\Zed\AgenticCommerce\Business\ScopeFilter\CompanyRolePermission\CompanyRolePermissionScopeFilter;
use SprykerFeature\Zed\AgenticCommerce\Business\ScopeFilter\CompanyRolePermission\CompanyRolePermissionScopeFilterInterface;
use SprykerFeature\Zed\AgenticCommerce\Business\Token\AgenticCommerceAuthorizationCodeGrantType;
use SprykerFeature\Zed\AgenticCommerce\Business\Token\AgenticCommerceBearerTokenResponse;
use SprykerFeature\Zed\AgenticCommerce\Business\Token\AgenticCommerceRefreshTokenGrantType;
use SprykerFeature\Zed\AgenticCommerce\Business\Token\AgenticCommerceTokenIssuer;
use SprykerFeature\Zed\AgenticCommerce\Business\Token\AgenticCommerceTokenIssuerInterface;
use SprykerFeature\Zed\AgenticCommerce\Business\Token\RefreshTokenIdentifierGenerator;
use SprykerFeature\Zed\AgenticCommerce\Business\Token\RefreshTokenIdentifierGeneratorInterface;
use SprykerFeature\Zed\AgenticCommerce\Business\Token\RefreshTokenIdentifierParser;
use SprykerFeature\Zed\AgenticCommerce\Business\Token\RefreshTokenIdentifierParserInterface;
use SprykerFeature\Zed\AgenticCommerce\Business\Token\RefreshTokenPayloadDecoder;
use SprykerFeature\Zed\AgenticCommerce\Business\Token\RefreshTokenPayloadDecoderInterface;
use SprykerFeature\Zed\AgenticCommerce\Business\Token\RefreshTokenRevoker;
use SprykerFeature\Zed\AgenticCommerce\Business\Token\RefreshTokenRevokerInterface;
use SprykerFeature\Zed\AgenticCommerce\Business\Token\RefreshTokenScopeResolver;
use SprykerFeature\Zed\AgenticCommerce\Business\Token\RefreshTokenScopeResolverInterface;
use SprykerFeature\Zed\AgenticCommerce\Business\Token\RefreshTokenWriter;
use SprykerFeature\Zed\AgenticCommerce\Business\Token\RefreshTokenWriterInterface;
use SprykerFeature\Zed\AgenticCommerce\Business\Token\TokenConsentReader;
use SprykerFeature\Zed\AgenticCommerce\Business\Token\TokenConsentReaderInterface;
use SprykerFeature\Zed\AgenticCommerce\Business\Token\TokenConsentRevoker;
use SprykerFeature\Zed\AgenticCommerce\Business\Token\TokenConsentRevokerInterface;

/**
 * @method \SprykerFeature\Zed\AgenticCommerce\AgenticCommerceConfig getConfig()
 * @method \SprykerFeature\Zed\AgenticCommerce\Persistence\AgenticCommerceRepositoryInterface getRepository()
 * @method \SprykerFeature\Zed\AgenticCommerce\Persistence\AgenticCommerceEntityManagerInterface getEntityManager()
 *
 * @SuppressWarnings("PHPMD.ExcessiveClassComplexity")
 */
class AgenticCommerceBusinessFactory extends AbstractBusinessFactory
{
    use LoggerTrait;

    public function createSupportedScopeReader(): SupportedScopeReaderInterface
    {
        return new SupportedScopeReader(
            $this->getAgenticCommerceScopeProviderPlugins(),
            $this->getAgenticCommerceService(),
            $this->getConfig(),
        );
    }

    public function createAgenticCommerceClientCreator(): AgenticCommerceClientCreatorInterface
    {
        return new AgenticCommerceClientCreator(
            $this->getEntityManager(),
            $this->getOauthFacade(),
            $this->createRedirectUriValidator(),
            $this->createSupportedScopeReader(),
        );
    }

    public function createRedirectUriValidator(): RedirectUriValidatorInterface
    {
        return new RedirectUriValidator($this->getAgenticCommerceService(), $this->getConfig());
    }

    public function createClientMetadataValidator(): ClientMetadataValidatorInterface
    {
        return new ClientMetadataValidator(
            $this->createRedirectUriValidator(),
            $this->createRedirectUriMatcher(),
            $this->getAgenticCommerceService(),
            $this->createSupportedScopeReader(),
        );
    }

    public function createClientMetadataDocumentFetcher(): ClientMetadataDocumentFetcherInterface
    {
        return new ClientMetadataDocumentFetcher(
            $this->getGuzzleClient(),
            $this->createHostAddressGuard(),
            $this->getConfig(),
            $this->getLogger(),
        );
    }

    public function createHostAddressGuard(): HostAddressGuardInterface
    {
        return new HostAddressGuard();
    }

    public function createClientResolver(): ClientResolverInterface
    {
        return new ClientResolver(
            $this->getRepository(),
            $this->createClientMetadataDocumentFetcher(),
            $this->createClientMetadataMapper(),
            $this->createClientMetadataValidator(),
            $this->createClientMetadataDocumentClientWriter(),
            $this->createBlockedClientMatcher(),
            $this->createClientMetadataDocumentFailureCache(),
            $this->createClientMetadataDocumentRefusalChecker(),
            $this->getLogger(),
        );
    }

    public function createClientMetadataDocumentRefusalChecker(): ClientMetadataDocumentRefusalCheckerInterface
    {
        return new ClientMetadataDocumentRefusalChecker(
            $this->createBlockedClientMatcher(),
            $this->createClientMetadataDocumentFailureCache(),
            $this->getAgenticCommerceClient(),
            $this->getAgenticCommerceService(),
            $this->getConfig(),
        );
    }

    public function createClientMetadataDocumentFailureCache(): ClientMetadataDocumentFailureCacheInterface
    {
        return new ClientMetadataDocumentFailureCache($this->getAgenticCommerceClient(), $this->getConfig());
    }

    public function createBlockedClientMatcher(): BlockedClientMatcherInterface
    {
        return new BlockedClientMatcher(
            $this->getRepository(),
            $this->createRedirectUriValidator(),
            $this->createRedirectUriMatcher(),
            $this->getAgenticCommerceService(),
            $this->getConfig(),
        );
    }

    public function createClientMetadataMapper(): ClientMetadataMapperInterface
    {
        return new ClientMetadataMapper();
    }

    public function createClientMetadataDocumentClientWriter(): ClientMetadataDocumentClientWriterInterface
    {
        return new ClientMetadataDocumentClientWriter(
            $this->getRepository(),
            $this->getOauthFacade(),
            $this->createClientScopeCeilingResolver(),
            $this->createSelfRegisteredClientWriter(),
            $this->getLogger(),
        );
    }

    public function createSelfRegisteredClientWriter(): SelfRegisteredClientWriterInterface
    {
        return new SelfRegisteredClientWriter(
            $this->getOauthFacade(),
            $this->getEntityManager(),
        );
    }

    public function createDynamicClientRegistrar(): DynamicClientRegistrarInterface
    {
        return new DynamicClientRegistrar(
            $this->createClientMetadataMapper(),
            $this->createClientMetadataValidator(),
            $this->createClientScopeCeilingResolver(),
            $this->createSelfRegisteredClientWriter(),
            $this->createBlockedClientMatcher(),
            $this->getConfig(),
        );
    }

    public function createClientScopeCeilingResolver(): ClientScopeCeilingResolverInterface
    {
        return new ClientScopeCeilingResolver(
            $this->getConfig(),
            $this->createSupportedScopeReader(),
            $this->getLogger(),
        );
    }

    public function createAgenticCommerceClientStatusUpdater(): AgenticCommerceClientStatusUpdaterInterface
    {
        return new AgenticCommerceClientStatusUpdater(
            $this->getRepository(),
            $this->getEntityManager(),
            $this->createConsentRevoker(),
            $this->createRedirectUriValidator(),
            $this->getAgenticCommerceService(),
            $this->getConfig(),
        );
    }

    public function createClientScopeCeilingUpdater(): ClientScopeCeilingUpdaterInterface
    {
        return new ClientScopeCeilingUpdater(
            $this->getRepository(),
            $this->getEntityManager(),
            $this->createSupportedScopeReader(),
        );
    }

    public function createConsentRevoker(): ConsentRevokerInterface
    {
        return new ConsentRevoker(
            $this->getRepository(),
            $this->getEntityManager(),
            $this->createConsentEventWriter(),
            $this->getAgenticCommerceConsentPostRevokePlugins(),
            $this->getConfig(),
            $this->createConsentCacheInvalidator(),
        );
    }

    public function createHousekeepingRunner(): HousekeepingRunnerInterface
    {
        return new HousekeepingRunner(
            $this->createConsentExpirer(),
            $this->createUnusedClientDeleter(),
            $this->createConsentEventPruner(),
            $this->createInactiveConsentPruner(),
            $this->createRetainedConsentEventFilter(),
            $this->createConsentEventClientDataClearer(),
            $this->getLogger(),
        );
    }

    public function createConsentEventClientDataClearer(): HousekeepingCleanerInterface
    {
        return new ConsentEventClientDataClearer($this->getRepository(), $this->getEntityManager(), $this->getConfig(), $this->createHousekeepingBatchWalker());
    }

    public function createConsentExpirer(): HousekeepingCleanerInterface
    {
        return new ConsentExpirer(
            $this->getRepository(),
            $this->getEntityManager(),
            $this->createConsentEventWriter(),
            $this->getAgenticCommerceConsentPostRevokePlugins(),
            $this->createConsentCacheInvalidator(),
            $this->createHousekeepingBatchWalker(),
        );
    }

    public function createUnusedClientDeleter(): HousekeepingCleanerInterface
    {
        return new UnusedClientDeleter($this->getRepository(), $this->getEntityManager(), $this->getConfig(), $this->getLogger(), $this->createHousekeepingBatchWalker());
    }

    public function createConsentEventPruner(): HousekeepingCleanerInterface
    {
        return new ConsentEventPruner($this->getRepository(), $this->getEntityManager(), $this->createRetainedConsentEventFilter(), $this->getConfig(), $this->createHousekeepingBatchWalker());
    }

    public function createInactiveConsentPruner(): HousekeepingCleanerInterface
    {
        return new InactiveConsentPruner($this->getRepository(), $this->getEntityManager(), $this->createRetainedConsentEventFilter(), $this->getConfig(), $this->createHousekeepingBatchWalker());
    }

    public function createHousekeepingBatchWalker(): HousekeepingBatchWalkerInterface
    {
        return new HousekeepingBatchWalker($this->getConfig());
    }

    public function createRetainedConsentEventFilter(): RetainedConsentEventFilterInterface
    {
        return new RetainedConsentEventFilter($this->getAgenticCommerceConsentEventRetentionPlugins());
    }

    public function createConsentCacheInvalidator(): ConsentCacheInvalidatorInterface
    {
        return new ConsentCacheInvalidator($this->getAgenticCommerceClient(), $this->getStoreFacade(), $this->getLogger());
    }

    public function createCartHandoffCreator(): CartHandoffCreatorInterface
    {
        return new CartHandoffCreator(
            $this->getRepository(),
            $this->getEntityManager(),
            $this->createCartHandoffQuoteReader(),
            $this->createCartHandoffTokenHasher(),
            $this->getConfig(),
        );
    }

    public function createCartHandoffRedeemer(): CartHandoffRedeemerInterface
    {
        return new CartHandoffRedeemer(
            $this->getRepository(),
            $this->getEntityManager(),
            $this->createCartHandoffQuoteReader(),
            $this->createCartHandoffTokenHasher(),
        );
    }

    public function createCartHandoffQuoteReader(): CartHandoffQuoteReaderInterface
    {
        return new CartHandoffQuoteReader($this->getQuoteFacade());
    }

    public function createCartHandoffTokenHasher(): CartHandoffTokenHasherInterface
    {
        return new CartHandoffTokenHasher();
    }

    public function createConsentReader(): ConsentReaderInterface
    {
        return new ConsentReader($this->getRepository(), $this->createConsentConstraintExpander());
    }

    public function createConsentUsageValidator(): ConsentUsageValidatorInterface
    {
        return new ConsentUsageValidator(
            $this->getRepository(),
            $this->getEntityManager(),
            $this->createPrincipalResolver(),
            $this->createConsentRevoker(),
            $this->getConfig(),
        );
    }

    public function createConsentCreator(): ConsentCreatorInterface
    {
        return new ConsentCreator(
            $this->createAuthorizationRequestValidator(),
            $this->createConsentResolver(),
            $this->createConsentAuthorizationCodeIssuer(),
            $this->createConsentRevoker(),
            $this->createConsentEventWriter(),
            $this->createConsentConstraintValidator(),
            $this->createConsentConstraintWriter(),
            $this->getRepository(),
            $this->getEntityManager(),
        );
    }

    public function createConsentResolver(): ConsentResolverInterface
    {
        return new ConsentResolver(
            $this->createPrincipalResolver(),
            $this->createScopeNarrower(),
            $this->getCustomerFacade(),
            $this->getStoreFacade(),
            $this->getConfig(),
        );
    }

    public function createConsentAuthorizationCodeIssuer(): ConsentAuthorizationCodeIssuerInterface
    {
        return new ConsentAuthorizationCodeIssuer($this->getOauthCodeFlowFacade(), $this->getConfig());
    }

    public function createConsentEventWriter(): ConsentEventWriterInterface
    {
        return new ConsentEventWriter($this->getEntityManager(), $this->getConfig());
    }

    public function createConsentEventReader(): ConsentEventReaderInterface
    {
        return new ConsentEventReader($this->getRepository());
    }

    public function createConsentConstraintValidator(): ConsentConstraintValidatorInterface
    {
        return new ConsentConstraintValidator($this->getAgenticCommerceConsentConstraintPlugins(), $this->getStoreFacade(), $this->createAuthorizationDetailsParser());
    }

    public function createConsentConstraintWriter(): ConsentConstraintWriterInterface
    {
        return new ConsentConstraintWriter($this->getAgenticCommerceConsentConstraintPlugins(), $this->getRepository(), $this->getEntityManager());
    }

    public function createConsentConstraintReader(): ConsentConstraintReaderInterface
    {
        return new ConsentConstraintReader($this->getAgenticCommerceConsentConstraintPlugins(), $this->getRepository());
    }

    public function createConsentConstraintExpander(): ConsentConstraintExpanderInterface
    {
        return new ConsentConstraintExpander($this->createConsentConstraintReader(), $this->getAgenticCommerceConsentConstraintPlugins());
    }

    public function createOrderGrandTotalLimitConstraint(): ConsentConstraintInterface
    {
        return new OrderGrandTotalLimitConstraint($this->getAgenticCommerceOrderPlacementCheckerPlugins());
    }

    public function createOrderPlacementChecker(): OrderPlacementCheckerInterface
    {
        return new OrderPlacementChecker(
            $this->getRepository(),
            $this->createConsentConstraintReader(),
            $this->createRequestConsentContext(),
            $this->getOrderPlacementRules(),
            $this->getLogger(),
        );
    }

    /**
     * @return list<\SprykerFeature\Zed\AgenticCommerce\Business\Checkout\Checker\OrderPlacementRuleInterface>
     */
    public function getOrderPlacementRules(): array
    {
        return [
            $this->createConsentOwnerOrderPlacementRule(),
            $this->createOrderPlaceScopeOrderPlacementRule(),
            $this->createCustomerOrderGrandTotalLimitOrderPlacementRule(),
            $this->createOrderConstraintCheckerPluginExecutor(),
            $this->createOrderPlacementCheckerPluginExecutor(),
        ];
    }

    public function createConsentOwnerOrderPlacementRule(): OrderPlacementRuleInterface
    {
        return new ConsentOwnerOrderPlacementRule();
    }

    public function createOrderPlaceScopeOrderPlacementRule(): OrderPlacementRuleInterface
    {
        return new OrderPlaceScopeOrderPlacementRule();
    }

    public function createCustomerOrderGrandTotalLimitOrderPlacementRule(): OrderPlacementRuleInterface
    {
        return new CustomerOrderGrandTotalLimitOrderPlacementRule();
    }

    public function createOrderConstraintCheckerPluginExecutor(): OrderPlacementRuleInterface
    {
        return new OrderConstraintCheckerPluginExecutor($this->getAgenticCommerceOrderConstraintCheckerPlugins(), $this->getLogger());
    }

    public function createOrderPlacementCheckerPluginExecutor(): OrderPlacementRuleInterface
    {
        return new OrderPlacementCheckerPluginExecutor($this->getAgenticCommerceOrderPlacementCheckerPlugins(), $this->getLogger());
    }

    public function createOrderGrandTotalLimitChecker(): OrderConstraintCheckerInterface
    {
        return new OrderGrandTotalLimitChecker($this->getMoneyFacade());
    }

    public function createMerchantAllowlistConstraint(): ConsentConstraintInterface
    {
        return new MerchantAllowlistConstraint($this->getMerchantFacade());
    }

    public function createMerchantAllowlistChecker(): OrderConstraintCheckerInterface
    {
        return new MerchantAllowlistChecker($this->getConfig());
    }

    public function createCategoryAllowlistConstraint(): ConsentConstraintInterface
    {
        return new CategoryAllowlistConstraint($this->getCategoryFacade(), $this->getStoreFacade());
    }

    public function createCategoryAllowlistChecker(): OrderConstraintCheckerInterface
    {
        return new CategoryAllowlistChecker($this->getCategoryFacade(), $this->getProductCategoryFacade());
    }

    public function createOrderBudgetConstraint(): ConsentConstraintInterface
    {
        return new OrderBudgetConstraint();
    }

    public function createOrderBudgetChecker(): OrderConstraintCheckerInterface
    {
        return new OrderBudgetChecker(
            $this->getRepository(),
            $this->createOrderBudgetPeriodResolver(),
            $this->getStoreFacade(),
            $this->getMoneyFacade(),
            $this->getConfig(),
        );
    }

    public function createOrderBudgetLockedChecker(): OrderBudgetLockedCheckerInterface
    {
        return new OrderBudgetLockedChecker(
            $this->createRequestConsentContext(),
            $this->getRepository(),
            $this->createConsentConstraintReader(),
            $this->createOrderBudgetChecker(),
        );
    }

    public function createOrderBudgetSaveOrderGuard(): OrderBudgetSaveOrderGuardInterface
    {
        return new OrderBudgetSaveOrderGuard($this->createOrderBudgetLockedChecker(), $this->createRequestConsentContext());
    }

    public function createOrderBudgetPeriodResolver(): OrderBudgetPeriodResolverInterface
    {
        return new OrderBudgetPeriodResolver($this->getClock());
    }

    public function getClock(): Clock
    {
        return SystemClock::fromUTC();
    }

    public function createCheckoutConditionChecker(): CheckoutConditionCheckerInterface
    {
        return new CheckoutConditionChecker(
            $this->createRequestConsentContext(),
            $this->createOrderPlacementChecker(),
        );
    }

    public function createOrderAttributionWriter(): OrderAttributionWriterInterface
    {
        return new OrderAttributionWriter(
            $this->createRequestConsentContext(),
            $this->createConsentEventReader(),
            $this->getEntityManager(),
        );
    }

    public function createOrderAttributionReader(): OrderAttributionReaderInterface
    {
        return new OrderAttributionReader($this->getRepository(), $this->createConsentEventReader());
    }

    public function createQuoteApprovalOrderPlacementChecker(): OrderPlacementCheckerInterface
    {
        return new QuoteApprovalOrderPlacementChecker(
            $this->getCompanyUserFacade(),
            $this->getQuoteApprovalFacade(),
        );
    }

    public function createCompanyUserOrderGrandTotalLimitReader(): OrderGrandTotalLimitReaderInterface
    {
        return new CompanyUserOrderGrandTotalLimitReader(
            $this->getCompanyUserFacade(),
            $this->getPermissionFacade(),
        );
    }

    public function createPrincipalResolver(): PrincipalResolverInterface
    {
        return new PrincipalResolver($this->getAgenticCommercePrincipalResolverPlugins());
    }

    public function createScopeNarrower(): ScopeNarrowerInterface
    {
        return new ScopeNarrower($this->getAgenticCommerceScopeFilterPlugins(), $this->createSupportedScopeReader());
    }

    public function createAuthorizationRequestValidator(): AuthorizationRequestValidatorInterface
    {
        return new AuthorizationRequestValidator(
            $this->createClientResolver(),
            $this->getConfig(),
            $this->createRedirectUriMatcher(),
            $this->createRequestedScopeNarrower(),
            $this->createSupportedScopeReader(),
            $this->getAgenticCommerceService(),
            $this->createAuthorizationDetailsParser(),
            $this->getStoreFacade(),
        );
    }

    public function createAuthorizationDetailsBuilder(): AuthorizationDetailsBuilderInterface
    {
        return new AuthorizationDetailsBuilder($this->getAgenticCommerceConsentConstraintPlugins(), $this->createConsentConstraintReader());
    }

    public function createAuthorizationDetailsTypeReader(): AuthorizationDetailsTypeReaderInterface
    {
        return new AuthorizationDetailsTypeReader($this->getAgenticCommerceConsentConstraintPlugins());
    }

    public function createAuthorizationDetailsParser(): AuthorizationDetailsParserInterface
    {
        return new AuthorizationDetailsParser($this->getAgenticCommerceConsentConstraintPlugins());
    }

    public function createRedirectUriMatcher(): RedirectUriMatcherInterface
    {
        return new RedirectUriMatcher($this->getConfig());
    }

    public function createRequestedScopeNarrower(): RequestedScopeNarrowerInterface
    {
        return new RequestedScopeNarrower();
    }

    public function createAgenticCommerceAuthorizationCodeGrantType(): GrantTypeInterface
    {
        return new AgenticCommerceAuthorizationCodeGrantType(
            $this->createAgenticCommerceTokenIssuer(),
            $this->createTokenConsentReader(),
            $this->createTokenConsentRevoker(),
            $this->getAgenticCommerceService(),
            $this->getOauthCodeFlowFacade(),
            $this->createS256CodeChallengeVerifier(),
        );
    }

    public function createS256CodeChallengeVerifier(): CodeChallengeVerifierInterface
    {
        return new S256Verifier();
    }

    public function createAgenticCommerceRefreshTokenGrantType(): GrantTypeInterface
    {
        return new AgenticCommerceRefreshTokenGrantType(
            $this->createAgenticCommerceTokenIssuer(),
            $this->createTokenConsentReader(),
            $this->createTokenConsentRevoker(),
            $this->getConfig(),
            $this->createRefreshTokenPayloadDecoder(),
            $this->createRefreshTokenScopeResolver(),
        );
    }

    public function createAgenticCommerceTokenIssuer(): AgenticCommerceTokenIssuerInterface
    {
        return new AgenticCommerceTokenIssuer(
            $this->createStorefrontKeySeparationValidator(),
            $this->getAgenticCommerceTokenPreIssuePlugins(),
            $this->createAgenticCommercePrivateKey(),
            $this->createRefreshTokenWriter(),
            $this->createAuthorizationDetailsBuilder(),
            $this->getConfig(),
            $this->createAgenticCommerceBearerTokenResponse(),
        );
    }

    public function createTokenConsentReader(): TokenConsentReaderInterface
    {
        return new TokenConsentReader(
            $this->getRepository(),
            $this->createPrincipalResolver(),
            $this->createRefreshTokenIdentifierParser(),
        );
    }

    public function createTokenConsentRevoker(): TokenConsentRevokerInterface
    {
        return new TokenConsentRevoker($this->createConsentRevoker());
    }

    public function createAgenticCommerceBearerTokenResponse(): ResponseTypeInterface
    {
        return new AgenticCommerceBearerTokenResponse($this->getAgenticCommerceService());
    }

    public function createRefreshTokenScopeResolver(): RefreshTokenScopeResolverInterface
    {
        return new RefreshTokenScopeResolver(
            $this->createScopeNarrower(),
            $this->createConsentEventWriter(),
            $this->getEntityManager(),
            $this->createConsentConstraintWriter(),
            $this->createConsentConstraintReader(),
            $this->createConsentCacheInvalidator(),
            $this->getConfig(),
        );
    }

    public function createRefreshTokenWriter(): RefreshTokenWriterInterface
    {
        return new RefreshTokenWriter(
            $this->getRepository(),
            $this->getEntityManager(),
            $this->createRefreshTokenIdentifierGenerator(),
            $this->createRefreshTokenIdentifierParser(),
        );
    }

    public function createRefreshTokenIdentifierGenerator(): RefreshTokenIdentifierGeneratorInterface
    {
        return new RefreshTokenIdentifierGenerator();
    }

    public function createRefreshTokenIdentifierParser(): RefreshTokenIdentifierParserInterface
    {
        return new RefreshTokenIdentifierParser();
    }

    public function createRefreshTokenPayloadDecoder(): RefreshTokenPayloadDecoderInterface
    {
        return new RefreshTokenPayloadDecoder($this->getConfig(), $this->getAgenticCommerceService());
    }

    public function createRefreshTokenRevoker(): RefreshTokenRevokerInterface
    {
        return new RefreshTokenRevoker(
            $this->createRefreshTokenPayloadDecoder(),
            $this->createRefreshTokenIdentifierParser(),
            $this->createTokenConsentReader(),
            $this->createConsentRevoker(),
            $this->getLogger(),
        );
    }

    public function createAgenticCommercePrivateKey(): CryptKey
    {
        return new CryptKey($this->getConfig()->getPrivateKey(), null, false);
    }

    public function createStorefrontKeySeparationValidator(): StorefrontKeySeparationValidatorInterface
    {
        return new StorefrontKeySeparationValidator($this->getConfig());
    }

    public function createPrincipalCustomerReader(): PrincipalCustomerReaderInterface
    {
        return new PrincipalCustomerReader(
            $this->createPrincipalResolver(),
            $this->getCustomerFacade(),
            $this->getCompanyUserFacade(),
            $this->createPrincipalCustomerMapper(),
        );
    }

    public function createPrincipalCustomerMapper(): PrincipalCustomerMapperInterface
    {
        return new PrincipalCustomerMapper();
    }

    public function createCompanyRolePermissionScopeFilter(): CompanyRolePermissionScopeFilterInterface
    {
        return new CompanyRolePermissionScopeFilter(
            $this->getCompanyUserFacade(),
            $this->getCompanyRoleFacade(),
            $this->getConfig(),
        );
    }

    public function createCompanyConsentReader(): CompanyConsentReaderInterface
    {
        return new CompanyConsentReader(
            $this->getCompanyUserFacade(),
            $this->createCompanyAdminChecker(),
            $this->createConsentReader(),
            $this->getRepository(),
            $this->getConfig(),
        );
    }

    public function createCompanyAdminConsentRevoker(): CompanyAdminConsentRevokerInterface
    {
        return new CompanyAdminConsentRevoker(
            $this->getRepository(),
            $this->createCompanyAdminChecker(),
            $this->createConsentRevoker(),
        );
    }

    public function createCompanyAdminChecker(): CompanyAdminCheckerInterface
    {
        return new CompanyAdminChecker($this->getCompanyUserFacade(), $this->getPermissionFacade());
    }

    public function createRequestConsentContext(): RequestConsentContextInterface
    {
        return new RequestConsentContext($this->getRequestConsentUuid());
    }

    public function getRequestConsentUuid(): ?string
    {
        return $this->getProvidedDependency(AgenticCommerceDependencyProvider::SERVICE_REQUEST_CONSENT_UUID);
    }

    public function getGuzzleClient(): ClientInterface
    {
        return $this->getProvidedDependency(AgenticCommerceDependencyProvider::CLIENT_GUZZLE);
    }

    public function getOauthFacade(): OauthFacadeInterface
    {
        return $this->getProvidedDependency(AgenticCommerceDependencyProvider::FACADE_OAUTH);
    }

    public function getOauthCodeFlowFacade(): OauthCodeFlowFacadeInterface
    {
        return $this->getProvidedDependency(AgenticCommerceDependencyProvider::FACADE_OAUTH_CODE_FLOW);
    }

    public function getCustomerFacade(): CustomerFacadeInterface
    {
        return $this->getProvidedDependency(AgenticCommerceDependencyProvider::FACADE_CUSTOMER);
    }

    public function getCompanyUserFacade(): CompanyUserFacadeInterface
    {
        return $this->getProvidedDependency(AgenticCommerceDependencyProvider::FACADE_COMPANY_USER);
    }

    public function getCompanyRoleFacade(): CompanyRoleFacadeInterface
    {
        return $this->getProvidedDependency(AgenticCommerceDependencyProvider::FACADE_COMPANY_ROLE);
    }

    public function getQuoteFacade(): QuoteFacadeInterface
    {
        return $this->getProvidedDependency(AgenticCommerceDependencyProvider::FACADE_QUOTE);
    }

    public function getQuoteApprovalFacade(): QuoteApprovalFacadeInterface
    {
        return $this->getProvidedDependency(AgenticCommerceDependencyProvider::FACADE_QUOTE_APPROVAL);
    }

    public function getPermissionFacade(): PermissionFacadeInterface
    {
        return $this->getProvidedDependency(AgenticCommerceDependencyProvider::FACADE_PERMISSION);
    }

    public function getMoneyFacade(): MoneyFacadeInterface
    {
        return $this->getProvidedDependency(AgenticCommerceDependencyProvider::FACADE_MONEY);
    }

    public function getAgenticCommerceClient(): AgenticCommerceClientInterface
    {
        return $this->getProvidedDependency(AgenticCommerceDependencyProvider::CLIENT_AGENTIC_COMMERCE);
    }

    public function getMerchantFacade(): MerchantFacadeInterface
    {
        return $this->getProvidedDependency(AgenticCommerceDependencyProvider::FACADE_MERCHANT);
    }

    public function getCategoryFacade(): CategoryFacadeInterface
    {
        return $this->getProvidedDependency(AgenticCommerceDependencyProvider::FACADE_CATEGORY);
    }

    public function getProductCategoryFacade(): ProductCategoryFacadeInterface
    {
        return $this->getProvidedDependency(AgenticCommerceDependencyProvider::FACADE_PRODUCT_CATEGORY);
    }

    public function getStoreFacade(): StoreFacadeInterface
    {
        return $this->getProvidedDependency(AgenticCommerceDependencyProvider::FACADE_STORE);
    }

    public function getAgenticCommerceService(): AgenticCommerceServiceInterface
    {
        return $this->getProvidedDependency(AgenticCommerceDependencyProvider::SERVICE_AGENTIC_COMMERCE);
    }

    /**
     * @return list<\SprykerFeature\Zed\AgenticCommerce\Dependency\Plugin\AgenticCommerceScopeProviderPluginInterface>
     */
    public function getAgenticCommerceScopeProviderPlugins(): array
    {
        return $this->getProvidedDependency(AgenticCommerceDependencyProvider::PLUGINS_AGENTIC_COMMERCE_SCOPE_PROVIDER);
    }

    /**
     * @return list<\SprykerFeature\Zed\AgenticCommerce\Dependency\Plugin\AgenticCommercePrincipalResolverPluginInterface>
     */
    public function getAgenticCommercePrincipalResolverPlugins(): array
    {
        return $this->getProvidedDependency(AgenticCommerceDependencyProvider::PLUGINS_AGENTIC_COMMERCE_PRINCIPAL_RESOLVER);
    }

    /**
     * @return list<\SprykerFeature\Zed\AgenticCommerce\Dependency\Plugin\AgenticCommerceScopeFilterPluginInterface>
     */
    public function getAgenticCommerceScopeFilterPlugins(): array
    {
        return $this->getProvidedDependency(AgenticCommerceDependencyProvider::PLUGINS_AGENTIC_COMMERCE_SCOPE_FILTER);
    }

    /**
     * @return list<\SprykerFeature\Zed\AgenticCommerce\Dependency\Plugin\AgenticCommerceConsentPostRevokePluginInterface>
     */
    public function getAgenticCommerceConsentPostRevokePlugins(): array
    {
        return $this->getProvidedDependency(AgenticCommerceDependencyProvider::PLUGINS_AGENTIC_COMMERCE_CONSENT_POST_REVOKE);
    }

    /**
     * @return list<\SprykerFeature\Zed\AgenticCommerce\Dependency\Plugin\AgenticCommerceConsentEventRetentionPluginInterface>
     */
    public function getAgenticCommerceConsentEventRetentionPlugins(): array
    {
        return $this->getProvidedDependency(AgenticCommerceDependencyProvider::PLUGINS_AGENTIC_COMMERCE_CONSENT_EVENT_RETENTION);
    }

    /**
     * @return list<\SprykerFeature\Zed\AgenticCommerce\Dependency\Plugin\AgenticCommerceTokenPreIssuePluginInterface>
     */
    public function getAgenticCommerceTokenPreIssuePlugins(): array
    {
        return $this->getProvidedDependency(AgenticCommerceDependencyProvider::PLUGINS_AGENTIC_COMMERCE_TOKEN_PRE_ISSUE);
    }

    /**
     * @return list<\SprykerFeature\Zed\AgenticCommerce\Dependency\Plugin\AgenticCommerceConsentConstraintPluginInterface>
     */
    public function getAgenticCommerceConsentConstraintPlugins(): array
    {
        return $this->getProvidedDependency(AgenticCommerceDependencyProvider::PLUGINS_AGENTIC_COMMERCE_CONSENT_CONSTRAINT);
    }

    /**
     * @return list<\SprykerFeature\Zed\AgenticCommerce\Dependency\Plugin\AgenticCommerceOrderConstraintCheckerPluginInterface>
     */
    public function getAgenticCommerceOrderConstraintCheckerPlugins(): array
    {
        return $this->getProvidedDependency(AgenticCommerceDependencyProvider::PLUGINS_AGENTIC_COMMERCE_ORDER_CONSTRAINT_CHECKER);
    }

    /**
     * @return list<\SprykerFeature\Zed\AgenticCommerce\Dependency\Plugin\AgenticCommerceOrderPlacementCheckerPluginInterface>
     */
    public function getAgenticCommerceOrderPlacementCheckerPlugins(): array
    {
        return $this->getProvidedDependency(AgenticCommerceDependencyProvider::PLUGINS_AGENTIC_COMMERCE_ORDER_PLACEMENT_CHECKER);
    }

    public function createCustomerPrincipalResolver(): PrincipalTypeResolverInterface
    {
        return new CustomerPrincipalResolver(
            $this->getCustomerFacade(),
            $this->getUtilEncodingService(),
        );
    }

    public function createCompanyUserPrincipalResolver(): PrincipalTypeResolverInterface
    {
        return new CompanyUserPrincipalResolver(
            $this->getCompanyUserFacade(),
            $this->getOauthCompanyUserFacade(),
        );
    }

    public function getOauthCompanyUserFacade(): OauthCompanyUserFacadeInterface
    {
        return $this->getProvidedDependency(AgenticCommerceDependencyProvider::FACADE_OAUTH_COMPANY_USER);
    }

    public function getUtilEncodingService(): UtilEncodingServiceInterface
    {
        return $this->getProvidedDependency(AgenticCommerceDependencyProvider::SERVICE_UTIL_ENCODING);
    }
}
