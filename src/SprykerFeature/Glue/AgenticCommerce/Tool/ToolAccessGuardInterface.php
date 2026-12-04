<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeature\Glue\AgenticCommerce\Tool;

interface ToolAccessGuardInterface
{
    /**
     * @param list<string> $userTypeRoles
     *
     * @throws \Symfony\Component\Security\Core\Exception\AccessDeniedException
     */
    public function denyAccessUnlessGranted(string $scope, array $userTypeRoles = []): void;
}
