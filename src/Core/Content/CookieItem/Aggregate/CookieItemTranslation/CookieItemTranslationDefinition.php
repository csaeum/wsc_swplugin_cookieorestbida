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

use Shopware\Core\Framework\DataAbstractionLayer\EntityTranslationDefinition;
use Shopware\Core\Framework\DataAbstractionLayer\Field\Flag\ApiAware;
use Shopware\Core\Framework\DataAbstractionLayer\Field\LongTextField;
use Shopware\Core\Framework\DataAbstractionLayer\FieldCollection;
use WSC\WSCPluginSWCookieOrestBida\Core\Content\CookieItem\CookieItemDefinition;

class CookieItemTranslationDefinition extends EntityTranslationDefinition
{
    public const ENTITY_NAME = 'wsc_consent_cookie_item_translation';

    public function getEntityName(): string
    {
        return self::ENTITY_NAME;
    }

    public function getEntityClass(): string
    {
        return CookieItemTranslationEntity::class;
    }

    public function getCollectionClass(): string
    {
        return CookieItemTranslationCollection::class;
    }

    public function getParentDefinitionClass(): string
    {
        return CookieItemDefinition::class;
    }

    protected function defineFields(): FieldCollection
    {
        return new FieldCollection([
            (new LongTextField('description', 'description'))->addFlags(new ApiAware()),
        ]);
    }
}
