<?php

declare(strict_types=1);

namespace WSC\WSCPluginSWCookieOrestBida\Core\Content\Cookie\Aggregate\CookieTranslation;

use Shopware\Core\Framework\DataAbstractionLayer\EntityTranslationDefinition;
use Shopware\Core\Framework\DataAbstractionLayer\Field\Flag\ApiAware;
use Shopware\Core\Framework\DataAbstractionLayer\Field\Flag\Required;
use Shopware\Core\Framework\DataAbstractionLayer\Field\LongTextField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\StringField;
use Shopware\Core\Framework\DataAbstractionLayer\FieldCollection;
use WSC\WSCPluginSWCookieOrestBida\Core\Content\Cookie\CookieDefinition;

class CookieTranslationDefinition extends EntityTranslationDefinition
{
    public const ENTITY_NAME = 'wsc_consent_cookie_translation';

    public function getEntityName(): string
    {
        return self::ENTITY_NAME;
    }

    public function getEntityClass(): string
    {
        return CookieTranslationEntity::class;
    }

    public function getCollectionClass(): string
    {
        return CookieTranslationCollection::class;
    }

    public function getParentDefinitionClass(): string
    {
        return CookieDefinition::class;
    }

    protected function defineFields(): FieldCollection
    {
        return new FieldCollection([
            (new StringField('name', 'name'))->addFlags(new Required(), new ApiAware()),
            (new LongTextField('description', 'description'))->addFlags(new ApiAware()),
            (new StringField('privacy_policy_url', 'privacyPolicyUrl', 500))->addFlags(new ApiAware()),
            (new LongTextField('data_collected', 'dataCollected'))->addFlags(new ApiAware()),
            (new LongTextField('data_purpose', 'dataPurpose'))->addFlags(new ApiAware()),
        ]);
    }
}
