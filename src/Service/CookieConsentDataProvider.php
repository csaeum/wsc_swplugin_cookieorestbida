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

namespace WSC\WSCPluginSWCookieOrestBida\Service;

use Shopware\Core\Defaults;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\Entity;
use Shopware\Core\Framework\DataAbstractionLayer\EntityCollection;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\EqualsFilter;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Sorting\FieldSorting;
use Shopware\Core\System\SalesChannel\SalesChannelContext;
use Shopware\Core\System\SystemConfig\SystemConfigService;

/**
 * Liefert Konfiguration, Kategorien und Cookies eines Verkaufskanals. Einzige Datenquelle fuer
 * die Storefront-Route und die Store-API-Route.
 */
class CookieConsentDataProvider
{
    private const CONFIG_PREFIX = 'WSCPluginSWCookieOrestBida.config.';

    /**
     * @param EntityRepository<EntityCollection<Entity>> $categoryRepository
     * @param EntityRepository<EntityCollection<Entity>> $cookieRepository
     */
    public function __construct(
        private readonly EntityRepository $categoryRepository,
        private readonly EntityRepository $cookieRepository,
        private readonly SystemConfigService $systemConfigService
    ) {
    }

    public function isEnabled(SalesChannelContext $context): bool
    {
        return (bool) ($this->get('enabled', $context->getSalesChannelId()) ?? true);
    }

    /**
     * @return array<string, mixed>
     */
    public function getConfig(SalesChannelContext $context): array
    {
        $salesChannelId = $context->getSalesChannelId();

        return [
            'enabled' => true,
            'bannerPosition' => $this->get('bannerPosition', $salesChannelId) ?? 'bottom-center',
            'bannerLayout' => $this->get('bannerLayout', $salesChannelId) ?? 'box',
            'theme' => $this->get('theme', $salesChannelId) ?? 'light',
            'borderRadius' => (int) ($this->get('borderRadius', $salesChannelId) ?? 8),
            'flipButtons' => (bool) ($this->get('flipButtons', $salesChannelId) ?? false),
            'equalWeightButtons' => (bool) ($this->get('equalWeightButtons', $salesChannelId) ?? true),
            'disablePageInteraction' => (bool) $this->get('disablePageInteraction', $salesChannelId),
            'cookieExpiresDays' => (int) ($this->get('cookieExpiresDays', $salesChannelId) ?? 365),

            // Custom theme colors
            'customBackgroundColor' => $this->get('customBackgroundColor', $salesChannelId) ?? '#ffffff',
            'customTextColor' => $this->get('customTextColor', $salesChannelId) ?? '#333333',
            'customPrimaryButtonBgColor' => $this->get('customPrimaryButtonBgColor', $salesChannelId) ?? '#0d6efd',
            'customPrimaryButtonTextColor' => $this->get('customPrimaryButtonTextColor', $salesChannelId) ?? '#ffffff',
            'customSecondaryButtonBgColor' => $this->get('customSecondaryButtonBgColor', $salesChannelId) ?? '#eeeeee',
            'customSecondaryButtonTextColor' => $this->get('customSecondaryButtonTextColor', $salesChannelId) ?? '#333333',

            'enableGoogleConsentMode' => (bool) $this->get('enableGoogleConsentMode', $salesChannelId),
            'autoBlockScripts' => (bool) ($this->get('autoBlockScripts', $salesChannelId) ?? true),
            'showPreferencesButton' => (bool) ($this->get('showPreferencesButton', $salesChannelId) ?? true),
            'preferencesButtonPosition' => $this->get('preferencesButtonPosition', $salesChannelId) ?? 'bottom-left',
            'preferencesButtonIcon' => $this->get('preferencesButtonIcon', $salesChannelId) ?? '🍪',
            'debugMode' => (bool) $this->get('debugMode', $salesChannelId),
        ];
    }

