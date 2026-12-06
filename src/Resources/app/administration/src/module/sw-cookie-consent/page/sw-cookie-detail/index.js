/*
 * This file is part of wsc_swplugin_cookieorestbida.
 *
 * (c) Christian Säum <Christian.Saeum@Web-SEO-Consulting.eu> - Web-SEO-Consulting.eu
 *
 * This source file is subject to the GNU Affero General Public License v3
 * that is bundled with this source code in the file LICENSE.
 */

import template from './sw-cookie-detail.html.twig';

const { Component, Mixin } = Shopware;
const { Criteria } = Shopware.Data;
const { mapPropertyErrors } = Shopware.Component.getComponentHelper();

Component.register('sw-cookie-detail', {
    template,

    inject: ['repositoryFactory'],

    mixins: [
        Mixin.getByName('notification'),
    ],

    props: {
        cookieId: {
            type: String,
            required: false,
            default: null,
        },
    },

    data() {
        return {
            cookie: null,
            isLoading: false,
            isSaveSuccessful: false,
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

        cookieItemRepository() {
            return this.repositoryFactory.create('wsc_consent_cookie_item');
        },

        isCreateMode() {
            return this.cookieId === null;
        },

        legalBasisOptions() {
            return [
                {
                    value: '',
                    label: this.$tc('sw-cookie-consent.cookie.detail.legalBasisNone'),
                },
                {
                    value: 'consent',
                    label: this.$tc('sw-cookie-consent.cookie.detail.legalBasisConsent'),
                },
                {
                    value: 'legitimate_interest',
                    label: this.$tc('sw-cookie-consent.cookie.detail.legalBasisLegitimateInterest'),
                },
                {
                    value: 'contract',
                    label: this.$tc('sw-cookie-consent.cookie.detail.legalBasisContract'),
                },
                {
                    value: 'legal_obligation',
                    label: this.$tc('sw-cookie-consent.cookie.detail.legalBasisLegalObligation'),
                },
            ];
        },

        processingLocationOptions() {
            return [
                {
                    value: '',
                    label: this.$tc('sw-cookie-consent.cookie.detail.processingLocationNone'),
                },
                {
                    value: 'eu',
                    label: this.$tc('sw-cookie-consent.cookie.detail.processingLocationEU'),
                },
                {
                    value: 'usa',
                    label: this.$tc('sw-cookie-consent.cookie.detail.processingLocationUSA'),
                },
                {
                    value: 'worldwide',
                    label: this.$tc('sw-cookie-consent.cookie.detail.processingLocationWorldwide'),
                },
                {
                    value: 'germany',
                    label: this.$tc('sw-cookie-consent.cookie.detail.processingLocationGermany'),
                },
            ];
        },

        cookieItemColumns() {
            return [
                {
                    property: 'name',
                    label: this.$tc('sw-cookie-consent.cookie.detail.cookieItemName'),
                    inlineEdit: 'string',
                    primary: true,
                },
                {
                    property: 'lifetime',
                    label: this.$tc('sw-cookie-consent.cookie.detail.cookieItemLifetime'),
                    inlineEdit: 'string',
                },
                {
                    property: 'description',
                    label: this.$tc('sw-cookie-consent.cookie.detail.cookieItemDescription'),
                    inlineEdit: 'string',
                },
                {
                    property: 'active',
                    label: this.$tc('sw-cookie-consent.cookie.detail.cookieItemActive'),
                    inlineEdit: 'boolean',
                    align: 'center',
                },
                {
                    property: 'position',
                    label: this.$tc('sw-cookie-consent.cookie.detail.cookieItemPosition'),
                    inlineEdit: 'number',
                    align: 'right',
                },
            ];
        },

        ...mapPropertyErrors('cookie', [
            'technicalName',
            'categoryId',
            'name',
        ]),
    },

    watch: {
        cookieId() {
            this.createdComponent();
        },
    },

    created() {
        this.createdComponent();
    },

    methods: {
        async createdComponent() {
            if (this.isCreateMode) {
                this.cookie = this.cookieRepository.create(Shopware.Context.api);
                this.cookie.active = true;
                this.cookie.position = 0;
                return;
            }

            await this.loadCookie();
        },

        async loadCookie() {
            this.isLoading = true;

            try {
                const criteria = new Criteria();
                criteria.addAssociation('category');
                criteria.addAssociation('salesChannels');
                criteria.addAssociation('cookieItems');
                criteria.getAssociation('cookieItems').addSorting(Criteria.sort('position', 'ASC'));

                this.cookie = await this.cookieRepository.get(this.cookieId, Shopware.Context.api, criteria);
            } catch (error) {
                this.createNotificationError({
                    message: error.message,
                });
            } finally {
                this.isLoading = false;
            }
        },

        async onSave() {
            this.isLoading = true;
            this.isSaveSuccessful = false;

            try {
                await this.cookieRepository.save(this.cookie, Shopware.Context.api);
                this.isSaveSuccessful = true;

                this.createNotificationSuccess({
                    message: this.$tc('sw-cookie-consent.notification.successSave'),
                });

                if (this.isCreateMode) {
                    this.$router.push({
                        name: 'sw.cookie.consent.cookie-detail',
                        params: { id: this.cookie.id },
                    });
                } else {
                    await this.loadCookie();
                }
            } catch (error) {
                this.createNotificationError({
                    message: this.$tc('sw-cookie-consent.notification.errorSave'),
                });
            } finally {
                this.isLoading = false;
            }
        },

        saveFinish() {
            this.isSaveSuccessful = false;
        },

        onAddCookieItem() {
            const newCookieItem = this.cookieItemRepository.create(Shopware.Context.api);
            newCookieItem.cookieId = this.cookie.id;
            newCookieItem.active = true;
            newCookieItem.position = this.cookie.cookieItems ? this.cookie.cookieItems.length : 0;
            newCookieItem.name = '';

            if (!this.cookie.cookieItems) {
                this.cookie.cookieItems = [];
            }

            this.cookie.cookieItems.push(newCookieItem);
        },

        async onCookieItemInlineEditSave(item) {
            try {
                await this.cookieItemRepository.save(item, Shopware.Context.api);
                this.createNotificationSuccess({
                    message: this.$tc('sw-cookie-consent.notification.successSave'),
                });
            } catch (error) {
                this.createNotificationError({
                    message: this.$tc('sw-cookie-consent.notification.errorSave'),
                });
            }
        },

        async onDeleteCookieItem(item) {
            try {
                await this.cookieItemRepository.delete(item.id, Shopware.Context.api);
                await this.loadCookie();
                this.createNotificationSuccess({
                    message: this.$tc('sw-cookie-consent.notification.successDelete'),
                });
            } catch (error) {
                this.createNotificationError({
                    message: this.$tc('sw-cookie-consent.notification.errorDelete'),
                });
            }
        },
    },
});
