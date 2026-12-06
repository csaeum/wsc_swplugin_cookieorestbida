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

namespace WSC\WSCPluginSWCookieOrestBida\Core\Content\CookieConsent\SalesChannel;

use Shopware\Core\Framework\Plugin\Exception\DecorationPatternException;
use Shopware\Core\Framework\Struct\ArrayStruct;
use Shopware\Core\System\SalesChannel\SalesChannelContext;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use WSC\WSCPluginSWCookieOrestBida\Service\CookieConsentDataProvider;

#[Route(defaults: ['_routeScope' => ['store-api']])]
class CookieConsentConfigRoute extends AbstractCookieConsentConfigRoute
{
    public function __construct(private readonly CookieConsentDataProvider $dataProvider)
    {
    }

    public function getDecorated(): AbstractCookieConsentConfigRoute
    {
        throw new DecorationPatternException(self::class);
    }

    #[Route(
        path: '/store-api/cookie-consent/config',
        name: 'store-api.cookie-consent.config',
        methods: ['GET', 'POST']
    )]
    public function load(Request $request, SalesChannelContext $context): CookieConsentConfigResponse
    {
        $categories = $this->dataProvider->getCategories($context);
        $cookies = $this->dataProvider->getCookies($context);

        return new CookieConsentConfigResponse(
            new ArrayStruct([
                'config' => $this->dataProvider->getConfig($context),
                'categories' => $categories,
                'cookies' => $cookies,
                'revision' => $this->dataProvider->getRevision($categories, $cookies),
            ])
        );
    }
}
