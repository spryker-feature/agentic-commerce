<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeature\Glue\AgenticCommerce\Api\Storefront\Provider;

use Generated\Api\Storefront\AgenticCommerceToolStorefrontResource;
use LogicException;
use Spryker\ApiPlatform\State\Provider\AbstractStorefrontProvider;
use Spryker\Service\Serializer\SerializerServiceInterface;
use SprykerFeature\Glue\AgenticCommerce\Api\Storefront\Mapper\AgenticCommerceToolResourceMapperInterface;
use SprykerFeature\Glue\AgenticCommerce\Tool\ToolInterface;
use SprykerFeature\Glue\AgenticCommerce\Tool\ToolReaderInterface;
use Symfony\Component\HttpFoundation\Response;

class AgenticCommerceToolStorefrontProvider extends AbstractStorefrontProvider
{
    /**
     * @uses \Spryker\ApiPlatform\State\McpOperationToolProcessor::EXTRA_PROPERTY_TOOL_NAME
     */
    protected const string EXTRA_PROPERTY_TOOL_NAME = 'mcpToolName';

    /**
     * @uses \Spryker\ApiPlatform\Request\RequestAttribute::RESPONSE_STATUS_CODE
     */
    protected const string REQUEST_ATTRIBUTE_RESPONSE_STATUS_CODE = '_spryker_response_status_code';

    public function __construct(
        protected SerializerServiceInterface $serializer,
        protected AgenticCommerceToolResourceMapperInterface $agenticCommerceToolResourceMapper,
        protected ToolReaderInterface $toolReader
    ) {
    }

    /**
     * @throws \LogicException
     */
    protected function provideItem(): ?object
    {
        $toolName = (string)($this->getOperation()->getExtraProperties()[static::EXTRA_PROPERTY_TOOL_NAME] ?? '');
        $tool = $this->toolReader->findToolByName($toolName);

        if (!$tool instanceof ToolInterface) {
            throw new LogicException(sprintf('The operation names the tool "%s", which does not exist.', $toolName));
        }

        $agenticCommerceToolResultTransfer = $tool->execute($this->getRequest()->query->all());

        if (!$agenticCommerceToolResultTransfer->getOk()) {
            $this->getRequest()->attributes->set(
                static::REQUEST_ATTRIBUTE_RESPONSE_STATUS_CODE,
                $agenticCommerceToolResultTransfer->getStatus() ?? Response::HTTP_BAD_REQUEST,
            );
        }

        $resourceData = $this->agenticCommerceToolResourceMapper->mapAgenticCommerceToolResultTransferToResourceData(
            $toolName,
            $agenticCommerceToolResultTransfer,
        );

        return $this->serializer->denormalize($resourceData, AgenticCommerceToolStorefrontResource::class);
    }
}
