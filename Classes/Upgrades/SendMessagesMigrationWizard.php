<?php

declare(strict_types=1);

namespace Cylancer\CySendMails\Upgrades;

use TYPO3\CMS\Core\Attribute\UpgradeWizard;
use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Upgrades\DatabaseUpdatedPrerequisite;
use TYPO3\CMS\Core\Upgrades\UpgradeWizardInterface;

/**
 *
 * This file is part of the "cy_send_mails" Extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 *
 * (c) 2025-2026 C. Gogolin <service@cylancer.net>
 *
 * Migrates the receiver groups of the frontend user groups from the old extension "send_message"
 * (table tx_sendmessage_fegroups_receivergroup_mm) to this extension (table tx_cysendmails_fegroups_receivergroup_mm).
 */
#[UpgradeWizard('cySendMails_sendMessagesMigration')]
final class SendMessagesMigrationWizard implements UpgradeWizardInterface
{

    private const SOURCE_TABLE = 'tx_sendmessage_fegroups_receivergroup_mm';

    private const TARGET_TABLE = 'tx_cysendmails_fegroups_receivergroup_mm';

    private const GROUP_TABLE = 'fe_groups';

    public function __construct(
        private readonly ConnectionPool $connectionPool,
    ) {
    }

    public function getTitle(): string
    {
        return '[cylancer.net] cySendMails: migrate the receiver groups of the old extension "send_message"';
    }

    public function getDescription(): string
    {
        return 'Copies the receiver group relations of the frontend user groups from the table "'
            . self::SOURCE_TABLE . '" to the table "' . self::TARGET_TABLE . '".';
    }

    /**
     * Copies the relations that do not exist in the target table yet.
     */
    public function executeUpdate(): bool
    {
        $source = $this->connectionPool->getConnectionForTable(self::SOURCE_TABLE);
        $target = $this->connectionPool->getConnectionForTable(self::TARGET_TABLE);
        if (!$this->tableExists($source, self::SOURCE_TABLE) || !$this->tableExists($target, self::TARGET_TABLE)) {
            return false;
        }

        $existing = [];
        $result = $target->select(['uid_local', 'uid_foreign'], self::TARGET_TABLE);
        while ($row = $result->fetchAssociative()) {
            $existing[$row['uid_local'] . '-' . $row['uid_foreign']] = true;
        }

        $target->beginTransaction();
        try {
            $result = $source->select(['uid_local', 'uid_foreign', 'sorting', 'sorting_foreign'], self::SOURCE_TABLE);
            while ($row = $result->fetchAssociative()) {
                $key = $row['uid_local'] . '-' . $row['uid_foreign'];
                if (isset($existing[$key])) {
                    continue;
                }
                $target->insert(self::TARGET_TABLE, [
                    'uid_local' => (int)$row['uid_local'],
                    'uid_foreign' => (int)$row['uid_foreign'],
                    'sorting' => (int)$row['sorting'],
                    'sorting_foreign' => (int)$row['sorting_foreign'],
                ]);
                $existing[$key] = true;
            }
            $this->updateRelationCounts($target);
            $target->commit();
        } catch (\Throwable $e) {
            $target->rollBack();
            throw $e;
        }
        return true;
    }

    /**
     * An update is necessary if the old table exists, contains relations that are missing in the new table.
     */
    public function updateNecessary(): bool
    {
        $source = $this->connectionPool->getConnectionForTable(self::SOURCE_TABLE);
        $target = $this->connectionPool->getConnectionForTable(self::TARGET_TABLE);
        if (!$this->tableExists($source, self::SOURCE_TABLE) || !$this->tableExists($target, self::TARGET_TABLE)) {
            return false;
        }
        $result = $source->select(['uid_local', 'uid_foreign'], self::SOURCE_TABLE);
        while ($row = $result->fetchAssociative()) {
            $count = $target->count('*', self::TARGET_TABLE, [
                'uid_local' => (int)$row['uid_local'],
                'uid_foreign' => (int)$row['uid_foreign'],
            ]);
            if ($count === 0) {
                return true;
            }
        }
        return false;
    }

    /**
     * @return string[]
     */
    public function getPrerequisites(): array
    {
        return [
            DatabaseUpdatedPrerequisite::class,
        ];
    }

    /**
     * The field "receiver_group" of the frontend user group stores the number of the relations (MM relation).
     */
    private function updateRelationCounts(Connection $target): void
    {
        $queryBuilder = $target->createQueryBuilder();
        $rows = $queryBuilder
            ->select('uid_local')
            ->addSelectLiteral($queryBuilder->expr()->count('uid_foreign', 'relation_count'))
            ->from(self::TARGET_TABLE)
            ->groupBy('uid_local')
            ->executeQuery()
            ->fetchAllAssociative();
        foreach ($rows as $row) {
            $target->update(
                self::GROUP_TABLE,
                ['receiver_group' => (int)$row['relation_count']],
                ['uid' => (int)$row['uid_local']]
            );
        }
    }

    private function tableExists(Connection $connection, string $table): bool
    {
        return $connection->createSchemaManager()->tableExists($table);
    }
}
