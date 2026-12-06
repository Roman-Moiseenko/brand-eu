<?php
declare(strict_types=1);

namespace App\Modules\Order\Infrastructure\Persistence\Report;

use App\Modules\Accounting\Domain\Entities\OrganizationEntity;
use App\Modules\Accounting\Domain\Interfaces\OrganizationRepositoryInterface;
use App\Modules\Auth\Domain\Interfaces\ClientRepositoryInterface;
use App\Modules\Catalog\Domain\Entities\ProductEntity;
use App\Modules\Catalog\Domain\Interfaces\ProductRepositoryInterface;
use App\Modules\Guide\Entity\Measuring;
use App\Modules\Guide\Entity\VAT;
use App\Modules\Order\Application\Actions\GetAdditionDataUseCase;
use App\Modules\Order\Domain\Entities\OrderEntity;
use App\Modules\Order\Domain\Entities\OrderItemEntity;
use App\Modules\Order\Domain\Interfaces\OrderRepositoryInterface;
use App\Modules\Order\Infrastructure\Services\ReportService;
use Carbon\Carbon;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Pdf\Mpdf;

class InvoiceReportService
{
    private string $template;

    /** @var array<int, ProductEntity> */
    private array $products = [];

    /** @var array<int, string> */
    private array $additionNames = [];

    private const int BEGIN_ROW = 15;

    public function __construct(
        private readonly ReportService $service,
        private readonly OrderRepositoryInterface $orderRepository,
        private readonly OrganizationRepositoryInterface $organizationRepository,
        private readonly ClientRepositoryInterface $clientRepository,
        private readonly ProductRepositoryInterface $productRepository,
        private readonly GetAdditionDataUseCase $getAdditionData,
    )
    {
        $this->template = $this->service->template('invoice');
    }

    public function xlsx(int $orderId): string
    {
        $spreadsheet = $this->create_xls($orderId);

        $file = storage_path() . '/report/order/' . $orderId . '.xlsx';

        $path = pathinfo($file, PATHINFO_DIRNAME);
        if (!file_exists($path)) {
            mkdir($path, 0777, true);
        }

        $writer = IOFactory::createWriter($spreadsheet, 'Xlsx');
        $writer->save($file);
        return $file;
    }

    public function pdf(int $orderId): string
    {
        $spreadsheet = $this->create_xls($orderId);
        $file = storage_path() . '/report/order/' . $orderId . '.pdf';

        $path = pathinfo($file, PATHINFO_DIRNAME);
        if (!file_exists($path)) {
            mkdir($path, 0777, true);
        }

        $writer = new Mpdf($spreadsheet);
        $writer->setEditHtmlCallback(function ($html) {
            return preg_replace('~</style>~', 'table.sheet0 {page-break-inside:avoid} </style>', $html);
        });

        $writer->save($file);
        return $file;
    }

    private function create_xls(int $orderId): Spreadsheet
    {
        $spreadsheet = IOFactory::load($this->template);
        $activeWorksheet = $spreadsheet->getActiveSheet();

        $order = $this->orderRepository->getById($orderId);
        $trader = $this->organizationRepository->getById($order->traderId);

        //Данные о клиенте
        if (is_null($order->shopperId)) {
            $client = $this->clientFullName($order);
        } else {
            $shopper = $this->organizationRepository->getById($order->shopperId);
            $client = $this->organizationText($shopper);
        }

        //Данные о продавце
        $traderText = $this->organizationText($trader);

        $vatTrader = $this->vatValue($trader->vatId);
        $vatOrder = $this->vatOrder($order, $vatTrader);
        $totalAmount = $this->totalAmount($order);

        $replaceItems = [
            '{num-date}' => $this->numDate($order),
            '{client}' => $client,
            '{trader}' => $traderText,
            '{quantity}' => (string)$this->totalQuantity($order),
            '{amount}' => price($totalAmount),
            '{amount_text}' => $this->service->PriceToText($totalAmount),
            '{bank}' => $trader->bankName,
            '{bik}' => $trader->bik,
            '{inn}' => $trader->inn,
            '{kpp}' => $trader->kpp,
            '{full_name}' => $trader->fullName,
            '{corr_account}' => $trader->corrAccount,
            '{pay_account}' => $trader->payAccount,
            '{chief}' => $trader->chief->getShortName(),
            '{vat_caption}' => $vatOrder == 0 ? 'Без налога (НДС)' : 'В том числе НДС ' . '(' . $vatTrader . '%)',
            '{vat_value}' => $vatOrder == 0 ? '-' : $vatOrder,
        ];

        $this->service->findReplaceArray($activeWorksheet, $replaceItems);

        //Список товара и услуг
        $from = self::BEGIN_ROW;
        $to = self::BEGIN_ROW + 1;

        $this->writeItems($order, $activeWorksheet, $from, $to);
        $this->writeAdditions($order, $activeWorksheet, $from, $to);

        $spreadsheet->getActiveSheet()->getPageSetup()->setFitToWidth(1);
        $spreadsheet->getActiveSheet()->getPageSetup()->setFitToHeight(1);

        return $spreadsheet;
    }

