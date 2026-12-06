/*
 * This file is part of wsc_swplugin_cookieorestbida.
 *
 * (c) Christian Säum <Christian.Saeum@Web-SEO-Consulting.eu> - Web-SEO-Consulting.eu
 *
 * This source file is subject to the GNU Affero General Public License v3
 * that is bundled with this source code in the file LICENSE.
 */

import template from './sw-cookie-category-list.html.twig';

const { Component, Mixin } = Shopware;
const { Criteria } = Shopware.Data;

Component.register('sw-cookie-category-list', {
    template,

    inject: ['repositoryFactory'],

    mixins: [
        Mixin.getByName('listing'),
        Mixin.getByName('notification'),
    ],

    data() {
        return {
            categories: null,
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
        categoryRepository() {
            return this.repositoryFactory.create('wsc_consent_category');
        },

        categoryColumns() {
            return [
                {
                    property: 'technicalName',
                    label: 'sw-cookie-consent.category.list.columnTechnicalName',
                    allowResize: true,
                    primary: true,
                },
                {
                    property: 'name',
                    label: 'sw-cookie-consent.category.list.columnName',
                    allowResize: true,
                },
                {
                    property: 'enabled',
                    label: 'sw-cookie-consent.category.list.columnEnabled',
                    allowResize: true,
                    align: 'center',
                },
                {
                    property: 'readOnly',
                    label: 'sw-cookie-consent.category.list.columnReadOnly',
                    allowResize: true,
                    align: 'center',
                },
                {
                    property: 'active',
                    label: 'sw-cookie-consent.category.list.columnActive',
                    allowResize: true,
                    align: 'center',
                },
                {
                    property: 'position',
                    label: 'sw-cookie-consent.category.list.columnPosition',
                    allowResize: true,
                    align: 'right',
                },
            ];
        },

        categoryCriteria() {
            const criteria = new Criteria(this.page, this.limit);
            criteria.setTerm(this.term);
            criteria.addSorting(Criteria.sort(this.sortBy, this.sortDirection));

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
                const result = await this.categoryRepository.search(this.categoryCriteria, Shopware.Context.api);
                this.categories = result;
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
