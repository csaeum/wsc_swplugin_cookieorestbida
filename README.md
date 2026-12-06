# WSC Cookie Consent – Orest Bida Integration

Ein Shopware 6 Plugin für DSGVO-konforme Cookie-Verwaltung auf Basis der
[Orest Bida CookieConsent](https://github.com/orestbida/cookieconsent) Library (v3).

Das Banner wird **datengetrieben** aus den im Admin gepflegten Kategorien und Cookies
aufgebaut, ist vollständig **mehrsprachig** (de/en/fr) und **CSP-konform** (kein Inline-Script).

---

## Features

### Cookie-Verwaltung
- **Kategorien & Cookies** über ein eigenes Admin-Modul verwalten
- **Service-Level-Consent**: individuelle Zustimmung **pro Cookie**, nicht nur pro Kategorie
- **Cookie-Items** (Sub-Cookies) je Cookie mit Name, Laufzeit und Beschreibung
- **Detail-Infos** je Cookie: Anbieter, erhobene Daten, Verwendungszweck,
  Rechtsgrundlage (mit DSGVO-Artikel), Verarbeitungsort, Datenschutz-Link
- **Import/Export** der kompletten Konfiguration als JSON

### Mehrsprachigkeit (de / en / fr)
- **Banner-Texte** kommen aus **Shopware-Snippets** der aktuellen Sprache –
  jeder Text ist im Admin unter **Einstellungen → Snippets** überschreibbar
  (Overrides überleben Plugin-Updates)
- **Kategorie- und Cookie-Inhalte** sind pro Sprache über die Shopware-Übersetzungs­ebene
  pflegbar (Sprachumschalter im Admin)
- Mitgelieferter Standard-Datensatz in de/en/fr

### Darstellung
- Position (unten zentriert/links/rechts, oben, Mitte-Modal), Layout (Box/Cloud/Bar)
- Themes (Hell, Dunkel-Türkis, Hell-Funky, Elegant-Schwarz, Benutzerdefiniert)
- Eigene Farben, Border-Radius, Buttons gleicher Breite / Reihenfolge umkehren
- **Schwebender Einstellungen-Button** (Position + Icon konfigurierbar)
- Datenschutz-/Impressum-Links im Banner werden **automatisch** aus der
  Shopware-Konfiguration aufgelöst (pro Verkaufskanal/Sprache)

### Google Consent Mode v2 und Consent-Schnittstelle
Das Plugin macht **nur Consent**. Es entscheidet, *ob* etwas geladen werden darf, und stellt den
Stand bereit. Tracking, DataLayer und Tool-Anbindungen (GTM, Matomo, walkerOS, ...) gehören in
eigene Plugins, die sich an die JS-Schnittstelle hängen (siehe [`docs/js-api.md`](docs/js-api.md)). Für den Server (z. B. Bestellabschluss) gibt es
`ConsentReader`, siehe [`docs/php-api.md`](docs/php-api.md).

- **Google Consent Mode v2** (optional, Config-Card „Google Consent Mode") mit Kategorie-Mapping
  (analytics → `analytics_storage`, marketing → `ad_storage`/`ad_user_data`/`ad_personalization`,
  comfort → `functionality_storage`/`personalization_storage`,
  socialmedia → `personalization_storage`, necessary → `security_storage`)
- **Korrekte Reihenfolge** `default → update → Container`: `wsc-consent-mode.js` steht als erstes
  Script im `<head>` (`layout_head_meta_tags`), also vor `gtm.js`/`gtag.js` jedes anderen Plugins.
  Wiederkehrende Besucher bekommen ihr `update` synchron aus dem Consent-Cookie, noch vor dem ersten
  Event. Identische Zustände werden nie doppelt gesendet.
- **`window.wscConsent`**: `get()`, `has(kategorie)`, `subscribe(fn)` und das Event `wsc:consent`,
  jeweils mit Kategorien **und** Diensten (pro Cookie).
- **Brücke zum Shopware-Core** (`wsc-shopware-bridge.js`): schreibt `cookie-preference`,
  `youtube-video`, `vimeo-video`, `google-analytics-enabled`, `google-ads-enabled` passend zur
  Entscheidung und meldet `CookieConfiguration_Update`. CMS-Videoelemente und Core-Features
  reagieren damit auf unser Banner.
- **Automatische Script-Blockierung** anhand der je Cookie hinterlegten Script-URL

### Technik
- **CSP-konform**: kein Inline-Script, kein Inline-Style, keine `style`-Attribute. Banner-Logik,
  Consent Mode und Theme (`/cookie-consent/theme.css`) kommen als eigene Dateien/Routen
- **Cookies je Verkaufskanal**: ein Cookie erscheint nur im Banner der Verkaufskanäle, denen es
  im Cookie-Formular zugeordnet ist
- **Debug-Modus** als Schalter (Admin-Card „Debug") – Diagnose-Ausgaben in der
  Browser-Konsole nur bei Bedarf; echte Fehler sind immer sichtbar
- Standard-Datensatz wird bei der Erstinstallation per Migration eingespielt
  (locale-basiert, nur auf leerem Datenbestand)
- **Dienst `walkeros`** (Analyse) im Standard-Datensatz, damit `wsc_swplugin_walkeros` den Dienst einzeln
  abwählbar machen kann (`window.wscConsent.get().services.walkeros`). Bestehende Shops bekommen ihn per
  Migration nachgereicht, aber **ohne Verkaufskanal-Zuordnung**: Im Admin am Cookie „walkeros“ unter
  „Verkaufskanäle“ zuordnen, sobald walkerOS im Shop eingesetzt wird (ein nicht eingesetzter Dienst soll
  nicht im Banner stehen).

---

## Standard-Kategorien

| Kategorie | Technischer Name | Pflicht |
|-----------|------------------|---------|
| Technisch notwendig | `necessary` | Ja |
| Komfort | `comfort` | Nein |
| Analyse / Statistiken | `analytics` | Nein |
| Anzeigen / Ads | `marketing` | Nein |
| Social Media | `socialmedia` | Nein |

> Die technischen Namen sind fix und sollten nicht umbenannt werden – das
> Google-Consent-Mode-Mapping und der Standard-Datensatz hängen daran.

---

## Installation

Plugin-Verzeichnis: **`custom/plugins/wsc_swplugin_cookieorestbida/`**
(festgelegt über `extra.installer-name` in der `composer.json`).

```bash
bin/console plugin:refresh
bin/console plugin:install --activate WSCPluginSWCookieOrestBida
bin/console assets:install
bin/console cache:clear
```

---

## Konfiguration

### Plugin-Einstellungen
**Erweiterungen → Meine Erweiterungen → WSC Cookie Consent → Konfiguration**

- Banner aktivieren/deaktivieren (deaktiviert automatisch den Shopware-Standard-Banner)
- Banner-Darstellung (Position, Layout, Theme, Farben, Border-Radius, Buttons)
- Einstellungen-Button (anzeigen, Position, Icon)
- Google Consent Mode v2 (ein/aus)
- Erweitert (automatische Script-Blockierung)
- Debug (Konsolen-Diagnose ein-/ausschalten)

### Cookie-Verwaltung
**Einstellungen → Cookie Consent**

| Bereich | Beschreibung |
|---------|--------------|
| Cookie-Kategorien | Kategorien anlegen/bearbeiten (inkl. Übersetzungen) |
| Cookies | Cookies mit allen Details + Cookie-Items verwalten |
| Import/Export | Konfiguration als JSON sichern/übertragen |

---

## Datenbank-Tabellen

- `wsc_consent_category` (+ `_translation`)
- `wsc_consent_cookie` (+ `_translation`)
- `wsc_consent_cookie_item` (+ `_translation`)
- `wsc_consent_cookie_sales_channel` (Zuordnung Cookie ↔ Verkaufskanal)

Bis Version 1.x hießen die Tabellen `sw_cookie_consent_*`. Die Migration ab Version 2026.11.1 (Major-Sprung gegenüber 1.x) benennt
sie um und behält alle Daten.

---

## Deinstallation

Bei Deinstallation mit **„Alle Daten löschen"** werden **alle** Plugin-Tabellen,
die `system_config`-Einträge und die Migrations-Datensätze vollständig entfernt.
Ohne diese Option bleiben die Daten erhalten.

---

## Anforderungen

- Shopware **6.7+** (getestet mit 6.7.16.1)
- PHP **8.3+** (CI und Entwicklung mit 8.4)

---

## Entwicklung / CI

- Code-Style: **PSR-12** (`.php-cs-fixer.dist.php`)
- Statische Analyse: **PHPStan Level 8** mit `shopwarelabs/phpstan-shopware` gegen das aufgelöste Shopware-Framework
- Tests: **PHPUnit** (Unit, ohne Datenbank) in der CI, JS-Tests lokal mit `node --test tests/js/`
- CI/CD: **Forgejo Actions** (`.forgejo/workflows/ci.yml`) – `cs-check` + `phpstan` (inkl. PHPUnit)
  bei jedem Push; `build-zip` bei `v*`-Tags (baut die Plugin-ZIP und hängt sie ans Release)

Orest Bida CookieConsent: enthalten ist **v3.3.0**. Bibliotheks-Updates: siehe
[`README-Orestbida-Update.md`](README-Orestbida-Update.md).

---

## Update von 1.x auf 2026.11.x

Ab Version 2026.11.1 (zuvor als "2.0.0" geplant) enthält das Plugin bewusste Breaking Changes:

- **Cookies je Verkaufskanal:** Die Migration ordnet bestehende Cookies allen Storefront-Verkaufskanälen zu,
  im Banner ändert sich nichts. Neue Cookies sind **ohne Zuordnung unsichtbar** (Default-Deny); ein später
  angelegter Verkaufskanal zeigt zunächst keine Cookies, bis sie im Cookie-Formular zugeordnet sind.
  Neu importierte Cookies werden allen Storefront-Verkaufskanälen zugeordnet.
- **Tabellen** heißen `wsc_consent_*` (siehe oben). Fremdcode, der die alten Tabellennamen oder die
  Entity-Namen `sw_cookie_consent_*` nutzt, muss angepasst werden.
- **Entfernt:** die Config-Felder `enableGoogleTagManagerEvents` und `enableMatomoTagManagerEvents`, die
  `dataLayer`-/`_mtm`-Events (`cookie_consent_update` usw.) und die DOM-Events `cookieConsentUpdate`,
  `cookieServiceAccept`, `cookieServiceReject`. Ersatz: `window.wscConsent.subscribe()` bzw. das Event
  `wsc:consent`.
- **`autoBlockScripts`** wirkt jetzt tatsächlich: aus bedeutet, dass weder Script-Tags verwaltet noch
  hinterlegte Script-URLs nachgeladen werden.
- Ein Konfigurationswert `enableGoogleConsentMode` und alle übrigen Config-Schlüssel bleiben unverändert.

---

## Lizenz

Copyright (C) 2026 Christian Säum – web-seo-consulting.eu

Dieses Projekt steht unter der GNU Affero General Public License, Version 3 oder
(nach deiner Wahl) einer späteren Version (`AGPL-3.0-or-later`). Der
vollständige Lizenztext steht in der Datei [`LICENSE`](LICENSE).

Du darfst die Software nutzen, weitergeben und – auch kommerziell – verkaufen.
Gibst du eine veränderte Fassung weiter, muss deren Quellcode ebenfalls unter
der `AGPL-3.0-or-later` verfügbar sein. Der Copyright-Hinweis und die Nennung
des ursprünglichen Autors dürfen nicht entfernt werden.
