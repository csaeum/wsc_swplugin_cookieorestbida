/*
 * WSC | CookieConsent v3 (Orest Bida) – Shopware-Plugin
 *
 * (c) Christian Säum <Christian.Saeum@Web-SEO-Consulting.eu> - Web-SEO-Consulting.eu
 * Lizenz: GPL-3.0-or-later
 */

/*
 * Storefront-Initialisierung des Banners.
 *
 * Wird als statische Datei geladen (CSP-konform: kein Inline-JS, keine style-Attribute). Texte
 * kommen aus den Shopware-Snippets der aktuellen Sprache (data-translations am Wurzel-Element),
 * die Konfiguration per Fetch von der Config-URL (data-config-url, aus path() gerendert und damit
 * auch mit Sprach-/Domain-Präfix korrekt). Den Consent-Stand meldet das Script an
 * window.wscConsent (wsc-consent-api.js) und an Google Consent Mode (wsc-consent-mode.js).
 */
(function () {
    'use strict';

    var root = document.querySelector('[data-wsc-cookie-consent]');
    if (!root) {
        return;
    }

    var configUrl = root.getAttribute('data-config-url') || '';
    var privacyUrl = root.getAttribute('data-privacy-url') || '';
    var imprintUrl = root.getAttribute('data-imprint-url') || '';

    var t = {};
    try {
        t = JSON.parse(root.getAttribute('data-translations') || '{}');
    } catch (error) {
        t = {};
    }

    var POSITIONS = {
        'bottom-center': 'bottom center',
        'bottom-left': 'bottom left',
        'bottom-right': 'bottom right',
        'top': 'top center',
        'middle': 'middle center',
    };

    var debug = false;
    // Warum der nächste Stand veröffentlicht wird: "init" (gespeicherte Entscheidung), "first" oder "change"
    var reason = 'init';
    var serviceCategories = {};
    var settings = {};

    function log() {
        if (debug && window.console && typeof console.log === 'function') {
            console.log.apply(console, arguments);
        }
    }

    function escapeHtml(value) {
        return String(value === null || value === undefined ? '' : value)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    // Nur http(s)- und relative Links zulassen
    function safeUrl(url) {
        var value = String(url || '').trim();

        return /^(https?:\/\/|\/)/i.test(value) ? value : '';
    }

    function legalFooter() {
        var footer = t.footer || {};
        var parts = [];
        if (safeUrl(privacyUrl)) {
            parts.push('<a href="' + escapeHtml(safeUrl(privacyUrl)) + '">' + escapeHtml(footer.privacy) + '</a>');
        }
        if (safeUrl(imprintUrl)) {
            parts.push('<a href="' + escapeHtml(safeUrl(imprintUrl)) + '">' + escapeHtml(footer.imprint) + '</a>');
        }

        return parts.join(' · ');
    }

    function serviceLabel(cookie) {
        var l = t.service || {};
        var legal = t.legalBasis || {};
        var location = t.location || {};
        var name = cookie.name || cookie.technicalName;

        var html = '<span class="wsc-cc-service__title">' + escapeHtml(name) + '</span>';

        var details = '';
        if (cookie.description) {
            details += '<p class="wsc-cc-service__description">' + escapeHtml(cookie.description) + '</p>';
        }

        var rows = [];
        if (cookie.provider) {
            rows.push([l.provider, escapeHtml(cookie.provider)]);
        }
        if (cookie.dataCollected) {
            rows.push([l.dataCollected, escapeHtml(cookie.dataCollected)]);
        }
        if (cookie.dataPurpose) {
            rows.push([l.dataPurpose, escapeHtml(cookie.dataPurpose)]);
        }
        if (cookie.legalBasis && legal[cookie.legalBasis]) {
            rows.push([l.legalBasis, escapeHtml(legal[cookie.legalBasis])]);
        }
        if (cookie.processingLocation && location[cookie.processingLocation]) {
            rows.push([l.processingLocation, escapeHtml(location[cookie.processingLocation])]);
        }
        if (safeUrl(cookie.privacyPolicyUrl)) {
            rows.push([l.privacyPolicy, '<a href="' + escapeHtml(safeUrl(cookie.privacyPolicyUrl)) + '" target="_blank" rel="noopener">' + escapeHtml(l.moreInfo) + '</a>']);
        }
        if (rows.length) {
            details += '<ul class="wsc-cc-service__details">' + rows.map(function (row) {
                return '<li><strong>' + escapeHtml(row[0]) + ':</strong> ' + row[1] + '</li>';
            }).join('') + '</ul>';
        }

        if (cookie.cookieItems && cookie.cookieItems.length) {
            details += '<div class="wsc-cc-service__cookies"><strong>' + escapeHtml(l.cookieTable) + ':</strong>'
                + '<table class="wsc-cc-table"><thead><tr><th>' + escapeHtml(l.tableName) + '</th><th>'
                + escapeHtml(l.tableLifetime) + '</th><th>' + escapeHtml(l.tableDescription) + '</th></tr></thead><tbody>'
                + cookie.cookieItems.map(function (item) {
                    return '<tr><td><code>' + escapeHtml(item.name || '-') + '</code></td><td>'
                        + escapeHtml(item.lifetime || '-') + '</td><td>' + escapeHtml(item.description || '-') + '</td></tr>';
                }).join('') + '</tbody></table></div>';
        }

        return details ? html + '<div class="wsc-cc-service">' + details + '</div>' : html;
    }

    function loadScript(url) {
        var src = safeUrl(url);
        if (!src) {
            return;
        }
        var scripts = document.getElementsByTagName('script');
        for (var i = 0; i < scripts.length; i++) {
            if (scripts[i].src === src || scripts[i].getAttribute('src') === src) {
                return;
            }
        }

        var script = document.createElement('script');
        script.src = src;
        script.async = true;
        document.head.appendChild(script);
    }

    function acceptedServices() {
        var services = {};
        Object.keys(serviceCategories).forEach(function (name) {
            services[name] = window.CookieConsent.acceptedService(name, serviceCategories[name]);
        });

        return services;
    }

    // Alles, was auf den Consent-Stand reagiert: Consent Mode, Shopware-Brücke, Folge-Scripts
    function applyConsent() {
        if (!window.CookieConsent.validConsent()) {
            return;
        }

        var accepted = window.CookieConsent.getUserPreferences().acceptedCategories || [];

        // Consent-Mode-Update steht VOR der Veröffentlichung, damit Folge-Scripts den Stand kennen
        if (settings.enableGoogleConsentMode && typeof window.wscApplyGoogleConsent === 'function') {
            window.wscApplyGoogleConsent(accepted);
        }

        if (window.wscConsent) {
            window.wscConsent.publish(accepted, reason, acceptedServices());
        }

        log('WSC Cookie Consent: consent applied', reason, accepted);
    }

    function addSettingsButton(position, icon) {
        if (document.querySelector('.wsc-cc-settings-button')) {
            return;
        }

        var button = document.createElement('button');
        button.type = 'button';
        button.className = 'wsc-cc-settings-button wsc-cc-settings-button--' + (position === 'bottom-right' ? 'bottom-right' : 'bottom-left');
        button.setAttribute('data-cc', 'show-preferencesModal');
        button.setAttribute('aria-label', (t.preferencesButton && t.preferencesButton.ariaLabel) || 'Cookie settings');
        button.textContent = icon;
        document.body.appendChild(button);
    }

    function start(data) {
        var config = data.config || {};
        settings = config;
        debug = !!config.debugMode;

        if (!t.consentModal || !t.preferencesModal) {
            console.error('WSC Cookie Consent: translations missing');
            return;
        }

        var lang = (document.documentElement.lang || 'en').split('-')[0];
        var cookiesByCategory = {};
        (data.cookies || []).forEach(function (cookie) {
            (cookiesByCategory[cookie.categoryTechnicalName] = cookiesByCategory[cookie.categoryTechnicalName] || []).push(cookie);
        });

        var sections = [];
        var categories = {};
        (data.categories || []).forEach(function (category) {
            // Titel-Fallback: ein leerer Abschnittstitel lässt das Präferenzen-Modal der Library abstürzen
            sections.push({
                title: category.name || category.technicalName,
                description: category.description,
                linkedCategory: category.technicalName,
            });

            var block = {enabled: !!category.enabled, readOnly: !!category.readOnly};
            var cookies = cookiesByCategory[category.technicalName] || [];

            if (cookies.length) {
                block.services = {};
                cookies.forEach(function (cookie) {
                    var service = {label: serviceLabel(cookie)};
                    serviceCategories[cookie.technicalName] = category.technicalName;

                    if (category.readOnly) {
                        service.readOnly = true;
                    } else {
                        if (config.autoBlockScripts && cookie.scriptUrl) {
                            service.onAccept = function () {
                                loadScript(cookie.scriptUrl);
                            };
                        }
                        if (cookie.cookieItems && cookie.cookieItems.length) {
                            service.cookies = cookie.cookieItems.map(function (item) {
                                return {name: item.name};
                            });
                        }
                    }

                    block.services[cookie.technicalName] = service;
                });
            }

            categories[category.technicalName] = block;
        });

        var buttons = {
            flipButtons: !!config.flipButtons,
            equalWeightButtons: config.equalWeightButtons !== false,
        };

        var translations = {};
        translations[lang] = {
            consentModal: {
                title: t.consentModal.title,
                description: t.consentModal.description + ' <button type="button" data-cc="show-preferencesModal" class="cc-link">'
                    + escapeHtml(t.consentModal.managePreferences) + '</button>',
                acceptAllBtn: t.consentModal.acceptAll,
                acceptNecessaryBtn: t.consentModal.acceptNecessary,
                showPreferencesBtn: t.consentModal.showPreferences,
                footer: legalFooter(),
            },
            preferencesModal: {
                title: t.preferencesModal.title,
                acceptAllBtn: t.preferencesModal.acceptAll,
                acceptNecessaryBtn: t.preferencesModal.acceptNecessary,
                savePreferencesBtn: t.preferencesModal.savePreferences,
                closeIconLabel: t.preferencesModal.close,
                sections: [{
                    title: t.preferencesModal.sectionWelcome.title,
                    description: t.preferencesModal.sectionWelcome.description,
                }].concat(sections).concat([{
                    title: t.preferencesModal.sectionMore.title,
                    description: t.preferencesModal.sectionMore.description,
                }]),
            },
        };

        window.CookieConsent.run({
            mode: 'opt-in',
            autoShow: true,
            manageScriptTags: !!config.autoBlockScripts,
            autoClearCookies: true,
            hideFromBots: true,
            disablePageInteraction: !!config.disablePageInteraction,
            revision: data.revision || 1,
            cookie: {
                name: 'cc_cookie',
                expiresAfterDays: config.cookieExpiresDays || 365,
                sameSite: 'Lax',
                secure: window.location.protocol === 'https:',
            },
            guiOptions: {
                consentModal: Object.assign({
                    layout: config.bannerLayout || 'box',
                    position: POSITIONS[config.bannerPosition] || POSITIONS['bottom-center'],
                }, buttons),
                preferencesModal: Object.assign({layout: 'box', position: 'right'}, buttons),
            },
            categories: categories,
            language: {default: lang, autoDetect: 'document', translations: translations},
            onFirstConsent: function () {
                reason = 'first';
            },
            onConsent: applyConsent,
            onChange: function () {
                reason = 'change';
                applyConsent();
            },
        }).then(function () {
            // Gespeicherte Entscheidung wiederkehrender Besucher (reason "init")
            applyConsent();
            document.dispatchEvent(new CustomEvent('wsc:consent-ready', {detail: {services: Object.keys(serviceCategories)}}));
        });

        if (config.showPreferencesButton) {
            addSettingsButton(config.preferencesButtonPosition, config.preferencesButtonIcon || '🍪');
        }

        log('WSC Cookie Consent: initialized');
    }

    function init() {
        if (typeof window.CookieConsent === 'undefined') {
            console.error('WSC Cookie Consent: Library not loaded');
            return;
        }
        if (!configUrl) {
            console.error('WSC Cookie Consent: config URL missing');
            return;
        }

        fetch(configUrl, {method: 'GET', headers: {Accept: 'application/json'}, credentials: 'same-origin'})
            .then(function (response) {
                return response.json();
            })
            .then(function (data) {
                if (!data.config || data.enabled === false) {
                    return;
                }
                start(data);
            })
            .catch(function (error) {
                console.error('WSC Cookie Consent: Failed to load config', error);
            });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
