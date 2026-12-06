<?php

declare(strict_types=1);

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
