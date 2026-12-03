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
use Generated\Shared\Transfer\TotalsTransfer;
use Psr\Log\LogLevel;
use SprykerFeature\Shared\AgenticCommerce\AgenticCommerceConfig;
use SprykerFeature\Shared\AgenticCommerce\Exception\AgenticCommerceConfigurationException;
use SprykerFeature\Zed\AgenticCommerce\Business\Checkout\Checker\OrderPlaceScopeOrderPlacementRule;
use SprykerFeatureTest\Client\AgenticCommerce\Helper\RecordingLogger;
use SprykerFeatureTest\Zed\AgenticCommerce\AgenticCommerceBusinessTester;
use SprykerFeatureTest\Zed\AgenticCommerce\Helper\AgenticCommerceOrderPlacementSetup;
use SprykerFeatureTest\Zed\AgenticCommerce\Plugin\OrderTotalLimitOrderConstraintCheckerPlugin;

/**
 * Auto-generated group annotations
 *
 * @group SprykerFeatureTest
 * @group Zed
 * @group AgenticCommerce
 * @group Business
 * @group Checkout
 * @group Checker
 * @group OrderPlacementCheckerTest
 * Add your own group annotations below this line
 */
class OrderPlacementCheckerTest extends Unit
{
    protected const int CONSENT_LIMIT_AMOUNT = 10000;

    protected const int JUST_BELOW_LIMIT_AMOUNT = 9999;

    protected const int JUST_ABOVE_LIMIT_AMOUNT = 10001;

    protected const int SMALL_AMOUNT = 100;

    protected const string CURRENCY_EUR = 'EUR';

    protected const string CURRENCY_CHF = 'CHF';

    protected const string UNKNOWN_CONSENT_UUID = 'unknown-consent-uuid';

    protected const string OTHER_REQUEST_CONSENT_UUID = 'other-request-consent-uuid';

    protected const string MERCHANT_REFERENCE = 'MER000001';

    protected AgenticCommerceBusinessTester $tester;

    /**
     * @dataProvider customerCaseDataProvider
     */
    public function testGivenACustomerWhenCheckingThenTheConsentLimitDecides(
        ?int $consentLimit,
        int $grandTotal,
        string $expectedResult,
        ?string $expectedReason
    ): void {
        // Arrange
        $setup = $this->tester->haveCustomerConsent(consentLimit: $consentLimit);
        $quoteTransfer = $this->tester->haveQuoteFor($setup, grandTotal: $grandTotal);

        $this->haveRequestConsentOf($setup);

        // Act
        $checkTransfer = $this->tester->getFactory()->createOrderPlacementChecker()->check($this->tester->buildCheckRequest($setup, $quoteTransfer));

        // Assert
        $this->assertSame($expectedResult, $checkTransfer->getResult());
        $this->assertSame($expectedReason, $checkTransfer->getReason());
    }

    /**
     * @return array<string, array{int|null, int, string, string|null}>
     */
    public static function customerCaseDataProvider(): array
    {
        return [
            'within limit' => [static::CONSENT_LIMIT_AMOUNT, static::JUST_BELOW_LIMIT_AMOUNT, AgenticCommerceConfig::RESULT_ALLOWED, null],
            'exactly the limit' => [static::CONSENT_LIMIT_AMOUNT, static::CONSENT_LIMIT_AMOUNT, AgenticCommerceConfig::RESULT_ALLOWED, null],
            'above limit' => [static::CONSENT_LIMIT_AMOUNT, static::JUST_ABOVE_LIMIT_AMOUNT, AgenticCommerceConfig::RESULT_REFUSED, AgenticCommerceConfig::REASON_LIMIT_EXCEEDED],
            'no limit' => [null, static::SMALL_AMOUNT, AgenticCommerceConfig::RESULT_REFUSED, AgenticCommerceConfig::REASON_NO_LIMIT_FOR_CUSTOMER],
        ];
    }

