<?php

declare(strict_types=1);

namespace WSC\WSCPluginSWCookieOrestBida\Core\Content\CookieItem;

use Shopware\Core\Framework\DataAbstractionLayer\EntityCollection;

/**
 * @method void add(CookieItemEntity $entity)
 * @method void set(string $key, CookieItemEntity $entity)
 * @method CookieItemEntity[] getIterator()
 * @method CookieItemEntity[] getElements()
 * @method CookieItemEntity|null get(string $key)
 * @method CookieItemEntity|null first()
 * @method CookieItemEntity|null last()
 *
 * @extends EntityCollection<CookieItemEntity>
 */
class CookieItemCollection extends EntityCollection
{
    protected function getExpectedClass(): string
    {
        return CookieItemEntity::class;
    }
}
