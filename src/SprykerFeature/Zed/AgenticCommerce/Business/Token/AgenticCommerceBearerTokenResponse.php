<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeature\Zed\AgenticCommerce\Business\Token;

use League\OAuth2\Server\Entities\AccessTokenEntityInterface;
use League\OAuth2\Server\Entities\ScopeEntityInterface;
use League\OAuth2\Server\ResponseTypes\BearerTokenResponse;
use SprykerFeature\Service\AgenticCommerce\AgenticCommerceServiceInterface;
use SprykerFeature\Shared\AgenticCommerce\AgenticCommerceConfig as SharedAgenticCommerceConfig;
use SprykerFeature\Zed\AgenticCommerce\Business\Token\League\AgenticCommerceAccessTokenEntity;

class AgenticCommerceBearerTokenResponse extends BearerTokenResponse
{
    protected const string RESPONSE_PARAMETER_SCOPE = 'scope';

    protected const string RESPONSE_PARAMETER_AUTHORIZATION_DETAILS = 'authorization_details';

    public function __construct(protected AgenticCommerceServiceInterface $agenticCommerceService)
    {
    }

    protected function encrypt(mixed $unencryptedData): string
    {
        $refreshTokenPayload = json_decode((string)$unencryptedData, true, flags: JSON_THROW_ON_ERROR);
        $refreshTokenPayload[SharedAgenticCommerceConfig::AUTHORIZATION_CODE_PAYLOAD_KEY_RESOURCE] = $this->accessToken instanceof AgenticCommerceAccessTokenEntity ? $this->accessToken->getAudience() : '';

        return parent::encrypt(json_encode($refreshTokenPayload, JSON_THROW_ON_ERROR));
    }

    /**
     * @return array<string, mixed>
     */
    protected function getExtraParams(AccessTokenEntityInterface $accessToken): array
    {
        $consentedScopes = array_filter(
            array_map(static fn (ScopeEntityInterface $scopeEntity): string => $scopeEntity->getIdentifier(), $accessToken->getScopes()),
            fn (string $scope): bool => $this->agenticCommerceService->isDelegatedAccessScope($scope),
        );

        $extraParams = [static::RESPONSE_PARAMETER_SCOPE => implode(SharedAgenticCommerceConfig::SCOPE_DELIMITER, $consentedScopes)];

        if ($accessToken instanceof AgenticCommerceAccessTokenEntity && $accessToken->getAuthorizationDetails() !== []) {
            $extraParams[static::RESPONSE_PARAMETER_AUTHORIZATION_DETAILS] = $accessToken->getAuthorizationDetails();
        }

        return $extraParams;
    }
}
