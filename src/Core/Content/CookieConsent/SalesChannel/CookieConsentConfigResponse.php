<?php

declare(strict_types=1);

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
