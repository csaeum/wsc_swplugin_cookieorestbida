/*
 * This file is part of wsc_swplugin_cookieorestbida.
 *
 * (c) Christian Säum <Christian.Saeum@Web-SEO-Consulting.eu> - Web-SEO-Consulting.eu
 *
 * This source file is subject to the GNU Affero General Public License v3
 * that is bundled with this source code in the file LICENSE.
 */

import './page/sw-cookie-category-list';
import './page/sw-cookie-category-detail';
import './page/sw-cookie-list';
import './page/sw-cookie-detail';
import './page/sw-cookie-import-export';

Shopware.Module.register('sw-cookie-consent', {
    type: 'plugin',
    name: 'sw-cookie-consent',
    title: 'sw-cookie-consent.general.mainMenuItemGeneral',
    description: 'sw-cookie-consent.general.descriptionTextModule',
    color: '#ff6d52',
    icon: 'regular-shield',

    settingsItem: {
        group: 'plugins',
        to: 'sw.cookie.consent.index',
        icon: 'regular-shield',
    },

    routes: {
        index: {
            component: 'sw-cookie-category-list',
            path: 'index',
        },
        'category-list': {
            component: 'sw-cookie-category-list',
            path: 'category/list',
            meta: {
                parentPath: 'sw.cookie.consent.index',
            },
        },
        'category-detail': {
            component: 'sw-cookie-category-detail',
            path: 'category/detail/:id?',
            props: {
                default: (route) => ({
                    categoryId: route.params.id,
                }),
            },
            meta: {
                parentPath: 'sw.cookie.consent.index',
            },
        },
        'category-create': {
            component: 'sw-cookie-category-detail',
            path: 'category/create',
            meta: {
                parentPath: 'sw.cookie.consent.index',
            },
        },
        'cookie-list': {
            component: 'sw-cookie-list',
            path: 'cookie/list',
            meta: {
                parentPath: 'sw.cookie.consent.index',
            },
        },
        'cookie-detail': {
            component: 'sw-cookie-detail',
            path: 'cookie/detail/:id?',
            props: {
                default: (route) => ({
                    cookieId: route.params.id,
                }),
            },
            meta: {
                parentPath: 'sw.cookie.consent.index',
            },
        },
        'cookie-create': {
            component: 'sw-cookie-detail',
            path: 'cookie/create',
            meta: {
                parentPath: 'sw.cookie.consent.index',
            },
        },
        'import-export': {
            component: 'sw-cookie-import-export',
            path: 'import-export',
            meta: {
                parentPath: 'sw.cookie.consent.index',
            },
        },
    },
});
