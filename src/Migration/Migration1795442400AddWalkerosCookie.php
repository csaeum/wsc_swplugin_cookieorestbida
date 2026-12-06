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
 * Legt den Dienst "walkeros" (Kategorie analytics) in bestehenden Shops nachtraeglich an.
 *
 * Der Standard-Datensatz wird nur bei der Erstinstallation eingespielt. Diese Migration
 * schliesst die Luecke fuer Shops, die das Plugin schon haben:
 *  - Der Eintrag kommt aus Resources/data/default-cookies.json (technicalName "walkeros").
 *  - Existiert ein Cookie mit diesem technischen Namen schon (manuell, per Import oder durch
 *    die Erstinstallation), passiert nichts: nichts wird ueberschrieben oder dupliziert.
 *  - Der Dienst wird bewusst KEINEM Verkaufskanal zugeordnet (Default-Deny): Ein Dienst, der
 *    im Shop nicht eingesetzt wird, soll nicht im Banner stehen. Die Zuordnung erfolgt im
 *    Admin am Cookie "walkeros" unter "Verkaufskanaele".
 */
class Migration1795442400AddWalkerosCookie extends MigrationStep
{
    private const TECHNICAL_NAME = 'walkeros';

    public function getCreationTimestamp(): int
    {
        return 1795442400;
    }

    public function update(Connection $connection): void
    {
        if (!$this->hasTable($connection, 'wsc_consent_cookie')) {
            return;
        }

        $exists = $connection->fetchOne(
            'SELECT 1 FROM `wsc_consent_cookie` WHERE `technical_name` = :name LIMIT 1',
            ['name' => self::TECHNICAL_NAME]
        );
        if ($exists) {
            return;
        }

        $cookie = $this->loadDefinition();
        if ($cookie === null) {
            return;
        }

        $categoryId = $connection->fetchOne(
            'SELECT `id` FROM `wsc_consent_category` WHERE `technical_name` = :name LIMIT 1',
            ['name' => (string) ($cookie['categoryTechnicalName'] ?? 'analytics')]
        );
        if (!is_string($categoryId)) {
            return;
        }

        $connection->transactional(function (Connection $connection) use ($cookie, $categoryId): void {
            $this->insertCookie($connection, $cookie, $categoryId);
        });
    }

    public function updateDestructive(Connection $connection): void
    {
    }

    /**
     * @return array<string, mixed>|null
     */
    private function loadDefinition(): ?array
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
            if (is_array($cookie) && ($cookie['technicalName'] ?? null) === self::TECHNICAL_NAME) {
                return $cookie;
            }
        }

        return null;
    }

    /**
     * @param array<string, mixed> $cookie
     */
    private function insertCookie(Connection $connection, array $cookie, string $categoryId): void
    {
        $now = (new \DateTime())->format('Y-m-d H:i:s.v');
        $cookieId = Uuid::randomBytes();

        $connection->insert('wsc_consent_cookie', [
            'id' => $cookieId,
            'category_id' => $categoryId,
            'technical_name' => self::TECHNICAL_NAME,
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
