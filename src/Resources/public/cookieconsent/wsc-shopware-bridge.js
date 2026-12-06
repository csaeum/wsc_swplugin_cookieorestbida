/*
 * WSC | CookieConsent v3 (Orest Bida) – Shopware-Plugin
 *
 * (c) Christian Säum <Christian.Saeum@Web-SEO-Consulting.eu> - Web-SEO-Consulting.eu
 * Lizenz: GPL-3.0-or-later
 */

/*
 * Brücke zum Shopware-Core.
 *
 * Der Storefront-Core fragt Zustimmungen über eigene Cookies ab (CookieStorageHelper): z. B.
 * "cookie-preference" (reCAPTCHA-Gate), "youtube-video"/"vimeo-video" (CMS-Videoelemente),
 * "google-analytics-enabled"/"google-ads-enabled". Da dieses Plugin den Shopware-Banner ersetzt,
 * schreibt diese Datei die Core-Cookies passend zur Entscheidung im Banner und meldet
 * "CookieConfiguration_Update", worauf die Core-Plugins reagieren.
 *
 * Hängt nur an window.wscConsent (JS-Schnittstelle), nicht am Banner.
 */
(function () {
    'use strict';

    // Core-Cookie => Consent-Kategorie, die es freigibt
    var CORE_COOKIES = {
        'youtube-video': 'comfort',
        'vimeo-video': 'comfort',
        'google-analytics-enabled': 'analytics',
        'google-ads-enabled': 'marketing',
    };
    var PREFERENCE_COOKIE = 'cookie-preference';
    var EXPIRATION_DAYS = 30;
    var EVENT = 'CookieConfiguration_Update';

    function readCookie(name) {
        var match = document.cookie.match(new RegExp('(?:^|;\\s*)' + name + '=([^;]*)'));
        return match ? decodeURIComponent(match[1]) : null;
    }

    function writeCookie(name, value, days) {
        var expires = new Date(Date.now() + days * 86400000).toUTCString();
        var secure = window.location.protocol === 'https:' ? ';secure' : '';
        document.cookie = name + '=' + value + ';expires=' + expires + ';path=/;sameSite=lax' + secure;
    }

    function removeCookie(name) {
        document.cookie = name + '=;expires=Thu, 01 Jan 1970 00:00:00 GMT;path=/';
    }

    function emit(updated) {
        if (!Object.keys(updated).length) {
            return;
        }

        if (document.$emitter && typeof document.$emitter.publish === 'function') {
            document.$emitter.publish(EVENT, updated);
        } else {
            document.dispatchEvent(new CustomEvent(EVENT, {detail: updated}));
        }
    }

    function sync(state) {
        var updated = {};

        // Eine Entscheidung liegt vor: der Core darf davon ausgehen, dass der Besucher gefragt wurde
        if (readCookie(PREFERENCE_COOKIE) !== '1') {
            writeCookie(PREFERENCE_COOKIE, '1', EXPIRATION_DAYS);
            updated[PREFERENCE_COOKIE] = true;
        }

        Object.keys(CORE_COOKIES).forEach(function (name) {
            var granted = state.categories[CORE_COOKIES[name]] === true;
            var present = readCookie(name) === '1';

            if (granted && !present) {
                writeCookie(name, '1', EXPIRATION_DAYS);
                updated[name] = true;
            } else if (!granted && present) {
                removeCookie(name);
                updated[name] = false;
            }
        });

        emit(updated);
    }

    if (window.wscConsent && typeof window.wscConsent.subscribe === 'function') {
        window.wscConsent.subscribe(sync);
    }
})();
