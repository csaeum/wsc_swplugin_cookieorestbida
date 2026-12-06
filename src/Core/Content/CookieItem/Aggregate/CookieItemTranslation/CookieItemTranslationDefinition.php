<?php

declare(strict_types=1);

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
