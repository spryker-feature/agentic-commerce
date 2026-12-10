<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeatureTest\Glue\AgenticCommerce\StorefrontApi\Helper;

use Codeception\Module;
use Codeception\TestInterface;
use ReflectionMethod;
use Spryker\Client\Currency\Plugin\ZedRequestMetaDataProviderPlugin;
use Spryker\Client\Locale\Plugin\ZedRequest\LocaleMetaDataProviderPlugin;
use Spryker\Client\Oauth\OauthDependencyProvider as ClientOauthDependencyProvider;
use Spryker\Client\Store\Plugin\ZedRequest\StoreMetaDataProviderPlugin;
use Spryker\Client\ZedRequest\ZedRequestDependencyProvider;
use Spryker\Glue\OauthApi\OauthApiDependencyProvider;
use Spryker\Shared\GlueStorefrontApiApplication\GlueStorefrontApiApplicationConstants;
use Spryker\Zed\Application\ApplicationDependencyProvider;
use Spryker\Zed\Oauth\Communication\Plugin\Oauth\CustomerPasswordOauthRequestGrantTypeConfigurationProviderPlugin;
use Spryker\Zed\Oauth\OauthDependencyProvider as ZedOauthDependencyProvider;
use SprykerFeature\Client\AgenticCommerce\Plugin\Oauth\AgenticCommerceTokenRejectingAccessTokenValidatorPlugin;
use SprykerFeature\Client\AgenticCommerce\Plugin\ZedRequest\AgenticCommerceActingCompanyUserZedRequestMetaDataProviderPlugin;
use SprykerFeature\Client\AgenticCommerce\Plugin\ZedRequest\AgenticCommerceZedRequestMetaDataProviderPlugin;
use SprykerFeature\Glue\AgenticCommerce\Plugin\OauthApi\AgenticCommerceAccessTokenValidationExcludedPathPatternProviderPlugin;
use SprykerFeature\Service\AgenticCommerce\AgenticCommerceDependencyProvider as ServiceAgenticCommerceDependencyProvider;
use SprykerFeature\Service\AgenticCommerce\Plugin\AgenticCommerce\CommerceAgenticCommerceMcpToolScopeProviderPlugin;
use SprykerFeature\Service\AgenticCommerce\Plugin\AgenticCommerce\McpAgenticCommerceProtectedResourceProviderPlugin;
use SprykerFeature\Service\AgenticCommerce\Plugin\AgenticCommerce\PrincipalAgenticCommerceProtectedResourceProviderPlugin;
use SprykerFeature\Zed\AgenticCommerce\AgenticCommerceDependencyProvider as ZedAgenticCommerceDependencyProvider;
use SprykerFeature\Zed\AgenticCommerce\Communication\Plugin\AgenticCommerce\AgenticCommerceCartScopeProviderPlugin;
use SprykerFeature\Zed\AgenticCommerce\Communication\Plugin\AgenticCommerce\AgenticCommerceCatalogScopeProviderPlugin;
use SprykerFeature\Zed\AgenticCommerce\Communication\Plugin\AgenticCommerce\AgenticCommerceCompanyScopeProviderPlugin;
use SprykerFeature\Zed\AgenticCommerce\Communication\Plugin\AgenticCommerce\AgenticCommerceCompanyUserPrincipalResolverPlugin;
use SprykerFeature\Zed\AgenticCommerce\Communication\Plugin\AgenticCommerce\AgenticCommerceCustomerPrincipalResolverPlugin;
use SprykerFeature\Zed\AgenticCommerce\Communication\Plugin\AgenticCommerce\AgenticCommerceOrderScopeProviderPlugin;
use SprykerFeature\Zed\AgenticCommerce\Communication\Plugin\AgenticCommerce\AgenticCommercePrincipalScopeProviderPlugin;
use SprykerFeature\Zed\AgenticCommerce\Communication\Plugin\Application\AgenticCommerceBackendGatewayApplicationPlugin;
use SprykerFeature\Zed\AgenticCommerce\Communication\Plugin\Oauth\AgenticCommerceAuthorizationCodeOauthGrantTypeBuilderPlugin;
use SprykerFeature\Zed\AgenticCommerce\Communication\Plugin\Oauth\AgenticCommerceAuthorizationCodeOauthRequestGrantTypeConfigurationProviderPlugin;
use SprykerFeature\Zed\AgenticCommerce\Communication\Plugin\Oauth\AgenticCommerceRefreshTokenOauthGrantTypeBuilderPlugin;
use SprykerFeature\Zed\AgenticCommerce\Communication\Plugin\Oauth\AgenticCommerceRefreshTokenOauthRequestGrantTypeConfigurationProviderPlugin;
use SprykerFeatureTest\Glue\AgenticCommerce\Helper\AgenticCommerceContextHelper;
use SprykerTest\ApiPlatform\Helper\ApiRequestHelperTrait;
use SprykerTest\Shared\Testify\Helper\ConfigHelperTrait;
use SprykerTest\Shared\Testify\Helper\DependencyHelperTrait;
use Symfony\Component\HttpFoundation\Response;