    public function testGivenARevokedConsentWhenCheckingThenItIsRefusedAsConsentInactive(): void
    {
        // Arrange
        $setup = $this->tester->haveCustomerConsent(consentLimit: static::CONSENT_LIMIT_AMOUNT);
        $this->tester->revokeConsent($setup);
        $quoteTransfer = $this->tester->haveQuoteFor($setup, grandTotal: static::SMALL_AMOUNT);

        $this->haveRequestConsentOf($setup);

        // Act
        $checkTransfer = $this->tester->getFactory()->createOrderPlacementChecker()->check($this->tester->buildCheckRequest($setup, $quoteTransfer));

        // Assert
        $this->assertSame(AgenticCommerceConfig::REASON_CONSENT_INACTIVE, $checkTransfer->getReason());
    }

    public function testGivenAnExpiredConsentWhenCheckingThenItIsRefusedAsConsentInactive(): void
    {
        // Arrange
        $setup = $this->tester->haveCustomerConsent(consentLimit: static::CONSENT_LIMIT_AMOUNT);
        $this->tester->expireConsent($setup);
        $quoteTransfer = $this->tester->haveQuoteFor($setup, grandTotal: static::SMALL_AMOUNT);

        $this->haveRequestConsentOf($setup);

        // Act
        $checkTransfer = $this->tester->getFactory()->createOrderPlacementChecker()->check($this->tester->buildCheckRequest($setup, $quoteTransfer));

        // Assert
        $this->assertSame(AgenticCommerceConfig::REASON_CONSENT_INACTIVE, $checkTransfer->getReason());
    }

    public function testGivenAnUnknownConsentUuidWhenCheckingThenItIsRefusedAsConsentInactive(): void
    {
        // Arrange
        $setup = $this->tester->haveCustomerConsent(consentLimit: static::CONSENT_LIMIT_AMOUNT);
        $checkRequestTransfer = (new AgenticCommerceOrderPlacementCheckRequestTransfer())
            ->setConsent((new AgenticCommerceConsentTransfer())->setUuid(static::UNKNOWN_CONSENT_UUID))
            ->setQuote($this->tester->haveQuoteFor($setup, grandTotal: static::SMALL_AMOUNT));

        // Act
        $checkTransfer = $this->tester->getFactory()->createOrderPlacementChecker()->check($checkRequestTransfer);

        // Assert
        $this->assertSame(AgenticCommerceConfig::REASON_CONSENT_INACTIVE, $checkTransfer->getReason());
    }

    public function testGivenAConsentUuidOnTheRequestConsentWhenCheckingThenTheConsentIsLoadedByIt(): void
    {
        // Arrange
        $setup = $this->tester->haveCustomerConsent(consentLimit: static::CONSENT_LIMIT_AMOUNT);
        $checkRequestTransfer = (new AgenticCommerceOrderPlacementCheckRequestTransfer())
            ->setConsent((new AgenticCommerceConsentTransfer())->setUuid($setup->findConsent()->getUuidOrFail()))
            ->setQuote($this->tester->haveQuoteFor($setup, grandTotal: static::JUST_ABOVE_LIMIT_AMOUNT));

        // Act
        $checkTransfer = $this->tester->getFactory()->createOrderPlacementChecker()->check($checkRequestTransfer);

        // Assert
        $this->assertSame(AgenticCommerceConfig::REASON_LIMIT_EXCEEDED, $checkTransfer->getReason());
    }

    public function testGivenAQuoteCheckedOutByAnotherCustomerWhenCheckingThenItIsRefusedAsConsentMismatch(): void
    {
        // Arrange
        $setup = $this->tester->haveCustomerConsent(consentLimit: static::CONSENT_LIMIT_AMOUNT);
        $quoteTransfer = $this->tester->haveQuoteFor($setup, grandTotal: static::SMALL_AMOUNT)->setCustomer($this->tester->haveCustomer());

        $this->haveRequestConsentOf($setup);

        // Act
        $checkTransfer = $this->tester->getFactory()->createOrderPlacementChecker()->check($this->tester->buildCheckRequest($setup, $quoteTransfer));

        // Assert
        $this->assertSame(AgenticCommerceConfig::REASON_CONSENT_MISMATCH, $checkTransfer->getReason());
    }

