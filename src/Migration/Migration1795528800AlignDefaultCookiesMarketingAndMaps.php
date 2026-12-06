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
 * Gleicht bestehende Shops an den Standard-Datensatz 1.2 an:
 *  - metapixel und pinterest gehoeren in die Kategorie "marketing" (Werbe-Pixel, keine Analyse).
 *    Verschoben wird nur, wenn der Dienst noch in "analytics" steht; eine bewusst anders gesetzte
 *    Kategorie bleibt unberuehrt.
 *  - Die Dienste openstreetmap und carto (Kategorie "comfort", Kartenkacheln) werden angelegt,
 *    wenn es sie noch nicht gibt. Nichts wird ueberschrieben oder dupliziert.
 *  - Neue Dienste werden bewusst KEINEM Verkaufskanal zugeordnet (Default-Deny): Die Zuordnung
 *    erfolgt im Admin am jeweiligen Cookie unter "Verkaufskanaele".
 * Die Texte kommen aus Resources/data/default-cookies.json.
 */
class Migration1795528800AlignDefaultCookiesMarketingAndMaps extends MigrationStep
{
    private const MOVE_TO_MARKETING = ['metapixel', 'pinterest'];

    private const ADD_IF_MISSING = ['openstreetmap', 'carto'];

    public function getCreationTimestamp(): int
    {
        return 1795528800;
    }

    public function update(Connection $connection): void
    {
        if (!$this->hasTable($connection, 'wsc_consent_cookie')) {
            return;
        }

        $this->moveToMarketing($connection);

        foreach (self::ADD_IF_MISSING as $technicalName) {
            $this->addIfMissing($connection, $technicalName);
        }
    }

    public function updateDestructive(Connection $connection): void
    {
    }

    private function moveToMarketing(Connection $connection): void
    {
        $marketingId = $this->categoryId($connection, 'marketing');
        $analyticsId = $this->categoryId($connection, 'analytics');
        if ($marketingId === null || $analyticsId === null) {
            return;
        }

        foreach (self::MOVE_TO_MARKETING as $technicalName) {
            $connection->executeStatement(
                'UPDATE `wsc_consent_cookie` SET `category_id` = :marketing, `updated_at` = :now
                 WHERE `technical_name` = :name AND `category_id` = :analytics',
                [
                    'marketing' => $marketingId,
                    'analytics' => $analyticsId,
                    'name' => $technicalName,
                    'now' => (new \DateTime())->format('Y-m-d H:i:s.v'),
                ]
            );
        }
    }

    private function addIfMissing(Connection $connection, string $technicalName): void
    {
        $exists = $connection->fetchOne(
            'SELECT 1 FROM `wsc_consent_cookie` WHERE `technical_name` = :name LIMIT 1',
            ['name' => $technicalName]
        );
        if ($exists) {
            return;
        }

        $cookie = $this->loadDefinition($technicalName);
        if ($cookie === null) {
            return;
        }

        $categoryId = $this->categoryId($connection, (string) ($cookie['categoryTechnicalName'] ?? 'comfort'));
        if ($categoryId === null) {
            return;
        }

        $connection->transactional(function (Connection $connection) use ($technicalName, $cookie, $categoryId): void {
            $this->insertCookie($connection, $technicalName, $cookie, $categoryId);
        });
    }

