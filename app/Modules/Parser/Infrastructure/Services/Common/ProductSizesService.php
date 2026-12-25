<?php

declare(strict_types=1);

namespace App\Modules\Parser\Infrastructure\Services\Common;

use App\Modules\Catalog\Application\Actions\Product\AddSizeToProductUseCase;
use App\Modules\Catalog\Application\Actions\Product\EditPage\SetProductSizesUseCase;
use App\Modules\Catalog\Application\Actions\SizeGrid\AddSizeToGridUseCase;
use App\Modules\Catalog\Application\DTOs\Product\EditPage\UpdateProductSizesData;
use App\Modules\Catalog\Domain\Entities\ProductSizeEntity;
use App\Modules\Catalog\Domain\Entities\SizeGridEntity;
use App\Modules\Catalog\Domain\Interfaces\ProductSizeRepositoryInterface;
use App\Modules\Catalog\Domain\Interfaces\SizeGridRepositoryInterface;
use App\Modules\Parser\Domain\Entities\ParserProductSizeEntity;
use App\Modules\Parser\Infrastructure\Mappers\SizeMapper;

/**
 * Общий сервис настройки размерной сетки товара по спарсенным размерам.
 *
 * Вынесен, чтобы убрать дублирование кода работы с размерной сеткой
 * из Babolat, NB, Yonex парсеров и CreateProductFromScraperService:
 *   - build()     — первоначальное создание размеров товара;
 *   - reconcile() — актуализация размеров уже созданного товара (availability),
 *                   включая отключение исчезнувших размеров и исключение задвоения.
 */
