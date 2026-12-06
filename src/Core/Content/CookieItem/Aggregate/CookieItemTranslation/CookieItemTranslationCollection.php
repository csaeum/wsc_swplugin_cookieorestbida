<?php

declare(strict_types=1);

namespace WSC\WSCPluginSWCookieOrestBida\Core\Content\CookieItem\Aggregate\CookieItemTranslation;

use Shopware\Core\Framework\DataAbstractionLayer\EntityCollection;

/**
 * @method void add(CookieItemTranslationEntity $entity)
 * @method void set(string $key, CookieItemTranslationEntity $entity)
 * @method CookieItemTranslationEntity[] getIterator()
 * @method CookieItemTranslationEntity[] getElements()
 * @method CookieItemTranslationEntity|null get(string $key)
 * @method CookieItemTranslationEntity|null first()
 * @method CookieItemTranslationEntity|null last()
 *
 * @extends EntityCollection<CookieItemTranslationEntity>
 */
class CookieItemTranslationCollection extends EntityCollection
{
    protected function getExpectedClass(): string
    {
        return CookieItemTranslationEntity::class;
    }
}