/**
 * Wires the plugin stacks a project wires for this feature, and calls the MCP tools on `/mcp` the way an MCP client of the
 * stateless protocol `2026-07-28` does: with the bearer token of the last delegated access context, the protocol version
 * header and the protocol version in the `_meta` of the request.
 *
 * Must be the first module of the suite: its `_before()` sets the plugin stacks before the API Platform helper boots the kernel.
 */
class AgenticCommerceMcpHelper extends Module
{
    use ApiRequestHelperTrait;
    use ConfigHelperTrait;
    use DependencyHelperTrait;

    public const string MCP_PATH = '/mcp';

    public const string PROTOCOL_VERSION = '2026-07-28';

    public const string METHOD_TOOLS_CALL = 'tools/call';

    public const string KEY_STATUS = 'status';

    public const string KEY_OK = 'ok';

    public const string KEY_DATA = 'data';

    public const string KEY_ERROR = 'error';

    protected const string REQUEST_HOST = 'glue-storefront.eu.spryker.local';

    protected const string JSON_RPC_VERSION = '2.0';

    protected const string META_DATA_KEY_CURRENCY = 'currency';

    protected const string META_DATA_KEY_STORE = 'store';

    protected const string META_DATA_KEY_LOCALE = 'locale';

    protected const int JSON_RPC_REQUEST_ID = 1;

    protected const string HEADER_CONTENT_TYPE = 'Content-Type';

    protected const string HEADER_ACCEPT = 'Accept';

    protected const string HEADER_PROTOCOL_VERSION = 'MCP-Protocol-Version';

    protected const string HEADER_METHOD = 'Mcp-Method';

    protected const string HEADER_NAME = 'Mcp-Name';

    protected const string MEDIA_TYPE_JSON = 'application/json';

    protected const string MEDIA_TYPE_EVENT_STREAM = 'text/event-stream';

    protected const string META_PROTOCOL_VERSION = 'io.modelcontextprotocol/protocolVersion';

    protected const string META_CLIENT_INFO = 'io.modelcontextprotocol/clientInfo';

    protected const string META_CLIENT_CAPABILITIES = 'io.modelcontextprotocol/clientCapabilities';

    protected const string CLIENT_NAME = 'test';

    protected const string CLIENT_VERSION = '1';

    protected const string KEY_RESULT = 'result';

    protected const string KEY_STRUCTURED_CONTENT = 'structuredContent';

    protected const string KEY_IS_ERROR = 'isError';

    protected ?Response $lastToolResponse = null;

    public function _before(TestInterface $test): void
    {
        parent::_before($test);

        $this->wirePluginStacks();
        // The MCP endpoint's DNS rebinding protection accepts only the configured host, which the host lane leaves empty.
        $this->getConfigHelper()->setConfig(GlueStorefrontApiApplicationConstants::GLUE_STOREFRONT_API_HOST, static::REQUEST_HOST);
    }