    /**
     * @param OrderItemEntity[] $items
     */
    private function writeItems(OrderEntity $order, Worksheet $activeWorksheet, int &$from, int &$to): void
    {
        $preorder = array_values(array_filter($order->items, fn(OrderItemEntity $item) => $item->preorder));
        $inStock = array_values(array_filter($order->items, fn(OrderItemEntity $item) => !$item->preorder));

        //Порядок вывода сохранён как в прежней реализации: сначала предзаказ, затем товары в наличии
        $items = array_merge($preorder, $inStock);

        $countItems = count($items);
        $countAdditions = count($order->additions);

        foreach ($items as $index => $item) {
            if ($countAdditions !== 0 || $index !== $countItems - 1) {
                $activeWorksheet->insertNewRowBefore($from, 1);
                $this->service->copyRowsRange($activeWorksheet, 'A' . $to . ':J' . $to, 'A' . $from);
            }

            $this->itemToSheet($activeWorksheet, $item, $index, $from);
            $from++;
            $to++;
        }
    }

    private function itemToSheet(Worksheet $activeWorksheet, OrderItemEntity $item, int $index, int $row): void
    {
        $product = $this->productFor($item->productId);

        $activeWorksheet->setCellValue([1, $row], $index + 1);
        $activeWorksheet->setCellValue([2, $row], $product->name);
        $activeWorksheet->setCellValue([6, $row], $product->code->getCode());
        $activeWorksheet->setCellValue([7, $row], $item->quantity);
        $activeWorksheet->setCellValue([8, $row], $this->measuringName($product->measuringId));
        $activeWorksheet->setCellValue([9, $row], price($item->sellCost));
        $activeWorksheet->setCellValue([10, $row], price($item->sellCost * $item->quantity));
    }

    private function writeAdditions(OrderEntity $order, Worksheet $activeWorksheet, int &$from, int &$to): void
    {
        $countItems = count($order->items);
        $countAdditions = count($order->additions);

        foreach ($order->additions as $j => $addition) {
            if ($j < $countAdditions - 1) {
                $activeWorksheet->insertNewRowBefore($from, 1);
                $this->service->copyRowsRange($activeWorksheet, 'A' . $to . ':J' . $to, 'A' . $from);
            }

            $row = $from;
            $activeWorksheet->setCellValue([1, $row], $j + 1 + $countItems);
            $activeWorksheet->setCellValue([2, $row], $this->additionName($addition->additionId));
            $activeWorksheet->setCellValue([6, $row], '-');
            $activeWorksheet->setCellValue([7, $row], 1);
            $activeWorksheet->setCellValue([8, $row], 'услуга');
            $activeWorksheet->setCellValue([9, $row], price($addition->amount));
            $activeWorksheet->setCellValue([10, $row], price($addition->amount));

            $from++;
            $to++;
        }
    }

    private function organizationText(OrganizationEntity $organization): string
    {
        return $organization->fullName . ', ИНН ' .
            $organization->inn . ', КПП ' . $organization->kpp . ', ' .
            $organization->legalAddress . ', ' .
            phone($organization->phone->getNational());
    }

    private function clientFullName(OrderEntity $order): string
    {
        if (is_null($order->clientId)) {
            return 'Розничный клиент';
        }

        $client = $this->clientRepository->findById($order->clientId);

        return $client?->fullName->getValue() ?? 'Розничный клиент';
    }

    private function numDate(OrderEntity $order): string
    {
        $date = $order->createdAt !== null
            ? Carbon::make($order->createdAt)->translatedFormat('d F Y')
            : '';

        return $order->number . ' от ' . $date;
    }

    private function totalQuantity(OrderEntity $order): float
    {
        $quantity = 0.0;
        foreach ($order->items as $item) {
            $quantity += $item->quantity;
        }

        return $quantity + count($order->additions);
    }

    private function totalAmount(OrderEntity $order): float
    {
        $sellAmount = 0.0;
        foreach ($order->items as $item) {
            $sellAmount += $item->sellCost * $item->quantity;
        }

        return ceil(
            $sellAmount
            + $this->additionsAmount($order)
            + ($order->discountAmount ?? 0.0)
            - ($order->couponAmount ?? 0.0)
        );
    }

    private function additionsAmount(OrderEntity $order): float
    {
        $total = 0.0;
        foreach ($order->additions as $addition) {
            $total += $addition->amount * ($addition->quantity ?: 1);
        }

        return $total;
    }

    private function vatOrder(OrderEntity $order, int $vatTrader): float
    {
        $vatTotal = 0.0;
        foreach ($order->items as $item) {
            $product = $this->productFor($item->productId);
            $vatTotal += $item->sellCost * $item->quantity * $this->vatValue($product->vatId) / 100;
        }

        $vatTotal += $this->additionsAmount($order) * $vatTrader / 100;

        return $vatTotal;
    }

    private function productFor(int $productId): ProductEntity
    {
        if (!isset($this->products[$productId])) {
            $this->products[$productId] = $this->productRepository->getById($productId);
        }

        return $this->products[$productId];
    }

    private function additionName(int $additionId): string
    {
        if (!array_key_exists($additionId, $this->additionNames)) {
            $this->additionNames[$additionId] = $this->getAdditionData->execute($additionId)->name;
        }

        return $this->additionNames[$additionId];
    }

    private function vatValue(?int $vatId): int
    {
        if (is_null($vatId)) {
            return 0;
        }

        return (int)(VAT::find($vatId)?->value ?? 0);
    }

    private function measuringName(?int $measuringId): string
    {
        if (is_null($measuringId)) {
            return '';
        }

        return (string)(Measuring::find($measuringId)?->name ?? '');
    }
}
