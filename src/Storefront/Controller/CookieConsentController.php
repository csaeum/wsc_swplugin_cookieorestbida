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

namespace WSC\WSCPluginSWCookieOrestBida\Storefront\Controller;

use Shopware\Core\System\SalesChannel\SalesChannelContext;
use Shopware\Storefront\Controller\StorefrontController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use WSC\WSCPluginSWCookieOrestBida\Service\CookieConsentDataProvider;
use WSC\WSCPluginSWCookieOrestBida\Storefront\Theme\ThemeCssRenderer;

#[Route(defaults: ['_routeScope' => ['storefront']])]
class CookieConsentController extends StorefrontController
{
    public function __construct(
        private readonly CookieConsentDataProvider $dataProvider,
        private readonly ThemeCssRenderer $themeCssRenderer
    ) {
    }

    #[Route(
        path: '/cookie-consent/theme.css',
        name: 'frontend.cookie-consent.theme',
        methods: ['GET']
    )]
    public function getThemeCss(SalesChannelContext $context): Response
    {
        $response = new Response(
            $this->themeCssRenderer->render($context->getSalesChannelId()),
            Response::HTTP_OK,
            ['Content-Type' => 'text/css; charset=UTF-8']
        );
        // Kurzer Cache: Aenderungen der Konfiguration wirken nach spaetestens 5 Minuten
        $response->setPublic();
        $response->setMaxAge(300);

        return $response;
    }

    #[Route(
        path: '/cookie-consent/config',
        name: 'frontend.cookie-consent.config',
        methods: ['GET'],
        defaults: ['XmlHttpRequest' => true]
    )]
    public function getConfig(Request $request, SalesChannelContext $context): JsonResponse
    {
        if (!$this->dataProvider->isEnabled($context)) {
            return new JsonResponse([
                'enabled' => false,
                'config' => [],
                'categories' => [],
                'cookies' => [],
            ]);
        }

        $categories = $this->dataProvider->getCategories($context);
        $cookies = $this->dataProvider->getCookies($context);

        return new JsonResponse([
            'config' => $this->dataProvider->getConfig($context),
            'categories' => $categories,
            'cookies' => $cookies,
            'revision' => $this->dataProvider->getRevision($categories, $cookies),
        ]);
    }
}
