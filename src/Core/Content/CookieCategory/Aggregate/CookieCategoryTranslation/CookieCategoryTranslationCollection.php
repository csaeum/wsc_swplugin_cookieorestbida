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
