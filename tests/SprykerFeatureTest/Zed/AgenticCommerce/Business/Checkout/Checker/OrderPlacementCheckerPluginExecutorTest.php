<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeatureTest\Zed\AgenticCommerce\Business\Checkout\Checker;

use Codeception\Test\Unit;
use Generated\Shared\Transfer\AgenticCommerceConsentTransfer;
use Generated\Shared\Transfer\AgenticCommerceOrderPlacementCheckRequestTransfer;
use Generated\Shared\Transfer\AgenticCommercePrincipalTransfer;
use Generated\Shared\Transfer\QuoteTransfer;
use Psr\Log\LogLevel;
use SprykerFeature\Shared\AgenticCommerce\AgenticCommerceConfig;
use SprykerFeature\Zed\AgenticCommerce\Business\Checkout\Checker\OrderPlacementCheckerPluginExecutor;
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
 * @group OrderPlacementCheckerPluginExecutorTest
 * Add your own group annotations below this line
 */
class OrderPlacementCheckerPluginExecutorTest extends Unit
{
    protected const string CONSENT_UUID = 'consent-uuid';

    protected AgenticCommerceBusinessTester $tester;

    public function testGivenNoApplicableCheckerWhenCheckingThenNoCheckIsFoundWithoutAskingIt(): void
    {
        // Arrange
        $orderPlacementCheckerPlugin = $this->tester->createCheckerPlugin(principalType: AgenticCommerceConfig::PRINCIPAL_TYPE_CUSTOMER);
        $this->tester->setOrderPlacementCheckerPlugins([$orderPlacementCheckerPlugin]);

        // Act
        $checkTransfer = $this->tester->getFactory()->createOrderPlacementCheckerPluginExecutor()->findOrderPlacementCheck($this->createCheckRequest(), $this->createCompanyUserConsent(), []);

        // Assert
        $this->assertNull($checkTransfer);
        $this->assertSame(0, $orderPlacementCheckerPlugin->countChecks());
    }

    public function testGivenAnApplicableCheckerRequiringApprovalWhenCheckingThenItsResultIsReturned(): void
    {
        // Arrange
        $this->tester->setOrderPlacementCheckerPlugins([
            $this->tester->createCheckerPlugin(
                principalType: AgenticCommerceConfig::PRINCIPAL_TYPE_COMPANY_USER,
                result: AgenticCommerceConfig::RESULT_REQUIRES_APPROVAL,
            ),
        ]);

        // Act
        $checkTransfer = $this->tester->getFactory()->createOrderPlacementCheckerPluginExecutor()->findOrderPlacementCheck($this->createCheckRequest(), $this->createCompanyUserConsent(), []);

        // Assert
        $this->assertSame(AgenticCommerceConfig::RESULT_REQUIRES_APPROVAL, $checkTransfer->getResult());
    }

    public function testGivenAnApplicableCheckerWhenCheckingThenItGetsTheLoadedConsentOnTheRequest(): void
    {
        // Arrange
        $orderPlacementCheckerPlugin = $this->tester->createCheckerPlugin(principalType: AgenticCommerceConfig::PRINCIPAL_TYPE_COMPANY_USER);
        $this->tester->setOrderPlacementCheckerPlugins([$orderPlacementCheckerPlugin]);
        $consentTransfer = $this->createCompanyUserConsent();

        // Act
        $this->tester->getFactory()->createOrderPlacementCheckerPluginExecutor()->findOrderPlacementCheck($this->createCheckRequest(), $consentTransfer, []);

        // Assert
        $this->assertSame($consentTransfer, $orderPlacementCheckerPlugin->findLastCheckRequest()->getConsent());
    }

    public function testGivenAnApplicableCheckerRefusingTheOrderWhenCheckingThenTheRefusingPluginIsLoggedAtInfoLevel(): void
    {
        // Arrange
        $orderPlacementCheckerPlugin = $this->tester->createCheckerPlugin(
            principalType: AgenticCommerceConfig::PRINCIPAL_TYPE_COMPANY_USER,
            result: AgenticCommerceConfig::RESULT_REFUSED,
        );
        $recordingLogger = new RecordingLogger();
        $orderPlacementCheckerPluginExecutor = new OrderPlacementCheckerPluginExecutor([$orderPlacementCheckerPlugin], $recordingLogger);

        // Act
        $checkTransfer = $orderPlacementCheckerPluginExecutor->findOrderPlacementCheck($this->createCheckRequest(), $this->createCompanyUserConsent()->setUuid(static::CONSENT_UUID), []);

        // Assert
        $records = $recordingLogger->getRecords();
        $this->assertCount(1, $records);
        $this->assertSame(LogLevel::INFO, $records[0]['level']);
        $this->assertSame([
            'consentUuid' => static::CONSENT_UUID,
            'refusedBy' => $orderPlacementCheckerPlugin::class,
            'reason' => $checkTransfer->getReason(),
        ], $records[0]['context']);
    }

    protected function createCompanyUserConsent(): AgenticCommerceConsentTransfer
    {
        return (new AgenticCommerceConsentTransfer())
            ->setPrincipal((new AgenticCommercePrincipalTransfer())->setPrincipalType(AgenticCommerceConfig::PRINCIPAL_TYPE_COMPANY_USER));
    }

    protected function createCheckRequest(): AgenticCommerceOrderPlacementCheckRequestTransfer
    {
        return (new AgenticCommerceOrderPlacementCheckRequestTransfer())->setQuote(new QuoteTransfer());
    }
}
