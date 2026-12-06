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

namespace WSC\WSCPluginSWCookieOrestBida\Administration\Controller;

use Shopware\Core\Defaults;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\Entity;
use Shopware\Core\Framework\DataAbstractionLayer\EntityCollection;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\EqualsFilter;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Sorting\FieldSorting;
use Shopware\Core\Framework\Uuid\Uuid;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route(defaults: ['_routeScope' => ['api']])]
class CookieConsentImportExportController extends AbstractController
{
    /**
     * @param EntityRepository<EntityCollection<Entity>> $categoryRepository
     * @param EntityRepository<EntityCollection<Entity>> $cookieRepository
     * @param EntityRepository<EntityCollection<Entity>> $cookieItemRepository
     * @param EntityRepository<EntityCollection<Entity>> $salesChannelRepository
     */
    public function __construct(
        private readonly EntityRepository $categoryRepository,
        private readonly EntityRepository $cookieRepository,
        private readonly EntityRepository $cookieItemRepository,
        private readonly EntityRepository $salesChannelRepository
    ) {
    }

    #[Route(
        path: '/api/_action/cookie-consent/export',
        name: 'api.action.cookie-consent.export',
        methods: ['GET']
    )]
    public function export(Context $context): JsonResponse
    {
        $exportData = [
            'version' => '1.0',
            'exportDate' => (new \DateTime())->format('c'),
            'categories' => $this->exportCategories($context),
            'cookies' => $this->exportCookies($context),
        ];

        return new JsonResponse($exportData);
    }

    #[Route(
        path: '/api/_action/cookie-consent/import',
        name: 'api.action.cookie-consent.import',
        methods: ['POST']
    )]
    public function import(Request $request, Context $context): JsonResponse
    {
        $content = $request->getContent();
        $data = json_decode($content, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Invalid JSON format',
            ], Response::HTTP_BAD_REQUEST);
        }

        if (!isset($data['categories']) || !isset($data['cookies'])) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Missing required data (categories and/or cookies)',
            ], Response::HTTP_BAD_REQUEST);
        }

        try {
            $stats = [
                'categoriesCreated' => 0,
                'categoriesUpdated' => 0,
                'cookiesCreated' => 0,
                'cookiesUpdated' => 0,
                'cookieItemsCreated' => 0,
                'cookieItemsUpdated' => 0,
            ];

            // Map old category IDs to new ones
            $categoryIdMap = [];

            // Import categories first
            foreach ($data['categories'] as $categoryData) {
                $result = $this->importCategory($categoryData, $context);
                $categoryIdMap[$categoryData['id']] = $result['id'];
                if ($result['created']) {
                    $stats['categoriesCreated']++;
                } else {
                    $stats['categoriesUpdated']++;
                }
            }

            // Import cookies with mapped category IDs
            foreach ($data['cookies'] as $cookieData) {
                // Map the category ID
                if (isset($cookieData['categoryId']) && isset($categoryIdMap[$cookieData['categoryId']])) {
                    $cookieData['categoryId'] = $categoryIdMap[$cookieData['categoryId']];
                } elseif (isset($cookieData['categoryTechnicalName'])) {
                    // Try to find category by technical name
                    $categoryId = $this->findCategoryIdByTechnicalName($cookieData['categoryTechnicalName'], $context);
                    if ($categoryId) {
                        $cookieData['categoryId'] = $categoryId;
                    }
                }

                $result = $this->importCookie($cookieData, $context);
                if ($result['created']) {
                    $stats['cookiesCreated']++;
                } else {
                    $stats['cookiesUpdated']++;
                }

                // Import cookie items
                if (isset($cookieData['cookieItems']) && is_array($cookieData['cookieItems'])) {
                    foreach ($cookieData['cookieItems'] as $cookieItemData) {
                        $cookieItemData['cookieId'] = $result['id'];
                        $itemResult = $this->importCookieItem($cookieItemData, $context);
                        if ($itemResult['created']) {
                            $stats['cookieItemsCreated']++;
                        } else {
                            $stats['cookieItemsUpdated']++;
                        }
                    }
                }
            }

            return new JsonResponse([
                'success' => true,
                'message' => 'Import completed successfully',
                'stats' => $stats,
            ]);
        } catch (\Exception $e) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Import failed: ' . $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function exportCategories(Context $context): array
    {
        $criteria = new Criteria();
        $criteria->addSorting(new FieldSorting('position', FieldSorting::ASCENDING));
        $criteria->addAssociation('translations');

        $categories = $this->categoryRepository->search($criteria, $context);

        $result = [];
        /** @var \WSC\WSCPluginSWCookieOrestBida\Core\Content\CookieCategory\CookieCategoryEntity $category */
        foreach ($categories as $category) {
            $translations = [];
            if ($category->getTranslations()) {
                /** @var \WSC\WSCPluginSWCookieOrestBida\Core\Content\CookieCategory\Aggregate\CookieCategoryTranslation\CookieCategoryTranslationEntity $translation */
                foreach ($category->getTranslations() as $translation) {
                    $translations[] = [
                        'languageId' => $translation->getLanguageId(),
                        'name' => $translation->getName(),
                        'description' => $translation->getDescription(),
                    ];
                }
            }

            $result[] = [
                'id' => $category->getId(),
                'technicalName' => $category->getTechnicalName(),
                'enabled' => $category->isEnabled(),
                'readOnly' => $category->isReadOnly(),
                'position' => $category->getPosition(),
                'active' => $category->isActive(),
                'translations' => $translations,
            ];
        }

        return $result;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function exportCookies(Context $context): array
    {
        $criteria = new Criteria();
        $criteria->addSorting(new FieldSorting('position', FieldSorting::ASCENDING));
        $criteria->addAssociation('translations');
        $criteria->addAssociation('category');
        $criteria->addAssociation('cookieItems');
        $criteria->addAssociation('cookieItems.translations');

        $cookies = $this->cookieRepository->search($criteria, $context);

        $result = [];
        /** @var \WSC\WSCPluginSWCookieOrestBida\Core\Content\Cookie\CookieEntity $cookie */
        foreach ($cookies as $cookie) {
            $translations = [];
            if ($cookie->getTranslations()) {
                /** @var \WSC\WSCPluginSWCookieOrestBida\Core\Content\Cookie\Aggregate\CookieTranslation\CookieTranslationEntity $translation */
                foreach ($cookie->getTranslations() as $translation) {
                    $translations[] = [
                        'languageId' => $translation->getLanguageId(),
                        'name' => $translation->getName(),
                        'description' => $translation->getDescription(),
                        'privacyPolicyUrl' => $translation->getPrivacyPolicyUrl(),
                        'dataCollected' => $translation->getDataCollected(),
                        'dataPurpose' => $translation->getDataPurpose(),
                    ];
                }
            }

            $cookieItems = [];
            if ($cookie->getCookieItems()) {
                /** @var \WSC\WSCPluginSWCookieOrestBida\Core\Content\CookieItem\CookieItemEntity $cookieItem */
                foreach ($cookie->getCookieItems() as $cookieItem) {
                    $itemTranslations = [];
                    if ($cookieItem->getTranslations()) {
                        /** @var \WSC\WSCPluginSWCookieOrestBida\Core\Content\CookieItem\Aggregate\CookieItemTranslation\CookieItemTranslationEntity $translation */
                        foreach ($cookieItem->getTranslations() as $translation) {
                            $itemTranslations[] = [
                                'languageId' => $translation->getLanguageId(),
                                'description' => $translation->getDescription(),
                            ];
                        }
                    }

                    $cookieItems[] = [
                        'id' => $cookieItem->getId(),
                        'name' => $cookieItem->getName(),
                        'lifetime' => $cookieItem->getLifetime(),
                        'active' => $cookieItem->isActive(),
                        'position' => $cookieItem->getPosition(),
                        'translations' => $itemTranslations,
                    ];
                }
            }

            $result[] = [
                'id' => $cookie->getId(),
                'categoryId' => $cookie->getCategoryId(),
                'categoryTechnicalName' => $cookie->getCategory()?->getTechnicalName(),
                'technicalName' => $cookie->getTechnicalName(),
                'regexPattern' => $cookie->getRegexPattern(),
                'provider' => $cookie->getProvider(),
                'duration' => $cookie->getDuration(),
                'type' => $cookie->getType(),
                'scriptUrl' => $cookie->getScriptUrl(),
                'active' => $cookie->isActive(),
                'position' => $cookie->getPosition(),
                'legalBasis' => $cookie->getLegalBasis(),
                'processingLocation' => $cookie->getProcessingLocation(),
                'translations' => $translations,
                'cookieItems' => $cookieItems,
            ];
        }

        return $result;
    }

    /**
     * @param array<string, mixed> $data
     *
     * @return array{id: string, created: bool}
     */
    private function importCategory(array $data, Context $context): array
    {
        // Check if category with this technical name already exists
        $existingId = $this->findCategoryIdByTechnicalName($data['technicalName'], $context);

        $categoryData = [
            'technicalName' => $data['technicalName'],
            'enabled' => $data['enabled'] ?? false,
            'readOnly' => $data['readOnly'] ?? false,
            'position' => $data['position'] ?? 0,
            'active' => $data['active'] ?? true,
        ];

        // Handle translations
        if (isset($data['translations']) && is_array($data['translations'])) {
            $categoryData['translations'] = [];
            foreach ($data['translations'] as $translation) {
                $categoryData['translations'][$translation['languageId']] = [
                    'name' => $translation['name'] ?? '',
                    'description' => $translation['description'] ?? '',
                ];
            }
        }

        if ($existingId) {
            $categoryData['id'] = $existingId;
            $this->categoryRepository->update([$categoryData], $context);
            return ['id' => $existingId, 'created' => false];
        } else {
            $newId = Uuid::randomHex();
            $categoryData['id'] = $newId;
            $this->categoryRepository->create([$categoryData], $context);
            return ['id' => $newId, 'created' => true];
        }
    }

    /**
     * @param array<string, mixed> $data
     *
     * @return array{id: string, created: bool}
     */
    private function importCookie(array $data, Context $context): array
    {
        // Check if cookie with this technical name already exists
        $existingId = $this->findCookieIdByTechnicalName($data['technicalName'], $context);

        $cookieData = [
            'categoryId' => $data['categoryId'],
            'technicalName' => $data['technicalName'],
            'regexPattern' => $data['regexPattern'] ?? null,
            'provider' => $data['provider'] ?? null,
            'duration' => $data['duration'] ?? null,
            'type' => $data['type'] ?? null,
            'scriptUrl' => $data['scriptUrl'] ?? null,
            'active' => $data['active'] ?? true,
            'position' => $data['position'] ?? 0,
            'legalBasis' => $data['legalBasis'] ?? null,
            'processingLocation' => $data['processingLocation'] ?? null,
        ];

        // Handle translations
        if (isset($data['translations']) && is_array($data['translations'])) {
            $cookieData['translations'] = [];
            foreach ($data['translations'] as $translation) {
                $cookieData['translations'][$translation['languageId']] = [
                    'name' => $translation['name'] ?? '',
                    'description' => $translation['description'] ?? '',
                    'privacyPolicyUrl' => $translation['privacyPolicyUrl'] ?? '',
                    'dataCollected' => $translation['dataCollected'] ?? '',
                    'dataPurpose' => $translation['dataPurpose'] ?? '',
                ];
            }
        }

        if ($existingId) {
            $cookieData['id'] = $existingId;
            $this->cookieRepository->update([$cookieData], $context);
            return ['id' => $existingId, 'created' => false];
        } else {
            $newId = Uuid::randomHex();
            $cookieData['id'] = $newId;
            // Neue Cookies erscheinen zunaechst in allen Storefront-Verkaufskanaelen (der Export enthaelt
            // keine Verkaufskanal-IDs, sie sind je Installation verschieden). Bestehende Zuordnungen bleiben.
            $cookieData['salesChannels'] = array_map(
                static fn (string $id): array => ['id' => $id],
                $this->storefrontSalesChannelIds($context)
            );
            $this->cookieRepository->create([$cookieData], $context);
            return ['id' => $newId, 'created' => true];
        }
    }

    /**
     * @return list<string>
     */
    private function storefrontSalesChannelIds(Context $context): array
    {
        $criteria = new Criteria();
        $criteria->addFilter(new EqualsFilter('typeId', Defaults::SALES_CHANNEL_TYPE_STOREFRONT));

        return $this->salesChannelRepository->searchIds($criteria, $context)->getIds();
    }

    /**
     * @param array<string, mixed> $data
     *
     * @return array{id: string, created: bool}
     */
    private function importCookieItem(array $data, Context $context): array
    {
        // Check if cookie item with this name and cookie ID already exists
        $existingId = $this->findCookieItemIdByNameAndCookie($data['name'], $data['cookieId'], $context);

        $itemData = [
            'cookieId' => $data['cookieId'],
            'name' => $data['name'],
            'lifetime' => $data['lifetime'] ?? null,
            'active' => $data['active'] ?? true,
            'position' => $data['position'] ?? 0,
        ];

        // Handle translations
        if (isset($data['translations']) && is_array($data['translations'])) {
            $itemData['translations'] = [];
            foreach ($data['translations'] as $translation) {
                $itemData['translations'][$translation['languageId']] = [
                    'description' => $translation['description'] ?? '',
                ];
            }
        }

        if ($existingId) {
            $itemData['id'] = $existingId;
            $this->cookieItemRepository->update([$itemData], $context);
            return ['id' => $existingId, 'created' => false];
        } else {
            $newId = Uuid::randomHex();
            $itemData['id'] = $newId;
            $this->cookieItemRepository->create([$itemData], $context);
            return ['id' => $newId, 'created' => true];
        }
    }

    private function findCategoryIdByTechnicalName(string $technicalName, Context $context): ?string
    {
        $criteria = new Criteria();
        $criteria->addFilter(new \Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\EqualsFilter('technicalName', $technicalName));
        $criteria->setLimit(1);

        $result = $this->categoryRepository->searchIds($criteria, $context);
        $ids = $result->getIds();

        return !empty($ids) ? $ids[0] : null;
    }

    private function findCookieIdByTechnicalName(string $technicalName, Context $context): ?string
    {
        $criteria = new Criteria();
        $criteria->addFilter(new \Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\EqualsFilter('technicalName', $technicalName));
        $criteria->setLimit(1);

        $result = $this->cookieRepository->searchIds($criteria, $context);
        $ids = $result->getIds();

        return !empty($ids) ? $ids[0] : null;
    }

    private function findCookieItemIdByNameAndCookie(string $name, string $cookieId, Context $context): ?string
    {
        $criteria = new Criteria();
        $criteria->addFilter(new \Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\EqualsFilter('name', $name));
        $criteria->addFilter(new \Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\EqualsFilter('cookieId', $cookieId));
        $criteria->setLimit(1);

        $result = $this->cookieItemRepository->searchIds($criteria, $context);
        $ids = $result->getIds();

        return !empty($ids) ? $ids[0] : null;
    }
}
