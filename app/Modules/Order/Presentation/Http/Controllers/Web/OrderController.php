<?php


namespace App\Modules\Order\Presentation\Http\Controllers\Web;


use App\Http\Controllers\Controller;
use App\Modules\Order\Application\Actions\Mail\SendMailOrderInvoiceUseCase;
use App\Modules\Order\Application\Actions\Order\IndexOrderUseCase;
use App\Modules\Order\Application\Actions\Order\SetAssemblagesOrderUseCase;
use App\Modules\Order\Application\Actions\Order\SetCouponOrderUseCase;
use App\Modules\Order\Application\Actions\Order\SetDiscountOrderUseCase;
use App\Modules\Order\Application\Actions\Order\SetPackingsOrderUseCase;
use App\Modules\Order\Application\Actions\Order\UpdateOrderUseCase;
use App\Modules\Order\Application\Actions\OrderAddition\AddAdditionOrderUseCase;
use App\Modules\Order\Application\Actions\OrderAddition\RemoveOrderAdditionUseCase;
use App\Modules\Order\Application\Actions\OrderAddition\UpdateOrderAdditionUseCase;
use App\Modules\Order\Application\Actions\OrderItem\AddProductOrderUseCase;
use App\Modules\Order\Application\Actions\OrderItem\RemoveOrderItemUseCase;
use App\Modules\Order\Application\Actions\OrderItem\UpdateOrderItemUseCase;
use App\Modules\Order\Application\Actions\OrderLogger\IndexOrderLoggerUseCase;
use App\Modules\Order\Application\Actions\ViewOrderUseCase;
use App\Modules\Order\Application\DTOs\Order\AssignClientToOrderData;
use App\Modules\Order\Application\DTOs\Order\DiscountOrderData;
use App\Modules\Order\Application\DTOs\Order\FilterOrderIndexData;
use App\Modules\Order\Application\DTOs\Order\OrderUpdateData;
use App\Modules\Order\Application\DTOs\OrderAddition\OrderAdditionUpdateData;
use App\Modules\Order\Application\DTOs\OrderAddProductData;
use App\Modules\Order\Application\DTOs\OrderItem\OrderItemPreData;
use App\Modules\Order\Application\DTOs\OrderItem\OrderItemUpdateData;
use App\Modules\Order\Application\Services\AssignClientToOrderService;
use App\Modules\Order\Application\Services\ChangePreOrderItemService;
use App\Modules\Order\Application\Services\CreatingServices\CreateOrderByManagerService;
use App\Modules\Order\Application\Services\CreatingServices\CreateOrderFromCopyService;
use App\Modules\Order\Application\Services\StatusInWorkOrderService;
use App\Modules\Order\Application\Services\StatusServices\StatusAwaitingOrderService;
use App\Modules\Order\Application\Services\StatusServices\StatusCancelOrderService;
use App\Modules\Order\Application\Services\StatusServices\StatusCompletedOrderService;
use App\Modules\Order\Application\Services\StatusServices\StatusDeliveryOrderService;
use App\Modules\Order\Application\Services\StatusServices\StatusPaidOrderService;
use App\Modules\Order\Application\Services\StatusServices\StatusReturnInWorkOrderService;
use App\Modules\Shared\Domain\Entities\UserPermission;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Общие операции с моделью Order. Все запросы POST или DELETE
 * Class OrderController
 * @package App\Http\Controllers\Admin\Sales
 *
 */
class OrderController extends Controller
{
    public function __construct(
        private readonly ViewOrderUseCase               $viewOrderUseCase,
        private readonly AddProductOrderUseCase         $addProductOrderUseCase,
        private readonly UpdateOrderItemUseCase         $updateOrderItemUseCase,
        private readonly RemoveOrderItemUseCase         $removeOrderItemUseCase,
        private readonly AddAdditionOrderUseCase        $addAdditionOrderUseCase,
        private readonly ChangePreOrderItemService      $changePreOrderItemService,
        private readonly UpdateOrderAdditionUseCase     $updateOrderAdditionUseCase,
        private readonly RemoveOrderAdditionUseCase     $removeOrderAdditionUseCase,
        private readonly SetDiscountOrderUseCase        $setDiscountOrderUseCase,
        private readonly SetCouponOrderUseCase          $setCouponOrderUseCase,
        private readonly CreateOrderByManagerService    $createOrderUseCase,
        private readonly SetAssemblagesOrderUseCase     $setAssemblagesOrderUseCase,
        private readonly SetPackingsOrderUseCase        $setPackingsOrderUseCase,
        private readonly CreateOrderFromCopyService     $createOrderFromCopyService,
        private readonly IndexOrderUseCase              $indexOrderUseCase,
        private readonly StatusReturnInWorkOrderService $statusReturnDraftOrderService,
        private readonly StatusCompletedOrderService $statusCompletedOrderService,
        private readonly UpdateOrderUseCase          $updateOrderUseCase,
        private readonly AssignClientToOrderService  $assignClientToOrderService,

        private readonly IndexOrderLoggerUseCase     $loggerUseCase,
        private readonly SendMailOrderInvoiceUseCase $sendMailOrderInvoiceUseCase,

        private readonly StatusAwaitingOrderService  $statusAwaitingOrderService,
        private readonly StatusCancelOrderService    $statusCancelOrderService,
        private readonly StatusInWorkOrderService    $statusInWorkOrderService,
        private readonly StatusPaidOrderService      $statusPayedOrderService,
        private readonly StatusDeliveryOrderService  $statusDeliveryOrderService,
    )
    {
    }