    public function testGivenAConsentOfCompanyUserACheckedOutAsCompanyUserBWhenCheckingThenItIsRefusedAsConsentMismatch(): void
    {
        // Arrange
        $setup = $this->tester->haveCustomerWithTwoCompanyUsersAndConsentForTheFirst();
        $quoteTransfer = $this->tester->haveQuoteForSecondCompanyUser($setup, grandTotal: static::SMALL_AMOUNT);

        $this->haveRequestConsentOf($setup);

        // Act
        $checkTransfer = $this->tester->getFactory()->createOrderPlacementChecker()->check($this->tester->buildCheckRequest($setup, $quoteTransfer));

        // Assert
        $this->assertSame(AgenticCommerceConfig::REASON_CONSENT_MISMATCH, $checkTransfer->getReason());
    }

    public function testGivenAConsentWithoutTheOrderPlaceScopeWhenCheckingThenItIsRefusedAsScopeMissingWhateverTheContextClaims(): void
    {
        // Arrange
        $setup = $this->tester->haveCustomerConsent(consentLimit: static::CONSENT_LIMIT_AMOUNT);
        $this->tester->removeOrderPlaceScope($setup);
        $quoteTransfer = $this->tester->haveQuoteFor($setup, grandTotal: static::SMALL_AMOUNT);

        $this->haveRequestConsentOf($setup);

        // Act
        $checkTransfer = $this->tester->getFactory()->createOrderPlacementChecker()->check($this->tester->buildCheckRequest($setup, $quoteTransfer));

        // Assert
        $this->assertSame(AgenticCommerceConfig::REASON_SCOPE_MISSING, $checkTransfer->getReason());
    }

    public function testGivenAConsentWithoutTheOrderPlaceScopeWhenCheckingThenTheRefusingRuleIsLoggedAtInfoLevel(): void
    {
        // Arrange
        $setup = $this->tester->haveCustomerConsent(consentLimit: static::CONSENT_LIMIT_AMOUNT);
        $this->tester->removeOrderPlaceScope($setup);
        $quoteTransfer = $this->tester->haveQuoteFor($setup, grandTotal: static::SMALL_AMOUNT);
        $recordingLogger = new RecordingLogger();
        $this->tester->mockFactoryMethod('getLogger', $recordingLogger);

        $this->haveRequestConsentOf($setup);

        // Act
        $this->tester->getFactory()->createOrderPlacementChecker()->check($this->tester->buildCheckRequest($setup, $quoteTransfer));

        // Assert
        $records = $recordingLogger->getRecords();
        $this->assertCount(1, $records);
        $this->assertSame(LogLevel::INFO, $records[0]['level']);
        $this->assertSame([
            'consentUuid' => $setup->getConsentUuid(),
            'refusedBy' => OrderPlaceScopeOrderPlacementRule::class,
            'reason' => AgenticCommerceConfig::REASON_SCOPE_MISSING,
        ], $records[0]['context']);
    }

    public function testGivenAQuoteInAnotherCurrencyThanTheLimitWhenCheckingThenItIsRefusedAsLimitExceeded(): void
    {
        // Arrange
        $setup = $this->tester->haveCustomerConsent(consentLimit: static::CONSENT_LIMIT_AMOUNT, currency: static::CURRENCY_EUR);
        $quoteTransfer = $this->tester->haveQuoteFor($setup, grandTotal: static::SMALL_AMOUNT, currency: static::CURRENCY_CHF);

        $this->haveRequestConsentOf($setup);

        // Act
        $checkTransfer = $this->tester->getFactory()->createOrderPlacementChecker()->check($this->tester->buildCheckRequest($setup, $quoteTransfer));

        // Assert
        $this->assertSame(AgenticCommerceConfig::REASON_LIMIT_EXCEEDED, $checkTransfer->getReason());
    }

