<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeature\Zed\AgenticCommerce\Business\Token;

use Generated\Shared\Transfer\AgenticCommerceConsentTransfer;
use League\OAuth2\Server\Exception\OAuthServerException;
use Spryker\Zed\Kernel\Persistence\EntityManager\TransactionTrait;
use SprykerFeature\Shared\AgenticCommerce\AgenticCommerceConfig as SharedAgenticCommerceConfig;
use SprykerFeature\Zed\AgenticCommerce\AgenticCommerceConfig;
use SprykerFeature\Zed\AgenticCommerce\Business\Consent\ConsentCacheInvalidatorInterface;
use SprykerFeature\Zed\AgenticCommerce\Business\Consent\ConsentConstraintReaderInterface;
use SprykerFeature\Zed\AgenticCommerce\Business\Consent\ConsentConstraintWriterInterface;
use SprykerFeature\Zed\AgenticCommerce\Business\Consent\ConsentEventWriterInterface;
use SprykerFeature\Zed\AgenticCommerce\Business\Consent\ScopeNarrowerInterface;
use SprykerFeature\Zed\AgenticCommerce\Persistence\AgenticCommerceEntityManagerInterface;

class RefreshTokenScopeResolver implements RefreshTokenScopeResolverInterface
{
    use TransactionTrait;

    public function __construct(
        protected ScopeNarrowerInterface $scopeNarrower,
        protected ConsentEventWriterInterface $consentEventWriter,
        protected AgenticCommerceEntityManagerInterface $agenticCommerceEntityManager,
        protected ConsentConstraintWriterInterface $consentConstraintWriter,
        protected ConsentConstraintReaderInterface $consentConstraintReader,
        protected ConsentCacheInvalidatorInterface $consentCacheInvalidator,
        protected AgenticCommerceConfig $agenticCommerceConfig
    ) {
    }

    /**
     * @param list<string> $requestedScopes
     *
     * @throws \League\OAuth2\Server\Exception\OAuthServerException
     *
     * @return list<string>
     */
    public function resolveTokenScopes(array $requestedScopes, AgenticCommerceConsentTransfer $agenticCommerceConsentTransfer): array
    {
        $heldScopes = array_values($agenticCommerceConsentTransfer->getGrantedScopes());
        $narrowedConsentScopes = $this->narrowConsentScopes($agenticCommerceConsentTransfer);

        $tokenScopes = $requestedScopes === []
            ? $narrowedConsentScopes
            : $this->intersectRequestedScopes($requestedScopes, $heldScopes, $narrowedConsentScopes, $agenticCommerceConsentTransfer);

        if ($tokenScopes === []) {
            throw OAuthServerException::invalidScope(implode(SharedAgenticCommerceConfig::SCOPE_DELIMITER, $requestedScopes));
        }

        return $tokenScopes;
    }

    /**
     * @param list<string> $requestedScopes
     * @param list<string> $heldScopes
     * @param list<string> $narrowedConsentScopes
     *
     * @throws \League\OAuth2\Server\Exception\OAuthServerException
     *
     * @return list<string>
     */
    protected function intersectRequestedScopes(
        array $requestedScopes,
        array $heldScopes,
        array $narrowedConsentScopes,
        AgenticCommerceConsentTransfer $agenticCommerceConsentTransfer
    ): array {
        $widenedScopes = array_diff(
            $requestedScopes,
            $heldScopes,
            $this->agenticCommerceConfig->getIdentityScopes($agenticCommerceConsentTransfer->getPrincipalTypeOrFail()),
        );

        if ($widenedScopes !== []) {
            throw OAuthServerException::invalidScope(implode(SharedAgenticCommerceConfig::SCOPE_DELIMITER, $widenedScopes));
        }

        return array_values(array_intersect($narrowedConsentScopes, $requestedScopes));
    }

    /**
     * @throws \League\OAuth2\Server\Exception\OAuthServerException
     *
     * @return list<string>
     */
    protected function narrowConsentScopes(AgenticCommerceConsentTransfer $agenticCommerceConsentTransfer): array
    {
        $heldScopes = array_values($agenticCommerceConsentTransfer->getGrantedScopes());
        $narrowedConsentScopes = $this->scopeNarrower->narrow($agenticCommerceConsentTransfer->getPrincipalOrFail(), $heldScopes);

        if (array_diff($heldScopes, $narrowedConsentScopes) === []) {
            return $heldScopes;
        }

        if ($narrowedConsentScopes === []) {
            throw OAuthServerException::invalidScope(implode(SharedAgenticCommerceConfig::SCOPE_DELIMITER, $heldScopes));
        }

        $this->getTransactionHandler()->handleTransaction(function () use ($agenticCommerceConsentTransfer, $narrowedConsentScopes): void {
            $idAgenticCommerceConsent = $agenticCommerceConsentTransfer->getIdAgenticCommerceConsentOrFail();

            $this->agenticCommerceEntityManager->updateAgenticCommerceConsentGrantedScopes($idAgenticCommerceConsent, $narrowedConsentScopes);
            $this->consentConstraintWriter->deleteInapplicableConsentConstraints($agenticCommerceConsentTransfer, $narrowedConsentScopes);
            $this->consentEventWriter->write(
                $idAgenticCommerceConsent,
                SharedAgenticCommerceConfig::CONSENT_EVENT_SCOPES_NARROWED,
                SharedAgenticCommerceConfig::CONSENT_ACTOR_SYSTEM_SCOPE_FILTER,
                $narrowedConsentScopes,
                constraintTransfers: $this->consentConstraintReader->getConsentConstraintsByIdConsent($idAgenticCommerceConsent),
            );
        });

        $this->consentCacheInvalidator->invalidateConsents([$agenticCommerceConsentTransfer]);

        return $narrowedConsentScopes;
    }
}
