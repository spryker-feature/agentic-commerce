<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeature\Zed\AgenticCommerce\Business\Token;

use DateInterval;
use Generated\Shared\Transfer\OauthAuthorizationCodeCollectionDeleteCriteriaTransfer;
use Generated\Shared\Transfer\OauthAuthorizationCodeConditionsTransfer;
use League\OAuth2\Server\CodeChallengeVerifiers\CodeChallengeVerifierInterface;
use League\OAuth2\Server\Entities\ClientEntityInterface;
use League\OAuth2\Server\Exception\OAuthServerException;
use League\OAuth2\Server\ResponseTypes\ResponseTypeInterface;
use LogicException;
use Psr\Http\Message\ServerRequestInterface;
use Spryker\Zed\OauthCodeFlow\Business\OauthCodeFlowFacadeInterface;
use SprykerFeature\Service\AgenticCommerce\AgenticCommerceServiceInterface;
use SprykerFeature\Shared\AgenticCommerce\AgenticCommerceConfig as SharedAgenticCommerceConfig;

class AgenticCommerceAuthorizationCodeGrantType extends AbstractAgenticCommerceGrantType
{
    protected const string REQUEST_PARAMETER_CODE = 'code';

    protected const string REQUEST_PARAMETER_REDIRECT_URI = 'redirect_uri';

    protected const string REQUEST_PARAMETER_CODE_VERIFIER = 'code_verifier';

    protected const string REQUEST_PARAMETER_RESOURCE = 'resource';

    protected const string REQUEST_PARAMETER_REQUEST_APPLICATION = 'request_application';

    /**
     * @uses \Spryker\Shared\OauthCodeFlow\OauthCodeFlowConfig::PAYLOAD_KEY_AUTH_CODE_ID
     */
    protected const string PAYLOAD_KEY_AUTH_CODE_ID = 'auth_code_id';

    /**
     * @uses \Spryker\Shared\OauthCodeFlow\OauthCodeFlowConfig::PAYLOAD_KEY_CLIENT_ID
     */
    protected const string PAYLOAD_KEY_CLIENT_ID = 'client_id';

    /**
     * @uses \Spryker\Shared\OauthCodeFlow\OauthCodeFlowConfig::PAYLOAD_KEY_REDIRECT_URI
     */
    protected const string PAYLOAD_KEY_REDIRECT_URI = 'redirect_uri';

    /**
     * @uses \Spryker\Shared\OauthCodeFlow\OauthCodeFlowConfig::PAYLOAD_KEY_EXPIRE_TIME
     */
    protected const string PAYLOAD_KEY_EXPIRE_TIME = 'expire_time';

    /**
     * @uses \Spryker\Shared\OauthCodeFlow\OauthCodeFlowConfig::PAYLOAD_KEY_CODE_CHALLENGE
     */
    protected const string PAYLOAD_KEY_CODE_CHALLENGE = 'code_challenge';

    /**
     * @uses \Spryker\Shared\OauthCodeFlow\OauthCodeFlowConfig::PAYLOAD_KEY_CODE_CHALLENGE_METHOD
     */
    protected const string PAYLOAD_KEY_CODE_CHALLENGE_METHOD = 'code_challenge_method';

    /**
     * @uses \Spryker\Shared\OauthCodeFlow\OauthCodeFlowConfig::PAYLOAD_KEY_APPLICATION_CONTEXT
     */
    protected const string PAYLOAD_KEY_APPLICATION_CONTEXT = 'applicationContext';

    protected const string CODE_VERIFIER_PATTERN = '/^[A-Za-z0-9\-._~]{43,128}$/';

    protected const string ERROR_MESSAGE_AUTHORIZATION_CODE_MALFORMED = 'Authorization code malformed';

    protected const string ERROR_MESSAGE_AUTHORIZATION_CODE_CONSUMED = 'Authorization code has been used or revoked';

    protected const string ERROR_MESSAGE_AUTHORIZATION_CODE_UNDECRYPTABLE = 'Cannot decrypt the authorization code';

