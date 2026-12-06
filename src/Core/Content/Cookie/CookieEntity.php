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

namespace WSC\WSCPluginSWCookieOrestBida\Core\Content\Cookie;

use Shopware\Core\Framework\DataAbstractionLayer\Entity;
use Shopware\Core\Framework\DataAbstractionLayer\EntityIdTrait;
use Shopware\Core\System\SalesChannel\SalesChannelCollection;
use WSC\WSCPluginSWCookieOrestBida\Core\Content\Cookie\Aggregate\CookieTranslation\CookieTranslationCollection;
use WSC\WSCPluginSWCookieOrestBida\Core\Content\CookieCategory\CookieCategoryEntity;
use WSC\WSCPluginSWCookieOrestBida\Core\Content\CookieItem\CookieItemCollection;

class CookieEntity extends Entity
{
    use EntityIdTrait;

    protected string $categoryId;

    protected string $technicalName;

    protected ?string $regexPattern = null;

    protected ?string $provider = null;

    protected ?string $duration = null;

    protected ?string $type = null;

    protected ?string $scriptUrl = null;

    protected bool $active = true;

    protected int $position = 0;

    protected ?SalesChannelCollection $salesChannels = null;

    protected ?string $name = null;

    protected ?string $description = null;

    protected ?string $privacyPolicyUrl = null;

    protected ?string $dataCollected = null;

    protected ?string $dataPurpose = null;

    protected ?string $legalBasis = null;

    protected ?string $processingLocation = null;

    protected ?CookieTranslationCollection $translations = null;

    protected ?CookieCategoryEntity $category = null;

    protected ?CookieItemCollection $cookieItems = null;

    public function getCategoryId(): string
    {
        return $this->categoryId;
    }

    public function setCategoryId(string $categoryId): void
    {
        $this->categoryId = $categoryId;
    }

    public function getTechnicalName(): string
    {
        return $this->technicalName;
    }

    public function setTechnicalName(string $technicalName): void
    {
        $this->technicalName = $technicalName;
    }

    public function getRegexPattern(): ?string
    {
        return $this->regexPattern;
    }

    public function setRegexPattern(?string $regexPattern): void
    {
        $this->regexPattern = $regexPattern;
    }

    public function getProvider(): ?string
    {
        return $this->provider;
    }

    public function setProvider(?string $provider): void
    {
        $this->provider = $provider;
    }

    public function getDuration(): ?string
    {
        return $this->duration;
    }

    public function setDuration(?string $duration): void
    {
        $this->duration = $duration;
    }

    public function getType(): ?string
    {
        return $this->type;
    }

    public function setType(?string $type): void
    {
        $this->type = $type;
    }

    public function getScriptUrl(): ?string
    {
        return $this->scriptUrl;
    }

    public function setScriptUrl(?string $scriptUrl): void
    {
        $this->scriptUrl = $scriptUrl;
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

    public function getPrivacyPolicyUrl(): ?string
    {
        return $this->privacyPolicyUrl;
    }

    public function setPrivacyPolicyUrl(?string $privacyPolicyUrl): void
    {
        $this->privacyPolicyUrl = $privacyPolicyUrl;
    }

    public function getTranslations(): ?CookieTranslationCollection
    {
        return $this->translations;
    }

    public function setTranslations(CookieTranslationCollection $translations): void
    {
        $this->translations = $translations;
    }

    public function getCategory(): ?CookieCategoryEntity
    {
        return $this->category;
    }

    public function setCategory(?CookieCategoryEntity $category): void
    {
        $this->category = $category;
    }

    public function getDataCollected(): ?string
    {
        return $this->dataCollected;
    }

    public function setDataCollected(?string $dataCollected): void
    {
        $this->dataCollected = $dataCollected;
    }

    public function getDataPurpose(): ?string
    {
        return $this->dataPurpose;
    }

    public function setDataPurpose(?string $dataPurpose): void
    {
        $this->dataPurpose = $dataPurpose;
    }

    public function getLegalBasis(): ?string
    {
        return $this->legalBasis;
    }

    public function setLegalBasis(?string $legalBasis): void
    {
        $this->legalBasis = $legalBasis;
    }

    public function getProcessingLocation(): ?string
    {
        return $this->processingLocation;
    }

    public function setProcessingLocation(?string $processingLocation): void
    {
        $this->processingLocation = $processingLocation;
    }

    public function getCookieItems(): ?CookieItemCollection
    {
        return $this->cookieItems;
    }

    public function setCookieItems(?CookieItemCollection $cookieItems): void
    {
        $this->cookieItems = $cookieItems;
    }

    public function getSalesChannels(): ?SalesChannelCollection
    {
        return $this->salesChannels;
    }

    public function setSalesChannels(?SalesChannelCollection $salesChannels): void
    {
        $this->salesChannels = $salesChannels;
    }
}
