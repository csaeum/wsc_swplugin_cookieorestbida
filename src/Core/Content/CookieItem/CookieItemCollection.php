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
