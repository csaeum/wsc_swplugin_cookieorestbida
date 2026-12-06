/*
 * This file is part of wsc_swplugin_cookieorestbida.
 *
 * (c) Christian Säum <Christian.Saeum@Web-SEO-Consulting.eu> - Web-SEO-Consulting.eu
 *
 * This source file is subject to the GNU Affero General Public License v3
 * that is bundled with this source code in the file LICENSE.
 */

import template from './sw-cookie-list.html.twig';

const { Component, Mixin } = Shopware;
const { Criteria } = Shopware.Data;

Component.register('sw-cookie-list', {
    template,

    inject: ['repositoryFactory'],

    mixins: [
        Mixin.getByName('listing'),
        Mixin.getByName('notification'),
    ],

    data() {
        return {
            cookies: null,
            isLoading: false,
            sortBy: 'position',
            sortDirection: 'ASC',
        };
    },

    metaInfo() {
        return {
            title: this.$createTitle(),
        };
    },

    computed: {
        cookieRepository() {
            return this.repositoryFactory.create('wsc_consent_cookie');
        },

        cookieColumns() {
            return [
                {
                    property: 'technicalName',
                    label: 'sw-cookie-consent.cookie.list.columnTechnicalName',
                    allowResize: true,
                    primary: true,
                },
                {
                    property: 'name',
                    label: 'sw-cookie-consent.cookie.list.columnName',
                    allowResize: true,
                },
                {
                    property: 'category.name',
                    label: 'sw-cookie-consent.cookie.list.columnCategory',
                    allowResize: true,
                },
                {
                    property: 'provider',
                    label: 'sw-cookie-consent.cookie.list.columnProvider',
                    allowResize: true,
                },
                {
                    property: 'type',
                    label: 'sw-cookie-consent.cookie.list.columnType',
                    allowResize: true,
                },
                {
                    property: 'active',
                    label: 'sw-cookie-consent.cookie.list.columnActive',
                    allowResize: true,
                    align: 'center',
                },
                {
                    property: 'position',
                    label: 'sw-cookie-consent.cookie.list.columnPosition',
                    allowResize: true,
                    align: 'right',
                },
            ];
        },

        cookieCriteria() {
            const criteria = new Criteria(this.page, this.limit);
            criteria.setTerm(this.term);
            criteria.addSorting(Criteria.sort(this.sortBy, this.sortDirection));
            criteria.addAssociation('category');

            return criteria;
        },
    },

    created() {
        this.createdComponent();
    },

    methods: {
        createdComponent() {
            this.getList();
        },

        async getList() {
            this.isLoading = true;

            try {
                const result = await this.cookieRepository.search(this.cookieCriteria, Shopware.Context.api);
                this.cookies = result;
                this.total = result.total;
            } catch (error) {
                this.createNotificationError({
                    message: error.message,
                });
            } finally {
                this.isLoading = false;
            }
        },

        onChangeLanguage() {
            this.getList();
        },

        updateTotal({ total }) {
            this.total = total;
        },
    },
});
