# AgenticCommerce Module
[![Latest Stable Version](https://poser.pugx.org/spryker-feature/agentic-commerce/v/stable.svg)](https://packagist.org/packages/spryker-feature/agentic-commerce)
[![Minimum PHP Version](https://img.shields.io/badge/php-%3E%3D%208.3-8892BF.svg)](https://php.net/)

Lets an AI assistant act for a customer or a company user of the shop. The customer gives the assistant delegated access, and the assistant then gets a short-lived access token. With this token the assistant calls tools on the MCP (Model Context Protocol) endpoint `/mcp` of the Glue storefront.

This page describes the Glue storefront part: the OAuth endpoints, the protected resources and the seven tools. The consent page, the client registration and the other parts of the feature have their own documentation.

## Installation

```
composer require spryker-feature/agentic-commerce
```

The Glue storefront needs `spryker/api-platform`. Without it the resources of this module are never found. The MCP server must be switched on in the project (`api_platform.mcp` and the `mcp` package with the server path `/mcp`, as the Suite does in `config/GlueStorefront/packages`).

## Terms

- OAuth (Open Authorization) 2.0 is the protocol the assistant uses to get a token. PKCE (Proof Key for Code Exchange, RFC 7636) binds an authorization code to the client that asked for it. Only the `S256` method is accepted.
- A client is the third-party application of the assistant. A consent is the approval of one client by a customer, for a set of scopes, one principal and one store.
- A principal is the account the client acts for: the customer, or one of the customer's company users.
- A scope is one permission written as `area:action`, for example `catalog:read`. A token holds only the scopes the customer allowed.
- A protected resource is a set of Glue storefront paths that only a delegated access token reaches. The issuer is the base URL of the Glue storefront.

## What this module provides

### OAuth endpoints and documents

| Endpoint | Purpose |
|---|---|
| `POST /oauth/token` | Gives an access token and a refresh token for an authorization code (grant `authorization_code`, with PKCE and the `resource` parameter), or for a refresh token (grant `refresh_token`). A refresh token works once; a new one comes with each refresh. |
| `POST /oauth/revoke` | Revokes a refresh token and the consent behind it (RFC 7009). |
| `POST /oauth/register` | Dynamic client registration (RFC 7591). It answers `404` until `DYNAMIC_CLIENT_REGISTRATION_ENABLED` is `true`. |
| `GET /.well-known/oauth-authorization-server` | Authorization server metadata (RFC 8414). |
| `GET /.well-known/oauth-protected-resource/{resource path}` | Protected resource metadata (RFC 9728), for example `/.well-known/oauth-protected-resource/mcp`. |
| `GET /agentic-commerce/principals` | The consent, client, principal, scopes and roles of the calling token. Needs the scope `agentic-commerce:principal-read`. |

All of them answer `404` until `ISSUER`, `AUTHORIZATION_ENDPOINT` and `PUBLIC_KEY` are set. Delegated access tokens and storefront tokens are signed with different keys, so neither works in place of the other.

A request to a protected resource without a valid delegated access token answers `401` with a `WWW-Authenticate` challenge that names the protected resource metadata URL. A token that does not hold the needed scope answers `403` with the error `insufficient_scope` and the missing scope in the challenge.

### Tools on `/mcp`

`/mcp` is a protected resource. Only a delegated access token for the resource `MCP_RESOURCE_URI` reaches it. The endpoint speaks the stateless MCP protocol `2026-07-28`: every request carries the `MCP-Protocol-Version` header and the protocol version in `_meta`, and a request of an older protocol answers `400`. A JSON-RPC batch answers `400`.

The module adds seven tools. Six only read data, and `update_cart` changes a cart. Tool names are in snake case and tool arguments are in camel case.

| Tool | Scope | Arguments | Result |
|---|---|---|---|
| `search_products` | `catalog:read` | `query`, `limit` (1 to 20, default 10) | Abstract products with name, SKU and price |
| `get_product` | `catalog:read` | `sku` (required) | One abstract product with prices and availability |
| `get_company_context` | `company:read` | none | The company, the business unit and its addresses of the company user |
| `get_cart` | `cart:read` | `cartUuid` (optional) | One cart with its lines, or all carts of the principal |
| `update_cart` | `cart:write` | `cartUuid` and `etag` (required), `items`, `removeSkus` | The cart after the change, with its new `etag` |
| `get_order` | `order:read` | `orderReference` (required) | One order with its lines and totals |
| `get_cart_handoff_link` | `cart:write` | `cartUuid` (required) | A link that opens the cart in the shop, and when the link ends |

A tool never reads shop data on its own. It calls the existing Storefront API operation for the principal in the same process, so prices and carts stay in one place, and the principal sees only what it owns. A cart or an order of another customer answers `404`. An identifier with a path or other unsafe characters answers `400`.

The result is in `structuredContent` with these keys:

- `tool`: the name of the tool.
- `status`: the HTTP status of the result: `200` on success, `400` for an invalid argument, `404` when the principal has no such product, cart or order, `412` when `update_cart` finds the cart changed since its `etag` or busy (read it again with `get_cart` and retry), `422` when the tool refuses the call, for example because the consent is no longer active. Any other status comes from the storefront call the tool made.
- `ok`: `true` when the tool succeeded.
- `data`: the result of the tool, cut down to what an assistant needs. When `ok` is `false` it holds the errors of the storefront call, for `update_cart` the current cart with its `etag`, or nothing.
- `error`: the code of the error when `ok` is `false`, otherwise `null`.

When `ok` is `false`, the MCP result has `isError: true`.

#### Scopes

| Scope | What the client may do |
|---|---|
| `catalog:read` | Search and read products and prices |
| `company:read` | Read the company context |
| `cart:read` | Read carts |
| `cart:write` | Add products to a cart and remove them, and get a link that opens the cart in the shop |
| `order:read` | Read orders |

A client's scope ceiling is stored when the client is created, and a consent keeps the scopes the customer granted. A client created before a scope existed, for example `order:read`, gets it only after the shop adds it to the client's ceiling with `updateAgenticCommerceClientScopeCeiling()` and the customer gives consent again.

Before the MCP server sees a `tools/call`, the module checks the scope of the tool. A token without the scope gets `403`. A tool that is not in the tool-to-scope map also gets `403`, so the check fails closed. Other methods, for example `initialize` and `tools/list`, pass. `CommerceAgenticCommerceMcpToolScopeProviderPlugin` (Service) holds the map.

`update_cart` needs the `etag` that `get_cart` returned for the cart, passed back as `etag`. A cart that changed since then is not changed: the result answers `412` and holds the current cart with its new `etag`. `items` is a list of objects with a `sku` and a positive integer `quantity`, and `removeSkus` is a list of SKUs. Both are optional, but one of them must be given.

The link of `get_cart_handoff_link` is `<Yves base URL>/agentic-commerce/cart-handoff/<token>`. It is valid for 15 minutes and works once. Add `AgenticCommerceRouteProviderPlugin` to the Yves router so the shop answers it.

#### The `GET` routes of the tools answer `401`

Each tool is also declared as a `GET` operation of the resource `agentic-commerce-tools`, because API Platform builds an MCP tool from an operation. These routes are not part of the API:

- `GET /agentic-commerce/tools/search-products`
- `GET /agentic-commerce/tools/get-product`
- `GET /agentic-commerce/tools/get-company-context`
- `GET /agentic-commerce/tools/get-cart`
- `GET /agentic-commerce/tools/update-cart`
- `GET /agentic-commerce/tools/get-order`
- `GET /agentic-commerce/tools/get-cart-handoff-link`

These routes are under no protected resource, so the firewall accepts no delegated access token there: every direct call answers `401`, also with a valid token for `/mcp`. The routes are not in the OpenAPI document, and their schema declares only the answer `401`.

## Configure

Set these `AgenticCommerceConstants` in `config/Shared/config_default.php`, and keep the keys out of the repository:

| Constant | Meaning |
|---|---|
| `ISSUER` | Base URL of the Glue storefront. The token endpoint, the revocation endpoint and the metadata documents follow from it. |
| `MCP_RESOURCE_URI` | The Glue storefront URL plus `/mcp`. The resource of the tools is not declared while it is empty. |
| `AUTHORIZATION_ENDPOINT` | Absolute URL of `/connect/authorize` on the Yves host. |
| `PRIVATE_KEY`, `PUBLIC_KEY` | Key pair in PEM (Privacy-Enhanced Mail) format that signs delegated access tokens. Create a key pair of its own for each environment. Only the demo shops, CI and local development reuse the storefront OAuth key pair. |
| `REFRESH_TOKEN_ENCRYPTION_KEY` | Key that encrypts refresh tokens. It must differ from the storefront `OauthConstants::ENCRYPTION_KEY`, also in the demo shops: otherwise the storefront refresh grant redeems a delegated access refresh token as a storefront token. Token issuing throws while they are equal. |
| `DYNAMIC_CLIENT_REGISTRATION_ENABLED` | Serves `POST /oauth/register`. Defaults to `false`. |

## Register the bundle and wire the project

A project registers `AgenticCommerceBundle` itself; the Suite does not do it for you. Without the bundle the firewall classes, the tools and the event subscribers are missing. Add it to `config/GlueStorefront/bundles.php`:

```php
SprykerFeature\Glue\AgenticCommerce\AgenticCommerceBundle::class => ['all' => true],
```

The resources in `resources/api/storefront/` are found as soon as the module is installed. Then wire these places:

- `config/GlueStorefront/packages/security.php`: add the `agentic_commerce` firewall before the `main` firewall. Register the user provider `agentic_commerce_provider` with `id(AgenticCommerceDelegatedIdentityProvider::class)` and give it to the firewall with `provider('agentic_commerce_provider')`. Select it with `requestMatcher(AgenticCommerceRequestMatcher::class)`, and use `AgenticCommerceAuthenticator`, `AgenticCommerceAuthenticationEntryPoint` and `AgenticCommerceAccessDeniedHandler`. Add the access control rule `AgenticCommerceConfig::PUBLIC_PROTOCOL_PATH_PATTERN` (public) and after it `requestMatcher(AgenticCommerceRequestMatcher::class)` (authenticated).
- `Pyz\Glue\OauthApi\OauthApiDependencyProvider::getAccessTokenValidationExcludedPathPatternProviderPlugins()`: add `AgenticCommerceAccessTokenValidationExcludedPathPatternProviderPlugin`. Without it the storefront token check runs on delegated access calls and every call answers `401`.
- `Pyz\Glue\GlueStorefrontApiApplication\GlueStorefrontApiApplicationDependencyProvider`: add `AgenticCommerceStoreApplicationPlugin`, which finds the store of a call from the token.
- `Pyz\Client\Oauth\OauthDependencyProvider::getAccessTokenValidatorPlugins()`: add `AgenticCommerceTokenRejectingAccessTokenValidatorPlugin`.
- `Pyz\Zed\Oauth\OauthDependencyProvider`: add `AgenticCommerceAuthorizationCodeOauthRequestGrantTypeConfigurationProviderPlugin` and `AgenticCommerceRefreshTokenOauthRequestGrantTypeConfigurationProviderPlugin`.
- `Pyz\Service\AgenticCommerce\AgenticCommerceDependencyProvider`: return `PrincipalAgenticCommerceProtectedResourceProviderPlugin` and `McpAgenticCommerceProtectedResourceProviderPlugin` from `getAgenticCommerceProtectedResourceProviderPlugins()`, and `CommerceAgenticCommerceMcpToolScopeProviderPlugin` from `getAgenticCommerceMcpToolScopeProviderPlugins()`.
- `Pyz\Zed\AgenticCommerce\AgenticCommerceDependencyProvider`: return `AgenticCommerceCustomerPrincipalResolverPlugin` (and for B2B `AgenticCommerceCompanyUserPrincipalResolverPlugin`) as principal resolvers. Return `AgenticCommercePrincipalScopeProviderPlugin`, `AgenticCommerceCatalogScopeProviderPlugin`, `AgenticCommerceCompanyScopeProviderPlugin`, `AgenticCommerceCartScopeProviderPlugin` and `AgenticCommerceOrderScopeProviderPlugin` as scope providers. With keys of its own, return `AgenticCommerceStorefrontKeySeparationTokenPreIssuePlugin` from `getAgenticCommerceTokenPreIssuePlugins()`: it refuses to issue tokens while the key pair equals the storefront OAuth key pair.

Then deploy:

```
composer dump-autoload
vendor/bin/console transfer:generate
GLUE_APPLICATION=GLUE_STOREFRONT vendor/bin/glue api:generate
GLUE_APPLICATION=GLUE_STOREFRONT vendor/bin/glue cache:clear
```

Import the glossary keys `agentic_commerce.scope.catalog.read`, `agentic_commerce.scope.company.read`, `agentic_commerce.scope.cart.read`, `agentic_commerce.scope.cart.write` and `agentic_commerce.scope.order.read` for the consent page.

## Tests

The Glue Storefront API suite is in `tests/SprykerFeatureTest/Glue/AgenticCommerce/StorefrontApi`. Its `ApiPlatformHelper` adds the bundle to the test kernel with the option `bundles`, as a project does in `bundles.php`. The tool tests call `/mcp` with a real delegated access token.

## Documentation

[Spryker Documentation](https://docs.spryker.com)
