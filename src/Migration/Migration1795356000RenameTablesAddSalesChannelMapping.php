<?php

declare(strict_types=1);

/*
 * This file is part of wsc_swplugin_cookieorestbida.
 *
 * (c) Christian Säum <Christian.Saeum@Web-SEO-Consulting.eu> - Web-SEO-Consulting.eu
 *
 * This source file is subject to the GNU Affero General Public License v3
 * that is bundled with this source code in the file LICENSE.
 */

namespace WSC\WSCPluginSWCookieOrestBida\Migration;

use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Connection;
use Shopware\Core\Defaults;
use Shopware\Core\Framework\Migration\MigrationStep;
use Shopware\Core\Framework\Uuid\Uuid;

/**
 * Version 2.0.0:
 *  - Tabellen von sw_cookie_consent_* auf das Herstellerpraefix wsc_consent_* umbenennen
 *    (sw_ gehoert dem Shopware-Kern). Die Daten bleiben erhalten.
 *  - Zuordnung Cookie <-> Verkaufskanal anlegen. Bestehende Cookies werden allen vorhandenen
 *    Verkaufskanaelen zugeordnet, damit nach dem Update nichts aus dem Banner verschwindet.
 *  - Konfigurationswerte der entfernten Tag-Manager-Events loeschen.
 */
class Migration1795356000RenameTablesAddSalesChannelMapping extends MigrationStep
{
    private const TABLES = [
        'category',
        'category_translation',
        'cookie',
        'cookie_translation',
        'cookie_item',
        'cookie_item_translation',
    ];

    /**
     * Uebersetzungstabelle => [alter Elternname, neuer Elternname] (jeweils ohne Praefix)
     */
    private const TRANSLATION_FK = [
        'category_translation' => ['category', 'category'],
        'cookie_translation' => ['cookie', 'cookie'],
        'cookie_item_translation' => ['cookie_item', 'cookie_item'],
    ];

    public function getCreationTimestamp(): int
    {
        return 1795356000;
    }

    public function update(Connection $connection): void
    {
        $this->renameTables($connection);
        $this->renameTranslationKeys($connection);
        $this->createSalesChannelMapping($connection);
        $this->assignExistingCookies($connection);
        $this->removeObsoleteConfig($connection);
    }

    public function updateDestructive(Connection $connection): void
    {
    }

    private function renameTables(Connection $connection): void
    {
        $pairs = [];
        foreach (self::TABLES as $table) {
            if ($this->hasTable($connection, 'sw_cookie_consent_' . $table)
                && !$this->hasTable($connection, 'wsc_consent_' . $table)) {
                $pairs[] = sprintf('`sw_cookie_consent_%s` TO `wsc_consent_%s`', $table, $table);
            }
        }

        if ([] !== $pairs) {
            // Ein einziges RENAME TABLE ist atomar und zieht die Fremdschluessel mit
            $connection->executeStatement('RENAME TABLE ' . implode(', ', $pairs));
        }
    }

    private function renameTranslationKeys(Connection $connection): void
    {
        foreach (self::TRANSLATION_FK as $table => [$oldParent, $newParent]) {
            $tableName = 'wsc_consent_' . $table;
            $oldColumn = 'sw_cookie_consent_' . $oldParent . '_id';
            $newColumn = 'wsc_consent_' . $newParent . '_id';

            if (!$this->hasColumn($connection, $tableName, $oldColumn)) {
                continue;
            }

            $oldFk = 'fk.sw_cookie_consent_' . $table . '.' . $this->fkSuffix($table);
            $newFk = 'fk.wsc_consent_' . $table . '.' . $this->fkSuffix($table);
            $parent = 'wsc_consent_' . $newParent;

            if ($this->hasForeignKey($connection, $tableName, $oldFk)) {
                $connection->executeStatement(sprintf('ALTER TABLE `%s` DROP FOREIGN KEY `%s`', $tableName, $oldFk));
            }

            $connection->executeStatement(sprintf(
                'ALTER TABLE `%s` CHANGE `%s` `%s` BINARY(16) NOT NULL',
                $tableName,
                $oldColumn,
                $newColumn
            ));

            $connection->executeStatement(sprintf(
                'ALTER TABLE `%s` ADD CONSTRAINT `%s` FOREIGN KEY (`%s`) REFERENCES `%s` (`id`) ON DELETE CASCADE ON UPDATE CASCADE',
                $tableName,
                $newFk,
                $newColumn,
                $parent
            ));
        }
    }

    private function fkSuffix(string $table): string
    {
        return match ($table) {
            'category_translation' => 'category_id',
            'cookie_translation' => 'cookie_id',
            default => 'cookie_item_id',
        };
    }

    private function createSalesChannelMapping(Connection $connection): void
    {
        $connection->executeStatement(<<<'SQL'
CREATE TABLE IF NOT EXISTS `wsc_consent_cookie_sales_channel` (
    `cookie_id` BINARY(16) NOT NULL,
    `sales_channel_id` BINARY(16) NOT NULL,
    PRIMARY KEY (`cookie_id`, `sales_channel_id`),
    KEY `idx.sales_channel_id` (`sales_channel_id`),
    CONSTRAINT `fk.wsc_consent_cookie_sales_channel.cookie_id` FOREIGN KEY (`cookie_id`)
        REFERENCES `wsc_consent_cookie` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk.wsc_consent_cookie_sales_channel.sales_channel_id` FOREIGN KEY (`sales_channel_id`)
        REFERENCES `sales_channel` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL);
    }

    private function assignExistingCookies(Connection $connection): void
    {
        // Nur Storefront-Verkaufskanaele; IGNORE macht den Schritt wiederholbar
        $connection->executeStatement(<<<'SQL'
INSERT IGNORE INTO `wsc_consent_cookie_sales_channel` (`cookie_id`, `sales_channel_id`)
SELECT cookie.`id`, sales_channel.`id`
FROM `wsc_consent_cookie` cookie
CROSS JOIN `sales_channel` sales_channel
WHERE sales_channel.`type_id` = :storefront
SQL, ['storefront' => Uuid::fromHexToBytes(Defaults::SALES_CHANNEL_TYPE_STOREFRONT)]);
    }

    private function removeObsoleteConfig(Connection $connection): void
    {
        $connection->executeStatement(
            'DELETE FROM `system_config` WHERE `configuration_key` IN (:keys)',
            ['keys' => [
                'WSCPluginSWCookieOrestBida.config.enableGoogleTagManagerEvents',
                'WSCPluginSWCookieOrestBida.config.enableMatomoTagManagerEvents',
            ]],
            ['keys' => ArrayParameterType::STRING]
        );
    }

    private function hasTable(Connection $connection, string $table): bool
    {
        return (bool) $connection->fetchOne(
            'SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :table',
            ['table' => $table]
        );
    }

    private function hasColumn(Connection $connection, string $table, string $column): bool
    {
        return (bool) $connection->fetchOne(
            'SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :table AND COLUMN_NAME = :column',
            ['table' => $table, 'column' => $column]
        );
    }

    private function hasForeignKey(Connection $connection, string $table, string $name): bool
    {
        return (bool) $connection->fetchOne(
            'SELECT 1 FROM information_schema.TABLE_CONSTRAINTS WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = :table AND CONSTRAINT_NAME = :name AND CONSTRAINT_TYPE = \'FOREIGN KEY\'',
            ['table' => $table, 'name' => $name]
        );
    }
}
