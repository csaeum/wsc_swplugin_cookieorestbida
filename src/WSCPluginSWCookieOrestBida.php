<?php

declare(strict_types=1);

namespace WSC\WSCPluginSWCookieOrestBida;

use Doctrine\DBAL\Connection;
use Shopware\Core\Framework\Plugin;
use Shopware\Core\Framework\Plugin\Context\UninstallContext;

class WSCPluginSWCookieOrestBida extends Plugin
{
    public function uninstall(UninstallContext $uninstallContext): void
    {
        parent::uninstall($uninstallContext);

        if ($uninstallContext->keepUserData()) {
            return;
        }

        // Delete all plugin data when "Delete all data" is checked
        $this->dropTables();
        $this->removePluginConfig();
        $this->removeMigrationEntries();
    }

    private function dropTables(): void
    {
        $connection = $this->connection();

        // Drop tables in correct order (respect foreign key constraints)
        // Aktuelle Tabellen (wsc_consent_*) und, falls die Umbenennung nie lief, die alten sw_cookie_consent_*
        $tables = [
            'wsc_consent_cookie_sales_channel',
            'wsc_consent_cookie_item_translation',
            'wsc_consent_cookie_item',
            'wsc_consent_cookie_translation',
            'wsc_consent_cookie',
            'wsc_consent_category_translation',
            'wsc_consent_category',
            'sw_cookie_consent_cookie_item_translation',
            'sw_cookie_consent_cookie_item',
            'sw_cookie_consent_cookie_translation',
            'sw_cookie_consent_cookie',
            'sw_cookie_consent_category_translation',
            'sw_cookie_consent_category',
        ];

        foreach ($tables as $table) {
            try {
                $connection->executeStatement('DROP TABLE IF EXISTS `' . $table . '`');
            } catch (\Exception $e) {
                // Ignore errors if table doesn't exist
            }
        }
    }

    private function removePluginConfig(): void
    {
        $connection = $this->connection();

        try {
            $connection->executeStatement(
                'DELETE FROM system_config WHERE configuration_key LIKE :key',
                ['key' => 'WSCPluginSWCookieOrestBida.%']
            );
        } catch (\Exception $e) {
            // Ignore errors
        }
    }

    private function removeMigrationEntries(): void
    {
        $connection = $this->connection();

        try {
            // Remove migration entries so they run again on reinstall
            $connection->executeStatement(
                'DELETE FROM migration WHERE class LIKE :class',
                ['class' => '%WSCPluginSWCookieOrestBida%']
            );
        } catch (\Exception $e) {
            // Ignore errors
        }
    }

    private function connection(): Connection
    {
        $connection = $this->container?->get(Connection::class);

        if (!$connection instanceof Connection) {
            throw new \RuntimeException('Datenbankverbindung nicht verfuegbar');
        }

        return $connection;
    }
}