    public function index(Request $request, UserPermission $permissions): Response
    {
        $filterDto = FilterOrderIndexData::validateAndCreate($request->all());
        $orders = $this->indexOrderUseCase->execute($filterDto, $permissions);
        return Inertia::render('Order/Order/Index', [
            'orders' => $orders,
            'filters' => $filterDto,
        ]);
    }


    public function show(int $id, Request $request, UserPermission $permissions): Response
    {
        $order = $this->viewOrderUseCase->execute($id, $permissions);

        return Inertia::render('Order/Order/Show', [
            'order' => $order,
        ]);
    }

    public function store(Request $request, UserPermission $permission): RedirectResponse
    {
        $orderEntity = $this->createOrderUseCase->execute(
            $request->input('client_id'),
            auth()->user()->profileable_id,
            $permission);
        return redirect()->route('admin.order.show', $orderEntity->id)->with('success', 'Новый заказ');
    }

    public function log(int $id): Response
    {
        return Inertia::render('Order/Order/Log', [
            'logs' => $this->loggerUseCase->execute($id),
        ]);
    }

    /*
    public function invoice(Order $order): BinaryFileResponse|JsonResponse
    {
        try {
            $file = $this->report->xlsx($order);
            $headers = [
                'filename' => basename($file),
            ];
            ob_end_clean();
            ob_start();
            return response()->file($file, $headers);

        } catch (\Throwable $e) {
            return response()->json(['error' => [$e->getMessage(), $e->getFile(), $e->getLine()]]);
        }
    }
*/
    public function copy(int $id, UserPermission $permission)
    {
        $orderEntity = $this->createOrderFromCopyService->execute(
            $id,
            auth()->user()->profileable_id,
            $permission);
        return redirect()->route('admin.order.show', $orderEntity->id);
    }

    /** СМЕНА СОСТОЯНИЯ (СТАТУСА) ЗАКАЗА */
    public function take(int $id, UserPermission $permission): RedirectResponse
    {
        $staff = auth()->user()->profileable;
        $this->statusInWorkOrderService->execute($id, $staff->id, $permission);
        return redirect()->back()->with('success', 'Вы взяли заказ в работу');
    }

    public function setManager(int $id, Request $request, UserPermission $permission): RedirectResponse
    {
        $this->statusInWorkOrderService->execute($id, $request->integer('staff_id'), $permission);
        return redirect()->back()->with('success', 'Менеджер назначен');
    }

    public function statusCancel(int $id, Request $request, UserPermission $permission): RedirectResponse
    {
        $this->statusCancelOrderService->execute($id, $request->string('comment')->trim()->value(), $permission);
        return redirect()->back()->with('success', 'Заказ отменен');
    }

    /**
     * На оплату
     */
    public function statusAwaiting(int $id, Request $request, UserPermission $permission): RedirectResponse
    {
        $this->statusAwaitingOrderService->execute($id, $request->input('emails'), $permission);
        return redirect()->back()->with('success', 'Заказ ожидает оплаты');
    }

    public function sendInvoice(int $id, Request $request, UserPermission $permission)
    {
        $this->sendMailOrderInvoiceUseCase->execute($id, $request->input('emails'), $permission);
        return redirect()->back()->with('success', 'Счет отправлен');
    }

    public function statusCompleted(int $id, Request $request, UserPermission $permission): RedirectResponse
    {
        $this->statusCompletedOrderService->execute($id, $request->input('emails'), $permission);
        return redirect()->back()->with('success', 'Заказ завершен');
    }

    public function statusPaid(int $id, Request $request, UserPermission $permission): RedirectResponse
    {
        $this->statusPayedOrderService->execute($id, $permission);
        return redirect()->back()->with('success', 'Заказ оплачен');
    }

    public function statusDelivery(int $id, Request $request, UserPermission $permission): RedirectResponse
    {
        $service = $request->string('service')->trim()->value();
        $track = $request->string('track')->trim()->value();

        $this->statusDeliveryOrderService->execute($id, $service, $track, $permission);
        return redirect()->back()->with('success', 'Заказ доставляется');
    }

