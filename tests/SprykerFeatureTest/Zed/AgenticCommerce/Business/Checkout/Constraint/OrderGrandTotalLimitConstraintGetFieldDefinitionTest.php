<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeatureTest\Zed\AgenticCommerce\Business\Checkout\Constraint;

use Codeception\Test\Unit;
use Generated\Shared\Transfer\AgenticCommerceConstraintFieldRequestTransfer;
use Spryker\Shared\Kernel\Transfer\Exception\NullValueException;
use SprykerFeature\Shared\AgenticCommerce\AgenticCommerceConfig;
use SprykerFeatureTest\Zed\AgenticCommerce\AgenticCommerceBusinessTester;

/**
 * Auto-generated group annotations
 *
 * @group SprykerFeatureTest
 * @group Zed
 * @group AgenticCommerce
 * @group Business
 * @group Checkout
 * @group Constraint
 * @group OrderGrandTotalLimitConstraintGetFieldDefinitionTest
 * Add your own group annotations below this line
 */
class OrderGrandTotalLimitConstraintGetFieldDefinitionTest extends Unit
{
    protected const string CURRENCY_CODE = 'EUR';

    protected const int ORDER_TOTAL_LIMIT = 50000;

    protected const string LABEL_GLOSSARY_KEY = 'agentic_commerce.constraint.order_total_limit';

    protected const string HINT_GLOSSARY_KEY = 'agentic_commerce.constraint.order_total_limit.hint';

    protected const string HINT_PARAMETER_LIMIT = '%limit%';

    protected AgenticCommerceBusinessTester $tester;

    public function testGivenACurrencyWhenGettingTheFieldThenItIsAMoneyFieldInThatCurrency(): void
    {
        // Arrange
        $this->tester->setOrderPlacementCheckerPlugins([]);
        $fieldRequestTransfer = $this->createFieldRequest(AgenticCommerceConfig::PRINCIPAL_TYPE_CUSTOMER);

        // Act
        $constraintFieldTransfer = $this->tester->getFactory()->createOrderGrandTotalLimitConstraint()->getFieldDefinition($fieldRequestTransfer);

        // Assert
        $this->assertSame(AgenticCommerceConfig::CONSTRAINT_INPUT_KIND_MONEY, $constraintFieldTransfer->getInputKind());
        $this->assertSame(static::LABEL_GLOSSARY_KEY, $constraintFieldTransfer->getLabelGlossaryKey());
        $this->assertSame(static::CURRENCY_CODE, $constraintFieldTransfer->getCurrencyCode());
    }

    public function testGivenAnApplicableCheckerWithALimitWhenGettingTheFieldThenTheHintCarriesTheLimit(): void
    {
        // Arrange
        $this->tester->setOrderPlacementCheckerPlugins([
            $this->tester->createCheckerPlugin(principalType: AgenticCommerceConfig::PRINCIPAL_TYPE_COMPANY_USER, orderTotalLimit: static::ORDER_TOTAL_LIMIT),
        ]);
        $fieldRequestTransfer = $this->createFieldRequest(AgenticCommerceConfig::PRINCIPAL_TYPE_COMPANY_USER);

        // Act
        $constraintFieldTransfer = $this->tester->getFactory()->createOrderGrandTotalLimitConstraint()->getFieldDefinition($fieldRequestTransfer);

        // Assert
        $this->assertSame(static::HINT_GLOSSARY_KEY, $constraintFieldTransfer->getHintGlossaryKey());
        $this->assertSame([static::HINT_PARAMETER_LIMIT => static::ORDER_TOTAL_LIMIT], $constraintFieldTransfer->getHintParameters());
    }

    public function testGivenOnlyACheckerNotApplicableForThePrincipalWhenGettingTheFieldThenNoHintIsAdded(): void
    {
        // Arrange
        $this->tester->setOrderPlacementCheckerPlugins([
            $this->tester->createCheckerPlugin(principalType: AgenticCommerceConfig::PRINCIPAL_TYPE_COMPANY_USER, orderTotalLimit: static::ORDER_TOTAL_LIMIT),
        ]);
        $fieldRequestTransfer = $this->createFieldRequest(AgenticCommerceConfig::PRINCIPAL_TYPE_CUSTOMER);

        // Act
        $constraintFieldTransfer = $this->tester->getFactory()->createOrderGrandTotalLimitConstraint()->getFieldDefinition($fieldRequestTransfer);

        // Assert
        $this->assertNull($constraintFieldTransfer->getHintGlossaryKey());
    }

    public function testGivenAnApplicableCheckerWithoutALimitForTheStoreAndCurrencyWhenGettingTheFieldThenNoHintIsAdded(): void
    {
        // Arrange
        $this->tester->setOrderPlacementCheckerPlugins([
            $this->tester->createCheckerPlugin(principalType: AgenticCommerceConfig::PRINCIPAL_TYPE_COMPANY_USER),
        ]);
        $fieldRequestTransfer = $this->createFieldRequest(AgenticCommerceConfig::PRINCIPAL_TYPE_COMPANY_USER);

        // Act
        $constraintFieldTransfer = $this->tester->getFactory()->createOrderGrandTotalLimitConstraint()->getFieldDefinition($fieldRequestTransfer);

        // Assert
        $this->assertNull($constraintFieldTransfer->getHintGlossaryKey());
    }

    public function testGivenARequestWithoutAPrincipalWhenGettingTheFieldThenANullValueExceptionIsThrown(): void
    {
        // Arrange
        $fieldRequestTransfer = $this->createFieldRequest(AgenticCommerceConfig::PRINCIPAL_TYPE_CUSTOMER)->setPrincipal(null);

        // Assert
        $this->expectException(NullValueException::class);

        // Act
        $this->tester->getFactory()->createOrderGrandTotalLimitConstraint()->getFieldDefinition($fieldRequestTransfer);
    }

    protected function createFieldRequest(string $principalType): AgenticCommerceConstraintFieldRequestTransfer
    {
        return $this->tester->createFieldRequest($principalType, [AgenticCommerceConfig::SCOPE_ORDER_PLACE], static::CURRENCY_CODE);
    }
}
