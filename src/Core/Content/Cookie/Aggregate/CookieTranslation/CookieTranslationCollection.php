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

namespace WSC\WSCPluginSWCookieOrestBida\Core\Content\Cookie\Aggregate\CookieTranslation;

use Shopware\Core\Framework\DataAbstractionLayer\EntityCollection;

/**
 * @method void add(CookieTranslationEntity $entity)
 * @method void set(string $key, CookieTranslationEntity $entity)
 * @method CookieTranslationEntity[] getIterator()
 * @method CookieTranslationEntity[] getElements()
 * @method CookieTranslationEntity|null get(string $key)
 * @method CookieTranslationEntity|null first()
 * @method CookieTranslationEntity|null last()
 *
 * @extends EntityCollection<CookieTranslationEntity>
 */
class CookieTranslationCollection extends EntityCollection
{
    protected function getExpectedClass(): string
    {
        return CookieTranslationEntity::class;
    }
}
