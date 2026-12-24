<?php

namespace App\Console\Commands\Test;

use App\Modules\Catalog\Domain\Interfaces\BrandRepositoryInterface;
use App\Modules\Parser\Domain\Interfaces\ParserCategoryRepositoryInterface;
use App\Modules\Parser\Infrastructure\Services\YonexParserService;
use Illuminate\Console\Command;

class YonexTestCommand extends Command
{
    protected $signature = 'parser:yonex';
    protected $description = 'Парсим категории';

    public function handle(
        YonexParserService          $service,
        ParserCategoryRepositoryInterface $categoryRepository,
        BrandRepositoryInterface $brandRepository,
    ): void
    {
        $this->info('Парсим Yonex');

       // $cats = $service->getListCategories();
        $brand = $brandRepository->getByName('Yonex');
        $categories = $categoryRepository->getActiveLeaves($brand->id);  //быстрая операция, запрос в БД


        foreach ($categories as $category) {
            $urls = $service->getListProductsByCategory($category->url);

            dd($urls);
        }



        //dd($cats);

    }
}
