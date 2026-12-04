<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeature\Glue\AgenticCommerce\Tool;

use SprykerFeature\Service\AgenticCommerce\AgenticCommerceServiceInterface;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

class ToolAccessGuard implements ToolAccessGuardInterface
{
    public function __construct(
        protected AuthorizationCheckerInterface $authorizationChecker,
        protected AgenticCommerceServiceInterface $agenticCommerceService
    ) {
    }

    /**
     * @param list<string> $userTypeRoles
     */
    public function denyAccessUnlessGranted(string $scope, array $userTypeRoles = []): void
    {
        foreach ([$this->agenticCommerceService->mapScopeToRole($scope), ...$userTypeRoles] as $role) {
            $this->denyAccessUnlessRoleGranted($role);
        }
    }

    protected function denyAccessUnlessRoleGranted(string $role): void
    {
        if ($this->authorizationChecker->isGranted($role)) {
            return;
        }

        $accessDeniedException = new AccessDeniedException();
        $accessDeniedException->setAttributes([$role]);

        throw $accessDeniedException;
    }
}
