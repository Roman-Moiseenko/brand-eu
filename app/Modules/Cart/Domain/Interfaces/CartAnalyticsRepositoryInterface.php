<?php

declare(strict_types=1);

namespace App\Modules\Cart\Domain\Interfaces;

use DateTimeImmutable;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * CartAnalyticsRepositoryInterface — read-only контракт агрегатов корзины.
 *
 * Отдаёт готовые read-модели (массивы) для отчётов. Модуль Analytics
 * не должен знать про модели Cart или про реализацию репозитория —
 * он получает «чистые данные» через Application Query модуля Cart.
 */
interface CartAnalyticsRepositoryInterface
{
    /**
     * Добавления в корзину по дням (CartCookie + CartStorage).
     *
     * @return array<int, array{date: string, cookie: int, storage: int, total: int}>
     */
    public function getDailyAdds(DateTimeImmutable $from, DateTimeImmutable $to): array;

    /**
     * Товары, лежащие в корзинах, с разбивкой по незарегистрированным
     * (CartCookie) и зарегистрированным (CartStorage) корзинам.
     *
     * @return LengthAwarePaginator<int, array{product_id: int, name: string, cookie: int, storage: int, total: int}>
     */
    public function getProductsInCart(int $perPage = 20, int $page = 1): LengthAwarePaginator;

    /**
     * Действующие корзины для отчёта: незарегистрированные (guest) и
     * зарегистрированные (client), по каждому товару — название и суммарное
     * количество, отсортированные по убыванию количества.
     *
     * @return array{guest: array<int, array{name: string, quantity: float|int}>, client: array<int, array{name: string, quantity: float|int}>}
     */
    public function getCartTables(): array;
}
