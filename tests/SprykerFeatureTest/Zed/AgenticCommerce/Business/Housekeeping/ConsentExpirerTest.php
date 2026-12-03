<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeatureTest\Zed\AgenticCommerce\Business\Housekeeping;

use ArrayObject;
use Codeception\Stub;
use Codeception\Test\Unit;
use Generated\Shared\Transfer\AgenticCommerceConsentTransfer;
use SprykerFeature\Shared\AgenticCommerce\AgenticCommerceConfig;
use SprykerFeature\Zed\AgenticCommerce\AgenticCommerceConfig as ZedAgenticCommerceConfig;
use SprykerFeature\Zed\AgenticCommerce\Business\Consent\ConsentCacheInvalidatorInterface;
use SprykerFeature\Zed\AgenticCommerce\Business\Consent\ConsentEventWriter;
use SprykerFeature\Zed\AgenticCommerce\Business\Housekeeping\ConsentExpirer;
use SprykerFeature\Zed\AgenticCommerce\Business\Housekeeping\HousekeepingBatchWalker;
use SprykerFeature\Zed\AgenticCommerce\Dependency\Plugin\AgenticCommerceConsentPostRevokePluginInterface;
use SprykerFeature\Zed\AgenticCommerce\Persistence\AgenticCommerceEntityManager;
use SprykerFeature\Zed\AgenticCommerce\Persistence\AgenticCommerceRepositoryInterface;
use SprykerFeatureTest\Zed\AgenticCommerce\AgenticCommerceBusinessTester;

/**
 * Auto-generated group annotations
 *
 * @group SprykerFeatureTest
 * @group Zed
 * @group AgenticCommerce
 * @group Business
 * @group Housekeeping
 * @group ConsentExpirerTest
 * Add your own group annotations below this line
 */
class ConsentExpirerTest extends Unit
{
    protected AgenticCommerceBusinessTester $tester;

    public function testGivenAParallelRunExpiredTheConsentAfterThisRunReadItWhenThisRunExpiresThenItWritesNoEventAndRunsNoPostWork(): void
    {
        // Arrange
        $consentTransfer = $this->tester->haveAgenticCommerceConsent([AgenticCommerceConsentTransfer::EXPIRES_AT => '-1 minute']);
        $this->tester->getFactory()->createHousekeepingRunner()->run();
        $postWorkCalls = new ArrayObject();
        $consentExpirer = $this->createConsentExpirerThatReadsOnce($consentTransfer, $postWorkCalls);

        // Act
        $expiredConsentCount = $consentExpirer->clean();

        // Assert
        $this->assertSame(0, $expiredConsentCount);
        $this->assertCount(1, $this->tester->getConsentEventsOfType($consentTransfer, AgenticCommerceConfig::CONSENT_EVENT_EXPIRED));
        $this->assertNotContains('postRevoke', $postWorkCalls->getArrayCopy());
        $this->assertSame([], array_filter(
            $postWorkCalls->getArrayCopy(),
            static fn (string $postWorkCall): bool => str_starts_with($postWorkCall, 'invalidate:') && $postWorkCall !== 'invalidate:0',
        ));
    }

    /**
     * @param \ArrayObject<int, string> $postWorkCalls
     */
    protected function createConsentExpirerThatReadsOnce(AgenticCommerceConsentTransfer $staleConsentTransfer, ArrayObject $postWorkCalls): ConsentExpirer
    {
        $candidateBatches = [[$staleConsentTransfer]];
        $agenticCommerceRepository = Stub::makeEmpty(AgenticCommerceRepositoryInterface::class, [
            'getAgenticCommerceConsentsPastExpiry' => function () use (&$candidateBatches): array {
                return array_shift($candidateBatches) ?? [];
            },
        ]);
        $consentCacheInvalidator = Stub::makeEmpty(ConsentCacheInvalidatorInterface::class, [
            'invalidateConsents' => function (array $agenticCommerceConsentTransfers) use ($postWorkCalls): void {
                $postWorkCalls[] = sprintf('invalidate:%d', count($agenticCommerceConsentTransfers));
            },
        ]);
        $postRevokePlugin = Stub::makeEmpty(AgenticCommerceConsentPostRevokePluginInterface::class, [
            'postRevoke' => function () use ($postWorkCalls): void {
                $postWorkCalls[] = 'postRevoke';
            },
        ]);

        return new ConsentExpirer(
            $agenticCommerceRepository,
            new AgenticCommerceEntityManager(),
            new ConsentEventWriter(new AgenticCommerceEntityManager(), new ZedAgenticCommerceConfig()),
            [$postRevokePlugin],
            $consentCacheInvalidator,
            new HousekeepingBatchWalker(new ZedAgenticCommerceConfig()),
        );
    }
}
