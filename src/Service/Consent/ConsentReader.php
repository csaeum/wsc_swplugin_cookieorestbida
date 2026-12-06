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

namespace WSC\WSCPluginSWCookieOrestBida\Service\Consent;

use Shopware\Core\System\SalesChannel\SalesChannelContext;
use Symfony\Component\HttpFoundation\Request;
use WSC\WSCPluginSWCookieOrestBida\Service\CookieConsentDataProvider;

/**
 * Liest den Einwilligungsstand aus dem Banner-Cookie `cc_cookie` (Format der Orestbida-Library 3.x).
 *
 * Fehlt das Cookie oder ist es defekt, ist das Ergebnis immer "keine Einwilligung".
 * Siehe docs/php-api.md.
 */
class ConsentReader
{
    public const COOKIE_NAME = 'cc_cookie';

    public function __construct(private readonly CookieConsentDataProvider $dataProvider)
    {
    }

    /**
     * Stand wie im Banner: Dienste und Kategorien, die der Banner dieses Verkaufskanals zeigt,
     * sind immer enthalten (nicht erlaubt = false). Eine Entscheidung zu einer aelteren Revision
     * des Banners gilt nicht mehr, der Besucher wird dann erneut gefragt.
     */
    public function read(Request $request, SalesChannelContext $context): ConsentState
    {
        $state = $this->parse($request);

        $categories = $this->dataProvider->getCategories($context);
        $cookies = $this->dataProvider->getCookies($context);

        if ($state->isDecided()
            && $state->getRevision() !== $this->dataProvider->getRevision($categories, $cookies)) {
            return $this->withBanner(ConsentState::none(), $categories, $cookies);
        }

        return $this->withBanner($state, $categories, $cookies);
    }

    /**
     * Nur das Cookie auswerten, ohne den Banner des Verkaufskanals zu kennen (keine Revisionspruefung).
     */
    public function parse(Request $request): ConsentState
    {
        $raw = $request->cookies->get(self::COOKIE_NAME);
        if (!is_string($raw) || $raw === '') {
            return ConsentState::none();
        }

        $data = json_decode($raw, true);
        if (!is_array($data) && str_contains($raw, '%')) {
            $data = json_decode(rawurldecode($raw), true);
        }
        if (!is_array($data)) {
            return ConsentState::none();
        }

        $accepted = $data['categories'] ?? null;
        $acceptedServices = $data['services'] ?? [];
        $consentId = $data['consentId'] ?? null;
        // Ohne Kennung hat der Besucher nie entschieden: die Library legt sie bei der ersten Entscheidung an
        if (!is_array($accepted) || !is_array($acceptedServices) || !is_string($consentId) || $consentId === '') {
            return ConsentState::none();
        }

        $categories = array_fill_keys(ConsentState::CATEGORIES, false);
        foreach ($accepted as $category) {
            if (is_string($category) && $category !== '') {
                $categories[$category] = true;
            }
        }

        // Ein Dienst zaehlt nur, wenn seine Kategorie akzeptiert ist (Schutz vor manipuliertem Cookie)
        $services = [];
        foreach ($acceptedServices as $category => $names) {
            if (!is_string($category) || ($categories[$category] ?? false) !== true || !is_array($names)) {
                continue;
            }
            foreach ($names as $name) {
                if (is_string($name) && $name !== '') {
                    $services[$name] = true;
                }
            }
        }

        $timestamp = $data['consentTimestamp'] ?? null;
        $revision = $data['revision'] ?? null;

        return new ConsentState(
            true,
            $categories,
            $services,
            $consentId,
            is_string($timestamp) ? $timestamp : null,
            is_int($revision) ? $revision : null
        );
    }

    /**
     * @param array<int, array<string, mixed>> $categories
     * @param array<int, array<string, mixed>> $cookies
     */
    private function withBanner(ConsentState $state, array $categories, array $cookies): ConsentState
    {
        $categoryMap = $state->getCategories();
        foreach ($categories as $category) {
            $name = $category['technicalName'] ?? null;
            if (is_string($name) && !isset($categoryMap[$name])) {
                $categoryMap[$name] = false;
            }
        }

        $serviceMap = $state->getServices();
        foreach ($cookies as $cookie) {
            $name = $cookie['technicalName'] ?? null;
            if (is_string($name) && !isset($serviceMap[$name])) {
                $serviceMap[$name] = false;
            }
        }

        return new ConsentState(
            $state->isDecided(),
            $categoryMap,
            $serviceMap,
            $state->getConsentId(),
            $state->getConsentTimestamp(),
            $state->getRevision()
        );
    }
}
