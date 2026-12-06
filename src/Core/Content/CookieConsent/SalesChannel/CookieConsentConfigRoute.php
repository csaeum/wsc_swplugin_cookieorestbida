<?php

declare(strict_types=1);

namespace WSC\WSCPluginSWCookieOrestBida\Core\Content\CookieConsent\SalesChannel;

use Shopware\Core\Framework\Struct\ArrayStruct;
use Shopware\Core\System\SalesChannel\SalesChannelContext;
use WSC\WSCPluginSWCookieOrestBida\Service\CookieConsentDataProvider;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Shopware\Core\Framework\Plugin\Exception\DecorationPatternException;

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
