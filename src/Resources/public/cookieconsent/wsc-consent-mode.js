/*
 * WSC | CookieConsent v3 (Orest Bida) – Shopware-Plugin
 *
 * (c) Christian Säum <Christian.Saeum@Web-SEO-Consulting.eu> - Web-SEO-Consulting.eu
 * Lizenz: GPL-3.0-or-later
 */

/*
 * Google Consent Mode v2, frühe Head-Position.
 *
 * Wird synchron als erstes Script im <head> geladen (Block layout_head_meta_tags), also vor jedem
 * Container oder gtag-Script anderer Plugins:
 *   1. gtag-Stub und "consent default": alles verweigert außer security_storage
 *   2. window.wscApplyGoogleConsent(): bildet akzeptierte Kategorien auf die Consent-Signale ab
 *   3. Early Replay: die gespeicherte Entscheidung wiederkehrender Besucher wird synchron aus dem
 *      Consent-Cookie gelesen und als "update" gesendet, bevor das erste Event läuft. Erstbesucher
 *      bekommen ihr Update vom Banner (wsc-cookie-consent.js).
 *
 * Identische Zustände werden nie doppelt gesendet (wscLastConsentState).
 */
(function () {
    'use strict';

    window.dataLayer = window.dataLayer || [];
    if (typeof window.gtag !== 'function') {
        window.gtag = function () {
            window.dataLayer.push(arguments);
        };
    }

    window.gtag('consent', 'default', {
        ad_storage: 'denied',
        ad_user_data: 'denied',
        ad_personalization: 'denied',
        analytics_storage: 'denied',
        functionality_storage: 'denied',
        personalization_storage: 'denied',
        security_storage: 'granted',
    });

    // Feste Reihenfolge, damit der De-Duplizierungs-Schlüssel stabil bleibt
    var SIGNALS = [
        'ad_storage',
        'ad_user_data',
        'ad_personalization',
        'analytics_storage',
        'functionality_storage',
        'personalization_storage',
        'security_storage',
    ];

    var MAPPING = {
        necessary: ['security_storage'],
        comfort: ['functionality_storage', 'personalization_storage'],
        analytics: ['analytics_storage'],
        marketing: ['ad_storage', 'ad_user_data', 'ad_personalization'],
        socialmedia: ['personalization_storage'],
    };

    /**
     * @param {string[]} categories akzeptierte Consent-Kategorien
     */
    window.wscApplyGoogleConsent = function (categories) {
        var state = {};
        SIGNALS.forEach(function (signal) {
            state[signal] = 'denied';
        });
        state.security_storage = 'granted';

        (categories || []).forEach(function (category) {
            (MAPPING[category] || []).forEach(function (signal) {
                state[signal] = 'granted';
            });
        });

        var key = JSON.stringify(state);
        if (window.wscLastConsentState === key) {
            return;
        }

        window.wscLastConsentState = key;
        window.gtag('consent', 'update', state);
    };

    try {
        var match = document.cookie.match(/(?:^|;\s*)cc_cookie=([^;]+)/);
        var stored = match ? JSON.parse(decodeURIComponent(match[1])) : null;
        if (stored && Array.isArray(stored.categories)) {
            window.wscApplyGoogleConsent(stored.categories);
        }
    } catch (error) {
        // Ein defektes Consent-Cookie wird ignoriert, der Banner übernimmt
    }
})();
