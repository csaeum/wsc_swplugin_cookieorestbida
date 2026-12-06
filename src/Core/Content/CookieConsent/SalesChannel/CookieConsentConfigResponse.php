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

use Shopware\Core\Framework\Struct\ArrayStruct;
use Shopware\Core\System\SalesChannel\StoreApiResponse;

/**
 * @extends StoreApiResponse<ArrayStruct>
 */
class CookieConsentConfigResponse extends StoreApiResponse
{
    public function __construct(ArrayStruct $object)
    {
        parent::__construct($object);
    }

    /**
     * @return array<string, mixed>
     */
    public function getConfig(): array
    {
        return $this->object->get('config') ?? [];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getCategories(): array
    {
        return $this->object->get('categories') ?? [];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getCookies(): array
    {
        return $this->object->get('cookies') ?? [];
    }
}