    public function _after(TestInterface $test): void
    {
        $this->lastToolResponse = null;

        parent::_after($test);
    }

    public function getGlueStorefrontUrl(string $path): string
    {
        return AgenticCommerceContextHelper::ISSUER . $path;
    }

    public function getIssuer(): string
    {
        return AgenticCommerceContextHelper::ISSUER;
    }

    /**
     * @param array<string, mixed> $arguments
     */
    public function callMcpTool(string $toolName, array $arguments = []): Response
    {
        $params = ['name' => $toolName, '_meta' => $this->buildMeta()];

        if ($arguments !== []) {
            $params['arguments'] = $arguments;
        }

        $this->lastToolResponse = $this->handleApiRequest(
            'POST',
            static::MCP_PATH,
            json_encode([
                'jsonrpc' => static::JSON_RPC_VERSION,
                'id' => static::JSON_RPC_REQUEST_ID,
                'method' => static::METHOD_TOOLS_CALL,
                'params' => $params,
            ], JSON_THROW_ON_ERROR),
            [
                static::HEADER_CONTENT_TYPE => static::MEDIA_TYPE_JSON,
                static::HEADER_ACCEPT => static::MEDIA_TYPE_JSON . ', ' . static::MEDIA_TYPE_EVENT_STREAM,
                static::HEADER_PROTOCOL_VERSION => static::PROTOCOL_VERSION,
                static::HEADER_METHOD => static::METHOD_TOOLS_CALL,
                static::HEADER_NAME => $toolName,
            ],
        );

        return $this->lastToolResponse;
    }

    /**
     * Reads a key of the structured content of the last tool result: `status`, `ok`, `data` or `error`.
     */
    public function grabToolResult(string $key): mixed
    {
        $structuredContent = $this->decodeLastToolResponse()[static::KEY_RESULT][static::KEY_STRUCTURED_CONTENT] ?? null;

        if (!is_array($structuredContent) || !array_key_exists($key, $structuredContent)) {
            $this->fail(sprintf('The tool answered without "structuredContent.%s": %s', $key, (string)$this->lastToolResponse?->getContent()));
        }

        return $structuredContent[$key];
    }

