<?php

declare(strict_types=1);

namespace WSC\WSCPluginSWCookieOrestBida\Core\Content\CookieConsent\SalesChannel;

use Shopware\Core\System\SalesChannel\SalesChannelContext;
use Symfony\Component\HttpFoundation\Request;

abstract class AbstractCookieConsentConfigRoute
{
    abstract public function getDecorated(): AbstractCookieConsentConfigRoute;

    abstract public function load(Request $request, SalesChannelContext $context): CookieConsentConfigResponse;
}
