<?php

declare(strict_types=1);

namespace App\Modules\Cart\Infrastructure\Persistence;

use App\Modules\Cart\Domain\Interfaces\CartAnalyticsRepositoryInterface;
use App\Modules\Cart\Infrastructure\Models\CartCookie;
use App\Modules\Cart\Infrastructure\Models\CartStorage;
use App\Modules\Catalog\Infrastructure\Models\Product;
use DateInterval;
use DatePeriod;
use DateTimeImmutable;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

/**
 * CartAnalyticsRepository — read-only агрегаты по корзинам.
 *
 * Считает метрики напрямую из таблиц cart_cookie и cart_storage.
 * Результат — ассоциативные массивы (read-модели), без Domain Entity.
 */
class CartAnalyticsRepository implements CartAnalyticsRepositoryInterface
{
    public function getDailyAdds(DateTimeImmutable $from, DateTimeImmutable $to): array
    {
        $cookie = CartCookie::query()
            ->whereBetween('created_at', [$from, $to])
            ->selectRaw('DATE(created_at) as d, COUNT(*) as cookie_count')
            ->groupBy('d')
            ->pluck('cookie_count', 'd');

        $storage = CartStorage::query()
            ->whereBetween('created_at', [$from, $to])
            ->selectRaw('DATE(created_at) as d, COUNT(*) as storage_count')
            ->groupBy('d')
            ->pluck('storage_count', 'd');

        $period = new DatePeriod(
            $from->setTime(0, 0),
            new DateInterval('P1D'),
            $to->modify('+1 day')->setTime(0, 0),
        );

        $result = [];
        foreach ($period as $date) {
            $key = $date->format('Y-m-d');
            $cookieCount = (int) ($cookie[$key] ?? 0);
            $storageCount = (int) ($storage[$key] ?? 0);

            $result[] = [
                'date' => $key,
                'cookie' => $cookieCount,
                'storage' => $storageCount,
                'total' => $cookieCount + $storageCount,
            ];
        }

        return $result;
    }

    public function getProductsInCart(int $perPage = 20, int $page = 1): LengthAwarePaginator
    {
        $cookie = CartCookie::query()
            ->select('product_id')
            ->selectRaw('COUNT(*) as cookie_count')
            ->groupBy('product_id');

        $storage = CartStorage::query()
            ->select('product_id')
            ->selectRaw('COUNT(*) as storage_count')
            ->groupBy('product_id');

        return Product::without('brand')
            ->select('products.id', 'products.name')
            ->selectRaw('COALESCE(cookie.cookie_count, 0) as cookie')
            ->selectRaw('COALESCE(storage.storage_count, 0) as storage')
            ->selectRaw('COALESCE(cookie.cookie_count, 0) + COALESCE(storage.storage_count, 0) as total')
            ->leftJoinSub($cookie, 'cookie', fn($join) => $join->on('cookie.product_id', '=', 'products.id'))
            ->leftJoinSub($storage, 'storage', fn($join) => $join->on('storage.product_id', '=', 'products.id'))
            ->where(fn($query) => $query
                ->whereNotNull('cookie.product_id')
                ->orWhereNotNull('storage.product_id'))
            ->orderByDesc('total')
            ->orderBy('products.name')
            ->paginate($perPage, ['*'], 'page', $page)
            ->through(fn($row) => [
                'product_id' => (int) $row->id,
                'name' => $row->name,
                'cookie' => (int) $row->cookie,
                'storage' => (int) $row->storage,
                'total' => (int) $row->total,
            ]);
    }

    public function getCartTables(): array
    {
        return [
            'guest' => $this->cartTable('cart_cookie'),
            'client' => $this->cartTable('cart_storage'),
        ];
    }

    /**
     * Товары действующей корзины (гостевая или зарегистрированная) с суммарным
     * количеством, отсортированные по убыванию количества.
     *
     * @return array<int, array{name: string, quantity: float|int}>
     */
    private function cartTable(string $table): array
    {
        return DB::table($table)
            ->join('products', 'products.id', '=', $table . '.product_id')
            ->select('products.name')
            ->selectRaw('SUM(' . $table . '.quantity) as quantity')
            ->groupBy('products.id', 'products.name')
            ->orderByDesc('quantity')
            ->get()
            ->map(fn($row) => [
                'name' => $row->name,
                'quantity' => (float) $row->quantity,
            ])
            ->all();
    }
}
