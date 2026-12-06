# Orest Bida CookieConsent – Library-Update

Aktuell enthalten: **CookieConsent v3.3.1** von Orest Bida

- Repository: https://github.com/orestbida/cookieconsent
- Dokumentation: https://cookieconsent.orestbida.com/
- Lizenz: MIT

---

## Dateien im Ordner `src/Resources/public/cookieconsent/`

| Datei | Herkunft | Bei einem Update |
|-------|----------|------------------|
| `cookieconsent.umd.js` | **Orest Bida** (Library) | **ersetzen** |
| `cookieconsent.css` | **Orest Bida** (Library) | **ersetzen** |
| `wsc-cookie-consent.js` | **eigenes** Plugin-Script (Banner-Logik) | **NICHT überschreiben** |
| `wsc-cookie-consent.css` | **eigene** Layout-Anpassungen | **NICHT überschreiben** |
| `wsc-consent-api.js` | **eigene** `window.wscConsent`-Schnittstelle | **NICHT überschreiben** |
| `wsc-consent-mode.js` | **eigener** Google Consent Mode v2 | **NICHT überschreiben** |
| `wsc-shopware-bridge.js` | **eigene** Brücke zum Shopware-Core | **NICHT überschreiben** |

> ⚠️ Nur die beiden `cookieconsent.*`-Dateien stammen von Orest Bida. Alle `wsc-*`-Dateien gehören zum Plugin und dürfen beim Update **nicht**
> ersetzt oder gelöscht werden.

---

## Update-Schritte

### 1. Neue Library-Dateien holen
Im Quellverzeichnis (nicht im DDEV):

```bash
cd src/Resources/public/cookieconsent
VERSION=3.3.1   # gewünschte Version eintragen
curl -sL "https://cdn.jsdelivr.net/gh/orestbida/cookieconsent@${VERSION}/dist/cookieconsent.umd.js" -o cookieconsent.umd.js
curl -sL "https://cdn.jsdelivr.net/gh/orestbida/cookieconsent@${VERSION}/dist/cookieconsent.css"   -o cookieconsent.css
```

### 2. Ins DDEV deployen, Assets veröffentlichen, Cache leeren
```bash
# Quellcode -> DDEV (siehe Projekt.md), dann:
cd /home/csaeum/Entwicklungsumgebung/ddev/sw6-plugin
ddev exec bin/console assets:install
ddev exec bin/console cache:clear
```

### 3. Auf Breaking Changes prüfen (wichtig bei Major-Versionen, z. B. v3 → v4)
Die Plugin-Logik in **`wsc-cookie-consent.js`** nutzt diese CookieConsent-API –
nach dem Update prüfen, ob sie sich geändert hat:

- `window.CookieConsent.run(config)`
- Config-Keys: `mode`, `autoShow`, `manageScriptTags`, `autoClearCookies`,
  `hideFromBots`, `disablePageInteraction`, `revision`, `cookie`,
  `guiOptions.consentModal` / `guiOptions.preferencesModal`
- `categories.<name>` mit `enabled`, `readOnly`, `services.<name>`
  (`label`, `readOnly`, `onAccept`, `onReject`, `cookies`)
- `language.default`, `language.autoDetect`, `language.translations`
- Callbacks `onFirstConsent` / `onConsent` / `onChange` und das übergebene
  `params.cookie` (mit `categories` und `services`)

Die Layout-Datei **`wsc-cookie-consent.css`** überschreibt Library-CSS-Klassen –
prüfen, ob diese noch existieren (Major-Versionen benennen Klassen ggf. um):

- `#cc-main`
- `.wsc-cc-service__title` und weitere `.wsc-cc-*`-Klassen (eigene Klassen aus `wsc-cookie-consent.js`)
- `.pm__service-icon`, `.pm__service`

### 4. Im DDEV testen
- Banner erscheint, „Einstellungen verwalten" öffnet das Preferences-Modal
- Kategorie aufklappen → Cookie/Service mit Beschreibung, Detail-Liste und
  „Gesetzte Cookies"-Tabelle korrekt dargestellt (Name auf eigener Zeile)
- Toggles (Annehmen/Ablehnen) funktionieren, Cookies werden gesetzt/gelöscht
- Bei aktivem Consent Mode: Reihenfolge `consent default` → `consent update` im `dataLayer`;
  `window.wscConsent.get()` liefert den Stand (Debug-Modus zum Mitlesen aktivieren)
- de / en (und fr, falls eingerichtet) prüfen

### 5. Versionen nachziehen
- Diese Datei: enthaltene CookieConsent-Version oben aktualisieren
- Plugin-Patch-/Minor-Version in `composer.json` erhöhen

---

## Einbindung (zur Orientierung)

Geladen wird die Library in `src/Resources/views/storefront/layout/meta.html.twig`:

```twig
<link rel="stylesheet" href="{{ asset('bundles/wscpluginswcookieorestbida/cookieconsent/cookieconsent.css') }}">
<link rel="stylesheet" href="{{ asset('bundles/wscpluginswcookieorestbida/cookieconsent/wsc-cookie-consent.css') }}">
<script src="{{ asset('bundles/wscpluginswcookieorestbida/cookieconsent/cookieconsent.umd.js') }}"></script>
```

Das eigene Banner-Script (`wsc-cookie-consent.js`) wird in
`src/Resources/views/storefront/base.html.twig` eingebunden und liest die
Konfiguration zur Laufzeit von der Store-Route `/cookie-consent/config`.

> **Faustregel:** Patch-/Minor-Updates (v3.x) sind in der Regel problemlos –
> Dateien ersetzen, testen, fertig. Bei einem **Major-Update** (v4+) zuerst die
> Schritte 3 durchgehen und `wsc-cookie-consent.js` / `wsc-cookie-consent.css`
> anpassen.