    protected const string ERROR_MESSAGE_APPLICATION_MISMATCH = 'Authorization code was not issued to this application';

    protected const string ERROR_MESSAGE_AUTHORIZATION_CODE_EXPIRED = 'Authorization code has expired';

    protected const string ERROR_MESSAGE_CLIENT_MISMATCH = 'Authorization code was not issued to this client';

    protected const string ERROR_MESSAGE_REDIRECT_URI_MISMATCH = 'Invalid redirect URI';

    protected const string ERROR_MESSAGE_CODE_CHALLENGE_METHOD_NOT_S256 = 'Authorization code was not bound with S256';

    protected const string ERROR_HINT_RESOURCE_MISMATCH = 'The resource does not match the authorization code';

    protected const string ERROR_MESSAGE_CODE_VERIFIER_MALFORMED = 'Code Verifier must follow the specifications of RFC-7636.';

    protected const string ERROR_MESSAGE_CODE_VERIFIER_MISMATCH = 'Failed to verify `code_verifier`.';

    protected const string ERROR_MESSAGE_INVALID_TARGET = 'The requested resource is invalid, missing, unknown, or malformed.';

    protected const int ERROR_CODE_INVALID_REQUEST = 3;

    protected const int HTTP_STATUS_BAD_REQUEST = 400;

    public function __construct(
        AgenticCommerceTokenIssuerInterface $agenticCommerceTokenIssuer,
        TokenConsentReaderInterface $tokenConsentReader,
        TokenConsentRevokerInterface $tokenConsentRevoker,
        protected AgenticCommerceServiceInterface $agenticCommerceService,
        protected OauthCodeFlowFacadeInterface $oauthCodeFlowFacade,
        protected CodeChallengeVerifierInterface $codeChallengeVerifier
    ) {
        parent::__construct(
            $agenticCommerceTokenIssuer,
            $tokenConsentReader,
            $tokenConsentRevoker,
        );
    }

    public function getIdentifier(): string
    {
        return SharedAgenticCommerceConfig::GRANT_TYPE_AUTHORIZATION_CODE;
    }

    public function respondToAccessTokenRequest(
        ServerRequestInterface $request,
        ResponseTypeInterface $responseType,
        DateInterval $accessTokenTTL
    ): ResponseTypeInterface {
        [$clientIdentifier] = $this->getClientCredentials($request);
        $clientEntity = $this->getClientEntityOrFail($clientIdentifier, $request);

        if ($clientEntity->isConfidential()) {
            $this->validateClient($request);
        }

        $authorizationCodePayload = $this->decryptAuthorizationCode($request);
        $this->validateAuthorizationCodePayload($authorizationCodePayload, $clientEntity, $request);
        $this->validateCodeVerifier($request, (string)$authorizationCodePayload[static::PAYLOAD_KEY_CODE_CHALLENGE]);

        $consentUuid = (string)$authorizationCodePayload[SharedAgenticCommerceConfig::CLAIM_CONSENT_UUID];
        $this->consumeAuthorizationCode((string)$authorizationCodePayload[static::PAYLOAD_KEY_AUTH_CODE_ID], $consentUuid);

        $agenticCommerceConsentTransfer = $this->tokenConsentReader->getUsableConsentByUuid($consentUuid, $clientEntity->getIdentifier());

        return $this->agenticCommerceTokenIssuer->issueTokens(
            $agenticCommerceConsentTransfer,
            $clientEntity,
            $this->resolveUserIdentifier($agenticCommerceConsentTransfer),
            array_values($agenticCommerceConsentTransfer->getGrantedScopes()),
            (string)$authorizationCodePayload[SharedAgenticCommerceConfig::AUTHORIZATION_CODE_PAYLOAD_KEY_RESOURCE],
            null,
        );
    }

