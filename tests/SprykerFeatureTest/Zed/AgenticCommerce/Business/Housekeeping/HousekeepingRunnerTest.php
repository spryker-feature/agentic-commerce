<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeatureTest\Zed\AgenticCommerce\Business\Housekeeping;

use ArrayObject;
use Codeception\Test\Unit;
use Generated\Shared\Transfer\AgenticCommerceClientTransfer;
use Generated\Shared\Transfer\AgenticCommerceConsentCollectionTransfer;
use Generated\Shared\Transfer\AgenticCommerceConsentTransfer;
use SprykerFeature\Shared\AgenticCommerce\AgenticCommerceConfig;
use SprykerFeature\Zed\AgenticCommerce\AgenticCommerceDependencyProvider;
use SprykerFeature\Zed\AgenticCommerce\Business\Housekeeping\HousekeepingRunner;
use SprykerFeature\Zed\AgenticCommerce\Dependency\Plugin\AgenticCommerceConsentPostRevokePluginInterface;
use SprykerFeatureTest\Client\AgenticCommerce\Helper\RecordingLogger;
use SprykerFeatureTest\Zed\AgenticCommerce\AgenticCommerceBusinessTester;
use SprykerFeatureTest\Zed\AgenticCommerce\Helper\AgenticCommerceConsentCacheHelper;
use SprykerFeatureTest\Zed\AgenticCommerce\Helper\AgenticCommerceHousekeepingHelper;

/**
 * Auto-generated group annotations
 *
 * @group SprykerFeatureTest
 * @group Zed
 * @group AgenticCommerce
 * @group Business
 * @group Housekeeping
 * @group HousekeepingRunnerTest
 * Add your own group annotations below this line
 */
class HousekeepingRunnerTest extends Unit
{
    protected const string OLDER_THAN_RETENTION = '-400 days';

    protected const string LOG_MESSAGE_PRUNING_SKIPPED = 'agentic_commerce housekeeping skipped pruning consent events and inactive consents: no consent event retention plugin is wired, so events orders reference could not be kept.';

    protected AgenticCommerceBusinessTester $tester;

    protected function _before(): void
    {
        parent::_before();

        $this->tester->setConsentEventRetentionPlugins([$this->tester->createRetentionPlugin([])]);
        $this->cleanUpExistingHousekeepingCandidates();
    }

    public function testGivenAnActiveConsentPastItsExpiryWhenHousekeepingRunsThenItIsExpiredWithOneEventAndNoCacheEntry(): void
    {
        // Arrange
        $consentTransfer = $this->tester->haveAgenticCommerceConsent([AgenticCommerceConsentTransfer::EXPIRES_AT => '-1 minute']);
        $this->tester->primeConsentCache($consentTransfer);

        // Act
        $reportTransfer = $this->tester->getFactory()->createHousekeepingRunner()->run();

        // Assert
        $this->assertSame(1, $reportTransfer->getExpiredConsentCount());
        $this->assertSame(AgenticCommerceConfig::CONSENT_STATUS_EXPIRED, $this->tester->findConsentByUuid($consentTransfer->getUuidOrFail())->getStatus());
        $this->assertCount(1, $this->tester->getConsentEventsOfType($consentTransfer, AgenticCommerceConfig::CONSENT_EVENT_EXPIRED));
        $this->assertSame(AgenticCommerceConsentCacheHelper::VALUE_TOMBSTONE, $this->tester->findRawConsentCacheValue($consentTransfer));
    }

    public function testGivenAnActiveConsentPastItsExpiryWhenHousekeepingRunsThenTheExpiredEventIsWrittenBySystem(): void
    {
        // Arrange
        $consentTransfer = $this->tester->haveAgenticCommerceConsent([AgenticCommerceConsentTransfer::EXPIRES_AT => '-1 minute']);

        // Act
        $this->tester->getFactory()->createHousekeepingRunner()->run();

        // Assert
        $expiredEventTransfers = $this->tester->getConsentEventsOfType($consentTransfer, AgenticCommerceConfig::CONSENT_EVENT_EXPIRED);
        $this->assertSame(AgenticCommerceConfig::CONSENT_ACTOR_SYSTEM, $expiredEventTransfers[0]->getActor());
        $this->assertSame($consentTransfer->getGrantedScopes(), $expiredEventTransfers[0]->getScopes());
    }

