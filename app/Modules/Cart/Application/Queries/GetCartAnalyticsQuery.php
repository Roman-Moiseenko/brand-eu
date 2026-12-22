<?php

declare(strict_types=1);

namespace App\Modules\Cart\Application\Queries;

use App\Modules\Cart\Domain\Interfaces\CartAnalyticsRepositoryInterface;
use DateTimeImmutable;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * GetCartAnalyticsQuery — отдаёт «чистые данные» по корзинам для модуля Analytics.
 *
 * Вся выборка остаётся внутри модуля Cart: Analytics не знает ни про модели
 * Cart, ни про репозиторий — он лишь получает готовые массивы/пагинатор.
 */
readonly class GetCartAnalyticsQuery
{
    public function __construct(
        private CartAnalyticsRepositoryInterface $cartAnalyticsRepository,
    ) {
    }

    /**
     * @return array{daily: array, products: LengthAwarePaginator}
     */
    public function execute(DateTimeImmutable $from, DateTimeImmutable $to, int $perPage = 20, int $page = 1): array
    {
        return [
            'daily' => $this->cartAnalyticsRepository->getDailyAdds($from, $to),
            'products' => $this->cartAnalyticsRepository->getProductsInCart($perPage, $page),
        ];
    }

    /**
     * Действующие корзины для отчёта: guest (незарегистрированные) и client
     * (зарегистрированные), с названием товара и суммарным количеством.
     *
     * @return array{guest: array, client: array}
     */
    public function tables(): array
    {
        return $this->cartAnalyticsRepository->getCartTables();
    }
}