    /**
     * @throws \League\OAuth2\Server\Exception\OAuthServerException
     *
     * @return array<string, mixed>
     */
    protected function decryptAuthorizationCode(ServerRequestInterface $request): array
    {
        $encryptedAuthorizationCode = $this->getRequestParameter(static::REQUEST_PARAMETER_CODE, $request);

        /** @phpstan-ignore identical.alwaysFalse */
        if (!is_string($encryptedAuthorizationCode) || $encryptedAuthorizationCode === '') {
            throw OAuthServerException::invalidRequest(static::REQUEST_PARAMETER_CODE);
        }

        try {
            $authorizationCodePayload = json_decode($this->decrypt($encryptedAuthorizationCode), true);
        } catch (LogicException) {
            throw OAuthServerException::invalidGrant(static::ERROR_MESSAGE_AUTHORIZATION_CODE_UNDECRYPTABLE);
        }

        if (!is_array($authorizationCodePayload)) {
            throw OAuthServerException::invalidGrant(static::ERROR_MESSAGE_AUTHORIZATION_CODE_MALFORMED);
        }

        return $authorizationCodePayload;
    }

    /**
     * @param array<string, mixed> $authorizationCodePayload
     */
    protected function validateAuthorizationCodePayload(
        array $authorizationCodePayload,
        ClientEntityInterface $clientEntity,
        ServerRequestInterface $request
    ): void {
        $this->validateAuthorizationCodePayloadKeys($authorizationCodePayload);
        $this->validateAuthorizationCodeApplication($authorizationCodePayload, $request);
        $this->validateAuthorizationCodeBinding($authorizationCodePayload, $clientEntity, $request);
        $this->validateRequestedResource($authorizationCodePayload, $request);
    }

    /**
     * @param array<string, mixed> $authorizationCodePayload
     *
     * @throws \League\OAuth2\Server\Exception\OAuthServerException
     */
    protected function validateAuthorizationCodePayloadKeys(array $authorizationCodePayload): void
    {
        $requiredPayloadKeys = [
            static::PAYLOAD_KEY_AUTH_CODE_ID,
            static::PAYLOAD_KEY_EXPIRE_TIME,
            static::PAYLOAD_KEY_CODE_CHALLENGE,
            SharedAgenticCommerceConfig::CLAIM_CONSENT_UUID,
        ];

        foreach ($requiredPayloadKeys as $payloadKey) {
            if (!isset($authorizationCodePayload[$payloadKey])) {
                throw OAuthServerException::invalidGrant(static::ERROR_MESSAGE_AUTHORIZATION_CODE_MALFORMED);
            }
        }
    }

    /**
     * @param array<string, mixed> $authorizationCodePayload
     *
     * @throws \League\OAuth2\Server\Exception\OAuthServerException
     */
    protected function validateAuthorizationCodeApplication(array $authorizationCodePayload, ServerRequestInterface $request): void
    {
        if (
            ($authorizationCodePayload[static::PAYLOAD_KEY_APPLICATION_CONTEXT] ?? null) !== SharedAgenticCommerceConfig::REQUEST_APPLICATION_AGENTIC_COMMERCE
            || $this->getRequestParameter(static::REQUEST_PARAMETER_REQUEST_APPLICATION, $request) !== SharedAgenticCommerceConfig::REQUEST_APPLICATION_AGENTIC_COMMERCE
        ) {
            throw OAuthServerException::invalidGrant(static::ERROR_MESSAGE_APPLICATION_MISMATCH);
        }
    }

