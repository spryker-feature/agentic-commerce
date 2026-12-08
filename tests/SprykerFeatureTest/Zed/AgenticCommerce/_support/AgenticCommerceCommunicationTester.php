<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeatureTest\Zed\AgenticCommerce;

use Codeception\Actor;
use Generated\Shared\Transfer\AgenticCommerceScopeTransfer;

/**
 * @method void wantToTest($text)
 * @method void wantTo($text)
 * @method void execute($callable)
 * @method void expectTo($prediction)
 * @method void expect($prediction)
 * @method void amGoingTo($argumentation)
 * @method void am($role)
 * @method void lookForwardTo($achieveValue)
 * @method void comment($description)
 * @method void pause($vars = [])
 * @method \SprykerFeature\Zed\AgenticCommerce\Business\AgenticCommerceFacadeInterface getFacade()
 *
 * @SuppressWarnings(PHPMD)
 */
class AgenticCommerceCommunicationTester extends Actor
{
    use _generated\AgenticCommerceCommunicationTesterActions;

    /**
     * @param list<\Generated\Shared\Transfer\AgenticCommerceScopeTransfer> $scopeTransfers
     *
     * @return array<string, string>
     */
    public function getGlossaryKeysByScopeName(array $scopeTransfers): array
    {
        return array_combine(
            array_map(fn (AgenticCommerceScopeTransfer $scopeTransfer): string => $scopeTransfer->getNameOrFail(), $scopeTransfers),
            array_map(fn (AgenticCommerceScopeTransfer $scopeTransfer): string => $scopeTransfer->getGlossaryKeyOrFail(), $scopeTransfers),
        );
    }
}
