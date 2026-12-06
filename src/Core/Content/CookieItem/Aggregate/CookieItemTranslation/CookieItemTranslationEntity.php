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

namespace WSC\WSCPluginSWCookieOrestBida\Core\Content\CookieItem\Aggregate\CookieItemTranslation;

use Shopware\Core\Framework\DataAbstractionLayer\TranslationEntity;
use WSC\WSCPluginSWCookieOrestBida\Core\Content\CookieItem\CookieItemEntity;

class CookieItemTranslationEntity extends TranslationEntity
{
    protected string $wscConsentCookieItemId;

    protected ?string $description = null;

    protected ?CookieItemEntity $wscConsentCookieItem = null;

    public function getWscConsentCookieItemId(): string
    {
        return $this->wscConsentCookieItemId;
    }

    public function setWscConsentCookieItemId(string $wscConsentCookieItemId): void
    {
        $this->wscConsentCookieItemId = $wscConsentCookieItemId;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): void
    {
        $this->description = $description;
    }

    public function getWscConsentCookieItem(): ?CookieItemEntity
    {
        return $this->wscConsentCookieItem;
    }

    public function setWscConsentCookieItem(?CookieItemEntity $wscConsentCookieItem): void
    {
        $this->wscConsentCookieItem = $wscConsentCookieItem;
    }
}