    private function categoryId(Connection $connection, string $technicalName): ?string
    {
        $id = $connection->fetchOne(
            'SELECT `id` FROM `wsc_consent_category` WHERE `technical_name` = :name LIMIT 1',
            ['name' => $technicalName]
        );

        return is_string($id) ? $id : null;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function loadDefinition(string $technicalName): ?array
    {
        $jsonPath = __DIR__ . '/../Resources/data/default-cookies.json';
        if (!is_file($jsonPath)) {
            return null;
        }

        $data = json_decode((string) file_get_contents($jsonPath), true);
        if (!is_array($data) || !is_array($data['cookies'] ?? null)) {
            return null;
        }

        foreach ($data['cookies'] as $cookie) {
            if (is_array($cookie) && ($cookie['technicalName'] ?? null) === $technicalName) {
                return $cookie;
            }
        }

        return null;
    }

    /**
     * @param array<string, mixed> $cookie
     */
    private function insertCookie(Connection $connection, string $technicalName, array $cookie, string $categoryId): void
    {
        $now = (new \DateTime())->format('Y-m-d H:i:s.v');
        $cookieId = Uuid::randomBytes();

        $connection->insert('wsc_consent_cookie', [
            'id' => $cookieId,
            'category_id' => $categoryId,
            'technical_name' => $technicalName,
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

        $this->insertTranslations(
            $connection,
            'wsc_consent_cookie_translation',
            'wsc_consent_cookie_id',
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
            $connection->insert('wsc_consent_cookie_item', [
                'id' => $itemId,
                'cookie_id' => $cookieId,
                'name' => $item['name'],
                'lifetime' => $item['lifetime'] ?? null,
                'active' => !empty($item['active']) ? 1 : 0,
                'position' => (int) ($item['position'] ?? 0),
                'created_at' => $now,
            ]);

            $this->insertTranslations(
                $connection,
                'wsc_consent_cookie_item_translation',
                'wsc_consent_cookie_item_id',
                $itemId,
                $item['translations'] ?? [],
                static fn (array $t): array => ['description' => $t['description'] ?? null],
                $now
            );
        }
    }

    /**
     * Schreibt die Uebersetzungen locale-basiert (nur Sprachen, die der Shop hat) und stellt
     * sicher, dass die System-Sprache abgedeckt ist (DAL-Anforderung).
     *
     * @param array<int, array<string, mixed>> $translations
     * @param callable(array<string, mixed>): array<string, mixed> $mapColumns
     */
    private function insertTranslations(
        Connection $connection,
        string $table,
        string $foreignKey,
        string $entityId,
        array $translations,
        callable $mapColumns,
        string $now
    ): void {
        $systemKey = Defaults::LANGUAGE_SYSTEM;
        $covered = [];
        $primaryColumns = null;

        foreach ($translations as $translation) {
            if (($translation['locale'] ?? '') === 'de-DE') {
                $primaryColumns = $mapColumns($translation);
            }

            $languageId = $this->resolveLanguageId($connection, (string) ($translation['locale'] ?? ''));
            if ($languageId === null || isset($covered[bin2hex($languageId)])) {
                continue;
            }

            $this->insertIgnore($connection, $table, array_merge(
                [$foreignKey => $entityId, 'language_id' => $languageId, 'created_at' => $now],
                $mapColumns($translation)
            ));
            $covered[bin2hex($languageId)] = true;
        }

        if (!isset($covered[$systemKey]) && $primaryColumns !== null) {
            $this->insertIgnore($connection, $table, array_merge(
                [$foreignKey => $entityId, 'language_id' => Uuid::fromHexToBytes($systemKey), 'created_at' => $now],
                $primaryColumns
            ));
        }
    }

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
        if (is_string($id)) {
            return $id;
        }

        $id = $connection->fetchOne(
            'SELECT l.id FROM language l
             INNER JOIN locale loc ON loc.id = l.locale_id
             WHERE loc.code LIKE :prefix LIMIT 1',
            ['prefix' => substr($locale, 0, 2) . '-%']
        );

        return is_string($id) ? $id : null;
    }

    /**
     * @param array<string, mixed> $row
     */
    private function insertIgnore(Connection $connection, string $table, array $row): void
    {
        $columns = array_keys($row);
        $placeholders = array_map(static fn (string $c): string => ':' . $c, $columns);

        $connection->executeStatement(
            'INSERT IGNORE INTO `' . $table . '` (`' . implode('`, `', $columns) . '`) '
            . 'VALUES (' . implode(', ', $placeholders) . ')',
            $row
        );
    }

    private function hasTable(Connection $connection, string $table): bool
    {
        return (bool) $connection->fetchOne(
            'SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :t',
            ['t' => $table]
        );
    }
}
