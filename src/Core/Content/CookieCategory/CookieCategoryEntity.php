<?php

declare(strict_types=1);

namespace WSC\WSCPluginSWCookieOrestBida\Core\Content\CookieCategory;

use Shopware\Core\Framework\DataAbstractionLayer\Entity;
use Shopware\Core\Framework\DataAbstractionLayer\EntityIdTrait;
use WSC\WSCPluginSWCookieOrestBida\Core\Content\Cookie\CookieCollection;
use WSC\WSCPluginSWCookieOrestBida\Core\Content\CookieCategory\Aggregate\CookieCategoryTranslation\CookieCategoryTranslationCollection;

class CookieCategoryEntity extends Entity
{
    use EntityIdTrait;

    protected string $technicalName;

    protected bool $enabled = false;

    protected bool $readOnly = false;

    protected int $position = 0;

    protected bool $active = true;

    protected ?string $name = null;

    protected ?string $description = null;

    protected ?CookieCategoryTranslationCollection $translations = null;

    protected ?CookieCollection $cookies = null;

    public function getTechnicalName(): string
    {
        return $this->technicalName;
    }

    public function setTechnicalName(string $technicalName): void
    {
        $this->technicalName = $technicalName;
    }

    public function isEnabled(): bool
    {
        return $this->enabled;
    }

    public function setEnabled(bool $enabled): void
    {
        $this->enabled = $enabled;
    }

    public function isReadOnly(): bool
    {
        return $this->readOnly;
    }

    public function setReadOnly(bool $readOnly): void
    {
        $this->readOnly = $readOnly;
    }

    public function getPosition(): int
    {
        return $this->position;
    }

    public function setPosition(int $position): void
    {
        $this->position = $position;
    }

    public function isActive(): bool
    {
        return $this->active;
    }

    public function setActive(bool $active): void
    {
        $this->active = $active;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(?string $name): void
    {
        $this->name = $name;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): void
    {
        $this->description = $description;
    }

    public function getTranslations(): ?CookieCategoryTranslationCollection
    {
        return $this->translations;
    }

    public function setTranslations(CookieCategoryTranslationCollection $translations): void
    {
        $this->translations = $translations;
    }

    public function getCookies(): ?CookieCollection
    {
        return $this->cookies;
    }

    public function setCookies(CookieCollection $cookies): void
    {
        $this->cookies = $cookies;
    }
}
