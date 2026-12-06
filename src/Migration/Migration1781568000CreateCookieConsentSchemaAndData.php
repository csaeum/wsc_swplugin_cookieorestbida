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

use Doctrine\DBAL\Connection;
use Shopware\Core\Defaults;
use Shopware\Core\Framework\Migration\MigrationStep;
use Shopware\Core\Framework\Uuid\Uuid;

/**
 * Konsolidierte Migration: legt das komplette Schema an und spielt den
 * Standard-Datensatz aus Resources/data/default-cookies.json ein.
 *
 * Ersetzt die frueheren Migrationen 0000–0004. Der Seed ist locale-basiert
 * (de-DE/en-GB/fr-FR) – die Zielsprache wird ueber den Locale-Code aufgeloest,
 * nicht ueber fest verdrahtete Language-UUIDs. Fuer die System-Sprache wird
 * immer eine Uebersetzung sichergestellt (DAL-Anforderung).
 */
class Migration1781568000CreateCookieConsentSchemaAndData extends MigrationStep
{
    public function getCreationTimestamp(): int
    {
        return 1781568000;
    }

    public function update(Connection $connection): void
    {
        $this->createSchema($connection);
        $this->seedData($connection);
    }

    public function updateDestructive(Connection $connection): void
    {
    }

    private function createSchema(Connection $connection): void
    {
        $connection->executeStatement(<<<'SQL'
CREATE TABLE IF NOT EXISTS `sw_cookie_consent_category` (
    `id` BINARY(16) NOT NULL,
    `technical_name` VARCHAR(255) NOT NULL,
    `enabled` TINYINT(1) NOT NULL DEFAULT 0,
    `read_only` TINYINT(1) NOT NULL DEFAULT 0,
    `position` INT NOT NULL DEFAULT 0,
    `active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` DATETIME(3) NOT NULL,
    `updated_at` DATETIME(3) NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uniq.technical_name` (`technical_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL);

        $connection->executeStatement(<<<'SQL'
CREATE TABLE IF NOT EXISTS `sw_cookie_consent_category_translation` (
    `sw_cookie_consent_category_id` BINARY(16) NOT NULL,
    `language_id` BINARY(16) NOT NULL,
    `name` VARCHAR(255) NOT NULL,
    `description` TEXT NULL,
    `created_at` DATETIME(3) NOT NULL,
    `updated_at` DATETIME(3) NULL,
    PRIMARY KEY (`sw_cookie_consent_category_id`, `language_id`),
    CONSTRAINT `fk.sw_cookie_consent_category_translation.category_id` FOREIGN KEY (`sw_cookie_consent_category_id`)
        REFERENCES `sw_cookie_consent_category` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk.sw_cookie_consent_category_translation.language_id` FOREIGN KEY (`language_id`)
        REFERENCES `language` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL);

        $connection->executeStatement(<<<'SQL'
CREATE TABLE IF NOT EXISTS `sw_cookie_consent_cookie` (
    `id` BINARY(16) NOT NULL,
    `category_id` BINARY(16) NOT NULL,
    `technical_name` VARCHAR(255) NOT NULL,
    `regex_pattern` VARCHAR(500) NULL,
    `provider` VARCHAR(255) NULL,
    `duration` VARCHAR(255) NULL,
    `type` VARCHAR(50) NULL,
    `script_url` VARCHAR(500) NULL,
    `active` TINYINT(1) NOT NULL DEFAULT 1,
    `position` INT NOT NULL DEFAULT 0,
    `legal_basis` VARCHAR(255) NULL,
    `processing_location` VARCHAR(255) NULL,
    `created_at` DATETIME(3) NOT NULL,
    `updated_at` DATETIME(3) NULL,
    PRIMARY KEY (`id`),
    KEY `idx.category_id` (`category_id`),
    CONSTRAINT `fk.sw_cookie_consent_cookie.category_id` FOREIGN KEY (`category_id`)
        REFERENCES `sw_cookie_consent_category` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL);

        $connection->executeStatement(<<<'SQL'
CREATE TABLE IF NOT EXISTS `sw_cookie_consent_cookie_translation` (
    `sw_cookie_consent_cookie_id` BINARY(16) NOT NULL,
    `language_id` BINARY(16) NOT NULL,
    `name` VARCHAR(255) NOT NULL,
    `description` TEXT NULL,
    `privacy_policy_url` VARCHAR(500) NULL,
    `data_collected` TEXT NULL,
    `data_purpose` TEXT NULL,
    `created_at` DATETIME(3) NOT NULL,
    `updated_at` DATETIME(3) NULL,
    PRIMARY KEY (`sw_cookie_consent_cookie_id`, `language_id`),
    CONSTRAINT `fk.sw_cookie_consent_cookie_translation.cookie_id` FOREIGN KEY (`sw_cookie_consent_cookie_id`)
        REFERENCES `sw_cookie_consent_cookie` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk.sw_cookie_consent_cookie_translation.language_id` FOREIGN KEY (`language_id`)
        REFERENCES `language` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL);

        $connection->executeStatement(<<<'SQL'
CREATE TABLE IF NOT EXISTS `sw_cookie_consent_cookie_item` (
    `id` BINARY(16) NOT NULL,
    `cookie_id` BINARY(16) NOT NULL,
    `name` VARCHAR(255) NOT NULL,
    `lifetime` VARCHAR(100) NULL,
    `active` TINYINT(1) NOT NULL DEFAULT 1,
    `position` INT NOT NULL DEFAULT 0,
    `created_at` DATETIME(3) NOT NULL,
    `updated_at` DATETIME(3) NULL,
    PRIMARY KEY (`id`),
    KEY `idx.cookie_id` (`cookie_id`),
    CONSTRAINT `fk.sw_cookie_consent_cookie_item.cookie_id` FOREIGN KEY (`cookie_id`)
        REFERENCES `sw_cookie_consent_cookie` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL);

        $connection->executeStatement(<<<'SQL'
CREATE TABLE IF NOT EXISTS `sw_cookie_consent_cookie_item_translation` (
    `sw_cookie_consent_cookie_item_id` BINARY(16) NOT NULL,
    `language_id` BINARY(16) NOT NULL,
    `description` TEXT NULL,
    `created_at` DATETIME(3) NOT NULL,
    `updated_at` DATETIME(3) NULL,
    PRIMARY KEY (`sw_cookie_consent_cookie_item_id`, `language_id`),
    CONSTRAINT `fk.sw_cookie_consent_cookie_item_translation.cookie_item_id` FOREIGN KEY (`sw_cookie_consent_cookie_item_id`)
        REFERENCES `sw_cookie_consent_cookie_item` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk.sw_cookie_consent_cookie_item_translation.language_id` FOREIGN KEY (`language_id`)
        REFERENCES `language` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL);
    }

    private function seedData(Connection $connection): void
    {
        $jsonPath = __DIR__ . '/../Resources/data/default-cookies.json';
        if (!is_file($jsonPath)) {
            return;
        }

        $data = json_decode((string) file_get_contents($jsonPath), true);
        if (!is_array($data) || !isset($data['categories'], $data['cookies'])) {
            return;
        }

        $now = (new \DateTime())->format('Y-m-d H:i:s.v');

        // Nur auf frischem Datenbestand seeden (idempotent).
        $existing = (int) $connection->fetchOne('SELECT COUNT(*) FROM `sw_cookie_consent_category`');
        if ($existing > 0) {
            return;
        }

        // Kategorien
        $categoryIds = [];
        foreach ($data['categories'] as $category) {
            $categoryId = Uuid::randomBytes();
            $categoryIds[$category['technicalName']] = $categoryId;

            $connection->insert('sw_cookie_consent_category', [
                'id' => $categoryId,
                'technical_name' => $category['technicalName'],
                'enabled' => !empty($category['enabled']) ? 1 : 0,
                'read_only' => !empty($category['readOnly']) ? 1 : 0,
                'position' => (int) ($category['position'] ?? 0),
                'active' => !empty($category['active']) ? 1 : 0,
                'created_at' => $now,
            ]);

            $this->seedTranslations(
                $connection,
                'sw_cookie_consent_category_translation',
                'sw_cookie_consent_category_id',
                $categoryId,
                $category['translations'] ?? [],
                static fn (array $t): array => [
                    'name' => $t['name'] ?? '',
                    'description' => $t['description'] ?? null,
                ],
                $now
            );
        }

        // Cookies + CookieItems
        foreach ($data['cookies'] as $cookie) {
            $categoryId = $categoryIds[$cookie['categoryTechnicalName'] ?? ''] ?? null;
            if ($categoryId === null) {
                continue;
            }

            $cookieId = Uuid::randomBytes();
            $connection->insert('sw_cookie_consent_cookie', [
                'id' => $cookieId,
                'category_id' => $categoryId,
                'technical_name' => $cookie['technicalName'],
                'regex_pattern' => $cookie['regexPattern'] ?? null,
                'provider' => $cookie['provider'] ?? null,
                'duration' => $cookie['duration'] ?? null,
                'type' => $cookie['type'] ?? null,
                'script_url' => $cookie['scriptUrl'] ?? null,
                'active' => !empty($cookie['active']) ? 1 : 0,
                'position' => (int) ($cookie['position'] ?? 0),
                'legal_basis' => $cookie['legalBasis'] ?? null,
                'processing_location' => $cookie['processingLocation'] ?? null,
                'created_at' => $now,
            ]);

            $this->seedTranslations(
                $connection,
                'sw_cookie_consent_cookie_translation',
                'sw_cookie_consent_cookie_id',
                $cookieId,
                $cookie['translations'] ?? [],
                static fn (array $t): array => [
                    'name' => $t['name'] ?? '',
                    'description' => $t['description'] ?? null,
                    'privacy_policy_url' => $t['privacyPolicyUrl'] ?? null,
                    'data_collected' => $t['dataCollected'] ?? null,
                    'data_purpose' => $t['dataPurpose'] ?? null,
                ],
                $now
            );

            foreach ($cookie['cookieItems'] ?? [] as $item) {
                $itemId = Uuid::randomBytes();
                $connection->insert('sw_cookie_consent_cookie_item', [
                    'id' => $itemId,
                    'cookie_id' => $cookieId,
                    'name' => $item['name'],
                    'lifetime' => $item['lifetime'] ?? null,
                    'active' => !empty($item['active']) ? 1 : 0,
                    'position' => (int) ($item['position'] ?? 0),
                    'created_at' => $now,
                ]);

                $this->seedTranslations(
                    $connection,
                    'sw_cookie_consent_cookie_item_translation',
                    'sw_cookie_consent_cookie_item_id',
                    $itemId,
                    $item['translations'] ?? [],
                    static fn (array $t): array => [
                        'description' => $t['description'] ?? null,
                    ],
                    $now
                );
            }
        }
    }

    /**
     * Schreibt die Uebersetzungen einer Entitaet locale-basiert und stellt
     * sicher, dass die System-Sprache (Defaults::LANGUAGE_SYSTEM) abgedeckt ist.
     *
     * @param array<int, array<string, mixed>> $translations
     * @param callable(array<string, mixed>): array<string, mixed> $mapColumns
     */
    private function seedTranslations(
        Connection $connection,
        string $table,
        string $foreignKey,
        string $entityId,
        array $translations,
        callable $mapColumns,
        string $now
    ): void {
        $systemId = Uuid::fromHexToBytes(Defaults::LANGUAGE_SYSTEM);
        $covered = [];
        $primaryColumns = null;

        foreach ($translations as $translation) {
            if (($translation['locale'] ?? '') === 'de-DE') {
                $primaryColumns = $mapColumns($translation);
            }

            $languageId = $this->resolveLanguageId($connection, (string) ($translation['locale'] ?? ''));
            if ($languageId === null) {
                continue;
            }

            $key = bin2hex($languageId);
            if (isset($covered[$key])) {
                continue;
            }

            $this->insertIgnore($connection, $table, array_merge(
                [$foreignKey => $entityId, 'language_id' => $languageId, 'created_at' => $now],
                $mapColumns($translation)
            ));
            $covered[$key] = true;
        }

        // System-Sprache absichern (sonst ist die Entitaet im Default-Kontext nicht lesbar).
        if (!isset($covered[bin2hex($systemId)]) && $primaryColumns !== null) {
            $this->insertIgnore($connection, $table, array_merge(
                [$foreignKey => $entityId, 'language_id' => $systemId, 'created_at' => $now],
                $primaryColumns
            ));
        }
    }

    /**
     * Liefert die binaere Language-ID zu einem Locale-Code (z. B. de-DE),
     * mit Fallback auf das Sprach-Praefix (de-%).
     */
    private function resolveLanguageId(Connection $connection, string $locale): ?string
    {
        if ($locale === '') {
            return null;
        }

        $id = $connection->fetchOne(
            'SELECT l.id FROM language l
             INNER JOIN locale loc ON loc.id = l.locale_id
             WHERE loc.code = :code LIMIT 1',
            ['code' => $locale]
        );
        if ($id) {
            return $id;
        }

        $id = $connection->fetchOne(
            'SELECT l.id FROM language l
             INNER JOIN locale loc ON loc.id = l.locale_id
             WHERE loc.code LIKE :prefix LIMIT 1',
            ['prefix' => substr($locale, 0, 2) . '-%']
        );

        return $id ?: null;
    }

    /**
     * @param array<string, mixed> $row
     */
    private function insertIgnore(Connection $connection, string $table, array $row): void
    {
        $columns = array_keys($row);
        $placeholders = array_map(static fn (string $c): string => ':' . $c, $columns);

        $sql = 'INSERT IGNORE INTO `' . $table . '` (`' . implode('`, `', $columns) . '`) '
            . 'VALUES (' . implode(', ', $placeholders) . ')';

        $connection->executeStatement($sql, $row);
    }
}