    public function grabToolResultIsError(): bool
    {
        return (bool)($this->decodeLastToolResponse()[static::KEY_RESULT][static::KEY_IS_ERROR] ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    protected function decodeLastToolResponse(): array
    {
        if ($this->lastToolResponse === null) {
            $this->fail('No MCP tool was called in this test.');
        }

        return json_decode((string)$this->lastToolResponse->getContent(), true, flags: JSON_THROW_ON_ERROR);
    }

    /**
     * @return array<string, mixed>
     */
    protected function buildMeta(): array
    {
        return [
            static::META_PROTOCOL_VERSION => static::PROTOCOL_VERSION,
            static::META_CLIENT_INFO => ['name' => static::CLIENT_NAME, 'version' => static::CLIENT_VERSION],
            static::META_CLIENT_CAPABILITIES => (object)[],
        ];
    }

    protected function wirePluginStacks(): void
    {
        $dependencyHelper = $this->getDependencyHelper();
        $dependencyHelper->setDependency(ServiceAgenticCommerceDependencyProvider::PLUGINS_AGENTIC_COMMERCE_PROTECTED_RESOURCE_PROVIDER, [
            new PrincipalAgenticCommerceProtectedResourceProviderPlugin(),
            new McpAgenticCommerceProtectedResourceProviderPlugin(),
        ]);
        $dependencyHelper->setDependency(ServiceAgenticCommerceDependencyProvider::PLUGINS_AGENTIC_COMMERCE_MCP_TOOL_SCOPE_PROVIDER, [
            new CommerceAgenticCommerceMcpToolScopeProviderPlugin(),
        ]);
        $dependencyHelper->setDependency(ZedAgenticCommerceDependencyProvider::PLUGINS_AGENTIC_COMMERCE_SCOPE_PROVIDER, [
            new AgenticCommercePrincipalScopeProviderPlugin(),
            new AgenticCommerceCatalogScopeProviderPlugin(),
            new AgenticCommerceCompanyScopeProviderPlugin(),
            new AgenticCommerceCartScopeProviderPlugin(),
            new AgenticCommerceOrderScopeProviderPlugin(),
        ]);
        $dependencyHelper->setDependency(ZedAgenticCommerceDependencyProvider::PLUGINS_AGENTIC_COMMERCE_PRINCIPAL_RESOLVER, [
            new AgenticCommerceCompanyUserPrincipalResolverPlugin(),
            new AgenticCommerceCustomerPrincipalResolverPlugin(),
        ]);
        $this->wireFeaturePluginStacks();
    }

    protected function wireFeaturePluginStacks(): void
    {
        $dependencyHelper = $this->getDependencyHelper();
        $dependencyHelper->setDependency(ZedOauthDependencyProvider::PLUGINS_OAUTH_REQUEST_GRANT_TYPE_CONFIGURATION_PROVIDER, [
            new CustomerPasswordOauthRequestGrantTypeConfigurationProviderPlugin(),
            new AgenticCommerceAuthorizationCodeOauthRequestGrantTypeConfigurationProviderPlugin(),
            new AgenticCommerceRefreshTokenOauthRequestGrantTypeConfigurationProviderPlugin(),
        ]);
        $dependencyHelper->setDependency(ZedOauthDependencyProvider::PLUGINS_OAUTH_GRANT_TYPE_BUILDER, [
            new AgenticCommerceAuthorizationCodeOauthGrantTypeBuilderPlugin(),
            new AgenticCommerceRefreshTokenOauthGrantTypeBuilderPlugin(),
        ]);
        $dependencyHelper->setDependency(ClientOauthDependencyProvider::PLUGINS_ACCESS_TOKEN_VALIDATOR, [
            new AgenticCommerceTokenRejectingAccessTokenValidatorPlugin(),
        ]);
        $dependencyHelper->setDependency(OauthApiDependencyProvider::PLUGINS_ACCESS_TOKEN_VALIDATION_EXCLUDED_PATH_PATTERN_PROVIDER, [
            ...$this->getCorePlugins(OauthApiDependencyProvider::class, 'getAccessTokenValidationExcludedPathPatternProviderPlugins'),
            new AgenticCommerceAccessTokenValidationExcludedPathPatternProviderPlugin(),
        ]);
        $dependencyHelper->setDependency(ZedRequestDependencyProvider::META_DATA_PROVIDER_PLUGINS, [
            static::META_DATA_KEY_CURRENCY => new ZedRequestMetaDataProviderPlugin(),
            static::META_DATA_KEY_STORE => new StoreMetaDataProviderPlugin(),
            static::META_DATA_KEY_LOCALE => new LocaleMetaDataProviderPlugin(),
            AgenticCommerceZedRequestMetaDataProviderPlugin::META_DATA_KEY => new AgenticCommerceZedRequestMetaDataProviderPlugin(),
            AgenticCommerceActingCompanyUserZedRequestMetaDataProviderPlugin::META_DATA_KEY => new AgenticCommerceActingCompanyUserZedRequestMetaDataProviderPlugin(),
        ]);
        $dependencyHelper->setDependency(ApplicationDependencyProvider::PLUGINS_BACKEND_GATEWAY_APPLICATION, [
            new AgenticCommerceBackendGatewayApplicationPlugin(),
        ]);
    }

    /**
     * @return array<mixed>
     */
    protected function getCorePlugins(string $dependencyProviderClassName, string $methodName): array
    {
        return (new ReflectionMethod($dependencyProviderClassName, $methodName))->invoke(new $dependencyProviderClassName());
    }
}
