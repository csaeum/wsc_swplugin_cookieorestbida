<?php

declare(strict_types=1);

namespace WSC\WSCPluginSWCookieOrestBida\Core\Content\CookieItem;

use Shopware\Core\Framework\DataAbstractionLayer\EntityDefinition;
use Shopware\Core\Framework\DataAbstractionLayer\Field\BoolField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\FkField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\Flag\ApiAware;
use Shopware\Core\Framework\DataAbstractionLayer\Field\Flag\PrimaryKey;
use Shopware\Core\Framework\DataAbstractionLayer\Field\Flag\Required;
use Shopware\Core\Framework\DataAbstractionLayer\Field\IdField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\IntField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\ManyToOneAssociationField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\StringField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\TranslatedField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\TranslationsAssociationField;
use Shopware\Core\Framework\DataAbstractionLayer\FieldCollection;
use WSC\WSCPluginSWCookieOrestBida\Core\Content\Cookie\CookieDefinition;
use WSC\WSCPluginSWCookieOrestBida\Core\Content\CookieItem\Aggregate\CookieItemTranslation\CookieItemTranslationDefinition;

class CookieItemDefinition extends EntityDefinition
{
    public const ENTITY_NAME = 'wsc_consent_cookie_item';

    public function getEntityName(): string
    {
        return self::ENTITY_NAME;
    }

    public function getEntityClass(): string
    {
        return CookieItemEntity::class;
    }

    public function getCollectionClass(): string
    {
        return CookieItemCollection::class;
    }

    protected function defineFields(): FieldCollection
    {
        return new FieldCollection([
            (new IdField('id', 'id'))->addFlags(new Required(), new PrimaryKey(), new ApiAware()),
            (new FkField('cookie_id', 'cookieId', CookieDefinition::class))->addFlags(new Required(), new ApiAware()),
            (new StringField('name', 'name'))->addFlags(new Required(), new ApiAware()),
            (new StringField('lifetime', 'lifetime', 100))->addFlags(new ApiAware()),
            (new BoolField('active', 'active'))->addFlags(new ApiAware()),
            (new IntField('position', 'position'))->addFlags(new ApiAware()),

            // Translated fields
            (new TranslatedField('description'))->addFlags(new ApiAware()),

            // Associations
            (new TranslationsAssociationField(CookieItemTranslationDefinition::class, 'wsc_consent_cookie_item_id'))->addFlags(new ApiAware(), new Required()),
            (new ManyToOneAssociationField('cookie', 'cookie_id', CookieDefinition::class, 'id', false))->addFlags(new ApiAware()),
        ]);
    }
}
