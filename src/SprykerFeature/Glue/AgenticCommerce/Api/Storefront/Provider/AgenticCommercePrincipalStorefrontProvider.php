<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeature\Glue\AgenticCommerce\Api\Storefront\Provider;

use Generated\Api\Storefront\AgenticCommercePrincipalStorefrontResource;
use Spryker\ApiPlatform\State\Provider\AbstractStorefrontProvider;
use Spryker\Service\Serializer\SerializerServiceInterface;
use SprykerFeature\Glue\AgenticCommerce\Api\Storefront\Mapper\AgenticCommercePrincipalResourceMapperInterface;
use SprykerFeature\Glue\AgenticCommerce\Security\AgenticCommerceDelegatedIdentityReaderInterface;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

class AgenticCommercePrincipalStorefrontProvider extends AbstractStorefrontProvider
{
    public function __construct(
        protected AgenticCommerceDelegatedIdentityReaderInterface $agenticCommerceDelegatedIdentityReader,
        protected SerializerServiceInterface $serializer,
        protected AgenticCommercePrincipalResourceMapperInterface $agenticCommercePrincipalResourceMapper,
    ) {
    }

    /**
     * @throws \Symfony\Component\Security\Core\Exception\AccessDeniedException
     */
    protected function provideItem(): ?object
    {
        $agenticCommerceDelegatedIdentity = $this->agenticCommerceDelegatedIdentityReader->findDelegatedIdentity();

        if ($agenticCommerceDelegatedIdentity === null) {
            throw new AccessDeniedException();
        }

        $resourceData = $this->agenticCommercePrincipalResourceMapper->mapAgenticCommerceDelegatedIdentityToResourceData($agenticCommerceDelegatedIdentity);

        return $this->serializer->denormalize($resourceData, AgenticCommercePrincipalStorefrontResource::class);
    }
}
