<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Presentation\Http\Controllers\Web;

use App\Modules\Catalog\Application\Actions\TagProduct\AttachProductsToTagUseCase;
use App\Modules\Catalog\Application\Actions\TagProduct\DetachProductsToTagUseCase;
use App\Modules\Catalog\Application\Actions\TagProduct\ListProductByTagQuery;
use App\Modules\Shared\Domain\Entities\UserPermission;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

readonly class TagProductController
{
    public function __construct(
        private ListProductByTagQuery       $listProductByTagQuery,
        private AttachProductsToTagUseCase  $attachProductsToTagUseCase,
        private DetachProductsToTagUseCase  $detachProductsToTagUseCase,
    )
    {
    }

    /**
     * Список товаров метки (для TableRelation).
     * GET /admin/catalog/tag/{id}/products
     */
    public function tagProducts(int $id, Request $request): JsonResponse
    {
        $page = $request->integer('page', 1);
        $perPage = $request->integer('per_page', 15);

        $list = $this->listProductByTagQuery->execute($id, $perPage, $page);

        return response()->json($list, Response::HTTP_OK);
    }

    /**
     * Добавить товары к метке (attach — дополняет существующие).
     * POST /admin/catalog/tag/{id}/products/attach
     */
    public function attachTagProducts(int $id, Request $request, UserPermission $userPermission): RedirectResponse
    {
        $productIds = [];

        if ($request->has('product_id')) {
            $productIds[] = $request->integer('product_id');
        } else {
            $data = $request->input('products', []);
            if (count($data) === 0) {
                throw new \DomainException('Нет данных');
            }

            if (is_array($data[0])) {
                foreach ($data as $item) {
                    $productIds[] = $item['product_id'];
                }
            } else {
                $productIds = $data;
            }
        }

        $this->attachProductsToTagUseCase->execute($id, $productIds, $userPermission);

        return redirect()->back()->with('success', 'Товары добавлены');
    }

    /**
     * Исключить товар из метки.
     * DELETE /admin/catalog/tag/{id}/exclude/{productId}
     */
    public function exclude(int $id, int $productId, UserPermission $userPermission): JsonResponse
    {
        $this->detachProductsToTagUseCase->execute($id, [$productId], $userPermission);

        return response()->json(['message' => 'Товар исключён'], Response::HTTP_OK);
    }
}
