<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeature\Glue\AgenticCommerce\Security;

use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

class AgenticCommerceDelegatedIdentityReader implements AgenticCommerceDelegatedIdentityReaderInterface
{
    public function __construct(protected TokenStorageInterface $tokenStorage)
    {
    }

    public function findDelegatedIdentity(): ?AgenticCommerceDelegatedIdentity
    {
        $agenticCommerceDelegatedIdentity = $this->tokenStorage->getToken()?->getUser();

        return $agenticCommerceDelegatedIdentity instanceof AgenticCommerceDelegatedIdentity ? $agenticCommerceDelegatedIdentity : null;
    }
}
