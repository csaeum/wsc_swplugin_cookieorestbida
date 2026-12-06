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

namespace WSC\WSCPluginSWCookieOrestBida\Core\Content\Cookie;

use Shopware\Core\Framework\DataAbstractionLayer\EntityCollection;

/**
 * @method void add(CookieEntity $entity)
 * @method void set(string $key, CookieEntity $entity)
 * @method CookieEntity[] getIterator()
 * @method CookieEntity[] getElements()
 * @method CookieEntity|null get(string $key)
 * @method CookieEntity|null first()
 * @method CookieEntity|null last()
 *
 * @extends EntityCollection<CookieEntity>
 */
class CookieCollection extends EntityCollection
{
    protected function getExpectedClass(): string
    {
        return CookieEntity::class;
    }
}
