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

namespace WSC\WSCPluginSWCookieOrestBida\Tests\Unit\Service;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Shopware\Core\System\SalesChannel\SalesChannelContext;
use Symfony\Component\HttpFoundation\Request;
use WSC\WSCPluginSWCookieOrestBida\Service\Consent\ConsentReader;
use WSC\WSCPluginSWCookieOrestBida\Service\CookieConsentDataProvider;

class ConsentReaderTest extends TestCase
{
    private const REVISION = 4711;

    /**
     * @param array<string, mixed>|string|null $cookie
     */
    private function request(array|string|null $cookie): Request
    {
        $request = new Request();
        if ($cookie !== null) {
            $request->cookies->set('cc_cookie', is_array($cookie) ? json_encode($cookie) : $cookie);
        }

        return $request;
    }

    /**
     * @return array<string, mixed>
     */
    private function validCookie(): array
    {
        return [
            'categories' => ['necessary', 'analytics'],
            'revision' => self::REVISION,
            'consentId' => 'abc-123',
            'consentTimestamp' => '2026-11-30T10:00:00.000Z',
            'services' => [
                'necessary' => ['cookieconsent'],
                'analytics' => ['googleanalytics4'],
            ],
        ];
    }

    private function reader(int $revision = self::REVISION): ConsentReader
    {
        $provider = $this->createMock(CookieConsentDataProvider::class);
        $provider->method('getCategories')->willReturn([
            ['technicalName' => 'necessary'],
            ['technicalName' => 'analytics'],
            ['technicalName' => 'marketing'],
        ]);
        $provider->method('getCookies')->willReturn([
            ['technicalName' => 'cookieconsent'],
            ['technicalName' => 'googleanalytics4'],
            ['technicalName' => 'walkeros'],
        ]);
        $provider->method('getRevision')->willReturn($revision);

        return new ConsentReader($provider);
    }

    public function testValidCookie(): void
    {
        $state = $this->reader()->read($this->request($this->validCookie()), $this->createMock(SalesChannelContext::class));

        self::assertTrue($state->isDecided());
        self::assertTrue($state->isCategoryAllowed('analytics'));
        self::assertFalse($state->isCategoryAllowed('marketing'));
        self::assertTrue($state->isServiceAllowed('googleanalytics4'));
        self::assertFalse($state->isServiceAllowed('walkeros'));
        self::assertSame('abc-123', $state->getConsentId());
        // Alle Dienste des Banners sind enthalten, auch die nicht erlaubten
        self::assertSame(false, $state->getServices()['walkeros']);
    }

    public function testMissingCookieMeansNoConsent(): void
    {
        $state = $this->reader()->read($this->request(null), $this->createMock(SalesChannelContext::class));

        self::assertFalse($state->isDecided());
        self::assertFalse($state->isCategoryAllowed('necessary'));
        self::assertFalse($state->isCategoryAllowed('analytics'));
        self::assertFalse($state->isServiceAllowed('googleanalytics4'));
        self::assertSame(false, $state->getServices()['walkeros']);
    }

    #[DataProvider('brokenCookies')]
    public function testBrokenCookieMeansNoConsent(string $raw): void
    {
        $state = $this->reader()->parse($this->request($raw));

        self::assertFalse($state->isDecided());
        self::assertFalse($state->isCategoryAllowed('analytics'));
    }

    /**
     * @return array<string, array{string}>
     */
    public static function brokenCookies(): array
    {
        return [
            'kein JSON' => ['{kaputt'],
            'kein Objekt' => ['"analytics"'],
            'leer' => ['{}'],
            'categories kein Array' => ['{"categories":"analytics","consentId":"x"}'],
            'ohne consentId' => ['{"categories":["analytics"]}'],
            'services kein Array' => ['{"categories":["analytics"],"consentId":"x","services":"walkeros"}'],
        ];
    }

    public function testUrlEncodedCookieIsAccepted(): void
    {
        $raw = rawurlencode((string) json_encode($this->validCookie()));

        $state = $this->reader()->parse($this->request($raw));

        self::assertTrue($state->isCategoryAllowed('analytics'));
    }

    public function testServiceOfRejectedCategoryDoesNotCount(): void
    {
        $cookie = $this->validCookie();
        $cookie['services']['marketing'] = ['metapixel'];

        $state = $this->reader()->parse($this->request($cookie));

        self::assertFalse($state->isCategoryAllowed('marketing'));
        self::assertFalse($state->isServiceAllowed('metapixel'));
    }

    public function testOutdatedRevisionMeansNoConsent(): void
    {
        $state = $this->reader(self::REVISION + 1)->read($this->request($this->validCookie()), $this->createMock(SalesChannelContext::class));

        self::assertFalse($state->isDecided());
        self::assertFalse($state->isCategoryAllowed('analytics'));
        self::assertFalse($state->isServiceAllowed('googleanalytics4'));
    }

    public function testToArrayHasSameShapeAsJsApi(): void
    {
        $array = $this->reader()->parse($this->request($this->validCookie()))->toArray();

        self::assertSame(1, $array['version']);
        self::assertSame(['necessary', 'comfort', 'analytics', 'marketing', 'socialmedia'], array_keys($array['categories']));
        self::assertTrue($array['services']['googleanalytics4']);
    }
}
