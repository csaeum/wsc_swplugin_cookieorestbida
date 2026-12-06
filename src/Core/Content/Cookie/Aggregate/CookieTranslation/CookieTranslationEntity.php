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

namespace WSC\WSCPluginSWCookieOrestBida\Core\Content\Cookie\Aggregate\CookieTranslation;

use Shopware\Core\Framework\DataAbstractionLayer\TranslationEntity;
use WSC\WSCPluginSWCookieOrestBida\Core\Content\Cookie\CookieEntity;

class CookieTranslationEntity extends TranslationEntity
{
    protected string $wscConsentCookieId;

    protected ?string $name = null;

    protected ?string $description = null;

    protected ?string $privacyPolicyUrl = null;

    protected ?string $dataCollected = null;

    protected ?string $dataPurpose = null;

    protected ?CookieEntity $wscConsentCookie = null;

    public function getWscConsentCookieId(): string
    {
        return $this->wscConsentCookieId;
    }

    public function setWscConsentCookieId(string $wscConsentCookieId): void
    {
        $this->wscConsentCookieId = $wscConsentCookieId;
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

    public function getWscConsentCookie(): ?CookieEntity
    {
        return $this->wscConsentCookie;
    }

    public function setWscConsentCookie(?CookieEntity $wscConsentCookie): void
    {
        $this->wscConsentCookie = $wscConsentCookie;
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
}
