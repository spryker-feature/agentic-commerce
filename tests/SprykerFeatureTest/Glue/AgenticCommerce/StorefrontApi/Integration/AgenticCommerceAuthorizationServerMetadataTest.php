<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeatureTest\Glue\AgenticCommerce\StorefrontApi\Integration;

use Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation;
use SprykerFeature\Shared\AgenticCommerce\AgenticCommerceConstants;
use SprykerFeatureTest\Client\AgenticCommerce\Helper\AgenticCommerceClientTokenHelper;
use SprykerFeatureTest\Glue\AgenticCommerce\StorefrontApi\AgenticCommerceApiIntegrationTester;
use SprykerTest\ApiPlatform\Test\StorefrontApiTestCase;
use Symfony\Component\HttpFoundation\Response;

/**
 * The rendered RFC 8414 (OAuth 2.0 Authorization Server Metadata) document on the Glue storefront, the issuer, for the
 * two ways a client registers itself: a Client ID Metadata Document (CIMD) and Dynamic Client Registration (DCR).
 *
 * Auto-generated group annotations
 *
 * @group SprykerFeatureTest
 * @group Glue
 * @group AgenticCommerce
 * @group StorefrontApi
 * @group Integration
 * @group AgenticCommerceAuthorizationServerMetadataTest
 * Add your own group annotations below this line
 */
class AgenticCommerceAuthorizationServerMetadataTest extends StorefrontApiTestCase
{
    protected const string METADATA_PATH = '/.well-known/oauth-authorization-server';

    protected const string ISSUER = AgenticCommerceClientTokenHelper::ISSUER;

    protected const string YVES_AUTHORIZATION_ENDPOINT = 'http://yves.eu.spryker.local/connect/authorize';

    protected const string REGISTRATION_ENDPOINT = self::ISSUER . '/oauth/register';

    protected const string KEY_CLIENT_ID_METADATA_DOCUMENT_SUPPORTED = 'client_id_metadata_document_supported';

    protected const string KEY_REGISTRATION_ENDPOINT = 'registration_endpoint';

    protected const array PROTOCOL_HEADERS = ['Accept' => 'application/json'];

    protected AgenticCommerceApiIntegrationTester $tester;

    protected function _before(): void
    {
        parent::_before();

        $this->tester->configureDelegatedAccessTokenValidation();
        $this->tester->setConfig(AgenticCommerceConstants::AUTHORIZATION_ENDPOINT, static::YVES_AUTHORIZATION_ENDPOINT);
    }

    #[CoversApiOperation('GET', '/.well-known/oauth-authorization-server')]
    public function testGivenBothRegistrationPathsEnabledWhenTheGlueMetadataIsRequestedThenItAdvertisesThemAndTheYvesAuthorizationEndpoint(): void
    {
        // Arrange
        $this->tester->setConfig(AgenticCommerceConstants::CLIENT_ID_METADATA_DOCUMENT_ENABLED, true);
        $this->tester->setConfig(AgenticCommerceConstants::DYNAMIC_CLIENT_REGISTRATION_ENABLED, true);

        // Act
        $response = $this->tester->handleApiRequest('GET', static::METADATA_PATH, null, static::PROTOCOL_HEADERS);

        // Assert
        $this->assertSame(Response::HTTP_OK, $response->getStatusCode());
        $metadata = $this->tester->decodeJson($response);
        $this->assertSame(static::ISSUER, $metadata['issuer']);
        $this->assertTrue($metadata[static::KEY_CLIENT_ID_METADATA_DOCUMENT_SUPPORTED]);
        $this->assertSame(static::REGISTRATION_ENDPOINT, $metadata[static::KEY_REGISTRATION_ENDPOINT]);
        $this->assertStringEndsWith('/connect/authorize', $metadata['authorization_endpoint']);
    }

    #[CoversApiOperation('GET', '/.well-known/oauth-authorization-server')]
    public function testGivenOnlyClientMetadataDocumentsEnabledWhenTheGlueMetadataIsRequestedThenItAdvertisesThemAndNoRegistrationEndpoint(): void
    {
        // Arrange
        $this->tester->setConfig(AgenticCommerceConstants::CLIENT_ID_METADATA_DOCUMENT_ENABLED, true);
        $this->tester->setConfig(AgenticCommerceConstants::DYNAMIC_CLIENT_REGISTRATION_ENABLED, false);

        // Act
        $response = $this->tester->handleApiRequest('GET', static::METADATA_PATH, null, static::PROTOCOL_HEADERS);

        // Assert
        $this->assertSame(Response::HTTP_OK, $response->getStatusCode());
        $metadata = $this->tester->decodeJson($response);
        $this->assertTrue($metadata[static::KEY_CLIENT_ID_METADATA_DOCUMENT_SUPPORTED]);
        $this->assertArrayNotHasKey(static::KEY_REGISTRATION_ENDPOINT, $metadata);
    }

    #[CoversApiOperation('GET', '/.well-known/oauth-authorization-server')]
    public function testGivenOnlyDynamicRegistrationEnabledWhenTheGlueMetadataIsRequestedThenItAdvertisesTheRegistrationEndpointAndNoClientMetadataDocumentSupport(): void
    {
        // Arrange
        $this->tester->setConfig(AgenticCommerceConstants::CLIENT_ID_METADATA_DOCUMENT_ENABLED, false);
        $this->tester->setConfig(AgenticCommerceConstants::DYNAMIC_CLIENT_REGISTRATION_ENABLED, true);

        // Act
        $response = $this->tester->handleApiRequest('GET', static::METADATA_PATH, null, static::PROTOCOL_HEADERS);

        // Assert
        $this->assertSame(Response::HTTP_OK, $response->getStatusCode());
        $metadata = $this->tester->decodeJson($response);
        $this->assertSame(static::REGISTRATION_ENDPOINT, $metadata[static::KEY_REGISTRATION_ENDPOINT]);
        $this->assertArrayNotHasKey(static::KEY_CLIENT_ID_METADATA_DOCUMENT_SUPPORTED, $metadata);
    }

    #[CoversApiOperation('GET', '/.well-known/oauth-authorization-server')]
    public function testGivenBothRegistrationPathsDisabledWhenTheGlueMetadataIsRequestedThenNeitherKeyIsRendered(): void
    {
        // Arrange
        $this->tester->setConfig(AgenticCommerceConstants::CLIENT_ID_METADATA_DOCUMENT_ENABLED, false);
        $this->tester->setConfig(AgenticCommerceConstants::DYNAMIC_CLIENT_REGISTRATION_ENABLED, false);

        // Act
        $response = $this->tester->handleApiRequest('GET', static::METADATA_PATH, null, static::PROTOCOL_HEADERS);

        // Assert
        $this->assertSame(Response::HTTP_OK, $response->getStatusCode());
        $metadata = $this->tester->decodeJson($response);
        $this->assertArrayNotHasKey(static::KEY_CLIENT_ID_METADATA_DOCUMENT_SUPPORTED, $metadata);
        $this->assertArrayNotHasKey(static::KEY_REGISTRATION_ENDPOINT, $metadata);
    }
}