    /**
     * Вернуть в работу
     */
    public function returnDraft(int $id, UserPermission $permission): mixed
    {
        $this->statusReturnDraftOrderService->execute($id, $permission);
        return redirect()->back()->with('success', 'Заказ в работе');
    }


    /** РАБОТА С ЗАКАЗОМ */

    ///////////////////////////////////////
    /// Возможно в общий UseCase      ////
    public function setDiscount(int $id, Request $request, UserPermission $permission): RedirectResponse
    {
        $dto = DiscountOrderData::validateAndCreate($request->all());
        $this->setDiscountOrderUseCase->execute($id, $dto, $permission);
        return redirect()->back()->with('success', 'Сохранено');
    }

    public function setCoupon(int $id, Request $request, UserPermission $permission): RedirectResponse
    {
        $this->setCouponOrderUseCase->execute($id, $request->string('coupon')->trim()->value(), $permission);
        return redirect()->back()->with('success', 'Сохранено');
    }

    public function setClient(int $id, Request $request, UserPermission $permission): RedirectResponse
    {
        $dto = new AssignClientToOrderData(
            orderId: $id,
            clientId: $request->integer('clientId')
        );
        $this->assignClientToOrderService->execute($dto, $permission);
        return redirect()->back()->with('success', 'Клиент назначен');
    }

    public function setInfo(int $id, Request $request, UserPermission $permission): RedirectResponse
    {
        $dto = OrderUpdateData::validateAndCreate($request->all());
        $this->updateOrderUseCase->execute($id, $dto, $permission);
        return redirect()->back()->with('success', 'Сохранено');
    }

    public function setAssemblage(int $id, Request $request, UserPermission $permission): RedirectResponse
    {
        $this->setAssemblagesOrderUseCase->execute(
            $id,
            $request->boolean('assemblage'),
            $request->array('items'),
            $permission
        );
        return redirect()->back()->with('success', 'Сохранено');
    }

    public function setPacking(int $id, Request $request, UserPermission $permission): RedirectResponse
    {
        $this->setPackingsOrderUseCase->execute(
            $id,
            $request->boolean('packing'),
            $request->array('items'),
            $permission
        );
        return redirect()->back()->with('success', 'Сохранено');
    }

    /** РАБОТА С ТОВАРОМ В ЗАКАЗЕ */
    public function addProduct(int $id, Request $request, UserPermission $permission): RedirectResponse
    {
        $dto = OrderAddProductData::validateAndCreate($request->all());
        $this->addProductOrderUseCase->execute($id, $dto, $permission);
        return redirect()->back()->with('success', 'Товар добавлен');
    }

    public function updateItem(int $id, Request $request, UserPermission $permission)
    {
        $dto = OrderItemUpdateData::validateAndCreate($request->all());
        $this->updateOrderItemUseCase->execute($id, $dto, $permission);
        return redirect()->back()->with('success', 'Сохранено');
    }

    public function removeItem(int $id, int $item, UserPermission $permission): RedirectResponse
    {
        $this->removeOrderItemUseCase->execute($id, $item, $permission);
        return redirect()->back()->with('success', 'Товар удален');
    }

    public function changeItem(int $id, Request $request, UserPermission $permission)
    {
        $dto = OrderItemPreData::validateAndCreate($request->all());
        $this->changePreOrderItemService->execute($id, $dto, $permission);
        return redirect()->back()->with('success', 'Сохранено');
    }


    public function addProducts(int $id, Request $request, UserPermission $permission): RedirectResponse
    {
        $array = $request->input('products', []);
        foreach ($array as $item) {
            $dto = OrderAddProductData::validateAndCreate($item);
            $this->addProductOrderUseCase->execute($id, $dto, $permission);
        }
        return redirect()->back()->with('success', 'Товары добавлены');
    }

    /** РАБОТА С УСЛУГАМИ В ЗАКАЗЕ */
    public function addAddition(int $id, Request $request, UserPermission $permission): RedirectResponse
    {
        $this->addAdditionOrderUseCase->execute($id, $request->integer('additionId'), $permission);
        return redirect()->back()->with('success', 'Услуга добавлена');
    }

    public function updateAddition(int $id, Request $request, UserPermission $permission): RedirectResponse
    {
        $dto = OrderAdditionUpdateData::validateAndCreate($request->all());
        $this->updateOrderAdditionUseCase->execute($id, $dto, $permission);
        return redirect()->back()->with('success', 'Сохранено');
    }

    public function removeAddition(int $id, int $addition, UserPermission $permission): RedirectResponse
    {
        $this->removeOrderAdditionUseCase->execute($id, $addition, $permission);
        return redirect()->back()->with('success', 'Услуга удалена');
    }
}