    public function testGivenACompanyUserAboveTheConsentLimitWhenCheckingThenItIsRefusedBeforeTheCheckerPluginIsAsked(): void
    {
        // Arrange
        $checkerPlugin = $this->tester->createCheckerPlugin(principalType: AgenticCommerceConfig::PRINCIPAL_TYPE_COMPANY_USER, result: AgenticCommerceConfig::RESULT_ALLOWED);
        $this->tester->setOrderPlacementCheckerPlugins([$checkerPlugin]);
        $setup = $this->tester->haveCompanyUserConsent(consentLimit: static::CONSENT_LIMIT_AMOUNT);
        $quoteTransfer = $this->tester->haveQuoteFor($setup, grandTotal: static::JUST_ABOVE_LIMIT_AMOUNT);

        $this->haveRequestConsentOf($setup);

        // Act
        $checkTransfer = $this->tester->getFactory()->createOrderPlacementChecker()->check($this->tester->buildCheckRequest($setup, $quoteTransfer));

        // Assert
        $this->assertSame(AgenticCommerceConfig::REASON_LIMIT_EXCEEDED, $checkTransfer->getReason());
        $this->assertSame(0, $checkerPlugin->countChecks());
    }

    public function testGivenACheckerPluginRequiringApprovalWhenCheckingThenItsResultIsReturned(): void
    {
        // Arrange
        $this->tester->setOrderPlacementCheckerPlugins([
            $this->tester->createCheckerPlugin(
                principalType: AgenticCommerceConfig::PRINCIPAL_TYPE_COMPANY_USER,
                result: AgenticCommerceConfig::RESULT_REQUIRES_APPROVAL,
                approvalStatus: AgenticCommerceConfig::APPROVAL_STATUS_NONE,
            ),
        ]);
        $setup = $this->tester->haveCompanyUserConsent(consentLimit: null);
        $quoteTransfer = $this->tester->haveQuoteFor($setup, grandTotal: static::SMALL_AMOUNT);

        $this->haveRequestConsentOf($setup);

        // Act
        $checkTransfer = $this->tester->getFactory()->createOrderPlacementChecker()->check($this->tester->buildCheckRequest($setup, $quoteTransfer));

        // Assert
        $this->assertSame(AgenticCommerceConfig::RESULT_REQUIRES_APPROVAL, $checkTransfer->getResult());
        $this->assertSame(AgenticCommerceConfig::APPROVAL_STATUS_NONE, $checkTransfer->getApprovalStatus());
    }

    public function testGivenACheckerPluginNotApplicableForThePrincipalWhenCheckingThenItIsNotAsked(): void
    {
        // Arrange
        $checkerPlugin = $this->tester->createCheckerPlugin(principalType: AgenticCommerceConfig::PRINCIPAL_TYPE_COMPANY_USER, result: AgenticCommerceConfig::RESULT_REFUSED);
        $this->tester->setOrderPlacementCheckerPlugins([$checkerPlugin]);
        $setup = $this->tester->haveCustomerConsent(consentLimit: static::CONSENT_LIMIT_AMOUNT);
        $quoteTransfer = $this->tester->haveQuoteFor($setup, grandTotal: static::SMALL_AMOUNT);

        $this->haveRequestConsentOf($setup);

        // Act
        $checkTransfer = $this->tester->getFactory()->createOrderPlacementChecker()->check($this->tester->buildCheckRequest($setup, $quoteTransfer));

        // Assert
        $this->assertSame(AgenticCommerceConfig::RESULT_ALLOWED, $checkTransfer->getResult());
        $this->assertSame(0, $checkerPlugin->countChecks());
    }

    public function testGivenAQuoteWithoutTotalsWhenCheckingThenItIsRefusedAsLimitExceeded(): void
    {
        // Arrange
        $setup = $this->tester->haveCustomerConsent(consentLimit: static::CONSENT_LIMIT_AMOUNT);
        $quoteTransfer = $this->tester->haveQuoteFor($setup, grandTotal: static::SMALL_AMOUNT)->setTotals(null);

        $this->haveRequestConsentOf($setup);

        // Act
        $checkTransfer = $this->tester->getFactory()->createOrderPlacementChecker()->check($this->tester->buildCheckRequest($setup, $quoteTransfer));

        // Assert
        $this->assertSame(AgenticCommerceConfig::RESULT_REFUSED, $checkTransfer->getResult());
        $this->assertSame(AgenticCommerceConfig::REASON_LIMIT_EXCEEDED, $checkTransfer->getReason());
    }