readonly class ProductSizesService
{
    public function __construct(
        private ProductSizeRepositoryInterface $productSizeRepository,
        private SizeGridRepositoryInterface $sizeGridRepository,
        private SetProductSizesUseCase $setProductSizesUseCase,
        private SizeMapper $sizeMapper,
        private AddSizeToGridUseCase $addSizeToGridUseCase,
        private AddSizeToProductUseCase $addSizeToProductUseCase,
    ) {
    }

    /**
     * Первичная настройка размерной сетки товара.
     *
     * @param int $productId
     * @param int|null $sizeGridId
     * @param array<int, array{size: string, width?: string, sku?: string, price?: float, available?: bool}> $sizes
     * @param bool $addMissing Добавлять отсутствующий размер в сетку и товар
     * @param string|null $brandName Имя бренда для SizeMapper
     *
     * @return ParserProductSizeEntity[]
     */
    public function build(
        int $productId,
        ?int $sizeGridId,
        array $sizes,
        bool $addMissing = false,
        ?string $brandName = null,
    ): array {
        if ($sizeGridId === null) {
            return [];
        }

        $this->setProductSizesUseCase->execute(new UpdateProductSizesData($productId, $sizeGridId));

        $grid = $this->sizeGridRepository->getById($sizeGridId);
        $desiredActive = $this->defaultDesiredActive($grid);

        $sizeDimension = $grid->dimensions[0]->code ?? 'size';
        $hasWidth = $grid->hasDimension('width');
        $productSizes = $this->productSizeRepository->getByProductId($productId);

        $sizesForParser = [];
        $processedKeys = [];

        foreach ($sizes as $sizeData) {
            if (!is_array($sizeData)) {
                continue;
            }

            $sizeOriginal = (string) ($sizeData['size'] ?? '');
            if ($sizeOriginal === '') {
                continue;
            }

            $sizeProduct = $this->sizeMapper->map($sizeOriginal, $brandName);
            $matchValues = $this->matchValues($sizeDimension, $hasWidth, $sizeProduct, $sizeData);

            // Исключаем задвоение размеров
            $matchKey = ProductSizeEntity::keyFromValues($matchValues);
            if (isset($processedKeys[$matchKey])) {
                continue;
            }
            $processedKeys[$matchKey] = true;

            $sizeEntity = $this->findSizeEntity($productSizes, $matchValues);

            if ($sizeEntity === null && $addMissing) {
                $sizeGridValue = $this->addSizeToGridUseCase->execute($grid->id, $sizeProduct);
                $sizeEntity = $this->addSizeToProductUseCase->execute($sizeGridValue->id, $grid->id, $productId);
                $grid = $this->sizeGridRepository->getById($grid->id);
            }

            if ($sizeEntity === null) {
                continue;
            }

            $available = (bool) ($sizeData['available'] ?? true);
            if ($available) {
                $desiredActive[$sizeEntity->key()] = true;
            }

            $sizesForParser[] = ParserProductSizeEntity::create(
                productSizeId: $sizeEntity->id,
                sizeOriginal: $sizeOriginal,
                size: $sizeProduct,
                sku: (string) ($sizeData['sku'] ?? ''),
                price: (float) ($sizeData['price'] ?? 0),
                available: $available,
            );
        }

        $this->productSizeRepository->rebuildForProduct($productId, $grid, $desiredActive);

        return $sizesForParser;
    }

    /**
     * Актуализация размеров уже созданного товара (для availability).
     *
     * Обновляет существующие размеры parser-товара, добавляет новые, отключает
     * исчезнувшие и перестраивает активный размерный ряд товара.
     *
     * @param int $productId
     * @param int|null $sizeGridId
     * @param ParserProductSizeEntity[] $parserSizes Текущие размеры parser-товара
     * @param array<int, array{size: string, width?: string, sku?: string, price?: float, available?: bool}> $sizes
     * @param string|null $brandName
     *
     * @return array{sizes: ParserProductSizeEntity[], changed: bool}
     */
    public function reconcile(
        int $productId,
        ?int $sizeGridId,
        array $parserSizes,
        array $sizes,
        ?string $brandName = null,
    ): array {
        if ($sizeGridId === null) {
            return ['sizes' => $parserSizes, 'changed' => false];
        }

        // Гарантируем наличие вариантов размеров товара (если они были удалены)
        $this->setProductSizesUseCase->execute(new UpdateProductSizesData($productId, $sizeGridId));

        $grid = $this->sizeGridRepository->getById($sizeGridId);
        $desiredActive = $this->defaultDesiredActive($grid);

        $sizeDimension = $grid->dimensions[0]->code ?? 'size';
        $hasWidth = $grid->hasDimension('width');
        $productSizes = $this->productSizeRepository->getByProductId($productId);

        $existingByKey = [];
        foreach ($parserSizes as $existingSize) {
            if ($existingSize->values !== []) {
                $existingByKey[ProductSizeEntity::keyFromValues($existingSize->values)] = $existingSize;
            }
        }

        $sizesForParser = [];
        $processedKeys = [];
        $changed = false;

        foreach ($sizes as $sizeData) {
            if (!is_array($sizeData)) {
                continue;
            }

            $sizeOriginal = (string) ($sizeData['size'] ?? '');
            if ($sizeOriginal === '') {
                continue;
            }

            $sizeProduct = $this->sizeMapper->map($sizeOriginal, $brandName);
            $matchValues = $this->matchValues($sizeDimension, $hasWidth, $sizeProduct, $sizeData);
            $matchKey = ProductSizeEntity::keyFromValues($matchValues);
            $processedKeys[$matchKey] = true;

            $sizeEntity = $this->findSizeEntity($productSizes, $matchValues);
            if ($sizeEntity === null) {
                continue;
            }

            $available = (bool) ($sizeData['available'] ?? true);
            if ($available) {
                $desiredActive[$sizeEntity->key()] = true;
            }

            $sku = (string) ($sizeData['sku'] ?? '');
            $price = (float) ($sizeData['price'] ?? 0);

            if (isset($existingByKey[$sizeEntity->key()])) {
                /** @var ParserProductSizeEntity $parserSize */
                $parserSize = $existingByKey[$sizeEntity->key()];
                if ($parserSize->available !== $available) {
                    $changed = true;
                }
                $parserSize->available = $available;
                $parserSize->sizeOriginal = $sizeOriginal;
                $parserSize->size = $sizeProduct;
                $parserSize->sku = $sku;
                $parserSize->price = $price;
                $sizesForParser[] = $parserSize;
            } else {
                // Появился новый размер — добавляем в parser-товар
                $changed = true;
                $sizesForParser[] = ParserProductSizeEntity::create(
                    productSizeId: $sizeEntity->id,
                    sizeOriginal: $sizeOriginal,
                    size: $sizeProduct,
                    sku: $sku,
                    price: $price,
                    available: $available,
                );
            }
        }

        // Отключаем размеры, которых больше нет в $sizes
        foreach ($parserSizes as $existingSize) {
            if ($existingSize->values === []) {
                $sizesForParser[] = $existingSize;
                continue;
            }

            $key = ProductSizeEntity::keyFromValues($existingSize->values);
            if (isset($processedKeys[$key])) {
                continue;
            }

            if ($existingSize->available !== false) {
                $changed = true;
            }
            $existingSize->available = false;
            $sizesForParser[] = $existingSize;
        }

        // Применяем размерный ряд товара
        $this->productSizeRepository->rebuildForProduct($productId, $grid, $desiredActive);

        return ['sizes' => $sizesForParser, 'changed' => $changed];
    }

    /**
     * @return array<string, bool> Канонический ключ => isActive (по умолчанию все false)
     */
    private function defaultDesiredActive(SizeGridEntity $grid): array
    {
        $desiredActive = [];
        foreach ($grid->getCombinations() as $values) {
            $desiredActive[ProductSizeEntity::keyFromValues($values)] = false;
        }

        return $desiredActive;
    }

    /**
     * Значения осей, по которым ищем вариант товара.
     *
     * @param array<string, mixed> $sizeData
     * @return array<string, string>
     */
    private function matchValues(string $sizeDimension, bool $hasWidth, string $sizeProduct, array $sizeData): array
    {
        $values = [$sizeDimension => $sizeProduct];

        if ($hasWidth) {
            $width = trim((string) ($sizeData['width'] ?? ''));
            if ($width !== '') {
                $values['width'] = $width;
            }
        }

        return $values;
    }

    /**
     * Ищет вариант товара по переданным значениям осей (по всем указанным осям).
     *
     * @param ProductSizeEntity[] $productSizes
     * @param array<string, string> $matchValues
     */
    private function findSizeEntity(array $productSizes, array $matchValues): ?ProductSizeEntity
    {
        foreach ($productSizes as $productSize) {
            $found = true;
            foreach ($matchValues as $code => $value) {
                if (($productSize->values[$code] ?? null) !== $value) {
                    $found = false;
                    break;
                }
            }

            if ($found) {
                return $productSize;
            }
        }

        return null;
    }
}
