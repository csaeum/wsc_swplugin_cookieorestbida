<!-- ============================================
     Projekt-Doku für WSCPluginSWCookieOrestBida
     Pfad: /home/csaeum/Entwicklungsumgebung/Forgejou/SW-Plugins/wsc_swplugin_cookieorestbida/Projekt.md
     Wird über CLAUDE.md → AGENTS.md (@Projekt.md) geladen.

     HINWEIS FÜR MICH:
     Globale Einstellungen gelten zusätzlich aus:
     ~/AI-Rules-MD/AGENTS.md (user.md, base.md, git.md, ddev.md, shopware.md)
     ============================================ -->

# WSCPluginSWCookieOrestBida

## Was macht dieses Plugin?
DSGVO-konforme Cookie-Verwaltung für Shopware 6 basierend auf der
Orest Bida Cookie Consent Library. Verwaltet Cookie-Kategorien und
individuelle Zustimmung pro Cookie (Service-Level Consent).

## Projektinfos
<!-- Bei Shopware-Update hier die Version anpassen -->
- Plugin-Name: WSCPluginSWCookieOrestBida
- Composer-Name: wsc/wsc-plugin-sw-cookie-orest-bida
- Plugin-Prefix: WSC
- Vendor: Web-SEO-Consulting
- Aktuelle Version: 2026.12.2 (siehe composer.json; Tag `v2026-12-2`)
- Shopware Version: 6.7+ (require shopware/core ~6.7.0), getestet mit 6.7.16.1
- PHP Version: 8.3+ (CI läuft auf PHP 8.4)
- Lizenz: AGPL-3.0-or-later
- Sprachen: Deutsch (de-DE), Englisch (en-GB), Französisch (fr-FR)

## Projektstruktur
<!-- Nur innerhalb dieser Struktur arbeiten -->
src/
├── Administration/      → Admin-Controller (Import/Export)
├── Core/Content/        → DAL-Entities (Kategorie, Cookie, Cookie-Item, Verkaufskanal-Zuordnung), Store-API-Route
├── Storefront/          → Controller (Config-JSON, Theme-CSS), ThemeCssRenderer
├── Migration/           → Datenbank-Migrationen
├── Resources/
│   ├── config/          → services.xml, routes.xml
│   ├── data/            → default-cookies.json (Standard-Datensatz)
│   ├── snippet/         → Übersetzungen (de-DE, en-GB)
│   └── views/           → Twig-Templates (Admin UI)
└── Service/             → CookieConsentDataProvider (einzige Datenquelle für Config/Kategorien/Cookies)

## Arbeitsbereich
Arbeite ausschließlich in diesem Plugin-Verzeichnis.
Verändere KEINE Dateien außerhalb dieses Ordners.

## ddev Umgebung
<!-- Pfad anpassen falls ddev Projekt umgezogen wird -->
Die passende ddev Umgebung liegt unter:
/home/csaeum/Entwicklungsumgebung/ddev/sw6-plugin

Für alle ddev-Befehle zuerst in dieses Verzeichnis wechseln:
`cd /home/csaeum/Entwicklungsumgebung/ddev/sw6-plugin && ddev exec ...`

Danach immer zurück in den Plugin-Ordner wechseln.

## Erlaubte ddev Befehle
<!-- Nur diese Befehle sind erlaubt -->
- `ddev logs` – Logs lesen
- `ddev exec bin/console cache:clear` – Cache leeren
- `ddev exec bin/console plugin:refresh` – Plugin aktualisieren
- `ddev exec bin/console plugin:install --activate WSCPluginSWCookieOrestBida` – Plugin installieren
- `ddev exec bin/console database:migrate --all WSCPluginSWCookieOrestBida` – Migrationen ausführen
- `ddev describe` – Umgebungsinfos lesen

## Deployment nach Änderungen
<!-- rsync kopiert alles außer .git und node_modules -->
Nach JEDER Änderung an Plugin-Dateien diesen Befehl ausführen:

`rsync -av --exclude='.git' --exclude='node_modules' /home/csaeum/Entwicklungsumgebung/Forgejou/SW-Plugins/wsc_swplugin_cookieorestbida/ /home/csaeum/Entwicklungsumgebung/ddev/sw6-plugin/custom/plugins/wsc_swplugin_cookieorestbida/`

Danach Cache leeren:
`cd /home/csaeum/Entwicklungsumgebung/ddev/sw6-plugin && ddev exec bin/console cache:clear`

Warte nach dem Deploy immer auf meine Bestätigung bevor du weitermachst.

## Plugin-spezifische Regeln

### Datenbank
<!-- Vorsicht: Migrationen sind nicht rückgängig zu machen ohne Datenverlust -->
- Neue Datenbank-Felder immer über eine neue Migration hinzufügen
- NIEMALS bestehende Migrationen nachträglich verändern
- Bei Deinstallation mit "Alle Daten löschen" müssen ALLE Tabellen,
  Konfigurationen und Migration-Einträge vollständig entfernt werden

### Cookie-Kategorien
<!-- Diese Standard-Kategorien dürfen nicht umbenannt werden -->
Die technischen Namen der Standard-Kategorien sind fix:
- `necessary` – Technisch notwendig (Pflicht, immer aktiv)
- `comfort` – Komfort
- `analytics` – Analyse / Statistiken
- `marketing` – Anzeigen / Ads
- `socialmedia` – Social Media

### Consent
- Zustimmung immer pro Cookie speichern, nicht nur pro Kategorie
- Google Consent Mode v2 darf niemals beeinträchtigt werden: `default` vor jedem Container, `update` vor dem ersten Event
- Das Plugin macht **nur Consent** (wie das Sulu-Bundle `wsc_sulubundle_orestbidacookieconsent`): keine GTM-/MTM-/DataLayer-Events.
  Folge-Plugins (`wsc_swplugin_walkeros`) hängen sich an `window.wscConsent` (`docs/js-api.md`). Die Schnittstelle ist stabil und
  mit dem Sulu-Bundle identisch; `wsc_swplugin_datalayerga4matomo` wird eingestellt.
  Serverseitig liest `Service\Consent\ConsentReader` den Stand (`docs/php-api.md`, Cookie `cc_cookie`), fehlt oder defekt = keine Einwilligung.
- Kein Inline-JavaScript und kein Inline-CSS (strenge CSP muss möglich sein)
- Cookies erscheinen nur in den Verkaufskanälen, denen sie zugeordnet sind (Default-Deny)
- Brücke zum Shopware-Core (`wsc-shopware-bridge.js`) schreibt `cookie-preference`, `youtube-video`, ... passend zum Consent

### Import/Export
- Export immer als vollständige JSON-Datei (Kategorien + Cookies)
- Beim Import bestehende Einträge aktualisieren, nicht duplizieren
- Standard-Datensatz liegt in `src/Resources/data/default-cookies.json`
  und wird nur bei Erstinstallation geladen

### Snippets
- Alle neuen Texte immer in de-DE, en-GB und fr-FR pflegen
- Snippet-Keys immer mit `wsc.cookieConsent.` Prefix

## Datenbank-Tabellen
- `wsc_consent_category` – Cookie-Kategorien (+ `_translation`)
- `wsc_consent_cookie` – Cookies mit allen Details (+ `_translation`)
- `wsc_consent_cookie_item` – Einzelne Cookie-Einträge je Cookie (Service-Level) (+ `_translation`)
- `wsc_consent_cookie_sales_channel` – Zuordnung Cookie ↔ Verkaufskanal
- Bis 1.x hießen sie `sw_cookie_consent_*`; die Migration `Migration1795356000...` benennt um.
- Niemals andere Shopware-Kerntabellen verändern!