    public function testGivenAQuoteWithTotalsWithoutGrandTotalWhenCheckingThenItIsRefusedAsLimitExceeded(): void
    {
        // Arrange
        $setup = $this->tester->haveCustomerConsent(consentLimit: static::CONSENT_LIMIT_AMOUNT);
        $quoteTransfer = $this->tester->haveQuoteFor($setup, grandTotal: static::SMALL_AMOUNT)->setTotals(new TotalsTransfer());

        $this->haveRequestConsentOf($setup);

        // Act
        $checkTransfer = $this->tester->getFactory()->createOrderPlacementChecker()->check($this->tester->buildCheckRequest($setup, $quoteTransfer));

        // Assert
        $this->assertSame(AgenticCommerceConfig::RESULT_REFUSED, $checkTransfer->getResult());
        $this->assertSame(AgenticCommerceConfig::REASON_LIMIT_EXCEEDED, $checkTransfer->getReason());
    }

    public function testGivenAQuoteWithoutCurrencyWhenCheckingThenItIsRefusedAsLimitExceeded(): void
    {
        // Arrange
        $setup = $this->tester->haveCustomerConsent(consentLimit: static::CONSENT_LIMIT_AMOUNT);
        $quoteTransfer = $this->tester->haveQuoteFor($setup, grandTotal: static::SMALL_AMOUNT)->setCurrency(null);

        $this->haveRequestConsentOf($setup);

        // Act
        $checkTransfer = $this->tester->getFactory()->createOrderPlacementChecker()->check($this->tester->buildCheckRequest($setup, $quoteTransfer));

        // Assert
        $this->assertSame(AgenticCommerceConfig::RESULT_REFUSED, $checkTransfer->getResult());
        $this->assertSame(AgenticCommerceConfig::REASON_LIMIT_EXCEEDED, $checkTransfer->getReason());
    }

    public function testGivenAStoredLimitWithoutAmountWhenCheckingThenItIsRefusedAsLimitExceeded(): void
    {
        // Arrange
        $setup = $this->tester->haveCustomerConsent(consentLimit: null);
        $this->tester->haveAgenticCommerceConsentConstraint(
            $setup->findConsent(),
            AgenticCommerceConfig::CONSTRAINT_TYPE_ORDER_TOTAL_LIMIT,
            ['currency' => static::CURRENCY_EUR],
        );
        $quoteTransfer = $this->tester->haveQuoteFor($setup, grandTotal: static::SMALL_AMOUNT);

        $this->haveRequestConsentOf($setup);

        // Act
        $checkTransfer = $this->tester->getFactory()->createOrderPlacementChecker()->check($this->tester->buildCheckRequest($setup, $quoteTransfer));

        // Assert
        $this->assertSame(AgenticCommerceConfig::RESULT_REFUSED, $checkTransfer->getResult());
        $this->assertSame(AgenticCommerceConfig::REASON_LIMIT_EXCEEDED, $checkTransfer->getReason());
    }

    public function testGivenARequestWithOnlyAContextWhenCheckingThenTheCheckerPluginGetsTheLoadedConsentOfThePrincipal(): void
    {
        // Arrange
        $checkerPlugin = $this->tester->createCheckerPlugin(principalType: AgenticCommerceConfig::PRINCIPAL_TYPE_COMPANY_USER, result: AgenticCommerceConfig::RESULT_ALLOWED);
        $this->tester->setOrderPlacementCheckerPlugins([$checkerPlugin]);
        $setup = $this->tester->haveCompanyUserConsent(consentLimit: null);
        $checkRequestTransfer = $this->tester->buildCheckRequest($setup, $this->tester->haveQuoteFor($setup, grandTotal: static::SMALL_AMOUNT));

        $this->haveRequestConsentOf($setup);

        // Act
        $this->tester->getFactory()->createOrderPlacementChecker()->check($checkRequestTransfer);

        // Assert
        $this->assertNull($checkRequestTransfer->getConsent());
        $this->assertSame(
            $setup->findConsent()->getPrincipalReference(),
            $checkerPlugin->findLastCheckRequest()->getConsentOrFail()->getPrincipalReference(),
        );
    }

