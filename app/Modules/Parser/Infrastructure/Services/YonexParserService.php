<?php

namespace App\Modules\Parser\Infrastructure\Services;

use App\Modules\Base\Service\HttpPage;
use App\Modules\Catalog\Application\Actions\Modification\FindModificationByProduct;
use App\Modules\Catalog\Application\Actions\Product\NotSaleProductByParserUseCase;
use App\Modules\Catalog\Application\Actions\Product\ToggleSaleProductUseCase;
use App\Modules\Catalog\Application\Services\CreateModificationByProductService;
use App\Modules\Catalog\Application\Services\ModificationValuesResolver;
use App\Modules\Catalog\Domain\Entities\ProductEntity;
use App\Modules\Catalog\Domain\Interfaces\AttributeRepositoryInterface;
use App\Modules\Catalog\Domain\Interfaces\BrandRepositoryInterface;
use App\Modules\Catalog\Domain\Interfaces\ModificationRepositoryInterface;
use App\Modules\Parser\Application\Actions\Category\CreateParserCategoryUseCase;
use App\Modules\Parser\Application\DTOs\Category\ParserCategoryCreateData;
use App\Modules\Parser\Application\Interfaces\ParserServiceInterface;
use App\Modules\Parser\Infrastructure\Persistence\ParserProductRepository;
use App\Modules\Parser\Infrastructure\Services\Yonex\CategoryParserService;
use App\Modules\Parser\Infrastructure\Services\Yonex\ProductListParserService;
use App\Modules\Parser\Infrastructure\Services\Yonex\ProductParserService;

class YonexParserService implements ParserServiceInterface
{
    public const string URL_CATEGORIES = 'https://www.yonex.pl';
    private const string BRAND_NAME = 'Yonex';
    public function __construct(
        private readonly HttpPage $httpPage,
        private readonly BrandRepositoryInterface $brandRepository,
        private readonly CategoryParserService $categoryParserService,
        private readonly CreateParserCategoryUseCase $createParserCategoryUseCase,
        private readonly ProductListParserService $productListParserService,
        private readonly ProductParserService $productParserService,
        private readonly ModificationRepositoryInterface $modificationRepository,
       // private readonly AttributeRepositoryInterface    $attributeRepository,
        private readonly ModificationValuesResolver      $modificationValuesResolver,
        private readonly CreateModificationByProductService $createModificationService,
        private readonly FindModificationByProduct $findModificationByProduct,
        private readonly NotSaleProductByParserUseCase $notSaleProductByParserUseCase,
    )
    {

    }
    public function getListCategories(): array
    {
        //Получаем базовый список категорий главной страницы
        $page = $this->httpPage->getPage(self::URL_CATEGORIES, '', true, false);
        $categories = $this->categoryParserService->getMain($page, self::URL_CATEGORIES);
        //Пройтись по конечным дочерним, и спарсить список подкатегорий

        foreach ($categories as &$cat1) {
            foreach ($cat1['children'] as &$cat2) {
                $url = $cat2['url'];
                $page = $this->httpPage->getPage($url, '', true, false);
                $cat2['children'] = $this->categoryParserService->getChildren($page, $url);
            }
        }

        return $categories;
    }

    public function addCategory($categoryData, ?int $parent_id = null): bool
    {
        $brand = $this->brandRepository->getByName(self::BRAND_NAME);
        $dto = new ParserCategoryCreateData(
            name: $categoryData['name'],
            code: $categoryData['id'] ?? $categoryData['name'],
            brandId: $brand->id,
            parentId: $parent_id,
            url: $categoryData['url'] ?? '',
        );
        $categoryEntity = $this->createParserCategoryUseCase->execute($dto);

        if (!empty($categoryData['children'])) {
            foreach ($categoryData['children'] as $child) {
                $this->addCategory($child, $categoryEntity->id);
            }
        }
        return true;
    }

    public function getListProductsByCategory(string $categoryUrl): array
    {
        $categoryUrl = $categoryUrl . '?limit=120';
        $page = $this->httpPage->getPage($categoryUrl, '', true, false);
        return $this->productListParserService->execute($page);
    }

    public function GetParserProduct($productData, $categoryId):? ProductEntity
    {
        $url = is_array($productData) ? $productData[0] : $productData;
        $page = $this->httpPage->getPage($url, '', true, false);
        $productEntity =  $this->productParserService->create($page, $categoryId);
        if (is_null($productEntity)) return null; //FixMe Данные не считываются - сделать лог
        if (is_array($productData)) { //Товаров несколько, они по цветам

            //Ищем модификацию по базовому товару. Если её ещё нет — создаём по атрибуту "Цвет"
            $modification = $this->findModificationByProduct->execute($productEntity->id);
            if ($modification === null) {
                $modification = $this->createModificationService->byColor($productEntity);
            }

            for ($index = 1; $index < count($productData); $index++) {
                $page = $this->httpPage->getPage($productData[$index], '', true, false);
                $_productEntity =  $this->productParserService->create($page, $categoryId);
                if (is_null($_productEntity)) continue; //FixMe Данные не считываются - сделать лог

                //Если товара ещё нет в модификации — добавляем его
                if (!isset($modification->products[$_productEntity->id])) {
                    $values = $this->modificationValuesResolver->forProduct(
                        productId: $_productEntity->id,
                        attributes: $modification->attributes,
                    );
                    $modification->addProduct($_productEntity->id, $values->toArray());
                    $modification = $this->modificationRepository->save($modification);
                }
            }
        }
        return $productEntity;
    }

    public function GetAvailability($url, $parserProductId): void
    {
        $page = $this->httpPage->getPage($url, '', true, false);

        if (is_null($page)) {
            $this->notSaleProductByParserUseCase->execute($parserProductId);
        } else {
            $this->productParserService->availability($page, $parserProductId);
        }
    }

    public function ScraperCategories(): void
    {
    }

    public function ScraperAvailable(): void
    {
    }
}
