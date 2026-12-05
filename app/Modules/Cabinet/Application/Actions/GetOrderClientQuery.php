<?php

namespace App\Modules\Cabinet\Application\Actions;

use App\Modules\Cabinet\Application\DTOs\Order\OrderClientData;
use App\Modules\Cabinet\Application\DTOs\Order\OrderInfoAdditionData;
use App\Modules\Cabinet\Application\DTOs\Order\OrderInfoData;
use App\Modules\Cabinet\Application\DTOs\Order\OrderInfoItemData;
use App\Modules\Catalog\Domain\Interfaces\ProductSizeRepositoryInterface;
use App\Modules\Guide\Domain\ValueObjects\AdditionType;
use App\Modules\Order\Application\Actions\GetAdditionDataUseCase;
use App\Modules\Order\Application\Actions\GetProductItemDataUseCase;
use App\Modules\Order\Domain\Entities\OrderItemEntity;
use App\Modules\Order\Domain\Interfaces\OrderRepositoryInterface;
use App\Modules\Shared\Application\Actions\GetPhotoThumbUseCase;
use App\Modules\Shared\Application\DTOs\Photo\PhotoThumbData;
use Illuminate\Support\Carbon;

readonly class GetOrderClientQuery
{
    public function __construct(
        private OrderRepositoryInterface      $repository,
        private GetProductItemDataUseCase     $getProductItemDataUseCase,
        private GetPhotoThumbUseCase          $getPhotoThumbUseCase,
        private GetAdditionDataUseCase        $getAdditionDataUseCase,
        private ProductSizeRepositoryInterface $productSizeRepository,
    )
    {
    }

    public function execute(int $orderId): OrderClientData
    {
        $orderEntity = $this->repository->getById($orderId);

        $items = [];
        $amount = 0;
        $baseAmount = 0;
        $amountAddition = 0;
        $delivery = 0;
        $quantity = 0;

        /** @var OrderItemEntity $item */
        foreach ($orderEntity->items as $item) {
            $productItemData = $this->getProductItemDataUseCase->execute($item->productId);
            $dto = new PhotoThumbData(
                imageableId: $productItemData->id,
                modelType: 'catalog.product',
                type: 'gallery',
                thumb: 'mini',
            );

            $sizeInfo = $this->getSizeInfo($item->productId, $item->productSizeId);

            $items[] = new OrderInfoItemData(
                productId: $item->productId,
                productName: $productItemData->name,
                productCode: $productItemData->code,
                productImage: $this->getPhotoThumbUseCase->execute($dto),
                //MAINDO !!!
                productPublished: true,
                productParser: false,
                productSlug: $productItemData->code,

                quantity: $item->quantity,
                baseCost: $item->baseCost,
                sellCost: $item->sellCost,
                preorder: $item->preorder,
                discountId: $item->discountId,
                size: $sizeInfo['size'],
                width: $sizeInfo['width'],

            );
            $quantity += $item->quantity;
            $amount += $item->sellCost * $item->quantity;
            $baseAmount += $item->baseCost * $item->quantity;
        }
        $additions = [];
        foreach ($orderEntity->additions as $addition) {
            $additionGuide = $this->getAdditionDataUseCase->execute($addition->additionId, $orderEntity);
            if ($additionGuide->type == AdditionType::DELIVERY) {
                $delivery += $addition->amount;
                //if (!is_null($additionGuide->calculate)) $delivery += $additionGuide->calculate;
            }
            $additions[] = new OrderInfoAdditionData($additionGuide->name, $addition->quantity, $addition->amount);
            $amountAddition += $addition->amount;
            //if (!is_null($additionGuide->calculate)) $amountAddition += $additionGuide->calculate;
        }

        $info = new OrderInfoData(
            date: Carbon::instance($orderEntity->createdAt)->translatedFormat('d F Y'),
            number: $orderEntity->number,
            totalAmount: $amount + $amountAddition,
            baseAmount: $baseAmount + $amountAddition,
            status: $orderEntity->status->value->getValue(),
            statusName: $orderEntity->status->value->getName(),
            delivery: $delivery,
            address: $orderEntity->isPickup ? 'Самовывоз' : $orderEntity->address->getFullAddress(),
            quantity: $quantity,
            additionAmount: $amountAddition,
            amount: $amount,
        );
        return new OrderClientData(
            id: $orderEntity->id,
            info: $info,
            items: $items,
            additions: $additions,
        );

    }

    /**
     * Возвращает значения размерной сетки для позиции заказа.
     *
     * @return array{size: ?string, width: ?string}
     */
    private function getSizeInfo(int $productId, ?int $productSizeId): array
    {
        if ($productSizeId === null) {
            return ['size' => null, 'width' => null];
        }

        foreach ($this->productSizeRepository->getByProductId($productId) as $sizeEntity) {
            if ($sizeEntity->id === $productSizeId) {
                $values = $sizeEntity->values;

                return [
                    'size' => $values['size'] ?? (count($values) > 0 ? (string) reset($values) : null),
                    'width' => $values['width'] ?? null,
                ];
            }
        }

        return ['size' => null, 'width' => null];
    }
}
