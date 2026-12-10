<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeature\Glue\AgenticCommerce\Api\Storefront\Mapper;

use SprykerFeature\Glue\AgenticCommerce\Security\AgenticCommerceDelegatedIdentity;

class AgenticCommercePrincipalResourceMapper implements AgenticCommercePrincipalResourceMapperInterface
{
    /**
     * @return array<string, mixed>
     */
    public function mapAgenticCommerceDelegatedIdentityToResourceData(AgenticCommerceDelegatedIdentity $agenticCommerceDelegatedIdentity): array
    {
        $agenticCommerceAccessTokenTransfer = $agenticCommerceDelegatedIdentity->getAgenticCommerceAccessToken();
        $agenticCommerceConsentTransfer = $agenticCommerceDelegatedIdentity->getAgenticCommerceConsent();

        return [
            'consent' => $agenticCommerceAccessTokenTransfer->getConsentUuid(),
            'clientId' => $agenticCommerceAccessTokenTransfer->getClientId(),
            'principalType' => $agenticCommerceConsentTransfer->getPrincipalType(),
            'principalReference' => $agenticCommerceConsentTransfer->getPrincipalReference(),
            'scopes' => $agenticCommerceDelegatedIdentity->getEffectiveScopes(),
            'roles' => array_values($agenticCommerceDelegatedIdentity->getRoles()),
            'store' => $agenticCommerceAccessTokenTransfer->getStoreName(),
        ];
    }
}
