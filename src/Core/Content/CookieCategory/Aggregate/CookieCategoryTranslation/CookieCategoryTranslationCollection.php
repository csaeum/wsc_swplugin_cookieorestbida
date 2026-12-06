<?php

declare(strict_types=1);

namespace WSC\WSCPluginSWCookieOrestBida\Core\Content\CookieCategory\Aggregate\CookieCategoryTranslation;

use Shopware\Core\Framework\DataAbstractionLayer\EntityCollection;

/**
 * @method void add(CookieCategoryTranslationEntity $entity)
 * @method void set(string $key, CookieCategoryTranslationEntity $entity)
 * @method CookieCategoryTranslationEntity[] getIterator()
 * @method CookieCategoryTranslationEntity[] getElements()
 * @method CookieCategoryTranslationEntity|null get(string $key)
 * @method CookieCategoryTranslationEntity|null first()
 * @method CookieCategoryTranslationEntity|null last()
 *
 * @extends EntityCollection<CookieCategoryTranslationEntity>
 */
class CookieCategoryTranslationCollection extends EntityCollection
{
    protected function getExpectedClass(): string
    {
        return CookieCategoryTranslationEntity::class;
    }
}
