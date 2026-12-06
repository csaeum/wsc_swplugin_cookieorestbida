# PHP-Consent-Schnittstelle (Version 1)

Gegenstück zu `window.wscConsent` ([`js-api.md`](js-api.md)) für den Server. Gedacht für Folge-Plugins,
die ohne Browser entscheiden müssen, etwa beim Bestellabschluss, wenn die Zahlung erst später als
„bezahlt“ gemeldet wird (z. B. `wsc_swplugin_walkeros`). Das Consent-Plugin kennt keines davon, die
Abhängigkeit geht nur in eine Richtung.

## Aufruf

```php
use WSC\WSCPluginSWCookieOrestBida\Service\Consent\ConsentReader;

// Service-ID = Klassenname, im Konstruktor oder per <argument type="service" id="..."/> injizieren
$state = $consentReader->read($request, $salesChannelContext);

if ($state->isServiceAllowed('walkeros')) {
    // Besucher hat walkerOS erlaubt
}
if ($state->isCategoryAllowed('marketing')) {
    // Kategorie erlaubt
}
```

`$request` ist der Request, **in dem der Besucher noch seine Cookies mitschickt** (Warenkorb,
Checkout, Bestellabschluss). Später im Hintergrund (Zahlungs-Webhook, Message-Handler) gibt es kein
Cookie mehr: den Stand dann beim Bestellabschluss mit `toArray()` an der Bestellung speichern
(z. B. als Custom Field) und später von dort lesen.

## Ergebnis (`ConsentState`)

| Methode | Bedeutung |
|---|---|
| `isDecided()` | Es liegt eine gültige Entscheidung vor |
| `isCategoryAllowed('analytics')` | Kategorie akzeptiert |
| `isServiceAllowed('walkeros')` | Dienst akzeptiert (technischer Name wie im Admin) |
| `getCategories()`, `getServices()` | alle Werte, `bool` |
| `getConsentId()`, `getConsentTimestamp()` | Kennung und Zeitpunkt der Entscheidung (für den Nachweis) |
| `toArray()` | Form wie `window.wscConsent` (Version 1): `version`, `decided`, `categories`, `services`, `consentId`, `consentTimestamp` |

Gleiche Bedeutung wie im Browser:
- `categories` enthält immer `necessary`, `comfort`, `analytics`, `marketing`, `socialmedia`.
- `services` enthält jeden Dienst, den der Banner des Verkaufskanals zeigt (nicht erlaubt = `false`).
  Ein Dienst, der im Banner nicht steht, fehlt und gilt als nicht erlaubt.
- Ein Dienst zählt nur, wenn auch seine Kategorie akzeptiert ist.

## „Keine Einwilligung“ ist der Normalfall bei Zweifel

Das Ergebnis ist `isDecided() === false` und alles `false`, wenn
- das Cookie `cc_cookie` fehlt,
- es kein gültiges JSON ist oder `categories`, `services` oder `consentId` fehlen oder falsch aufgebaut sind,
- die Entscheidung zu einer **älteren Revision** des Banners gehört (Cookies oder Kategorien des
  Verkaufskanals wurden geändert, der Banner fragt den Besucher dann erneut).

Es gibt keinen Fehlerfall, der „Einwilligung“ liefert.

## Cookie-Format

Das Banner-Cookie heißt `cc_cookie`, Pfad `/`, nicht HttpOnly (die Library setzt es im Browser),
Wert = URL-kodiertes JSON der Orestbida-Library 3.x:

```json
{
  "categories": ["necessary", "analytics"],
  "revision": 2639171294,
  "consentTimestamp": "2026-11-30T17:21:35.443Z",
  "consentId": "c5af78a0-94f0-4881-a727-58ea68840ce3",
  "services": {"necessary": ["cookieconsent"], "analytics": ["googleanalytics4", "walkeros"]},
  "languageCode": "en"
}
```

Das Plugin bringt die Library mit (`public/cookieconsent/cookieconsent.umd.js`). Das Format ändert
sich daher nur mit einem Plugin-Update. Wechselt die Library ihre Hauptversion, wird der Reader
mitgeändert und diese Datei bekommt eine neue Versionsnummer.

## Grenzen

- Das Cookie kommt vom Browser und ist **nicht fälschungssicher**. Der Reader prüft Aufbau und
  Revision, nicht die Herkunft. Für den Nachweis `consentId` und `consentTimestamp` mit speichern.
- Ohne Cookie lässt sich nichts nachträglich feststellen. Folge-Plugins senden dann nichts.

## Versionierung

`ConsentState::VERSION` (heute 1) steht in `toArray()`. Neue Felder kommen additiv dazu, bestehende
ändern sich nur mit einer neuen Hauptversion. Ein Folge-Plugin nennt die Mindestversion dieses
Plugins in seiner `composer.json` (Reader ab Plugin-Version 2026.11.7).

## Geprüft

`tests/Unit/Service/ConsentReaderTest.php`: gültig, fehlend, kaputtes JSON (6 Varianten), URL-kodiert,
Dienst abgelehnter Kategorie, veraltete Revision, Form von `toArray()`. Im DDEV `sw6-plugin` gegen
das echte Cookie des Banners (Format und Revision stimmen mit `/cookie-consent/config` überein).
