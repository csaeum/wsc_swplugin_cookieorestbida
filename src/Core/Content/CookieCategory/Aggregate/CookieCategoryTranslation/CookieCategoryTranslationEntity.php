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

namespace WSC\WSCPluginSWCookieOrestBida\Core\Content\CookieCategory\Aggregate\CookieCategoryTranslation;

use Shopware\Core\Framework\DataAbstractionLayer\TranslationEntity;
use WSC\WSCPluginSWCookieOrestBida\Core\Content\CookieCategory\CookieCategoryEntity;

class CookieCategoryTranslationEntity extends TranslationEntity
{
    protected string $wscConsentCategoryId;

    protected ?string $name = null;

    protected ?string $description = null;

    protected ?CookieCategoryEntity $wscConsentCategory = null;

    public function getWscConsentCategoryId(): string
    {
        return $this->wscConsentCategoryId;
    }

    public function setWscConsentCategoryId(string $wscConsentCategoryId): void
    {
        $this->wscConsentCategoryId = $wscConsentCategoryId;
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

    public function getWscConsentCategory(): ?CookieCategoryEntity
    {
        return $this->wscConsentCategory;
    }

    public function setWscConsentCategory(?CookieCategoryEntity $wscConsentCategory): void
    {
        $this->wscConsentCategory = $wscConsentCategory;
    }
}
