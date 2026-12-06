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

use Shopware\Core\Framework\DataAbstractionLayer\EntityDefinition;
use Shopware\Core\Framework\DataAbstractionLayer\Field\BoolField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\FkField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\Flag\ApiAware;
use Shopware\Core\Framework\DataAbstractionLayer\Field\Flag\CascadeDelete;
use Shopware\Core\Framework\DataAbstractionLayer\Field\Flag\PrimaryKey;
use Shopware\Core\Framework\DataAbstractionLayer\Field\Flag\Required;
use Shopware\Core\Framework\DataAbstractionLayer\Field\IdField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\IntField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\ManyToManyAssociationField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\ManyToOneAssociationField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\OneToManyAssociationField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\StringField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\TranslatedField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\TranslationsAssociationField;
use Shopware\Core\Framework\DataAbstractionLayer\FieldCollection;
use Shopware\Core\System\SalesChannel\SalesChannelDefinition;
use WSC\WSCPluginSWCookieOrestBida\Core\Content\Cookie\Aggregate\CookieSalesChannel\CookieSalesChannelDefinition;
use WSC\WSCPluginSWCookieOrestBida\Core\Content\Cookie\Aggregate\CookieTranslation\CookieTranslationDefinition;
use WSC\WSCPluginSWCookieOrestBida\Core\Content\CookieCategory\CookieCategoryDefinition;
use WSC\WSCPluginSWCookieOrestBida\Core\Content\CookieItem\CookieItemDefinition;

class CookieDefinition extends EntityDefinition
{
    public const ENTITY_NAME = 'wsc_consent_cookie';

    public function getEntityName(): string
    {
        return self::ENTITY_NAME;
    }

    public function getEntityClass(): string
    {
        return CookieEntity::class;
    }

    public function getCollectionClass(): string
    {
        return CookieCollection::class;
    }

    protected function defineFields(): FieldCollection
    {
        return new FieldCollection([
            (new IdField('id', 'id'))->addFlags(new Required(), new PrimaryKey(), new ApiAware()),
            (new FkField('category_id', 'categoryId', CookieCategoryDefinition::class))->addFlags(new Required(), new ApiAware()),
            (new StringField('technical_name', 'technicalName'))->addFlags(new Required(), new ApiAware()),
            (new StringField('regex_pattern', 'regexPattern', 500))->addFlags(new ApiAware()),
            (new StringField('provider', 'provider'))->addFlags(new ApiAware()),
            (new StringField('duration', 'duration'))->addFlags(new ApiAware()),
            (new StringField('type', 'type', 50))->addFlags(new ApiAware()),
            (new StringField('script_url', 'scriptUrl', 500))->addFlags(new ApiAware()),
            (new BoolField('active', 'active'))->addFlags(new ApiAware()),
            (new IntField('position', 'position'))->addFlags(new ApiAware()),

            // Non-translated extended fields
            (new StringField('legal_basis', 'legalBasis'))->addFlags(new ApiAware()),
            (new StringField('processing_location', 'processingLocation'))->addFlags(new ApiAware()),

            // Translated fields
            (new TranslatedField('name'))->addFlags(new ApiAware()),
            (new TranslatedField('description'))->addFlags(new ApiAware()),
            (new TranslatedField('privacyPolicyUrl'))->addFlags(new ApiAware()),
            (new TranslatedField('dataCollected'))->addFlags(new ApiAware()),
            (new TranslatedField('dataPurpose'))->addFlags(new ApiAware()),

            // Associations
            (new TranslationsAssociationField(CookieTranslationDefinition::class, 'wsc_consent_cookie_id'))->addFlags(new ApiAware(), new Required()),
            (new ManyToOneAssociationField('category', 'category_id', CookieCategoryDefinition::class, 'id', false))->addFlags(new ApiAware()),
            (new ManyToManyAssociationField('salesChannels', SalesChannelDefinition::class, CookieSalesChannelDefinition::class, 'cookie_id', 'sales_channel_id'))->addFlags(new ApiAware()),
            (new OneToManyAssociationField('cookieItems', CookieItemDefinition::class, 'cookie_id'))->addFlags(new ApiAware(), new CascadeDelete()),
        ]);
    }
}