    /**
     * @param array<string, mixed> $authorizationCodePayload
     *
     * @throws \League\OAuth2\Server\Exception\OAuthServerException
     */
    protected function validateAuthorizationCodeBinding(
        array $authorizationCodePayload,
        ClientEntityInterface $clientEntity,
        ServerRequestInterface $request
    ): void {
        if (time() > (int)$authorizationCodePayload[static::PAYLOAD_KEY_EXPIRE_TIME]) {
            throw OAuthServerException::invalidGrant(static::ERROR_MESSAGE_AUTHORIZATION_CODE_EXPIRED);
        }

        if (($authorizationCodePayload[static::PAYLOAD_KEY_CLIENT_ID] ?? null) !== $clientEntity->getIdentifier()) {
            throw OAuthServerException::invalidGrant(static::ERROR_MESSAGE_CLIENT_MISMATCH);
        }

        if ($this->getRequestParameter(static::REQUEST_PARAMETER_REDIRECT_URI, $request) !== ($authorizationCodePayload[static::PAYLOAD_KEY_REDIRECT_URI] ?? null)) {
            throw OAuthServerException::invalidGrant(static::ERROR_MESSAGE_REDIRECT_URI_MISMATCH);
        }

        if (($authorizationCodePayload[static::PAYLOAD_KEY_CODE_CHALLENGE_METHOD] ?? null) !== SharedAgenticCommerceConfig::CODE_CHALLENGE_METHOD_S256) {
            throw OAuthServerException::invalidGrant(static::ERROR_MESSAGE_CODE_CHALLENGE_METHOD_NOT_S256);
        }
    }

    /**
     * @param array<string, mixed> $authorizationCodePayload
     *
     * @throws \League\OAuth2\Server\Exception\OAuthServerException
     */
    protected function validateRequestedResource(array $authorizationCodePayload, ServerRequestInterface $request): void
    {
        $requestedResource = $this->getRequestParameter(static::REQUEST_PARAMETER_RESOURCE, $request);

        if (
            $requestedResource !== ($authorizationCodePayload[SharedAgenticCommerceConfig::AUTHORIZATION_CODE_PAYLOAD_KEY_RESOURCE] ?? null)
            || !is_string($requestedResource)
            || $this->agenticCommerceService->findProtectedResourceByResourceUri($requestedResource) === null
        ) {
            throw new OAuthServerException(
                static::ERROR_MESSAGE_INVALID_TARGET,
                static::ERROR_CODE_INVALID_REQUEST,
                SharedAgenticCommerceConfig::ERROR_INVALID_TARGET,
                static::HTTP_STATUS_BAD_REQUEST,
                static::ERROR_HINT_RESOURCE_MISMATCH,
            );
        }
    }

    /**
     * @throws \League\OAuth2\Server\Exception\OAuthServerException
     */
    protected function validateCodeVerifier(ServerRequestInterface $request, string $codeChallenge): void
    {
        $codeVerifier = $this->getRequestParameter(static::REQUEST_PARAMETER_CODE_VERIFIER, $request);

        if (!is_string($codeVerifier) || preg_match(static::CODE_VERIFIER_PATTERN, $codeVerifier) !== 1) {
            throw OAuthServerException::invalidRequest(static::REQUEST_PARAMETER_CODE_VERIFIER, static::ERROR_MESSAGE_CODE_VERIFIER_MALFORMED);
        }

        if (!$this->codeChallengeVerifier->verifyCodeChallenge($codeVerifier, $codeChallenge)) {
            throw OAuthServerException::invalidGrant(static::ERROR_MESSAGE_CODE_VERIFIER_MISMATCH);
        }
    }

    /**
     * @throws \League\OAuth2\Server\Exception\OAuthServerException
     */
    protected function consumeAuthorizationCode(string $authorizationCodeIdentifier, string $consentUuid): void
    {
        $oauthAuthorizationCodeCollectionResponseTransfer = $this->oauthCodeFlowFacade->deleteOauthAuthorizationCodeCollection(
            (new OauthAuthorizationCodeCollectionDeleteCriteriaTransfer())->setOauthAuthorizationCodeConditions(
                (new OauthAuthorizationCodeConditionsTransfer())->addIdentifier($authorizationCodeIdentifier),
            ),
        );

        if ($oauthAuthorizationCodeCollectionResponseTransfer->getOauthAuthorizationCodes()->count() > 0) {
            return;
        }

        $this->tokenConsentRevoker->revokeConsentOnCodeReplay($consentUuid);

        throw OAuthServerException::invalidGrant(static::ERROR_MESSAGE_AUTHORIZATION_CODE_CONSUMED);
    }
}
