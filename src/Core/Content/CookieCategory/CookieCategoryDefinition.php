<?php

declare(strict_types=1);

namespace WSC\WSCPluginSWCookieOrestBida\Core\Content\CookieCategory;

use Shopware\Core\Framework\DataAbstractionLayer\EntityDefinition;
use Shopware\Core\Framework\DataAbstractionLayer\Field\BoolField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\Flag\ApiAware;
use Shopware\Core\Framework\DataAbstractionLayer\Field\Flag\PrimaryKey;
use Shopware\Core\Framework\DataAbstractionLayer\Field\Flag\Required;
use Shopware\Core\Framework\DataAbstractionLayer\Field\IdField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\IntField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\OneToManyAssociationField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\StringField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\TranslatedField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\TranslationsAssociationField;
use Shopware\Core\Framework\DataAbstractionLayer\FieldCollection;
use WSC\WSCPluginSWCookieOrestBida\Core\Content\Cookie\CookieDefinition;
use WSC\WSCPluginSWCookieOrestBida\Core\Content\CookieCategory\Aggregate\CookieCategoryTranslation\CookieCategoryTranslationDefinition;

class CookieCategoryDefinition extends EntityDefinition
{
    public const ENTITY_NAME = 'wsc_consent_category';

    public function getEntityName(): string
    {
        return self::ENTITY_NAME;
    }

    public function getEntityClass(): string
    {
        return CookieCategoryEntity::class;
    }

    public function getCollectionClass(): string
    {
        return CookieCategoryCollection::class;
    }

    protected function defineFields(): FieldCollection
    {
        return new FieldCollection([
            (new IdField('id', 'id'))->addFlags(new Required(), new PrimaryKey(), new ApiAware()),
            (new StringField('technical_name', 'technicalName'))->addFlags(new Required(), new ApiAware()),
            (new BoolField('enabled', 'enabled'))->addFlags(new ApiAware()),
            (new BoolField('read_only', 'readOnly'))->addFlags(new ApiAware()),
            (new IntField('position', 'position'))->addFlags(new ApiAware()),
            (new BoolField('active', 'active'))->addFlags(new ApiAware()),

            // Translated fields
            (new TranslatedField('name'))->addFlags(new ApiAware()),
            (new TranslatedField('description'))->addFlags(new ApiAware()),

            // Associations
            (new TranslationsAssociationField(CookieCategoryTranslationDefinition::class, 'wsc_consent_category_id'))->addFlags(new ApiAware(), new Required()),
            (new OneToManyAssociationField('cookies', CookieDefinition::class, 'category_id'))->addFlags(new ApiAware()),
        ]);
    }
}