    public function testGivenAnActiveConsentPastItsExpiryWhenHousekeepingRunsThenThePostRevokePluginsReceiveTheExpiredConsent(): void
    {
        // Arrange
        $consentTransfer = $this->tester->haveAgenticCommerceConsent([AgenticCommerceConsentTransfer::EXPIRES_AT => '-1 minute']);
        $receivedConsentTransfers = new ArrayObject();
        $this->tester->setDependency(AgenticCommerceDependencyProvider::PLUGINS_AGENTIC_COMMERCE_CONSENT_POST_REVOKE, [$this->createRecordingPostRevokePlugin($receivedConsentTransfers)]);

        // Act
        $this->tester->getFactory()->createHousekeepingRunner()->run();

        // Assert
        $this->assertCount(1, $receivedConsentTransfers);
        $this->assertSame($consentTransfer->getUuidOrFail(), $receivedConsentTransfers[0]->getUuid());
        $this->assertSame(AgenticCommerceConfig::CONSENT_STATUS_EXPIRED, $receivedConsentTransfers[0]->getStatus());
    }

    public function testGivenAnActiveConsentNotYetExpiredWhenHousekeepingRunsThenItStaysActiveWithoutEvent(): void
    {
        // Arrange
        $consentTransfer = $this->tester->haveAgenticCommerceConsent();

        // Act
        $reportTransfer = $this->tester->getFactory()->createHousekeepingRunner()->run();

        // Assert
        $this->assertSame(0, $reportTransfer->getExpiredConsentCount());
        $this->assertSame(AgenticCommerceConfig::CONSENT_STATUS_ACTIVE, $this->tester->findConsentByUuid($consentTransfer->getUuidOrFail())->getStatus());
        $this->assertCount(0, $this->tester->getConsentEventsOfType($consentTransfer, AgenticCommerceConfig::CONSENT_EVENT_EXPIRED));
    }

    public function testGivenHousekeepingRanOnceWhenItRunsAgainThenNothingChanges(): void
    {
        // Arrange
        $this->tester->haveAgenticCommerceConsent([AgenticCommerceConsentTransfer::EXPIRES_AT => '-1 minute']);
        $this->tester->getFactory()->createHousekeepingRunner()->run();

        // Act
        $reportTransfer = $this->tester->getFactory()->createHousekeepingRunner()->run();

        // Assert
        $this->assertSame(0, $reportTransfer->getExpiredConsentCount());
        $this->assertSame(0, $reportTransfer->getDeletedClientCount());
        $this->assertSame(0, $reportTransfer->getPrunedEventCount());
        $this->assertSame(0, $reportTransfer->getPrunedConsentCount());
    }

    /**
     * @dataProvider unusedClientDataProvider
     */
    public function testGivenSelfRegisteredClientsWhenHousekeepingRunsThenOnlyOldOnesWithoutConsentAreDeleted(
        string $registrationType,
        string $createdAt,
        bool $hasConsent,
        bool $expectDeleted
    ): void {
        // Arrange
        $clientTransfer = $this->tester->haveAgenticCommerceClient([AgenticCommerceClientTransfer::REGISTRATION_TYPE => $registrationType, AgenticCommerceClientTransfer::CREATED_AT => $createdAt]);
        if ($hasConsent) {
            $this->tester->haveAgenticCommerceConsent([AgenticCommerceConsentTransfer::CLIENT_IDENTIFIER => $clientTransfer->getClientIdentifierOrFail()]);
        }

        // Act
        $this->tester->getFactory()->createHousekeepingRunner()->run();

        // Assert
        $this->assertSame($expectDeleted, $this->tester->findClientOrNull($clientTransfer->getClientIdentifierOrFail()) === null);
    }

