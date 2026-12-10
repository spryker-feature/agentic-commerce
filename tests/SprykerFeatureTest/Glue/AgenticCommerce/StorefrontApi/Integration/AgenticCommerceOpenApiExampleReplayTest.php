<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeatureTest\Glue\AgenticCommerce\StorefrontApi\Integration;

use Spryker\ApiPlatform\Contract\Attribute\ReplaysOpenApiExamples;
use Spryker\ApiPlatform\Contract\Coverage\ApiOperation;
use Spryker\ApiPlatform\Contract\Replay\OpenApiExampleReplayContext;
use SprykerFeatureTest\Glue\AgenticCommerce\StorefrontApi\AgenticCommerceApiIntegrationTester;
use SprykerTest\ApiPlatform\Test\AbstractOpenApiExampleReplayTestCase;

/**
 * Replays the generated OpenAPI example of every operation of the OAuth endpoints, the metadata documents and the principal
 * resource without a token: the answer is a client error, never a server error. The tool operations are not replayed,
 * because they are callable only on `/mcp`.
 *
 * Auto-generated group annotations
 *
 * @group SprykerFeatureTest
 * @group Glue
 * @group AgenticCommerce
 * @group StorefrontApi
 * @group Integration
 * @group AgenticCommerceOpenApiExampleReplayTest
 * Add your own group annotations below this line
 */
#[ReplaysOpenApiExamples(
    'agentic-commerce-principals',
    'agentic-commerce-tools',
    'oauth-authorization-server-metadata',
    'oauth-protected-resource-metadata',
    'oauth-registrations',
    'oauth-revocations',
    'oauth-tokens',
)]
class AgenticCommerceOpenApiExampleReplayTest extends AbstractOpenApiExampleReplayTestCase
{
    protected const string URI_PREFIX_TOOLS = '/agentic-commerce/tools/';

    protected const string SKIP_REASON_TOOL = 'A tool is callable only through the MCP endpoint /mcp; a direct call of its route is covered by AgenticCommerceToolRouteTest.';

    protected const string URI_TEMPLATE_PROTECTED_RESOURCE_METADATA = '/.well-known/oauth-protected-resource/{resourcePath}';

    protected const string URI_VARIABLE_RESOURCE_PATH = 'resourcePath';

    protected const string RESOURCE_PATH_MCP = 'mcp';

    protected AgenticCommerceApiIntegrationTester $tester;

    protected function createReplayContext(ApiOperation $operation): OpenApiExampleReplayContext
    {
        if (str_starts_with($operation->uriTemplate, static::URI_PREFIX_TOOLS)) {
            return OpenApiExampleReplayContext::skip(static::SKIP_REASON_TOOL);
        }

        if ($operation->uriTemplate === static::URI_TEMPLATE_PROTECTED_RESOURCE_METADATA) {
            return new OpenApiExampleReplayContext([static::URI_VARIABLE_RESOURCE_PATH => static::RESOURCE_PATH_MCP]);
        }

        return new OpenApiExampleReplayContext();
    }
}
