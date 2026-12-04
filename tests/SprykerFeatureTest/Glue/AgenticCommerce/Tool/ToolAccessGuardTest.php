<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeatureTest\Glue\AgenticCommerce\Tool;

use Codeception\Test\Unit;
use SprykerFeature\Glue\AgenticCommerce\Tool\ToolAccessGuard;
use SprykerFeature\Service\AgenticCommerce\AgenticCommerceServiceInterface;
use SprykerFeature\Shared\AgenticCommerce\AgenticCommerceConfig;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

/**
 * Auto-generated group annotations
 *
 * @group SprykerFeatureTest
 * @group Glue
 * @group AgenticCommerce
 * @group Tool
 * @group ToolAccessGuardTest
 * Add your own group annotations below this line
 */
class ToolAccessGuardTest extends Unit
{
    protected const string ROLE_SCOPE_CART_WRITE = 'ROLE_SCOPE_CART_WRITE';

    /**
     * @var list<string>
     */
    protected array $checkedRoles = [];

    /**
     * @dataProvider missingRoleDataProvider
     *
     * @param list<string> $grantedRoles
     */
    public function testGivenAMissingRoleWhenCheckingAccessThenAccessIsDeniedForThatRole(array $grantedRoles, string $missingRole): void
    {
        // Arrange
        $toolAccessGuard = $this->createToolAccessGuard($grantedRoles);

        // Act
        try {
            $toolAccessGuard->denyAccessUnlessGranted(AgenticCommerceConfig::SCOPE_CART_WRITE, [AgenticCommerceConfig::ROLE_CUSTOMER]);
            $accessDeniedException = null;
        } catch (AccessDeniedException $exception) {
            $accessDeniedException = $exception;
        }

        // Assert
        $this->assertInstanceOf(AccessDeniedException::class, $accessDeniedException);
        $this->assertSame([$missingRole], $accessDeniedException->getAttributes());
    }

    /**
     * @return array<string, array{list<string>, string}>
     */
    public static function missingRoleDataProvider(): array
    {
        return [
            'scope role missing' => [[AgenticCommerceConfig::ROLE_CUSTOMER], static::ROLE_SCOPE_CART_WRITE],
            'user type role missing' => [[static::ROLE_SCOPE_CART_WRITE], AgenticCommerceConfig::ROLE_CUSTOMER],
        ];
    }

    public function testGivenTheScopeRoleAndTheUserTypeRoleWhenCheckingAccessThenBothAreCheckedAndAccessIsGranted(): void
    {
        // Arrange
        $toolAccessGuard = $this->createToolAccessGuard([static::ROLE_SCOPE_CART_WRITE, AgenticCommerceConfig::ROLE_CUSTOMER]);

        // Act
        $toolAccessGuard->denyAccessUnlessGranted(AgenticCommerceConfig::SCOPE_CART_WRITE, [AgenticCommerceConfig::ROLE_CUSTOMER]);

        // Assert
        $this->assertSame([static::ROLE_SCOPE_CART_WRITE, AgenticCommerceConfig::ROLE_CUSTOMER], $this->checkedRoles);
    }

    /**
     * @param list<string> $grantedRoles
     */
    protected function createToolAccessGuard(array $grantedRoles): ToolAccessGuard
    {
        $authorizationChecker = $this->createMock(AuthorizationCheckerInterface::class);
        $authorizationChecker->method('isGranted')->willReturnCallback(function (mixed $role) use ($grantedRoles): bool {
            $this->checkedRoles[] = $role;

            return in_array($role, $grantedRoles, true);
        });
        $agenticCommerceService = $this->createMock(AgenticCommerceServiceInterface::class);
        $agenticCommerceService->method('mapScopeToRole')->willReturn(static::ROLE_SCOPE_CART_WRITE);

        return new ToolAccessGuard($authorizationChecker, $agenticCommerceService);
    }
}
