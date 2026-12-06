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

namespace WSC\WSCPluginSWCookieOrestBida\Storefront\Theme;

use Shopware\Core\System\SystemConfig\SystemConfigService;

/**
 * Baut das Theme-Stylesheet des Banners aus der Plugin-Konfiguration eines Verkaufskanals.
 *
 * Das Ergebnis wird als eigene CSS-Datei ausgeliefert, damit die Storefront ohne Inline-Styles
 * (strenge CSP ohne 'unsafe-inline') auskommt. Farben werden validiert, damit ein Konfigurationswert
 * nie beliebiges CSS einschleusen kann.
 */
class ThemeCssRenderer
{
    private const CONFIG_PREFIX = 'WSCPluginSWCookieOrestBida.config.';

    private const PRESETS = [
        'dark-turquoise' => [
            '--cc-bg' => '#161a1c',
            '--cc-primary-color' => '#eff4f6',
            '--cc-secondary-color' => '#b1bdc3',
            '--cc-btn-primary-bg' => '#60fed2',
            '--cc-btn-primary-color' => '#000',
            '--cc-btn-primary-hover-bg' => '#4dd4ae',
            '--cc-btn-primary-hover-color' => '#000',
            '--cc-btn-secondary-bg' => '#242c31',
            '--cc-btn-secondary-color' => '#eff4f6',
            '--cc-btn-secondary-hover-bg' => '#d4dae0',
            '--cc-btn-secondary-hover-color' => '#000',
            '--cc-toggle-on-bg' => '#60fed2',
            '--cc-toggle-on-knob-bg' => '#161a1c',
        ],
        'light-funky' => [
            '--cc-bg' => '#f9faff',
            '--cc-primary-color' => '#112954',
            '--cc-secondary-color' => '#112954',
            '--cc-btn-primary-bg' => '#3859d0',
            '--cc-btn-primary-color' => '#f9faff',
            '--cc-btn-primary-hover-bg' => '#213657',
            '--cc-btn-primary-hover-color' => '#fff',
            '--cc-btn-secondary-bg' => '#dfe7f9',
            '--cc-btn-secondary-color' => '#112954',
            '--cc-btn-secondary-hover-bg' => '#c6d1ea',
            '--cc-btn-secondary-hover-color' => '#000',
            '--cc-toggle-on-bg' => '#3859d0',
            '--cc-toggle-on-knob-bg' => '#f9faff',
        ],
        'elegant-black' => [
            '--cc-bg' => '#000',
            '--cc-primary-color' => '#eff4f6',
            '--cc-secondary-color' => '#b1bdc3',
            '--cc-btn-primary-bg' => '#fff',
            '--cc-btn-primary-color' => '#000',
            '--cc-btn-primary-hover-bg' => '#ccd4d8',
            '--cc-btn-primary-hover-color' => '#000',
            '--cc-btn-secondary-bg' => 'rgba(255, 255, 255, 0.039)',
            '--cc-btn-secondary-color' => '#eff4f6',
            '--cc-btn-secondary-hover-bg' => '#252729',
            '--cc-btn-secondary-hover-color' => '#fff',
            '--cc-toggle-on-bg' => '#fff',
            '--cc-toggle-on-knob-bg' => '#000',
        ],
    ];

    public function __construct(private readonly SystemConfigService $systemConfigService)
    {
    }

    public function render(?string $salesChannelId): string
    {
        $radius = max(0, min(50, (int) ($this->get('borderRadius', $salesChannelId) ?? 8)));
        $theme = (string) ($this->get('theme', $salesChannelId) ?? 'light');

        $variables = [
            '--cc-modal-border-radius' => $radius . 'px',
            '--cc-btn-border-radius' => $radius . 'px',
        ];

        if (isset(self::PRESETS[$theme])) {
            $variables += self::PRESETS[$theme];
        } elseif ('custom' === $theme) {
            $variables += $this->customVariables($salesChannelId);
        }

        $lines = [];
        foreach ($variables as $name => $value) {
            $lines[] = sprintf('    %s: %s;', $name, $value);
        }

        return ":root {\n" . implode("\n", $lines) . "\n}\n";
    }

    /**
     * @return array<string, string>
     */
    private function customVariables(?string $salesChannelId): array
    {
        $bg = $this->color('customBackgroundColor', '#ffffff', $salesChannelId);
        $text = $this->color('customTextColor', '#333333', $salesChannelId);
        $primaryBg = $this->color('customPrimaryButtonBgColor', '#0d6efd', $salesChannelId);
        $primaryText = $this->color('customPrimaryButtonTextColor', '#ffffff', $salesChannelId);
        $secondaryBg = $this->color('customSecondaryButtonBgColor', '#eeeeee', $salesChannelId);
        $secondaryText = $this->color('customSecondaryButtonTextColor', '#333333', $salesChannelId);

        return [
            '--cc-bg' => $bg,
            '--cc-primary-color' => $text,
            '--cc-secondary-color' => $text,
            '--cc-btn-primary-bg' => $primaryBg,
            '--cc-btn-primary-color' => $primaryText,
            '--cc-btn-primary-hover-bg' => $primaryBg,
            '--cc-btn-secondary-bg' => $secondaryBg,
            '--cc-btn-secondary-color' => $secondaryText,
            '--cc-btn-secondary-hover-bg' => $secondaryBg,
            '--cc-toggle-on-bg' => $primaryBg,
            '--cc-toggle-on-knob-bg' => $primaryText,
        ];
    }

    private function color(string $key, string $default, ?string $salesChannelId): string
    {
        $value = $this->get($key, $salesChannelId);

        if (!\is_string($value)) {
            return $default;
        }

        $value = trim($value);

        // Hex (#rgb, #rrggbb, #rrggbbaa) oder rgb()/rgba() mit Zahlen, nichts anderes
        $hex = 1 === preg_match('/^#[0-9a-fA-F]{3,8}$/', $value);
        $rgb = 1 === preg_match('/^rgba?\(\s*\d{1,3}\s*,\s*\d{1,3}\s*,\s*\d{1,3}\s*(,\s*(0|1|0?\.\d+)\s*)?\)$/', $value);

        return ($hex || $rgb) ? $value : $default;
    }

    private function get(string $key, ?string $salesChannelId): mixed
    {
        return $this->systemConfigService->get(self::CONFIG_PREFIX . $key, $salesChannelId);
    }
}
