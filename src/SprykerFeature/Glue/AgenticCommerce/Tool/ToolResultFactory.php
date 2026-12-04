<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeature\Glue\AgenticCommerce\Tool;

use Generated\Shared\Transfer\AgenticCommerceToolResultTransfer;
use Symfony\Component\HttpFoundation\Response;

class ToolResultFactory implements ToolResultFactoryInterface
{
    protected const string ERROR_INVALID_IDENTIFIER = 'The argument "%s" is required and may contain only letters, digits, ".", "_" and "-".';

    public function createBadRequestResult(string $error): AgenticCommerceToolResultTransfer
    {
        return (new AgenticCommerceToolResultTransfer())
            ->setStatus(Response::HTTP_BAD_REQUEST)
            ->setOk(false)
            ->setData([])
            ->setError($error);
    }

    public function createInvalidIdentifierResult(string $argumentName): AgenticCommerceToolResultTransfer
    {
        return $this->createBadRequestResult(sprintf(static::ERROR_INVALID_IDENTIFIER, $argumentName));
    }

    /**
     * @param array<string, mixed> $data
     */
    public function createRefusalResult(string $reason, array $data = []): AgenticCommerceToolResultTransfer
    {
        return (new AgenticCommerceToolResultTransfer())
            ->setStatus(Response::HTTP_UNPROCESSABLE_ENTITY)
            ->setOk(false)
            ->setData($data)
            ->setError($reason);
    }

    /**
     * @param array<string, mixed> $data
     */
    public function createPreconditionFailedResult(string $error, array $data = []): AgenticCommerceToolResultTransfer
    {
        return (new AgenticCommerceToolResultTransfer())
            ->setStatus(Response::HTTP_PRECONDITION_FAILED)
            ->setOk(false)
            ->setData($data)
            ->setError($error);
    }
}
