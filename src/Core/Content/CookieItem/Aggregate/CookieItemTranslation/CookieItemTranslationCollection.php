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
