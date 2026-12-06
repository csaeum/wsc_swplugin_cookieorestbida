<?php

declare(strict_types=1);

namespace WSC\WSCPluginSWCookieOrestBida\Core\Content\CookieCategory;

use Shopware\Core\Framework\DataAbstractionLayer\EntityCollection;

/**
 * @method void add(CookieCategoryEntity $entity)
 * @method void set(string $key, CookieCategoryEntity $entity)
 * @method CookieCategoryEntity[] getIterator()
 * @method CookieCategoryEntity[] getElements()
 * @method CookieCategoryEntity|null get(string $key)
 * @method CookieCategoryEntity|null first()
 * @method CookieCategoryEntity|null last()
 *
 * @extends EntityCollection<CookieCategoryEntity>
 */
class CookieCategoryCollection extends EntityCollection
{
    protected function getExpectedClass(): string
    {
        return CookieCategoryEntity::class;
    }
}
