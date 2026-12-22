<?php

declare(strict_types=1);

namespace App\Modules\Analytics\Application\Queries\Report;

use App\Modules\Analytics\Application\DTOs\Analytics\AnalyticsFilterData;
use App\Modules\Analytics\Domain\Interfaces\AnalyticsReportRepositoryInterface;

/**
 * GetCartAdditionsQuery — товары, добавленные в корзину (action `cart_add`).
 *
 * Источник данных — таблица analytics_actions (append-only), а не реальные
 * корзины CartCookie/CartStorage.
 */
readonly class GetCartAdditionsQuery
{
    public function __construct(
        private AnalyticsReportRepositoryInterface $reports,
    ) {
    }

    /**
     * @return array<int, array{name: string, quantity: float|int}>
     */
    public function execute(AnalyticsFilterData $filter): array
    {
        return $this->reports->cartAdditions($filter->getFrom(), $filter->getTo());
    }
}
