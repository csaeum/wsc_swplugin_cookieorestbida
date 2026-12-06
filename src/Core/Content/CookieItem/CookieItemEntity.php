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

namespace WSC\WSCPluginSWCookieOrestBida\Core\Content\CookieItem;

use Shopware\Core\Framework\DataAbstractionLayer\Entity;
use Shopware\Core\Framework\DataAbstractionLayer\EntityIdTrait;
use WSC\WSCPluginSWCookieOrestBida\Core\Content\Cookie\CookieEntity;
use WSC\WSCPluginSWCookieOrestBida\Core\Content\CookieItem\Aggregate\CookieItemTranslation\CookieItemTranslationCollection;

class CookieItemEntity extends Entity
{
    use EntityIdTrait;

    protected string $cookieId;

    protected string $name;

    protected ?string $lifetime = null;

    protected bool $active = true;

    protected int $position = 0;

    protected ?string $description = null;

    protected ?CookieItemTranslationCollection $translations = null;

    protected ?CookieEntity $cookie = null;

    public function getCookieId(): string
    {
        return $this->cookieId;
    }

    public function setCookieId(string $cookieId): void
    {
        $this->cookieId = $cookieId;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function setName(string $name): void
    {
        $this->name = $name;
    }

    public function getLifetime(): ?string
    {
        return $this->lifetime;
    }

    public function setLifetime(?string $lifetime): void
    {
        $this->lifetime = $lifetime;
    }

    public function isActive(): bool
    {
        return $this->active;
    }

    public function setActive(bool $active): void
    {
        $this->active = $active;
    }

    public function getPosition(): int
    {
        return $this->position;
    }

    public function setPosition(int $position): void
    {
        $this->position = $position;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): void
    {
        $this->description = $description;
    }

    public function getTranslations(): ?CookieItemTranslationCollection
    {
        return $this->translations;
    }

    public function setTranslations(CookieItemTranslationCollection $translations): void
    {
        $this->translations = $translations;
    }

    public function getCookie(): ?CookieEntity
    {
        return $this->cookie;
    }

    public function setCookie(?CookieEntity $cookie): void
    {
        $this->cookie = $cookie;
    }
}