    /**
     * Revision der Auswahl: aendert sich sie, fragt die Library erneut nach der Zustimmung.
     *
     * @param array<int, array<string, mixed>> $categories
     * @param array<int, array<string, mixed>> $cookies
     */
    public function getRevision(array $categories, array $cookies): int
    {
        return crc32(serialize($categories) . serialize($cookies));
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getCategories(SalesChannelContext $context): array
    {
        $criteria = new Criteria();
        $criteria->addFilter(new EqualsFilter('active', true));
        $criteria->addSorting(new FieldSorting('position', FieldSorting::ASCENDING));
        // Gleiche Position kommt vor: ohne zweites Kriterium waere die Reihenfolge (und damit die Revision) zufaellig
        $criteria->addSorting(new FieldSorting('technicalName', FieldSorting::ASCENDING));

        $categories = $this->categoryRepository->search($criteria, $context->getContext());

        // Fallback-Namen aus der System-Standardsprache laden, falls in der
        // aktuellen Storefront-Sprache keine Uebersetzung existiert. Ohne das
        // bliebe der Kategorie-Name leer und das Praeferenzen-Modal der
        // CookieConsent-Library stuerzt beim Aufbau ab.
        $fallbackNames = $this->loadCategoryFallbackNames($context);

        $result = [];
        /** @var \WSC\WSCPluginSWCookieOrestBida\Core\Content\CookieCategory\CookieCategoryEntity $category */
        foreach ($categories as $category) {
            $name = $category->getName();
            if ($name === null || $name === '') {
                $name = $fallbackNames[$category->getId()] ?? $category->getTechnicalName();
            }

            $result[] = [
                'id' => $category->getId(),
                'technicalName' => $category->getTechnicalName(),
                'name' => $name,
                'description' => $category->getDescription(),
                'enabled' => $category->isEnabled(),
                'readOnly' => $category->isReadOnly(),
                'position' => $category->getPosition(),
            ];
        }

        return $result;
    }

    /**
     * Laedt die Kategorie-Namen in der System-Standardsprache.
     *
     * Dient als Fallback fuer Storefronts/Sprachen, fuer die keine eigene
     * Kategorie-Uebersetzung existiert (z. B. eine Sprache ausserhalb der
     * mitgelieferten de-DE/en-GB/fr-FR-Datensaetze).
     *
     * @return array<string, string> Kategorie-ID => Name
     */
    private function loadCategoryFallbackNames(SalesChannelContext $context): array
    {
        $currentContext = $context->getContext();

        // Standardsprache bereits aktiv? Dann ist kein zweiter Lookup noetig.
        if ($currentContext->getLanguageId() === Defaults::LANGUAGE_SYSTEM) {
            return [];
        }

        $defaultContext = new Context(
            $currentContext->getSource(),
            $currentContext->getRuleIds(),
            $currentContext->getCurrencyId(),
            [Defaults::LANGUAGE_SYSTEM],
            $currentContext->getVersionId(),
            $currentContext->getCurrencyFactor(),
            $currentContext->considerInheritance(),
            $currentContext->getTaxState(),
            $currentContext->getRounding()
        );

        $criteria = new Criteria();
        $criteria->addFilter(new EqualsFilter('active', true));

        $categories = $this->categoryRepository->search($criteria, $defaultContext);

        $names = [];
        /** @var \WSC\WSCPluginSWCookieOrestBida\Core\Content\CookieCategory\CookieCategoryEntity $category */
        foreach ($categories as $category) {
            $name = $category->getName();
            if ($name !== null && $name !== '') {
                $names[$category->getId()] = $name;
            }
        }

        return $names;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getCookies(SalesChannelContext $context): array
    {
        $criteria = new Criteria();
        $criteria->addFilter(new EqualsFilter('active', true));
        // Default-Deny: nur Cookies, die diesem Verkaufskanal zugeordnet sind
        $criteria->addFilter(new EqualsFilter('salesChannels.id', $context->getSalesChannelId()));
        $criteria->addAssociation('category');
        $criteria->addAssociation('cookieItems');
        $criteria->getAssociation('cookieItems')->addFilter(new EqualsFilter('active', true));
        $criteria->getAssociation('cookieItems')->addSorting(new FieldSorting('position', FieldSorting::ASCENDING));
        $criteria->getAssociation('cookieItems')->addSorting(new FieldSorting('name', FieldSorting::ASCENDING));
        // Stabile Reihenfolge bei gleicher Position, sonst wechselt die Revision und die Library fragt erneut
        $criteria->addSorting(new FieldSorting('position', FieldSorting::ASCENDING));
        $criteria->addSorting(new FieldSorting('technicalName', FieldSorting::ASCENDING));

        $cookies = $this->cookieRepository->search($criteria, $context->getContext());

        $result = [];
        /** @var \WSC\WSCPluginSWCookieOrestBida\Core\Content\Cookie\CookieEntity $cookie */
        foreach ($cookies as $cookie) {
            // Build cookie items array
            $cookieItems = [];
            if ($cookie->getCookieItems()) {
                /** @var \WSC\WSCPluginSWCookieOrestBida\Core\Content\CookieItem\CookieItemEntity $cookieItem */
                foreach ($cookie->getCookieItems() as $cookieItem) {
                    $cookieItems[] = [
                        'id' => $cookieItem->getId(),
                        'name' => $cookieItem->getName(),
                        'lifetime' => $cookieItem->getLifetime(),
                        'description' => $cookieItem->getDescription(),
                        'position' => $cookieItem->getPosition(),
                    ];
                }
            }

            $result[] = [
                'id' => $cookie->getId(),
                'categoryId' => $cookie->getCategoryId(),
                'categoryTechnicalName' => $cookie->getCategory()?->getTechnicalName(),
                'technicalName' => $cookie->getTechnicalName(),
                'name' => $cookie->getName(),
                'description' => $cookie->getDescription(),
                'provider' => $cookie->getProvider(),
                'scriptUrl' => $cookie->getScriptUrl(),
                'privacyPolicyUrl' => $cookie->getPrivacyPolicyUrl(),
                'dataCollected' => $cookie->getDataCollected(),
                'dataPurpose' => $cookie->getDataPurpose(),
                'type' => $cookie->getType(),
                'regexPattern' => $cookie->getRegexPattern(),
                'legalBasis' => $cookie->getLegalBasis(),
                'processingLocation' => $cookie->getProcessingLocation(),
                'position' => $cookie->getPosition(),
                'cookieItems' => $cookieItems,
            ];
        }

        return $result;
    }

    private function get(string $key, string $salesChannelId): mixed
    {
        return $this->systemConfigService->get(self::CONFIG_PREFIX . $key, $salesChannelId);
    }
}
