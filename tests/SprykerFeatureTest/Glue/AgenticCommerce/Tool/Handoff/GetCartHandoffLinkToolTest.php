<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeatureTest\Glue\AgenticCommerce\Tool\Handoff;

use Codeception\Test\Unit;
use SprykerFeature\Client\AgenticCommerce\AgenticCommerceClientInterface;
use SprykerFeature\Glue\AgenticCommerce\AgenticCommerceConfig;
use SprykerFeature\Glue\AgenticCommerce\Context\AgenticCommerceContextReaderInterface;
use SprykerFeature\Glue\AgenticCommerce\Tool\Cart\CartReaderInterface;
use SprykerFeature\Glue\AgenticCommerce\Tool\Handoff\GetCartHandoffLinkTool;
use SprykerFeature\Glue\AgenticCommerce\Tool\ToolAccessGuardInterface;
use SprykerFeature\Glue\AgenticCommerce\Tool\ToolArgumentReader;
use SprykerFeature\Glue\AgenticCommerce\Tool\ToolResultFactory;
use SprykerFeature\Glue\AgenticCommerce\Tool\ToolResultFactoryInterface;
use Symfony\Component\HttpFoundation\Response;

/**
 * Auto-generated group annotations
 *
 * @group SprykerFeatureTest
 * @group Glue
 * @group AgenticCommerce
 * @group Tool
 * @group Handoff
 * @group GetCartHandoffLinkToolTest
 * Add your own group annotations below this line
 */
class GetCartHandoffLinkToolTest extends Unit
{
    public function testGivenNoDelegatedContextWhenGettingTheHandoffLinkThenItRefusesWithConsentNotActiveBeforeTheCartIsRead(): void
    {
        // Arrange
        $contextReader = $this->createMock(AgenticCommerceContextReaderInterface::class);
        $contextReader->method('findContext')->willReturn(null);
        $cartReader = $this->createMock(CartReaderInterface::class);
        $cartReader->expects($this->never())->method('readCart');
        $agenticCommerceClient = $this->createMock(AgenticCommerceClientInterface::class);
        $agenticCommerceClient->expects($this->never())->method('createCartHandoff');
        $tool = new GetCartHandoffLinkTool(
            $this->createMock(ToolAccessGuardInterface::class),
            $cartReader,
            new ToolArgumentReader(),
            new ToolResultFactory(),
            $contextReader,
            $agenticCommerceClient,
            new AgenticCommerceConfig(),
        );

        // Act
        $result = $tool->execute([GetCartHandoffLinkTool::ARGUMENT_CART_UUID => 'cart-1']);

        // Assert
        $this->assertFalse($result->getOk());
        $this->assertSame(Response::HTTP_UNPROCESSABLE_ENTITY, $result->getStatus());
        $this->assertSame(ToolResultFactoryInterface::REFUSAL_CONSENT_NOT_ACTIVE, $result->getError());
    }
}
