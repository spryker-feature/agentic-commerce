<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeatureTest\Zed\AgenticCommerce\Business\Checkout\Checker;

use Codeception\Test\Unit;
use Generated\Shared\Transfer\AgenticCommerceConsentConstraintTransfer;
use Generated\Shared\Transfer\AgenticCommerceConsentTransfer;
use Generated\Shared\Transfer\AgenticCommerceOrderPlacementCheckRequestTransfer;
use Generated\Shared\Transfer\QuoteTransfer;
use Psr\Log\LogLevel;
use SprykerFeature\Shared\AgenticCommerce\AgenticCommerceConfig;
use SprykerFeature\Shared\AgenticCommerce\Exception\AgenticCommerceConfigurationException;
use SprykerFeature\Zed\AgenticCommerce\Business\Checkout\Checker\OrderConstraintCheckerPluginExecutor;
use SprykerFeatureTest\Client\AgenticCommerce\Helper\RecordingLogger;
use SprykerFeatureTest\Zed\AgenticCommerce\AgenticCommerceBusinessTester;

/**
 * Auto-generated group annotations
 *
 * @group SprykerFeatureTest
 * @group Zed
 * @group AgenticCommerce
 * @group Business
 * @group Checkout
 * @group Checker
 * @group OrderConstraintCheckerPluginExecutorTest
 * Add your own group annotations below this line
 */
class OrderConstraintCheckerPluginExecutorTest extends Unit
{
    protected const string CONSENT_UUID = 'consent-uuid';

    protected AgenticCommerceBusinessTester $tester;

    public function testGivenNoConstraintWhenCheckingThenNoCheckIsFoundWithoutAskingAChecker(): void
    {
        // Arrange
        $orderConstraintCheckerPlugin = $this->tester->createOrderConstraintCheckerPlugin(AgenticCommerceConfig::CONSTRAINT_TYPE_ORDER_TOTAL_LIMIT);
        $this->tester->setOrderConstraintCheckerPlugins([$orderConstraintCheckerPlugin]);

        // Act
        $checkTransfer = $this->tester->getFactory()->createOrderConstraintCheckerPluginExecutor()->findOrderPlacementCheck($this->createCheckRequest(), $this->createConsent(), []);

        // Assert
        $this->assertNull($checkTransfer);
        $this->assertSame(0, $orderConstraintCheckerPlugin->countChecks());
    }

    public function testGivenAnAllowingCheckerForTheConstraintWhenCheckingThenItsAllowedResultIsReturned(): void
    {
        // Arrange
        $this->tester->setOrderConstraintCheckerPlugins([
            $this->tester->createOrderConstraintCheckerPlugin(AgenticCommerceConfig::CONSTRAINT_TYPE_ORDER_TOTAL_LIMIT),
        ]);

        // Act
        $checkTransfer = $this->tester->getFactory()->createOrderConstraintCheckerPluginExecutor()
            ->findOrderPlacementCheck($this->createCheckRequest(), $this->createConsent(), [$this->createConstraint(AgenticCommerceConfig::CONSTRAINT_TYPE_ORDER_TOTAL_LIMIT)]);

        // Assert
        $this->assertSame(AgenticCommerceConfig::RESULT_ALLOWED, $checkTransfer->getResult());
    }

    public function testGivenARefusingCheckerForTheConstraintWhenCheckingThenItsRefusalIsReturned(): void
    {
        // Arrange
        $this->tester->setOrderConstraintCheckerPlugins([
            $this->tester->createOrderConstraintCheckerPlugin(AgenticCommerceConfig::CONSTRAINT_TYPE_ORDER_TOTAL_LIMIT, AgenticCommerceConfig::REASON_LIMIT_EXCEEDED),
        ]);

        // Act
        $checkTransfer = $this->tester->getFactory()->createOrderConstraintCheckerPluginExecutor()
            ->findOrderPlacementCheck($this->createCheckRequest(), $this->createConsent(), [$this->createConstraint(AgenticCommerceConfig::CONSTRAINT_TYPE_ORDER_TOTAL_LIMIT)]);

        // Assert
        $this->assertSame(AgenticCommerceConfig::RESULT_REFUSED, $checkTransfer->getResult());
        $this->assertSame(AgenticCommerceConfig::REASON_LIMIT_EXCEEDED, $checkTransfer->getReason());
    }

    public function testGivenARefusingCheckerForTheConstraintWhenCheckingThenTheRefusingPluginIsLoggedAtInfoLevel(): void
    {
        // Arrange
        $orderConstraintCheckerPlugin = $this->tester->createOrderConstraintCheckerPlugin(AgenticCommerceConfig::CONSTRAINT_TYPE_ORDER_TOTAL_LIMIT, AgenticCommerceConfig::REASON_LIMIT_EXCEEDED);
        $recordingLogger = new RecordingLogger();
        $orderConstraintCheckerPluginExecutor = new OrderConstraintCheckerPluginExecutor([$orderConstraintCheckerPlugin], $recordingLogger);

        // Act
        $orderConstraintCheckerPluginExecutor->findOrderPlacementCheck($this->createCheckRequest(), $this->createConsent(), [$this->createConstraint(AgenticCommerceConfig::CONSTRAINT_TYPE_ORDER_TOTAL_LIMIT)]);

        // Assert
        $records = $recordingLogger->getRecords();
        $this->assertCount(1, $records);
        $this->assertSame(LogLevel::INFO, $records[0]['level']);
        $this->assertSame([
            'consentUuid' => static::CONSENT_UUID,
            'refusedBy' => $orderConstraintCheckerPlugin::class,
            'reason' => AgenticCommerceConfig::REASON_LIMIT_EXCEEDED,
        ], $records[0]['context']);
    }

    public function testGivenAConstraintWithoutAMatchingCheckerWhenCheckingThenAConfigurationExceptionIsThrown(): void
    {
        // Arrange
        $this->tester->setOrderConstraintCheckerPlugins([
            $this->tester->createOrderConstraintCheckerPlugin(AgenticCommerceConfig::CONSTRAINT_TYPE_ORDER_TOTAL_LIMIT),
        ]);

        // Assert
        $this->expectException(AgenticCommerceConfigurationException::class);

        // Act
        $this->tester->getFactory()->createOrderConstraintCheckerPluginExecutor()
            ->findOrderPlacementCheck($this->createCheckRequest(), $this->createConsent(), [$this->createConstraint(AgenticCommerceConfig::CONSTRAINT_TYPE_MERCHANT_ALLOWLIST)]);
    }

    protected function createCheckRequest(): AgenticCommerceOrderPlacementCheckRequestTransfer
    {
        return (new AgenticCommerceOrderPlacementCheckRequestTransfer())->setQuote(new QuoteTransfer());
    }

    protected function createConsent(): AgenticCommerceConsentTransfer
    {
        return (new AgenticCommerceConsentTransfer())->setUuid(static::CONSENT_UUID);
    }

    protected function createConstraint(string $type): AgenticCommerceConsentConstraintTransfer
    {
        return (new AgenticCommerceConsentConstraintTransfer())->setType($type);
    }
}
