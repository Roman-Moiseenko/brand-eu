<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Domain\Interfaces;

use App\Modules\Catalog\Application\DTOs\Product\FilterProductIndexData;
use App\Modules\Catalog\Application\DTOs\Product\ProductCategoryData;
use App\Modules\Catalog\Domain\Entities\ProductEntity;
use Illuminate\Pagination\LengthAwarePaginator;

interface ProductRepositoryInterface
{
    /**
     * Найти товар по артикулу (code)
     *
     * @param string $code
     * @return ProductEntity|null
     */
    public function findByCode(string $code): ?ProductEntity;
    
    /**
     * Найти товар по коду поиска (code_search)
     *
     * @param string $code
     * @return ProductEntity|null
     */
    public function getByCode(string $code): ?ProductEntity;

    /**
     * Найти товар по ID
     *
     * @param int $id
     * @return ProductEntity
     */
    public function getById(int $id): ProductEntity;

    /**
     * Сохранить товар (создать или обновить)
     *
     * @param ProductEntity $product
     * @return ProductEntity
     */
    public function save(ProductEntity $product): ProductEntity;
    /**
     * Найти товары по ID категории (основной категории).
     * Исключаются модификации (через has('main_modification') / doesntHave('modification')).
     *
     * @param int $categoryId
     * @param int $perPage
     * @param int $page
     * @return LengthAwarePaginator<ProductCategoryData>
     */
    public function findByMainCategoryId(int $categoryId, int $perPage = 15, int $page = 1): LengthAwarePaginator;

    /**
     * Найти все товары категории (основная + привязанные через pivot).
     * Объединённый список без дубликатов по ID товара.
     * Исключаются модификации.
     *
     * @param int $categoryId
     * @param int $perPage
     * @param int $page
     * @return LengthAwarePaginator<ProductCategoryData>
     */
    public function findAllByCategoryId(int $categoryId, int $perPage = 15, int $page = 1): LengthAwarePaginator;

    /**
     * Найти товары по прямому полю brand_id (с пагинацией).
     *
     * @param int $brandId
     * @param int $perPage
     * @param int $page
     * @return LengthAwarePaginator<ProductEntity>
     */
    public function findAllByBrandId(int $brandId, int $perPage = 15, int $page = 1): LengthAwarePaginator;

    /**
     * Найти все товары бренда (без пагинации).
     *
     * @param int $brandId
     * @return ProductEntity[]
     */
    public function getAllByBrandId(int $brandId): array;

    /**
     * Найти товары по ID
     *
     * @param array $ids
     * @param bool $withTrashed Включать удалённые товары (onlyTrashed)
     * @return ProductEntity[]
     */
    public function findByIds(array $ids, bool $withTrashed = false): array;

    /**
     * Для каждого первичного товара модификации (is_primary=true) вернуть
     * ID вторичных товаров (is_primary=false) той же модификации.
     *
     * @param int[] $primaryProductIds ID товаров страницы
     * @return array<int, int[]> primary product_id => secondary product_id[]
     */
    public function findModificationSecondaryProductIds(array $primaryProductIds): array;

    /**
     * Поиск товаров по строке (код, артикул, название).
     *
     * @param string $query Поисковый запрос
     * @param int $limit Максимум результатов
     * @return ProductEntity[]
     */
    public function search(string $query, int $limit = 10): array;

    /**
     * Поиск товаров по строке, исключая переданные ID.
     *
     * @param int[] $excludeIds
     * @return ProductEntity[]
     */
    public function searchExcluding(string $query, array $excludeIds, int $limit = 10): array;

    /**
     * Поиск товаров для добавления в модификацию.
     *
     * Товар должен иметь ВСЕ оси модификации ($attributeIds) и, если заданы
     * фильтры, соответствовать выбранным вариантам ($variantFilters).
     *
     * @param int[] $attributeIds
     * @param array<int, int> $variantFilters attribute_id => variant_id
     * @param int[] $excludeIds
     * @return ProductEntity[]
     */
    public function searchForModification(string $query, array $attributeIds, array $variantFilters, array $excludeIds, int $limit = 10): array;

    public function countProductsByBrandIds($brandIds): array;

    /**
     * @param int[] $seriesIds
     * @return array<int, int>
     */
    public function countProductsBySeriesIds(array $seriesIds): array;

    public function exists(int $productId): bool;

    public function delete(int $id): void;

    public function restore(int $id): void;

    public function forceDelete(int $id): void;

    /**
     * Отфильтрованный список товаров (Catalog/Product/Index).
     *
     * Репозиторий применяет только непустые поля фильтра и пишет в
     * $filter->count число применённых фильтров.
     *
     * @return LengthAwarePaginator<ProductEntity>
     */
    public function filteredPaginated(FilterProductIndexData &$filter): LengthAwarePaginator;

}