    public function testGivenAClientRequestWithoutARequestConsentWhenCheckingThenItIsRefusedAsConsentMismatch(): void
    {
        // Arrange
        $setup = $this->tester->haveCustomerConsent(consentLimit: static::CONSENT_LIMIT_AMOUNT);
        $quoteTransfer = $this->tester->haveQuoteFor($setup, grandTotal: static::SMALL_AMOUNT);

        // Act
        $checkTransfer = $this->tester->getFactory()->createOrderPlacementChecker()->check($this->tester->buildCheckRequest($setup, $quoteTransfer));

        // Assert
        $this->assertSame(AgenticCommerceConfig::RESULT_REFUSED, $checkTransfer->getResult());
        $this->assertSame(AgenticCommerceConfig::REASON_CONSENT_MISMATCH, $checkTransfer->getReason());
    }

    public function testGivenAClientRequestCarryingAnotherConsentWhenCheckingThenItIsRefusedAsConsentMismatch(): void
    {
        // Arrange
        $setup = $this->tester->haveCustomerConsent(consentLimit: static::CONSENT_LIMIT_AMOUNT);
        $quoteTransfer = $this->tester->haveQuoteFor($setup, grandTotal: static::SMALL_AMOUNT);
        $this->tester->haveRequestConsentUuid(static::OTHER_REQUEST_CONSENT_UUID);

        // Act
        $checkTransfer = $this->tester->getFactory()->createOrderPlacementChecker()->check($this->tester->buildCheckRequest($setup, $quoteTransfer));

        // Assert
        $this->assertSame(AgenticCommerceConfig::RESULT_REFUSED, $checkTransfer->getResult());
        $this->assertSame(AgenticCommerceConfig::REASON_CONSENT_MISMATCH, $checkTransfer->getReason());
    }

    public function testGivenAStoredLimitWithoutCurrencyAndAQuoteWithoutCurrencyWhenCheckingThenItIsRefusedAsLimitExceeded(): void
    {
        // Arrange
        $setup = $this->tester->haveCustomerConsent(consentLimit: null);
        $this->tester->haveAgenticCommerceConsentConstraint(
            $setup->findConsent(),
            AgenticCommerceConfig::CONSTRAINT_TYPE_ORDER_TOTAL_LIMIT,
            [AgenticCommerceConfig::CONSTRAINT_VALUE_KEY_AMOUNT => static::CONSENT_LIMIT_AMOUNT],
        );
        $quoteTransfer = $this->tester->haveQuoteFor($setup, grandTotal: static::SMALL_AMOUNT)->setCurrency(null);
        $this->haveRequestConsentOf($setup);

        // Act
        $checkTransfer = $this->tester->getFactory()->createOrderPlacementChecker()->check($this->tester->buildCheckRequest($setup, $quoteTransfer));

        // Assert
        $this->assertSame(AgenticCommerceConfig::RESULT_REFUSED, $checkTransfer->getResult());
        $this->assertSame(AgenticCommerceConfig::REASON_LIMIT_EXCEEDED, $checkTransfer->getReason());
    }

    public function testGivenACompanyUserConsentWithoutConstraintsWhenNoCheckerPluginAppliesThenItIsRefusedAsNotChecked(): void
    {
        // Arrange
        $this->tester->setOrderPlacementCheckerPlugins([
            $this->tester->createCheckerPlugin(principalType: AgenticCommerceConfig::PRINCIPAL_TYPE_CUSTOMER, result: AgenticCommerceConfig::RESULT_ALLOWED),
        ]);
        $setup = $this->tester->haveCompanyUserConsent(consentLimit: null);
        $quoteTransfer = $this->tester->haveQuoteFor($setup, grandTotal: static::SMALL_AMOUNT);

        $this->haveRequestConsentOf($setup);

        // Act
        $checkTransfer = $this->tester->getFactory()->createOrderPlacementChecker()->check($this->tester->buildCheckRequest($setup, $quoteTransfer));

        // Assert
        $this->assertSame(AgenticCommerceConfig::RESULT_REFUSED, $checkTransfer->getResult());
        $this->assertSame(AgenticCommerceConfig::REASON_NOT_CHECKED, $checkTransfer->getReason());
    }