    /**
     * @return array<string, array{string, string, bool, bool}>
     */
    public function unusedClientDataProvider(): array
    {
        return [
            'old dynamic without consent' => [AgenticCommerceConfig::CLIENT_REGISTRATION_TYPE_DYNAMIC, '-8 days', false, true],
            'old metadata document without consent' => [AgenticCommerceConfig::CLIENT_REGISTRATION_TYPE_CLIENT_ID_METADATA_DOCUMENT, '-8 days', false, true],
            'young dynamic without consent' => [AgenticCommerceConfig::CLIENT_REGISTRATION_TYPE_DYNAMIC, '-6 days', false, false],
            'old dynamic with consent' => [AgenticCommerceConfig::CLIENT_REGISTRATION_TYPE_DYNAMIC, '-8 days', true, false],
            'old pre-registered without consent' => [AgenticCommerceConfig::CLIENT_REGISTRATION_TYPE_PRE_REGISTERED, '-30 days', false, false],
        ];
    }

    public function testGivenAnOldUnusedDynamicClientWhenHousekeepingRunsThenItsOauthClientIsDeletedToo(): void
    {
        // Arrange
        $clientTransfer = $this->tester->haveAgenticCommerceClient([
            AgenticCommerceClientTransfer::REGISTRATION_TYPE => AgenticCommerceConfig::CLIENT_REGISTRATION_TYPE_DYNAMIC,
            AgenticCommerceClientTransfer::CREATED_AT => '-8 days',
        ]);

        // Act
        $reportTransfer = $this->tester->getFactory()->createHousekeepingRunner()->run();

        // Assert
        $this->assertSame(1, $reportTransfer->getDeletedClientCount());
        $this->assertFalse($this->tester->hasOauthClient($clientTransfer->getClientIdentifierOrFail()));
    }

    public function testGivenAnOldRevokedConsentWhoseTermsEventIsRetainedWhenHousekeepingRunsThenEventConsentAndClientAllStay(): void
    {
        // Arrange
        $consentTransfer = $this->tester->haveRevokedConsentUpdatedAt(static::OLDER_THAN_RETENTION);
        $this->tester->haveConsentEventsAt($consentTransfer, [static::OLDER_THAN_RETENTION]);
        $idRetainedEvent = $this->tester->getOldestConsentEventId($consentTransfer);
        $this->tester->setConsentEventRetentionPlugins([$this->tester->createRetentionPlugin([$idRetainedEvent])]);

        // Act
        $reportTransfer = $this->tester->getFactory()->createHousekeepingRunner()->run();

        // Assert
        $this->assertSame(0, $reportTransfer->getPrunedConsentCount());
        $this->assertNotNull($this->tester->findConsentByUuidOrNull($consentTransfer->getUuidOrFail()));
        $this->assertNotNull($this->tester->findConsentEvent($idRetainedEvent));
        $this->assertNotNull($this->tester->findClientOrNull($consentTransfer->getClientIdentifierOrFail()));
    }

    public function testGivenAnOldRevokedConsentWithoutRetainedEventsWhenHousekeepingRunsThenItIsPruned(): void
    {
        // Arrange
        $consentTransfer = $this->tester->haveRevokedConsentUpdatedAt(static::OLDER_THAN_RETENTION);
        $this->tester->haveConsentEventsAt($consentTransfer, [static::OLDER_THAN_RETENTION]);
        $this->tester->setConsentEventRetentionPlugins([$this->tester->createRetentionPlugin([])]);

        // Act
        $reportTransfer = $this->tester->getFactory()->createHousekeepingRunner()->run();

        // Assert
        $this->assertSame(1, $reportTransfer->getPrunedConsentCount());
        $this->assertNull($this->tester->findConsentByUuidOrNull($consentTransfer->getUuidOrFail()));
    }

    public function testGivenARecentlyRevokedConsentWhenHousekeepingRunsThenItStays(): void
    {
        // Arrange
        $consentTransfer = $this->tester->haveRevokedConsentUpdatedAt('-364 days');

        // Act
        $this->tester->getFactory()->createHousekeepingRunner()->run();

        // Assert
        $this->assertNotNull($this->tester->findConsentByUuidOrNull($consentTransfer->getUuidOrFail()));
    }

