<?php

namespace App\Modules\Order\Application\Services\CreatingServices;

use App\Modules\Accounting\Application\Actions\Trader\GetDefaultTraderIdUseCase;
use App\Modules\Accounting\Domain\ValueObjects\PriceType;
use App\Modules\Auth\Application\Queries\GetInfoWebClientQuery;
use App\Modules\Cabinet\Application\DTOs\Order\OrderCreateData;
use App\Modules\Cart\Application\Actions\GetCartQuery;
use App\Modules\Cart\Application\Actions\RemoveCartItemUseCase;
use App\Modules\Discount\Entity\Coupon;
use App\Modules\Discount\Infrastructure\Models\Promotion;
use App\Modules\Order\Application\Actions\AdditionGuide\GetDeliveryAdditionUseCase;
use App\Modules\Order\Application\Actions\AdditionGuide\GetPolandAdditionUseCase;
use App\Modules\Order\Application\Actions\OrderLogger\CreateOrderLoggerUseCase;
use App\Modules\Order\Application\DTOs\OrderItem\OrderItemData;
use App\Modules\Order\Application\DTOs\OrderLogger\OrderLoggerCreateData;
use App\Modules\Order\Application\Services\OrderCalculateService;
use App\Modules\Order\Domain\Entities\OrderEntity;
use App\Modules\Order\Domain\Interfaces\OrderRepositoryInterface;
use App\Modules\Order\Domain\ValueObjects\OrderSellType;
use App\Modules\Order\Domain\ValueObjects\OrderStatus;
use App\Modules\Order\Infrastructure\Events\OrderHasCreated;
use App\Modules\Order\Infrastructure\Models\Order;
use App\Modules\Shared\Application\DTOs\Lead\LeadSourceFormData;
use App\Modules\Shared\Application\DTOs\Lead\LeadSourceOrderData;
use App\Modules\Shared\Application\Interfaces\TransactionManagerInterface;
use App\Modules\Shared\Infrastructure\Events\LeadFormCollected;
use App\Modules\Shared\Infrastructure\Events\LeadOrderCollected;
use App\Modules\Shop\Application\DTOs\ClientContext;
use Carbon\Carbon;
use Illuminate\Events\Dispatcher;

/**
 * Создание заказа из корзины, цену берем из корзины (пересчет в моемент получения данных)
 */
readonly class CreateOrderFromCartService
{
    public function __construct(
        private TransactionManagerInterface $transactionManager,
        private GetCartQuery                $cartUseCase,
        private RemoveCartItemUseCase       $removeCartItemUseCase,
        private GetInfoWebClientQuery       $getInfoClientQuery,
        private OrderCalculateService       $orderCalculateService,
        private Dispatcher                  $dispatcher,
        private OrderRepositoryInterface    $repository,
        private GetPolandAdditionUseCase    $polandAdditionUseCase,
        private GetDeliveryAdditionUseCase  $deliveryAdditionUseCase,
        private GetDefaultTraderIdUseCase   $traderIdUseCase,
        private CreateOrderLoggerUseCase    $loggerUseCase,
    )
    {

    }

    public function execute(OrderCreateData $dto, ClientContext $clientContext): OrderEntity
    {

        return $this->transactionManager->execute(function () use ($clientContext, $dto) {
            //Создаем пустой заказ
            $orderEntity = new OrderEntity(
                traderId: $this->traderIdUseCase->execute(),
                type: new OrderSellType(Order::ONLINE),
                clientId: $clientContext->id,
                priceType: new PriceType($clientContext->priceType));

            $isParser = false;
            $cartItemIds = [];

            $cartData = $this->cartUseCase->execute($clientContext);

            foreach ($cartData->items as $item) {
                if ($item->check) {

                    if ($item->isParser) $isParser = true; //Хотя бы одна позиция на доставку
                    //Присоединяем к нему товары
                    $itemDto = new OrderItemData(
                        productId: $item->productId,
                        quantity: $item->quantity,
                        basePrice: $item->price,
                        sellPrice: $item->discountPrice ?? $item->price,
                        discountId: $item->discountId,
                        discountType: !is_null($item->discountId) ? Promotion::class : null,
                        preorder: $item->isParser,
                        productSizeId: $item->productSizeId,
                    );
                    $orderEntity->addItem($itemDto);
                    //Запоминаем id позиции корзины, удалим после успешного сохранения заказа
                    $cartItemIds[] = $item->id;

                }
            }

            $clientInfo = $this->getInfoClientQuery->execute($clientContext->id);
            //Добавляем базовые услуги //доставка из польши
            if ($isParser) {
                $addition = $this->polandAdditionUseCase->execute();
                $orderEntity->addAddition($addition->id);
            }

            //Добавляем доставку до региона или по региону
            if (!$clientInfo->isPickup) {
                $addition = $this->deliveryAdditionUseCase->execute($clientInfo->address->regionCode);
                $orderEntity->addAddition($addition->id);
            }

            //Применяем купон
            if (!is_null($dto->coupon) && !is_null($coupon = $this->getCoupon($dto->coupon, $clientContext->id))) {
                $orderEntity->couponId = $coupon->id;
            }

            //Данные из Клиента в Заказ
            $orderEntity->commentClient = $dto->commentClient;
            $orderEntity->isPickup = $clientInfo->isPickup;
            if (!$clientInfo->isPickup) $orderEntity->address = $clientInfo->address;
            //Устанавливаем статусы
            $orderEntity->addStatus(OrderStatus::new());
            $orderEntity = $this->repository->save($orderEntity);

            //Пересчет скидок
            $this->orderCalculateService->execute($orderEntity->id);

            //Очищаем корзину только после успешного сохранения заказа
            foreach ($cartItemIds as $cartItemId) {
                $this->removeCartItemUseCase->execute($cartItemId, $clientContext);
            }

            //FIXME Создание Lead тест
            $leadData = new LeadSourceOrderData(
                id: $orderEntity->id,
                able: 'order.order',
                orderId: $orderEntity->id,
                clientId: $orderEntity->clientId,
            );
            $this->dispatcher->dispatch(new LeadOrderCollected($leadData));
            $this->dispatcher->dispatch(new OrderHasCreated($orderEntity->id));

            $log = new OrderLoggerCreateData(action: 'Заказ создан из корзины',);
            $this->loggerUseCase->execute($orderEntity->id, $log);
            return $orderEntity;
        });
    }


    public function getCoupon(string $code, int $client_id): ?Coupon
    {

        $coupon = Coupon::where('code', $code)
            ->where('client_id', $client_id)
            ->where('started_at', '<', Carbon::now())
            ->where('finished_at', '>', Carbon::now())
            ->where('status', Coupon::NEW)
            ->first();
        if (!empty($coupon)) return $coupon;
        return null;
    }

    private function addProduct(Order $order, int $productId, float $quantity, float $price, bool $isParser)
    {

    }
}
