<?php

declare(strict_types=1);

namespace WSC\WSCPluginSWCookieOrestBida\Service\Consent;

/**
 * Einwilligungsstand eines Besuchers, serverseitig gelesen. Gleiche Bedeutung wie
 * `window.wscConsent` (Version 1, docs/js-api.md). Ohne Entscheidung ist alles `false`.
 */
final class ConsentState
{
    public const VERSION = 1;

    public const CATEGORIES = ['necessary', 'comfort', 'analytics', 'marketing', 'socialmedia'];

    /**
     * @param array<string, bool> $categories
     * @param array<string, bool> $services
     */
    public function __construct(
        private readonly bool $decided,
        private readonly array $categories,
        private readonly array $services,
        private readonly ?string $consentId = null,
        private readonly ?string $consentTimestamp = null,
        private readonly ?int $revision = null
    ) {
    }

    public static function none(): self
    {
        return new self(false, array_fill_keys(self::CATEGORIES, false), []);
    }

    /** Es liegt eine gueltige Entscheidung des Besuchers vor. */
    public function isDecided(): bool
    {
        return $this->decided;
    }

    public function isCategoryAllowed(string $category): bool
    {
        return ($this->categories[$category] ?? false) === true;
    }

    /** Unbekannte Dienste gelten als nicht erlaubt. */
    public function isServiceAllowed(string $service): bool
    {
        return ($this->services[$service] ?? false) === true;
    }

    /**
     * @return array<string, bool>
     */
    public function getCategories(): array
    {
        return $this->categories;
    }

    /**
     * @return array<string, bool>
     */
    public function getServices(): array
    {
        return $this->services;
    }

    /** Kennung der Entscheidung (fuer den Nachweis), null ohne Entscheidung. */
    public function getConsentId(): ?string
    {
        return $this->consentId;
    }

    /** Zeitpunkt der ersten Entscheidung (ISO 8601), null ohne Entscheidung. */
    public function getConsentTimestamp(): ?string
    {
        return $this->consentTimestamp;
    }

    public function getRevision(): ?int
    {
        return $this->revision;
    }

    /**
     * @return array{version: int, decided: bool, categories: array<string, bool>, services: array<string, bool>, consentId: string|null, consentTimestamp: string|null}
     */
    public function toArray(): array
    {
        return [
            'version' => self::VERSION,
            'decided' => $this->decided,
            'categories' => $this->categories,
            'services' => $this->services,
            'consentId' => $this->consentId,
            'consentTimestamp' => $this->consentTimestamp,
        ];
    }
}
