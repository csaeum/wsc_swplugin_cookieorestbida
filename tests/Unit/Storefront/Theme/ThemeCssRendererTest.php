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

namespace WSC\WSCPluginSWCookieOrestBida\Tests\Unit\Storefront\Theme;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Shopware\Core\System\SystemConfig\SystemConfigService;
use WSC\WSCPluginSWCookieOrestBida\Storefront\Theme\ThemeCssRenderer;

class ThemeCssRendererTest extends TestCase
{
    /**
     * @param array<string, mixed> $config
     */
    private function render(array $config): string
    {
        $service = $this->createMock(SystemConfigService::class);
        $service->method('get')->willReturnCallback(
            static fn (string $key): mixed => $config[str_replace('WSCPluginSWCookieOrestBida.config.', '', $key)] ?? null
        );

        return (new ThemeCssRenderer($service))->render('sc-1');
    }

    public function testLightThemeOnlySetsRadius(): void
    {
        $css = $this->render([]);

        self::assertStringContainsString('--cc-modal-border-radius: 8px;', $css);
        self::assertStringContainsString('--cc-btn-border-radius: 8px;', $css);
        self::assertStringNotContainsString('--cc-bg', $css);
    }

    public function testPresetSetsColors(): void
    {
        $css = $this->render(['theme' => 'dark-turquoise', 'borderRadius' => 12]);

        self::assertStringContainsString('--cc-bg: #161a1c;', $css);
        self::assertStringContainsString('--cc-modal-border-radius: 12px;', $css);
    }

    public function testRadiusIsClamped(): void
    {
        self::assertStringContainsString('--cc-modal-border-radius: 50px;', $this->render(['borderRadius' => 9999]));
        self::assertStringContainsString('--cc-modal-border-radius: 0px;', $this->render(['borderRadius' => -5]));
    }

    public function testCustomThemeUsesConfiguredColors(): void
    {
        $css = $this->render(['theme' => 'custom', 'customBackgroundColor' => '#123456', 'customTextColor' => 'rgb(1, 2, 3)']);

        self::assertStringContainsString('--cc-bg: #123456;', $css);
        self::assertStringContainsString('--cc-primary-color: rgb(1, 2, 3);', $css);
    }

    #[DataProvider('maliciousColors')]
    public function testInvalidColorFallsBackToDefault(string $value): void
    {
        $css = $this->render(['theme' => 'custom', 'customBackgroundColor' => $value]);

        self::assertStringContainsString('--cc-bg: #ffffff;', $css);
        self::assertStringNotContainsString('url(', $css);
        self::assertStringNotContainsString('}', substr($css, 0, -2));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function maliciousColors(): iterable
    {
        yield 'css injection' => ['red; } body { display:none'];
        yield 'url' => ['url(https://evil.example/x)'];
        yield 'expression' => ['expression(alert(1))'];
        yield 'named color' => ['red'];
        yield 'empty' => [''];
    }
}
