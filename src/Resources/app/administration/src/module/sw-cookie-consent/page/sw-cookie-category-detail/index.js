import template from './sw-cookie-category-detail.html.twig';

const { Component, Mixin } = Shopware;
const { mapPropertyErrors } = Shopware.Component.getComponentHelper();

Component.register('sw-cookie-category-detail', {
    template,

    inject: ['repositoryFactory'],

    mixins: [
        Mixin.getByName('notification'),
    ],

    props: {
        categoryId: {
            type: String,
            required: false,
            default: null,
        },
    },

    data() {
        return {
            category: null,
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
        categoryRepository() {
            return this.repositoryFactory.create('wsc_consent_category');
        },

        isCreateMode() {
            return this.categoryId === null;
        },

        ...mapPropertyErrors('category', [
            'technicalName',
            'name',
        ]),
    },

    watch: {
        categoryId() {
            this.createdComponent();
        },
    },

    created() {
        this.createdComponent();
    },

    methods: {
        createdComponent() {
            if (this.isCreateMode) {
                this.category = this.categoryRepository.create(Shopware.Context.api);
                this.category.enabled = false;
                this.category.readOnly = false;
                this.category.active = true;
                this.category.position = 0;
                return;
            }

            this.loadCategory();
        },

        async loadCategory() {
            this.isLoading = true;

            try {
                this.category = await this.categoryRepository.get(
                    this.categoryId,
                    Shopware.Context.api
                );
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
                await this.categoryRepository.save(this.category, Shopware.Context.api);
                this.isSaveSuccessful = true;

                this.createNotificationSuccess({
                    message: this.$tc('sw-cookie-consent.notification.successSave'),
                });

                if (this.isCreateMode) {
                    this.$router.push({
                        name: 'sw.cookie.consent.category-detail',
                        params: { id: this.category.id },
                    });
                } else {
                    await this.loadCategory();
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
    },
});