    /**
     * @dataProvider refusingConstraintCheckerDataProvider
     */
    public function testGivenAConstraintCheckerRefusingTheQuoteWhenCheckingThenItsRefusalIsReturned(string $constraintType, string $refusalReason): void
    {
        // Arrange
        $setup = $this->haveCustomerConsentWithConstraintsOf([$constraintType]);
        $this->tester->setOrderConstraintCheckerPlugins([
            new OrderTotalLimitOrderConstraintCheckerPlugin(),
            $this->tester->createOrderConstraintCheckerPlugin($constraintType, $refusalReason),
        ]);
        $quoteTransfer = $this->tester->haveQuoteFor($setup, grandTotal: static::SMALL_AMOUNT);

        $this->haveRequestConsentOf($setup);

        // Act
        $checkTransfer = $this->tester->getFactory()->createOrderPlacementChecker()->check($this->tester->buildCheckRequest($setup, $quoteTransfer));

        // Assert
        $this->assertSame(AgenticCommerceConfig::RESULT_REFUSED, $checkTransfer->getResult());
        $this->assertSame($refusalReason, $checkTransfer->getReason());
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function refusingConstraintCheckerDataProvider(): array
    {
        return [
            'merchant allowlist' => [AgenticCommerceConfig::CONSTRAINT_TYPE_MERCHANT_ALLOWLIST, AgenticCommerceConfig::REASON_MERCHANT_NOT_ALLOWED],
            'category allowlist' => [AgenticCommerceConfig::CONSTRAINT_TYPE_CATEGORY_ALLOWLIST, AgenticCommerceConfig::REASON_CATEGORY_NOT_ALLOWED],
            'order budget' => [AgenticCommerceConfig::CONSTRAINT_TYPE_ORDER_BUDGET, AgenticCommerceConfig::REASON_BUDGET_EXCEEDED],
        ];
    }

    public function testGivenAConstraintCheckerAllowingTheQuoteWhenCheckingThenTheOrderIsAllowed(): void
    {
        // Arrange
        $setup = $this->haveCustomerConsentWithConstraintsOf([AgenticCommerceConfig::CONSTRAINT_TYPE_MERCHANT_ALLOWLIST]);
        $merchantAllowlistCheckerPlugin = $this->tester->createOrderConstraintCheckerPlugin(AgenticCommerceConfig::CONSTRAINT_TYPE_MERCHANT_ALLOWLIST);
        $this->tester->setOrderConstraintCheckerPlugins([new OrderTotalLimitOrderConstraintCheckerPlugin(), $merchantAllowlistCheckerPlugin]);
        $quoteTransfer = $this->tester->haveQuoteFor($setup, grandTotal: static::SMALL_AMOUNT);

        $this->haveRequestConsentOf($setup);

        // Act
        $checkTransfer = $this->tester->getFactory()->createOrderPlacementChecker()->check($this->tester->buildCheckRequest($setup, $quoteTransfer));

        // Assert
        $this->assertSame(AgenticCommerceConfig::RESULT_ALLOWED, $checkTransfer->getResult());
        $this->assertSame(1, $merchantAllowlistCheckerPlugin->countChecks());
    }

    public function testGivenTwoRefusingConstraintCheckersWhenCheckingThenTheFirstInStackOrderWins(): void
    {
        // Arrange
        $setup = $this->haveCustomerConsentWithConstraintsOf([
            AgenticCommerceConfig::CONSTRAINT_TYPE_MERCHANT_ALLOWLIST,
            AgenticCommerceConfig::CONSTRAINT_TYPE_CATEGORY_ALLOWLIST,
        ]);
        $merchantAllowlistCheckerPlugin = $this->tester->createOrderConstraintCheckerPlugin(
            AgenticCommerceConfig::CONSTRAINT_TYPE_MERCHANT_ALLOWLIST,
            AgenticCommerceConfig::REASON_MERCHANT_NOT_ALLOWED,
        );
        $this->tester->setOrderConstraintCheckerPlugins([
            new OrderTotalLimitOrderConstraintCheckerPlugin(),
            $this->tester->createOrderConstraintCheckerPlugin(AgenticCommerceConfig::CONSTRAINT_TYPE_CATEGORY_ALLOWLIST, AgenticCommerceConfig::REASON_CATEGORY_NOT_ALLOWED),
            $merchantAllowlistCheckerPlugin,
        ]);
        $quoteTransfer = $this->tester->haveQuoteFor($setup, grandTotal: static::SMALL_AMOUNT);

        $this->haveRequestConsentOf($setup);

        // Act
        $checkTransfer = $this->tester->getFactory()->createOrderPlacementChecker()->check($this->tester->buildCheckRequest($setup, $quoteTransfer));

        // Assert
        $this->assertSame(AgenticCommerceConfig::REASON_CATEGORY_NOT_ALLOWED, $checkTransfer->getReason());
        $this->assertSame(0, $merchantAllowlistCheckerPlugin->countChecks());
    }

    public function testGivenAStoredConstraintWithoutAMatchingCheckerWhenCheckingThenAConfigurationExceptionIsThrown(): void
    {
        // Arrange
        $setup = $this->haveCustomerConsentWithConstraintsOf([AgenticCommerceConfig::CONSTRAINT_TYPE_MERCHANT_ALLOWLIST]);
        $this->tester->setOrderConstraintCheckerPlugins([new OrderTotalLimitOrderConstraintCheckerPlugin()]);
        $quoteTransfer = $this->tester->haveQuoteFor($setup, grandTotal: static::SMALL_AMOUNT);

        $this->haveRequestConsentOf($setup);

        // Assert
        $this->expectException(AgenticCommerceConfigurationException::class);
        $this->expectExceptionMessageMatches(sprintf('/"%s"/', AgenticCommerceConfig::CONSTRAINT_TYPE_MERCHANT_ALLOWLIST));

        // Act
        $this->tester->getFactory()->createOrderPlacementChecker()->check($this->tester->buildCheckRequest($setup, $quoteTransfer));
    }

    public function testGivenAStoredConstraintWithoutAMatchingCheckerWhenCheckingThenNoCheckerIsAsked(): void
    {
        // Arrange
        $setup = $this->haveCustomerConsentWithConstraintsOf([AgenticCommerceConfig::CONSTRAINT_TYPE_MERCHANT_ALLOWLIST]);
        $orderTotalLimitCheckerPlugin = $this->tester->createOrderConstraintCheckerPlugin(AgenticCommerceConfig::CONSTRAINT_TYPE_ORDER_TOTAL_LIMIT);
        $this->tester->setOrderConstraintCheckerPlugins([$orderTotalLimitCheckerPlugin]);
        $quoteTransfer = $this->tester->haveQuoteFor($setup, grandTotal: static::SMALL_AMOUNT);

        $this->haveRequestConsentOf($setup);

        // Act
        $exceptionClass = null;

        try {
            $this->tester->getFactory()->createOrderPlacementChecker()->check($this->tester->buildCheckRequest($setup, $quoteTransfer));
        } catch (AgenticCommerceConfigurationException $exception) {
            $exceptionClass = $exception::class;
        }

        // Assert
        $this->assertSame(AgenticCommerceConfigurationException::class, $exceptionClass);
        $this->assertSame(0, $orderTotalLimitCheckerPlugin->countChecks());
    }

    /**
     * @param list<string> $constraintTypes
     */
    protected function haveCustomerConsentWithConstraintsOf(array $constraintTypes): AgenticCommerceOrderPlacementSetup
    {
        $setup = $this->tester->haveCustomerConsent(consentLimit: static::CONSENT_LIMIT_AMOUNT);
        $this->tester->declareConsentConstraintTypes([AgenticCommerceConfig::CONSTRAINT_TYPE_ORDER_TOTAL_LIMIT, ...$constraintTypes]);

        foreach ($constraintTypes as $constraintType) {
            $this->tester->haveAgenticCommerceConsentConstraint(
                $setup->findConsent(),
                $constraintType,
                [AgenticCommerceConfig::CONSTRAINT_VALUE_KEY_MERCHANT_REFERENCES => [static::MERCHANT_REFERENCE]],
            );
        }

        return $setup;
    }

    protected function haveRequestConsentOf(AgenticCommerceOrderPlacementSetup $setup): void
    {
        $this->tester->haveRequestConsentUuid($setup->findConsent()->getUuidOrFail());
    }
}
