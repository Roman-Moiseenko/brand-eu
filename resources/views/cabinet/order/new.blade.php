@php
    use App\Modules\Cabinet\Application\DTOs\Pages\NewOrderData;
    /** @var NewOrderData $pageData */
@endphp
@extends('layouts.main')
@section('body', 'order')
@section('main', 'order-page-create')

@section('content')
    <div class="container-xl">
        <h1 class="my-4">Спасибо! Ваш заказ принят</h1>
    </div>
    <div class="container-xl">
        <div class="row">
            <div class="col-md-12 col-lg-7 m-b_20">
                <div class="m-b_30">Менеджер свяжется с Вами в часы работы магазина.</div>
                <div class="b-radius_12 border_black d-flex m-b_30 new-order-info">
                    <div>
                        <div class="f-z_14">Номер заказа</div>
                        <div class="f-z_23 f-w_600">№ {{ $pageData->numberOrder }}</div>
                    </div>
                    <div>
                        <div class="f-z_14">Дата заказа</div>
                        <div class="f-z_23 f-w_600">{{ $pageData->dateOrder }}</div>
                    </div>
                    <div>
                        <div class="f-z_14">Сумма заказа</div>
                        <div class="f-z_23 f-w_600">{{ price($pageData->order->info->totalAmount) }}</div>
                    </div>
                </div>
                <div class="new-order-time bg-light-orange b-radius_12">
                    <div class="f-w_600"><svg width="40" height="39" viewBox="0 0 40 39" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <path d="M19.8683 13V19.5L23.1797 22.75M19.8683 4.875C11.6384 4.875 4.9668 11.4228 4.9668 19.5C4.9668 27.5772 11.6384 34.125 19.8683 34.125C28.0982 34.125 34.7697 27.5772 34.7697 19.5C34.7697 16.5098 33.8554 13.7293 32.2861 11.4129" stroke-width="2.3125" stroke-linecap="round" stroke-linejoin="round" stroke="black"/>
                        </svg> Магазин работает по следующему графику:
                    </div>
                    <div class="m-t_20 b-radius_12 bg-white">
                        <table class="f-w_600">
                            <tr class="f-z_14">
                                <td></td>
                                <td>по МСК:</td>
                                <td>по КЛД:</td>
                            </tr>
                            <tr>
                                <td>ПН - ПТ</td>
                                <td>11:00-20:00</td>
                                <td>10:00-19:00</td>
                            </tr>
                            <tr>
                                <td>СБ - ВС</td>
                                <td>12:00-19:00</td>
                                <td>11:00-18:00</td>
                            </tr>
                        </table>
                    </div>
                </div>
            </div>
            <div class="col-lg-5 d-none d-lg-block"><img src="/images/new-order/page-new-order01-min.jpg" alt="Ваш заказ в Норди хоум принят"></div>
        </div>
        <div class="order-table-items">
            <h3>Состав заказа ({{ $pageData->order->info->quantity }} товара(ов) )</h3>
            <div class="order-table-product f-z_16">
                <div class="image"></div>
                <div class="info">Наименование</div>
                <div class="count">Количество</div>
                <div class="price">Цена</div>
            </div>

            @foreach($pageData->order->items as $item)
                <div class="order-table-product">
                    <div class="image"><img src="{{ $item->productImage }}" alt="{{ $item->productName }}" class="b-radius_8"></div>
                    <div class="info">
                        <div class="m-b_5"><a href="{{ route('shop.product.view', $item->productSlug) }}">{{ $item->productName }}</a></div>
                        <div class="f-z_16">Артикул: {{ $item->productCode }}</div>
                        @if(!is_null($item->size))
                            <div class="f-z_16">Размер: {{ $item->size }}@if(!is_null($item->width)) ({{ $item->width }})@endif</div>
                        @endif
                    </div>
                    <div class="count">{{ $item->quantity }} шт</div>
                    <div class="f-w_600 price">{{ price($item->quantity * $item->sellCost) }}</div>
                </div>
            @endforeach
            <div class="order-table-full">
                <div class="order-table-full-item m-b_20">
                    <div>Итого:</div>
                    <div><b>{{ price($pageData->order->info->amount) }}</b></div>
                </div>
                @foreach($pageData->order->additions as $addition)
                    <div class="order-table-full-item">
                        <div>{{ $addition->name }}:</div>
                        <div><b>{{ ($addition->amount == 0) ? 'будет расчитана менеджером после обработки заказа' : price($addition->amount) }}</b></div>
                    </div>
                @endforeach
            </div>
            <div class="order-table-total">
                <div class="f-z_23 f-w_600">Итого: {{ price($pageData->order->info->totalAmount) }}</div>
            </div>
        </div>
        <div class="m-t_30 m-b_30 t-a_center">
            <a href="/catalog/" class="btn btn-black m-r_10 m-b_10"><svg width="27" height="27" viewBox="0 0 27 27" fill="none" class="m-r_10" xmlns="http://www.w3.org/2000/svg">
                    <path d="M13.4167 18.5833L8.25 13.4167L13.4167 8.25M8.25 13.4167H18.5833M26.3333 13.4167C26.3333 20.5503 20.5503 26.3333 13.4167 26.3333C6.28299 26.3333 0.5 20.5503 0.5 13.4167C0.5 6.28299 6.28299 0.5 13.4167 0.5C20.5503 0.5 26.3333 6.28299 26.3333 13.4167Z" stroke-linecap="round" stroke-linejoin="round" stroke="white"/>
                </svg> Вернуться в каталог</a> <a href="/" class="btn btn-white-b m-b_10">На Главную</a>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            // Передаем список товаров из заказа в событие e-commerce
            window.dispatchEvent(new CustomEvent('e-order', {
                detail: {!! json_encode($pageData->eArray) !!}
            }));
        });

    </script>
@endsection
