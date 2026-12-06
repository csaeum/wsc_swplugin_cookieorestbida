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
