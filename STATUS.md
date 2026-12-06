# STATUS

## Aktueller Stand — 2026-11-30

**Aktives Thema:** keines offen. Zuletzt veröffentlicht: `v2026-12-1` (Plugin 2026.12.1, CookieConsent-Bibliothek 3.3.1; davor `v2026-11-7`, `ConsentReader`, schließt #11). Es gibt keine offenen Issues oder PRs.
Ziel: Orestbida auf aktuelle Version, Shopware-Kompatibilität, Angleichung an das Sulu-Bundle
`wsc_sulubundle_orestbidacookieconsent` (nur Consent, keine GTM/MTM-Events).

**Erledigt (im DDEV `sw6-plugin`, Shopware 6.7.16.1 geprüft):**
- Orestbida CookieConsent 3.1.0 → **3.3.0**.
- Frontend CSP-konform (kein Inline-JS/-CSS): `wsc-consent-mode.js`, `wsc-consent-api.js` (`window.wscConsent`, identisch zum
  Sulu-Bundle), `wsc-shopware-bridge.js`, Theme über Route `/cookie-consent/theme.css`, Config-URL per `path()`.
- GTM-/MTM-Events und deren Config-Felder entfernt. Google Consent Mode v2 bleibt.
- Tabellen `sw_cookie_consent_*` → `wsc_consent_*` (Migration `Migration1795356000...`), Zuordnung Cookie ↔ Verkaufskanal
  (`wsc_consent_cookie_sales_channel`), Admin-Feld „Verkaufskanäle", Import vergibt Verkaufskanäle an neue Cookies.
- `CookieConsentDataProvider` als einzige Datenquelle (Storefront-Route und Store-API-Route hatten Code doppelt).
- Fix: `revision` war instabil (gleiche `position` → zufällige Reihenfolge), Banner hätte Besucher erneut gefragt.
- Qualität: PHPStan Level 8 + `shopwarelabs/phpstan-shopware` (0 Fehler), php-cs-fixer (0), PHPUnit 9 Tests, Node-Tests 5.
- Getestet: Update-Pfad (Migration mit Datenerhalt, wiederholbar), Deinstallation mit Datenlöschung + Neuinstallation,
  Browser-Ablauf (first / init / change, Consent Mode default → update, Shopware-Cookies gesetzt/entfernt, keine Konsolenfehler),
  Admin-API (DAL mit Verkaufskanälen, Export/Import).

**Nächster Schritt:**
- Release-Schema: Tag `vJJJJ-MM-X`, `composer.json` `JJJJ.MM.X` (siehe CICD-Actions.md). Offene Punkte: siehe oben.
- Admin-Oberfläche **nicht per Klick** getestet (nur gebaut + API). Vor dem Release einmal im Admin das Cookie-Formular öffnen
  (Verkaufskanal-Auswahl, Speichern) und Liste/Kategorien prüfen.
- Issue #5 umgesetzt: Dienst `walkeros` in `default-cookies.json` (Version 1.1) und Migration `Migration1795442400AddWalkerosCookie` (idempotent, ohne Verkaufskanal-Zuordnung). Entschieden: `metapixel`/`pinterest` gehören zu Marketing, `openstreetmap`/`carto` zu Komfort; Datensatz 1.2 plus Migration `Migration1795528800AlignDefaultCookiesMarketingAndMaps` (verschiebt nur aus „analytics“, legt fehlende Karten-Dienste ohne Verkaufskanal an).

- Issue #11 erledigt (Release `v2026-11-7`): `ConsentReader` liest `cc_cookie` serverseitig (`docs/php-api.md`), Unit-Tests 21. Fehlend/defekt/veraltete Revision = keine Einwilligung. Gegenstück: `wsc_swplugin_walkeros` #6 (Serverweg, speichert den Stand beim Bestellabschluss).
- Issue #8 erledigt (`v2026-11-6`, Menü-Icon `regular-shield`). Altes Release `v2026-11-1` auf Wunsch gelöscht (Tag besteht noch).
- Texte `walkeros`/`openstreetmap`/`carto` vom Nutzer freigegeben. Die Verkaufskanal-Zuordnung dieser drei Dienste macht der Nutzer selbst im Admin.

**Blocker / Offene Fragen:**
- Nach dem Update ändert sich einmalig die `revision` → wiederkehrende Besucher sehen das Banner erneut.
- Neue Verkaufskanäle zeigen zunächst keine Cookies (Default-Deny, wie Sulu-Webspaces). Falls das stört: Subscriber, der neue
  Verkaufskanäle automatisch zuordnet.
- Import/Export überträgt Übersetzungen über `languageId` (UUID je Installation) → Export aus Shop A lässt sich nicht
  zuverlässig in Shop B importieren. Besser über Locale-Code (de-DE/en-GB/fr-FR), wie die Migration es beim Seed macht.
- `wsc_swplugin_datalayerga4matomo` wird eingestellt; bis dahin brechen dort Verweise auf die alten Events und auf
  `wscApplyGoogleConsent` nicht mehr, aber die GTM/MTM-Events fehlen.

**Stolperfallen:**
- `MigrationStep` hat selbst `tableExists()`/`columnExists()` (protected): eigene Helfer nicht gleich benennen.
- Playwright setzt `navigator.webdriver=true`, die Library blendet das Banner dann aus (`hideFromBots`). Im Test maskieren.
- Browser-Tests: `playwright-core` mit `executablePath: /run/current-system/sw/bin/google-chrome` (NixOS).
- Im DDEV `sw6-plugin` steht Plugin-Version 2026.11.4 (Code nur per rsync, nicht aktualisiert). PHPUnit liegt isoliert in `/tmp/phpunit-tools` (`WSC_AUTOLOAD=/var/www/html/vendor/autoload.php`).
- Forgejo-MCP: `merge_pull_request` mit `style: "merge"` und `delete_branch_after_merge: true` (mit `Do` kommt HTTP 422); `edit_release` braucht `release_id`. Der Runner hängt manchmal minutenlang auf "waiting".
- DDEV `sw6-plugin` wurde am 2026-11-22 angelegt (Shopware 6.7.16.1, Admin `admin`/`shopware`). Snapshot `before-v2-migration` liegt
  vor der Migration. `ddev snapshot restore` setzt die **ganze** DB zurück (ist einmal versehentlich passiert, Migration lief danach erneut).
- Admin-Build: `ddev exec bin/build-administration.sh`, danach `src/Resources/public/administration` aus der DDEV-Kopie zurück ins Repo kopieren.