    public function testGivenOldEventsWhenPrunedThenTheNewestEventPerConsentIsKept(): void
    {
        // Arrange
        $consentTransfer = $this->tester->haveAgenticCommerceConsent();
        $idConsentEvents = $this->tester->haveConsentEventsAt($consentTransfer, ['-500 days', '-450 days', '-400 days']);

        // Act
        $reportTransfer = $this->tester->getFactory()->createHousekeepingRunner()->run();

        // Assert
        $this->assertSame(2, $reportTransfer->getPrunedEventCount());
        $this->assertCount(1, $this->tester->getConsentEvents($consentTransfer->getUuidOrFail()));
        $this->assertNotNull($this->tester->findConsentEvent($idConsentEvents[2]));
    }

    public function testGivenOldEventsOneOfThemRetainedWhenPrunedThenTheRetainedAndTheNewestAreKept(): void
    {
        // Arrange
        $consentTransfer = $this->tester->haveAgenticCommerceConsent();
        $this->tester->haveConsentEventsAt($consentTransfer, ['-500 days', '-450 days', '-400 days']);
        $idRetainedEvent = $this->tester->getOldestConsentEventId($consentTransfer);
        $this->tester->setConsentEventRetentionPlugins([$this->tester->createRetentionPlugin([$idRetainedEvent])]);

        // Act
        $this->tester->getFactory()->createHousekeepingRunner()->run();

        // Assert
        $this->assertCount(2, $this->tester->getConsentEvents($consentTransfer->getUuidOrFail()));
        $this->assertNotNull($this->tester->findConsentEvent($idRetainedEvent));
    }

    public function testGivenEventsYoungerThanTheRetentionWhenHousekeepingRunsThenAllAreKept(): void
    {
        // Arrange
        $consentTransfer = $this->tester->haveAgenticCommerceConsent();
        $this->tester->haveConsentEventsAt($consentTransfer, ['-300 days', '-200 days']);

        // Act
        $this->tester->getFactory()->createHousekeepingRunner()->run();

        // Assert
        $this->assertCount(2, $this->tester->getConsentEvents($consentTransfer->getUuidOrFail()));
    }

    public function testGivenNoRetentionPluginIsWiredWhenHousekeepingRunsThenPruningIsSkippedWithAWarningAndExpiryStillRuns(): void
    {
        // Arrange
        $this->tester->setConsentEventRetentionPlugins([]);
        $logger = new RecordingLogger();
        $this->tester->mockFactoryMethod('createHousekeepingRunner', $this->createHousekeepingRunnerLoggingTo($logger));
        $revokedConsentTransfer = $this->tester->haveRevokedConsentUpdatedAt(static::OLDER_THAN_RETENTION);
        $this->tester->haveConsentEventsAt($revokedConsentTransfer, ['-500 days', '-450 days']);
        $expiringConsentTransfer = $this->tester->haveAgenticCommerceConsent([AgenticCommerceConsentTransfer::EXPIRES_AT => '-1 minute']);

        // Act
        $reportTransfer = $this->tester->getFactory()->createHousekeepingRunner()->run();

        // Assert
        $this->assertTrue($reportTransfer->getIsPruningSkipped());
        $this->assertSame(0, $reportTransfer->getPrunedEventCount());
        $this->assertSame(0, $reportTransfer->getPrunedConsentCount());
        $this->assertNotNull($this->tester->findConsentByUuidOrNull($revokedConsentTransfer->getUuidOrFail()));
        $this->assertCount(2, $this->tester->getConsentEvents($revokedConsentTransfer->getUuidOrFail()));
        $this->assertContains(static::LOG_MESSAGE_PRUNING_SKIPPED, $logger->getWarningMessages());
        $this->assertSame(1, $reportTransfer->getExpiredConsentCount());
        $this->assertSame(AgenticCommerceConfig::CONSENT_STATUS_EXPIRED, $this->tester->findConsentByUuid($expiringConsentTransfer->getUuidOrFail())->getStatus());
    }

