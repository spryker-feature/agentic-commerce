<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeature\Glue\AgenticCommerce\Tool;

use Generated\Shared\Transfer\AgenticCommerceToolResultTransfer;
use InvalidArgumentException;
use SprykerFeature\Glue\AgenticCommerce\Context\AgenticCommerceRequestAttributeSeederInterface;
use SprykerFeature\Glue\AgenticCommerce\Exception\AgenticCommerceContextMissingException;
use SprykerFeature\Glue\AgenticCommerce\Tool\Safety\UntrustedTextSanitizerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\HttpKernelInterface;

class StorefrontSubRequestInvoker implements StorefrontSubRequestInvokerInterface
{
    protected const string ERROR_MAIN_REQUEST_MISSING = 'No main request is in flight, so no storefront operation can be called in process.';

    protected const string ERROR_PATH_INVALID = 'The path of a storefront operation must start with a single "/".';

    protected const string PATH_PREFIX = '/';

    protected const string PATH_PREFIX_HOST_OVERRIDE = '//';

    protected const string QUERY_STRING_SEPARATOR = '?';

    protected const string HEADER_ACCEPT = 'Accept';

    protected const string HEADER_CONTENT_TYPE = 'Content-Type';

    protected const string MEDIA_TYPE_JSON_API = 'application/vnd.api+json';

    protected const string SERVER_KEY_REMOTE_ADDRESS = 'REMOTE_ADDR';

    /**
     * @var list<string>
     */
    protected const array CLIENT_HEADERS = [
        'Accept-Language',
        'User-Agent',
        'X-Forwarded-For',
        'X-Forwarded-Host',
        'X-Forwarded-Port',
        'X-Forwarded-Prefix',
        'X-Forwarded-Proto',
    ];

    protected const string KEY_ERRORS = 'errors';

    protected const string KEY_DETAIL = 'detail';

    protected const string KEY_STATUS = 'status';

    public function __construct(
        protected RequestStack $requestStack,
        protected HttpKernelInterface $httpKernel,
        protected AgenticCommerceRequestAttributeSeederInterface $agenticCommerceRequestAttributeSeeder,
        protected UntrustedTextSanitizerInterface $untrustedTextSanitizer
    ) {
    }

    /**
     * @param array<string, mixed> $query
     * @param array<string, mixed>|null $jsonApiBody
     */
    public function invoke(string $method, string $path, array $query = [], ?array $jsonApiBody = null): AgenticCommerceToolResultTransfer
    {
        $subRequest = $this->createSubRequest($method, $path, $query, $jsonApiBody);
        $this->agenticCommerceRequestAttributeSeeder->seedPrincipalAttributes($subRequest);

        $subResponse = $this->httpKernel->handle($subRequest, HttpKernelInterface::SUB_REQUEST);

        return $this->createToolResult($subResponse);
    }

    /**
     * @param array<string, mixed> $query
     * @param array<string, mixed>|null $jsonApiBody
     *
     * @throws \InvalidArgumentException
     * @throws \SprykerFeature\Glue\AgenticCommerce\Exception\AgenticCommerceContextMissingException
     */
    protected function createSubRequest(string $method, string $path, array $query, ?array $jsonApiBody): Request
    {
        if (!str_starts_with($path, static::PATH_PREFIX) || str_starts_with($path, static::PATH_PREFIX_HOST_OVERRIDE)) {
            throw new InvalidArgumentException(static::ERROR_PATH_INVALID);
        }

        $mainRequest = $this->requestStack->getMainRequest();

        if ($mainRequest === null) {
            throw new AgenticCommerceContextMissingException(static::ERROR_MAIN_REQUEST_MISSING);
        }

        $content = $jsonApiBody === null ? null : json_encode($jsonApiBody, JSON_THROW_ON_ERROR);
        $queryString = $query === [] ? '' : static::QUERY_STRING_SEPARATOR . http_build_query($query);
        $subRequest = Request::create($mainRequest->getSchemeAndHttpHost() . $path . $queryString, $method, content: $content);
        $this->copyClientFromMainRequest($mainRequest, $subRequest);
        $subRequest->headers->set(static::HEADER_ACCEPT, static::MEDIA_TYPE_JSON_API);

        if ($content !== null) {
            $subRequest->headers->set(static::HEADER_CONTENT_TYPE, static::MEDIA_TYPE_JSON_API);
        }

        return $subRequest;
    }

    protected function copyClientFromMainRequest(Request $mainRequest, Request $subRequest): void
    {
        $remoteAddress = $mainRequest->server->get(static::SERVER_KEY_REMOTE_ADDRESS);

        if (is_string($remoteAddress) && $remoteAddress !== '') {
            $subRequest->server->set(static::SERVER_KEY_REMOTE_ADDRESS, $remoteAddress);
        }

        foreach (static::CLIENT_HEADERS as $header) {
            $value = $mainRequest->headers->get($header);

            if ($value !== null) {
                $subRequest->headers->set($header, $value);
            }
        }
    }

    protected function createToolResult(Response $subResponse): AgenticCommerceToolResultTransfer
    {
        $status = $subResponse->getStatusCode();
        $body = json_decode((string)$subResponse->getContent(), true);
        $body = is_array($body) ? $body : [];
        $isOk = $subResponse->isSuccessful();

        return (new AgenticCommerceToolResultTransfer())
            ->setStatus($status)
            ->setOk($isOk)
            ->setData($isOk ? $body : $this->reduceErrorDocument($body))
            ->setError($isOk ? null : $this->findErrorDetail($body, $status));
    }

    /**
     * @param array<string, mixed> $body
     *
     * @return array<string, list<array<string, string>>>
     */
    protected function reduceErrorDocument(array $body): array
    {
        $errors = [];
        $bodyErrors = $body[static::KEY_ERRORS] ?? [];

        foreach (is_array($bodyErrors) ? $bodyErrors : [] as $error) {
            if (!is_array($error)) {
                continue;
            }

            $status = $error[static::KEY_STATUS] ?? null;
            $detail = $error[static::KEY_DETAIL] ?? null;

            $errors[] = [
                static::KEY_STATUS => is_scalar($status) ? (string)$status : '',
                static::KEY_DETAIL => is_string($detail) ? $this->untrustedTextSanitizer->sanitize($detail) : '',
            ];
        }

        return [static::KEY_ERRORS => $errors];
    }

    /**
     * @SuppressWarnings("PHPMD.UndefinedVariable")
     *
     * @param array<string, mixed> $body
     */
    protected function findErrorDetail(array $body, int $status): string
    {
        $detail = $body[static::KEY_ERRORS][0][static::KEY_DETAIL] ?? null;

        if (is_string($detail) && $detail !== '') {
            return $this->untrustedTextSanitizer->sanitize($detail);
        }

        return Response::$statusTexts[$status] ?? (string)$status;
    }
}
