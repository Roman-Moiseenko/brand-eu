<?php

namespace App\Console\Commands\Test;

use App\Modules\Catalog\Domain\Interfaces\BrandRepositoryInterface;
use App\Modules\Parser\Domain\Interfaces\ParserCategoryRepositoryInterface;
use App\Modules\Parser\Infrastructure\Services\BabolatParserService;
use App\Modules\Parser\Infrastructure\Services\NBParserService;
use App\Modules\Parser\Infrastructure\Services\YonexParserService;
use Illuminate\Console\Command;

class TestParserCommand extends Command
{
    protected $signature = 'parser:test';
    protected $description = 'Парсер тест';

    public function handle(
        YonexParserService                $yonexParserService,
        BabolatParserService              $babolatParserService,
        NBParserService                   $nbParserService,
        ParserCategoryRepositoryInterface $categoryRepository,
        BrandRepositoryInterface          $brandRepository,
    ): void
    {

        /*
                     $this->info('Парсим NB');
                      $url = 'https://newbalance.pl/buty_unisex_new_balance_u5302nu_niebieskie';
                      $categoryId = 130;
                      $product = $nbParserService->GetParserProduct($url, $categoryId);
                      $this->inf$product->name ?? 'Ошибка загрузки');

                      $this->info('Парсим Babolat');
                      $url = 'https://babolat-tenis.pl/3336-13138-babolat-basic-logo-cap-junior-red-rose.html#/77-kolor-rozowy';
                      $categoryId = 59;
                      $product = $babolatParserService->GetParserProduct($url, $categoryId);
                      $this->info($product->name ?? 'Ошибка загрузки');

      */

                $this->info('Yonex Babolat');
                $url = 'https://www.yonex.pl/tenis/rakiety-do-tenisa/ezone/ezone-ace-260g-espresso-brown';
                $categoryId = 776;
                $product = $yonexParserService->GetParserProduct($url, $categoryId);
                $this->info($product->name ?? 'Ошибка загрузки');


        /*      $categories = $categoryRepository->getActiveLeaves($brand->id);  //быстрая операция, запрос в БД


              foreach ($categories as $category) {
                  $urls = $yonexParserService->getListProductsByCategory($category->url);

                  dd($urls);
              }

      */
        //dd($cats);

    }
}