    public function testGivenClientDataOlderAndYoungerThanItsRetentionWhenHousekeepingRunsThenOnlyTheOlderOneIsClearedAndCounted(): void
    {
        // Arrange
        $olderEventTransfer = $this->tester->haveConsentEventWithClientDataAt('-31 days');
        $youngerEventTransfer = $this->tester->haveConsentEventWithClientDataAt('-29 days');

        // Act
        $reportTransfer = $this->tester->getFactory()->createHousekeepingRunner()->run();

        // Assert
        $this->assertSame(1, $reportTransfer->getClearedClientDataEventCount());
        $this->assertNull($this->tester->findConsentEvent($olderEventTransfer->getIdAgenticCommerceConsentEventOrFail())->getUserAgent());
        $this->assertSame(AgenticCommerceHousekeepingHelper::USER_AGENT, $this->tester->findConsentEvent($youngerEventTransfer->getIdAgenticCommerceConsentEventOrFail())->getUserAgent());
    }

    public function testGivenNoRetentionPluginIsWiredWhenHousekeepingRunsThenClientDataIsStillCleared(): void
    {
        // Arrange
        $this->tester->setConsentEventRetentionPlugins([]);
        $eventTransfer = $this->tester->haveConsentEventWithClientDataAt('-31 days');

        // Act
        $reportTransfer = $this->tester->getFactory()->createHousekeepingRunner()->run();

        // Assert
        $this->assertTrue($reportTransfer->getIsPruningSkipped());
        $this->assertSame(1, $reportTransfer->getClearedClientDataEventCount());
        $this->assertNull($this->tester->findConsentEvent($eventTransfer->getIdAgenticCommerceConsentEventOrFail())->getIpAddress());
    }

    public function testGivenClientDataOfAnEventARetentionPluginKeepsWhenHousekeepingRunsThenItIsClearedAndTheEventStays(): void
    {
        // Arrange
        $eventTransfer = $this->tester->haveConsentEventWithClientDataAt('-31 days');
        $this->tester->setConsentEventRetentionPlugins([$this->tester->createRetentionPlugin([$eventTransfer->getIdAgenticCommerceConsentEventOrFail()])]);

        // Act
        $this->tester->getFactory()->createHousekeepingRunner()->run();

        // Assert
        $storedEventTransfer = $this->tester->findConsentEvent($eventTransfer->getIdAgenticCommerceConsentEventOrFail());
        $this->assertNotNull($storedEventTransfer);
        $this->assertNull($storedEventTransfer->getUserAgent());
    }

    protected function createHousekeepingRunnerLoggingTo(RecordingLogger $logger): HousekeepingRunner
    {
        /** @var \SprykerFeature\Zed\AgenticCommerce\Business\AgenticCommerceBusinessFactory $agenticCommerceBusinessFactory */
        $agenticCommerceBusinessFactory = $this->tester->getFactory();

        return new HousekeepingRunner(
            $agenticCommerceBusinessFactory->createConsentExpirer(),
            $agenticCommerceBusinessFactory->createUnusedClientDeleter(),
            $agenticCommerceBusinessFactory->createConsentEventPruner(),
            $agenticCommerceBusinessFactory->createInactiveConsentPruner(),
            $agenticCommerceBusinessFactory->createRetainedConsentEventFilter(),
            $agenticCommerceBusinessFactory->createConsentEventClientDataClearer(),
            $logger,
        );
    }

    /**
     * @param \ArrayObject<int, \Generated\Shared\Transfer\AgenticCommerceConsentTransfer> $receivedConsentTransfers
     */
    protected function createRecordingPostRevokePlugin(ArrayObject $receivedConsentTransfers): AgenticCommerceConsentPostRevokePluginInterface
    {
        return new class ($receivedConsentTransfers) implements AgenticCommerceConsentPostRevokePluginInterface {
            /**
             * @param \ArrayObject<int, \Generated\Shared\Transfer\AgenticCommerceConsentTransfer> $receivedConsentTransfers
             */
            public function __construct(protected ArrayObject $receivedConsentTransfers)
            {
            }

            public function postRevoke(AgenticCommerceConsentCollectionTransfer $agenticCommerceConsentCollectionTransfer): void
            {
                foreach ($agenticCommerceConsentCollectionTransfer->getAgenticCommerceConsents() as $agenticCommerceConsentTransfer) {
                    $this->receivedConsentTransfers[] = $agenticCommerceConsentTransfer;
                }
            }
        };
    }

    protected function cleanUpExistingHousekeepingCandidates(): void
    {
        $this->tester->getFactory()->createHousekeepingRunner()->run();
    }
}
