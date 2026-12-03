<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeature\Zed\AgenticCommerce\Business\Token;

use Generated\Shared\Transfer\AgenticCommerceConsentRevocationRequestTransfer;
use Generated\Shared\Transfer\AgenticCommerceConsentTransfer;
use SprykerFeature\Shared\AgenticCommerce\AgenticCommerceConfig as SharedAgenticCommerceConfig;
use SprykerFeature\Zed\AgenticCommerce\Business\Consent\ConsentRevokerInterface;

class TokenConsentRevoker implements TokenConsentRevokerInterface
{
    public function __construct(protected ConsentRevokerInterface $consentRevoker)
    {
    }

    public function revokeConsentOnCodeReplay(string $consentUuid): void
    {
        $this->revokeConsent($consentUuid, SharedAgenticCommerceConfig::CONSENT_REVOKED_BY_SYSTEM_CODE_REPLAY);
    }

    public function revokeConsentOnRefreshTokenReuse(AgenticCommerceConsentTransfer $agenticCommerceConsentTransfer): void
    {
        $this->revokeConsent($agenticCommerceConsentTransfer->getUuidOrFail(), SharedAgenticCommerceConfig::CONSENT_REVOKED_BY_SYSTEM_REUSE_DETECTED);
    }

    public function revokeConsentOfInactivePrincipal(AgenticCommerceConsentTransfer $agenticCommerceConsentTransfer): void
    {
        $this->revokeConsent($agenticCommerceConsentTransfer->getUuidOrFail(), SharedAgenticCommerceConfig::CONSENT_REVOKED_BY_SYSTEM_PRINCIPAL_INACTIVE);
    }

    protected function revokeConsent(string $consentUuid, string $revokedBy): void
    {
        $this->consentRevoker->revokeAgenticCommerceConsentsBySystem(
            (new AgenticCommerceConsentRevocationRequestTransfer())
                ->addConsentUuid($consentUuid)
                ->setRevokedBy($revokedBy),
        );
    }
}
