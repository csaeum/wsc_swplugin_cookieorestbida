/*
 * This file is part of wsc_swplugin_cookieorestbida.
 *
 * (c) Christian Säum <Christian.Saeum@Web-SEO-Consulting.eu> - Web-SEO-Consulting.eu
 *
 * This source file is subject to the GNU Affero General Public License v3
 * that is bundled with this source code in the file LICENSE.
 */

import template from './sw-cookie-import-export.html.twig';
import './sw-cookie-import-export.scss';

const { Component, Mixin } = Shopware;

Component.register('sw-cookie-import-export', {
    template,

    inject: ['repositoryFactory'],

    mixins: [
        Mixin.getByName('notification'),
    ],

    data() {
        return {
            isExporting: false,
            isImporting: false,
            importFile: null,
            importStats: null,
        };
    },

    metaInfo() {
        return {
            title: this.$createTitle(),
        };
    },

    computed: {
        httpClient() {
            return Shopware.Application.getContainer('init').httpClient;
        },
    },

    methods: {
        async onExport() {
            this.isExporting = true;

            try {
                const response = await this.httpClient.get(
                    '/_action/cookie-consent/export'
                );

                const data = response.data;
                const blob = new Blob([JSON.stringify(data, null, 2)], { type: 'application/json' });
                const url = window.URL.createObjectURL(blob);
                const link = document.createElement('a');
                link.href = url;
                link.download = `cookie-consent-export-${new Date().toISOString().split('T')[0]}.json`;
                document.body.appendChild(link);
                link.click();
                document.body.removeChild(link);
                window.URL.revokeObjectURL(url);

                this.createNotificationSuccess({
                    message: this.$tc('sw-cookie-consent.importExport.exportSuccess'),
                });
            } catch (error) {
                this.createNotificationError({
                    message: this.$tc('sw-cookie-consent.importExport.exportError') + ': ' + error.message,
                });
            } finally {
                this.isExporting = false;
            }
        },

        onFileInputChange(event) {
            const files = event.target.files;
            if (files && files.length > 0) {
                this.importFile = files[0];
                this.importStats = null;
            }
        },

        clearFile() {
            this.importFile = null;
            this.importStats = null;
            if (this.$refs.fileInput) {
                this.$refs.fileInput.value = '';
            }
        },

        async onImport() {
            if (!this.importFile) {
                this.createNotificationWarning({
                    message: this.$tc('sw-cookie-consent.importExport.noFileSelected'),
                });
                return;
            }

            this.isImporting = true;
            this.importStats = null;

            try {
                const fileContent = await this.readFile(this.importFile);
                const jsonData = JSON.parse(fileContent);

                const response = await this.httpClient.post(
                    '/_action/cookie-consent/import',
                    jsonData
                );

                if (response.data.success) {
                    this.importStats = response.data.stats;
                    this.createNotificationSuccess({
                        message: this.$tc('sw-cookie-consent.importExport.importSuccess'),
                    });
                    this.clearFile();
                } else {
                    this.createNotificationError({
                        message: response.data.message || this.$tc('sw-cookie-consent.importExport.importError'),
                    });
                }
            } catch (error) {
                let errorMessage = this.$tc('sw-cookie-consent.importExport.importError');
                if (error instanceof SyntaxError) {
                    errorMessage = this.$tc('sw-cookie-consent.importExport.invalidJsonFile');
                } else if (error.response?.data?.message) {
                    errorMessage = error.response.data.message;
                } else if (error.message) {
                    errorMessage += ': ' + error.message;
                }
                this.createNotificationError({
                    message: errorMessage,
                });
            } finally {
                this.isImporting = false;
            }
        },

        readFile(file) {
            return new Promise((resolve, reject) => {
                const reader = new FileReader();
                reader.onload = (e) => resolve(e.target.result);
                reader.onerror = (e) => reject(e);
                reader.readAsText(file);
            });
        },
    },
});
